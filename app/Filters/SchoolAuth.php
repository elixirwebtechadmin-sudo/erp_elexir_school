<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Protects /s/{slug}/admin (argument "admin"), /s/{slug}/staff (argument "staff", teachers) and /s/{slug}/parent (argument "family").
 * The signed-in user must belong to the school in the address.
 */
class SchoolAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $uri  = $request->getUri();
        $path = trim(method_exists($uri, 'getRoutePath') ? $uri->getRoutePath() : $uri->getPath(), '/');
        $slug = preg_match('#^s/([^/]+)#', $path, $m) ? strtolower($m[1]) : '';
        $want = $arguments[0] ?? 'admin';
        // the mobile app may call any page with its token: it signs in this request as that user (same permissions as the web)
        if ($plain = \App\Libraries\ApiTokens::bearer($request)) {
            $r = \App\Libraries\ApiTokens::resolve(db_connect(), $plain);
            if (! $r || $r[1]['slug'] !== $slug) {
                return service('response')->setStatusCode(401)->setJSON(['ok' => false, 'error' => 'Please sign in again.', 'code' => 'auth']);
            }
            \App\Libraries\ApiTokens::$user  = $r[1];
            \App\Libraries\ApiTokens::$token = $r[0];
            session()->set('school_user', $r[1]);
        }
        $user = session('school_user');
        $ok   = match ($want) { 'admin' => ['school_admin', 'teacher'], 'staff' => ['teacher'], default => ['parent', 'student'] };

        if (! $user || $user['slug'] !== $slug || ! in_array($user['role_key'], $ok, true)) {
            return redirect()->to(site_url('s/' . $slug))->with('error', 'Please sign in to continue.');
        }

        // Every 5 minutes: sign out if the login or the school was switched off
        if (($user['checked_at'] ?? 0) < time() - 300) {
            $row = db_connect()->query('SELECT u.status, s.status school_status FROM users u JOIN schools s ON s.id = u.school_id WHERE u.id = ?', [$user['id']])->getRow();
            if (! $row || $row->status !== 'Active' || $row->school_status !== 'Active') {
                session()->remove('school_user');

                return redirect()->to(site_url('s/' . $slug))->with('error', $row && $row->school_status !== 'Active' ? 'The school’s account is paused.' : 'Your login is switched off.');
            }
            $user['checked_at'] = time();
            session()->set('school_user', $user);
        }

        if ($want === 'admin') {
            return $this->panelAccess($request, $user, $slug, $path);
        }

        return null;
    }

    /**
     * Staff in the admin panel: only the modules (and classes / sections) they were given.
     * School admins: everything. Sets Permissions::$current and ::$sections for the request.
     */
    private function panelAccess(RequestInterface $request, array $user, string $slug, string $path)
    {
        \App\Libraries\Permissions::$current  = null;
        \App\Libraries\Permissions::$sections = null;
        if ($user['role_key'] === 'school_admin') {
            return null;
        }
        $db    = db_connect();
        $perms = (new \App\Libraries\Permissions($db))->forUser((int) $user['school_id'], (int) $user['id']);
        $base  = 's/' . $slug . '/admin';
        if (! $perms) {
            return redirect()->to(site_url('s/' . $slug . '/staff'))->with('error', 'You don’t have access to the office panel. Ask the school admin.');
        }
        \App\Libraries\Permissions::$current  = $perms;
        \App\Libraries\Permissions::$sections = (new \App\Libraries\Permissions($db))->sectionsFor((int) $user['school_id'], (int) $user['id']);

        $sub   = trim(substr($path, strlen($base)), '/');
        $isGet = strtoupper($request->getMethod()) === 'GET';
        $mod   = \App\Libraries\Permissions::moduleFor($sub, $isGet);
        if ($mod === '*') {
            return null;
        }
        $lvl = null;   // best level among every module that covers this page
        foreach (\App\Libraries\Permissions::modulesFor($sub) as $k) {
            ($perms[$k] ?? null) === 'full' && $lvl = 'full';
            ($perms[$k] ?? null) === 'view' && $lvl === null && $lvl = 'view';
        }
        if ($lvl === 'full' || ($lvl === 'view' && $isGet)) {
            return null;
        }
        $msg = $mod === null ? 'Only the school admin can open that.' : ($lvl === 'view' ? 'You can only view ' . \App\Libraries\Permissions::MODULES[$mod][0] . '. Ask the school admin to allow changes.' : 'You don’t have access to ' . \App\Libraries\Permissions::MODULES[$mod][0] . '.');
        if (! $isGet || $request->isAJAX() || str_contains((string) $request->getHeaderLine('Accept'), 'json')) {
            return service('response')->setStatusCode(403)->setJSON(['error' => $msg, 'csrf' => csrf_hash()]);
        }
        $to = $sub === '' ? \App\Libraries\Permissions::firstPath($perms) : null;   // dashboard not given: go to their first page
        if ($to !== null && $to !== '') {
            return redirect()->to(site_url($base . '/' . $to));
        }

        return redirect()->to(site_url($base . ($sub === '' ? '/my-periods' : '/' . (\App\Libraries\Permissions::firstPath($perms) ?? 'my-periods'))))->with('error', $msg);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
