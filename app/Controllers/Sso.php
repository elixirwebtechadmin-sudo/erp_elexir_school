<?php

namespace App\Controllers;

use App\Libraries\ActivityLog;
use App\Libraries\ApiTokens;

/** GET s/{slug}/sso?code=… – the app's one-time link: signs this browser in (normal web session) and opens the page */
class Sso extends BaseController
{
    public function index(string $slug)
    {
        $db   = db_connect();
        $code = (string) $this->request->getGet('code');
        $row  = preg_match('/^[a-f0-9]{48}$/', $code) ? $db->table('api_sso_codes')->where('code_hash', hash('sha256', $code))->get()->getRowArray() : null;
        $fail = redirect()->to(site_url('s/' . $slug))->with('error', 'This link has expired. Open it again from the app.');
        if (! $row || $row['used_at'] || strtotime($row['expires_at']) < time()) {
            return $fail;
        }
        $db->table('api_sso_codes')->where('code_hash', $row['code_hash'])->update(['used_at' => date('Y-m-d H:i:s')]);
        $t = $db->table('api_tokens')->where('id', $row['token_id'])->get()->getRowArray();
        $r = null;
        if ($t && ! $t['revoked_at']) {
            // re-check the token's user and school are still active
            $u = $db->query('SELECT u.*, r.role_key, r.name role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$t['user_id']])->getRowArray();
            $s = $db->table('schools')->where('id', $t['school_id'])->get()->getRowArray();
            $r = $u && $s && $u['status'] === 'Active' && $s['status'] === 'Active' && $s['slug'] === strtolower($slug) ? \App\Libraries\SchoolLogins::sessionUser($db, $s, $u) : null;
        }
        if (! $r) {
            return $fail;
        }
        session()->regenerate(true);
        session()->set('school_user', $r);
        session()->set('in_app', 1);
        $row['child_id'] && session()->set('family_child', (int) $row['child_id']);
        if (in_array($r['role_key'], ['teacher', 'school_admin'], true)) {
            ActivityLog::write('Opened from app', null, ['school_id' => $r['school_id'], 'user_id' => $r['id'], 'name' => $r['name'], 'role' => $r['role_name']]);
        }

        return redirect()->to(site_url($row['path']));
    }
}
