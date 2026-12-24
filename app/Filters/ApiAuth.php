<?php

namespace App\Filters;

use App\Libraries\ApiTokens;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Mobile app API: "Authorization: Bearer ewt_…". Argument: family (parent / student), staff (teacher / school admin) or any.
 * Page controllers reused by the API answer with redirects + flash messages on the web; here those become JSON.
 */
class ApiAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $plain = ApiTokens::bearer($request);
        $r     = $plain ? ApiTokens::resolve(db_connect(), $plain) : null;
        if (! $r) {
            return service('response')->setStatusCode(401)->setJSON(['ok' => false, 'error' => 'Please sign in again.', 'code' => 'auth']);
        }
        [$t, $user] = $r;
        $want = $arguments[0] ?? 'any';
        $ok   = match ($want) { 'family' => ['parent', 'student'], 'staff' => ['teacher', 'school_admin'], default => ['parent', 'student', 'teacher', 'school_admin'] };
        if (! in_array($user['role_key'], $ok, true)) {
            return service('response')->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Not available for this login.', 'code' => 'role']);
        }
        ApiTokens::$user  = $user;
        ApiTokens::$token = $t;

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, private');
        if ($response instanceof RedirectResponse || in_array($response->getStatusCode(), [301, 302, 303, 307], true)) {
            $err = session()->getFlashdata('error');
            $errs = session()->getFlashdata('errors');
            $err ??= is_array($errs) && $errs ? implode(' ', array_values($errs)) : null;
            $msg = session()->getFlashdata('success') ?? session()->getFlashdata('info');
            session()->remove(['error', 'errors', 'success', 'info', '_ci_old_input']);

            return service('response')->setStatusCode($err ? 422 : 200)->setJSON(['ok' => ! $err, 'error' => $err, 'message' => $msg])->setHeader('Cache-Control', 'no-store, private');
        }

        return null;
    }
}
