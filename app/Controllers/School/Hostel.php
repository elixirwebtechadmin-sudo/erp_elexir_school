<?php

namespace App\Controllers\School;

use App\Libraries\Fees;
use App\Libraries\ServerTable;
use Throwable;

/**
 * Hostel Mgmt: buildings, rooms with key numbers and beds, allocating students to beds (which turns on their hostel
 * fee heads from a chosen month), shifting and vacating, the hostel students report and the hostel fee heads summary.
 */
class Hostel extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    protected static function clean(?string $v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $v))), 0, $max);
    }

    protected function buildingsList(): array
    {
        return $this->db->query('SELECT b.*,
                (SELECT COUNT(*) FROM hostel_rooms r WHERE r.building_id = b.id) rooms,
                (SELECT COUNT(*) FROM hostel_beds d JOIN hostel_rooms r ON r.id = d.room_id WHERE r.building_id = b.id) beds,
                (SELECT COUNT(*) FROM hostel_beds d JOIN hostel_rooms r ON r.id = d.room_id WHERE r.building_id = b.id AND d.status = "Blocked") blocked,
                (SELECT COUNT(*) FROM hostel_allocations a JOIN hostel_beds d ON d.id = a.bed_id JOIN hostel_rooms r ON r.id = d.room_id WHERE r.building_id = b.id AND a.status = "Active") occupied
            FROM hostel_buildings b WHERE b.school_id = ? ORDER BY b.status, b.name', [$this->sid()])->getResultArray();
    }

    protected function building(int $id): ?array
    {
        return $id ? $this->db->table('hostel_buildings')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray() : null;
    }

    protected function months(): array
    {
        return $this->db->table('session_months')->select('month_no, year, position, fees_collection')->where(['school_id' => $this->sid(), 'session_id' => $this->ses()])->orderBy('position')->get()->getResultArray();
    }

    /* ------------------------------------------------------------------ buildings */

    public function buildings(string $slug)
    {
        return $this->render('hostel_buildings', ['title' => 'Hostel buildings', 'page' => 'h-buildings', 'buildings' => $this->buildingsList()]);
    }

    public function saveBuilding(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $p    = $this->request->getPost();
        $back = redirect()->to($this->url('hostel/buildings'));
        $name = self::clean($p['name'] ?? '', 80);
        if ($name === '') {
            return $back->with('error', 'Enter the building name.');
        }
        if ($this->db->table('hostel_buildings')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $back->with('error', '“' . $name . '” already exists.');
        }
        $phone = preg_replace('/\D/', '', (string) ($p['warden_phone'] ?? ''));
        if ($phone !== '' && ! preg_match('/^[6-9]\d{9}$/', $phone)) {
            return $back->with('error', 'Enter a 10-digit mobile number for the warden.');
        }
        $type = in_array($p['type'] ?? '', ['Boys', 'Girls', 'Co-ed'], true) ? $p['type'] : 'Boys';
        if ($id && $type !== 'Co-ed') {   // changing to Boys / Girls must fit the students already there
            $want = $type === 'Boys' ? 'Male' : 'Female';
            $n = $this->db->query('SELECT COUNT(*) n FROM hostel_allocations a JOIN students s ON s.id = a.student_id JOIN hostel_beds d ON d.id = a.bed_id JOIN hostel_rooms r ON r.id = d.room_id
                WHERE r.building_id = ? AND a.status = "Active" AND s.gender <> ?', [$id, $want])->getRow()->n;
            if ($n) {
                return $back->with('error', $n . ' student(s) living there are not ' . strtolower($want) . '. Shift them first, or keep the building Co-ed.');
            }
        }
        $row = ['name' => $name, 'type' => $type, 'warden_name' => self::clean($p['warden_name'] ?? '', 80) ?: null, 'warden_phone' => $phone ?: null,
            'note' => self::clean($p['note'] ?? '', 255) ?: null, 'status' => ($p['status'] ?? '') === 'Inactive' ? 'Inactive' : 'Active'];
        if ($id) {
            $this->db->table('hostel_buildings')->where(['id' => $id, 'school_id' => $this->sid()])->update($row);
        } else {
            $this->db->table('hostel_buildings')->insert($row + ['school_id' => $this->sid()]);
            $id = (int) $this->db->insertID();
        }

        return redirect()->to($this->url('hostel/rooms?b=' . $id))->with('success', $name . ' saved. Add its rooms and beds.');
    }

    public function deleteBuilding(string $slug, int $id)
    {
        $b    = $this->building($id);
        $back = redirect()->to($this->url('hostel/buildings'));
        if (! $b) {
            return $back->with('error', 'Building not found.');
        }
        if ($this->db->query('SELECT 1 FROM hostel_allocations a JOIN hostel_beds d ON d.id = a.bed_id JOIN hostel_rooms r ON r.id = d.room_id WHERE r.building_id = ? LIMIT 1', [$id])->getRow()) {
            return $back->with('error', $b['name'] . ' has students’ bed history, so it can’t be deleted. Mark it Inactive instead.');
        }
        $this->db->table('hostel_buildings')->where('id', $id)->delete();

        return $back->with('success', $b['name'] . ' deleted with its rooms and beds.');
    }

    /* ------------------------------------------------------------------ rooms & beds */

    /** Rooms of a building with keys, beds and who is in each bed */
    protected function roomsOf(int $buildingId): array
    {
        $rooms = $this->db->query('SELECT * FROM hostel_rooms WHERE building_id = ? ORDER BY floor IS NULL, floor, LENGTH(room_no), room_no', [$buildingId])->getResultArray();
        if (! $rooms) {
            return [];
        }
        $ids  = array_column($rooms, 'id');
        $keys = $beds = [];
        foreach ($this->db->table('hostel_room_keys')->whereIn('room_id', $ids)->orderBy('id')->get()->getResultArray() as $k) {
            $keys[$k['room_id']][] = $k;
        }
        foreach ($this->db->query('SELECT d.*, a.id alloc_id, a.from_date, a.student_id, s.name student, s.gender, s.admission_no, s.photo_url, e.id enrollment_id, c.name class_name, sec.name section,
                (SELECT 1 FROM hostel_allocations h WHERE h.bed_id = d.id LIMIT 1) used
            FROM hostel_beds d LEFT JOIN hostel_allocations a ON a.bed_id = d.id AND a.status = "Active" LEFT JOIN students s ON s.id = a.student_id
            LEFT JOIN student_enrollments e ON e.student_id = s.id AND e.session_id = ? LEFT JOIN classes c ON c.id = e.class_id LEFT JOIN sections sec ON sec.id = e.section_id
            WHERE d.room_id IN ? ORDER BY LENGTH(d.bed_no), d.bed_no', [$this->ses(), $ids])->getResultArray() as $d) {
            $beds[$d['room_id']][] = $d;
        }
        foreach ($rooms as &$r) {
            $r['keys'] = $keys[$r['id']] ?? [];
            $r['beds'] = $beds[$r['id']] ?? [];
        }

        return $rooms;
    }

    public function rooms(string $slug)
    {
        $list = $this->buildingsList();
        $b    = $this->building((int) $this->request->getGet('b')) ?? ($list ? $this->building((int) $list[0]['id']) : null);

        return $this->render('hostel_rooms', ['title' => 'Rooms & beds', 'page' => 'h-rooms', 'buildings' => $list, 'b' => $b, 'rooms' => $b ? $this->roomsOf((int) $b['id']) : []]);
    }

    /** "A-1 - Warden" lines → [['key_no' => 'A-1', 'holder' => 'Warden'], …] */
    protected static function parseKeys(?string $text): array
    {
        $out = [];
        foreach (preg_split('/[\r\n,]+/', (string) $text) as $line) {
            $parts = array_map('trim', explode(' - ', $line, 2));
            $k     = mb_substr(preg_replace('/\s+/', ' ', strip_tags($parts[0])), 0, 30);
            if ($k !== '' && ! isset($out[mb_strtolower($k)])) {
                $out[mb_strtolower($k)] = ['key_no' => $k, 'holder' => isset($parts[1]) ? mb_substr(strip_tags($parts[1]), 0, 80) ?: null : null];
            }
        }

        return array_values($out);
    }

    protected static function bedName(int $i, string $style): string
    {
        return $style === 'alpha' ? ($i <= 26 ? chr(64 + $i) : 'B' . $i) : (string) $i;
    }

    public function saveRoom(string $slug)
    {
        $p    = $this->request->getPost();
        $id   = (int) ($p['id'] ?? 0);
        $b    = $this->building((int) ($p['building_id'] ?? 0));
        $back = redirect()->to($this->url('hostel/rooms?b=' . ($b['id'] ?? '')));
        if (! $b) {
            return $back->with('error', 'Choose the building.');
        }
        $no = self::clean($p['room_no'] ?? '', 20);
        if ($no === '') {
            return $back->with('error', 'Enter the room number.');
        }
        if ($this->db->table('hostel_rooms')->where(['building_id' => $b['id'], 'room_no' => $no])->where('id <>', $id)->countAllResults()) {
            return $back->with('error', 'Room ' . $no . ' is already in ' . $b['name'] . '.');
        }
        $want = max(0, min(50, (int) ($p['beds'] ?? 0)));
        $row  = ['room_no' => $no, 'floor' => self::clean($p['floor'] ?? '', 20) ?: null, 'room_type' => self::clean($p['room_type'] ?? '', 40) ?: null,
            'note' => self::clean($p['note'] ?? '', 255) ?: null, 'status' => ($p['status'] ?? '') === 'Inactive' ? 'Inactive' : 'Active'];
        $this->db->transStart();
        if ($id) {
            if (! $this->db->table('hostel_rooms')->where(['id' => $id, 'building_id' => $b['id']])->countAllResults()) {
                return $back->with('error', 'Room not found.');
            }
            if ($row['status'] === 'Inactive' && $this->db->query('SELECT 1 FROM hostel_allocations a JOIN hostel_beds d ON d.id = a.bed_id WHERE d.room_id = ? AND a.status = "Active" LIMIT 1', [$id])->getRow()) {
                return $back->with('error', 'Room ' . $no . ' has students. Shift or vacate them before closing it.');
            }
            $this->db->table('hostel_rooms')->where('id', $id)->update($row);
        } else {
            $this->db->table('hostel_rooms')->insert($row + ['school_id' => $this->sid(), 'building_id' => $b['id']]);
            $id = (int) $this->db->insertID();
        }
        // keys: replace with the list given
        $this->db->table('hostel_room_keys')->where('room_id', $id)->delete();
        foreach (self::parseKeys($p['keys'] ?? '') as $k) {
            $this->db->table('hostel_room_keys')->insert($k + ['room_id' => $id]);
        }
        // beds: add to reach the number, or remove free unused beds from the end
        $beds  = $this->db->query('SELECT d.id, d.bed_no, (SELECT 1 FROM hostel_allocations a WHERE a.bed_id = d.id LIMIT 1) used FROM hostel_beds d WHERE d.room_id = ? ORDER BY LENGTH(d.bed_no), d.bed_no', [$id])->getResultArray();
        $style = ($p['bed_style'] ?? '') === 'alpha' || ($beds && ctype_alpha($beds[0]['bed_no'])) ? 'alpha' : 'num';
        $note  = '';
        if ($want > count($beds)) {
            $have = array_column($beds, 'bed_no');
            for ($i = 1, $n = count($beds); $n < $want; $i++) {
                $name = self::bedName($i, $style);
                if (! in_array($name, $have, true)) {
                    $this->db->table('hostel_beds')->insert(['room_id' => $id, 'bed_no' => $name]);
                    $n++;
                }
            }
        } elseif ($want < count($beds)) {
            $extra = count($beds) - $want;
            foreach (array_reverse($beds) as $d) {
                if (! $extra) {
                    break;
                }
                if (! $d['used']) {
                    $this->db->table('hostel_beds')->where('id', $d['id'])->delete();
                    $extra--;
                }
            }
            if ($extra) {
                $note = ' ' . $extra . ' bed(s) kept because students have used them; block them instead.';
            }
        }
        $this->db->transComplete();

        return $back->with('success', 'Room ' . $no . ' saved.' . $note);
    }

    /** Many rooms at once: numbers from–to, same floor, beds and keys per room */
    public function bulkRooms(string $slug)
    {
        $p    = $this->request->getPost();
        $b    = $this->building((int) ($p['building_id'] ?? 0));
        $back = redirect()->to($this->url('hostel/rooms?b=' . ($b['id'] ?? '')));
        $from = (int) ($p['from'] ?? 0);
        $to   = (int) ($p['to'] ?? 0);
        if (! $b || $from < 0 || $to < $from || $to - $from > 199) {
            return $back->with('error', 'Enter room numbers from and to (up to 200 rooms at a time).');
        }
        $beds  = max(0, min(50, (int) ($p['beds'] ?? 0)));
        $keys  = max(0, min(10, (int) ($p['keys'] ?? 0)));
        $style = ($p['bed_style'] ?? '') === 'alpha' ? 'alpha' : 'num';
        $pre   = self::clean($p['prefix'] ?? '', 8);
        $made  = $skip = 0;
        $this->db->transStart();
        for ($n = $from; $n <= $to; $n++) {
            $no = $pre . $n;
            if ($this->db->table('hostel_rooms')->where(['building_id' => $b['id'], 'room_no' => $no])->countAllResults()) {
                $skip++;
                continue;
            }
            $this->db->table('hostel_rooms')->insert(['school_id' => $this->sid(), 'building_id' => $b['id'], 'room_no' => $no,
                'floor' => self::clean($p['floor'] ?? '', 20) ?: null, 'room_type' => self::clean($p['room_type'] ?? '', 40) ?: null]);
            $rid = (int) $this->db->insertID();
            for ($i = 1; $i <= $beds; $i++) {
                $this->db->table('hostel_beds')->insert(['room_id' => $rid, 'bed_no' => self::bedName($i, $style)]);
            }
            for ($i = 1; $i <= $keys; $i++) {
                $this->db->table('hostel_room_keys')->insert(['room_id' => $rid, 'key_no' => $no . '-K' . $i]);
            }
            $made++;
        }
        $this->db->transComplete();

        return $back->with('success', $made . ' room' . ($made === 1 ? '' : 's') . ' added with ' . $beds . ' bed' . ($beds === 1 ? '' : 's') . ' each' . ($skip ? '; ' . $skip . ' already existed' : '') . '.');
    }

    public function deleteRoom(string $slug, int $id)
    {
        $r    = $this->db->table('hostel_rooms')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        $back = redirect()->to($this->url('hostel/rooms?b=' . ($r['building_id'] ?? '')));
        if (! $r) {
            return $back->with('error', 'Room not found.');
        }
        if ($this->db->query('SELECT 1 FROM hostel_allocations a JOIN hostel_beds d ON d.id = a.bed_id WHERE d.room_id = ? LIMIT 1', [$id])->getRow()) {
            return $back->with('error', 'Room ' . $r['room_no'] . ' has students’ bed history, so it can’t be deleted. Mark it Inactive instead.');
        }
        $this->db->table('hostel_rooms')->where('id', $id)->delete();

        return $back->with('success', 'Room ' . $r['room_no'] . ' deleted.');
    }

    protected function bed(int $id): ?array
    {
        return $this->db->query('SELECT d.*, r.room_no, r.building_id, r.status room_status, b.name building, b.type btype, b.status bstatus
            FROM hostel_beds d JOIN hostel_rooms r ON r.id = d.room_id JOIN hostel_buildings b ON b.id = r.building_id WHERE d.id = ? AND b.school_id = ?', [$id, $this->sid()])->getRowArray();
    }

    /** Block a bed (repair) or make it available again */
    public function toggleBed(string $slug, int $id)
    {
        $d = $this->bed($id);
        if (! $d) {
            return $this->reply(false, 'Bed not found.');
        }
        if ($d['status'] === 'Available' && $this->db->table('hostel_allocations')->where(['bed_id' => $id, 'status' => 'Active'])->countAllResults()) {
            return $this->reply(false, 'Someone is in this bed. Shift or vacate them first.', $d['building_id']);
        }
        $new = $d['status'] === 'Available' ? 'Blocked' : 'Available';
        $this->db->table('hostel_beds')->where('id', $id)->update(['status' => $new, 'note' => $new === 'Blocked' ? self::clean($this->request->getPost('note'), 150) ?: null : null]);

        return $this->reply(true, 'Room ' . $d['room_no'] . ', bed ' . $d['bed_no'] . ($new === 'Blocked' ? ' blocked.' : ' available again.'), $d['building_id']);
    }

    /* ------------------------------------------------------------------ allocate */

    public function allocate(string $slug)
    {
        $list = $this->buildingsList();
        $b    = $this->building((int) $this->request->getGet('b')) ?? ($list ? $this->building((int) $list[0]['id']) : null);

        return $this->render('hostel_allocate', ['title' => 'Allocate beds', 'page' => 'h-allocate', 'buildings' => $list, 'b' => $b,
            'rooms' => $b ? $this->roomsOf((int) $b['id']) : [], 'months' => $this->months(), 'today' => date('Y-m-d')]);
    }

    /** JSON: students of this session to put in a bed (not already in one), matching the building's boys / girls type */
    public function searchStudents(string $slug)
    {
        $q    = trim((string) $this->request->getGet('q'));
        $bed  = $this->bed((int) $this->request->getGet('bed'));
        $b    = $this->db->table('student_enrollments e')->select('e.id enrollment_id, st.id student_id, st.name, st.admission_no, st.gender, st.father_name, st.father_phone, c.name class_name, sec.name section')
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => $this->ses(), 'st.status' => 'Active'])
            ->where('NOT EXISTS (SELECT 1 FROM hostel_allocations a WHERE a.student_id = st.id AND a.status = "Active")', null, false);
        if ($bed && $bed['btype'] !== 'Co-ed') {
            $b->where('st.gender', $bed['btype'] === 'Boys' ? 'Male' : 'Female');
        }
        if ($q !== '') {
            $b->groupStart()->like('st.name', $q)->orLike('st.admission_no', $q)->orLike('st.father_phone', $q)->orLike('st.father_name', $q)->groupEnd();
        }

        return $this->response->setJSON(['students' => $b->orderBy('st.name')->limit(15)->get()->getResultArray()]);
    }

    /** JSON: the hostel fee heads this student's class pays, with the months each is billed in */
    public function feePreview(string $slug)
    {
        $e = $this->db->table('student_enrollments')->select('id, class_id')->where(['id' => (int) $this->request->getGet('enr'), 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $e) {
            return $this->response->setJSON(['heads' => []]);
        }
        $heads = $this->db->query('SELECT h.id, h.name, fs.amount, GROUP_CONCAT(m.month_no) months FROM fee_heads h
            JOIN fee_structure fs ON fs.fee_head_id = h.id AND fs.session_id = ? AND fs.class_id = ? AND fs.amount > 0
            LEFT JOIN fee_head_months m ON m.fee_head_id = h.id AND m.session_id = fs.session_id AND m.class_id = fs.class_id
            WHERE h.school_id = ? AND h.hostel_only = 1 AND h.is_transport = 0 GROUP BY h.id, h.name, fs.amount ORDER BY h.sort_order', [$this->ses(), $e['class_id'], $this->sid()])->getResultArray();

        return $this->response->setJSON(['heads' => array_map(static fn ($h) => ['name' => $h['name'], 'amount' => (float) $h['amount'], 'months' => array_map('intval', array_filter(explode(',', (string) $h['months'])))], $heads)]);
    }

    /** The student's enrollment in the current session */
    protected function enrollmentOf(int $studentId): ?array
    {
        return $this->db->query('SELECT e.id, e.student_id, st.name, st.gender, st.status FROM student_enrollments e JOIN students st ON st.id = e.student_id
            WHERE e.student_id = ? AND e.school_id = ? AND e.session_id = ?', [$studentId, $this->sid(), $this->ses()])->getRowArray();
    }

    protected function bedProblem(?array $d, ?array $stu): ?string
    {
        if (! $d) {
            return 'Bed not found.';
        }
        if ($d['status'] !== 'Available' || $d['room_status'] !== 'Active' || $d['bstatus'] !== 'Active') {
            return 'Room ' . $d['room_no'] . ', bed ' . $d['bed_no'] . ' is blocked or closed.';
        }
        if ($stu && $d['btype'] !== 'Co-ed' && $stu['gender'] !== ($d['btype'] === 'Boys' ? 'Male' : 'Female')) {
            return $d['building'] . ' is a ' . strtolower($d['btype']) . '’ hostel; ' . $stu['name'] . ' can’t be given a bed there.';
        }

        return null;
    }

    public function assign(string $slug)
    {
        $p     = $this->request->getPost();
        $d     = $this->bed((int) ($p['bed_id'] ?? 0));
        $e     = $this->enrollmentOf((int) ($p['student_id'] ?? 0));
        $month = (int) ($p['from_month'] ?? 0);
        $date  = (string) ($p['from_date'] ?? '');
        if (! $e || $e['status'] !== 'Active') {
            return $this->reply(false, 'Choose an active student of this session.', $d['building_id'] ?? null);
        }
        if ($err = $this->bedProblem($d, $e)) {
            return $this->reply(false, $err, $d['building_id'] ?? null);
        }
        if (! in_array($month, array_map('intval', array_column($this->months(), 'month_no')), true)) {
            return $this->reply(false, 'Choose the month hostel fees start from.', $d['building_id']);
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }
        try {
            $this->db->transException(true)->transStart();
            $this->db->table('hostel_allocations')->insert(['school_id' => $this->sid(), 'student_id' => $e['student_id'], 'bed_id' => $d['id'], 'from_date' => $date,
                'note' => self::clean($p['note'] ?? '', 255) ?: null, 'created_by' => (int) $this->me['id']]);
            $this->db->table('students')->where('id', $e['student_id'])->update(['hostel' => 1]);
            $this->db->table('student_enrollments')->where('id', $e['id'])->update(['hostel_from' => $month, 'hostel_to' => null]);
            $this->db->transComplete();
        } catch (Throwable) {
            $this->db->transException(false);

            return $this->reply(false, 'That bed or student was just given to someone else. Reload and try again.', $d['building_id']);
        }
        $this->db->transException(false);
        (new Fees())->generate((int) $e['id']);

        return $this->reply(true, $e['name'] . ' is in ' . $d['building'] . ', room ' . $d['room_no'] . ', bed ' . $d['bed_no'] . '. Hostel fees are billed from ' . date('F', mktime(0, 0, 0, $month, 1)) . '.', $d['building_id']);
    }

    protected function allocation(int $id): ?array
    {
        return $this->db->query('SELECT a.*, s.name, s.gender, d.room_id, d.bed_no, r.room_no, r.building_id FROM hostel_allocations a JOIN students s ON s.id = a.student_id
            JOIN hostel_beds d ON d.id = a.bed_id JOIN hostel_rooms r ON r.id = d.room_id WHERE a.id = ? AND a.school_id = ? AND a.status = "Active"', [$id, $this->sid()])->getRowArray();
    }

    public function vacate(string $slug, int $id)
    {
        $a = $this->allocation($id);
        if (! $a) {
            return $this->reply(false, 'This bed is already free.');
        }
        $keep = (int) $this->request->getPost('keep_till');
        $date = (string) $this->request->getPost('to_date');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $a['from_date']) {
            $date = max(date('Y-m-d'), $a['from_date']);
        }
        if ($keep && ! in_array($keep, array_map('intval', array_column($this->months(), 'month_no')), true)) {
            return $this->reply(false, 'Choose a month of this session.', $a['building_id']);
        }
        $e = $this->enrollmentOf((int) $a['student_id']);
        $this->db->transStart();
        $this->db->table('hostel_allocations')->where('id', $id)->update(['status' => 'Left', 'to_date' => $date, 'ended_by' => (int) $this->me['id'],
            'note' => self::clean($this->request->getPost('note'), 255) ?: $a['note']]);
        $this->db->table('students')->where('id', $a['student_id'])->update(['hostel' => 0]);
        if ($e) {
            $this->db->table('student_enrollments')->where('id', $e['id'])->update(['hostel_to' => $keep ?: null] + ($keep ? [] : ['hostel_from' => null]));
        }
        $this->db->transComplete();
        if ($e) {
            (new Fees())->generate((int) $e['id']);
        }

        return $this->reply(true, $a['name'] . ' has left room ' . $a['room_no'] . '. ' . ($keep ? 'Hostel fees kept till ' . date('F', mktime(0, 0, 0, $keep, 1)) . '; later unpaid months removed.' : 'Unpaid hostel fees removed.') . ' Paid months are not changed.', $a['building_id']);
    }

    public function shift(string $slug, int $id)
    {
        $a = $this->allocation($id);
        $d = $this->bed((int) $this->request->getPost('bed_id'));
        if (! $a) {
            return $this->reply(false, 'This allocation has ended.');
        }
        if ($err = $this->bedProblem($d, ['name' => $a['name'], 'gender' => $a['gender']])) {
            return $this->reply(false, $err, $a['building_id']);
        }
        try {
            $this->db->transException(true)->transStart();
            $this->db->table('hostel_allocations')->where('id', $id)->update(['status' => 'Shifted', 'to_date' => date('Y-m-d'), 'ended_by' => (int) $this->me['id']]);
            $this->db->table('hostel_allocations')->insert(['school_id' => $this->sid(), 'student_id' => $a['student_id'], 'bed_id' => $d['id'], 'from_date' => date('Y-m-d'),
                'note' => 'Shifted from room ' . $a['room_no'] . ', bed ' . $a['bed_no'], 'created_by' => (int) $this->me['id']]);
            $this->db->transComplete();
        } catch (Throwable) {
            $this->db->transException(false);

            return $this->reply(false, 'That bed was just taken. Choose another.', $a['building_id']);
        }
        $this->db->transException(false);

        return $this->reply(true, $a['name'] . ' moved to ' . $d['building'] . ', room ' . $d['room_no'] . ', bed ' . $d['bed_no'] . '. Fees are not changed.', $d['building_id']);
    }

    /** JSON: free beds anywhere, for "shift to" */
    public function freeBeds(string $slug)
    {
        $rows = $this->db->query('SELECT d.id, d.bed_no, r.room_no, r.floor, b.name building, b.type FROM hostel_beds d JOIN hostel_rooms r ON r.id = d.room_id JOIN hostel_buildings b ON b.id = r.building_id
            WHERE b.school_id = ? AND b.status = "Active" AND r.status = "Active" AND d.status = "Available"
              AND NOT EXISTS (SELECT 1 FROM hostel_allocations a WHERE a.bed_id = d.id AND a.status = "Active")
            ORDER BY b.name, LENGTH(r.room_no), r.room_no, LENGTH(d.bed_no), d.bed_no LIMIT 2000', [$this->sid()])->getResultArray();

        return $this->response->setJSON(['beds' => $rows]);
    }

    /* ------------------------------------------------------------------ report & fees */

    public function students(string $slug)
    {
        return $this->render('hostel_students', ['title' => 'Hostel students', 'page' => 'h-students', 'buildings' => $this->buildingsList(),
            'classes' => $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray()]);
    }

    public function studentsList(string $slug)
    {
        $ses  = $this->ses();
        $h    = '(SELECT id FROM fee_heads WHERE school_id = a.school_id AND hostel_only = 1)';
        $line = "FROM student_fees f WHERE f.enrollment_id = e.id AND f.fee_head_id IN {$h}";
        $b    = $this->db->table('hostel_allocations a')->select("a.id, a.status, a.from_date, a.to_date, s.name, s.gender, s.admission_no, s.father_name, s.father_phone, e.id enrollment_id,
                c.name class_name, sec.name section, d.bed_no, r.room_no, r.floor, hb.name building,
                (SELECT GROUP_CONCAT(k.key_no SEPARATOR ', ') FROM hostel_room_keys k WHERE k.room_id = r.id) room_keys,
                (SELECT COALESCE(SUM(f.amount - f.concession), 0) {$line}) fee_total,
                (SELECT COALESCE(SUM(f.paid + f.discount), 0) {$line}) fee_paid,
                (SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) {$line} AND f.due_on <= CURDATE()) fee_due", false)
            ->join('students s', 's.id = a.student_id')->join('hostel_beds d', 'd.id = a.bed_id')->join('hostel_rooms r', 'r.id = d.room_id')->join('hostel_buildings hb', 'hb.id = r.building_id')
            ->join('student_enrollments e', "e.student_id = s.id AND e.session_id = {$ses}", 'left')->join('classes c', 'c.id = e.class_id', 'left')->join('sections sec', 'sec.id = e.section_id', 'left')
            ->where('a.school_id', $this->sid());
        $st = (string) $this->request->getGet('status');
        $b->where('a.status', in_array($st, ['Left', 'Shifted'], true) ? $st : 'Active');
        ($v = (int) $this->request->getGet('building')) && $b->where('hb.id', $v);
        ($v = (int) $this->request->getGet('class')) && $b->where('e.class_id', $v);
        ($v = (string) $this->request->getGet('gender')) && $b->where('s.gender', $v);
        if ($this->request->getGet('due') === '1') {
            $b->where("(SELECT COALESCE(SUM(f.amount - f.concession - f.paid - f.discount), 0) {$line} AND f.due_on <= CURDATE()) > 0", null, false);
        }

        return ServerTable::respond($b, ['search' => ['s.name', 's.admission_no', 's.father_name', 's.father_phone', 'r.room_no'],
            'sort' => ['name' => 's.name', 'building' => 'hb.name, LENGTH(r.room_no), r.room_no, d.bed_no', 'from_date' => 'a.from_date', 'fee_due' => 'fee_due', 'class_name' => 'c.sort_order'],
            'default' => ['hb.name, LENGTH(r.room_no), r.room_no, LENGTH(d.bed_no), d.bed_no', 'ASC'], 'file' => 'hostel-students',
            'csv' => ['Student' => 'name', 'Gender' => 'gender', 'Class' => fn ($r) => $r['class_name'] ? $r['class_name'] . '-' . $r['section'] : '', 'Adm. no.' => 'admission_no', 'Father' => 'father_name',
                'Phone' => 'father_phone', 'Building' => 'building', 'Floor' => 'floor', 'Room' => 'room_no', 'Bed' => 'bed_no', 'Room keys' => 'room_keys',
                'From' => 'from_date', 'To' => 'to_date', 'Hostel fee (session)' => 'fee_total', 'Paid' => 'fee_paid', 'Due today' => 'fee_due']]);
    }

    /** Hostel fee heads and what each class pays (set in Fee Management) */
    public function fees(string $slug)
    {
        $heads = $this->db->table('fee_heads')->where(['school_id' => $this->sid(), 'hostel_only' => 1, 'is_transport' => 0])->orderBy('sort_order')->get()->getResultArray();
        $amt = $mon = [];
        if ($heads) {
            foreach ($this->db->table('fee_structure')->where('session_id', $this->ses())->whereIn('fee_head_id', array_column($heads, 'id'))->get()->getResultArray() as $r) {
                $amt[$r['fee_head_id']][$r['class_id']] = (float) $r['amount'];
            }
            foreach ($this->db->query('SELECT m.fee_head_id, m.class_id, COUNT(*) n FROM fee_head_months m JOIN session_months sm ON sm.month_no = m.month_no AND sm.session_id = m.session_id AND sm.school_id = m.school_id AND sm.fees_collection = 1
                WHERE m.session_id = ? AND m.fee_head_id IN ? GROUP BY m.fee_head_id, m.class_id', [$this->ses(), array_column($heads, 'id')])->getResultArray() as $r) {
                $mon[$r['fee_head_id']][$r['class_id']] = (int) $r['n'];
            }
        }

        return $this->render('hostel_fees', ['title' => 'Hostel fees', 'page' => 'h-fees', 'heads' => $heads, 'amt' => $amt, 'mon' => $mon,
            'classes' => $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray(),
            'hostelers' => (int) $this->db->table('students')->where(['school_id' => $this->sid(), 'hostel' => 1, 'status' => 'Active'])->countAllResults()]);
    }

    protected function reply(bool $ok, string $msg, $buildingId = null)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(($ok ? ['message' => $msg] : ['error' => $msg]) + ['csrf' => csrf_hash()]);
        }

        return redirect()->to($this->url('hostel/allocate' . ($buildingId ? '?b=' . $buildingId : '')))->with($ok ? 'success' : 'error', $msg);
    }
}
