<?php

namespace App\Controllers\School;

use App\Libraries\Uploads;

/**
 * Configuration → School Profile: institution details and logo (with crop).
 * The platform code (used in student IDs) and the login web name are set by Elexirweb and stay read-only here.
 */
class SchoolProfile extends BaseSchool
{
    public function index(string $slug)
    {
        return $this->render('school_profile', ['title' => 'School profile', 'page' => 'm-school-profile', 's' => $this->school]);
    }

    public function save(string $slug)
    {
        $phone = 'regex_match[/^[0-9+\-\s()]{6,20}$/]';
        $rules = [
            'short_name'         => ['label' => 'Short name', 'rules' => 'required|max_length[60]'],
            'name'               => ['label' => 'Full name', 'rules' => 'required|max_length[150]'],
            'phone'              => ['label' => 'Contact number', 'rules' => 'required|' . $phone],
            'admin_email'        => ['label' => 'Email ID', 'rules' => 'required|valid_email|max_length[150]'],
            'reg_year'           => ['label' => 'Registration year', 'rules' => 'permit_empty|is_natural|greater_than[1800]|less_than_equal_to[' . date('Y') . ']'],
            'reg_no'             => ['label' => 'Registration number', 'rules' => 'permit_empty|max_length[40]'],
            'affiliation_no'     => ['label' => 'Affiliation number', 'rules' => 'permit_empty|max_length[40]'],
            'board'              => ['label' => 'Board', 'rules' => 'permit_empty|max_length[60]'],
            'institution_code'   => ['label' => 'Institution code', 'rules' => 'permit_empty|max_length[40]'],
            'admission_no_start' => ['label' => 'Admission no. starting from', 'rules' => 'required|is_natural_no_zero|less_than[100000]'],
            'whatsapp_no'        => ['label' => 'WhatsApp number', 'rules' => 'permit_empty|' . $phone],
            'address'            => ['label' => 'Address', 'rules' => 'required|max_length[255]'],
            'tagline'            => ['label' => 'Tagline', 'rules' => 'permit_empty|max_length[150]'],
            'logo'               => ['label' => 'Logo', 'rules' => 'permit_empty|is_image[logo]|max_size[logo,2048]|ext_in[logo,png,jpg,jpeg,webp]'],
        ];
        $messages = ['phone' => ['regex_match' => 'Enter a valid contact number.'], 'whatsapp_no' => ['regex_match' => 'Enter a valid WhatsApp number.'],
            'reg_year' => ['less_than_equal_to' => 'The registration year can’t be in the future.']];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $p    = $this->request->getPost();
        $data = [
            'short_name' => trim($p['short_name']), 'name' => trim($p['name']), 'phone' => trim($p['phone']), 'admin_email' => strtolower(trim($p['admin_email'])),
            'reg_year' => ($p['reg_year'] ?? '') === '' ? null : (int) $p['reg_year'], 'reg_no' => trim($p['reg_no'] ?? '') ?: null,
            'affiliation_no' => trim($p['affiliation_no'] ?? '') ?: null, 'board' => trim($p['board'] ?? '') ?: null,
            'institution_code' => trim($p['institution_code'] ?? '') ?: null, 'admission_no_start' => (int) $p['admission_no_start'],
            'whatsapp_no' => trim($p['whatsapp_no'] ?? '') ?: null, 'address' => trim($p['address']), 'tagline' => trim($p['tagline'] ?? '') ?: null,
        ];

        $old  = $this->school['logo_url'];
        $file = $this->request->getFile('logo');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = FCPATH . 'uploads/logos';
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $name = strtolower($this->school['code']) . '-' . bin2hex(random_bytes(5)) . '.' . ($file->guessExtension() ?: 'png');
            $file->move($dir, $name);
            $data['logo_url'] = 'uploads/logos/' . $name;
        } elseif (! empty($p['remove_logo'])) {
            $data['logo_url'] = null;
        }

        $this->db->table('schools')->where('id', $this->school['id'])->update($data);
        if (array_key_exists('logo_url', $data) && $old && $old !== $data['logo_url']) {
            Uploads::deleteOld($old);   // the old photo is removed from the server
        }
        $this->db->table('school_history')->insert(['school_id' => $this->school['id'], 'note' => 'School profile updated by the school' . (array_key_exists('logo_url', $data) ? ' (logo changed)' : ''), 'created_by' => $this->me['id']]);

        return redirect()->to($this->url('school-profile'))->with('success', 'School profile saved.' . (array_key_exists('logo_url', $data) ? ($data['logo_url'] ? ' New logo is live on your login page and panels.' : ' Logo removed.') : ''));
    }
}
