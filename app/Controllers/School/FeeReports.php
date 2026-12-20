<?php

namespace App\Controllers\School;

use App\Libraries\ServerTable;

/**
 * Fee Management reports: student concession (set on/off and type class by class), concession report, fee receipts.
 */
class FeeReports extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function classes(): array
    {
        return $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray();
    }

    protected function types(): array
    {
        return $this->db->table('concession_types')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray();
    }

    /* ---------------------------------------------------------- student concession */

    public function concessionStudents(string $slug)
    {
        return $this->render('fee_concession_students', ['title' => 'Student concession', 'page' => 'fee-cstudents', 'classes' => $this->classes(), 'types' => $this->types()]);
    }

    public function concessionStudentsList(string $slug)
    {
        $b = $this->db->table('student_enrollments e')
            ->select('e.id, st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, e.roll_no, e.concession_on, e.concession_type_id, ct.name type_name')
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->join('concession_types ct', 'ct.id = e.concession_type_id', 'left')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => (int) ($this->session['id'] ?? 0)])->whereIn('st.status', ['Active', 'Inactive']);
        if ($cls = (int) $this->request->getGet('class')) {
            $b->where('e.class_id', $cls);
        }
        if (($on = (string) $this->request->getGet('on')) !== '') {
            $b->where('e.concession_on', (int) $on);
        }

        return ServerTable::respond($b, [
            'search'  => ['st.name', 'st.admission_no', 'st.father_name', 'st.father_phone'],
            'sort'    => ['name' => 'st.name', 'class_name' => 'c.sort_order', 'admission_no' => 'st.admission_no'],
            'default' => ['c.sort_order, sec.name, e.roll_no', 'ASC'],
            'file'    => 'student-concession',
            'csv'     => ['Student' => 'name', 'Class' => 'class_name', 'Section' => 'section', 'Adm. no.' => 'admission_no', 'Father' => 'father_name', 'Father’s number' => 'father_phone',
                'Concession' => fn ($r) => $r['concession_on'] ? 'Yes' : 'No', 'Type' => 'type_name'],
        ]);
    }

    /* ---------------------------------------------------------- concession report */

    public function concessionReport(string $slug)
    {
        $ses    = (int) ($this->session['id'] ?? 0);
        $totals = $this->db->query('SELECT ct.id, ct.name, COUNT(DISTINCT e.id) students, COALESCE(SUM(f.concession), 0) amount
            FROM concession_types ct LEFT JOIN student_enrollments e ON e.concession_type_id = ct.id AND e.concession_on = 1 AND e.session_id = ?
            LEFT JOIN student_fees f ON f.enrollment_id = e.id WHERE ct.school_id = ? GROUP BY ct.id, ct.name ORDER BY amount DESC', [$ses, $this->sid()])->getResultArray();

        return $this->render('fee_concession_report', ['title' => 'Concession report', 'page' => 'fee-creport', 'classes' => $this->classes(), 'types' => $this->types(), 'totals' => $totals]);
    }

    public function concessionReportList(string $slug)
    {
        $b = $this->db->table('student_enrollments e')
            ->select('e.id, st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, ct.name type_name,
                (SELECT COALESCE(SUM(f.amount), 0) FROM student_fees f WHERE f.enrollment_id = e.id) total,
                (SELECT COALESCE(SUM(f.concession), 0) FROM student_fees f WHERE f.enrollment_id = e.id) concession,
                (SELECT GROUP_CONCAT(DISTINCT sfh.remarks SEPARATOR "; ") FROM student_fee_heads sfh WHERE sfh.enrollment_id = e.id AND sfh.remarks IS NOT NULL) remarks', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->join('concession_types ct', 'ct.id = e.concession_type_id', 'left')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => (int) ($this->session['id'] ?? 0)])
            ->groupStart()->where('e.concession_on', 1)->orWhere('(SELECT COALESCE(SUM(f.concession), 0) FROM student_fees f WHERE f.enrollment_id = e.id) >', 0, false)->groupEnd();
        if ($cls = (int) $this->request->getGet('class')) {
            $b->where('e.class_id', $cls);
        }
        if ($t = (int) $this->request->getGet('type')) {
            $b->where('e.concession_type_id', $t);
        }

        return ServerTable::respond($b, [
            'search'  => ['st.name', 'st.admission_no', 'st.father_name'],
            'sort'    => ['name' => 'st.name', 'class_name' => 'c.sort_order', 'concession' => 'concession'],
            'default' => ['c.sort_order, sec.name, st.name', 'ASC'],
            'file'    => 'concession-report',
            'csv'     => ['Student' => 'name', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Adm. no.' => 'admission_no', 'Father' => 'father_name', 'Type' => 'type_name',
                'Total fee' => 'total', 'Concession' => 'concession', 'Remarks' => 'remarks'],
        ]);
    }

    /* ---------------------------------------------------------- fee receipts */

    public function receipts(string $slug)
    {
        return $this->render('fee_receipts', ['title' => 'Fee receipts', 'page' => 'fee-receipts', 'modes' => FeeCollect::MODES]);
    }

    protected function receiptFilter($b)
    {
        $from = (string) $this->request->getGet('from') ?: date('Y-m-d');
        $to   = (string) $this->request->getGet('to') ?: $from;
        $b->where('p.school_id', $this->sid())->where('p.paid_on >=', $from)->where('p.paid_on <=', $to);
        if ($m = (string) $this->request->getGet('mode')) {
            $b->where('p.mode', $m);
        }
        if (in_array($k = (string) $this->request->getGet('kind'), ['fees', 'transport', 'activity'], true)) {
            $b->where('p.kind', $k);
        }
        if (($s = (string) $this->request->getGet('status')) !== '') {
            $b->where('p.status', $s);
        }

        return $b;
    }

    public function receiptsList(string $slug)
    {
        $b = $this->receiptFilter($this->db->table('fee_payments p')
            ->select('p.id, p.receipt_no, p.paid_on, p.mode, p.reference, p.amount, p.heads_amount, p.discount, p.fine, p.adjustment, p.status, p.kind, p.cancel_reason, st.name, st.admission_no,
                c.name class_name, sec.name section, u.name by_name, e.id enrollment_id')
            ->join('student_enrollments e', 'e.id = p.enrollment_id')->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->join('users u', 'u.id = p.created_by', 'left'));

        return ServerTable::respond($b, [
            'search'  => ['p.receipt_no', 'st.name', 'st.admission_no', 'p.reference'],
            'sort'    => ['receipt_no' => 'p.id', 'paid_on' => 'p.paid_on', 'amount' => 'p.amount', 'name' => 'st.name'],
            'default' => ['p.id', 'DESC'],
            'file'    => 'fee-receipts',
            'csv'     => ['Receipt no.' => 'receipt_no', 'Date' => 'paid_on', 'Student' => 'name', 'Adm. no.' => 'admission_no', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'],
                'Mode' => 'mode', 'Reference' => 'reference', 'Fee heads' => 'heads_amount', 'Discount' => 'discount', 'Fine' => 'fine', 'Adjustment' => 'adjustment',
                'Amount received' => 'amount', 'Type' => fn ($r) => ['transport' => 'Transport', 'activity' => 'Activity'][$r['kind']] ?? 'Fees', 'Status' => 'status', 'By' => 'by_name'],
        ]);
    }

    /** Totals for the chosen dates (paid receipts only), by mode */
    public function receiptsTotals(string $slug)
    {
        $rows = $this->receiptFilter($this->db->table('fee_payments p')->select('p.mode, COUNT(*) n, SUM(p.amount) amount, SUM(p.discount) discount, SUM(p.fine) fine')
            ->where('p.status', 'Paid')->groupBy('p.mode'))->get()->getResultArray();

        // carried-forward dues are not money received: listed, but left out of the total
        $cash = array_filter($rows, static fn ($r) => $r['mode'] !== \App\Libraries\Fees::CARRY_MODE);

        return $this->response->setJSON(['rows' => $rows, 'total' => array_sum(array_column($cash, 'amount')), 'count' => array_sum(array_column($cash, 'n'))]);
    }

    /* ---------------------------------------------------------- fee due list (defaulters) */

    public function due(string $slug)
    {
        return $this->render('fee_due', ['title' => 'Fee due list', 'page' => 'fee-due', 'classes' => $this->classes(),
            'sections' => $this->db->query('SELECT sec.id, sec.name, sec.class_id, c.name class_name FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ? ORDER BY c.sort_order, sec.name', [$this->sid()])->getResultArray()]);
    }

    /** Students with money due up to a date, split into school fees, transport and hostel */
    protected function dueBuilder()
    {
        $r    = $this->request;
        $till = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->getGet('till')) ? $r->getGet('till') : date('Y-m-d');
        $left = 'f.amount - f.concession - f.paid - f.discount';
        $d    = "(SELECT f.enrollment_id,
                SUM(CASE WHEN h.is_transport = 0 AND h.hostel_only = 0 THEN {$left} ELSE 0 END) fee_due,
                SUM(CASE WHEN h.is_transport = 1 THEN {$left} ELSE 0 END) transport_due,
                SUM(CASE WHEN h.hostel_only = 1 THEN {$left} ELSE 0 END) hostel_due,
                SUM({$left}) total_due, MIN(f.due_on) oldest, COUNT(DISTINCT f.month_no) months,
                GROUP_CONCAT(DISTINCT f.month_no ORDER BY f.due_on) month_list
            FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id
            WHERE f.due_on <= " . $this->db->escape($till) . " AND {$left} > 0 GROUP BY f.enrollment_id) d";
        $b = $this->db->table('student_enrollments e')
            ->select('e.id, e.roll_no, st.id student_id, st.name, st.admission_no, st.father_name, st.father_phone, st.mother_phone, c.name class_name, sec.name section,
                d.fee_due, d.transport_due, d.hostel_due, d.total_due, d.oldest, d.months, d.month_list,
                (SELECT MAX(p.paid_on) FROM fee_payments p WHERE p.enrollment_id = e.id AND p.status = "Paid") last_paid', false)
            ->join($d, 'd.enrollment_id = e.id', 'inner', false)
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => (int) ($this->session['id'] ?? 0)])->whereIn('st.status', ['Active', 'Inactive']);
        ($v = (int) $r->getGet('class')) && $b->where('e.class_id', $v);
        ($v = (int) $r->getGet('section')) && $b->where('e.section_id', $v);
        if (is_numeric($m = $r->getGet('min')) && $m > 0) {
            $b->where('d.total_due >=', (float) $m);
        }
        $kind = (string) $r->getGet('kind');
        if (in_array($kind, ['fee', 'transport', 'hostel'], true)) {
            $b->where("d.{$kind}_due >", 0);
        }

        return $b;
    }

    public function dueList(string $slug)
    {
        $mn = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        return ServerTable::respond($this->dueBuilder(), [
            'search'  => ['st.name', 'st.admission_no', 'st.father_name', 'st.father_phone'],
            'sort'    => ['name' => 'st.name', 'class_name' => 'c.sort_order', 'total_due' => 'd.total_due', 'oldest' => 'd.oldest', 'months' => 'd.months', 'last_paid' => 'last_paid'],
            'default' => ['d.total_due', 'DESC'],
            'file'    => 'fee-due-list',
            'csv'     => ['Student' => 'name', 'Class' => 'class_name', 'Section' => 'section', 'Roll' => 'roll_no', 'Adm. no.' => 'admission_no', 'Father' => 'father_name',
                'Father’s number' => 'father_phone', 'Mother’s number' => 'mother_phone',
                'Months due' => fn ($r) => implode(', ', array_map(static fn ($x) => $mn[(int) $x] ?? $x, explode(',', (string) $r['month_list']))),
                'School fee due' => 'fee_due', 'Transport due' => 'transport_due', 'Hostel due' => 'hostel_due', 'Total due' => 'total_due',
                'Last paid on' => fn ($r) => $r['last_paid'] ? date('d-m-Y', strtotime($r['last_paid'])) : 'Never'],
        ]);
    }

    public function dueTotals(string $slug)
    {
        $sub = $this->dueBuilder()->getCompiledSelect();
        $t   = $this->db->query("SELECT COUNT(*) students, COALESCE(SUM(fee_due), 0) fee_due, COALESCE(SUM(transport_due), 0) transport_due, COALESCE(SUM(hostel_due), 0) hostel_due, COALESCE(SUM(total_due), 0) total_due FROM ({$sub}) q")->getRowArray();

        return $this->response->setJSON($t);
    }
}
