<?php

namespace App\Controllers\School;

use App\Libraries\LibraryService;
use App\Libraries\ServerTable;

/** Library desk: issue books to students and staff, take them back (with late fines), and the issue / return register */
class LibraryDesk extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    protected function lib(): LibraryService
    {
        return new LibraryService($this->db, $this->sid());
    }

    /* ------------------------------------------------------------------ lookups */

    /** JSON: students (this session) and staff by name, admission no., phone or employee code */
    public function members(string $slug)
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->json(['members' => []]);
        }
        $like = '%' . $this->db->escapeLikeString($q) . '%';
        $stu  = $this->db->query('SELECT "student" type, st.id, e.id enrollment_id, st.name, st.admission_no code, CONCAT(c.name, "-", sec.name) info, st.photo_url,
                (SELECT COUNT(*) FROM library_issues i WHERE i.student_id = st.id AND i.returned_on IS NULL) holding
            FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE e.school_id = ? AND e.session_id = ? AND st.status = "Active" AND (st.name LIKE ? OR st.admission_no LIKE ? OR st.father_phone LIKE ?)
            ORDER BY st.name LIMIT 15', [$this->sid(), $this->ses(), $like, $like, $like])->getResultArray();
        $staff = $this->db->query('SELECT "staff" type, u.id, NULL enrollment_id, u.name, sp.employee_code code, COALESCE(sp.designation, r.name) info, sp.photo_url,
                (SELECT COUNT(*) FROM library_issues i WHERE i.staff_user_id = u.id AND i.returned_on IS NULL) holding
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND u.status = "Active" AND r.role_key NOT IN ("parent", "student") AND (u.name LIKE ? OR u.phone LIKE ? OR sp.employee_code LIKE ? OR sp.phone LIKE ?)
            ORDER BY u.name LIMIT 8', [$this->sid(), $like, $like, $like, $like])->getResultArray();

        return $this->json(['members' => array_merge($stu, $staff)]);
    }

    /** JSON: one member with the books they hold and their limit */
    public function member(string $slug)
    {
        $type = $this->request->getGet('type') === 'staff' ? 'staff' : 'student';
        $id   = (int) $this->request->getGet('id');
        $m    = $this->findMember($type, $id);
        if (! $m) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Member not found']);
        }
        $s = $this->lib()->settings();

        return $this->json(['member' => $m, 'held' => $this->lib()->held($type, $id), 'limit' => (int) ($type === 'staff' ? $s['max_staff'] : $s['max_student'])]);
    }

    protected function findMember(string $type, int $id): ?array
    {
        if ($type === 'staff') {
            return $this->db->query('SELECT "staff" type, u.id, NULL enrollment_id, u.name, sp.employee_code code, COALESCE(sp.designation, r.name) info, COALESCE(sp.phone, u.phone) phone, sp.photo_url
                FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
                WHERE u.id = ? AND u.school_id = ? AND r.role_key NOT IN ("parent", "student")', [$id, $this->sid()])->getRowArray();
        }

        return $this->db->query('SELECT "student" type, st.id, e.id enrollment_id, st.name, st.admission_no code, CONCAT("Class ", c.name, "-", sec.name, " · Roll ", e.roll_no) info, st.father_phone phone, st.photo_url
            FROM students st JOIN student_enrollments e ON e.student_id = st.id AND e.session_id = ? JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE st.id = ? AND st.school_id = ?', [$this->ses(), $id, $this->sid()])->getRowArray();
    }

    /** JSON: copies by exact accession no., or available copies of books matching a title / author / ISBN */
    public function findCopy(string $slug)
    {
        $q = trim((string) $this->request->getGet('q'));
        if ($q === '') {
            return $this->json(['copies' => []]);
        }
        $sel = 'SELECT c.id, c.accession_no, c.status, b.id book_id, b.title, b.author, b.rack, i.due_on, COALESCE(st.name, u.name) holder
            FROM library_copies c JOIN library_books b ON b.id = c.book_id
            LEFT JOIN library_issues i ON i.copy_id = c.id AND i.returned_on IS NULL LEFT JOIN students st ON st.id = i.student_id LEFT JOIN users u ON u.id = i.staff_user_id ';
        $exact = $this->db->query($sel . 'WHERE c.school_id = ? AND c.accession_no = ?', [$this->sid(), $q])->getResultArray();
        if ($exact) {
            return $this->json(['copies' => $exact, 'exact' => true]);
        }
        $like = '%' . $this->db->escapeLikeString($q) . '%';
        $rows = $this->db->query($sel . 'WHERE c.school_id = ? AND c.status = "Available" AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR c.accession_no LIKE ?)
            ORDER BY b.title, c.id LIMIT 30', [$this->sid(), $like, $like, $like, $like])->getResultArray();

        return $this->json(['copies' => $rows, 'exact' => false]);
    }

    /* ------------------------------------------------------------------ issue */

    public function issue(string $slug)
    {
        $s = $this->lib()->settings();

        return $this->render('lib_issue', ['title' => 'Issue Book', 'page' => 'lib-issue', 's' => $s, 'due' => date('Y-m-d', strtotime('+' . (int) $s['loan_days'] . ' days'))]);
    }

    public function issueSave(string $slug)
    {
        $p     = $this->request->getPost();
        $type  = ($p['member_type'] ?? '') === 'staff' ? 'staff' : 'student';
        $m     = $this->findMember($type, (int) ($p['member_id'] ?? 0));
        $ids   = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($p['copies'] ?? ''))))));
        $due   = (string) ($p['due_on'] ?? '');
        $today = date('Y-m-d');
        $err   = fn ($msg) => $this->json(['error' => $msg]);
        if (! $m) {
            return $err('Choose the student or staff member.');
        }
        if (! $ids) {
            return $err('Add at least one book (accession no.).');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) || $due < $today || $due > date('Y-m-d', strtotime('+1 year'))) {
            return $err('Choose a return date from today up to a year.');
        }
        $s     = $this->lib()->settings();
        $limit = (int) ($type === 'staff' ? $s['max_staff'] : $s['max_student']);
        $this->db->transBegin();
        $copies = $this->db->query('SELECT c.id, c.book_id, c.accession_no, c.status, b.title FROM library_copies c JOIN library_books b ON b.id = c.book_id
            WHERE c.school_id = ? AND c.id IN ? FOR UPDATE', [$this->sid(), $ids])->getResultArray();
        $busy = array_filter($copies, static fn ($c) => $c['status'] !== 'Available');
        if (count($copies) !== count($ids) || $busy) {
            $this->db->transRollback();

            return $err($busy ? 'Copy ' . implode(', ', array_column($busy, 'accession_no')) . ' is not available (' . strtolower(reset($busy)['status']) . ').' : 'A book was not found. Refresh and try again.');
        }
        $holding = count($this->lib()->held($type, (int) $m['id']));
        if ($holding + count($copies) > $limit && empty($p['over_limit'])) {
            $this->db->transRollback();

            return $this->json(['error' => $m['name'] . ' already has ' . $holding . ' book' . ($holding === 1 ? '' : 's') . '; the limit is ' . $limit . '.', 'limit' => true]);
        }
        $note = mb_substr(trim(strip_tags((string) ($p['note'] ?? ''))), 0, 150) ?: null;
        foreach ($copies as $c) {
            $this->db->table('library_issues')->insert(['school_id' => $this->sid(), 'copy_id' => $c['id'], 'book_id' => $c['book_id'], 'member_type' => $type,
                'enrollment_id' => $type === 'student' ? $m['enrollment_id'] : null, 'student_id' => $type === 'student' ? $m['id'] : null, 'staff_user_id' => $type === 'staff' ? $m['id'] : null,
                'issued_on' => $today, 'due_on' => $due, 'issue_note' => $note, 'issued_by' => (int) $this->me['id']]);
        }
        $this->db->table('library_copies')->whereIn('id', $ids)->update(['status' => 'Issued']);
        if (! $this->db->transStatus()) {
            $this->db->transRollback();

            return $err('Not issued. Try again.');
        }
        $this->db->transCommit();
        $n = count($copies);

        return $this->json(['message' => $n . ' book' . ($n === 1 ? '' : 's') . ' issued to ' . $m['name'] . ' (' . implode(', ', array_map(static fn ($c) => $c['accession_no'] . ' ' . $c['title'], $copies)) . '), return by ' . date('d M Y', strtotime($due)) . '.']);
    }

    /* ------------------------------------------------------------------ return */

    public function returnPage(string $slug)
    {
        return $this->render('lib_return', ['title' => 'Return Book', 'page' => 'lib-return', 's' => $this->lib()->settings(), 'today' => date('Y-m-d')]);
    }

    /** JSON: the open issue of a copy (by accession no.), with the fine as of a date */
    public function openIssue(string $slug)
    {
        $acc = trim((string) $this->request->getGet('acc'));
        $id  = (int) $this->request->getGet('id');
        $on  = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('on')) ? $this->request->getGet('on') : date('Y-m-d');
        $sql = 'SELECT i.id, i.issued_on, i.due_on, i.member_type, i.student_id, i.staff_user_id, c.accession_no, c.status, b.title, b.author, b.price,
                COALESCE(st.name, u.name) member, COALESCE(st.admission_no, sp.employee_code) code, CONCAT(cl.name, "-", sec.name) cls, st.photo_url, iu.name issued_by_name
            FROM library_issues i JOIN library_copies c ON c.id = i.copy_id JOIN library_books b ON b.id = i.book_id
            LEFT JOIN students st ON st.id = i.student_id LEFT JOIN users u ON u.id = i.staff_user_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            LEFT JOIN student_enrollments e ON e.id = i.enrollment_id LEFT JOIN classes cl ON cl.id = e.class_id LEFT JOIN sections sec ON sec.id = e.section_id
            LEFT JOIN users iu ON iu.id = i.issued_by
            WHERE i.school_id = ? AND i.returned_on IS NULL AND ' . ($id ? 'i.id = ?' : 'c.accession_no = ?');
        $r = $this->db->query($sql, [$this->sid(), $id ?: $acc])->getRowArray();
        if (! $r) {
            $c = $acc !== '' ? $this->db->query('SELECT c.status, b.title FROM library_copies c JOIN library_books b ON b.id = c.book_id WHERE c.school_id = ? AND c.accession_no = ?', [$this->sid(), $acc])->getRowArray() : null;

            return $this->json(['error' => $c ? 'Copy ' . $acc . ' (' . $c['title'] . ') is not issued — it is ' . strtolower($c['status']) . '.' : 'No book with accession no. ' . $acc . '.']);
        }
        $r += $this->lib()->fine($r['due_on'], $on);
        $r['others'] = array_values(array_filter($this->lib()->held($r['member_type'], (int) ($r['student_id'] ?: $r['staff_user_id'])), static fn ($h) => (int) $h['id'] !== (int) $r['id']));

        return $this->json(['issue' => $r]);
    }

    public function returnSave(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['issue_id'] ?? 0);
        $on   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['returned_on'] ?? '')) ? $p['returned_on'] : date('Y-m-d');
        $cond = in_array($p['condition'] ?? '', ['Good', 'Damaged', 'Lost'], true) ? $p['condition'] : 'Good';
        $this->db->transBegin();
        $i = $this->db->query('SELECT i.*, c.accession_no, b.title FROM library_issues i JOIN library_copies c ON c.id = i.copy_id JOIN library_books b ON b.id = i.book_id
            WHERE i.id = ? AND i.school_id = ? FOR UPDATE', [$id, $this->sid()])->getRowArray();
        if (! $i || $i['returned_on']) {
            $this->db->transRollback();

            return $this->json(['error' => $i ? 'This book was already returned.' : 'Issue not found.']);
        }
        if ($on < $i['issued_on'] || $on > date('Y-m-d')) {
            $this->db->transRollback();

            return $this->json(['error' => 'The return date must be between the issue date and today.']);
        }
        $fine   = max(0, round((float) ($p['fine'] ?? 0), 2));
        $waived = max(0, round((float) ($p['waived'] ?? 0), 2));
        if ($waived > $fine) {
            $waived = $fine;
        }
        $this->db->table('library_issues')->where('id', $id)->update(['returned_on' => $on, 'return_condition' => $cond, 'fine' => $fine, 'fine_waived' => $waived,
            'return_note' => mb_substr(trim(strip_tags((string) ($p['note'] ?? ''))), 0, 150) ?: null, 'returned_by' => (int) $this->me['id']]);
        $this->db->table('library_copies')->where('id', $i['copy_id'])->update(['status' => $cond === 'Good' ? 'Available' : $cond]);
        $this->db->transCommit();
        $due = $fine - $waived;

        return $this->json(['message' => '“' . $i['title'] . '” (' . $i['accession_no'] . ') returned' . ($cond !== 'Good' ? ' as ' . strtolower($cond) : '') . '.' . ($due > 0 ? ' Fine collected ₹' . number_format($due, 2) . '.' : '')]);
    }

    /* ------------------------------------------------------------------ register */

    public function register(string $slug)
    {
        $t = $this->db->query('SELECT SUM(returned_on IS NULL) out_now, SUM(returned_on IS NULL AND due_on < CURDATE()) overdue, SUM(issued_on = CURDATE()) today_issued, SUM(returned_on = CURDATE()) today_returned,
                COALESCE(SUM(fine - fine_waived), 0) fines FROM library_issues WHERE school_id = ?', [$this->sid()])->getRowArray();

        return $this->render('lib_register', ['title' => 'Issue / Return Register', 'page' => 'lib-register', 'totals' => $t,
            'classes' => $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray()]);
    }

    public function registerData(string $slug)
    {
        $b = $this->db->table('library_issues i')->select('i.id, i.issued_on, i.due_on, i.returned_on, i.return_condition, i.fine, i.fine_waived, i.member_type, i.issue_note, i.return_note,
                c.accession_no, b.title, b.author, COALESCE(st.name, u.name) member, COALESCE(st.admission_no, sp.employee_code) code, CONCAT(cl.name, "-", sec.name) cls,
                COALESCE(st.father_phone, sp.phone, u.phone) phone, DATEDIFF(COALESCE(i.returned_on, CURDATE()), i.due_on) late, iu.name issued_by_name', false)
            ->join('library_copies c', 'c.id = i.copy_id')->join('library_books b', 'b.id = i.book_id')
            ->join('students st', 'st.id = i.student_id', 'left')->join('users u', 'u.id = i.staff_user_id', 'left')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->join('student_enrollments e', 'e.id = i.enrollment_id', 'left')->join('classes cl', 'cl.id = e.class_id', 'left')->join('sections sec', 'sec.id = e.section_id', 'left')
            ->join('users iu', 'iu.id = i.issued_by', 'left')
            ->where('i.school_id', $this->sid());
        $g = fn ($k) => (string) $this->request->getGet($k);
        switch ($g('status')) {
            case 'out': $b->where('i.returned_on IS NULL'); break;
            case 'overdue': $b->where('i.returned_on IS NULL')->where('i.due_on < CURDATE()'); break;
            case 'returned': $b->where('i.returned_on IS NOT NULL'); break;
            case 'late': $b->where('i.returned_on > i.due_on'); break;
            case 'fine': $b->where('i.fine > i.fine_waived', null, false); break;
            case 'lost': $b->whereIn('i.return_condition', ['Lost', 'Damaged']); break;
        }
        in_array($g('member'), ['student', 'staff'], true) && $b->where('i.member_type', $g('member'));
        ($c = (int) $g('class')) && $b->where('e.class_id', $c);
        $dc = in_array($g('status'), ['returned', 'late', 'lost'], true) ? 'i.returned_on' : 'i.issued_on';   // dates mean "returned on" for returned books
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('from')) && $b->where($dc . ' >=', $g('from'));
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('to')) && $b->where($dc . ' <=', $g('to'));
        $status = static fn ($r) => $r['returned_on'] ? 'Returned' . ($r['return_condition'] && $r['return_condition'] !== 'Good' ? ' (' . $r['return_condition'] . ')' : '') : ((int) $r['late'] > 0 ? 'Overdue' : 'Issued');

        return ServerTable::respond($b, ['search' => ['b.title', 'c.accession_no', 'st.name', 'u.name', 'st.admission_no'], 'sort' => ['issued_on' => 'i.issued_on', 'due_on' => 'i.due_on', 'returned_on' => 'i.returned_on', 'member' => 'member', 'title' => 'b.title'],
            'default' => ['i.returned_on IS NULL DESC, i.id', 'DESC'], 'file' => 'library-register',
            'csv' => ['Accession no.' => 'accession_no', 'Book' => 'title', 'Author' => 'author', 'Member' => 'member', 'Type' => 'member_type', 'Adm./Emp. no.' => 'code', 'Class' => 'cls', 'Phone' => 'phone',
                'Issued on' => 'issued_on', 'Due on' => 'due_on', 'Returned on' => 'returned_on', 'Status' => $status, 'Days late' => fn ($r) => max(0, (int) $r['late']),
                'Fine' => 'fine', 'Waived' => 'fine_waived', 'Issued by' => 'issued_by_name']]);
    }
}
