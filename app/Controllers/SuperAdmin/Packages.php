<?php

namespace App\Controllers\SuperAdmin;

use App\Libraries\Billing;

class Packages extends BaseSA
{
    public function index()
    {
        $packages = $this->db->query('SELECT p.*, (SELECT COUNT(*) FROM schools s WHERE s.package_id = p.id) schools,
            (SELECT COUNT(*) FROM schools s WHERE s.package_id = p.id AND s.status = "Active") active_schools FROM packages p ORDER BY p.is_active DESC, p.pricing_type, p.id')->getResultArray();
        foreach ($packages as &$p) {
            $p['cycles'] = array_column($this->db->table('package_cycles')->where('package_id', $p['id'])->get()->getResultArray(), null, 'billing_cycle');
        }
        unset($p);
        $bySchool = $this->db->table('schools s')->select('s.id, s.name, s.code, s.city, s.status, s.billing_cycle, s.contracted_students, s.student_basis, p.name package')
            ->join('packages p', 'p.id = s.package_id')->orderBy('p.id')->orderBy('s.name')->get()->getResultArray();

        return $this->render('packages/index', ['title' => 'Packages & Billing', 'page' => 'packages', 'packages' => $packages, 'bySchool' => $bySchool]);
    }

    public function new()
    {
        if ($r = $this->guard('packages', 'create')) {
            return $r;
        }
        $pkg = ['id' => null, 'name' => '', 'pricing_type' => 'fixed', 'annual_price' => '', 'student_limit' => '', 'rate_per_student' => '', 'min_students' => '', 'features' => '', 'is_active' => 1,
            'cycles' => ['monthly' => ['allowed' => 1, 'adjust_pct' => 0], 'quarterly' => ['allowed' => 1, 'adjust_pct' => 0], 'half_yearly' => ['allowed' => 1, 'adjust_pct' => -2], 'yearly' => ['allowed' => 1, 'adjust_pct' => -5]]];

        return $this->render('packages/form', ['title' => 'New package', 'page' => 'packages', 'pkg' => $pkg, 'inUse' => 0]);
    }

    public function edit(int $id)
    {
        if ($r = $this->guard('packages', 'edit')) {
            return $r;
        }
        $pkg = $this->billing->package($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        return $this->render('packages/form', ['title' => 'Edit ' . $pkg['name'], 'page' => 'packages', 'pkg' => $pkg,
            'inUse' => $this->db->table('schools')->where('package_id', $id)->countAllResults()]);
    }

    protected function save(?int $id)
    {
        $type  = $this->request->getPost('pricing_type');
        $rules = [
            'name'         => 'required|max_length[60]|is_unique[packages.name' . ($id ? ',id,' . $id : '') . ']',
            'pricing_type' => 'required|in_list[fixed,per_student]',
            'features'     => 'permit_empty|max_length[255]',
        ];
        $rules += $type === 'per_student'
            ? ['rate_per_student' => 'required|decimal|greater_than[0]', 'min_students' => 'permit_empty|is_natural']
            : ['annual_price' => 'required|decimal|greater_than[0]', 'student_limit' => 'permit_empty|is_natural'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $allowed = (array) $this->request->getPost('allowed');
        $adjust  = (array) $this->request->getPost('adjust');
        if (! array_filter($allowed)) {
            return redirect()->back()->withInput()->with('error', 'Allow at least one billing cycle.');
        }
        $p    = $this->request->getPost();
        $data = [
            'name' => trim($p['name']), 'pricing_type' => $type, 'features' => trim($p['features'] ?? '') ?: null, 'is_active' => 1,
            'annual_price' => $type === 'fixed' ? (float) $p['annual_price'] : null, 'student_limit' => $type === 'fixed' && $p['student_limit'] !== '' ? (int) $p['student_limit'] : null,
            'rate_per_student' => $type === 'per_student' ? (float) $p['rate_per_student'] : null, 'min_students' => $type === 'per_student' ? (int) ($p['min_students'] ?: 0) : null,
        ];

        // A cycle a school is billed on can't be switched off
        if ($id) {
            foreach (array_keys(Billing::CYCLES) as $c) {
                if (empty($allowed[$c]) && $this->db->table('schools')->where(['package_id' => $id, 'billing_cycle' => $c])->countAllResults()) {
                    return redirect()->back()->withInput()->with('error', 'Some schools on this package are billed ' . strtolower(cycle_label($c)) . '. Move them first, then switch that cycle off.');
                }
            }
        }

        $this->db->transStart();
        if ($id) {
            unset($data['is_active']);
            $this->db->table('packages')->where('id', $id)->update($data);
        } else {
            $this->db->table('packages')->insert($data);
            $id = (int) $this->db->insertID();
        }
        foreach (Billing::CYCLES as $c => $info) {
            $this->db->query('INSERT INTO package_cycles (package_id, billing_cycle, months, allowed, adjust_pct) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE allowed = VALUES(allowed), adjust_pct = VALUES(adjust_pct)',
                [$id, $c, $info['months'], empty($allowed[$c]) ? 0 : 1, max(-50, min(50, (float) ($adjust[$c] ?? 0)))]);
        }
        $this->db->transComplete();

        return redirect()->to(site_url('super-admin/packages'))->with('success', 'Package ' . $data['name'] . ' saved. New prices apply from each school\'s next receipt.');
    }

    public function create()
    {
        return ($r = $this->guard('packages', 'create')) ? $r : $this->save(null);
    }

    public function update(int $id)
    {
        return ($r = $this->guard('packages', 'edit')) ? $r : $this->save($id);
    }

    public function toggle(int $id)
    {
        if ($r = $this->guard('packages', 'edit')) {
            return $r;
        }
        $p = $this->db->table('packages')->where('id', $id)->get()->getRowArray();
        if (! $p) {
            return $this->back('error', 'Package not found.');
        }
        $this->db->table('packages')->where('id', $id)->update(['is_active' => $p['is_active'] ? 0 : 1]);

        return $this->back('success', $p['is_active'] ? $p['name'] . ' hidden from new schools. Schools already on it keep it.' : $p['name'] . ' is available again.');
    }
}
