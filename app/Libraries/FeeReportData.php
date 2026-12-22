<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Fee & transport reports (and the U-DISE enrolment table). Every report returns
 *   ['cols' => [[key, label, type]], 'rows' => [...], 'totals' => [key => n], 'tiles' => [[label, value, money?]], 'note' => ?string]
 * type: text | money | int | date. Money columns are totalled.
 */
class FeeReportData
{
    /** key => [title, menu label, filters, what it shows] */
    public const REPORTS = [
        'yearly'          => ['Yearly Fee Report', 'Yearly Fee Report', ['class', 'section', 'kind', 'show'], 'Every student of the class with what was paid (or is due) in each month of the session'],
        'monthly-due'     => ['Monthly Fee Due Report', 'Monthly Fee Due Report', ['month', 'upto', 'class', 'section', 'kind'], 'Students with fees due for the chosen month (or up to it)'],
        'monthly-paid'    => ['Monthly Fee Paid Report', 'Monthly Fee Paid Report', ['month', 'class', 'section', 'kind'], 'What students have paid against the chosen month’s fees'],
        'monthly-bus'     => ['Monthly Bus Report (defaulters)', 'Monthly Bus Report', ['month', 'upto', 'class', 'section', 'area'], 'Students with bus fees due for the month (or up to it), with their area'],
        'defaulters'      => ['Fee Report (defaulters up to a month)', 'Fee Report', ['month', 'class', 'section', 'kind', 'min'], 'Students with fees due up to the chosen month, months pending and parents’ numbers'],
        'paid-download'   => ['Download Fee Paid Report', 'Download Fee Paid Reports', ['from', 'to', 'class', 'section', 'kind'], 'Student-wise money received between two dates, one column per fee head – download as CSV'],
        'daily'           => ['Daily Collection Report', 'Daily Collection Report', ['from', 'to', 'mode', 'kind'], 'Every receipt of the day(s) with mode and collector; totals by mode'],
        'daily-print'     => ['Daily Collection (print)', 'Print Daily Collection Reports', ['from', 'to', 'kind'], 'The day’s receipts grouped by payment mode with sub-totals – for printing and signing'],
        'day-summary'     => ['Day Fees Summary', 'Day Fees Summary', ['from', 'to', 'kind'], 'One line a day: receipts, money by mode, discount, fine, total and cancelled'],
        'voucher'         => ['Voucher Report', 'Voucher Report', ['from', 'to', 'mode', 'kind', 'class'], 'Receipt-wise with the amount of each fee head'],
        'cancelled'       => ['Cancelled Fees Report', 'Cancelled Fees Report', ['from', 'to', 'kind'], 'Receipts cancelled in the dates, with reason and who cancelled'],
        'head-due'        => ['Fee Due Headwise Report', 'Fee Due Headwise Report', ['month', 'kind'], 'Class-wise money due up to a month, one column per fee head'],
        'head-paid'       => ['Fee Paid Headwise Report', 'Fee Paid Headwise Report', ['from', 'to', 'kind'], 'Class-wise money received between two dates, one column per fee head'],
        'head-paid-new'   => ['Fee Paid Headwise Report (summary)', 'Fee Paid Headwise Report New', ['from', 'to', 'class', 'kind'], 'Each fee head: billed for the session, concession, received in the dates, received in all, discount and still due'],
        'concession-head' => ['Fee Concession Report (headwise)', 'Fee Concession Report', ['class', 'kind'], 'Concession given on each fee head, class by class, and the number of students'],
        'bus-due'         => ['Bus Due Report', 'Bus Due Report', ['month', 'class', 'section', 'area'], 'Students with bus fees due up to a month, area and months pending'],
        'bus-paid'        => ['Bus Paid Report', 'Bus Paid Report', ['from', 'to', 'class', 'section', 'area'], 'Bus fees received between two dates, student-wise with area'],
        'bus-monthly'     => ['Monthly Busfee Report', 'Monthly Busfee Report', ['class', 'section', 'area', 'show'], 'Every bus student with the bus fee paid (or due) in each month of the session'],
        'udise'           => ['U-DISE Enrolment Report', 'U-Dise Report', ['gender_cat'], 'Class-wise enrolment by social category (General / SC / ST / OBC) and gender, as asked in U-DISE+'],
    ];

    private array $months;

    public function __construct(private BaseConnection $db, private int $school, private int $session, private array $q)
    {
    }

    /* --------------------------------------------------------------- helpers */

    /** month_no => 'Apr 2026' in session order */
    public function months(): array
    {
        if (! isset($this->months)) {
            $this->months = [];
            foreach ($this->db->query('SELECT month_no, year FROM session_months WHERE school_id = ? AND session_id = ? ORDER BY position', [$this->school, $this->session])->getResultArray() as $m) {
                $this->months[(int) $m['month_no']] = date('M Y', mktime(0, 0, 0, (int) $m['month_no'], 1, (int) $m['year']));
            }
        }

        return $this->months;
    }

    /** months of the session up to (and including) the chosen one */
    private function monthsUpto(int $m): array
    {
        $out = [];
        foreach (array_keys($this->months()) as $k) {
            $out[] = $k;
            if ($k === $m) {
                break;
            }
        }

        return $out;
    }

    private function g(string $k): string
    {
        return trim((string) ($this->q[$k] ?? ''));
    }

    private function date(string $k, string $def): string
    {
        $v = $this->g($k);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : $def;
    }

    private function month(): int
    {
        $m = (int) $this->g('month');
        if (! isset($this->months()[$m])) {
            $m = (int) date('n');
            isset($this->months()[$m]) || $m = (int) (array_key_last($this->months()) ?? date('n'));
        }

        return $m;
    }

    /** students of the session: school / class / section / permission scope */
    private function enrWhere(string $e = 'e'): string
    {
        $w = " {$e}.school_id = " . $this->school . " AND {$e}.session_id = " . $this->session;
        ($v = (int) $this->g('class')) && $w .= " AND {$e}.class_id = {$v}";
        ($v = (int) $this->g('section')) && $w .= " AND {$e}.section_id = {$v}";

        return $w . Permissions::scopeSql("{$e}.section_id");
    }

    private function headWhere(string $h = 'h', ?string $force = null): string
    {
        $k = $force ?? $this->g('kind');

        return $k === 'fees' ? " AND {$h}.is_transport = 0" : ($k === 'transport' ? " AND {$h}.is_transport = 1" : '');
    }

    private function areaJoin(): array
    {
        $j = ' LEFT JOIN student_transport stt ON stt.enrollment_id = e.id LEFT JOIN transport_areas ta ON ta.id = stt.area_id';
        $w = ($v = (int) $this->g('area')) ? " AND stt.area_id = {$v}" : '';

        return [$j, $w];
    }

    private function phone(?string $p): ?string
    {
        return Permissions::phonesVisible() ? $p : Permissions::maskPhone($p);
    }

    private static function stuCols(bool $area = false): array
    {
        $c = [['adm', 'Adm. no.', 'text'], ['name', 'Student', 'text'], ['cls', 'Class', 'text'], ['roll', 'Roll', 'text']];
        $area && $c[] = ['area', 'Area', 'text'];

        return $c;
    }

    private const STU = 'st.admission_no adm, st.name, CONCAT(c.name, "-", sec.name) cls, e.roll_no roll, st.father_name father, st.father_phone phone';
    private const STU_JOIN = ' JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id';
    private const ORDER = ' ORDER BY c.sort_order, c.id, sec.name, e.roll_no IS NULL, e.roll_no + 0, st.name';
    private const LEFT = '(f.amount - f.concession - f.paid - f.discount)';

    private function paidWhere(string $p = 'p'): string
    {
        $from = $this->date('from', date('Y-m-d'));
        $to   = $this->date('to', $from);
        $to < $from && [$from, $to] = [$to, $from];
        $w = " {$p}.school_id = {$this->school} AND {$p}.status = 'Paid' AND {$p}.mode <> " . $this->db->escape(Fees::CARRY_MODE)
            . " AND {$p}.paid_on BETWEEN " . $this->db->escape($from) . ' AND ' . $this->db->escape($to);
        ($m = $this->g('mode')) !== '' && $w .= " AND {$p}.mode = " . $this->db->escape($m);

        return $w;
    }

    private function heads(?string $force = null): array
    {
        $k = $force ?? $this->g('kind');
        $b = $this->db->table('fee_heads')->select('id, name')->where('school_id', $this->school);
        $k === 'fees' && $b->where('is_transport', 0);
        $k === 'transport' && $b->where('is_transport', 1);

        return $b->orderBy('sort_order, id')->get()->getResultArray();
    }

    private function out(array $cols, array $rows, array $extra = []): array
    {
        $tot = [];
        foreach ($cols as $c) {
            if (in_array($c[2], ['money', 'int'], true) && empty($c[3])) {
                $tot[$c[0]] = round(array_sum(array_map(static fn ($r) => empty($r['_sub']) ? (float) ($r[$c[0]] ?? 0) : 0, $rows)), 2);
            }
        }

        return ['cols' => array_map(static fn ($c) => ['key' => $c[0], 'label' => $c[1], 'type' => $c[2]], $cols), 'rows' => $rows, 'totals' => $tot] + $extra;
    }

    public function run(string $key): array
    {
        return match ($key) {
            'yearly'          => $this->matrix(null),
            'bus-monthly'     => $this->matrix('transport'),
            'monthly-due'     => $this->monthDue(null),
            'monthly-bus'     => $this->monthDue('transport'),
            'monthly-paid'    => $this->monthPaid(),
            'defaulters'      => $this->defaulters(null),
            'bus-due'         => $this->defaulters('transport'),
            'paid-download'   => $this->studentHeadsPaid(null),
            'bus-paid'        => $this->studentHeadsPaid('transport'),
            'daily'           => $this->daily(false),
            'daily-print'     => $this->daily(true),
            'day-summary'     => $this->daySummary(),
            'voucher'         => $this->voucher(),
            'cancelled'       => $this->cancelled(),
            'head-due'        => $this->headDue(),
            'head-paid'       => $this->headPaid(),
            'head-paid-new'   => $this->headSummary(),
            'concession-head' => $this->concessionHead(),
            'udise'           => $this->udise(),
        };
    }

    /* --------------------------------------------------------------- reports */

    /** student × month: paid (or due / billed) in each month */
    private function matrix(?string $force): array
    {
        $show  = in_array($this->g('show'), ['paid', 'due', 'billed'], true) ? $this->g('show') : 'paid';
        $bus   = $force === 'transport';
        [$aj, $aw] = $bus ? $this->areaJoin() : ['', ''];
        $rows  = $this->db->query('SELECT e.id, ' . self::STU . ($bus ? ', ta.name area' : '') . ' FROM student_enrollments e' . self::STU_JOIN . $aj . ' WHERE' . $this->enrWhere() . $aw
            . ($bus ? ' AND e.id IN (SELECT f.enrollment_id FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id WHERE h.is_transport = 1)' : ' AND st.status IN ("Active", "Inactive", "Left")') . self::ORDER)->getResultArray();
        $ids   = array_map(static fn ($r) => (int) $r['id'], $rows);
        $cells = [];
        if ($ids) {
            foreach ($this->db->query('SELECT f.enrollment_id, f.month_no, SUM(f.amount - f.concession) billed, SUM(f.paid) paid, SUM(f.discount) disc, SUM(' . self::LEFT . ') due
                FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id WHERE f.enrollment_id IN (' . implode(',', $ids) . ')' . $this->headWhere('h', $force) . ' GROUP BY f.enrollment_id, f.month_no')->getResultArray() as $c) {
                $cells[(int) $c['enrollment_id']][(int) $c['month_no']] = $c;
            }
        }
        $cols = self::stuCols($bus);
        foreach ($this->months() as $m => $l) {
            $cols[] = ['m' . $m, substr($l, 0, 3), 'money'];
        }
        array_push($cols, ['billed', 'Billed', 'money'], ['paid', 'Paid', 'money'], ['disc', 'Discount', 'money'], ['due', 'Due', 'money']);
        foreach ($rows as &$r) {
            $c = $cells[(int) $r['id']] ?? [];
            foreach (array_keys($this->months()) as $m) {
                $r['m' . $m] = isset($c[$m]) ? round((float) $c[$m][$show === 'billed' ? 'billed' : ($show === 'due' ? 'due' : 'paid')], 2) : null;
            }
            $r['billed'] = round(array_sum(array_column($c, 'billed')), 2);
            $r['paid']   = round(array_sum(array_column($c, 'paid')), 2);
            $r['disc']   = round(array_sum(array_column($c, 'disc')), 2);
            $r['due']    = round(array_sum(array_column($c, 'due')), 2);
        }
        unset($r);

        return $this->out($cols, $rows, ['note' => 'Month columns show the amount ' . ['paid' => 'paid', 'due' => 'still due', 'billed' => 'billed (after concession)'][$show] . ' for that month' . ($bus ? ' (bus fee)' : '') . '.']);
    }

    /** students with dues for a month (or up to it) */
    private function monthDue(?string $force): array
    {
        $m    = $this->month();
        $ms   = $this->g('upto') ? $this->monthsUpto($m) : [$m];
        $bus  = $force === 'transport';
        [$aj, $aw] = $bus ? $this->areaJoin() : ['', ''];
        $rows = $this->db->query('SELECT e.id, ' . self::STU . ($bus ? ', ta.name area' : '') . ', SUM(f.amount) amount, SUM(f.concession) conc, SUM(f.paid) paid, SUM(f.discount) disc, SUM(' . self::LEFT . ') due,
                GROUP_CONCAT(DISTINCT IF(' . self::LEFT . ' > 0, f.month_no, NULL)) mlist
            FROM student_enrollments e' . self::STU_JOIN . $aj . ' JOIN student_fees f ON f.enrollment_id = e.id JOIN fee_heads h ON h.id = f.fee_head_id
            WHERE' . $this->enrWhere() . $aw . $this->headWhere('h', $force) . ' AND st.status IN ("Active", "Inactive") AND f.month_no IN (' . implode(',', $ms ?: [0]) . ')
            GROUP BY e.id HAVING due > 0' . self::ORDER)->getResultArray();
        foreach ($rows as &$r) {
            $r['phone']  = $this->phone($r['phone']);
            $r['months'] = $this->monthNames($r['mlist']);
        }
        unset($r);
        $cols = array_merge(self::stuCols($bus), [['father', 'Father', 'text'], ['phone', 'Phone', 'text'], ['months', 'Months due', 'text'], ['amount', 'Fees', 'money'], ['conc', 'Concession', 'money'], ['paid', 'Paid', 'money'], ['disc', 'Discount', 'money'], ['due', 'Due', 'money']]);

        return $this->out($cols, $rows, ['note' => ($this->g('upto') ? 'Up to ' : 'For ') . ($this->months()[$m] ?? '') . ($bus ? ' · bus fees' : '')]);
    }

    private function monthNames(?string $list): string
    {
        $n = [];
        foreach (array_filter(explode(',', (string) $list)) as $x) {
            $n[(int) $x] = substr($this->months()[(int) $x] ?? (string) $x, 0, 3);
        }
        $o = [];
        foreach (array_keys($this->months()) as $k) {
            isset($n[$k]) && $o[] = $n[$k];
        }

        return implode(', ', $o);
    }

    /** money received against one month's fees */
    private function monthPaid(): array
    {
        $m    = $this->month();
        $rows = $this->db->query('SELECT e.id, ' . self::STU . ', SUM(f.amount - f.concession) billed, SUM(f.paid) paid, SUM(f.discount) disc, SUM(' . self::LEFT . ') due,
                (SELECT GROUP_CONCAT(DISTINCT p.receipt_no ORDER BY p.id SEPARATOR ", ") FROM fee_receipt_lines rl JOIN fee_payments p ON p.id = rl.payment_id AND p.status = "Paid"
                  JOIN student_fees f2 ON f2.id = rl.student_fee_id WHERE f2.enrollment_id = e.id AND rl.month_no = ' . $m . ') receipts
            FROM student_enrollments e' . self::STU_JOIN . ' JOIN student_fees f ON f.enrollment_id = e.id JOIN fee_heads h ON h.id = f.fee_head_id
            WHERE' . $this->enrWhere() . $this->headWhere() . ' AND f.month_no = ' . $m . ' GROUP BY e.id HAVING paid > 0 OR disc > 0' . self::ORDER)->getResultArray();
        $cols = array_merge(self::stuCols(), [['billed', 'Fees (after concession)', 'money'], ['paid', 'Paid', 'money'], ['disc', 'Discount', 'money'], ['due', 'Still due', 'money'], ['receipts', 'Receipts', 'text']]);

        return $this->out($cols, $rows, ['note' => 'Fees of ' . ($this->months()[$m] ?? '')]);
    }

    /** dues up to a month */
    private function defaulters(?string $force): array
    {
        $m    = $this->month();
        $ms   = $this->monthsUpto($m);
        $bus  = $force === 'transport';
        [$aj, $aw] = $bus ? $this->areaJoin() : ['', ''];
        $rows = $this->db->query('SELECT e.id, ' . self::STU . ($bus ? ', ta.name area' : '') . ', st.mother_phone mphone, SUM(' . self::LEFT . ') due, COUNT(DISTINCT f.month_no) n,
                GROUP_CONCAT(DISTINCT f.month_no) mlist,
                (SELECT MAX(p.paid_on) FROM fee_payments p WHERE p.enrollment_id = e.id AND p.status = "Paid") last_paid
            FROM student_enrollments e' . self::STU_JOIN . $aj . ' JOIN student_fees f ON f.enrollment_id = e.id JOIN fee_heads h ON h.id = f.fee_head_id
            WHERE' . $this->enrWhere() . $aw . $this->headWhere('h', $force) . ' AND st.status IN ("Active", "Inactive") AND f.month_no IN (' . implode(',', $ms ?: [0]) . ') AND ' . self::LEFT . ' > 0
            GROUP BY e.id' . (is_numeric($this->g('min')) && (float) $this->g('min') > 0 ? ' HAVING due >= ' . (float) $this->g('min') : '') . self::ORDER)->getResultArray();
        foreach ($rows as &$r) {
            $r['phone']  = $this->phone($r['phone']);
            $r['mphone'] = $this->phone($r['mphone']);
            $r['months'] = $this->monthNames($r['mlist']);
        }
        unset($r);
        $cols = array_merge(self::stuCols($bus), [['father', 'Father', 'text'], ['phone', 'Father’s no.', 'text'], ['mphone', 'Mother’s no.', 'text'], ['months', 'Months pending', 'text'], ['n', 'Months', 'int', true], ['due', 'Due', 'money'], ['last_paid', 'Last paid', 'date']]);

        return $this->out($cols, $rows, ['note' => 'Due up to ' . ($this->months()[$m] ?? '') . ($bus ? ' · bus fees' : '')]);
    }

    /** student-wise money received in dates, one column per head */
    private function studentHeadsPaid(?string $force): array
    {
        $bus   = $force === 'transport';
        [$aj, $aw] = $bus ? $this->areaJoin() : ['', ''];
        $heads = $this->heads($force);
        $data  = $this->db->query('SELECT e.id, rl.fee_head_id, SUM(rl.paid) paid, SUM(rl.discount) disc, GROUP_CONCAT(DISTINCT rl.month_no) mlist
            FROM fee_payments p JOIN fee_receipt_lines rl ON rl.payment_id = p.id JOIN fee_heads h ON h.id = rl.fee_head_id JOIN student_enrollments e ON e.id = p.enrollment_id
            WHERE' . $this->paidWhere() . $this->headWhere('h', $force) . ' AND' . $this->enrWhere() . ' GROUP BY e.id, rl.fee_head_id')->getResultArray();
        $by = [];
        foreach ($data as $d) {
            $by[(int) $d['id']][(int) $d['fee_head_id']] = $d;
        }
        $rows = $by ? $this->db->query('SELECT e.id, ' . self::STU . ($bus ? ', ta.name area' : '') . ' FROM student_enrollments e' . self::STU_JOIN . $aj . ' WHERE e.id IN (' . implode(',', array_keys($by)) . ')' . $aw . self::ORDER)->getResultArray() : [];
        $cols = self::stuCols($bus);
        $bus && $cols[] = ['months', 'Months', 'text'];
        foreach ($heads as $h) {
            $cols[] = ['h' . $h['id'], $h['name'], 'money'];
        }
        array_push($cols, ['disc', 'Discount', 'money'], ['total', 'Total received', 'money']);
        foreach ($rows as &$r) {
            $x = $by[(int) $r['id']];
            foreach ($heads as $h) {
                $r['h' . $h['id']] = isset($x[(int) $h['id']]) ? round((float) $x[(int) $h['id']]['paid'], 2) : null;
            }
            $r['disc']   = round(array_sum(array_column($x, 'disc')), 2);
            $r['total']  = round(array_sum(array_column($x, 'paid')), 2);
            $r['months'] = $this->monthNames(implode(',', array_column($x, 'mlist')));
        }
        unset($r);

        return $this->out(array_values(array_filter($cols, fn ($c) => ! str_starts_with($c[0], 'h') || array_filter(array_column($rows, $c[0])))), $rows);
    }

    /** receipts of the dates */
    private function daily(bool $grouped): array
    {
        $k    = $this->g('kind');
        $rows = $this->db->query('SELECT p.id, p.receipt_no, p.paid_on, p.mode, p.reference, p.heads_amount, p.discount, p.fine, p.amount, p.kind, st.admission_no adm, st.name, CONCAT(c.name, "-", sec.name) cls, u.name by_name, p.created_at
            FROM fee_payments p JOIN student_enrollments e ON e.id = p.enrollment_id' . self::STU_JOIN . ' LEFT JOIN users u ON u.id = p.created_by
            WHERE' . $this->paidWhere() . (in_array($k, ['fees', 'transport', 'activity'], true) ? ' AND p.kind = ' . $this->db->escape($k) : '') . Permissions::scopeSql('e.section_id')
            . ' ORDER BY ' . ($grouped ? 'p.mode, ' : '') . 'p.paid_on, p.id')->getResultArray();
        foreach ($rows as &$r) {
            $r['kind'] = ['transport' => 'Transport', 'activity' => 'Activity'][$r['kind']] ?? 'Fees';
        }
        unset($r);
        $modes = [];
        foreach ($rows as $r) {
            $modes[$r['mode']] = ($modes[$r['mode']] ?? 0) + (float) $r['amount'];
        }
        $tiles = array_map(static fn ($m, $v) => [$m, $v, true], array_keys($modes), $modes);
        if ($grouped) {   // sub-total row after each mode
            $out = [];
            $cur = null;
            $sum = [];
            foreach ($rows as $r) {
                if ($cur !== null && $r['mode'] !== $cur) {
                    $out[] = $sum;
                }
                if ($r['mode'] !== $cur) {
                    $cur = $r['mode'];
                    $sum = ['_sub' => 1, 'receipt_no' => $cur . ' total', 'heads_amount' => 0, 'discount' => 0, 'fine' => 0, 'amount' => 0];
                }
                foreach (['heads_amount', 'discount', 'fine', 'amount'] as $f) {
                    $sum[$f] += (float) $r[$f];
                }
                $out[] = $r;
            }
            $cur !== null && $out[] = $sum;
            $rows = $out;
        }
        $cols = [['receipt_no', 'Receipt', 'text'], ['paid_on', 'Date', 'date'], ['adm', 'Adm. no.', 'text'], ['name', 'Student', 'text'], ['cls', 'Class', 'text'], ['kind', 'For', 'text'], ['mode', 'Mode', 'text'], ['reference', 'Reference', 'text'],
            ['heads_amount', 'Fees', 'money'], ['discount', 'Discount', 'money'], ['fine', 'Fine', 'money'], ['amount', 'Received', 'money'], ['by_name', 'Collected by', 'text']];

        return $this->out($cols, $rows, ['tiles' => $tiles, 'sign' => $grouped]);
    }

    private function daySummary(): array
    {
        $k     = $this->g('kind');
        $kw    = in_array($k, ['fees', 'transport', 'activity'], true) ? ' AND p.kind = ' . $this->db->escape($k) : '';
        $data  = $this->db->query('SELECT p.paid_on d, p.mode, COUNT(*) n, SUM(p.amount) amt, SUM(p.discount) disc, SUM(p.fine) fine FROM fee_payments p JOIN student_enrollments e ON e.id = p.enrollment_id
            WHERE' . $this->paidWhere() . $kw . Permissions::scopeSql('e.section_id') . ' GROUP BY p.paid_on, p.mode ORDER BY p.paid_on')->getResultArray();
        $from  = $this->date('from', date('Y-m-d'));
        $to    = $this->date('to', $from);
        $canc  = array_column($this->db->query('SELECT p.paid_on d, COUNT(*) n FROM fee_payments p JOIN student_enrollments e ON e.id = p.enrollment_id WHERE p.school_id = ? AND p.status = "Cancelled" AND p.paid_on BETWEEN ? AND ?' . $kw . Permissions::scopeSql('e.section_id') . ' GROUP BY p.paid_on',
            [$this->school, min($from, $to), max($from, $to)])->getResultArray(), 'n', 'd');
        $modes = array_values(array_unique(array_column($data, 'mode')));
        $by    = [];
        foreach ($data as $r) {
            $x                    = &$by[$r['d']];
            $x['d']               = $r['d'];
            $x['n']               = ($x['n'] ?? 0) + (int) $r['n'];
            $x['m_' . md5($r['mode'])] = (float) $r['amt'];
            $x['disc']            = ($x['disc'] ?? 0) + (float) $r['disc'];
            $x['fine']            = ($x['fine'] ?? 0) + (float) $r['fine'];
            $x['total']           = ($x['total'] ?? 0) + (float) $r['amt'];
            unset($x);
        }
        foreach ($by as $d => &$x) {
            $x['canc'] = (int) ($canc[$d] ?? 0);
        }
        unset($x);
        $cols = [['d', 'Date', 'date'], ['n', 'Receipts', 'int']];
        foreach ($modes as $m) {
            $cols[] = ['m_' . md5($m), $m, 'money'];
        }
        array_push($cols, ['disc', 'Discount', 'money'], ['fine', 'Fine', 'money'], ['total', 'Total received', 'money'], ['canc', 'Cancelled', 'int']);

        return $this->out($cols, array_values($by));
    }

    private function voucher(): array
    {
        $k     = $this->g('kind');
        $heads = $this->heads(in_array($k, ['fees', 'transport'], true) ? $k : '');
        $pays  = $this->db->query('SELECT p.id, p.receipt_no, p.paid_on, p.mode, p.reference, p.discount, p.fine, p.adjustment, p.amount, st.admission_no adm, st.name, CONCAT(c.name, "-", sec.name) cls
            FROM fee_payments p JOIN student_enrollments e ON e.id = p.enrollment_id' . self::STU_JOIN . '
            WHERE' . $this->paidWhere() . (in_array($k, ['fees', 'transport', 'activity'], true) ? ' AND p.kind = ' . $this->db->escape($k) : '') . (($v = (int) $this->g('class')) ? ' AND e.class_id = ' . $v : '') . Permissions::scopeSql('e.section_id') . ' ORDER BY p.id')->getResultArray();
        $lines = [];
        if ($pays) {
            foreach ($this->db->query('SELECT payment_id, fee_head_id, SUM(paid) paid FROM fee_receipt_lines WHERE payment_id IN (' . implode(',', array_column($pays, 'id')) . ') GROUP BY payment_id, fee_head_id')->getResultArray() as $l) {
                $lines[(int) $l['payment_id']][(int) $l['fee_head_id']] = (float) $l['paid'];
            }
        }
        foreach ($pays as &$p) {
            foreach ($heads as $h) {
                $p['h' . $h['id']] = $lines[(int) $p['id']][(int) $h['id']] ?? null;
            }
        }
        unset($p);
        $cols = [['receipt_no', 'Voucher', 'text'], ['paid_on', 'Date', 'date'], ['adm', 'Adm. no.', 'text'], ['name', 'Student', 'text'], ['cls', 'Class', 'text'], ['mode', 'Mode', 'text']];
        foreach ($heads as $h) {
            array_filter(array_column($pays, 'h' . $h['id'])) && $cols[] = ['h' . $h['id'], $h['name'], 'money'];
        }
        array_push($cols, ['discount', 'Discount', 'money'], ['fine', 'Fine', 'money'], ['adjustment', 'Adjusted', 'money'], ['amount', 'Received', 'money']);

        return $this->out($cols, $pays);
    }

    private function cancelled(): array
    {
        $from = $this->date('from', date('Y-m-01'));
        $to   = $this->date('to', date('Y-m-d'));
        $k    = $this->g('kind');
        $rows = $this->db->query('SELECT p.receipt_no, p.paid_on, p.mode, p.amount, p.cancel_reason, p.cancelled_at, st.admission_no adm, st.name, CONCAT(c.name, "-", sec.name) cls, u.name by_name, cu.name cancel_by
            FROM fee_payments p JOIN student_enrollments e ON e.id = p.enrollment_id' . self::STU_JOIN . ' LEFT JOIN users u ON u.id = p.created_by LEFT JOIN users cu ON cu.id = p.cancelled_by
            WHERE p.school_id = ? AND p.status = "Cancelled" AND DATE(COALESCE(p.cancelled_at, p.paid_on)) BETWEEN ? AND ?' . (in_array($k, ['fees', 'transport', 'activity'], true) ? ' AND p.kind = ' . $this->db->escape($k) : '') . Permissions::scopeSql('e.section_id') . ' ORDER BY p.cancelled_at DESC',
            [$this->school, min($from, $to), max($from, $to)])->getResultArray();
        $cols = [['receipt_no', 'Receipt', 'text'], ['paid_on', 'Receipt date', 'date'], ['adm', 'Adm. no.', 'text'], ['name', 'Student', 'text'], ['cls', 'Class', 'text'], ['mode', 'Mode', 'text'], ['amount', 'Amount', 'money'],
            ['by_name', 'Collected by', 'text'], ['cancelled_at', 'Cancelled on', 'date'], ['cancel_by', 'Cancelled by', 'text'], ['cancel_reason', 'Reason', 'text']];

        return $this->out($cols, $rows, ['note' => 'Cancelled between ' . date('d-m-Y', strtotime(min($from, $to))) . ' and ' . date('d-m-Y', strtotime(max($from, $to)))]);
    }

    /** class × head */
    private function classHeads(array $data, array $heads, string $val): array
    {
        $by = [];
        foreach ($data as $d) {
            $x          = &$by[(int) $d['class_id']];
            $x['cls']   = $d['cls'];
            $x['h' . $d['fee_head_id']] = round((float) $d[$val], 2);
            $x['total'] = round(($x['total'] ?? 0) + (float) $d[$val], 2);
            isset($d['st']) && $x['st'] = max($x['st'] ?? 0, (int) $d['st']);
            unset($x);
        }
        $cols = [['cls', 'Class', 'text']];
        isset($data[0]['st']) && $cols[] = ['st', 'Students', 'int', true];
        foreach ($heads as $h) {
            in_array((string) $h['id'], array_map('strval', array_column($data, 'fee_head_id')), true) && $cols[] = ['h' . $h['id'], $h['name'], 'money'];
        }
        $cols[] = ['total', 'Total', 'money'];

        return $this->out($cols, array_values($by));
    }

    private function headDue(): array
    {
        $m    = $this->month();
        $data = $this->db->query('SELECT c.id class_id, c.name cls, f.fee_head_id, SUM(' . self::LEFT . ') due, COUNT(DISTINCT e.id) st
            FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id JOIN student_enrollments e ON e.id = f.enrollment_id JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id
            WHERE' . $this->enrWhere() . $this->headWhere() . ' AND st.status IN ("Active", "Inactive") AND f.month_no IN (' . implode(',', $this->monthsUpto($m) ?: [0]) . ') AND ' . self::LEFT . ' > 0
            GROUP BY c.id, f.fee_head_id ORDER BY c.sort_order, c.id')->getResultArray();
        foreach ($data as &$d) {
            unset($d['st']);
        }
        unset($d);

        return $this->classHeads($data, $this->heads(), 'due') + ['note' => 'Due up to ' . ($this->months()[$m] ?? '')];
    }

    private function headPaid(): array
    {
        $data = $this->db->query('SELECT c.id class_id, c.name cls, rl.fee_head_id, SUM(rl.paid) paid
            FROM fee_payments p JOIN fee_receipt_lines rl ON rl.payment_id = p.id JOIN fee_heads h ON h.id = rl.fee_head_id JOIN student_enrollments e ON e.id = p.enrollment_id JOIN classes c ON c.id = e.class_id
            WHERE' . $this->paidWhere() . $this->headWhere() . Permissions::scopeSql('e.section_id') . ' GROUP BY c.id, rl.fee_head_id ORDER BY c.sort_order, c.id')->getResultArray();

        return $this->classHeads($data, $this->heads(), 'paid');
    }

    private function headSummary(): array
    {
        $ew   = $this->enrWhere();
        $rows = $this->db->query('SELECT h.id, h.name, SUM(f.amount) amount, SUM(f.concession) conc, SUM(f.paid) paid_all, SUM(f.discount) disc, SUM(' . self::LEFT . ') due, COUNT(DISTINCT f.enrollment_id) st
            FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id JOIN student_enrollments e ON e.id = f.enrollment_id WHERE' . $ew . $this->headWhere() . ' GROUP BY h.id ORDER BY h.sort_order, h.id')->getResultArray();
        $rng  = array_column($this->db->query('SELECT rl.fee_head_id, SUM(rl.paid) paid FROM fee_payments p JOIN fee_receipt_lines rl ON rl.payment_id = p.id JOIN student_enrollments e ON e.id = p.enrollment_id
            WHERE' . $this->paidWhere() . ' AND' . $ew . ' GROUP BY rl.fee_head_id')->getResultArray(), 'paid', 'fee_head_id');
        foreach ($rows as &$r) {
            $r['paid_rng'] = round((float) ($rng[$r['id']] ?? 0), 2);
        }
        unset($r);
        $cols = [['name', 'Fee head', 'text'], ['st', 'Students', 'int', true], ['amount', 'Billed (session)', 'money'], ['conc', 'Concession', 'money'], ['paid_rng', 'Received in dates', 'money'], ['paid_all', 'Received (all)', 'money'], ['disc', 'Discount', 'money'], ['due', 'Still due', 'money']];

        return $this->out($cols, $rows);
    }

    private function concessionHead(): array
    {
        $data = $this->db->query('SELECT c.id class_id, c.name cls, f.fee_head_id, SUM(f.concession) conc, COUNT(DISTINCT IF(f.concession > 0, e.id, NULL)) st
            FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id JOIN student_enrollments e ON e.id = f.enrollment_id JOIN classes c ON c.id = e.class_id
            WHERE' . $this->enrWhere() . $this->headWhere() . ' AND f.concession > 0 GROUP BY c.id, f.fee_head_id ORDER BY c.sort_order, c.id')->getResultArray();
        $st   = array_column($this->db->query('SELECT e.class_id, COUNT(DISTINCT e.id) n FROM student_fees f JOIN fee_heads h ON h.id = f.fee_head_id JOIN student_enrollments e ON e.id = f.enrollment_id WHERE' . $this->enrWhere() . $this->headWhere() . ' AND f.concession > 0 GROUP BY e.class_id')->getResultArray(), 'n', 'class_id');
        foreach ($data as &$d) {
            $d['st'] = $st[$d['class_id']] ?? 0;
        }
        unset($d);

        return $this->classHeads($data, $this->heads(), 'conc') + ['note' => 'Students = students with any concession in the class'];
    }

    /** U-DISE: class × social category × boys / girls */
    private function udise(): array
    {
        $cats = ['General', 'SC', 'ST', 'OBC'];
        $data = $this->db->query('SELECT c.id class_id, c.name cls, UPPER(TRIM(COALESCE(st.category, ""))) cat, LOWER(COALESCE(st.gender, "")) g, COUNT(*) n
            FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id
            WHERE' . $this->enrWhere() . ' AND st.status IN ("Active", "Inactive") GROUP BY c.id, cat, g ORDER BY c.sort_order, c.id')->getResultArray();
        $norm = static function (string $c) {
            return match (true) {
                in_array($c, ['GEN', 'GENERAL', 'OPEN', 'GM', 'UR'], true) => 'General',
                $c === 'SC' => 'SC', $c === 'ST' => 'ST',
                str_starts_with($c, 'OBC') || in_array($c, ['BC', 'MBC', 'SEBC', '2A', '2B', '3A', '3B', 'CAT-1', 'CATEGORY-1'], true) => 'OBC',
                $c === '' => 'Not set',
                default => 'Other',
            };
        };
        $by   = [];
        $seen = [];
        foreach ($data as $d) {
            $c                  = $norm($d['cat']);
            $g                  = str_starts_with($d['g'], 'f') || str_starts_with($d['g'], 'g') ? 'g' : (str_starts_with($d['g'], 'm') || str_starts_with($d['g'], 'b') ? 'b' : 'o');
            $k                  = md5($c);
            $x                  = &$by[(int) $d['class_id']];
            $x['cls']           = $d['cls'];
            $x[$k . $g]         = ($x[$k . $g] ?? 0) + (int) $d['n'];
            $x['t' . $g]        = ($x['t' . $g] ?? 0) + (int) $d['n'];
            $x['tt']            = ($x['tt'] ?? 0) + (int) $d['n'];
            $seen[$c]           = 1;
            unset($x);
        }
        $show = array_merge($cats, array_values(array_intersect(['Other', 'Not set'], array_keys($seen))));
        $cols = [['cls', 'Class', 'text']];
        foreach ($show as $c) {
            array_push($cols, [md5($c) . 'b', $c . ' boys', 'int'], [md5($c) . 'g', $c . ' girls', 'int']);
        }
        array_push($cols, ['tb', 'Total boys', 'int'], ['tg', 'Total girls', 'int'], ['tt', 'Total', 'int']);
        $rows = array_values($by);
        foreach ($rows as &$r) {
            foreach ($cols as $c) {
                $c[2] === 'int' && $r[$c[0]] ??= 0;
            }
        }
        unset($r);

        return $this->out($cols, $rows, ['note' => isset($seen['Not set']) ? 'Some students have no category – set it in the student’s profile (or Bulk Update) so they are counted correctly.' : null]);
    }
}
