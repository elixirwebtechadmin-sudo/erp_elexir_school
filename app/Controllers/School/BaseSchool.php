<?php

namespace App\Controllers\School;

use App\Controllers\BaseController;
use App\Libraries\SchoolService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Base for the school admin panel (/s/{slug}/admin). Every query is limited to this school.
 */
abstract class BaseSchool extends BaseController
{
    protected BaseConnection $db;
    protected SchoolService $svc;
    protected array $me;
    protected array $school;
    protected ?array $session;
    protected ?array $schoolSession = null;   // the session the whole school works in

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['sa', 'form', 'url']);
        $this->db      = db_connect();
        $this->svc     = new SchoolService($this->db);
        $this->me      = session('school_user') ?? [];
        $this->school  = $this->db->table('schools')->where('id', $this->me['school_id'] ?? 0)->get()->getRowArray() ?? [];
        \App\Libraries\SchoolService::$own = null;
        $this->schoolSession = $this->school ? $this->svc->schoolSession((int) $this->school['id']) : null;
        $this->session       = $this->schoolSession;
        // the staff member's own working session (only for them)
        if ($this->school && ! empty($this->me['id'])) {
            $wid = (int) ($this->db->table('users')->select('work_session_id')->where('id', $this->me['id'])->get()->getRow()->work_session_id ?? 0);
            if ($wid && $wid !== (int) ($this->schoolSession['id'] ?? 0)) {
                $own = $this->db->query('SELECT a.*, ss.is_active, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? AND ss.session_id = ? AND ss.is_active = 1',
                    [$this->school['id'], $wid])->getRowArray();
                if ($own) {
                    \App\Libraries\SchoolService::$own = $own + ['_school' => (int) $this->school['id']];
                    $this->session = $own;
                } else {   // switched off since: back to the school's session
                    $this->db->table('users')->where('id', $this->me['id'])->update(['work_session_id' => null]);
                }
            } elseif ($wid) {
                $this->db->table('users')->where('id', $this->me['id'])->update(['work_session_id' => null]);
            }
        }
        \App\Libraries\ActivityLog::purgeDaily();
    }

    protected function url(string $path = ''): string
    {
        return site_url('s/' . $this->school['slug'] . '/admin' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }

    /** JSON reply that also carries the next CSRF token (it changes after every POST) */
    protected function json(array $data)
    {
        return $this->response->setJSON($data + ['csrf' => csrf_hash()]);
    }

    protected function render(string $view, array $data = []): string
    {
        $sessions = $this->school ? $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY a.start_year DESC',
            [$this->school['id']])->getResultArray() : [];

        return view('school/admin/' . $view, $data + ['me' => $this->me, 'school' => $this->school, 'session' => $this->session, 'base' => $this->url(),
            'schoolSession' => $this->schoolSession, 'ownSession' => (bool) \App\Libraries\SchoolService::$own, 'activeSessions' => $sessions]);
    }
}
