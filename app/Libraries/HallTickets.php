<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Exams, their paper schedule per class, and hall tickets (with an optional hold for unpaid fees) */
class HallTickets
{
    public const DEFAULTS = ['title' => 'HALL TICKET', 'photo' => 1, 'barcode' => 1, 'father' => 1, 'room' => 1, 'marks' => 0, 'fee_hold' => 0, 'fee_min' => 0, 'due_upto' => 'exam',
        'sign_left' => 'Class Teacher', 'sign_right' => 'Principal', 'report_note' => 'Report to the exam hall 15 minutes before the paper starts.'];

    public const INSTRUCTIONS = "Bring this hall ticket to every paper; it may be checked.\nCarry your own pen, pencil, eraser, scale and geometry box. Borrowing is not allowed.\nMobile phones, smart watches and calculators are not allowed in the exam hall.\nWrite your roll number clearly on the answer sheet.\nNo student may leave the hall in the first hour of the paper.";

    public function __construct(public BaseConnection $db, public int $school)
    {
    }

    public function exams(int $session): array
    {
        $rows = $this->db->query('SELECT x.*, (SELECT COUNT(*) FROM exam_schedule s WHERE s.exam_id = x.id) papers, (SELECT COUNT(*) FROM exam_results r WHERE r.exam_id = x.id) results,
                (SELECT COUNT(DISTINCT p.enrollment_id) FROM hall_ticket_prints p WHERE p.exam_id = x.id) printed
            FROM exams x WHERE x.school_id = ? AND x.session_id = ? ORDER BY COALESCE(x.starts_on, "9999-12-31") DESC, x.id DESC', [$this->school, $session])->getResultArray();
        $cls = [];
        if ($rows) {
            foreach ($this->db->query('SELECT ec.exam_id, c.id, c.name FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id IN (' . implode(',', array_map('intval', array_column($rows, 'id'))) . ') ORDER BY c.sort_order, c.id')->getResultArray() as $r) {
                $cls[(int) $r['exam_id']][] = ['id' => (int) $r['id'], 'name' => $r['name']];
            }
        }

        return array_map(fn ($x) => $this->shape($x, $cls[(int) $x['id']] ?? []), $rows);
    }

    private function shape(array $x, array $classes): array
    {
        return ['id' => (int) $x['id'], 'session_id' => (int) $x['session_id'], 'name' => $x['name'], 'short_name' => $x['short_name'] ?: strtoupper(preg_replace('/[^A-Za-z0-9]/', '', mb_substr($x['name'], 0, 6))),
            'starts_on' => $x['starts_on'], 'ends_on' => $x['ends_on'], 'instructions' => $x['instructions'] ?? self::INSTRUCTIONS, 'published' => (int) ($x['published'] ?? 0),
            'settings' => array_merge(self::DEFAULTS, (array) json_decode((string) ($x['settings'] ?? ''), true)), 'classes' => $classes,
            'papers' => (int) ($x['papers'] ?? 0), 'results' => (int) ($x['results'] ?? 0), 'printed' => (int) ($x['printed'] ?? 0)];
    }

    public function exam(int $id): ?array
    {
        $x = $this->db->table('exams')->where(['id' => $id, 'school_id' => $this->school])->get()->getRowArray();
        if (! $x) {
            return null;
        }
        $cls = array_map(static fn ($r) => ['id' => (int) $r['id'], 'name' => $r['name']], $this->db->query('SELECT c.id, c.name FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id = ? ORDER BY c.sort_order, c.id', [$id])->getResultArray());

        return $this->shape($x, $cls);
    }

    /** class => [papers in date order] */
    public function schedule(int $examId, ?int $classId = null): array
    {
        $b = $this->db->table('exam_schedule s')->select('s.*, sb.name subject, sb.short_name subject_short')->join('subjects sb', 'sb.id = s.subject_id')->where('s.exam_id', $examId);
        $classId && $b->where('s.class_id', $classId);
        $out = [];
        foreach ($b->orderBy('s.date, s.start_time, sb.sort_order')->get()->getResultArray() as $r) {
            $out[(int) $r['class_id']][] = ['id' => (int) $r['id'], 'subject_id' => (int) $r['subject_id'], 'subject' => $r['subject'], 'short' => $r['subject_short'] ?: $r['subject'], 'date' => $r['date'],
                'start' => $r['start_time'] ? substr($r['start_time'], 0, 5) : null, 'end' => $r['end_time'] ? substr($r['end_time'], 0, 5) : null,
                'max_marks' => $r['max_marks'] !== null ? (float) $r['max_marks'] : null, 'room' => $r['room'], 'note' => $r['note']];
        }

        return $out;
    }

    /** First / last paper date into the exam row */
    public function syncDates(int $examId): void
    {
        $r = $this->db->query('SELECT MIN(date) a, MAX(date) b FROM exam_schedule WHERE exam_id = ?', [$examId])->getRow();
        $r && $r->a && $this->db->table('exams')->where('id', $examId)->update(['starts_on' => $r->a, 'ends_on' => $r->b]);
    }

    /** enrollment => fees due on or before a date */
    public function dues(array $enrollments, string $upto): array
    {
        if (! $enrollments) {
            return [];
        }

        return array_map('floatval', array_column($this->db->query('SELECT enrollment_id, SUM(amount - concession - paid - discount) due FROM student_fees WHERE enrollment_id IN (' . implode(',', array_map('intval', $enrollments)) . ')
            AND due_on <= ? AND amount - concession - paid - discount > 0 GROUP BY enrollment_id', [$upto])->getResultArray(), 'due', 'enrollment_id'));
    }

    public function ticketNo(array $exam, array $s): string
    {
        return $exam['short_name'] . '/' . ($s['admission_no'] ?: 'E' . $s['id']);
    }

    /** Students taking the exam, with dues, hold, release and print info */
    public function students(array $exam, array $f = [], ?array $ids = null): array
    {
        $cls = array_column($exam['classes'], 'id');
        $b   = $this->db->table('student_enrollments e')->select('e.id, e.roll_no, e.class_id, e.section_id, st.name, st.admission_no, st.dob, st.father_name, st.mother_name, st.photo_url, st.gender, c.name class_name, sec.name section,
                (SELECT COUNT(*) FROM hall_ticket_prints p WHERE p.exam_id = ' . (int) $exam['id'] . ' AND p.enrollment_id = e.id) printed_n,
                (SELECT MAX(p.printed_at) FROM hall_ticket_prints p WHERE p.exam_id = ' . (int) $exam['id'] . ' AND p.enrollment_id = e.id) printed_at,
                r.released_at, r.note release_note', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->join('hall_ticket_release r', 'r.enrollment_id = e.id AND r.exam_id = ' . (int) $exam['id'], 'left')
            ->where(['e.school_id' => $this->school, 'e.session_id' => $exam['session_id'], 'st.status' => 'Active'])->whereIn('e.class_id', $cls ?: [0]);
        Permissions::scope($b, 'e.section_id');
        $ids !== null && $b->whereIn('e.id', $ids ?: [0]);
        ! empty($f['class']) && $b->where('e.class_id', (int) $f['class']);
        ! empty($f['section']) && $b->where('e.section_id', (int) $f['section']);
        $rows = $b->orderBy('c.sort_order, c.id, sec.name, e.roll_no IS NULL, e.roll_no + 0, st.name', '', false)->get()->getResultArray();
        $s    = $exam['settings'];
        $upto = $s['due_upto'] === 'today' ? date('Y-m-d') : ($exam['starts_on'] ?: date('Y-m-d'));
        $due  = $s['fee_hold'] ? $this->dues(array_map('intval', array_column($rows, 'id')), $upto) : [];
        foreach ($rows as &$r) {
            $r['id']        = (int) $r['id'];
            $r['due']       = $due[$r['id']] ?? 0;
            $r['held']      = $s['fee_hold'] && $r['due'] > (float) $s['fee_min'] && ! $r['released_at'];
            $r['ticket_no'] = $this->ticketNo($exam, $r);
            $r = Permissions::maskRow($r);
        }
        unset($r);

        return $rows;
    }
}
