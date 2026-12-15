<?php

namespace App\Controllers\School;

use App\Libraries\LibraryService;
use App\Libraries\ServerTable;
use RuntimeException;

/** Library: books and their copies (add by hand or import from Excel), library settings */
class Library extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function lib(): LibraryService
    {
        return new LibraryService($this->db, $this->sid());
    }

    protected function lists(): array
    {
        $col = fn ($c) => array_column($this->db->query("SELECT DISTINCT {$c} v FROM library_books WHERE school_id = ? AND {$c} IS NOT NULL AND {$c} <> '' ORDER BY 1 LIMIT 200", [$this->sid()])->getResultArray(), 'v');

        return ['categories' => $col('category'), 'languages' => array_values(array_unique(array_merge(['English', 'Hindi', 'Marathi'], $col('language')))), 'publishers' => $col('publisher'),
            'subjects' => $this->db->table('subjects')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray()];
    }

    /* ------------------------------------------------------------------ books */

    public function books(string $slug)
    {
        $t = $this->db->query('SELECT COUNT(DISTINCT b.id) titles, COUNT(c.id) copies, SUM(c.status = "Available") available, SUM(c.status = "Issued") issued, SUM(c.status IN ("Lost","Damaged","Withdrawn")) other
            FROM library_books b LEFT JOIN library_copies c ON c.book_id = b.id WHERE b.school_id = ?', [$this->sid()])->getRowArray();
        $t['overdue'] = (int) $this->db->query('SELECT COUNT(*) n FROM library_issues WHERE school_id = ? AND returned_on IS NULL AND due_on < CURDATE()', [$this->sid()])->getRow()->n;

        return $this->render('lib_books', ['title' => 'Books', 'page' => 'lib-books', 'totals' => $t, 'next' => $this->lib()->nextAccession()] + $this->lists());
    }

    public function booksData(string $slug)
    {
        $b = $this->db->table('library_books b')->select('b.*, s.name subject, COUNT(c.id) copies, SUM(c.status = "Available") available, SUM(c.status = "Issued") issued,
                GROUP_CONCAT(c.accession_no ORDER BY c.id SEPARATOR ", ") acc', false)
            ->join('library_copies c', 'c.book_id = b.id', 'left')->join('subjects s', 's.id = b.subject_id', 'left')
            ->where('b.school_id', $this->sid())->groupBy('b.id');
        ($c = (string) $this->request->getGet('category')) !== '' && $b->where('b.category', $c);
        switch ((string) $this->request->getGet('avail')) {
            case 'yes': $b->having('available >', 0); break;
            case 'no': $b->having('available', 0); break;
        }
        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {   // search the copies' accession numbers too
            $b->groupStart()->like('b.title', $q)->orLike('b.author', $q)->orLike('b.isbn', $q)->orLike('b.publisher', $q)
                ->orWhere('b.id IN (SELECT book_id FROM library_copies WHERE school_id = ' . $this->sid() . ' AND accession_no = ' . $this->db->escape($q) . ')', null, false)->groupEnd();
            $_GET['q'] = '';   // searched above
            $this->request->setGlobal('get', $_GET);
        }

        return ServerTable::respond($b, ['sort' => ['title' => 'b.title', 'author' => 'b.author', 'category' => 'b.category', 'copies' => 'copies', 'available' => 'available', 'created_at' => 'b.id'],
            'default' => ['b.id', 'DESC'], 'file' => 'library-books',
            'csv' => ['Title' => 'title', 'Author' => 'author', 'ISBN' => 'isbn', 'Publisher' => 'publisher', 'Edition' => 'edition', 'Year' => 'pub_year', 'Category' => 'category', 'Language' => 'language',
                'Subject' => 'subject', 'Class' => 'class_name', 'Rack' => 'rack', 'Price' => 'price', 'Pages' => 'pages', 'Copies' => 'copies', 'Available' => 'available', 'Issued' => 'issued', 'Accession nos.' => 'acc']]);
    }

    protected function bookData(array $p): array
    {
        $s   = fn ($k, $n) => ($v = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($p[$k] ?? ''))))) === '' ? null : mb_substr($v, 0, $n);
        $sub = (int) ($p['subject_id'] ?? 0);
        if ($sub && ! $this->db->table('subjects')->where(['id' => $sub, 'school_id' => $this->sid()])->countAllResults()) {
            $sub = 0;
        }
        $isbn = $s('isbn', 20);
        $isbn = $isbn !== null ? preg_replace('/[^0-9Xx-]/', '', $isbn) : null;
        $year = (int) ($p['pub_year'] ?? 0);

        return ['title' => $s('title', 200), 'author' => $s('author', 150), 'isbn' => $isbn ?: null, 'publisher' => $s('publisher', 120), 'edition' => $s('edition', 40),
            'pub_year' => $year >= 1500 && $year <= (int) date('Y') + 1 ? $year : null, 'category' => $s('category', 60), 'language' => $s('language', 30), 'subject_id' => $sub ?: null,
            'class_name' => $s('class_name', 30), 'rack' => $s('rack', 30), 'price' => is_numeric($p['price'] ?? null) && $p['price'] >= 0 ? round((float) $p['price'], 2) : null,
            'pages' => (int) ($p['pages'] ?? 0) > 0 ? min(65000, (int) $p['pages']) : null, 'note' => $s('note', 255)];
    }

    public function saveBook(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $d    = $this->bookData($p);
        $back = fn () => redirect()->back()->withInput();
        if (! $d['title']) {
            return $back()->with('error', 'Write the book title.');
        }
        if ($id) {
            if (! $this->db->table('library_books')->where(['id' => $id, 'school_id' => $this->sid()])->countAllResults()) {
                return $back()->with('error', 'Book not found.');
            }
            $this->db->table('library_books')->where('id', $id)->update($d);

            return redirect()->back()->with('success', '“' . $d['title'] . '” saved.');
        }
        $count = (int) ($p['copies'] ?? 1);
        $this->db->transBegin();
        try {
            $acc = ($p['acc_mode'] ?? 'auto') === 'manual' ? LibraryService::parseAccessions((string) ($p['accessions'] ?? '')) : null;
            if ($acc === []) {
                throw new RuntimeException('Write the accession numbers, or choose automatic numbers.');
            }
            if ($acc === null && ($count < 1 || $count > 500)) {
                throw new RuntimeException('Copies must be between 1 and 500.');
            }
            $this->db->table('library_books')->insert($d + ['school_id' => $this->sid(), 'created_by' => (int) $this->me['id']]);
            $bid = (int) $this->db->insertID();
            $acc = $this->lib()->addCopies($bid, $acc, $count);
            $this->db->transCommit();
        } catch (RuntimeException $e) {
            $this->db->transRollback();

            return $back()->with('error', $e->getMessage());
        }
        $n = count($acc);

        return redirect()->back()->with('success', '“' . $d['title'] . '” added with ' . $n . ' cop' . ($n === 1 ? 'y' : 'ies') . ': accession no. ' . ($n > 3 ? $acc[0] . ' – ' . end($acc) : implode(', ', $acc)) . '.');
    }

    public function deleteBook(string $slug, int $id)
    {
        $b = $this->db->table('library_books')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $b) {
            return redirect()->back()->with('error', 'Book not found.');
        }
        if ($this->db->table('library_issues')->where('book_id', $id)->countAllResults()) {
            return redirect()->back()->with('error', '“' . $b['title'] . '” has issue history, so it can’t be deleted. Mark its copies Withdrawn instead.');
        }
        $this->db->table('library_books')->where('id', $id)->delete();

        return redirect()->back()->with('success', '“' . $b['title'] . '” deleted with its copies.');
    }

    /* ------------------------------------------------------------------ copies of a book */

    public function copies(string $slug, int $id)
    {
        $b = $this->db->table('library_books')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $b) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Book not found']);
        }
        $rows = $this->db->query('SELECT c.id, c.accession_no, c.status, c.note, i.due_on, i.issued_on,
                COALESCE(st.name, u.name) member, CONCAT(cl.name, "-", sec.name) cls,
                (SELECT COUNT(*) FROM library_issues x WHERE x.copy_id = c.id) times
            FROM library_copies c LEFT JOIN library_issues i ON i.copy_id = c.id AND i.returned_on IS NULL
            LEFT JOIN students st ON st.id = i.student_id LEFT JOIN users u ON u.id = i.staff_user_id
            LEFT JOIN student_enrollments e ON e.id = i.enrollment_id LEFT JOIN classes cl ON cl.id = e.class_id LEFT JOIN sections sec ON sec.id = e.section_id
            WHERE c.book_id = ? ORDER BY c.id', [$id])->getResultArray();

        return $this->json(['book' => ['id' => (int) $b['id'], 'title' => $b['title']], 'copies' => $rows, 'next' => $this->lib()->nextAccession()]);
    }

    public function addCopies(string $slug, int $id)
    {
        $p = $this->request->getPost();
        if (! $this->db->table('library_books')->where(['id' => $id, 'school_id' => $this->sid()])->countAllResults()) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Book not found']);
        }
        $this->db->transBegin();
        try {
            $acc = ($p['acc_mode'] ?? 'auto') === 'manual' ? LibraryService::parseAccessions((string) ($p['accessions'] ?? '')) : null;
            $n   = (int) ($p['count'] ?? 1);
            if ($acc === [] || ($acc === null && ($n < 1 || $n > 500))) {
                throw new RuntimeException($acc === [] ? 'Write the accession numbers.' : 'Copies must be between 1 and 500.');
            }
            $acc = $this->lib()->addCopies($id, $acc, $n);
            $this->db->transCommit();
        } catch (RuntimeException $e) {
            $this->db->transRollback();

            return $this->json(['error' => $e->getMessage()]);
        }

        return $this->json(['message' => count($acc) . ' cop' . (count($acc) === 1 ? 'y' : 'ies') . ' added: ' . implode(', ', array_slice($acc, 0, 10)) . (count($acc) > 10 ? ' …' : '')]);
    }

    /** Change a copy's status (not while it is issued) or delete a copy that was never issued */
    public function copy(string $slug, int $id)
    {
        $c = $this->db->table('library_copies')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        $act = (string) $this->request->getPost('act');
        if (! $c) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Copy not found']);
        }
        if ($c['status'] === 'Issued') {
            return $this->json(['error' => 'Copy ' . $c['accession_no'] . ' is issued. Return it first.']);
        }
        if ($act === 'delete') {
            if ($this->db->table('library_issues')->where('copy_id', $id)->countAllResults()) {
                return $this->json(['error' => 'Copy ' . $c['accession_no'] . ' has issue history. Mark it Withdrawn instead.']);
            }
            $this->db->table('library_copies')->where('id', $id)->delete();

            return $this->json(['message' => 'Copy ' . $c['accession_no'] . ' deleted.']);
        }
        if (! in_array($act, ['Available', 'Lost', 'Damaged', 'Withdrawn'], true)) {
            return $this->json(['error' => 'Choose a status.']);
        }
        $this->db->table('library_copies')->where('id', $id)->update(['status' => $act, 'note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 150) ?: null]);

        return $this->json(['message' => 'Copy ' . $c['accession_no'] . ' is now ' . $act . '.']);
    }

    /* ------------------------------------------------------------------ import from Excel / CSV */

    public function import(string $slug)
    {
        return $this->render('lib_import', ['title' => 'Import Books', 'page' => 'lib-import', 'next' => $this->lib()->nextAccession()]);
    }

    /**
     * JSON rows read from the sheet in the browser. check=1 only validates.
     * Each row: title, author, isbn, publisher, edition, year, category, language, class, rack, price, pages, copies, accession
     */
    public function importRun(string $slug)
    {
        $in    = json_decode((string) $this->request->getBody(), true) ?: [];
        $rows  = array_slice((array) ($in['rows'] ?? []), 0, 5000);
        $check = ! empty($in['check']);
        $lib   = $this->lib();
        $res   = [];
        $seen  = [];
        $plan  = [];
        foreach ($rows as $i => $r) {
            $r   = is_array($r) ? $r : [];
            $d   = $this->bookData(['title' => $r['title'] ?? '', 'author' => $r['author'] ?? '', 'isbn' => $r['isbn'] ?? '', 'publisher' => $r['publisher'] ?? '', 'edition' => $r['edition'] ?? '',
                'pub_year' => $r['year'] ?? '', 'category' => $r['category'] ?? '', 'language' => $r['language'] ?? '', 'class_name' => $r['class'] ?? '', 'rack' => $r['rack'] ?? '',
                'price' => $r['price'] ?? '', 'pages' => $r['pages'] ?? '', 'note' => $r['note'] ?? '']);
            $err = null;
            $acc = null;
            $cp  = trim((string) ($r['copies'] ?? ''));
            $n   = $cp === '' ? 1 : (int) $cp;
            try {
                if (! $d['title']) {
                    throw new RuntimeException('Title is empty');
                }
                if (trim((string) ($r['accession'] ?? '')) !== '') {
                    $acc = LibraryService::parseAccessions((string) $r['accession']);
                    if ($cp !== '' && $n !== count($acc)) {
                        throw new RuntimeException('Copies is ' . $n . ' but ' . count($acc) . ' accession no. given');
                    }
                    foreach ($acc as $a) {
                        if (isset($seen[strtolower($a)])) {
                            throw new RuntimeException('Accession no. ' . $a . ' is also on row ' . $seen[strtolower($a)]);
                        }
                    }
                    if ($t = $lib->taken($acc)) {
                        throw new RuntimeException('Accession no. ' . implode(', ', array_slice($t, 0, 3)) . ' already in the library');
                    }
                    foreach ($acc as $a) {
                        $seen[strtolower($a)] = $i + 2;
                    }
                } elseif ($n < 1 || $n > 500 || ($cp !== '' && ! ctype_digit($cp))) {
                    throw new RuntimeException('Copies must be a number from 1 to 500');
                }
            } catch (RuntimeException $e) {
                $err = $e->getMessage();
            }
            $res[] = ['row' => $i + 2, 'ok' => $err === null, 'error' => $err, 'copies' => $acc ? count($acc) : $n];
            if ($err === null) {
                $plan[] = [$d, $acc, $n];
            }
        }
        $okN = count($plan);
        if ($check) {
            return $this->json(['rows' => $res, 'valid' => $okN, 'copies' => array_sum(array_map(static fn ($p) => $p[1] ? count($p[1]) : $p[2], $plan))]);
        }
        if (! $okN) {
            return $this->json(['error' => 'No valid rows to import.']);
        }
        $this->db->transBegin();
        try {
            $first = $last = null;
            $copies = 0;
            foreach ($plan as [$d, $acc, $n]) {
                $this->db->table('library_books')->insert($d + ['school_id' => $this->sid(), 'created_by' => (int) $this->me['id']]);
                $made = $lib->addCopies((int) $this->db->insertID(), $acc, $n);
                $first ??= $made[0];
                $last   = end($made);
                $copies += count($made);
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            return $this->json(['error' => $e instanceof RuntimeException ? $e->getMessage() : 'Import failed. Nothing was saved. Check the file and try again.']);
        }

        return $this->json(['message' => $okN . ' book' . ($okN === 1 ? '' : 's') . ' imported with ' . $copies . ' copies.' . (count($res) > $okN ? ' ' . (count($res) - $okN) . ' row(s) skipped.' : ''), 'imported' => $okN]);
    }

    /* ------------------------------------------------------------------ settings */

    public function settings(string $slug)
    {
        return $this->render('lib_settings', ['title' => 'Library Settings', 'page' => 'lib-settings', 's' => $this->lib()->settings(), 'next' => $this->lib()->nextAccession()]);
    }

    public function saveSettings(string $slug)
    {
        $p = $this->request->getPost();
        $d = ['loan_days' => max(1, min(365, (int) ($p['loan_days'] ?? 14))), 'fine_per_day' => max(0, min(1000, round((float) ($p['fine_per_day'] ?? 0), 2))),
            'max_student' => max(1, min(20, (int) ($p['max_student'] ?? 2))), 'max_staff' => max(1, min(50, (int) ($p['max_staff'] ?? 5))),
            'acc_prefix' => mb_substr(preg_replace('/[^A-Za-z\/-]/', '', (string) ($p['acc_prefix'] ?? '')), 0, 10)];
        $this->lib()->settings();
        $this->db->table('library_settings')->where('school_id', $this->sid())->update($d);

        return redirect()->back()->with('success', 'Library settings saved.');
    }
}
