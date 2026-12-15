<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

/** E-book files: PDFs and covers live in writable/uploads/ebooks/{school}, outside the public folder */
class Ebook
{
    public const MAX_MB = 50;

    /** Largest PDF this server accepts (our limit, or PHP's upload / post limit if lower) */
    public static function maxMb(): int
    {
        $b = static function ($v) {
            $v = trim((string) $v);
            $n = (float) $v;

            return match (strtolower(substr($v, -1))) { 'g' => $n * 1024, 'm' => $n, 'k' => $n / 1024, default => $n / 1048576 };
        };
        $lim = array_filter([$b(ini_get('upload_max_filesize')), $b(ini_get('post_max_size'))], static fn ($x) => $x > 0);

        return (int) max(1, floor(min(array_merge([self::MAX_MB], $lim)) - ($lim ? 1 : 0)));
    }

    protected static function dir(int $school): string
    {
        $d = WRITEPATH . 'uploads/ebooks/' . $school;
        if (! is_dir($d)) {
            mkdir($d, 0750, true);
        }

        return $d;
    }

    public static function storePdf(UploadedFile $f, int $school): array
    {
        if ($f->getError() === UPLOAD_ERR_INI_SIZE || $f->getError() === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('The PDF is bigger than this server allows (' . self::maxMb() . ' MB).');
        }
        if (! $f->isValid()) {
            throw new RuntimeException('The PDF didn’t upload. Try again.');
        }
        if (strtolower($f->getClientExtension()) !== 'pdf' || $f->getMimeType() !== 'application/pdf') {
            throw new RuntimeException('Choose a PDF file.');
        }
        if ($f->getSize() > self::maxMb() * 1048576) {
            throw new RuntimeException('The PDF is bigger than ' . self::maxMb() . ' MB.');
        }
        $h = fopen($f->getTempName(), 'rb');
        $head = $h ? fread($h, 1024) : '';
        $h && fclose($h);
        if (! str_contains($head, '%PDF-')) {
            throw new RuntimeException('This file isn’t a real PDF.');
        }
        $name = bin2hex(random_bytes(12)) . '.pdf';
        $size = (int) $f->getSize();
        $orig = mb_substr(preg_replace('/[^\pL\pN ._()-]/u', '_', $f->getClientName()), 0, 150);
        $f->move(self::dir($school), $name);

        return ['path' => 'ebooks/' . $school . '/' . $name, 'name' => $orig, 'size' => $size];
    }

    /** Cover image (made from a PDF page in the browser): re-saved as a clean JPEG, at most 600 px wide */
    public static function storeCover(UploadedFile $f, int $school): string
    {
        if (! $f->isValid() || $f->getSize() > 5 * 1048576) {
            throw new RuntimeException('The cover image didn’t upload.');
        }
        $info = @getimagesize($f->getTempName());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('The cover must be a JPEG, PNG or WebP image.');
        }
        $src = @imagecreatefromstring((string) file_get_contents($f->getTempName()));
        if (! $src) {
            throw new RuntimeException('The cover image can’t be read.');
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $nw  = min(600, $w);
        $nh  = (int) round($h * $nw / $w);
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $name = bin2hex(random_bytes(12)) . '.jpg';
        imagejpeg($dst, self::dir($school) . '/' . $name, 85);
        imagedestroy($src);
        imagedestroy($dst);

        return 'ebooks/' . $school . '/' . $name;
    }

    public static function delete(array $paths): void
    {
        $root = realpath(WRITEPATH . 'uploads/ebooks');
        foreach (array_filter($paths) as $p) {
            $f = realpath(WRITEPATH . 'uploads/' . $p);
            if ($f && $root && str_starts_with($f, $root) && is_file($f)) {
                @unlink($f);
            }
        }
    }

    public static function send(array $e, bool $download): ResponseInterface
    {
        $path = WRITEPATH . 'uploads/' . $e['file_path'];
        if (! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File missing');
        }
        $name = preg_replace('/[^\pL\pN ._()-]/u', '_', $e['title']) . '.pdf';
        $r    = service('response')->download($path, null)->setFileName($name);
        $download || $r->inline();

        return $r->setContentType('application/pdf')->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('Cache-Control', 'private, max-age=3600');
    }

    public static function sendCover(array $e): ResponseInterface
    {
        $path = $e['cover_path'] ? WRITEPATH . 'uploads/' . $e['cover_path'] : null;
        $res  = service('response');
        if (! $path || ! is_file($path)) {
            return $res->setStatusCode(404);
        }

        return $res->setContentType('image/jpeg')->setHeader('Cache-Control', 'private, max-age=86400')->setHeader('X-Content-Type-Options', 'nosniff')->setBody((string) file_get_contents($path));
    }

    /** Can this student (class) read this e-book? */
    public static function forClass(array $e, ?int $classId): bool
    {
        if ($e['status'] !== 'Active' || $e['audience'] === 'staff') {
            return false;
        }

        return $e['audience'] === 'all' || ($classId && in_array($classId, array_map('intval', explode(',', (string) $e['class_ids'])), true));
    }
}
