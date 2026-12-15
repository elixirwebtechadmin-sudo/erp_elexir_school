<?php

namespace App\Controllers\Family;

use App\Libraries\Ebook;
use App\Libraries\LibraryService;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Parent / student library: books borrowed (due dates, fines) and the e-book shelf for the child's class */
class Library extends BaseFamily
{
    protected function classId(): ?int
    {
        return $this->enrollment ? (int) $this->enrollment['class_id'] : null;
    }

    public function index(string $slug)
    {
        $lib  = new LibraryService($this->db, (int) $this->school['id']);
        $s    = $lib->settings();
        $held = $this->child ? $lib->held('student', (int) $this->child['id']) : [];
        foreach ($held as &$h) {
            $h += $lib->fine($h['due_on'], date('Y-m-d'));
        }
        unset($h);
        $history = $this->child ? $this->db->query('SELECT i.issued_on, i.due_on, i.returned_on, i.return_condition, i.fine - i.fine_waived fine, b.title, b.author, c.accession_no
            FROM library_issues i JOIN library_books b ON b.id = i.book_id JOIN library_copies c ON c.id = i.copy_id
            WHERE i.student_id = ? AND i.returned_on IS NOT NULL ORDER BY i.returned_on DESC, i.id DESC LIMIT 30', [$this->child['id']])->getResultArray() : [];

        $q    = trim((string) $this->request->getGet('q'));
        $cid  = (int) $this->classId();
        $b    = $this->db->table('library_ebooks e')->select('e.id, e.title, e.author, e.category, e.pages, e.cover_path, e.description, s.name subject')->join('subjects s', 's.id = e.subject_id', 'left')
            ->where(['e.school_id' => $this->school['id'], 'e.status' => 'Active'])
            ->groupStart()->where('e.audience', 'all')->orGroupStart()->where('e.audience', 'classes')->where('FIND_IN_SET(' . $cid . ', e.class_ids) >', 0, false)->groupEnd()->groupEnd();
        if ($q !== '') {
            $b->groupStart()->like('e.title', $q)->orLike('e.author', $q)->orLike('e.category', $q)->groupEnd();
        }
        $ebooks = $b->orderBy('e.id', 'DESC')->limit(120)->get()->getResultArray();

        return $this->render('library', ['title' => 'Library', 'page' => 'library', 'held' => $held, 'history' => $history, 'ebooks' => $ebooks, 'q' => $q, 's' => $s]);
    }

    protected function find(int $id): array
    {
        $e = $this->db->table('library_ebooks')->where(['id' => $id, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $e || ! Ebook::forClass($e, $this->classId())) {
            throw PageNotFoundException::forPageNotFound('E-book not found');
        }

        return $e;
    }

    public function read(string $slug, int $id)
    {
        $e = $this->find($id);
        $this->db->query('UPDATE library_ebooks SET views = views + 1 WHERE id = ?', [$id]);

        return view('school/ebook_reader', ['e' => $e, 'school' => $this->school, 'back' => $this->url('library'), 'file' => $this->url('ebook/' . $id . '/file'),
            'download' => $e['allow_download'] ? $this->url('ebook/' . $id . '/file?download=1') : null]);
    }

    public function file(string $slug, int $id)
    {
        $e = $this->find($id);

        return Ebook::send($e, $e['allow_download'] && $this->request->getGet('download') === '1');
    }

    public function cover(string $slug, int $id)
    {
        return Ebook::sendCover($this->find($id));
    }
}
