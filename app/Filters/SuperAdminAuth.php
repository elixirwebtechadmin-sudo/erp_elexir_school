<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Only logged-in platform users (super admin, accounts, BDE, telecaller, support)
 * reach /super-admin. With an argument, the user's role must also be allowed
 * to view that module:  'filter' => 'saauth:schools'
 */
class SuperAdminAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('sa');
        $user = session('sa_user');

        if (! $user) {
            session()->set('sa_return', current_url());

            return redirect()->to(site_url('login'))->with('error', 'Please sign in to continue.');
        }

        // Every 5 minutes: sign out deactivated users and reload role + permissions
        if (($user['checked_at'] ?? 0) < time() - 300) {
            $db  = db_connect();
            $row = $db->table('users u')->select('u.status, u.role_id, r.role_key, r.name role_name')->join('roles r', 'r.id = u.role_id')
                ->where('u.id', $user['id'])->get()->getRow();
            if (! $row || $row->status !== 'Active') {
                session()->destroy();

                return redirect()->to(site_url('login'))->with('error', 'Your account is no longer active.');
            }
            $user = array_merge($user, ['role_id' => (int) $row->role_id, 'role_key' => $row->role_key, 'role_name' => $row->role_name, 'perms' => self::perms($row->role_id), 'checked_at' => time()]);
            session()->set('sa_user', $user);
        }

        if ($arguments && ! can($arguments[0], 'view')) {
            return redirect()->to(site_url('super-admin'))->with('error', 'Your role (' . $user['role_name'] . ') cannot open that page.');
        }

        return null;
    }

    /** module => [view, create, edit, delete] for a role */
    public static function perms(int|string $roleId): array
    {
        $perms = [];
        foreach (db_connect()->table('role_permissions')->where('role_id', $roleId)->get()->getResultArray() as $p) {
            $perms[$p['module']] = ['view' => (bool) $p['can_view'], 'create' => (bool) $p['can_create'], 'edit' => (bool) $p['can_edit'], 'delete' => (bool) $p['can_delete']];
        }

        return $perms;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
