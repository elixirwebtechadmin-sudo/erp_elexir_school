<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

/** Supporting document of a leave application: a PDF or a photo, kept under writable/uploads (never public) */
class LeaveDocs
{
    public const MAX = 5 * 1024 * 1024;

    /** null = no file; string = error; array = columns to save */
    public static function store(?UploadedFile $file, int $schoolId)
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid()) {
            return in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'The file is larger than this server allows (' . ini_get('upload_max_filesize') . ').' : 'The file could not be uploaded.';
        }
        if ($file->getSize() > self::MAX) {
            return 'The document can be at most 5 MB.';
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
        $ext  = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if (! $ext || ($ext !== 'pdf' && ! @getimagesize($file->getTempName()))) {
            return 'Upload a PDF or a photo (JPG, PNG, WebP).';
        }
        $dir = 'leave/' . $schoolId . '/' . date('Y');
        if (! is_dir(WRITEPATH . 'uploads/' . $dir)) {
            mkdir(WRITEPATH . 'uploads/' . $dir, 0775, true);
        }
        $path = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (! copy($file->getTempName(), WRITEPATH . 'uploads/' . $path)) {
            return 'Could not save the document.';
        }

        return ['doc_path' => $path, 'doc_name' => preg_replace('/[^\pL\pN ._()-]+/u', '_', mb_substr($file->getClientName(), 0, 140)) ?: 'document.' . $ext, 'doc_mime' => $mime];
    }

    /** Send the document of a leave row inline (caller has checked access) */
    public static function send(ResponseInterface $response, ?array $l)
    {
        if (! $l || ! $l['doc_path'] || str_contains($l['doc_path'], '..') || ! is_file(WRITEPATH . 'uploads/' . $l['doc_path'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Document not found');
        }

        return $response->download(WRITEPATH . 'uploads/' . $l['doc_path'], null)->setFileName($l['doc_name'] ?: 'document')->setContentType($l['doc_mime'])
            ->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('Cache-Control', 'private, no-store')->inline();
    }

    /** Is a document needed for this type and number of days? */
    public static function needed(array $type, float $days): bool
    {
        return $type['doc_from'] > 0 && ($type['doc_from'] === 1 || $days >= $type['doc_from']);
    }
}
