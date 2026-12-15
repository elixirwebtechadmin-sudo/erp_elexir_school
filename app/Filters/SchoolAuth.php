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
        $user = session('school_user');
        $want = $arguments[0] ?? 'admin';
        $ok   = match ($want) { 'admin' => ['school_admin'], 'staff' => ['teacher'], default => ['parent', 'student'] };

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

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
