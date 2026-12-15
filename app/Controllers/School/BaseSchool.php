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

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['sa', 'form', 'url']);
        $this->db      = db_connect();
        $this->svc     = new SchoolService($this->db);
        $this->me      = session('school_user') ?? [];
        $this->school  = $this->db->table('schools')->where('id', $this->me['school_id'] ?? 0)->get()->getRowArray() ?? [];
        $this->session = $this->school ? $this->svc->currentSession((int) $this->school['id']) : null;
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
        return view('school/admin/' . $view, $data + ['me' => $this->me, 'school' => $this->school, 'session' => $this->session, 'base' => $this->url()]);
    }
}
