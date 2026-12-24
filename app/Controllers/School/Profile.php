<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\Uploads;

/**
 * My Profile: the signed-in staff member's details, photo, signature and password.
 */
class Profile extends BaseSchool
{
    public const DESIGNATIONS = ['Director', 'Chairman', 'Principal', 'Vice Principal', 'HOD', 'Teacher', 'Asst. Teacher', 'Librarian', 'Accountant',
        'Administrator', 'Office Staff', 'Cashier', 'Coordinator', 'Teaching Assistant', 'Non Teaching Staff'];
    public const BLOOD = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];

    protected function data(): array
    {
        $u = $this->db->table('users')->select('id, name, email, username, phone, last_login_at, created_at')->where('id', $this->me['id'])->get()->getRowArray();
        $p = $this->db->table('staff_profiles')->where('user_id', $this->me['id'])->get()->getRowArray() ?? [];

        return [$u, $p];
    }

    public function index(string $slug)
    {
        [$u, $p] = $this->data();
        $fields  = [$u['name'], $u['email'], $u['phone'], $p['gender'] ?? '', $p['dob'] ?? '', $p['address'] ?? '', $p['blood_group'] ?? '', $p['designation'] ?? '', $p['qualification'] ?? '', $p['photo_url'] ?? '', $p['signature_url'] ?? '', $p['whatsapp_no'] ?? ''];
        $filled  = count(array_filter($fields, static fn ($f) => (string) $f !== ''));

        return $this->render('profile', ['title' => 'My profile', 'page' => 'profile', 'u' => $u, 'p' => $p, 'complete' => (int) round($filled / count($fields) * 100),
            'designations' => self::DESIGNATIONS, 'bloodGroups' => self::BLOOD]);
    }

    protected function upload(string $field, string $prefix): ?string
    {
        $file = $this->request->getFile($field);
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $dir = FCPATH . 'uploads/staff';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $prefix . '-' . $this->me['id'] . '-' . bin2hex(random_bytes(5)) . '.' . ($file->guessExtension() ?: 'png');
        $file->move($dir, $name);

        return 'uploads/staff/' . $name;
    }

    public function save(string $slug)
    {
        $phone = 'regex_match[/^[0-9+\-\s()]{6,20}$/]';
        $rules = [
            'name'          => ['label' => 'Name', 'rules' => 'required|max_length[120]'],
            'gender'        => ['label' => 'Gender', 'rules' => 'permit_empty|in_list[Male,Female,Other]'],
            'email'         => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]'],
            'phone'         => ['label' => 'Phone number', 'rules' => 'required|' . $phone],
            'whatsapp_no'   => ['label' => 'WhatsApp number', 'rules' => 'permit_empty|' . $phone],
            'dob'           => ['label' => 'Date of birth', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'spouse_name'   => ['label' => 'Spouse name', 'rules' => 'permit_empty|max_length[120]'],
            'address'       => ['label' => 'Address', 'rules' => 'permit_empty|max_length[255]'],
            'blood_group'   => ['label' => 'Blood group', 'rules' => 'permit_empty|in_list[' . implode(',', self::BLOOD) . ']'],
            'designation'   => ['label' => 'Designation', 'rules' => 'permit_empty|in_list[' . implode(',', self::DESIGNATIONS) . ']'],
            'qualification' => ['label' => 'Qualification', 'rules' => 'permit_empty|max_length[120]'],
            'department'    => ['label' => 'Department', 'rules' => 'permit_empty|max_length[60]'],
            'photo'         => ['label' => 'Photo', 'rules' => 'permit_empty|is_image[photo]|max_size[photo,2048]|ext_in[photo,png,jpg,jpeg,webp]'],
            'signature'     => ['label' => 'Signature', 'rules' => 'permit_empty|is_image[signature]|max_size[signature,1024]|ext_in[signature,png,jpg,jpeg,webp]'],
        ];
        if (! $this->validate($rules, ['phone' => ['regex_match' => 'Enter a valid phone number.'], 'whatsapp_no' => ['regex_match' => 'Enter a valid WhatsApp number.']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $g = $this->request->getPost();
        if (($g['dob'] ?? '') !== '' && $g['dob'] >= date('Y-m-d')) {
            return redirect()->back()->withInput()->with('errors', ['dob' => 'Date of birth must be in the past.']);
        }
        $email = strtolower(trim($g['email']));
        if ($this->db->table('users')->where(['school_id' => $this->school['id'], 'id !=' => $this->me['id']])
            ->groupStart()->where('email', $email)->orWhere('username', $email)->groupEnd()->countAllResults()) {
            return redirect()->back()->withInput()->with('errors', ['email' => 'Another login in your school already uses this email.']);
        }

        [$uOld, $old] = $this->data();
        $prof    = [
            'gender' => $g['gender'] ?: null, 'whatsapp_no' => trim($g['whatsapp_no'] ?? '') ?: null, 'dob' => ($g['dob'] ?? '') ?: null,
            'spouse_name' => trim($g['spouse_name'] ?? '') ?: null, 'address' => trim($g['address'] ?? '') ?: null, 'blood_group' => $g['blood_group'] ?: null,
            'designation' => $g['designation'] ?: null, 'qualification' => trim($g['qualification'] ?? '') ?: null, 'department' => trim($g['department'] ?? '') ?: null,
        ];
        $aad = trim((string) ($g['aadhaar'] ?? ''));
        if ($aad !== '') {
            $d = SchoolService::aadhaar($aad);
            if (! $d) {
                return redirect()->back()->withInput()->with('errors', ['aadhaar' => 'This Aadhaar number is not valid. Check the 12 digits.']);
            }
            $prof['aadhaar_hash']  = SchoolService::aadhaarHash($d);
            $prof['aadhaar_last4'] = substr($d, -4);
        }
        $replaced = [];
        foreach (['photo' => 'photo_url', 'signature' => 'signature_url'] as $field => $col) {
            if ($path = $this->upload($field, $field)) {
                $prof[$col] = $path;
            } elseif (! empty($g['remove_' . $field])) {
                $prof[$col] = null;
            }
            if (array_key_exists($col, $prof) && ! empty($old[$col]) && $old[$col] !== $prof[$col]) {
                $replaced[] = $old[$col];
            }
        }

        $this->db->transStart();
        $this->db->table('users')->where('id', $this->me['id'])->update(['name' => trim($g['name']), 'email' => $email, 'username' => $email, 'phone' => trim($g['phone'])]);
        $this->db->query('INSERT INTO staff_profiles (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id', [$this->me['id']]);
        $this->db->table('staff_profiles')->where('user_id', $this->me['id'])->update($prof);
        $this->db->transComplete();
        foreach ($replaced as $f) {
            Uploads::deleteOld($f);   // old photo / signature removed from the server
        }

        $s = session('school_user');
        $s['name'] = trim($g['name']);
        $s['username'] = $email;
        session()->set('school_user', $s);

        $changedLogin = $email !== strtolower((string) ($uOld['username'] ?: $uOld['email']));

        return redirect()->to($this->url('profile'))->with('success', 'Profile saved.' . ($changedLogin ? ' From now on, sign in with ' . $email . '.' : ''));
    }

    public function password(string $slug)
    {
        $rules = ['current' => 'required', 'password' => 'required|min_length[8]', 'confirm' => 'required|matches[password]'];
        if (! $this->validate($rules, ['confirm' => ['matches' => 'The two new passwords don’t match.'], 'password' => ['min_length' => 'Use at least 8 characters.']])) {
            return redirect()->to($this->url('profile') . '#password')->with('errors', $this->validator->getErrors());
        }
        $u = $this->db->table('users')->where('id', $this->me['id'])->get()->getRowArray();
        if (! $u || ! password_verify((string) $this->request->getPost('current'), $u['password_hash'])) {
            return redirect()->to($this->url('profile') . '#password')->with('error', 'Your current password is wrong.');
        }
        $this->db->table('users')->where('id', $u['id'])->update(['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        \App\Libraries\ApiTokens::revokeUser($this->db, (int) $u['id'], \App\Libraries\ApiTokens::$token['id'] ?? null);

        return redirect()->to($this->url('profile'))->with('success', 'Password changed.');
    }
}
