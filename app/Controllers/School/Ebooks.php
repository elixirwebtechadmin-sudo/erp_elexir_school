<?php

namespace App\Controllers\School;

use App\Libraries\Ebook;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/** E-books: upload PDFs (cover made from a page in the browser), choose who can read them, read in the app */
class Ebooks extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    public function index(string $slug)
    {
        $q    = trim((string) $this->request->getGet('q'));
        $cat  = (string) $this->request->getGet('category');
        $page = max(1, (int) $this->request->getGet('page'));
        $per  = 24;
        $b    = $this->db->table('library_ebooks e')->select('e.*, s.name subject')->join('subjects s', 's.id = e.subject_id', 'left')->where('e.school_id', $this->sid());
        if ($q !== '') {
            $b->groupStart()->like('e.title', $q)->orLike('e.author', $q)->orLike('e.category', $q)->groupEnd();
        }
        $cat !== '' && $b->where('e.category', $cat);
        $total = (clone $b)->countAllResults(false);
        $rows  = $b->orderBy('e.id', 'DESC')->limit($per, ($page - 1) * $per)->get()->getResultArray();
        $classes = $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray();
        $stats = $this->db->query('SELECT COUNT(*) n, COALESCE(SUM(file_size), 0) size, COALESCE(SUM(views), 0) views, SUM(status = "Active") active FROM library_ebooks WHERE school_id = ?', [$this->sid()])->getRowArray();

        return $this->render('lib_ebooks', ['title' => 'E-Books', 'page' => 'lib-ebooks', 'rows' => $rows, 'total' => $total, 'pg' => $page, 'per' => $per, 'q' => $q, 'cat' => $cat, 'stats' => $stats,
            'classes' => $classes, 'classNames' => array_column($classes, 'name', 'id'),
            'categories' => array_column($this->db->query('SELECT DISTINCT category v FROM library_ebooks WHERE school_id = ? AND category IS NOT NULL ORDER BY 1', [$this->sid()])->getResultArray(), 'v'),
            'subjects' => $this->db->table('subjects')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray(), 'maxMb' => Ebook::maxMb()]);
    }

    /** Upload a new e-book, or save the details (and cover) of one */
    public function save(string $slug)
    {
        $p   = $this->request->getPost();
        $id  = (int) ($p['id'] ?? 0);
        $err = fn ($m) => $this->json(['error' => $m]);
        $old = $id ? $this->db->table('library_ebooks')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray() : null;
        if ($id && ! $old) {
            return $err('E-book not found.');
        }
        $s     = fn ($k, $n) => ($v = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($p[$k] ?? ''))))) === '' ? null : mb_substr($v, 0, $n);
        $title = $s('title', 200);
        if (! $title) {
            return $err('Write the book title.');
        }
        $aud     = in_array($p['audience'] ?? '', ['all', 'classes', 'staff'], true) ? $p['audience'] : 'all';
        $valid   = array_map('intval', array_column($this->db->table('classes')->select('id')->where('school_id', $this->sid())->get()->getResultArray(), 'id'));
        $classes = array_values(array_intersect(array_map('intval', (array) ($p['class_ids'] ?? [])), $valid));
        if ($aud === 'classes' && ! $classes) {
            return $err('Tick the classes who can read it.');
        }
        $sub = (int) ($p['subject_id'] ?? 0);
        if ($sub && ! in_array($sub, array_map('intval', array_column($this->db->table('subjects')->select('id')->where('school_id', $this->sid())->get()->getResultArray(), 'id')), true)) {
            $sub = 0;
        }
        $d = ['title' => $title, 'author' => $s('author', 150), 'category' => $s('category', 60), 'subject_id' => $sub ?: null, 'description' => $s('description', 500),
            'audience' => $aud, 'class_ids' => $aud === 'classes' ? implode(',', $classes) : null, 'allow_download' => empty($p['allow_download']) ? 0 : 1,
            'status' => ($p['status'] ?? 'Active') === 'Hidden' ? 'Hidden' : 'Active'];
        $pages = (int) ($p['pages'] ?? 0);
        $pages > 0 && $d['pages'] = min(65000, $pages);
        $new = [];
        try {
            $file = $this->request->getFile('file');
            if (! $id) {
                if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                    return $err('Choose the PDF file.');
                }
                $new['file'] = Ebook::storePdf($file, $this->sid());
                $d += ['file_path' => $new['file']['path'], 'file_name' => $new['file']['name'], 'file_size' => $new['file']['size']];
            }
            $cover = $this->request->getFile('cover');
            if ($cover && $cover->getError() !== UPLOAD_ERR_NO_FILE) {
                $new['cover'] = Ebook::storeCover($cover, $this->sid());
                $d['cover_path'] = $new['cover'];
            }
        } catch (RuntimeException $e) {
            Ebook::delete([$new['file']['path'] ?? null, $new['cover'] ?? null]);

            return $err($e->getMessage());
        }
        if ($id) {
            $this->db->table('library_ebooks')->where('id', $id)->update($d);
            isset($new['cover']) && Ebook::delete([$old['cover_path']]);

            return $this->json(['message' => '“' . $title . '” saved.']);
        }
        $this->db->table('library_ebooks')->insert($d + ['school_id' => $this->sid(), 'uploaded_by' => (int) $this->me['id']]);

        return $this->json(['message' => '“' . $title . '” uploaded' . ($aud === 'staff' ? ' for staff.' : '. Students can read it in the parent app.'), 'id' => (int) $this->db->insertID()]);
    }

    public function delete(string $slug, int $id)
    {
        $e = $this->db->table('library_ebooks')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $e) {
            return redirect()->back()->with('error', 'E-book not found.');
        }
        $this->db->table('library_ebooks')->where('id', $id)->delete();
        Ebook::delete([$e['file_path'], $e['cover_path']]);

        return redirect()->back()->with('success', '“' . $e['title'] . '” deleted.');
    }

    protected function find(int $id): array
    {
        return $this->db->table('library_ebooks')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray() ?? throw PageNotFoundException::forPageNotFound('E-book not found');
    }

    public function read(string $slug, int $id)
    {
        $e = $this->find($id);

        return view('school/ebook_reader', ['e' => $e, 'school' => $this->school, 'back' => $this->url('library/ebooks'), 'file' => $this->url('library/ebooks/' . $id . '/file'),
            'download' => $this->url('library/ebooks/' . $id . '/file?download=1')]);
    }

    public function file(string $slug, int $id)
    {
        return Ebook::send($this->find($id), $this->request->getGet('download') === '1');
    }

    public function cover(string $slug, int $id)
    {
        return Ebook::sendCover($this->find($id));
    }
}
