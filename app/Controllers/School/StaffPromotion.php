<?php

namespace App\Controllers\School;

use App\Libraries\ServerTable;

/** Staff promotion: change designation / department / staff type with an effective date and optional new pay; full history; undo the latest */
class StaffPromotion extends BaseSchool
{
    protected const KINDS = ['Promotion', 'Increment', 'Transfer', 'Demotion'];

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    public function index(string $slug)
    {
        $t = $this->db->query('SELECT COUNT(*) n, SUM(effective_on >= ?) yr FROM staff_promotions WHERE school_id = ?', [date('Y-04-01', strtotime(date('n') >= 4 ? 'now' : '-1 year')), $this->sid()])->getRowArray();

        return $this->render('staff_promotion', ['title' => 'Staff Promotion', 'page' => 'promo-staff', 'totals' => $t,
            'designations' => array_column($this->db->table('designations')->select('name')->where('school_id', $this->sid())->orderBy('sort_order, name')->get()->getResultArray(), 'name'),
            'departments' => array_column($this->db->query('SELECT DISTINCT department d FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND department IS NOT NULL AND department <> "" ORDER BY 1', [$this->sid()])->getResultArray(), 'd')]);
    }

    /** Staff with their current post and last change */
    public function staffData(string $slug)
    {
        $b = $this->db->table('users u')->select('u.id, u.name, u.status, r.name role, sp.employee_code, sp.designation, sp.department, sp.staff_category, sp.doj,
                (SELECT MAX(p.effective_on) FROM staff_promotions p WHERE p.user_id = u.id) last_on,
                (SELECT COUNT(*) FROM staff_promotions p WHERE p.user_id = u.id) changes', false)
            ->join('roles r', 'r.id = u.role_id')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where('u.school_id', $this->sid())->whereNotIn('r.role_key', ['parent', 'student'])->where('u.status', 'Active');
        ($c = (string) $this->request->getGet('category')) !== '' && $b->where('sp.staff_category', $c);
        ($d = (string) $this->request->getGet('designation')) !== '' && $b->where('sp.designation', $d);

        return ServerTable::respond($b, ['search' => ['u.name', 'sp.employee_code', 'sp.designation', 'sp.department'], 'sort' => ['name' => 'u.name', 'designation' => 'sp.designation', 'last_on' => 'last_on', 'doj' => 'sp.doj'],
            'default' => ['u.name', 'ASC'], 'file' => 'staff-posts',
            'csv' => ['Name' => 'name', 'Employee code' => 'employee_code', 'Designation' => 'designation', 'Department' => 'department', 'Type' => 'staff_category', 'Joined' => 'doj', 'Last change' => 'last_on', 'Changes' => 'changes']]);
    }

    public function historyData(string $slug)
    {
        $b = $this->db->table('staff_promotions p')->select('p.*, u.name, sp.employee_code, cb.name by_name,
                (p.id = (SELECT MAX(x.id) FROM staff_promotions x WHERE x.user_id = p.user_id)) latest', false)
            ->join('users u', 'u.id = p.user_id')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')->join('users cb', 'cb.id = p.created_by', 'left')
            ->where('p.school_id', $this->sid());
        ($k = (string) $this->request->getGet('kind')) !== '' && $b->where('p.kind', $k);
        ($u = (int) $this->request->getGet('user')) && $b->where('p.user_id', $u);

        return ServerTable::respond($b, ['search' => ['u.name', 'p.to_designation', 'p.from_designation', 'p.note'], 'sort' => ['effective_on' => 'p.effective_on', 'name' => 'u.name'],
            'default' => ['p.effective_on DESC, p.id', 'DESC'], 'file' => 'staff-promotions',
            'csv' => ['Name' => 'name', 'Employee code' => 'employee_code', 'Type' => 'kind', 'Effective' => 'effective_on', 'From designation' => 'from_designation', 'To designation' => 'to_designation',
                'From department' => 'from_department', 'To department' => 'to_department', 'Staff type' => 'to_category', 'Pay (₹/month)' => 'pay', 'Note' => 'note', 'By' => 'by_name']]);
    }

    public function save(string $slug)
    {
        $p   = $this->request->getPost();
        $uid = (int) ($p['user_id'] ?? 0);
        $cur = $this->db->query('SELECT u.id, u.name, sp.designation, sp.department, sp.staff_category FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.id = ? AND u.school_id = ? AND r.role_key NOT IN ("parent", "student")', [$uid, $this->sid()])->getRowArray();
        if (! $cur) {
            return $this->json(['error' => 'Choose the staff member.']);
        }
        $s    = fn ($k, $n) => ($v = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($p[$k] ?? ''))))) === '' ? null : mb_substr($v, 0, $n);
        $kind = in_array($p['kind'] ?? '', self::KINDS, true) ? $p['kind'] : 'Promotion';
        $on   = (string) ($p['effective_on'] ?? '');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $on) || ! strtotime($on)) {
            return $this->json(['error' => 'Choose the date it takes effect.']);
        }
        $des  = $s('designation', 60) ?? $cur['designation'];
        $dep  = $s('department', 60) ?? $cur['department'];
        $cat  = in_array($p['category'] ?? '', ['Teaching', 'Non-Teaching'], true) ? $p['category'] : $cur['staff_category'];
        $pay  = is_numeric($p['pay'] ?? null) && (float) $p['pay'] > 0 ? round((float) $p['pay'], 2) : null;
        if ($des === $cur['designation'] && $dep === $cur['department'] && $cat === $cur['staff_category'] && $pay === null) {
            return $this->json(['error' => 'Nothing changes. Choose a new designation, department, staff type or pay.']);
        }
        $this->db->transStart();
        $this->db->table('staff_promotions')->insert(['school_id' => $this->sid(), 'user_id' => $uid, 'effective_on' => $on, 'kind' => $kind,
            'from_designation' => $cur['designation'], 'to_designation' => $des, 'from_department' => $cur['department'], 'to_department' => $dep,
            'from_category' => $cur['staff_category'], 'to_category' => $cat, 'pay' => $pay, 'note' => $s('note', 255), 'created_by' => (int) $this->me['id']]);
        $this->db->query('INSERT INTO staff_profiles (user_id, designation, department, staff_category) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE designation = VALUES(designation), department = VALUES(department), staff_category = VALUES(staff_category)',
            [$uid, $des, $dep, $cat]);
        $this->db->transComplete();
        $what = array_filter([$des !== $cur['designation'] ? ($cur['designation'] ?: '—') . ' → ' . $des : null, $dep !== $cur['department'] ? 'department ' . ($dep ?? '—') : null, $cat !== $cur['staff_category'] ? $cat : null, $pay ? 'pay ₹' . number_format($pay, 0) . '/month' : null]);

        return $this->json(['message' => $cur['name'] . ': ' . strtolower($kind) . ' from ' . date('d M Y', strtotime($on)) . ' (' . implode(', ', $what) . ').']);
    }

    /** Undo the latest change of a staff member: their post goes back to what it was */
    public function undo(string $slug, int $id)
    {
        $r = $this->db->table('staff_promotions')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $r) {
            return $this->json(['error' => 'Record not found.']);
        }
        $latest = (int) $this->db->query('SELECT MAX(id) n FROM staff_promotions WHERE user_id = ?', [$r['user_id']])->getRow()->n;
        if ($latest !== (int) $id) {
            return $this->json(['error' => 'Only the latest change of a staff member can be undone.']);
        }
        $this->db->transStart();
        $this->db->table('staff_profiles')->where('user_id', $r['user_id'])->update(['designation' => $r['from_designation'], 'department' => $r['from_department'], 'staff_category' => $r['from_category']]);
        $this->db->table('staff_promotions')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->json(['message' => 'Undone: designation is ' . ($r['from_designation'] ?: '—') . ' again.']);
    }
}
