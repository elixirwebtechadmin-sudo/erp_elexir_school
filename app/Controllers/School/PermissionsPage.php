<?php

namespace App\Controllers\School;

use App\Libraries\Permissions;

/** Roles & Permissions (school admins only): modules by designation and per staff member, and class / section access */
class PermissionsPage extends BaseSchool
{
    private function sid(): int
    {
        return (int) $this->school['id'];
    }

    private function designations(): array
    {
        $d = array_merge(
            array_column($this->db->table('designations')->select('name')->where('school_id', $this->sid())->orderBy('sort_order')->orderBy('name')->get()->getResultArray(), 'name'),
            array_column($this->db->query('SELECT DISTINCT sp.designation FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.designation IS NOT NULL AND sp.designation <> ""', [$this->sid()])->getResultArray(), 'designation')
        );

        return array_values(array_unique($d));
    }

    private function staffRow(int $id): ?array
    {
        return $this->db->query('SELECT u.id, u.name, u.status, u.class_scope, r.role_key, sp.designation, sp.employee_code FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.id = ? AND u.school_id = ? AND r.role_key IN ("school_admin","teacher")', [$id, $this->sid()])->getRowArray() ?: null;
    }

    public function index(string $slug)
    {
        $sid   = $this->sid();
        $byDes = [];
        foreach ($this->db->table('designation_permissions')->where('school_id', $sid)->get()->getResultArray() as $r) {
            $byDes[$r['designation']][$r['module']] = $r['level'];
        }
        $perm  = new Permissions($this->db);
        $staff = $this->db->query('SELECT u.id, u.name, u.status, u.class_scope, r.role_key, COALESCE(NULLIF(sp.designation, ""), "") designation, sp.employee_code,
                (SELECT COUNT(*) FROM user_permissions p WHERE p.user_id = u.id) own_n, (SELECT COUNT(*) FROM user_sections s WHERE s.user_id = u.id) sec_n
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND r.role_key IN ("school_admin","teacher") ORDER BY u.status = "Active" DESC, r.role_key = "school_admin" DESC, u.name', [$sid])->getResultArray();
        foreach ($staff as &$s) {
            $s['perms'] = $s['role_key'] === 'school_admin' ? null : $perm->forUser($sid, (int) $s['id']);
        }
        $count = array_count_values(array_filter(array_column($staff, 'designation')));

        return $this->render('permissions', ['title' => 'Roles & Permissions', 'page' => 'permissions', 'modules' => Permissions::MODULES, 'designations' => $this->designations(),
            'byDes' => $byDes, 'staff' => $staff, 'desCount' => $count, 'scopes' => Permissions::SCOPES,
            'sections' => $this->db->query('SELECT sec.id, sec.name, c.id class_id, c.name class_name FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ? ORDER BY c.sort_order, c.id, sec.name', [$sid])->getResultArray()]);
    }

    private function cleanLevels($json, array $allowed): array
    {
        $out = [];
        foreach ((array) json_decode((string) $json, true) as $m => $l) {
            if (isset(Permissions::MODULES[$m]) && in_array($l, $allowed, true)) {
                $out[$m] = $l;
            }
        }

        return $out;
    }

    public function saveDesignation(string $slug)
    {
        $des = trim((string) $this->request->getPost('designation'));
        if ($des === '' || ! in_array($des, $this->designations(), true)) {
            return $this->json(['error' => 'Choose a designation.']);
        }
        $lv = $this->cleanLevels($this->request->getPost('perms'), ['view', 'full']);
        $this->db->transStart();
        $this->db->table('designation_permissions')->where(['school_id' => $this->sid(), 'designation' => $des])->delete();
        foreach ($lv as $m => $l) {
            $this->db->table('designation_permissions')->insert(['school_id' => $this->sid(), 'designation' => $des, 'module' => $m, 'level' => $l, 'updated_by' => $this->me['id']]);
        }
        $this->db->transComplete();
        $txt = $lv ? implode(', ', array_map(static fn ($m, $l) => Permissions::MODULES[$m][0] . ' (' . ($l === 'full' ? 'full' : 'view') . ')', array_keys($lv), $lv)) : 'no modules';

        return $this->json(['ok' => true, 'message' => "{$des}: {$txt}."]);
    }

    public function staffData(string $slug, string $id)
    {
        $u = $this->staffRow((int) $id);
        if (! $u) {
            return $this->json(['error' => 'Staff not found.']);
        }
        $des = [];
        if ($u['designation']) {
            foreach ($this->db->table('designation_permissions')->where(['school_id' => $this->sid(), 'designation' => $u['designation']])->get()->getResultArray() as $r) {
                $des[$r['module']] = $r['level'];
            }
        }
        $own = array_column($this->db->table('user_permissions')->where('user_id', $u['id'])->get()->getResultArray(), 'level', 'module');
        $secs = array_map('intval', array_column($this->db->table('user_sections')->where('user_id', $u['id'])->get()->getResultArray(), 'section_id'));
        $ses = (int) ($this->session['id'] ?? 0);
        $teach = $this->db->query('SELECT DISTINCT x.section_id, CONCAT(c.name, "-", sec.name) label, x.kind FROM (
                SELECT section_id, "Class teacher" kind FROM class_teachers WHERE school_id = ? AND session_id = ? AND user_id = ?
                UNION SELECT section_id, "Subject teacher" kind FROM subject_teachers WHERE school_id = ? AND session_id = ? AND user_id = ?) x
            JOIN sections sec ON sec.id = x.section_id JOIN classes c ON c.id = sec.class_id ORDER BY c.sort_order, sec.name', [$this->sid(), $ses, $u['id'], $this->sid(), $ses, $u['id']])->getResultArray();

        return $this->json(['u' => $u, 'des' => (object) $des, 'own' => (object) $own, 'sections' => $secs, 'teach' => $teach]);
    }

    public function saveStaff(string $slug, string $id)
    {
        $u = $this->staffRow((int) $id);
        if (! $u) {
            return $this->json(['error' => 'Staff not found.']);
        }
        if ($u['role_key'] === 'school_admin') {
            return $this->json(['error' => 'School admins can use everything; nothing to set.']);
        }
        $own   = $this->cleanLevels($this->request->getPost('own'), ['none', 'view', 'full']);
        $scope = array_key_exists((string) $this->request->getPost('scope'), Permissions::SCOPES) ? $this->request->getPost('scope') : 'all';
        $valid = array_map('intval', array_column($this->db->query('SELECT sec.id FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE c.school_id = ?', [$this->sid()])->getResultArray(), 'id'));
        $secs  = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('sections')), $valid));
        if ($scope === 'list' && ! $secs) {
            return $this->json(['error' => 'Tick the classes / sections this person may work with.']);
        }
        $this->db->transStart();
        $this->db->table('user_permissions')->where('user_id', $u['id'])->delete();
        foreach ($own as $m => $l) {
            $this->db->table('user_permissions')->insert(['user_id' => $u['id'], 'module' => $m, 'level' => $l, 'updated_by' => $this->me['id']]);
        }
        $this->db->table('users')->where('id', $u['id'])->update(['class_scope' => $scope]);
        $this->db->table('user_sections')->where('user_id', $u['id'])->delete();
        if ($scope === 'list') {
            $this->db->table('user_sections')->insertBatch(array_map(static fn ($s) => ['user_id' => $u['id'], 'section_id' => $s], $secs));
        }
        $this->db->transComplete();
        $eff = (new Permissions($this->db))->forUser($this->sid(), (int) $u['id']);

        return $this->json(['ok' => true, 'message' => "{$u['name']}: " . ($eff ? count($eff) . ' module' . (count($eff) === 1 ? '' : 's') : 'no office-panel access') . ' · ' . Permissions::SCOPES[$scope] . ($scope === 'list' ? ' (' . count($secs) . ' sections)' : '') . '.', 'perms' => $eff]);
    }
}
