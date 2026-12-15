<?php

namespace App\Controllers\School;

use App\Libraries\Fees;

/**
 * School admin dashboard: a "today at school" board, then fees, attendance, logins and the school calendar.
 * The page loads light; each panel asks dashboard/data?part=… (cached 2 minutes per school; fresh=1 skips the cache).
 */
class Dashboard extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    public function index(string $slug)
    {
        $sid = $this->sid();
        $ses = $this->ses();
        $k = cache('dash_top_' . $sid . '_' . $ses . '_' . date('Ymd'));
        if (! is_array($k)) {
            $k = $this->db->query('SELECT COUNT(*) students, SUM(DATE_FORMAT(st.dob, "%m-%d") = ?) birthdays FROM student_enrollments e JOIN students st ON st.id = e.student_id
                WHERE e.school_id = ? AND e.session_id = ? AND e.status = "Studying" AND st.status = "Active"', [date('m-d'), $sid, $ses])->getRowArray();
            cache()->save('dash_top_' . $sid . '_' . $ses . '_' . date('Ymd'), $k, 120);
        }

        return $this->render('dashboard', ['title' => 'Dashboard', 'page' => 'dashboard', 'k' => $k]);
    }

    /** JSON for one panel */
    public function data(string $slug)
    {
        $part = (string) $this->request->getGet('part');
        $arg  = (string) ($this->request->getGet('date') ?: $this->request->getGet('month'));
        if ($part === 'att' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $arg)) {
            $arg = date('Y-m-d');
        }
        if ($part === 'att' && $arg > date('Y-m-d')) {
            $arg = date('Y-m-d');
        }
        if ($part === 'cal' && ! preg_match('/^\d{4}-\d{2}$/', $arg)) {
            $arg = date('Y-m');
        }
        $fn = ['fees' => 'fees', 'detail' => 'feesDetail', 'monthly' => 'monthly', 'att' => 'attendance', 'logins' => 'logins', 'cal' => 'calendar'][$part] ?? null;
        if (! $fn) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Unknown part']);
        }
        $key = 'dash_' . $part . '_' . $this->sid() . '_' . $this->ses() . '_' . preg_replace('/\W/', '', $arg) . '_' . date('Ymd');
        $out = $this->request->getGet('fresh') ? null : cache($key);
        if (! is_array($out)) {
            $out = $this->{$fn}($arg) + ['asOf' => date('Y-m-d H:i:s')];
            cache()->save($key, $out, 120);
        }

        return $this->response->setJSON($out);
    }

    /* ------------------------------------------------------------------ fees */

    /** Bill lines of this session: alias f, joined to enrollment e */
    protected function lines(): string
    {
        return 'FROM student_fees f JOIN student_enrollments e ON e.id = f.enrollment_id WHERE e.school_id = ' . $this->sid() . ' AND e.session_id = ' . $this->ses();
    }

    /** Money really received (not cancelled, not a carry-forward note) */
    protected function received(): string
    {
        return "FROM fee_payments p WHERE p.school_id = " . $this->sid() . " AND p.status = 'Paid' AND p.mode <> " . $this->db->escape(Fees::CARRY_MODE);
    }

    protected function fees(string $_): array
    {
        $mEnd = date('Y-m-t');
        $mSt  = date('Y-m-01');
        $t    = date('Y-m-d');
        $b = $this->db->query('SELECT
                COALESCE(SUM(CASE WHEN f.due_on <= ? THEN f.amount - f.concession END), 0) total,
                COALESCE(SUM(CASE WHEN f.due_on <= ? THEN f.paid + f.discount END), 0) paid,
                COALESCE(SUM(CASE WHEN f.due_on < ? THEN f.amount - f.concession - f.paid - f.discount END), 0) earlier,
                COALESCE(SUM(CASE WHEN f.due_on BETWEEN ? AND ? THEN f.amount - f.concession - f.paid - f.discount END), 0) this_month,
                COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) session_due ' . $this->lines(), [$mEnd, $mEnd, $mSt, $mSt, $mEnd])->getRowArray();
        $r = $this->db->query('SELECT COALESCE(SUM(CASE WHEN p.paid_on = ? THEN p.amount END), 0) today, COALESCE(SUM(CASE WHEN p.paid_on >= ? THEN p.amount END), 0) month,
                COALESCE(SUM(CASE WHEN p.session_id = ? THEN p.amount END), 0) session ' . $this->received(), [$t, $mSt, $this->ses()])->getRowArray();
        $daily = array_column($this->db->query('SELECT p.paid_on d, SUM(p.amount) a ' . $this->received() . ' AND p.paid_on > ? GROUP BY p.paid_on', [date('Y-m-d', strtotime('-30 days'))])->getResultArray(), 'a', 'd');
        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $d      = date('Y-m-d', strtotime("-{$i} days"));
            $days[] = ['date' => $d, 'amount' => (float) ($daily[$d] ?? 0)];
        }
        $heads = [];
        foreach (['today' => [$t, $t], 'month' => [$mSt, $t], 'session' => null] as $k => $range) {
            $w = $range ? 'p.paid_on BETWEEN ' . $this->db->escape($range[0]) . ' AND ' . $this->db->escape($range[1]) : 'p.session_id = ' . $this->ses();
            $heads[$k] = $this->db->query('SELECT h.name head, SUM(rl.paid) amount FROM fee_receipt_lines rl JOIN fee_payments p ON p.id = rl.payment_id JOIN fee_heads h ON h.id = rl.fee_head_id
                WHERE p.school_id = ? AND p.status = "Paid" AND p.mode <> ? AND ' . $w . ' GROUP BY h.id, h.name HAVING amount > 0 ORDER BY amount DESC', [$this->sid(), Fees::CARRY_MODE])->getResultArray();
        }

        return ['month' => ['name' => date('F')],
            'bills' => ['tillNow' => ['total' => (float) $b['total'], 'paid' => (float) $b['paid'], 'due' => max(0, (float) $b['total'] - (float) $b['paid'])],
                'earlier' => (float) $b['earlier'], 'thisMonth' => (float) $b['this_month'], 'session' => ['due' => (float) $b['session_due']]],
            'collected' => array_map('floatval', $r), 'daily' => $days, 'heads' => $heads];
    }

    protected function monthly(string $_): array
    {
        $months = $this->db->query('SELECT month_no, year, position FROM session_months WHERE school_id = ? AND session_id = ? ORDER BY position', [$this->sid(), $this->ses()])->getResultArray();
        $sum = array_column($this->db->query('SELECT f.month_no, SUM(f.amount - f.concession) billed, SUM(f.paid + f.discount) paid, SUM(f.amount - f.concession - f.paid - f.discount) due ' . $this->lines() . ' GROUP BY f.month_no')->getResultArray(), null, 'month_no');
        $out = [];
        $cur = 0;
        foreach ($months as $m) {
            $s = $sum[$m['month_no']] ?? null;
            if (sprintf('%04d-%02d', $m['year'], $m['month_no']) <= date('Y-m')) {
                $cur = (int) $m['position'];
            }
            $out[] = ['label' => date('M', mktime(0, 0, 0, (int) $m['month_no'], 1)) . ' ' . substr((string) $m['year'], 2), 'pos' => (int) $m['position'],
                'billed' => (float) ($s['billed'] ?? 0), 'paid' => (float) ($s['paid'] ?? 0), 'due' => (float) ($s['due'] ?? 0)];
        }

        return ['months' => array_values(array_filter($out, static fn ($m) => $m['billed'] > 0)), 'curPos' => $cur];
    }

    protected function feesDetail(string $_): array
    {
        $mEnd = $this->db->escape(date('Y-m-t'));
        $def = $this->db->query("SELECT st.name, st.admission_no, e.id enr, CONCAT(c.name, '-', sec.name) class, SUM(f.amount - f.concession - f.paid - f.discount) due
            FROM student_fees f JOIN student_enrollments e ON e.id = f.enrollment_id JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE e.school_id = ? AND e.session_id = ? AND f.due_on <= {$mEnd} GROUP BY e.id HAVING due > 0 ORDER BY due DESC LIMIT 12", [$this->sid(), $this->ses()])->getResultArray();
        $cls = $this->db->query("SELECT c.name class, COUNT(DISTINCT e.id) students,
                COALESCE(SUM(CASE WHEN f.due_on <= {$mEnd} THEN f.amount - f.concession END), 0) total,
                COALESCE(SUM(CASE WHEN f.due_on <= {$mEnd} THEN f.paid + f.discount END), 0) paid,
                COALESCE(SUM(CASE WHEN f.due_on <= {$mEnd} THEN f.amount - f.concession - f.paid - f.discount END), 0) due
            FROM student_enrollments e JOIN classes c ON c.id = e.class_id LEFT JOIN student_fees f ON f.enrollment_id = e.id
            WHERE e.school_id = ? AND e.session_id = ? GROUP BY c.id, c.name, c.sort_order ORDER BY c.sort_order, c.id", [$this->sid(), $this->ses()])->getResultArray();

        return ['month' => ['name' => date('F')],
            'defaulters' => array_map(static fn ($r) => ['name' => $r['name'], 'adm' => $r['admission_no'], 'enr' => (int) $r['enr'], 'class' => $r['class'], 'due' => (float) $r['due']], $def),
            'classes' => array_map(static fn ($r) => ['class' => $r['class'], 'students' => (int) $r['students'], 'total' => (float) $r['total'], 'paid' => (float) $r['paid'], 'due' => (float) $r['due']], $cls)];
    }

    /* ------------------------------------------------------------------ attendance */

    protected function attendance(string $date): array
    {
        $sid  = $this->sid();
        $ses  = $this->ses();
        $secs = $this->db->query('SELECT sec.id, c.name class, sec.name section, c.sort_order,
                (SELECT COUNT(*) FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.section_id = sec.id AND e.session_id = ? AND e.status = "Studying" AND st.status = "Active") strength
            FROM sections sec JOIN classes c ON c.id = sec.class_id JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1
            WHERE c.school_id = ? ORDER BY c.sort_order, c.id, sec.name', [$ses, $ses, $ses, $sid])->getResultArray();
        $cnt = [];
        foreach ($this->db->query('SELECT e.section_id, a.status, COUNT(*) n FROM attendance a JOIN student_enrollments e ON e.id = a.enrollment_id
                WHERE e.school_id = ? AND e.session_id = ? AND a.att_date = ? GROUP BY e.section_id, a.status', [$sid, $ses, $date])->getResultArray() as $r) {
            $cnt[(int) $r['section_id']][$r['status']] = (int) $r['n'];
        }
        $codes = [];
        $rows  = [];
        foreach ($secs as $s) {
            $c = $cnt[(int) $s['id']] ?? [];
            foreach ($c as $k => $n) {
                $codes[$k] = ($codes[$k] ?? 0) + $n;
            }
            $rows[] = ['class' => $s['class'], 'section' => $s['section'], 'strength' => (int) $s['strength'], 'present' => $c['P'] ?? 0, 'absent' => $c['A'] ?? 0,
                'other' => ($c['L'] ?? 0) + ($c['H'] ?? 0), 'marked' => array_sum($c)];
        }
        $trend = array_column($this->db->query('SELECT a.att_date d, SUM(a.status = "P") p, SUM(a.status IN ("P", "A", "L")) m FROM attendance a JOIN student_enrollments e ON e.id = a.enrollment_id
                WHERE e.school_id = ? AND e.session_id = ? AND a.att_date BETWEEN ? AND ? GROUP BY a.att_date', [$sid, $ses, date('Y-m-d', strtotime($date . ' -13 days')), $date])->getResultArray(), null, 'd');
        $tr = [];
        for ($i = 13; $i >= 0; $i--) {
            $d    = date('Y-m-d', strtotime($date . " -{$i} days"));
            $tr[] = ['date' => $d, 'present' => (int) ($trend[$d]['p'] ?? 0), 'marked' => (int) ($trend[$d]['m'] ?? 0)];
        }

        return ['date' => $date, 'codes' => $codes, 'sections' => $rows, 'trend' => $tr];
    }

    /* ------------------------------------------------------------------ logins */

    protected function logins(string $_): array
    {
        $t  = date('Y-m-d');
        $by = [];
        foreach ($this->db->query('SELECT r.role_key k, COUNT(*) n FROM users u JOIN roles r ON r.id = u.role_id WHERE u.school_id = ? AND u.last_login_at >= ? GROUP BY r.role_key', [$this->sid(), $t])->getResultArray() as $r) {
            $g      = match ($r['k']) { 'school_admin' => 'admin', 'parent' => 'parent', 'student' => 'student', default => 'staff' };
            $by[$g] = ($by[$g] ?? 0) + (int) $r['n'];
        }
        $recent = $this->db->query('SELECT u.name, r.role_key, r.name role, u.last_login_at at FROM users u JOIN roles r ON r.id = u.role_id
            WHERE u.school_id = ? AND u.last_login_at IS NOT NULL ORDER BY u.last_login_at DESC LIMIT 12', [$this->sid()])->getResultArray();
        $failed = $this->db->query("SELECT user_name name, role, created_at at FROM activity_logs WHERE school_id = ? AND action = 'Failed sign-in' AND created_at >= ? ORDER BY id DESC", [$this->sid(), $t])->getResultArray();

        return ['byType' => $by, 'failed' => count($failed),
            'recent' => array_map(static fn ($r) => ['name' => $r['name'], 'type' => match ($r['role_key']) { 'school_admin' => 'admin', 'parent' => 'parent', 'student' => 'student', default => 'staff' },
                'role' => $r['role'], 'at' => $r['at']], $recent),
            'failedList' => array_slice($failed, 0, 5)];
    }

    /* ------------------------------------------------------------------ calendar */

    protected const COLORS = ['holiday' => '#ffd6d6', 'event' => '#cde9fb', 'celebration' => '#fbdcec', 'exam' => '#e4dcff', 'fee' => '#ffeab8', 'notice' => '#e6ebf2', 'due' => '#d6f0df', 'leave' => '#f2e2cf', 'birthday' => '#e8f4c8'];

    protected function calendar(string $month): array
    {
        $from = $month . '-01';

        return ['month' => $month, 'events' => $this->events($from, date('Y-m-t', strtotime($from))), 'upcoming' => $this->events(date('Y-m-d'), date('Y-m-d', strtotime('+30 days')), true)];
    }

    /** Events between two dates: holidays, exams, fee due dates, circulars & notices, homework due, staff leave, birthdays */
    protected function events(string $from, string $to, bool $upcoming = false): array
    {
        $sid = $this->sid();
        $ses = $this->ses();
        $ev  = [];
        $add = static function (string $type, string $title, string $f, ?string $t, string $aud) use (&$ev) {
            $ev[] = ['type' => $type, 'title' => $title, 'from' => $f, 'to' => $t ?: $f, 'audience' => $aud, 'holiday' => $type === 'holiday', 'color' => self::COLORS[$type]];
        };
        // the school calendar: events, celebrations and holidays (from–to)
        $calHol = [];
        foreach ($this->db->query('SELECT title, type, from_date, to_date, audience FROM school_events WHERE school_id = ? AND from_date <= ? AND to_date >= ? ORDER BY from_date, id', [$sid, $to, $from])->getResultArray() as $r) {
            $add(strtolower($r['type']), $r['title'], $r['from_date'], $r['to_date'], $r['audience']);
            if ($r['type'] === 'Holiday') {
                for ($d = max($r['from_date'], $from); $d <= min($r['to_date'], $to); $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                    $calHol[$d] = true;
                }
            }
        }
        // holidays marked in attendance (H) that are not already on the calendar
        $total = (int) $this->db->query('SELECT COUNT(*) n FROM session_sections WHERE session_id = ? AND is_active = 1 AND section_id IN (SELECT sec.id FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ?)', [$ses, $sid])->getRow()->n;
        foreach ($this->db->query('SELECT a.att_date d, COUNT(DISTINCT CASE WHEN a.status = "H" THEN e.section_id END) h FROM attendance a JOIN student_enrollments e ON e.id = a.enrollment_id
                WHERE e.school_id = ? AND e.session_id = ? AND a.att_date BETWEEN ? AND ? GROUP BY a.att_date HAVING h > 0', [$sid, $ses, $from, $to])->getResultArray() as $r) {
            if (isset($calHol[$r['d']])) {
                continue;
            }
            $add('holiday', 'Holiday', $r['d'], null, (int) $r['h'] >= $total ? 'Whole school' : $r['h'] . ' section' . ((int) $r['h'] === 1 ? '' : 's'));
        }
        foreach ($this->db->query('SELECT name, starts_on FROM exams WHERE school_id = ? AND session_id = ? AND starts_on BETWEEN ? AND ?', [$sid, $ses, $from, $to])->getResultArray() as $r) {
            $add('exam', $r['name'] . ' begins', $r['starts_on'], null, 'All classes');
        }
        foreach ($this->db->query('SELECT month_no, due_date FROM session_months WHERE school_id = ? AND session_id = ? AND fees_collection = 1 AND due_date BETWEEN ? AND ?', [$sid, $ses, $from, $to])->getResultArray() as $r) {
            $add('fee', 'Fee due: ' . date('F', mktime(0, 0, 0, (int) $r['month_no'], 1)), $r['due_date'], null, 'All students');
        }
        foreach ($this->db->query('SELECT type, title, audience_label, DATE(sent_at) d, DATE(reply_due) due FROM messages WHERE school_id = ? AND status = "Sent" AND type IN ("circular", "notice", "assignment", "homework")
                AND ((type IN ("circular", "notice") AND sent_at BETWEEN ? AND ?) OR (type IN ("assignment", "homework") AND reply_due BETWEEN ? AND ?))', [$sid, $from, $to . ' 23:59:59', $from, $to . ' 23:59:59'])->getResultArray() as $r) {
            in_array($r['type'], ['circular', 'notice'], true)
                ? $add('notice', ucfirst($r['type']) . ': ' . $r['title'], $r['d'], null, $r['audience_label'] ?: 'Everyone')
                : $add('due', ucfirst($r['type']) . ' due: ' . $r['title'], $r['due'], null, $r['audience_label'] ?: 'Students');
        }
        foreach ($this->db->query('SELECT l.date, u.name FROM tt_leaves l JOIN users u ON u.id = l.user_id WHERE l.school_id = ? AND l.date BETWEEN ? AND ?', [$sid, $from, $to])->getResultArray() as $r) {
            $add('leave', 'On leave: ' . $r['name'], $r['date'], null, 'Staff');
        }
        // birthdays, grouped per day (years may differ across the range)
        $bd = [];
        foreach ($this->db->query('SELECT st.name, st.dob FROM student_enrollments e JOIN students st ON st.id = e.student_id
                WHERE e.school_id = ? AND e.session_id = ? AND e.status = "Studying" AND st.status = "Active" AND st.dob IS NOT NULL', [$sid, $ses])->getResultArray() as $r) {
            foreach ([(int) substr($from, 0, 4), (int) substr($to, 0, 4)] as $y) {
                $d = sprintf('%04d-%s', $y, substr($r['dob'], 5));
                if ($d >= $from && $d <= $to && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), $y)) {
                    $bd[$d][$r['name']] = true;
                }
            }
        }
        foreach ($bd as $d => $names) {
            $n = array_keys($names);
            $add('birthday', 'Birthday: ' . implode(', ', array_slice($n, 0, 3)) . (count($n) > 3 ? ' +' . (count($n) - 3) : ''), $d, null, count($n) . ' student' . (count($n) === 1 ? '' : 's'));
        }
        usort($ev, static fn ($a, $b) => [$a['from'], ! $a['holiday']] <=> [$b['from'], ! $b['holiday']]);

        return $upcoming ? array_slice($ev, 0, 15) : $ev;
    }
}
