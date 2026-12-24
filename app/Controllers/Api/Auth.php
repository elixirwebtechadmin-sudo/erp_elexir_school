<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ActivityLog;
use App\Libraries\ApiTokens;
use App\Libraries\SchoolLogins;

/**
 * Mobile app: find the school, sign in (student / parent / staff), who am I, sign out, and open a web page signed in.
 * Every answer is JSON: {ok: true, …} or {ok: false, error: "…"}.
 */
class Auth extends BaseController
{
    private function out(array $r, int $code = 200)
    {
        return $this->response->setStatusCode($code)->setJSON($r)->setHeader('Cache-Control', 'no-store, private');
    }

    private static function schoolCard(array $s): array
    {
        return ['id' => (int) $s['id'], 'name' => $s['name'], 'short_name' => $s['short_name'] ?? null, 'code' => $s['code'], 'slug' => $s['slug'], 'city' => $s['city'] ?? null,
            'logo' => $s['logo_url'] ? base_url($s['logo_url']) : null, 'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($s['brand_color'] ?? '')) ? $s['brand_color'] : '#7A4F00',
            'web' => site_url('s/' . $s['slug'])];
    }

    /** GET api/v1/schools?q= (name, city or code) or ?code= exact school code / slug */
    public function schools()
    {
        $b = db_connect()->table('schools')->where('status', 'Active');
        if (($c = trim((string) $this->request->getGet('code'))) !== '') {
            $b->groupStart()->where('code', strtoupper($c))->orWhere('slug', strtolower($c))->groupEnd();
        } elseif (mb_strlen($q = trim((string) $this->request->getGet('q'))) >= 2) {
            $b->groupStart()->like('name', $q)->orLike('city', $q, 'after')->orLike('code', $q, 'after')->groupEnd();
        } else {
            return $this->out(['ok' => true, 'schools' => []]);
        }

        return $this->out(['ok' => true, 'schools' => array_map([self::class, 'schoolCard'], $b->orderBy('name')->limit(20)->get()->getResultArray())]);
    }

    /** POST api/v1/login  {school, role: student|parent|staff, username, password, device, platform} */
    public function login()
    {
        $in = $this->request->getJSON(true) ?: $this->request->getPost();
        $ip = $this->request->getIPAddress();
        if (! service('throttler')->check('app-login-' . md5($ip), 10, MINUTE)) {
            return $this->out(['ok' => false, 'error' => 'Too many attempts. Please wait a minute and try again.'], 429);
        }
        $db     = db_connect();
        $school = $db->table('schools')->where('slug', strtolower(trim((string) ($in['school'] ?? ''))))->get()->getRowArray();
        if (! $school) {
            return $this->out(['ok' => false, 'error' => 'School not found.'], 404);
        }
        $role = (string) ($in['role'] ?? '');
        if (! in_array($role, ['student', 'parent', 'staff'], true)) {
            return $this->out(['ok' => false, 'error' => 'Choose Student, Parent or Staff.'], 422);
        }
        $id = (string) ($in['username'] ?? '');
        $pw = (string) ($in['password'] ?? '');
        [$sess, $err] = SchoolLogins::verify($db, $school, $role, $id, $pw);
        if (! $sess && $role === 'staff') {   // the principal / school admin uses the Staff tab too
            [$sess, $err2] = SchoolLogins::verify($db, $school, 'admin', $id, $pw);
            $err = $sess ? null : $err;
        }
        if (! $sess) {
            return $this->out(['ok' => false, 'error' => $err], 401);
        }
        $db->table('users')->where('id', $sess['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);
        $tok = ApiTokens::issue($db, $sess, (string) ($in['device'] ?? ''), (string) ($in['platform'] ?? ''), $ip);
        if (in_array($sess['role_key'], ['teacher', 'school_admin'], true)) {
            ActivityLog::write('Signed in', 'Mobile app' . (! empty($in['device']) ? ' · ' . mb_substr((string) $in['device'], 0, 60) : ''), ['school_id' => (int) $school['id'], 'user_id' => $sess['id'], 'name' => $sess['name'], 'role' => $sess['role_name']]);
        }

        return $this->out(['ok' => true] + $tok + $this->who($db, $sess, $school));
    }

    /** What the app shows for a signed-in user */
    private function who($db, array $u, array $school): array
    {
        $out = ['user' => ['id' => $u['id'], 'name' => $u['name'], 'username' => $u['username'], 'role' => $u['role_key'], 'role_name' => $u['role_name']],
            'school' => self::schoolCard($school), 'home' => in_array($u['role_key'], ['parent', 'student'], true) ? 'family' : 'staff'];
        if ($out['home'] === 'family') {
            $svc  = new \App\Libraries\SchoolService($db);
            $kids = $u['role_key'] === 'parent' ? ($u['guardian_id'] ? $svc->children((int) $u['guardian_id']) : []) : ($u['student_id'] ? $svc->siblings((int) $u['student_id'], (int) $school['id']) : []);
            $out['children'] = array_map([\App\Controllers\Family\BaseFamily::class, 'childCard'], $kids);
        } else {
            // the pages this staff member can open in the app's web view
            $perm = $u['role_key'] === 'school_admin' ? null : (new \App\Libraries\Permissions($db))->forUser((int) $school['id'], (int) $u['id']);
            $out['staff'] = ['is_admin' => $u['role_key'] === 'school_admin', 'portal' => $u['role_key'] === 'teacher', 'panel' => $perm === null || (bool) $perm, 'modules' => $perm === null ? 'all' : array_keys($perm)];
        }

        return $out;
    }

    /** GET api/v1/me */
    public function me()
    {
        $db = db_connect();

        return $this->out(['ok' => true] + $this->who($db, ApiTokens::$user, $db->table('schools')->where('id', ApiTokens::$user['school_id'])->get()->getRowArray()));
    }

    /** POST api/v1/logout – this device only; {all: true} signs out every device */
    public function logout()
    {
        $db = db_connect();
        $in = $this->request->getJSON(true) ?: $this->request->getPost();
        if (! empty($in['all'])) {
            $ids = array_column($db->table('api_tokens')->select('id')->where(['user_id' => ApiTokens::$user['id']])->where('revoked_at', null)->get()->getResultArray(), 'id');
            foreach ($ids as $i) {
                ApiTokens::revoke($db, (int) $i);
            }
        } else {
            ApiTokens::revoke($db, (int) ApiTokens::$token['id']);
        }

        return $this->out(['ok' => true]);
    }

    /**
     * POST api/v1/web-session {to: staff|admin|parent|<path inside the school>, child}
     * A one-time link (60 s) that opens the page in the app's web view signed in as this user, with the same permissions as the website.
     */
    public function webSession()
    {
        $u    = ApiTokens::$user;
        $in   = $this->request->getJSON(true) ?: $this->request->getPost();
        $to   = trim((string) ($in['to'] ?? ''), '/');
        $base = 's/' . $u['slug'];
        $fam  = in_array($u['role_key'], ['parent', 'student'], true);
        $path = match ($to) {
            '', 'home' => $base . ($fam ? '/parent' : ($u['role_key'] === 'teacher' ? '/staff' : '/admin')),
            'staff'    => $base . '/staff',
            'admin'    => $base . '/admin',
            'parent'   => $base . '/parent',
            default    => str_starts_with($to, $base . '/') ? $to : $base . '/' . ltrim($to, '/'),
        };
        if (! preg_match('#^s/[a-z0-9-]+/(admin|staff|parent)(/[A-Za-z0-9/_.\-]*)?(\?[A-Za-z0-9=&_.,%\-]*)?$#', $path) || str_contains($path, '..')) {
            return $this->out(['ok' => false, 'error' => 'That page cannot be opened.'], 422);
        }
        $area = explode('/', $path)[2];
        $okArea = $fam ? $area === 'parent' : ($area === 'admin' || ($area === 'staff' && $u['role_key'] === 'teacher'));
        if (! $okArea) {
            return $this->out(['ok' => false, 'error' => 'That page is not for this login.'], 403);
        }
        $child = $fam ? (int) ($in['child'] ?? 0) : null;
        $code  = ApiTokens::ssoCode(db_connect(), (int) ApiTokens::$token['id'], $path, $child ?: null);

        return $this->out(['ok' => true, 'url' => site_url($base . '/sso') . '?code=' . $code, 'expires_in' => 60]);
    }

    /** POST api/v1/device {fcm_token, platform} – this phone can receive push notifications for the signed-in user */
    public function device()
    {
        $in  = $this->request->getJSON(true) ?: $this->request->getPost();
        $fcm = trim((string) ($in['fcm_token'] ?? ''));
        if (! preg_match('/^[A-Za-z0-9_:\-.]{20,500}$/', $fcm)) {
            return $this->out(['ok' => false, 'error' => 'Invalid device token.'], 422);
        }
        \App\Libraries\Push::registerDevice(db_connect(), ApiTokens::$user, (int) ApiTokens::$token['id'], $fcm, (string) ($in['platform'] ?? ''));

        return $this->out(['ok' => true]);
    }
}
