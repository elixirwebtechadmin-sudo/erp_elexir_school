<?php

namespace App\Controllers\SuperAdmin;

class Modules extends BaseSA
{
    public function index()
    {
        $types   = $this->db->query('SELECT m.*, (SELECT COUNT(*) FROM school_modules sm WHERE sm.module_id = m.id AND sm.mode = "custom") custom_count FROM module_types m ORDER BY m.built_in DESC, m.name')->getResultArray();
        // Schools: 25 per page with search, so the matrix stays fast with thousands of schools
        $q      = trim((string) $this->request->getGet('q'));
        $per    = 25;
        $pageNo = max(1, (int) $this->request->getGet('p'));
        $b      = $this->db->table('schools')->select('id, name, code, slug, status');
        if ($q !== '') {
            $b->groupStart()->like('name', $q)->orLike('code', $q)->orLike('slug', $q)->groupEnd();
        }
        $total   = (clone $b)->countAllResults();
        $schools = $b->orderBy('name')->limit($per, ($pageNo - 1) * $per)->get()->getResultArray();
        $modes   = [];
        if ($schools) {
            foreach ($this->db->table('school_modules')->whereIn('school_id', array_column($schools, 'id'))->get()->getResultArray() as $r) {
                $modes[$r['school_id']][$r['module_id']] = $r['mode'];
            }
        }

        return $this->render('modules', ['title' => 'Module types', 'page' => 'modules', 'types' => $types, 'schools' => $schools, 'modes' => $modes,
            'q' => $q, 'total' => $total, 'per' => $per, 'pageNo' => $pageNo]);
    }

    public function create()
    {
        if ($r = $this->guard('modules', 'create')) {
            return $r;
        }
        $rules = ['module_key' => 'required|alpha_dash|max_length[40]|is_unique[module_types.module_key]', 'name' => 'required|max_length[80]', 'description' => 'permit_empty|max_length[255]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $key = strtolower($this->request->getPost('module_key'));
        $this->db->table('module_types')->insert(['module_key' => $key, 'name' => trim($this->request->getPost('name')), 'description' => trim((string) $this->request->getPost('description')) ?: null, 'built_in' => 0]);
        $id = $this->db->insertID();
        foreach ($this->db->table('schools')->select('id')->get()->getResultArray() as $s) {
            $this->db->table('school_modules')->insert(['school_id' => $s['id'], 'module_id' => $id, 'mode' => 'default', 'enabled' => 1]);
        }

        return $this->back('success', 'Module type ' . $key . ' added. Default page: modules/' . $key . '/');
    }

    public function delete(int $id)
    {
        if ($r = $this->guard('modules', 'delete')) {
            return $r;
        }
        $m = $this->db->table('module_types')->where('id', $id)->get()->getRowArray();
        if (! $m || $m['built_in']) {
            return $this->back('error', 'Built-in modules can’t be deleted.');
        }
        $this->db->transStart();
        $this->db->table('school_modules')->where('module_id', $id)->delete();
        $this->db->table('module_types')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->back('success', 'Module type ' . $m['name'] . ' deleted.');
    }

    /** JSON: set one school's module to default / custom */
    public function mode()
    {
        if (! can('modules', 'edit')) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Your role cannot change module pages.', 'csrf' => csrf_hash()]);
        }
        $school = (int) $this->request->getPost('school_id');
        $module = (int) $this->request->getPost('module_id');
        $mode   = $this->request->getPost('mode') === 'custom' ? 'custom' : 'default';
        $s      = $this->db->table('schools')->select('slug, name')->where('id', $school)->get()->getRowArray();
        $m      = $this->db->table('module_types')->select('module_key, name')->where('id', $module)->get()->getRowArray();
        if (! $s || ! $m) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found', 'csrf' => csrf_hash()]);
        }
        $this->db->query('INSERT INTO school_modules (school_id, module_id, mode, enabled) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE mode = VALUES(mode)', [$school, $module, $mode]);
        $path = $mode === 'custom' ? 'schools/' . $s['slug'] . '/' . $m['module_key'] . '/' : 'modules/' . $m['module_key'] . '/';

        return $this->response->setJSON(['ok' => true, 'message' => $s['name'] . ': ' . $m['name'] . ' now opens ' . $path, 'path' => $path, 'csrf' => csrf_hash()]);
    }
}
