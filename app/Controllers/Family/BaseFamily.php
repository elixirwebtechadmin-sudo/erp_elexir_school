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
        $this->me      = session('school_user') ?? [];
        $this->school  = $this->db->table('schools')->where('id', $this->me['school_id'] ?? 0)->get()->getRowArray() ?? [];
        $this->session = $this->school ? $this->svc->currentSession((int) $this->school['id']) : null;

        if (($this->me['role_key'] ?? '') === 'parent' && ! empty($this->me['guardian_id'])) {
            $this->children = $this->svc->children((int) $this->me['guardian_id']);
        } elseif (! empty($this->me['student_id'])) {
            $this->children = $this->db->query('SELECT st.*, "Self" relation FROM students st WHERE st.id = ? AND st.school_id = ?', [$this->me['student_id'], $this->school['id']])->getResultArray();
        }
        $want = (int) session('family_child');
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

    protected function render(string $view, array $data = []): string
    {
        return view('school/family/' . $view, $data + [
            'me' => $this->me, 'school' => $this->school, 'session' => $this->session, 'base' => $this->url(),
            'children' => $this->children, 'child' => $this->child, 'e' => $this->enrollment, 'isParent' => $this->me['role_key'] === 'parent',
        ]);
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
            return ['total' => 0, 'paid' => 0, 'due' => 0, 'next_due' => null];
        }
        $f = $this->db->query('SELECT COALESCE(SUM(amount - concession), 0) total, MIN(due_on) first_due FROM student_fees WHERE enrollment_id = ?', [$this->enrollment['id']])->getRowArray();
        $p = (float) $this->db->query('SELECT COALESCE(SUM(amount), 0) paid FROM fee_payments WHERE enrollment_id = ?', [$this->enrollment['id']])->getRow()->paid;
        // the first instalment not yet covered by payments
        $next = null;
        $run  = 0.0;
        foreach ($this->db->query('SELECT due_on, SUM(amount - concession) amt FROM student_fees WHERE enrollment_id = ? GROUP BY due_on ORDER BY due_on', [$this->enrollment['id']])->getResultArray() as $r) {
            $run += (float) $r['amt'];
            if ($run > $p) {
                $next = $r['due_on'];
                break;
            }
        }

        return ['total' => (float) $f['total'], 'paid' => $p, 'due' => max(0, (float) $f['total'] - $p), 'next_due' => $next];
    }
}
