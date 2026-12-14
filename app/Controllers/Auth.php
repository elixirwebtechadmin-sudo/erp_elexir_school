<?php

namespace App\Controllers;

/**
 * Super admin panel login (platform team only: users.school_id IS NULL).
 */
class Auth extends BaseController
{
    public function login()
    {
        if (session('sa_user')) {
            return redirect()->to(site_url('super-admin'));
        }

        return view('auth/login', ['error' => session('error'), 'email' => old('email')]);
    }

    public function attempt()
    {
        $throttler = service('throttler');
        $key       = 'login-' . md5($this->request->getIPAddress());
        if (! $throttler->check($key, 10, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        $rules = ['email' => 'required|valid_email', 'password' => 'required'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Enter your email and password.');
        }

        $db   = db_connect();
        $user = $db->table('users u')
            ->select('u.*, r.role_key, r.name AS role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.email', strtolower(trim($this->request->getPost('email'))))
            ->where('u.school_id', null)
            ->where('r.scope', 'platform')
            ->get()->getRowArray();

        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            if ($user) {
                \App\Libraries\ActivityLog::write('Failed sign-in', 'Wrong password', ['school_id' => null, 'user_id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role_name']]);
            }

            return redirect()->back()->withInput()->with('error', 'Email or password is wrong.');
        }
        if ($user['status'] !== 'Active') {
            return redirect()->back()->withInput()->with('error', 'This account is inactive. Ask a super admin to activate it.');
        }

        $perms = \App\Filters\SuperAdminAuth::perms($user['role_id']);

        $db->table('users')->where('id', $user['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);

        session()->regenerate(true);
        session()->set('sa_user', [
            'id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role_id' => (int) $user['role_id'],
            'role_key' => $user['role_key'], 'role_name' => $user['role_name'], 'perms' => $perms, 'checked_at' => time(),
        ]);

        \App\Libraries\ActivityLog::write('Signed in', 'Super admin panel');

        $return = session('sa_return');
        session()->remove('sa_return');

        return redirect()->to($return && str_starts_with($return, site_url('super-admin')) ? $return : site_url('super-admin'))
            ->with('success', 'Welcome back, ' . $user['name'] . '.');
    }

    public function logout()
    {
        if (session('sa_user')) {
            \App\Libraries\ActivityLog::write('Signed out', 'Super admin panel');
        }
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
