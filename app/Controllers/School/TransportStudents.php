<?php

namespace App\Controllers\School;

use App\Libraries\ServerTable;
use App\Libraries\Transport;
use RuntimeException;

/**
 * Transport for students of the current session: assign (area, months, pickup / drop bus), concession,
 * the transport students report, and one student's transport page (area change part-way through the year).
 */
class TransportStudents extends BaseSchool
{
    protected Transport $tr;

    protected function tr(): Transport
    {
        return $this->tr ??= new Transport();
    }

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    /** Data every transport page needs: months, areas with fee, trips, classes */
    protected function lookups(): array
    {
        $months = array_values(array_map(static fn ($m) => ['no' => (int) $m['month_no'], 'year' => (int) $m['year'], 'pos' => (int) $m['position'], 'transport' => (int) $m['transport_collection']],
            $this->tr()->months($this->sid(), $this->ses())));
        $fees  = $this->tr()->areaFees($this->sid(), $this->ses());
        $areas = array_map(static fn ($a) => ['id' => (int) $a['id'], 'name' => $a['name'], 'fee' => $fees[$a['id']] ?? 0],
            $this->db->table('transport_areas')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray());
        $trips = [];
        foreach ($this->db->query('SELECT b.id, b.name, b.direction, b.start_time, v.reg_no, v.bus_no, GROUP_CONCAT(s.area_id) areas FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id
            LEFT JOIN bus_trip_stops s ON s.trip_id = b.id WHERE b.school_id = ? AND b.session_id = ? AND b.is_active = 1 GROUP BY b.id ORDER BY b.start_time, v.bus_no', [$this->sid(), $this->ses()])->getResultArray() as $t) {
            $trips[] = ['id' => (int) $t['id'], 'dir' => $t['direction'], 'label' => trim(($t['bus_no'] ? 'Bus ' . $t['bus_no'] . ' · ' : '') . $t['reg_no'] . ' · ' . $t['name'] . ($t['start_time'] ? ' ' . substr($t['start_time'], 0, 5) : '')),
                'areas' => array_map('intval', array_filter(explode(',', (string) $t['areas'])))];
        }

        return ['months' => $months, 'areas' => $areas, 'trips' => $trips,
            'classes' => $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray(),
            'head' => $this->tr()->headId($this->sid())];
    }

    /** Filters from the list pages (GET for lists, POST for bulk) */
    protected function filters(): array
    {
        $r = $this->request;
        $g = static fn ($k) => $r->getGetPost($k);

        return ['class' => (int) $g('class'), 'status' => (string) $g('status'), 'area' => (int) $g('area'), 'trip' => (int) $g('trip'), 'q' => trim((string) $g('q')),
            'month' => (int) $g('month'), 'month_status' => (string) $g('month_status'), 'pay' => (string) $g('pay'),
            'min' => is_numeric($g('min')) ? (int) $g('min') : null, 'max' => is_numeric($g('max')) ? (int) $g('max') : null];
    }

    /** Students of the session with their transport, filtered. $only: true = only those with a transport record */
    protected function base(array $f, bool $only = false, bool $withSearch = false)
    {
        $h = (int) $this->tr()->headId($this->sid());
        $b = $this->db->table('student_enrollments e')
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->join('student_transport t', 't.enrollment_id = e.id', $only ? 'inner' : 'left')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => $this->ses()])->whereIn('st.status', ['Active', 'Inactive']);
        $f['class'] && $b->where('e.class_id', $f['class']);
        $f['area'] && $b->where('t.area_id', $f['area']);
        $f['trip'] && $b->groupStart()->where('t.pickup_trip_id', $f['trip'])->orWhere('t.drop_trip_id', $f['trip'])->groupEnd();
        switch ($f['status']) {
            case 'with': $b->where('t.status', 1); break;
            case 'without': $b->groupStart()->where('t.status IS NULL')->orWhere('t.status', 0)->groupEnd(); break;
            case 'stopped': $b->where('t.status', 0); break;
            case 'no_area': $b->where('t.status', 1)->where('t.area_id IS NULL'); break;
            case 'no_month': $b->where('t.status', 1)->where('t.start_month IS NULL'); break;
            case 'no_bus': $b->where('t.status', 1)->groupStart()->where('t.pickup_trip_id IS NULL')->orWhere('t.drop_trip_id IS NULL')->groupEnd(); break;
        }
        $line = "FROM student_fees f WHERE f.enrollment_id = e.id AND f.fee_head_id = {$h}";
        if ($f['month'] >= 1 && $f['month'] <= 12) {
            $cond = $f['month_status'] === 'paid' ? ' AND f.amount - f.concession - f.paid - f.discount <= 0' : ($f['month_status'] === 'unpaid' ? ' AND f.amount - f.concession - f.paid - f.discount > 0' : '');
            $b->where("EXISTS (SELECT 1 {$line} AND f.month_no = {$f['month']}{$cond})", null, false);
        }
        $f['min'] !== null && $b->where("(SELECT COUNT(*) {$line}) >= " . (int) $f['min'], null, false);
        $f['max'] !== null && $b->where("(SELECT COUNT(*) {$line}) <= " . (int) $f['max'], null, false);
        if ($f['pay'] === 'due') {
            $b->where("EXISTS (SELECT 1 {$line} AND f.due_on <= CURDATE() AND f.amount - f.concession - f.paid - f.discount > 0)", null, false);
        } elseif ($f['pay'] === 'paid') {
            $b->where("EXISTS (SELECT 1 {$line}) AND NOT EXISTS (SELECT 1 {$line} AND f.amount - f.concession - f.paid - f.discount > 0)", null, false);
        } elseif ($f['pay'] === 'nothing') {
            $b->where("EXISTS (SELECT 1 {$line}) AND NOT EXISTS (SELECT 1 {$line} AND f.paid + f.discount > 0)", null, false);
        }
        if ($withSearch && $f['q'] !== '') {
            $b->groupStart()->like('st.name', $f['q'])->orLike('st.admission_no', $f['q'])->orLike('st.father_name', $f['q'])->orLike('st.father_phone', $f['q'])->groupEnd();
        }

        return $b;
    }

    protected const SEARCH = ['st.name', 'st.admission_no', 'st.father_name', 'st.father_phone'];
    protected const SORT   = ['name' => 'st.name', 'class_name' => 'c.sort_order', 'admission_no' => 'st.admission_no'];

    /* ------------------------------------------------------------------ assign */

    public function assign(string $slug)
    {
        return $this->render('transport_assign', ['title' => 'Assign students', 'page' => 'tr-assign'] + $this->lookups());
    }

    public function assignList(string $slug)
    {
        $b = $this->base($this->filters())->select('e.id, st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, e.roll_no,
            t.status tr_on, t.area_id, t.start_month, t.end_month, t.pickup_trip_id, t.drop_trip_id', false);

        return ServerTable::respond($b, ['search' => self::SEARCH, 'sort' => self::SORT + ['tr_on' => 't.status'], 'default' => ['c.sort_order, sec.name, e.roll_no', 'ASC'],
            'file' => 'transport-assign', 'csv' => ['Student' => 'name', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Adm. no.' => 'admission_no', 'Father' => 'father_name',
                'Phone' => 'father_phone', 'Transport' => fn ($r) => $r['tr_on'] ? 'Yes' : 'No']]);
    }

    public function summary(string $slug)
    {
        $c = fn ($s) => $this->base(['status' => $s] + $this->filters(), $s !== '')->countAllResults();
        $f = $this->filters();
        $f['status'] = 'with';
        $areas = $this->base($f, true)->select('a.name, COUNT(*) n', false)->join('transport_areas a', 'a.id = t.area_id')->groupBy('a.id, a.name')->orderBy('n', 'DESC')->get()->getResultArray();

        return $this->response->setJSON(['total' => $c(''), 'with' => $c('with'), 'no_area' => $c('no_area'), 'no_month' => $c('no_month'), 'no_bus' => $c('no_bus'), 'areas' => $areas]);
    }

    /** AJAX: save one student's row (any of the fields) */
    public function saveRow(string $slug, int $id)
    {
        if (! $this->mine($id)) {
            return $this->reply(false, 'Student not found.');
        }
        $p   = $this->request->getPost();
        $set = [];
        foreach (['status', 'area_id', 'start_month', 'end_month', 'pickup_trip_id', 'drop_trip_id'] as $k) {
            if (array_key_exists($k, $p)) {
                $set[$k] = $p[$k] === '' ? null : (int) $p[$k];
            }
        }
        if (isset($set['status']) && $set['status'] === 0 && ! array_key_exists('end_month', $set)) {
            $set['end_month'] = null;
        }
        try {
            $res = $this->tr()->save($id, $set, (int) $this->me['id']);
        } catch (RuntimeException $e) {
            return $this->reply(false, $e->getMessage());
        }
        $t = $this->db->table('student_transport')->where('enrollment_id', $id)->get()->getRowArray();
        $note = ! $t['status'] ? ('Transport stopped. ' . ($t['end_month'] ? 'Fees kept till the end month. ' : 'Unpaid transport fees removed. ') . ($res['locked'] ? $res['locked'] . ' paid month(s) unchanged.' : ''))
            : (! $t['area_id'] ? 'Transport on. Now choose the area.' : (! $t['start_month'] ? 'Now choose the start month.' : $res['message']));

        return $this->response->setJSON(['message' => trim($note), 'row' => $t, 'csrf' => csrf_hash()]);
    }

    /** AJAX bulk: selected students, or everyone matching the filters */
    public function bulk(string $slug)
    {
        $p      = $this->request->getPost();
        $action = in_array($p['action'] ?? '', ['update', 'end_only', 'stop', 'bus'], true) ? $p['action'] : '';
        if (! $action) {
            return $this->reply(false, 'Choose what to do.');
        }
        if (($p['apply_all'] ?? '') === '1') {
            $ids = array_column($this->base($this->filters(), false, true)->select('e.id')->get()->getResultArray(), 'id');
        } else {
            $ids = array_filter(array_map('intval', explode(',', (string) ($p['ids'] ?? ''))));
            $ids = $ids ? array_column($this->db->table('student_enrollments')->select('id')->where(['school_id' => $this->sid(), 'session_id' => $this->ses()])->whereIn('id', $ids)->get()->getResultArray(), 'id') : [];
        }
        if (! $ids) {
            return $this->reply(false, 'Select at least one student.');
        }
        if (count($ids) > 5000) {
            return $this->reply(false, 'That is ' . count($ids) . ' students. Narrow it down with a class or area filter (5,000 at a time).');
        }
        $num = static fn ($k) => ($p[$k] ?? '') === '' ? null : (int) $p[$k];
        $cur = array_column($this->db->table('student_transport')->whereIn('enrollment_id', $ids)->get()->getResultArray(), null, 'enrollment_id');
        $done = $skipped = $locked = 0;
        $why  = [];
        foreach ($ids as $id) {
            $t   = $cur[$id] ?? null;
            $set = match ($action) {
                'update'   => ['status' => 1, 'start_month' => $num('start_month'), 'end_month' => $num('end_month')] + ($num('area_id') ? ['area_id' => $num('area_id')] : []),
                'end_only' => ['end_month' => $num('end_month')],
                'stop'     => ['status' => 0, 'end_month' => $num('end_month')],
                'bus'      => array_filter(['pickup_trip_id' => $num('pickup_trip_id'), 'drop_trip_id' => $num('drop_trip_id')]),
            };
            if ($action === 'update' && ! $set['start_month']) {
                return $this->reply(false, 'Choose the start month.');
            }
            if (in_array($action, ['end_only', 'bus'], true) && (! $t || ! $t['status'])) {
                $skipped++;
                $why['no transport'] = true;
                continue;
            }
            if ($action === 'update' && ! ($set['area_id'] ?? $t['area_id'] ?? null)) {
                $skipped++;
                $why['no area'] = true;
                continue;
            }
            if ($action === 'stop' && (! $t || ! $t['status'])) {
                $skipped++;
                $why['already without transport'] = true;
                continue;
            }
            try {
                $res = $this->tr()->save((int) $id, $set, (int) $this->me['id']);
                if ($action === 'bus') {   // save() drops a bus that doesn't pass through the student's area
                    $after = $this->db->table('student_transport')->select('pickup_trip_id, drop_trip_id')->where('enrollment_id', $id)->get()->getRowArray();
                    if ((isset($set['pickup_trip_id']) && ! $after['pickup_trip_id']) || (isset($set['drop_trip_id']) && ! $after['drop_trip_id'])) {
                        $why['bus doesn’t go to their area'] = true;
                        $skipped++;
                        continue;
                    }
                }
                $locked += $res['locked'];
                $done++;
            } catch (RuntimeException $e) {
                $skipped++;
                $why[rtrim($e->getMessage(), '.')] = true;
            }
        }
        $msg = $done . ' student' . ($done === 1 ? '' : 's') . ' updated.' . ($skipped ? ' ' . $skipped . ' skipped (' . implode('; ', array_keys($why)) . ').' : '') . ($locked ? ' ' . $locked . ' paid month(s) left unchanged.' : '');

        return $this->response->setJSON([$done ? 'message' : 'error' => $msg, 'csrf' => csrf_hash()]);
    }

    /* ------------------------------------------------------------------ concession */

    public function concession(string $slug)
    {
        return $this->render('transport_concession', ['title' => 'Transport concession', 'page' => 'tr-conc'] + $this->lookups());
    }

    public function concessionList(string $slug)
    {
        $f = $this->filters();
        $f['status'] = $f['status'] ?: 'with';
        $b = $this->base($f, true)->select('e.id, st.name, st.admission_no, st.father_name, c.name class_name, sec.name section, t.area_id, t.conc_type, t.conc_value, t.conc_note, a.name area_name, af.amount fee,
            (SELECT COALESCE(SUM(f.concession), 0) FROM student_fees f WHERE f.enrollment_id = e.id AND f.fee_head_id = (SELECT id FROM fee_heads WHERE school_id = e.school_id AND is_transport = 1)) conc_total', false)
            ->join('transport_areas a', 'a.id = t.area_id', 'left')->join('transport_area_fees af', 'af.area_id = t.area_id AND af.session_id = e.session_id', 'left');
        if ($this->request->getGet('has') === '1') {
            $b->where('t.conc_type <>', 'none');
        }

        return ServerTable::respond($b, ['search' => self::SEARCH, 'sort' => self::SORT + ['conc_total' => 'conc_total'], 'default' => ["t.conc_type = 'none', c.sort_order, sec.name, st.name", 'ASC'],
            'file' => 'transport-concession', 'csv' => ['Student' => 'name', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Adm. no.' => 'admission_no', 'Area' => 'area_name',
                'Monthly fee' => 'fee', 'Concession' => fn ($r) => $r['conc_type'] === 'percent' ? $r['conc_value'] . '%' : ($r['conc_type'] === 'amount' ? '₹' . $r['conc_value'] . ' a month' : 'None'),
                'Net a month' => fn ($r) => (float) $r['fee'] - Transport::concession((float) $r['fee'], $r['conc_type'], (float) $r['conc_value']), 'Concession this session' => 'conc_total', 'Remarks' => 'conc_note']]);
    }

    public function saveConcession(string $slug, int $id)
    {
        if (! $this->mine($id)) {
            return $this->reply(false, 'Student not found.');
        }
        $type = (string) $this->request->getPost('conc_type');
        try {
            $res = $this->tr()->save($id, ['conc_type' => $type, 'conc_value' => (float) $this->request->getPost('conc_value'),
                'conc_note' => mb_substr(trim(strip_tags((string) $this->request->getPost('conc_note'))), 0, 150) ?: null], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            return $this->reply(false, $e->getMessage());
        }

        return $this->reply(true, 'Concession saved. ' . $res['message']);
    }

    /* ------------------------------------------------------------------ report */

    public function report(string $slug)
    {
        return $this->render('transport_report', ['title' => 'Transport students', 'page' => 'tr-report'] + $this->lookups());
    }

    protected function reportSelect(array $f)
    {
        $h = (int) $this->tr()->headId($this->sid());
        $line = "FROM student_fees f WHERE f.enrollment_id = e.id AND f.fee_head_id = {$h}";

        return $this->base($f, true)->select("e.id, st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, e.roll_no, t.status tr_on, t.start_month, t.end_month,
                t.conc_type, t.conc_value, a.name area_name, af.amount fee, pt.name pickup_name, pv.reg_no pickup_reg, pv.bus_no pickup_bus, dt.name drop_name, dv.reg_no drop_reg, dv.bus_no drop_bus,
                (SELECT COUNT(*) {$line}) months_n,
                (SELECT COALESCE(SUM(f.amount - f.concession), 0) {$line}) billed,
                (SELECT COALESCE(SUM(f.paid + f.discount), 0) {$line}) paid,
                (SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) {$line} AND f.due_on <= CURDATE()) due_now,
                (SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) {$line}) left_total,
                (SELECT GROUP_CONCAT(f.month_no ORDER BY f.due_on) {$line} AND f.amount - f.concession - f.paid - f.discount <= 0) paid_months,
                (SELECT GROUP_CONCAT(f.month_no ORDER BY f.due_on) {$line} AND f.amount - f.concession - f.paid - f.discount > 0) unpaid_months,
                (SELECT GROUP_CONCAT(DISTINCT ta.name SEPARATOR ', ') FROM student_fees f JOIN transport_areas ta ON ta.id = f.transport_area_id WHERE f.enrollment_id = e.id AND f.fee_head_id = {$h}) areas_taken", false)
            ->join('transport_areas a', 'a.id = t.area_id', 'left')->join('transport_area_fees af', 'af.area_id = t.area_id AND af.session_id = e.session_id', 'left')
            ->join('bus_trips pt', 'pt.id = t.pickup_trip_id', 'left')->join('vehicles pv', 'pv.id = pt.vehicle_id', 'left')
            ->join('bus_trips dt', 'dt.id = t.drop_trip_id', 'left')->join('vehicles dv', 'dv.id = dt.vehicle_id', 'left');
    }

    public function reportList(string $slug)
    {
        $f  = $this->filters();
        $mn = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $ms = static fn ($v) => implode(', ', array_map(static fn ($m) => $mn[(int) $m] ?? $m, array_filter(explode(',', (string) $v))));
        $bus = static fn ($b, $r) => $r ? trim(($b ? 'Bus ' . $b . ' ' : '') . $r) : '';

        return ServerTable::respond($this->reportSelect($f), ['search' => self::SEARCH,
            'sort' => self::SORT + ['area_name' => 'a.name', 'due_now' => 'due_now', 'months_n' => 'months_n', 'billed' => 'billed'],
            'default' => ['c.sort_order, sec.name, e.roll_no', 'ASC'], 'file' => 'transport-students',
            'csv' => ['Student' => 'name', 'Class' => 'class_name', 'Section' => 'section', 'Adm. no.' => 'admission_no', 'Father' => 'father_name', 'Phone' => 'father_phone',
                'Transport' => fn ($r) => $r['tr_on'] ? 'Yes' : 'Stopped', 'Area' => 'area_name', 'Start' => fn ($r) => $mn[(int) $r['start_month']] ?? '', 'End' => fn ($r) => $mn[(int) $r['end_month']] ?? '',
                'Pickup bus' => fn ($r) => $bus($r['pickup_bus'], $r['pickup_reg']) . ($r['pickup_name'] ? ' (' . $r['pickup_name'] . ')' : ''),
                'Drop bus' => fn ($r) => $bus($r['drop_bus'], $r['drop_reg']) . ($r['drop_name'] ? ' (' . $r['drop_name'] . ')' : ''),
                'Monthly fee' => 'fee', 'Months' => 'months_n', 'Areas taken' => 'areas_taken', 'Total (after concession)' => 'billed',
                'Paid months' => fn ($r) => $ms($r['paid_months']), 'Paid' => 'paid', 'Unpaid months' => fn ($r) => $ms($r['unpaid_months']), 'Unpaid' => 'left_total', 'Due today' => 'due_now']]);
    }

    /** Totals for everyone matching the report filters */
    public function reportTotals(string $slug)
    {
        $f   = $this->filters();
        $h   = (int) $this->tr()->headId($this->sid());
        $sub = $this->base($f, true, true)->select('e.id')->getCompiledSelect();
        $t   = $h ? $this->db->query("SELECT COUNT(DISTINCT f.enrollment_id) students_billed, COALESCE(SUM(f.amount), 0) total, COALESCE(SUM(f.concession), 0) concession,
                COALESCE(SUM(f.paid + f.discount), 0) paid, COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) unpaid,
                COALESCE(SUM(CASE WHEN f.due_on <= CURDATE() THEN f.amount - f.concession - f.paid - f.discount ELSE 0 END), 0) due_now
            FROM student_fees f WHERE f.fee_head_id = {$h} AND f.enrollment_id IN ({$sub})")->getRowArray() : [];

        return $this->response->setJSON(['students' => $this->base($f, true, true)->countAllResults()] + ($t ?: ['total' => 0, 'concession' => 0, 'paid' => 0, 'unpaid' => 0, 'due_now' => 0]));
    }

    /* ------------------------------------------------------------------ collect list */

    public function collect(string $slug)
    {
        return $this->render('transport_collect', ['title' => 'Collect transport fee', 'page' => 'tr-collect'] + $this->lookups());
    }

    /* ------------------------------------------------------------------ one student */

    protected function mine(int $id): bool
    {
        return (bool) $this->db->table('student_enrollments')->where(['id' => $id, 'school_id' => $this->sid(), 'session_id' => $this->ses()])->countAllResults();
    }

    public function student(string $slug, int $id)
    {
        $e = $this->db->query('SELECT e.*, st.name, st.admission_no, st.father_name, st.father_phone, st.photo_url, c.name class_name, sec.name section
            FROM student_enrollments e JOIN students st ON st.id = e.student_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE e.id = ? AND e.school_id = ?', [$id, $this->sid()])->getRowArray() ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Student not found');
        $t = $this->db->table('student_transport')->where('enrollment_id', $id)->get()->getRowArray();
        $h = (int) $this->tr()->headId($this->sid());
        $lines = $h ? array_column($this->db->query('SELECT f.*, a.name area_name, f.amount - f.concession - f.paid - f.discount due FROM student_fees f
            LEFT JOIN transport_areas a ON a.id = f.transport_area_id WHERE f.enrollment_id = ? AND f.fee_head_id = ?', [$id, $h])->getResultArray(), null, 'month_no') : [];

        return $this->render('transport_student', ['title' => 'Transport · ' . $e['name'], 'page' => 'tr-assign', 'e' => $e, 't' => $t, 'lines' => $lines] + $this->lookups());
    }

    /** Area change from a chosen month: earlier months keep the old area and fee */
    public function changeArea(string $slug, int $id)
    {
        $back = redirect()->to($this->url('transport/student/' . $id));
        if (! $this->mine($id)) {
            return $back->with('error', 'Student not found in this session.');
        }
        $area  = (int) $this->request->getPost('area_id');
        $month = (int) $this->request->getPost('from_month');
        $months = $this->tr()->months($this->sid(), $this->ses());
        if (! $area || ! isset($months[$month])) {
            return $back->with('error', 'Choose the new area and the month it starts from.');
        }
        $t   = $this->db->table('student_transport')->where('enrollment_id', $id)->get()->getRowArray();
        $set = ['status' => 1, 'area_id' => $area];
        if (! $t || ! $t['start_month'] || $months[$month]['position'] < $months[$t['start_month']]['position']) {
            $set['start_month'] = $month;
        }
        if ($t && $t['end_month'] && $months[$t['end_month']]['position'] < $months[$month]['position']) {
            $set['end_month'] = null;   // moving on past the old end month: runs to the session end
        }
        try {
            $res = $this->tr()->save($id, $set, (int) $this->me['id'], $month);
        } catch (RuntimeException $e) {
            return $back->with('error', $e->getMessage());
        }

        $after = $this->db->table('student_transport')->select('pickup_trip_id, drop_trip_id')->where('enrollment_id', $id)->get()->getRowArray();

        return $back->with('success', 'Area changed from ' . date('F', mktime(0, 0, 0, $month, 1)) . '. ' . $res['message'] . (! $after['pickup_trip_id'] || ! $after['drop_trip_id'] ? ' Choose the pickup and drop bus for the new area.' : ''));
    }

    /** Settings form on the student page (same rules as the Assign row) */
    public function saveStudent(string $slug, int $id)
    {
        $back = redirect()->to($this->url('transport/student/' . $id));
        if (! $this->mine($id)) {
            return $back->with('error', 'Student not found in this session.');
        }
        $p   = $this->request->getPost();
        $n   = static fn ($k) => ($p[$k] ?? '') === '' ? null : (int) $p[$k];
        try {
            $res = $this->tr()->save($id, ['status' => (int) ($p['status'] ?? 0), 'area_id' => $n('area_id'), 'start_month' => $n('start_month'), 'end_month' => $n('end_month'),
                'pickup_trip_id' => $n('pickup_trip_id'), 'drop_trip_id' => $n('drop_trip_id'), 'conc_type' => (string) ($p['conc_type'] ?? 'none'), 'conc_value' => (float) ($p['conc_value'] ?? 0),
                'conc_note' => mb_substr(trim(strip_tags((string) ($p['conc_note'] ?? ''))), 0, 150) ?: null], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', 'Transport saved. ' . $res['message']);
    }

    protected function reply(bool $ok, string $msg)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(($ok ? ['message' => $msg] : ['error' => $msg]) + ['csrf' => csrf_hash()]);
        }

        return redirect()->back()->with($ok ? 'success' : 'error', $msg);
    }
}
