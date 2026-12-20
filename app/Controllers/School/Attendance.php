<?php

namespace App\Controllers\School;

use App\Libraries\ServerTable;

/**
 * Attendance of three kinds — class (per section, daily), bus (per trip, pickup / drop) and hostel (per building,
 * morning / night roll call) — with marking screens and four reports for each: daily, monthly, yearly, from–to.
 * Attendance % = Present ÷ (Present + Absent + Leave); holidays don't count.
 */
class Attendance extends BaseSchool
{
    public const TYPES = [
        'class'  => ['label' => 'Class', 'table' => 'attendance', 'dim' => null, 'statuses' => ['P' => 'Present', 'A' => 'Absent', 'L' => 'Leave', 'H' => 'Holiday']],
        'bus'    => ['label' => 'Bus', 'table' => 'bus_attendance', 'dim' => 'direction', 'dims' => ['pickup' => 'Pickup', 'drop' => 'Drop'], 'statuses' => ['P' => 'Present', 'A' => 'Absent']],
        'hostel' => ['label' => 'Hostel', 'table' => 'hostel_attendance', 'dim' => 'slot', 'dims' => ['Night' => 'Night roll call', 'Morning' => 'Morning roll call'], 'statuses' => ['P' => 'Present', 'A' => 'Absent', 'L' => 'On leave']],
    ];

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    protected function type(): string
    {
        $t = (string) $this->request->getGetPost('type');

        return isset(self::TYPES[$t]) ? $t : 'class';
    }

    protected function dim(string $type): ?string
    {
        $c = self::TYPES[$type];
        if (! $c['dim']) {
            return null;
        }
        $d = (string) $this->request->getGetPost('dim');

        return isset($c['dims'][$d]) ? $d : array_key_first($c['dims']);
    }

    /** First and last day of the current session, from its months */
    protected function range(): array
    {
        $m = $this->db->table('session_months')->select('month_no, year')->where(['school_id' => $this->sid(), 'session_id' => $this->ses()])->orderBy('position')->get()->getResultArray();
        if (! $m) {
            return [date('Y-01-01'), date('Y-12-31'), []];
        }
        $first = sprintf('%04d-%02d-01', $m[0]['year'], $m[0]['month_no']);
        $last  = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', end($m)['year'], end($m)['month_no'])));

        return [$first, $last, $m];
    }

    protected function date(?string $d, bool $notFuture = true): string
    {
        [$first, $last] = $this->range();
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) ? $d : date('Y-m-d');
        $d = max($first, min($last, $d));

        return $notFuture ? min($d, date('Y-m-d')) : $d;
    }

    protected function sections(): array
    {
        return $this->db->query('SELECT sec.id, sec.name section, c.id class_id, c.name class_name FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ?' . \App\Libraries\Permissions::scopeSql('sec.id') . ' ORDER BY c.sort_order, c.id, sec.name', [$this->ses(), $this->ses(), $this->sid()])->getResultArray();
    }

    protected function trips(): array
    {
        return $this->db->query('SELECT b.id, b.name, b.direction, b.start_time, v.reg_no, v.bus_no FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id
            WHERE b.school_id = ? AND b.session_id = ? ORDER BY b.direction DESC, b.start_time, v.bus_no', [$this->sid(), $this->ses()])->getResultArray();
    }

    protected function buildings(): array
    {
        return $this->db->table('hostel_buildings')->select('id, name, type')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray();
    }

    protected static function tripLabel(array $t): string
    {
        return trim(($t['bus_no'] ? 'Bus ' . $t['bus_no'] . ' · ' : '') . $t['reg_no'] . ' · ' . $t['name'] . ($t['start_time'] ? ' ' . substr($t['start_time'], 0, 5) : ''));
    }

    protected function lookups(): array
    {
        [$first, $last, $months] = $this->range();

        return ['sections' => $this->sections(), 'trips' => $this->trips(), 'buildingList' => $this->buildings(), 'first' => $first, 'last' => $last, 'smonths' => $months];
    }

    /* ================================================================== marking */

    /** Students to mark for one group on a date, with what is already saved */
    protected function roster(string $type, int $group, ?string $dim, string $date): array
    {
        $base = 'SELECT e.id, e.roll_no, st.name, st.admission_no, st.gender, st.photo_url, c.name class_name, sec.name section, x.status, x.remark, x.marked_at, u.name marked_by_name';
        $from = ' FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id';
        $sc   = \App\Libraries\Permissions::scopeSql('e.section_id');
        if ($type === 'class') {
            return $this->db->query($base . $from . ' LEFT JOIN attendance x ON x.enrollment_id = e.id AND x.att_date = ? LEFT JOIN users u ON u.id = x.marked_by
                WHERE e.section_id = ? AND e.session_id = ? AND e.school_id = ? AND st.status = "Active"' . $sc . ' ORDER BY e.roll_no + 0, e.roll_no, st.name', [$date, $group, $this->ses(), $this->sid()])->getResultArray();
        }
        if ($type === 'bus') {
            $col = $dim === 'drop' ? 'drop_trip_id' : 'pickup_trip_id';

            return $this->db->query($base . ', a.name area_name' . $from . " JOIN student_transport t ON t.enrollment_id = e.id AND t.status = 1 AND t.{$col} = ?
                LEFT JOIN transport_areas a ON a.id = t.area_id LEFT JOIN bus_attendance x ON x.enrollment_id = e.id AND x.att_date = ? AND x.direction = ? LEFT JOIN users u ON u.id = x.marked_by
                WHERE e.session_id = ? AND e.school_id = ? AND st.status = 'Active'{$sc} ORDER BY a.name, c.sort_order, st.name", [$group, $date, $dim, $this->ses(), $this->sid()])->getResultArray();
        }

        return $this->db->query($base . ', r.room_no, d.bed_no' . $from . ' JOIN hostel_allocations ha ON ha.student_id = st.id AND ha.status = "Active" JOIN hostel_beds d ON d.id = ha.bed_id JOIN hostel_rooms r ON r.id = d.room_id AND r.building_id = ?
            LEFT JOIN hostel_attendance x ON x.enrollment_id = e.id AND x.att_date = ? AND x.slot = ? LEFT JOIN users u ON u.id = x.marked_by
            WHERE e.session_id = ? AND e.school_id = ?' . $sc . ' ORDER BY LENGTH(r.room_no), r.room_no, d.bed_no', [$group, $date, $dim, $this->ses(), $this->sid()])->getResultArray();
    }

    public function mark(string $slug)
    {
        $type  = $this->type();
        $dim   = $this->dim($type);
        $date  = $this->date($this->request->getGet('date'));
        $group = (int) $this->request->getGet('g');
        $look  = $this->lookups();
        $valid = match ($type) {
            'class'  => array_column($look['sections'], 'id'),
            'bus'    => array_column(array_filter($look['trips'], static fn ($t) => $t['direction'] === $dim), 'id'),
            'hostel' => array_column($look['buildingList'], 'id'),
        };
        $valid = array_map('intval', $valid);
        if (! in_array($group, $valid, true)) {
            $group = $valid[0] ?? 0;
        }

        return $this->render('attendance_mark', ['title' => self::TYPES[$type]['label'] . ' attendance', 'page' => 'att-mark-' . $type, 'type' => $type, 'cfg' => self::TYPES[$type],
            'dim' => $dim, 'date' => $date, 'group' => $group, 'rows' => $group ? $this->roster($type, $group, $dim, $date) : [], 'board' => $this->board($type, $dim, $date),
            'teacher' => $type === 'class' && $group ? $this->classTeacher($group) : null, 'schoolHoliday' => $type === 'class' && $this->schoolHoliday($date)] + $look);
    }

    /** Class teacher of a section this session (name, or null) */
    protected function classTeacher(int $sectionId): ?string
    {
        return $this->db->query('SELECT u.name FROM class_teachers t JOIN users u ON u.id = t.user_id WHERE t.section_id = ? AND t.session_id = ?', [$sectionId, $this->ses()])->getRow()->name ?? null;
    }

    /** Is the whole school marked holiday on this date? (every marked student is H, and every student is marked) */
    protected function schoolHoliday(string $date): bool
    {
        $r = $this->db->query('SELECT COUNT(e.id) total, SUM(a.status = "H") h FROM student_enrollments e JOIN students st ON st.id = e.student_id AND st.status = "Active"
            LEFT JOIN attendance a ON a.enrollment_id = e.id AND a.att_date = ? WHERE e.school_id = ? AND e.session_id = ?', [$date, $this->sid(), $this->ses()])->getRowArray();

        return (int) $r['total'] > 0 && (int) $r['h'] === (int) $r['total'];
    }

    /** Mark (or remove) a holiday for every section on a date */
    public function holiday(string $slug)
    {
        if (\App\Libraries\Permissions::$sections !== null) {
            return redirect()->back()->with('error', 'A school holiday is for all classes – ask someone with access to all classes (or the school admin).');
        }
        $date = (string) $this->request->getPost('date');
        $back = redirect()->to($this->url('attendance/mark?type=class&date=' . $date));
        if ($date !== $this->date($date)) {
            return $back->with('error', 'Choose a date in this session, not in the future.');
        }
        $this->db->transStart();
        if ($this->request->getPost('remove') === '1') {
            $this->db->query('DELETE a FROM attendance a JOIN student_enrollments e ON e.id = a.enrollment_id WHERE a.att_date = ? AND a.status = "H" AND e.school_id = ? AND e.session_id = ?', [$date, $this->sid(), $this->ses()]);
            $msg = 'Holiday removed for ' . date('d M Y', strtotime($date)) . '. Mark each section’s attendance for that day.';
        } else {
            $this->db->query('INSERT INTO attendance (enrollment_id, att_date, status, remark, marked_by, marked_at)
                SELECT e.id, ?, "H", ?, ?, NOW() FROM student_enrollments e JOIN students st ON st.id = e.student_id AND st.status = "Active" WHERE e.school_id = ? AND e.session_id = ?
                ON DUPLICATE KEY UPDATE status = "H", remark = VALUES(remark), marked_by = VALUES(marked_by), marked_at = NOW()',
                [$date, mb_substr(trim(strip_tags((string) $this->request->getPost('reason'))), 0, 100) ?: null, (int) $this->me['id'], $this->sid(), $this->ses()]);
            $msg = date('l, d M Y', strtotime($date)) . ' marked as a holiday for the whole school.';
        }
        $this->db->query('UPDATE student_enrollments e SET attendance_pct = (SELECT ROUND(SUM(a.status = "P") * 100 / NULLIF(SUM(a.status IN ("P","A","L")), 0), 2) FROM attendance a WHERE a.enrollment_id = e.id)
            WHERE e.school_id = ? AND e.session_id = ?', [$this->sid(), $this->ses()]);
        $this->db->transComplete();

        return $back->with('success', $msg);
    }

    /** Which groups are marked on a date (for the overview on the marking page) */
    protected function board(string $type, ?string $dim, string $date): array
    {
        if ($type === 'class') {
            return $this->db->query('SELECT sec.id g, CONCAT(c.name, "-", sec.name) label, COUNT(e.id) total, SUM(x.status IS NOT NULL) marked, SUM(x.status = "P") p, SUM(x.status = "A") a, SUM(x.status = "L") l, SUM(x.status = "H") h
                FROM student_enrollments e JOIN students st ON st.id = e.student_id AND st.status = "Active" JOIN sections sec ON sec.id = e.section_id JOIN classes c ON c.id = e.class_id
                LEFT JOIN attendance x ON x.enrollment_id = e.id AND x.att_date = ? WHERE e.school_id = ? AND e.session_id = ?' . \App\Libraries\Permissions::scopeSql('e.section_id') . ' GROUP BY sec.id, c.name, sec.name, c.sort_order ORDER BY c.sort_order, sec.name',
                [$date, $this->sid(), $this->ses()])->getResultArray();
        }
        if ($type === 'bus') {
            $col = $dim === 'drop' ? 'drop_trip_id' : 'pickup_trip_id';

            return $this->db->query("SELECT b.id g, CONCAT(COALESCE(CONCAT('Bus ', v.bus_no, ' · '), ''), b.name) label, COUNT(t.enrollment_id) total, SUM(x.status IS NOT NULL) marked, SUM(x.status = 'P') p, SUM(x.status = 'A') a, 0 l, 0 h
                FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id LEFT JOIN student_transport t ON t.{$col} = b.id AND t.status = 1
                LEFT JOIN bus_attendance x ON x.enrollment_id = t.enrollment_id AND x.att_date = ? AND x.direction = ?
                WHERE b.school_id = ? AND b.session_id = ? AND b.direction = ? GROUP BY b.id, b.name, v.bus_no ORDER BY b.start_time", [$date, $dim, $this->sid(), $this->ses(), $dim])->getResultArray();
        }

        return $this->db->query('SELECT hb.id g, hb.name label, COUNT(e.id) total, SUM(x.status IS NOT NULL) marked, SUM(x.status = "P") p, SUM(x.status = "A") a, SUM(x.status = "L") l, 0 h
            FROM hostel_buildings hb LEFT JOIN hostel_rooms r ON r.building_id = hb.id LEFT JOIN hostel_beds d ON d.room_id = r.id
            LEFT JOIN hostel_allocations ha ON ha.bed_id = d.id AND ha.status = "Active" LEFT JOIN student_enrollments e ON e.student_id = ha.student_id AND e.session_id = ?
            LEFT JOIN hostel_attendance x ON x.enrollment_id = e.id AND x.att_date = ? AND x.slot = ?
            WHERE hb.school_id = ? GROUP BY hb.id, hb.name ORDER BY hb.name', [$this->ses(), $date, $dim, $this->sid()])->getResultArray();
    }

    public function save(string $slug)
    {
        $type  = $this->type();
        $dim   = $this->dim($type);
        $cfg   = self::TYPES[$type];
        $date  = (string) $this->request->getPost('date');
        $group = (int) $this->request->getPost('g');
        $back  = redirect()->to($this->url('attendance/mark?type=' . $type . '&g=' . $group . '&date=' . $date . ($dim ? '&dim=' . $dim : '')));
        if ($date !== $this->date($date)) {
            return $back->with('error', 'Choose a date in this session, not in the future.');
        }
        $allowed = array_map('intval', array_column($this->roster($type, $group, $dim, $date), 'id'));
        if (! $allowed) {
            return $back->with('error', 'No students to mark here.');
        }
        $st  = (array) $this->request->getPost('st');
        if ($type === 'class') {
            // a holiday is for the whole section: either everyone is H, or nobody is
            if ($this->request->getPost('holiday') === '1') {
                $st = array_fill_keys($allowed, 'H');
            } elseif (in_array('H', $st, true)) {
                return $back->with('error', 'A holiday is for the whole section. Use “Holiday for the whole section” instead of marking one student.');
            }
        }
        $rem = (array) $this->request->getPost('remark');
        $n   = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
        $me  = (int) $this->me['id'];
        $this->db->transStart();
        foreach ($st as $enr => $s) {
            $enr = (int) $enr;
            if (! in_array($enr, $allowed, true) || ! isset($cfg['statuses'][$s])) {
                continue;
            }
            $r = mb_substr(trim(strip_tags((string) ($rem[$enr] ?? ''))), 0, 100) ?: null;
            if ($type === 'class') {
                $this->db->query('INSERT INTO attendance (enrollment_id, att_date, status, remark, marked_by, marked_at) VALUES (?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE status = VALUES(status), remark = VALUES(remark), marked_by = VALUES(marked_by), marked_at = NOW()', [$enr, $date, $s, $r, $me]);
            } elseif ($type === 'bus') {
                $this->db->query('INSERT INTO bus_attendance (enrollment_id, att_date, direction, trip_id, status, remark, marked_by, marked_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE trip_id = VALUES(trip_id), status = VALUES(status), remark = VALUES(remark), marked_by = VALUES(marked_by), marked_at = NOW()', [$enr, $date, $dim, $group, $s, $r, $me]);
            } else {
                $this->db->query('INSERT INTO hostel_attendance (enrollment_id, att_date, slot, building_id, status, remark, marked_by, marked_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE building_id = VALUES(building_id), status = VALUES(status), remark = VALUES(remark), marked_by = VALUES(marked_by), marked_at = NOW()', [$enr, $date, $dim, $group, $s, $r, $me]);
            }
            $n[$s]++;
        }
        if ($type === 'class' && array_sum($n)) {   // keep each student's attendance % up to date (shown to parents and the platform)
            $this->db->query('UPDATE student_enrollments e SET attendance_pct = (SELECT ROUND(SUM(a.status = "P") * 100 / NULLIF(SUM(a.status IN ("P","A","L")), 0), 2) FROM attendance a WHERE a.enrollment_id = e.id)
                WHERE e.id IN (' . implode(',', $allowed) . ')');
        }
        $this->db->transComplete();
        $parts = [];
        foreach ($n as $k => $v) {
            if ($v) {
                $parts[] = $v . ' ' . strtolower($cfg['statuses'][$k]);
            }
        }

        return $back->with('success', $parts ? 'Attendance saved for ' . date('d M Y', strtotime($date)) . ': ' . implode(', ', $parts) . '.' : 'Nothing to save.');
    }

    /* ================================================================== reports */

    /** Filters for reports: group (section / class / trip / building) */
    protected function f(): array
    {
        $g = fn ($k) => $this->request->getGetPost($k);

        return ['class' => (int) $g('class'), 'section' => (int) $g('section'), 'trip' => (int) $g('trip'), 'building' => (int) $g('building')];
    }

    /** The students a report covers, with a label for their bus / hostel place */
    protected function people(string $type, ?string $dim, array $f)
    {
        $b = $this->db->table('student_enrollments e')->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => $this->ses()]);
        \App\Libraries\Permissions::scope($b, 'e.section_id');
        $f['class'] && $b->where('e.class_id', $f['class']);
        $f['section'] && $b->where('e.section_id', $f['section']);
        if ($type === 'class') {
            $b->select('e.id, e.roll_no, st.name, st.admission_no, c.name class_name, sec.name section, CONCAT(c.name, "-", sec.name) place', false);
        } elseif ($type === 'bus') {
            $col = $dim === 'drop' ? 'drop_trip_id' : 'pickup_trip_id';
            $b->join('student_transport t', 't.enrollment_id = e.id')->join('bus_trips bt', "bt.id = t.{$col}", 'left')->join('vehicles v', 'v.id = bt.vehicle_id', 'left')
                ->select("e.id, e.roll_no, st.name, st.admission_no, c.name class_name, sec.name section, COALESCE(CONCAT(COALESCE(CONCAT('Bus ', v.bus_no, ' · '), ''), bt.name), 'No bus') place", false);
            if ($f['trip']) {
                $b->groupStart()->where("t.{$col}", $f['trip'])->orWhere("EXISTS (SELECT 1 FROM bus_attendance ba WHERE ba.enrollment_id = e.id AND ba.trip_id = {$f['trip']})", null, false)->groupEnd();
            }
        } else {
            $b->join('hostel_allocations ha', 'ha.student_id = st.id AND ha.status = "Active"', 'left')->join('hostel_beds d', 'd.id = ha.bed_id', 'left')->join('hostel_rooms r', 'r.id = d.room_id', 'left')
                ->join('hostel_buildings hb', 'hb.id = r.building_id', 'left')
                ->select("e.id, e.roll_no, st.name, st.admission_no, c.name class_name, sec.name section, COALESCE(CONCAT(hb.name, ' · Room ', r.room_no, ', bed ', d.bed_no), 'Left hostel') place", false)
                ->groupStart()->where('ha.id IS NOT NULL')->orWhere('EXISTS (SELECT 1 FROM hostel_attendance hx WHERE hx.enrollment_id = e.id)', null, false)->groupEnd();
            if ($f['building']) {
                $b->groupStart()->where('hb.id', $f['building'])->orWhere("EXISTS (SELECT 1 FROM hostel_attendance hx WHERE hx.enrollment_id = e.id AND hx.building_id = {$f['building']})", null, false)->groupEnd();
            }
        }

        return $b;
    }

    /** "AND x.direction = 'pickup'" etc. */
    protected function dimSql(string $type, ?string $dim, string $alias = 'x'): string
    {
        $c = self::TYPES[$type]['dim'];

        return $c ? " AND {$alias}.{$c} = " . $this->db->escape($dim) : '';
    }

    public function report(string $slug, string $view)
    {
        $view = in_array($view, ['daily', 'monthly', 'yearly', 'range'], true) ? $view : 'daily';
        $type = $this->type();
        $dim  = $this->dim($type);
        $f    = $this->f();
        $data = ['title' => ['daily' => 'Daily', 'monthly' => 'Monthly', 'yearly' => 'Yearly', 'range' => 'From–to'][$view] . ' ' . strtolower(self::TYPES[$type]['label']) . ' attendance',
            'page' => $type === 'class' ? 'att-' . $view : 'att-' . $type . '-' . $view, 'view' => $view, 'type' => $type, 'cfg' => self::TYPES[$type], 'dim' => $dim, 'f' => $f] + $this->lookups();
        $needGroup = $type === 'class' ? ($f['section'] || $f['class']) : true;
        if ($view === 'daily') {
            $data['date']    = $this->date($this->request->getGet('date'));
            $data['summary'] = $this->dailySummary($type, $dim, $data['date'], $f);
        } elseif ($view === 'monthly') {
            $month = preg_match('/^\d{4}-\d{2}$/', (string) $this->request->getGet('month')) ? $this->request->getGet('month') : date('Y-m');
            $month = substr(max(substr($data['first'], 0, 7) . '-01', min($data['last'], $month . '-01')), 0, 7);
            $data['month'] = $month;
            $data['grid']  = $needGroup ? $this->monthGrid($type, $dim, $month, $f) : null;
        } elseif ($view === 'yearly') {
            $data['grid'] = $needGroup ? $this->yearGrid($type, $dim, $f, $data['smonths']) : null;
        } else {
            $data['from'] = $this->date($this->request->getGet('from') ?: max($data['first'], date('Y-m-01')), false);
            $data['to']   = $this->date($this->request->getGet('to') ?: date('Y-m-d'), false);
            if ($data['to'] < $data['from']) {
                $data['to'] = $data['from'];
            }
        }

        return $this->render('attendance_report', $data);
    }

    /** Daily: counts for each group on a date */
    protected function dailySummary(string $type, ?string $dim, string $date, array $f): array
    {
        $t  = self::TYPES[$type]['table'];
        $sub = $this->people($type, $dim, $f)->getCompiledSelect();
        $d  = $this->db->escape($date);

        return $this->db->query("SELECT pp.place, COUNT(*) total, SUM(x.status = 'P') p, SUM(x.status = 'A') a, SUM(x.status = 'L') l, SUM(x.status = 'H') h, SUM(x.status IS NULL) unmarked
            FROM ({$sub}) pp LEFT JOIN {$t} x ON x.enrollment_id = pp.id AND x.att_date = {$d}" . $this->dimSql($type, $dim) . ' GROUP BY pp.place ORDER BY pp.place')->getResultArray();
    }

    /** JSON: each student's status on a date */
    public function dailyList(string $slug)
    {
        $type = $this->type();
        $dim  = $this->dim($type);
        $t    = self::TYPES[$type]['table'];
        $date = $this->db->escape($this->date($this->request->getGet('date')));
        $b    = $this->people($type, $dim, $this->f())->select('x.status, x.remark, x.marked_at, mu.name marked_by_name', false)
            ->join("{$t} x", "x.enrollment_id = e.id AND x.att_date = {$date}" . $this->dimSql($type, $dim), 'left', false)->join('users mu', 'mu.id = x.marked_by', 'left');
        $s = (string) $this->request->getGet('status');
        if ($s === 'none') {
            $b->where('x.status IS NULL');
        } elseif (isset(self::TYPES[$type]['statuses'][$s])) {
            $b->where('x.status', $s);
        }
        $lbl = self::TYPES[$type]['statuses'];

        return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no'], 'sort' => ['name' => 'st.name', 'place' => 'place', 'status' => 'x.status'],
            'default' => ['place, e.roll_no + 0, st.name', 'ASC'], 'file' => 'daily-' . $type . '-attendance',
            'csv' => ['Student' => 'name', 'Adm. no.' => 'admission_no', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Roll' => 'roll_no', ($type === 'class' ? 'Section' : ($type === 'bus' ? 'Bus' : 'Room')) => 'place',
                'Status' => fn ($r) => $r['status'] ? $lbl[$r['status']] : 'Not marked', 'Remark' => 'remark', 'Marked by' => 'marked_by_name']]);
    }

    /** Monthly: student × day grid */
    protected function monthGrid(string $type, ?string $dim, string $month, array $f): array
    {
        $rows = $this->people($type, $dim, $f)->orderBy('place')->orderBy('e.roll_no + 0', '', false)->orderBy('st.name')->limit(1000)->get()->getResultArray();
        $days = (int) date('t', strtotime($month . '-01'));
        $map  = [];
        if ($rows) {
            $t = self::TYPES[$type]['table'];
            foreach ($this->db->query("SELECT x.enrollment_id, DAY(x.att_date) d, x.status FROM {$t} x WHERE x.enrollment_id IN (" . implode(',', array_map('intval', array_column($rows, 'id'))) . ")
                AND x.att_date BETWEEN ? AND ?" . $this->dimSql($type, $dim), [$month . '-01', $month . '-' . $days])->getResultArray() as $r) {
                $map[$r['enrollment_id']][(int) $r['d']] = $r['status'];
            }
        }

        return ['rows' => $rows, 'days' => $days, 'map' => $map];
    }

    /** Yearly: student × month grid (present / working days) */
    protected function yearGrid(string $type, ?string $dim, array $f, array $smonths): array
    {
        $rows = $this->people($type, $dim, $f)->orderBy('place')->orderBy('e.roll_no + 0', '', false)->orderBy('st.name')->limit(1000)->get()->getResultArray();
        $map  = [];
        if ($rows) {
            $t = self::TYPES[$type]['table'];
            foreach ($this->db->query("SELECT x.enrollment_id, YEAR(x.att_date) y, MONTH(x.att_date) m, SUM(x.status = 'P') p, SUM(x.status = 'A') a, SUM(x.status = 'L') l, SUM(x.status = 'H') h
                FROM {$t} x WHERE x.enrollment_id IN (" . implode(',', array_map('intval', array_column($rows, 'id'))) . ')' . $this->dimSql($type, $dim) . ' GROUP BY x.enrollment_id, y, m')->getResultArray() as $r) {
                $map[$r['enrollment_id']][$r['y'] . '-' . $r['m']] = $r;
            }
        }

        return ['rows' => $rows, 'map' => $map];
    }

    /** JSON: from–to totals per student */
    public function rangeList(string $slug)
    {
        $type = $this->type();
        $dim  = $this->dim($type);
        [$from, $to] = $this->rangeDates();
        $b = $this->rangeBuilder($type, $dim, $from, $to);
        if (is_numeric($below = $this->request->getGet('below')) && $below > 0) {
            $b->where('ag.p + ag.a + ag.l >', 0, false)->where('ag.p * 100 / (ag.p + ag.a + ag.l) <', (float) $below, false);   // only students with days marked
        }

        return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no'], 'sort' => ['name' => 'st.name', 'place' => 'place', 'pct' => 'pct', 'a' => 'ag.a'],
            'default' => ['place, e.roll_no + 0, st.name', 'ASC'], 'file' => $type . '-attendance-' . $from . '-to-' . $to,
            'csv' => ['Student' => 'name', 'Adm. no.' => 'admission_no', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Roll' => 'roll_no', ($type === 'class' ? 'Section' : ($type === 'bus' ? 'Bus' : 'Room')) => 'place',
                'Days marked' => 'days', 'Present' => 'p', 'Absent' => 'a', 'Leave' => 'l', 'Holiday' => 'h', 'Attendance %' => 'pct']]);
    }

    protected function rangeDates(): array
    {
        $from = $this->date($this->request->getGet('from'), false);
        $to   = $this->date($this->request->getGet('to'), false);

        return [$from, max($from, $to)];
    }

    protected function rangeBuilder(string $type, ?string $dim, string $from, string $to)
    {
        $t  = self::TYPES[$type]['table'];
        $ag = "(SELECT x.enrollment_id, COUNT(*) days, SUM(x.status = 'P') p, SUM(x.status = 'A') a, SUM(x.status = 'L') l, SUM(x.status = 'H') h FROM {$t} x
            WHERE x.att_date BETWEEN " . $this->db->escape($from) . ' AND ' . $this->db->escape($to) . $this->dimSql($type, $dim) . ' GROUP BY x.enrollment_id) ag';

        return $this->people($type, $dim, $this->f())->select('COALESCE(ag.days, 0) days, COALESCE(ag.p, 0) p, COALESCE(ag.a, 0) a, COALESCE(ag.l, 0) l, COALESCE(ag.h, 0) h,
            ROUND(ag.p * 100 / NULLIF(ag.p + ag.a + ag.l, 0), 1) pct', false)->join($ag, 'ag.enrollment_id = e.id', 'left', false);
    }

    /** JSON: totals for the from–to report */
    public function rangeTotals(string $slug)
    {
        $type = $this->type();
        $dim  = $this->dim($type);
        [$from, $to] = $this->rangeDates();
        $sub = $this->rangeBuilder($type, $dim, $from, $to)->getCompiledSelect();
        $r   = $this->db->query("SELECT COUNT(*) students, SUM(p) p, SUM(a) a, SUM(l) l, SUM(h) h, SUM(pct < 75) low, ROUND(SUM(p) * 100 / NULLIF(SUM(p) + SUM(a) + SUM(l), 0), 1) pct FROM ({$sub}) q")->getRowArray();
        $days = (int) $this->db->query('SELECT COUNT(DISTINCT x.att_date) n FROM ' . self::TYPES[$type]['table'] . ' x JOIN student_enrollments e ON e.id = x.enrollment_id
            WHERE e.school_id = ? AND e.session_id = ? AND x.att_date BETWEEN ? AND ?' . $this->dimSql($type, $dim) . ($type === 'class' ? ' AND x.status <> "H"' : ''), [$this->sid(), $this->ses(), $from, $to])->getRow()->n;

        return $this->response->setJSON(array_map(static fn ($v) => $v === null ? 0 : $v, $r) + ['working_days' => $days]);
    }
}
