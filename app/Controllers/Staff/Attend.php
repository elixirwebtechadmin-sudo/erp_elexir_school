<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Libraries\Payroll;

/**
 * Teacher portal: check in / check out on the phone. Allowed only when self attendance is on, inside the check-in
 * window, and when the phone's location is within the campus radius set by the school (distance worked out here).
 */
class Attend extends BaseController
{
    private function ctx(): array
    {
        $db     = db_connect();
        $me     = session('school_user');
        $school = $db->table('schools')->where('id', $me['school_id'])->get()->getRowArray();
        $ses    = (new \App\Libraries\SchoolService($db))->currentSession((int) $school['id']);

        return [$db, $me, $school, new Payroll($db, (int) $school['id'], (int) ($ses['id'] ?? 0))];
    }

    /** Metres between two points (haversine) */
    public static function metres(float $a1, float $o1, float $a2, float $o2): int
    {
        $r = 6371000;
        $x = sin(deg2rad($a2 - $a1) / 2) ** 2 + cos(deg2rad($a1)) * cos(deg2rad($a2)) * sin(deg2rad($o2 - $o1) / 2) ** 2;

        return (int) round(2 * $r * asin(min(1, sqrt($x))));
    }

    /** Today's state for the home card */
    public static function today(\CodeIgniter\Database\BaseConnection $db, int $school, int $user, Payroll $pay): array
    {
        $s   = $pay->settings();
        $d   = date('Y-m-d');
        $row = $db->table('staff_attendance')->where(['user_id' => $user, 'date' => $d])->get()->getRowArray();
        $lv  = $db->query('SELECT t.code FROM staff_leaves l JOIN leave_types t ON t.id = l.type_id WHERE l.school_id = ? AND l.user_id = ? AND l.status = "approved" AND ? BETWEEN l.from_date AND l.to_date AND l.half_day = 0 LIMIT 1', [$school, $user, $d])->getRow();
        $off = ($s['skip_sundays'] && date('N') === '7') ? 'Sunday' : (isset($pay->holidays($d, $d)[$d]) ? 'Holiday' : null);
        $m   = date('Y-m-01');
        $cnt = array_column($db->query('SELECT status, COUNT(*) n FROM staff_attendance WHERE user_id = ? AND date BETWEEN ? AND ? GROUP BY status', [$user, $m, date('Y-m-t')])->getResultArray(), 'n', 'status');

        return ['on' => (bool) $s['att_self'], 'off' => $off, 'leave' => $lv->code ?? null, 'row' => $row ? ['status' => $row['status'], 'in' => $row['in_time'] ? substr($row['in_time'], 0, 5) : null,
            'out' => $row['out_time'] ? substr($row['out_time'], 0, 5) : null, 'source' => $row['source']] : null, 'from' => $s['att_from'], 'to' => $s['att_to'], 'late' => $s['att_late'], 'checkout' => (bool) $s['att_out'],
            'radius' => (int) $s['att_radius'], 'month' => ['P' => (int) ($cnt['P'] ?? 0), 'A' => (int) ($cnt['A'] ?? 0), 'L' => (int) ($cnt['L'] ?? 0), 'HD' => (int) ($cnt['HD'] ?? 0)]];
    }

    public function check(string $slug)
    {
        [$db, $me, $school, $pay] = $this->ctx();
        $reply = fn (array $r) => $this->response->setJSON($r + ['csrf' => csrf_hash()]);
        $s     = $pay->settings();
        $t     = self::today($db, (int) $school['id'], (int) $me['id'], $pay);
        $kind  = $this->request->getPost('kind') === 'out' ? 'out' : 'in';
        $now   = date('H:i');
        if (! $s['att_self'] || $s['att_lat'] === '' || $s['att_lng'] === '') {
            return $reply(['error' => 'Self attendance is not turned on. The office marks attendance.']);
        }
        if ($t['off']) {
            return $reply(['error' => 'No school today (' . $t['off'] . ').']);
        }
        if ($t['leave'] && $kind === 'in') {
            return $reply(['error' => 'You are on leave today (' . $t['leave'] . '). If you came, ask the office to change it.']);
        }
        $lat = $this->request->getPost('lat');
        $lng = $this->request->getPost('lng');
        $acc = (int) round((float) $this->request->getPost('accuracy'));
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return $reply(['error' => 'Could not read your location. Turn on location for the browser and try again.']);
        }
        $dist  = self::metres((float) $s['att_lat'], (float) $s['att_lng'], (float) $lat, (float) $lng);
        $allow = (int) $s['att_radius'] + min(max(0, $acc), 30);   // a little room for GPS error
        if ($acc > 500) {
            return $reply(['error' => 'Your location is not exact enough (±' . $acc . ' m). Go outdoors or turn on GPS / precise location and try again.']);
        }
        if ($dist > $allow) {
            return $reply(['error' => 'You are ' . ($dist >= 1000 ? round($dist / 1000, 1) . ' km' : $dist . ' m') . ' from the school. Check-in works within ' . (int) $s['att_radius'] . ' m of the campus.', 'distance' => $dist]);
        }
        $row = $t['row'];
        if ($kind === 'in') {
            if ($now < $s['att_from'] || $now > $s['att_to']) {
                return $reply(['error' => 'Check-in is open from ' . $s['att_from'] . ' to ' . $s['att_to'] . '. Ask the office to mark you.']);
            }
            if ($row && $row['in']) {
                return $reply(['error' => 'You already checked in at ' . $row['in'] . '.']);
            }
            $db->query('INSERT INTO staff_attendance (school_id, user_id, date, status, in_time, source, in_lat, in_lng, in_distance, in_accuracy, marked_by) VALUES (?, ?, ?, "P", ?, "self", ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = IF(status IN ("A", "P"), "P", status), in_time = VALUES(in_time), source = "self", in_lat = VALUES(in_lat), in_lng = VALUES(in_lng), in_distance = VALUES(in_distance), in_accuracy = VALUES(in_accuracy)',
                [$school['id'], $me['id'], date('Y-m-d'), date('H:i:s'), round((float) $lat, 6), round((float) $lng, 6), $dist, $acc ?: null, $me['id']]);
            $msg = 'Checked in at ' . $now . ($now > $s['att_late'] ? ' (late – after ' . $s['att_late'] . ')' : '') . ' · ' . $dist . ' m from school';
        } else {
            if (! $s['att_out']) {
                return $reply(['error' => 'Check-out is not used at this school.']);
            }
            if (! $row || ! $row['in']) {
                return $reply(['error' => 'Check in first.']);
            }
            $db->table('staff_attendance')->where(['user_id' => $me['id'], 'date' => date('Y-m-d')])->update(['out_time' => date('H:i:s'), 'out_distance' => $dist]);
            $msg = 'Checked out at ' . $now;
        }

        return $reply(['ok' => true, 'message' => $msg]);
    }
}
