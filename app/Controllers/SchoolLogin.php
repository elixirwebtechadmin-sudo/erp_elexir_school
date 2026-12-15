<?php

namespace App\Controllers;

use App\Libraries\ActivityLog;
use App\Libraries\SchoolService;

/**
 * School sign-in pages:
 *   /            common page: search your school, then sign in
 *   /s/{slug}    the school's own branded page
 * Admin signs in with email, parent with mobile number, student with admission no.
 */
class SchoolLogin extends BaseController
{
    public const ROLES = [
        'admin'   => ['label' => 'Admin', 'roles' => ['school_admin'], 'field' => 'Email', 'placeholder' => 'principal@school.edu.in', 'type' => 'email', 'mode' => 'email'],
        'parent'  => ['label' => 'Parent', 'roles' => ['parent'], 'field' => 'Mobile number', 'placeholder' => '98765 43210', 'type' => 'tel', 'mode' => 'tel'],
        'student' => ['label' => 'Student', 'roles' => ['student'], 'field' => 'Admission number', 'placeholder' => 'SPS/2026/0001', 'type' => 'text', 'mode' => 'text'],
        'staff'   => ['label' => 'Teacher', 'roles' => ['teacher'], 'field' => 'Email', 'placeholder' => 'teacher@school.edu.in', 'type' => 'email', 'mode' => 'email'],
    ];

    protected function findSchool(string $slug): ?array
    {
        return db_connect()->table('schools')->where('slug', strtolower($slug))->get()->getRowArray();
    }

    public function index()
    {
        return view('school/login_common', ['error' => session('error'), 'picked' => old('school_slug'), 'role' => old('role') ?: 'admin', 'username' => old('username')]);
    }

    /** JSON for the school search box: up to 20 matches (or one school by slug) */
    public function search()
    {
        $b = db_connect()->table('schools')->select('name, code, slug, city, logo_url, brand_color')->where('status', 'Active');
        if ($slug = $this->request->getGet('slug')) {
            $b->where('slug', strtolower((string) $slug));
        } elseif (($q = trim((string) $this->request->getGet('q'))) !== '') {
            $b->groupStart()->like('name', $q)->orLike('city', $q, 'after')->orLike('code', $q, 'after')->groupEnd();
        }
        $rows = $b->orderBy('name')->limit(20)->get()->getResultArray();
        foreach ($rows as &$s) {
            $s['logo_url'] = $s['logo_url'] ? base_url($s['logo_url']) : null;
            $s['login']    = site_url('s/' . $s['slug']);
            $s['action']   = site_url('s/' . $s['slug'] . '/login');
        }

        return $this->response->setHeader('Cache-Control', 'public, max-age=60')->setJSON(['schools' => $rows]);
    }

    public function school(string $slug)
    {
        $school = $this->findSchool($slug);
        if (! $school) {
            return $this->response->setStatusCode(404)->setBody(view('school/login_notfound', ['slug' => $slug]));
        }
        $u = session('school_user');
        if ($u && (int) $u['school_id'] === (int) $school['id']) {
            $home = match (true) { in_array($u['role_key'], ['parent', 'student'], true) => '/parent', $u['role_key'] === 'teacher' => '/staff', default => '/admin' };

            return redirect()->to(site_url('s/' . $school['slug'] . $home));
        }

        return view('school/login_school', ['school' => $school, 'error' => session('error'), 'role' => old('role') ?: 'admin', 'username' => old('username')]);
    }

    public function attempt(string $slug)
    {
        $school = $this->findSchool($slug);
        if (! $school) {
            return redirect()->to(site_url('/'))->with('error', 'School not found.');
        }
        $back = redirect()->back()->withInput();
        if ($school['status'] !== 'Active') {
            return $back->with('error', $school['name'] . '’s account is paused. Please contact the school office.');
        }
        if (! service('throttler')->check('school-login-' . md5($this->request->getIPAddress()), 10, MINUTE)) {
            return $back->with('error', 'Too many attempts. Please wait a minute and try again.');
        }

        $role = $this->request->getPost('role');
        $cfg  = self::ROLES[$role] ?? null;
        $id   = trim((string) $this->request->getPost('username'));
        $pw   = (string) $this->request->getPost('password');
        if (! $cfg || $id === '' || $pw === '') {
            return $back->with('error', 'Enter your ' . strtolower($cfg['field'] ?? 'user ID') . ' and password.');
        }
        $username = match ($role) {
            'parent'  => SchoolService::mobile($id),
            'student' => strtoupper(preg_replace('/\s+/', '', $id)),
            default   => strtolower($id),
        };
        if (! $username) {
            return $back->with('error', 'Enter a valid 10-digit mobile number.');
        }

        $db   = db_connect();
        $user = $db->table('users u')->select('u.*, r.role_key, r.name role_name')->join('roles r', 'r.id = u.role_id')
            ->where('u.school_id', $school['id'])->where('u.username', $username)->whereIn('r.role_key', $cfg['roles'])->get()->getRowArray();

        if (! $user || ! password_verify($pw, $user['password_hash'])) {
            if ($user && ($role === 'admin' || $role === 'staff')) {
                ActivityLog::write('Failed sign-in', 'Wrong password', ['school_id' => (int) $school['id'], 'user_id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role_name']]);
            }

            return $back->with('error', $cfg['field'] . ' or password is wrong.');
        }
        if ($user['status'] !== 'Active') {
            return $back->with('error', 'This login is switched off. Please contact the school office.');
        }

        $sess = ['id' => (int) $user['id'], 'school_id' => (int) $school['id'], 'slug' => $school['slug'], 'name' => $user['name'], 'username' => $user['username'],
            'role_key' => $user['role_key'], 'role_name' => $user['role_name'], 'checked_at' => time()];
        if ($role === 'parent') {
            $sess['guardian_id'] = (int) $db->table('guardians')->select('id')->where('user_id', $user['id'])->get()->getRow()?->id;
        }
        if ($role === 'student') {
            $sess['student_id'] = (int) $db->table('students')->select('id')->where('user_id', $user['id'])->get()->getRow()?->id;
        }

        $db->table('users')->where('id', $user['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);
        session()->regenerate(true);
        session()->set('school_user', $sess);
        if ($role === 'admin' || $role === 'staff') {
            ActivityLog::write('Signed in', $school['name'] . ' admin panel', ['school_id' => (int) $school['id'], 'user_id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role_name']]);
        }

        return redirect()->to(site_url('s/' . $school['slug'] . ($role === 'admin' ? '/admin' : ($role === 'staff' ? '/staff' : '/parent'))))->with('success', 'Welcome, ' . $user['name'] . '.');
    }

    public function logout(string $slug)
    {
        $u = session('school_user');
        if ($u && ! in_array($u['role_key'], ['parent', 'student'], true)) {
            ActivityLog::write('Signed out', null, ['school_id' => $u['school_id'], 'user_id' => $u['id'], 'name' => $u['name'], 'role' => $u['role_name']]);
        }
        session()->remove('school_user');

        return redirect()->to(site_url('s/' . $slug));
    }
}
