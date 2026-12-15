<?php

namespace App\Controllers\School;

use App\Libraries\Transport;

/**
 * Transport Mgmt setup: transport fee head, areas, area fees per session, buses (with live location), bus trips.
 */
class TransportSetup extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function sessionsList(): array
    {
        return $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$this->sid()])->getResultArray();
    }

    protected function pickSession(): int
    {
        $ids = array_map('intval', array_column($this->sessionsList(), 'id'));
        $s   = (int) ($this->request->getGetPost('ses') ?: ($this->session['id'] ?? 0));

        return in_array($s, $ids, true) ? $s : ($ids[0] ?? 0);
    }

    protected static function clean(?string $v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $v))), 0, $max);
    }

    /** "18.52, 73.85", or a Google / OpenStreetMap link containing the coordinates → [lat, lng] or null */
    public static function coords(?string $v): ?array
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/(-?\d{1,2}\.\d+)\s*[, ]\s*(-?\d{1,3}\.\d+)/', urldecode($v), $m) || preg_match('/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $v, $m)) {
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
            if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                return [round($lat, 7), round($lng, 7)];
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------ fee head */

    public function feeHead(string $slug)
    {
        $t    = new Transport();
        $id   = $t->headId($this->sid());
        $head = $id ? $this->db->table('fee_heads')->where('id', $id)->get()->getRowArray() : null;
        $ses  = (int) ($this->session['id'] ?? 0);

        return $this->render('transport_head', ['title' => 'Transport fee head', 'page' => 'tr-head', 'head' => $head,
            'months' => $ses ? array_values($t->months($this->sid(), $ses)) : [],
            'lines' => $id ? (int) $this->db->table('student_fees')->where('fee_head_id', $id)->countAllResults() : 0]);
    }

    public function saveFeeHead(string $slug)
    {
        $name = self::clean($this->request->getPost('name'), 60) ?: 'Transport Fee';
        $back = redirect()->to($this->url('transport/fee-head'));
        $t    = new Transport();
        $id   = $t->headId($this->sid());
        if ($this->db->table('fee_heads')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $back->with('error', '“' . $name . '” is already one of your fee heads. Choose another name.');
        }
        if ($id) {
            $this->db->table('fee_heads')->where('id', $id)->update(['name' => $name]);

            return $back->with('success', 'Transport fee head renamed to ' . $name . '. Receipts show the new name.');
        }
        $t->headId($this->sid(), true, $name);

        return $back->with('success', $name . ' created. Next, add areas and their monthly fee.');
    }

    /* ------------------------------------------------------------------ areas */

    public function areas(string $slug)
    {
        $ses   = (int) ($this->session['id'] ?? 0);
        $areas = $this->db->query('SELECT a.*, f.amount,
                (SELECT COUNT(*) FROM student_transport t WHERE t.area_id = a.id AND t.session_id = ? AND t.status = 1) students,
                (SELECT COUNT(*) FROM bus_trip_stops s JOIN bus_trips b ON b.id = s.trip_id WHERE s.area_id = a.id AND b.session_id = ?) trips
            FROM transport_areas a LEFT JOIN transport_area_fees f ON f.area_id = a.id AND f.session_id = ?
            WHERE a.school_id = ? ORDER BY a.name', [$ses, $ses, $ses, $this->sid()])->getResultArray();

        return $this->render('transport_areas', ['title' => 'Transport areas', 'page' => 'tr-areas', 'areas' => $areas]);
    }

    public function saveArea(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $name = self::clean($this->request->getPost('name'), 80);
        $back = redirect()->to($this->url('transport/areas'));
        if ($name === '') {
            return $back->with('error', 'Enter the area name.');
        }
        if ($this->db->table('transport_areas')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $back->with('error', '“' . $name . '” is already an area.');
        }
        $loc = (string) $this->request->getPost('location');
        $c   = self::coords($loc);
        if (trim($loc) !== '' && ! $c) {
            return $back->with('error', 'Location not understood. Paste “latitude, longitude” like 18.5204, 73.8567, or a Google Maps link, or leave it empty.');
        }
        $row = ['name' => $name, 'latitude' => $c[0] ?? null, 'longitude' => $c[1] ?? null];
        if ($id) {
            $this->db->table('transport_areas')->where(['id' => $id, 'school_id' => $this->sid()])->update($row);
        } else {
            $this->db->table('transport_areas')->insert($row + ['school_id' => $this->sid()]);
        }

        return $back->with('success', $name . ($id ? ' saved.' : ' added. Set its monthly fee in Area Fees.'));
    }

    public function deleteArea(string $slug, int $id)
    {
        $a    = $this->db->table('transport_areas')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        $back = redirect()->to($this->url('transport/areas'));
        if (! $a) {
            return $back->with('error', 'Area not found.');
        }
        if ($this->db->table('student_transport')->where('area_id', $id)->countAllResults() || $this->db->table('student_fees')->where('transport_area_id', $id)->countAllResults()) {
            return $back->with('error', $a['name'] . ' is used by students or their bills, so it can’t be deleted. Rename it instead.');
        }
        $this->db->table('transport_areas')->where('id', $id)->delete();

        return $back->with('success', $a['name'] . ' deleted.');
    }

    /* ------------------------------------------------------------------ area fees */

    public function areaFees(string $slug)
    {
        $ses   = $this->pickSession();
        $areas = $this->db->query('SELECT a.id, a.name, f.amount, (SELECT COUNT(*) FROM student_transport t WHERE t.area_id = a.id AND t.session_id = ? AND t.status = 1) students
            FROM transport_areas a LEFT JOIN transport_area_fees f ON f.area_id = a.id AND f.session_id = ? WHERE a.school_id = ? ORDER BY a.name', [$ses, $ses, $this->sid()])->getResultArray();
        $other = $this->db->query('SELECT a.id, a.label, COUNT(f.area_id) n FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            LEFT JOIN transport_area_fees f ON f.session_id = a.id AND f.school_id = ss.school_id WHERE ss.school_id = ? AND a.id <> ? GROUP BY a.id, a.label ORDER BY a.start_year DESC', [$this->sid(), $ses])->getResultArray();

        return $this->render('transport_area_fees', ['title' => 'Area fees', 'page' => 'tr-fees', 'areas' => $areas, 'sessions' => $this->sessionsList(), 'ses' => $ses,
            'other' => $other, 'tmonths' => count(array_filter((new Transport())->months($this->sid(), $ses), static fn ($m) => $m['transport_collection'])),
            'hasHead' => (bool) (new Transport())->headId($this->sid())]);
    }

    public function saveAreaFees(string $slug)
    {
        $ses   = $this->pickSession();
        $ids   = array_map('intval', array_column($this->db->table('transport_areas')->select('id')->where('school_id', $this->sid())->get()->getResultArray(), 'id'));
        $n     = 0;
        $this->db->transStart();
        foreach ((array) $this->request->getPost('amt') as $aid => $v) {
            if (! in_array((int) $aid, $ids, true)) {
                continue;
            }
            $v = trim((string) $v);
            if ($v === '' || (float) $v <= 0) {
                $this->db->table('transport_area_fees')->where(['session_id' => $ses, 'area_id' => (int) $aid])->delete();
                continue;
            }
            $this->db->query('INSERT INTO transport_area_fees (school_id, session_id, area_id, amount) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE amount = VALUES(amount)',
                [$this->sid(), $ses, (int) $aid, round(min((float) $v, 999999), 2)]);
            $n++;
        }
        $this->db->transComplete();
        (new Transport())->headId($this->sid(), true);   // fees need the head; make it if the school skipped that step

        return redirect()->to($this->url('transport/area-fees?ses=' . $ses))->with('success', 'Monthly fee saved for ' . $n . ' area' . ($n === 1 ? '' : 's') . '. Click “Update student transport fees” to apply new amounts to students.');
    }

    /** Copy another session's area fees, raised by a % or a fixed ₹ amount */
    public function generateFees(string $slug)
    {
        $ses  = $this->pickSession();
        $from = (int) $this->request->getPost('from');
        $type = $this->request->getPost('type') === 'amount' ? 'amount' : 'percent';
        $by   = round((float) $this->request->getPost('by'), 2);
        $back = redirect()->to($this->url('transport/area-fees?ses=' . $ses));
        if (! $from || $from === $ses) {
            return $back->with('error', 'Choose another session to copy from.');
        }
        if ($by < 0 || ($type === 'percent' && $by > 100)) {
            return $back->with('error', 'The increase must be 0–100% or a positive amount.');
        }
        $rows = $this->db->table('transport_area_fees')->where(['school_id' => $this->sid(), 'session_id' => $from])->where('amount >', 0)->get()->getResultArray();
        if (! $rows) {
            return $back->with('error', 'That session has no area fees to copy.');
        }
        $this->db->transStart();
        $this->db->table('transport_area_fees')->where(['school_id' => $this->sid(), 'session_id' => $ses])->delete();
        foreach ($rows as $r) {
            $a = (float) $r['amount'];
            $a = $type === 'percent' ? $a * (1 + $by / 100) : $a + $by;
            $this->db->table('transport_area_fees')->insert(['school_id' => $this->sid(), 'session_id' => $ses, 'area_id' => $r['area_id'], 'amount' => round($a)]);
        }
        $this->db->transComplete();

        return $back->with('success', count($rows) . ' area fees copied' . ($by ? ' with ' . ($type === 'percent' ? $by . '%' : inr($by)) . ' increase (rounded to the rupee)' : '') . '. Check them, then update student transport fees.');
    }

    /** JSON: rebuild transport lines for the next batch of students (after fee or month changes) */
    public function apply(string $slug)
    {
        $ses = $this->pickSession();
        [$done, $total] = (new Transport())->rebuildBatch($this->sid(), $ses, max(0, (int) $this->request->getPost('offset')), 300);

        return $this->response->setJSON(['done' => $done, 'total' => $total, 'finished' => $done >= $total, 'csrf' => csrf_hash(),
            'message' => $done >= $total ? 'Transport fees updated for ' . $total . ' student' . ($total === 1 ? '' : 's') . '. Paid months were not changed.' : null]);
    }

    /* ------------------------------------------------------------------ buses */

    public function buses(string $slug)
    {
        $ses   = (int) ($this->session['id'] ?? 0);
        $buses = $this->db->query('SELECT v.*,
                (SELECT COUNT(*) FROM bus_trips b WHERE b.vehicle_id = v.id AND b.session_id = ?) trips,
                (SELECT COUNT(DISTINCT t.enrollment_id) FROM student_transport t JOIN bus_trips b ON b.id IN (t.pickup_trip_id, t.drop_trip_id) WHERE b.vehicle_id = v.id AND t.session_id = ? AND t.status = 1) students
            FROM vehicles v WHERE v.school_id = ? ORDER BY v.status, v.bus_no, v.reg_no', [$ses, $ses, $this->sid()])->getResultArray();

        return $this->render('transport_buses', ['title' => 'Buses', 'page' => 'tr-buses', 'buses' => $buses]);
    }

    public function saveBus(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $p    = $this->request->getPost();
        $back = redirect()->to($this->url('transport/buses'));
        $reg  = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($p['reg_no'] ?? '')));
        if (strlen($reg) < 4 || strlen($reg) > 15) {
            return $back->with('error', 'Enter the registration number, like MH12AB1234.')->withInput();
        }
        if ($this->db->table('vehicles')->where(['school_id' => $this->sid(), 'reg_no' => $reg])->where('id <>', $id)->countAllResults()) {
            return $back->with('error', $reg . ' is already added.')->withInput();
        }
        foreach (['driver_phone', 'helper_phone'] as $k) {
            $p[$k] = preg_replace('/\D/', '', (string) ($p[$k] ?? ''));
            if ($p[$k] !== '' && ! preg_match('/^[6-9]\d{9}$/', $p[$k])) {
                return $back->with('error', 'Enter a 10-digit mobile number for the ' . ($k === 'driver_phone' ? 'driver' : 'helper') . '.')->withInput();
            }
        }
        $gps = trim((string) ($p['gps_url'] ?? ''));
        if ($gps !== '' && ! preg_match('#^https?://#i', $gps)) {
            return $back->with('error', 'The GPS tracking link must start with https://')->withInput();
        }
        $row = ['reg_no' => $reg, 'bus_no' => self::clean($p['bus_no'] ?? '', 20) ?: null,
            'type' => in_array($p['type'] ?? '', ['Bus', 'Mini Bus', 'Van', 'Auto', 'Other'], true) ? $p['type'] : 'Bus',
            'seats' => ($s = (int) ($p['seats'] ?? 0)) > 0 && $s < 200 ? $s : null,
            'driver_name' => self::clean($p['driver_name'] ?? '', 80) ?: null, 'driver_phone' => $p['driver_phone'] ?: null,
            'helper_name' => self::clean($p['helper_name'] ?? '', 80) ?: null, 'helper_phone' => $p['helper_phone'] ?: null,
            'gps_url' => $gps ? mb_substr($gps, 0, 255) : null, 'note' => self::clean($p['note'] ?? '', 255) ?: null,
            'status' => ($p['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active'];
        foreach (['insurance_upto', 'fitness_upto', 'permit_upto', 'puc_upto'] as $k) {
            $row[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p[$k] ?? '')) ? $p[$k] : null;
        }
        $loc = trim((string) ($p['location'] ?? ''));
        if ($loc !== '') {
            $c = self::coords($loc);
            if (! $c) {
                return $back->with('error', 'Location not understood. Paste “latitude, longitude” or a Google Maps link.')->withInput();
            }
            $row += ['latitude' => $c[0], 'longitude' => $c[1], 'location_at' => date('Y-m-d H:i:s'), 'speed_kmph' => null];
        }
        if ($id) {
            $this->db->table('vehicles')->where(['id' => $id, 'school_id' => $this->sid()])->update($row);
        } else {
            $this->db->table('vehicles')->insert($row + ['school_id' => $this->sid(), 'track_token' => bin2hex(random_bytes(16))]);
        }

        return $back->with('success', $reg . ($id ? ' saved.' : ' added. Copy its live location link for the driver from the bus card.'));
    }

    public function newToken(string $slug, int $id)
    {
        $this->db->table('vehicles')->where(['id' => $id, 'school_id' => $this->sid()])->update(['track_token' => bin2hex(random_bytes(16))]);

        return redirect()->to($this->url('transport/buses'))->with('success', 'New live location link made. The old link stops working; send the new one to the driver.');
    }

    public function deleteBus(string $slug, int $id)
    {
        $v = $this->db->table('vehicles')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $v) {
            return redirect()->to($this->url('transport/buses'))->with('error', 'Bus not found.');
        }
        if ($this->db->table('bus_trips')->where('vehicle_id', $id)->countAllResults()) {
            return redirect()->to($this->url('transport/buses'))->with('error', $v['reg_no'] . ' has bus trips. Delete its trips first, or mark the bus Inactive.');
        }
        $this->db->table('vehicles')->where('id', $id)->delete();

        return redirect()->to($this->url('transport/buses'))->with('success', $v['reg_no'] . ' deleted.');
    }

    /** Live map: all active buses with their last location */
    public function live(string $slug)
    {
        return $this->render('transport_live', ['title' => 'Bus live location', 'page' => 'tr-live', 'buses' => $this->liveRows()]);
    }

    public function liveJson(string $slug)
    {
        return $this->response->setJSON(['buses' => $this->liveRows(), 'now' => date('Y-m-d H:i:s')]);
    }

    protected function liveRows(): array
    {
        return $this->db->query('SELECT id, reg_no, bus_no, type, driver_name, driver_phone, gps_url, latitude, longitude, speed_kmph, location_at,
                TIMESTAMPDIFF(SECOND, location_at, NOW()) age FROM vehicles WHERE school_id = ? AND status = "Active" ORDER BY bus_no, reg_no', [$this->sid()])->getResultArray();
    }

    /* ------------------------------------------------------------------ bus trips */

    public function trips(string $slug)
    {
        $ses   = $this->pickSession();
        $trips = $this->db->query('SELECT b.*, v.reg_no, v.bus_no, v.seats, v.status bus_status,
                (SELECT COUNT(*) FROM student_transport t WHERE (t.pickup_trip_id = b.id OR t.drop_trip_id = b.id) AND t.status = 1) students
            FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id WHERE b.school_id = ? AND b.session_id = ? ORDER BY b.direction DESC, b.start_time, v.bus_no', [$this->sid(), $ses])->getResultArray();
        $stops = [];
        foreach ($trips ? $this->db->query('SELECT s.*, a.name FROM bus_trip_stops s JOIN transport_areas a ON a.id = s.area_id WHERE s.trip_id IN ? ORDER BY s.sort_order, s.stop_time', [array_column($trips, 'id')])->getResultArray() : [] as $s) {
            $stops[$s['trip_id']][] = $s;
        }

        return $this->render('transport_trips', ['title' => 'Bus trips', 'page' => 'tr-trips', 'trips' => $trips, 'stops' => $stops, 'sessions' => $this->sessionsList(), 'ses' => $ses,
            'buses' => $this->db->table('vehicles')->select('id, reg_no, bus_no, seats')->where(['school_id' => $this->sid(), 'status' => 'Active'])->orderBy('bus_no')->get()->getResultArray(),
            'areas' => $this->db->table('transport_areas')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray()]);
    }

    public function saveTrip(string $slug)
    {
        $ses  = $this->pickSession();
        $id   = (int) $this->request->getPost('id');
        $p    = $this->request->getPost();
        $back = redirect()->to($this->url('transport/trips?ses=' . $ses));
        $name = self::clean($p['name'] ?? '', 60);
        $bus  = (int) ($p['vehicle_id'] ?? 0);
        if ($name === '' || ! $this->db->table('vehicles')->where(['id' => $bus, 'school_id' => $this->sid()])->countAllResults()) {
            return $back->with('error', 'Enter the trip name and choose the bus.');
        }
        $dir  = ($p['direction'] ?? '') === 'drop' ? 'drop' : 'pickup';
        $time = static fn ($t) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $t) ? $t . ':00' : null;
        $areaIds = array_map('intval', array_column($this->db->table('transport_areas')->select('id')->where('school_id', $this->sid())->get()->getResultArray(), 'id'));
        $areas   = array_values(array_unique(array_intersect(array_map('intval', (array) ($p['areas'] ?? [])), $areaIds)));
        if (! $areas) {
            return $back->with('error', 'Choose at least one area this trip goes to.');
        }
        $row = ['vehicle_id' => $bus, 'name' => $name, 'direction' => $dir, 'start_time' => $time($p['start_time'] ?? ''), 'is_active' => (int) ! empty($p['is_active'])];
        $this->db->transStart();
        if ($id) {
            if (! $this->db->table('bus_trips')->where(['id' => $id, 'school_id' => $this->sid()])->countAllResults()) {
                return $back->with('error', 'Trip not found.');
            }
            $old = $this->db->table('bus_trips')->select('direction')->where('id', $id)->get()->getRow()->direction;
            $this->db->table('bus_trips')->where('id', $id)->update($row);
            if ($old !== $dir) {   // students were on it the other way round
                $this->db->table('student_transport')->where($old === 'pickup' ? 'pickup_trip_id' : 'drop_trip_id', $id)->update([$old === 'pickup' ? 'pickup_trip_id' : 'drop_trip_id' => null]);
            }
        } else {
            $this->db->table('bus_trips')->insert($row + ['school_id' => $this->sid(), 'session_id' => $ses]);
            $id = (int) $this->db->insertID();
        }
        $this->db->table('bus_trip_stops')->where('trip_id', $id)->delete();
        foreach ($areas as $i => $a) {
            $this->db->table('bus_trip_stops')->insert(['trip_id' => $id, 'area_id' => $a, 'sort_order' => $i, 'stop_time' => $time($p['stop_time'][$a] ?? '')]);
        }
        // students whose area this trip no longer serves come off it
        $this->db->query('UPDATE student_transport t SET t.pickup_trip_id = NULL WHERE t.pickup_trip_id = ? AND (t.area_id IS NULL OR t.area_id NOT IN (SELECT area_id FROM bus_trip_stops WHERE trip_id = ?))', [$id, $id]);
        $this->db->query('UPDATE student_transport t SET t.drop_trip_id = NULL WHERE t.drop_trip_id = ? AND (t.area_id IS NULL OR t.area_id NOT IN (SELECT area_id FROM bus_trip_stops WHERE trip_id = ?))', [$id, $id]);
        $this->db->transComplete();

        return $back->with('success', $name . ' saved with ' . count($areas) . ' area' . (count($areas) === 1 ? '' : 's') . '.');
    }

    public function deleteTrip(string $slug, int $id)
    {
        $t = $this->db->table('bus_trips')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if ($t) {
            $this->db->table('bus_trips')->where('id', $id)->delete();   // students' pickup / drop on it become empty
        }

        return redirect()->to($this->url('transport/trips?ses=' . ($t['session_id'] ?? '')))->with($t ? 'success' : 'error', $t ? $t['name'] . ' deleted. Its students need a new bus in Assign Students.' : 'Trip not found.');
    }

    public function copyTrips(string $slug)
    {
        $ses  = $this->pickSession();
        $from = (int) $this->request->getPost('from');
        $back = redirect()->to($this->url('transport/trips?ses=' . $ses));
        if (! $from || $from === $ses) {
            return $back->with('error', 'Choose another session to copy from.');
        }
        if ($this->db->table('bus_trips')->where(['school_id' => $this->sid(), 'session_id' => $ses])->countAllResults()) {
            return $back->with('error', 'This session already has bus trips. Copy works only into a session with none.');
        }
        $n = 0;
        $this->db->transStart();
        foreach ($this->db->table('bus_trips')->where(['school_id' => $this->sid(), 'session_id' => $from])->get()->getResultArray() as $t) {
            $old = $t['id'];
            unset($t['id']);
            $this->db->table('bus_trips')->insert(['session_id' => $ses] + $t);
            $nid = (int) $this->db->insertID();
            $this->db->query('INSERT INTO bus_trip_stops (trip_id, area_id, stop_time, sort_order) SELECT ?, area_id, stop_time, sort_order FROM bus_trip_stops WHERE trip_id = ?', [$nid, $old]);
            $n++;
        }
        $this->db->transComplete();

        return $back->with('success', $n . ' bus trips copied.');
    }
}
