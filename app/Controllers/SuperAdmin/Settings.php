<?php

namespace App\Controllers\SuperAdmin;

use App\Libraries\Company;

/** Company settings: name, logo, address, contacts, helpline (super admin only) */
class Settings extends BaseSA
{
    public function index()
    {
        if (! is_super()) {
            return redirect()->to(site_url('super-admin'))->with('error', 'Only a super admin can change company settings.');
        }
        $u = $this->db->query('SELECT MAX(s.updated_at) at, (SELECT u.name FROM company_settings s2 JOIN users u ON u.id = s2.updated_by ORDER BY s2.updated_at DESC LIMIT 1) by_name FROM company_settings s')->getRowArray();

        return $this->render('settings', ['title' => 'Company settings', 'page' => 'settings', 'c' => Company::get(), 'updated' => $u]);
    }

    public function save()
    {
        if (! is_super()) {
            return redirect()->to(site_url('super-admin'))->with('error', 'Only a super admin can change company settings.');
        }
        $rules = [
            'name'           => ['label' => 'Company name', 'rules' => 'required|max_length[120]'],
            'tagline'        => ['label' => 'Tagline', 'rules' => 'permit_empty|max_length[150]'],
            'address'        => ['label' => 'Address', 'rules' => 'permit_empty|max_length[300]'],
            'phone'          => ['label' => 'Phone', 'rules' => 'permit_empty|max_length[30]|regex_match[/^[0-9+\-\s()]+$/]'],
            'email'          => ['label' => 'Email', 'rules' => 'permit_empty|valid_email'],
            'website'        => ['label' => 'Website', 'rules' => 'permit_empty|valid_url_strict[https,http]|max_length[200]'],
            'gstin'          => ['label' => 'GSTIN', 'rules' => 'permit_empty|regex_match[/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i]'],
            'helpline'       => ['label' => 'Helpline number', 'rules' => 'permit_empty|max_length[30]|regex_match[/^[0-9+\-\s()]+$/]'],
            'helpline_hours' => ['label' => 'Helpline hours', 'rules' => 'permit_empty|max_length[80]'],
            'gst_pct'        => ['label' => 'Default GST %', 'rules' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[50]'],
            'payment_note'   => ['label' => 'Payment details on receipts', 'rules' => 'permit_empty|max_length[300]'],
            'logo'           => ['label' => 'Logo', 'rules' => 'permit_empty|is_image[logo]|max_size[logo,1024]|ext_in[logo,png,jpg,jpeg,webp]'],
        ];
        $messages = ['gstin' => ['regex_match' => 'Enter a valid 15-character GSTIN, e.g. 27ABCDE1234F1Z5.'], 'phone' => ['regex_match' => 'Use digits, spaces, + and - only.'], 'helpline' => ['regex_match' => 'Use digits, spaces, + and - only.']];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $values = [];
        foreach (array_diff(Company::FIELDS, ['logo_url']) as $f) {
            $values[$f] = (string) $this->request->getPost($f);
        }
        $values['gstin'] = strtoupper($values['gstin']);

        $file = $this->request->getFile('logo');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $dir = FCPATH . 'uploads/company';
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $name = 'logo-' . bin2hex(random_bytes(4)) . '.' . $file->guessExtension();
            $file->move($dir, $name);
            $values['logo_url'] = 'uploads/company/' . $name;
        } elseif ($this->request->getPost('remove_logo')) {
            $values['logo_url'] = '';
        }

        $oldLogo = Company::get()['logo_url'] ?? '';
        Company::save($values, (int) $this->me['id']);
        if (isset($values['logo_url']) && $oldLogo !== '' && $oldLogo !== $values['logo_url']) {
            \App\Libraries\Uploads::deleteOld($oldLogo);
        }

        return redirect()->to(site_url('super-admin/settings'))->with('success', 'Company settings saved. Every school page and login page now shows them.');
    }
}
