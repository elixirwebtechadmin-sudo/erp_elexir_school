<?php

namespace App\Controllers\School;

/** My Profile: change own password */
class Profile extends BaseSchool
{
    public function index(string $slug)
    {
        $u = $this->db->table('users')->select('name, email, username, phone, last_login_at, created_at')->where('id', $this->me['id'])->get()->getRowArray();

        return $this->render('profile', ['title' => 'My profile', 'page' => 'profile', 'u' => $u]);
    }

    public function save(string $slug)
    {
        $rules = ['current' => 'required', 'password' => 'required|min_length[8]', 'confirm' => 'required|matches[password]'];
        if (! $this->validate($rules, ['confirm' => ['matches' => 'The two new passwords don’t match.'], 'password' => ['min_length' => 'Use at least 8 characters.']])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $u = $this->db->table('users')->where('id', $this->me['id'])->get()->getRowArray();
        if (! $u || ! password_verify((string) $this->request->getPost('current'), $u['password_hash'])) {
            return redirect()->back()->with('error', 'Your current password is wrong.');
        }
        $this->db->table('users')->where('id', $u['id'])->update(['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);

        return redirect()->back()->with('success', 'Password changed.');
    }
}
