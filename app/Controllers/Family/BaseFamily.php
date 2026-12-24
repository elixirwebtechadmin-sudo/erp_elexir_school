<?php

namespace App\Controllers\Family;

use App\Controllers\BaseController;
use App\Libraries\SchoolService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Parent / student panel (/s/{slug}/parent).
 * A parent sees every child linked to them; a student sees only themself.
 */
abstract class BaseFamily extends BaseController
{
    protected BaseConnection $db;
    protected SchoolService $svc;
    protected array $me;
    protected array $school;
    protected ?array $session;
    protected array $children = [];
    protected ?array $child   = null;
    protected ?array $enrollment = null;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['sa', 'url', 'form']);
        $this->db      = db_connect();
        $this->svc     = new SchoolService($this->db);
        $this->me      = \App\Libraries\ApiTokens::$user ?? session('school_user') ?? [];
        $this->school  = $this->db->table('schools')->where('id', $this->me['school_id'] ?? 0)->get()->getRowArray() ?? [];
        $this->session = $this->school ? $this->svc->currentSession((int) $this->school['id']) : null;

        if (($this->me['role_key'] ?? '') === 'parent' && ! empty($this->me['guardian_id'])) {
            $this->children = $this->svc->children((int) $this->me['guardian_id']);
        } elseif (! empty($this->me['student_id'])) {
            // a student sees themself first, then brothers / sisters (students sharing a parent)
            $this->children = $this->svc->siblings((int) $this->me['student_id'], (int) $this->school['id']);
        }
        $want = \App\Libraries\ApiTokens::$user !== null
            ? (int) ($this->request->getGet('child') ?: $this->request->getHeaderLine('X-Child'))   // app: the child is sent with each request
            : (int) session('family_child');
        foreach ($this->children as $c) {
            if ((int) $c['id'] === $want) {
                $this->child = $c;
            }
        }
        $this->child ??= $this->children[0] ?? null;

        if ($this->child) {
            // this session's class; otherwise the latest one
            $this->enrollment = $this->db->query('SELECT e.*, c.name class_name, sec.name section, a.label session FROM student_enrollments e
                JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id JOIN academic_sessions a ON a.id = e.session_id
                WHERE e.student_id = ? ORDER BY (e.session_id = ?) DESC, a.start_year DESC LIMIT 1', [$this->child['id'], $this->session['id'] ?? 0])->getRowArray();
        }
    }

    protected function url(string $path = ''): string
    {
        return site_url('s/' . $this->school['slug'] . '/parent' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }

    protected function render(string $view, array $data = [])
    {
        if (\App\Libraries\ApiTokens::$user !== null) {   // mobile app: the same data as JSON
            unset($data['title'], $data['page']);

            return $this->response->setJSON(['ok' => true, 'data' => self::clean($data), 'child' => $this->child ? self::childCard($this->child) : null, 'children' => array_map([self::class, 'childCard'], $this->children),
                'enrollment' => $this->enrollment ? ['id' => (int) $this->enrollment['id'], 'class' => $this->enrollment['class_name'], 'section' => $this->enrollment['section'], 'roll_no' => $this->enrollment['roll_no'], 'session' => $this->enrollment['session']] : null,
                'unread' => $this->unreadBoxes()]);
        }

        return view('school/family/' . $view, $data + [
            'me' => $this->me, 'school' => $this->school, 'session' => $this->session, 'base' => $this->url(),
            'children' => $this->children, 'child' => $this->child, 'e' => $this->enrollment, 'isParent' => $this->me['role_key'] === 'parent',
            'unreadBox' => $this->unreadBoxes(),
        ]);
    }

    /** Never send hashes or secrets to the app */
    protected static function clean(mixed $v): mixed
    {
        if (! is_array($v)) {
            return $v instanceof \Closure ? null : $v;
        }
        $out = [];
        foreach ($v as $k => $x) {
            if (is_string($k) && preg_match('/aadhaar_hash|password|secret|token_hash/i', $k)) {
                continue;
            }
            $out[$k] = self::clean($x);
        }

        return $out;
    }

    /** What the app needs about a child (no Aadhaar or other private fields) */
    public static function childCard(array $c): array
    {
        return ['id' => (int) $c['id'], 'name' => $c['name'], 'relation' => $c['relation'] ?? null, 'admission_no' => $c['admission_no'] ?? null, 'class' => trim(($c['class_name'] ?? '') . (isset($c['section']) && $c['section'] !== null ? '-' . $c['section'] : ''), '-') ?: null,
            'roll_no' => $c['roll_no'] ?? null, 'photo' => ! empty($c['photo_url']) ? base_url($c['photo_url']) : null, 'gender' => $c['gender'] ?? null, 'dob' => $c['dob'] ?? null];
    }

    /** School messages to this child not opened yet, per inbox (homework / notices / messages) */
    protected function unreadBoxes(): array
    {
        $out = ['homework' => 0, 'notices' => 0, 'messages' => 0];
        if (! $this->enrollment) {
            return $out;
        }
        foreach ($this->db->query('SELECT m.type, COUNT(*) n FROM message_recipients r JOIN messages m ON m.id = r.message_id
                WHERE r.enrollment_id = ? AND r.opened_at IS NULL AND m.status = "Sent" GROUP BY m.type', [$this->enrollment['id']])->getResultArray() as $r) {
            $out[\App\Libraries\Messaging::box($r['type'])] += (int) $r['n'];
        }
        // activities open for payment that the child hasn't paid (or sent a payment for)
        $out['activities'] = (int) $this->db->query('SELECT COUNT(*) n FROM activities a JOIN activity_fees f ON f.activity_id = a.id AND f.class_id = ?
            WHERE a.school_id = ? AND a.session_id = ? AND a.active = 1 AND CURDATE() BETWEEN a.pay_from AND a.pay_till
            AND NOT EXISTS (SELECT 1 FROM activity_payments p WHERE p.activity_id = a.id AND p.enrollment_id = ? AND p.live = 1)',
            [$this->enrollment['class_id'], $this->school['id'], $this->enrollment['session_id'], $this->enrollment['id']])->getRow()->n;

        return $out;
    }

    /** The child's buses (pickup and drop) with their last location; only these, never other buses */
    protected function childBuses(): array
    {
        if (! $this->enrollment) {
            return [];
        }

        return $this->db->query('SELECT DISTINCT v.id, v.reg_no, v.bus_no, v.gps_url, v.latitude, v.longitude, v.speed_kmph, TIMESTAMPDIFF(SECOND, v.location_at, NOW()) age
            FROM student_transport t JOIN bus_trips b ON b.id IN (t.pickup_trip_id, t.drop_trip_id) JOIN vehicles v ON v.id = b.vehicle_id
            WHERE t.enrollment_id = ? AND t.status = 1 AND v.status = "Active"', [$this->enrollment['id']])->getResultArray();
    }

    /** Attendance counts for the child's enrollment */
    protected function attendanceSummary(): array
    {
        $a = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0, 'pct' => null];
        if (! $this->enrollment) {
            return $a;
        }
        foreach ($this->db->query('SELECT status, COUNT(*) n FROM attendance WHERE enrollment_id = ? GROUP BY status', [$this->enrollment['id']])->getResultArray() as $r) {
            $a[$r['status']] = (int) $r['n'];
        }
        $days     = $a['P'] + $a['A'] + $a['L'];
        $a['pct'] = $days ? round($a['P'] / $days * 100, 1) : ($this->enrollment['attendance_pct'] !== null ? (float) $this->enrollment['attendance_pct'] : null);

        return $a;
    }

    protected function feeSummary(): array
    {
        if (! $this->enrollment) {
            return ['total' => 0, 'paid' => 0, 'due' => 0, 'next_due' => null, 'carried' => 0];
        }
        $f = $this->db->query('SELECT COALESCE(SUM(amount - concession), 0) total, COALESCE(SUM(paid + discount), 0) paid FROM student_fees WHERE enrollment_id = ?', [$this->enrollment['id']])->getRowArray();
        // unpaid fees moved to the next session at promotion are not money paid: shown apart
        $carried = (float) $this->db->query("SELECT COALESCE(SUM(amount), 0) n FROM fee_payments WHERE enrollment_id = ? AND status = 'Paid' AND mode = ?", [$this->enrollment['id'], \App\Libraries\Fees::CARRY_MODE])->getRow()->n;
        $p = (float) $f['paid'] - $carried;
        // the first month not fully paid
        $next = $this->db->query('SELECT MIN(due_on) d FROM student_fees WHERE enrollment_id = ? AND amount - concession - paid - discount > 0', [$this->enrollment['id']])->getRow()->d ?? null;
        return ['total' => (float) $f['total'], 'paid' => $p, 'due' => max(0, (float) $f['total'] - $p - $carried), 'next_due' => $next, 'carried' => $carried];
    }
}
