<?php

namespace App\Controllers\SuperAdmin;

use App\Database\Seeds\StarterSeeder;

class Users extends BaseSA
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    public function index()
    {
        $users = $this->db->table('users u')->select('u.id, u.name, u.email, u.phone, u.status, u.last_login_at, u.created_at, u.role_id, r.role_key, r.name role, c.name created_by_name')
            ->join('roles r', 'r.id = u.role_id')->join('users c', 'c.id = u.created_by', 'left')
            ->where('u.school_id', null)->orderBy('u.name')->get()->getResultArray();
        $roles = $this->db->table('roles')->where('scope', 'platform')->orderBy('id')->get()->getResultArray();
        $perms = [];
        foreach ($this->db->table('role_permissions')->get()->getResultArray() as $p) {
            $perms[$p['role_id']][$p['module']] = $p;
        }

        return $this->render('users', ['title' => 'Users & Roles', 'page' => 'users', 'users' => $users, 'roles' => $roles, 'perms' => $perms,
            'modules' => StarterSeeder::MODULES]);
    }

    /** JSON / CSV: school admins of every school (server-side) */
    public function schoolAdmins()
    {
        $b = $this->db->table('users u')->select('u.id, u.name, u.email, u.username, u.status, u.last_login_at, s.name school, s.id school_id')
            ->join('roles r', 'r.id = u.role_id')->join('schools s', 's.id = u.school_id')->where('r.role_key', 'school_admin');

        return \App\Libraries\ServerTable::respond($b, [
            'search' => ['u.name', 'u.email', 's.name'], 'sort' => ['name' => 'u.name', 'school' => 's.name', 'last_login_at' => 'u.last_login_at', 'status' => 'u.status'],
            'default' => ['s.name', 'ASC'], 'file' => 'school-admins',
            'csv' => ['Name' => 'name', 'Login' => 'email', 'School' => 'school', 'Status' => 'status', 'Last sign-in' => 'last_login_at'],
        ]);
    }

    protected function platformRole(int $roleId): ?array
    {
        return $this->db->table('roles')->where(['id' => $roleId, 'scope' => 'platform'])->get()->getRowArray();
    }

    public function create()
    {
        if ($r = $this->guard('users', 'create')) {
            return $r;
        }
        $rules = ['name' => 'required|max_length[120]', 'email' => 'required|valid_email|max_length[150]', 'phone' => 'permit_empty|max_length[20]',
            'role_id' => 'required|is_natural_no_zero', 'password' => 'required|min_length[8]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $role  = $this->platformRole((int) $this->request->getPost('role_id'));
        $email = strtolower(trim($this->request->getPost('email')));
        if (! $role || ($role['role_key'] === 'super_admin' && ! is_super())) {
            return $this->back('error', 'Choose a valid role.');
        }
        if ($this->db->table('users')->where('school_id', null)->where('email', $email)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'A team member with this email already exists.');
        }
        $this->db->table('users')->insert([
            'school_id' => null, 'role_id' => $role['id'], 'name' => trim($this->request->getPost('name')), 'email' => $email,
            'phone' => trim((string) $this->request->getPost('phone')) ?: null, 'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status' => 'Active', 'created_by' => $this->me['id'],
        ]);

        return $this->back('success', $this->request->getPost('name') . ' added as ' . $role['name'] . '. Share the email and temporary password with them.');
    }

    public function update(int $id)
    {
        if ($r = $this->guard('users', 'edit')) {
            return $r;
        }
        $user = $this->db->table('users')->where('id', $id)->where('school_id', null)->get()->getRowArray();
        if (! $user) {
            return $this->back('error', 'User not found.');
        }
        $rules = ['name' => 'required|max_length[120]', 'phone' => 'permit_empty|max_length[20]', 'role_id' => 'required|is_natural_no_zero', 'password' => 'permit_empty|min_length[8]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $role = $this->platformRole((int) $this->request->getPost('role_id'));
        if (! $role || ($role['role_key'] === 'super_admin' && ! is_super())) {
            return $this->back('error', 'Choose a valid role.');
        }
        if ($id === $this->me['id'] && (int) $role['id'] !== (int) $user['role_id']) {
            return $this->back('error', 'You can’t change your own role.');
        }
        $data = ['name' => trim($this->request->getPost('name')), 'phone' => trim((string) $this->request->getPost('phone')) ?: null, 'role_id' => $role['id']];
        if ($pw = (string) $this->request->getPost('password')) {
            $data['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        $this->db->table('users')->where('id', $id)->update($data);

        return $this->back('success', $data['name'] . ' saved.' . ($pw ? ' New password set.' : '') . ($id !== $this->me['id'] && (int) $role['id'] !== (int) $user['role_id'] ? ' The new role applies within 5 minutes.' : ''));
    }

    public function status(int $id)
    {
        if ($r = $this->guard('users', 'edit')) {
            return $r;
        }
        if ($id === $this->me['id']) {
            return $this->back('error', 'You can’t deactivate your own account.');
        }
        $user = $this->db->table('users')->where('id', $id)->where('school_id', null)->get()->getRowArray();
        if (! $user) {
            return $this->back('error', 'User not found.');
        }
        $to = $user['status'] === 'Active' ? 'Inactive' : 'Active';
        $this->db->table('users')->where('id', $id)->update(['status' => $to]);

        return $this->back('success', $user['name'] . ($to === 'Active' ? ' can sign in again.' : ' can no longer sign in. Their leads stay assigned to them.'));
    }

    /** Save a role's permission matrix (super admin only) */
    public function permissions(int $roleId)
    {
        if (! is_super()) {
            return $this->back('error', 'Only a super admin can change role permissions.');
        }
        $role = $this->platformRole($roleId);
        if (! $role || $role['role_key'] === 'super_admin') {
            return $this->back('error', 'Super admin always has full access.');
        }
        $posted = (array) $this->request->getPost('perm');
        $this->db->transStart();
        foreach (StarterSeeder::MODULES as $m) {
            $row = ['role_id' => $roleId, 'module' => $m];
            foreach (self::ACTIONS as $a) {
                $row['can_' . $a] = empty($posted[$m][$a]) ? 0 : 1;
            }
            if (array_sum(array_slice($row, 2)) > 0) {
                $row['can_view'] = 1;   // any action needs view
            }
            $this->db->query('REPLACE INTO role_permissions (role_id, module, can_view, can_create, can_edit, can_delete) VALUES (?, ?, ?, ?, ?, ?)', array_values($row));
        }
        $this->db->transComplete();

        return $this->back('success', $role['name'] . ' permissions saved. Signed-in users get them within 5 minutes.');
    }
}
