<?php

namespace App\Controllers\SuperAdmin;

use App\Libraries\Billing;

class Schools extends BaseSA
{
    public function index()
    {
        $t = $this->db->query('SELECT COUNT(*) total, SUM(status = "Active") active, SUM(IF(status = "Active", contracted_students, 0)) students FROM schools')->getRowArray();
        $u = $this->db->query('SELECT COALESCE(SUM(total), 0) unpaid FROM subscription_receipts WHERE paid_on IS NULL')->getRow()->unpaid;

        return $this->render('schools/index', ['title' => 'Schools', 'page' => 'schools', 't' => $t, 'unpaid' => $u]);
    }

    /** JSON / CSV for the schools table (server-side paging) */
    public function list()
    {
        $b = $this->db->table('schools s')
            ->select('s.id, s.code, s.slug, s.name, s.city, s.status, s.billing_cycle, s.student_basis, s.contracted_students, s.session_start_month, s.joined_on, s.brand_color, s.logo_url, p.name package, p.pricing_type,
                (SELECT COALESCE(SUM(r.total), 0) FROM subscription_receipts r WHERE r.school_id = s.id AND r.paid_on IS NULL) outstanding,
                (SELECT COUNT(*) FROM subscription_receipts r WHERE r.school_id = s.id AND r.paid_on IS NULL AND r.due_on < CURDATE()) overdue,
                (SELECT a.label FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = s.id AND ss.is_current = 1 LIMIT 1) current_session', false)
            ->join('packages p', 'p.id = s.package_id');
        if (in_array($status = $this->request->getGet('status'), ['Active', 'Suspended'], true)) {
            $b->where('s.status', $status);
        }
        if ($pkg = (int) $this->request->getGet('package')) {
            $b->where('s.package_id', $pkg);
        }

        return \App\Libraries\ServerTable::respond($b, [
            'search'  => ['s.name', 's.code', 's.city', 's.slug'],
            'sort'    => ['name' => 's.name', 'package' => 'p.name', 'billing_cycle' => 's.billing_cycle', 'contracted_students' => 's.contracted_students', 'joined_on' => 's.joined_on', 'outstanding' => 'outstanding', 'status' => 's.status'],
            'default' => ['s.name', 'ASC'],
            'file'    => 'schools',
            'csv'     => ['Code' => 'code', 'School' => 'name', 'City' => 'city', 'Package' => 'package', 'Billing' => fn ($r) => cycle_label($r['billing_cycle']),
                'Session start' => fn ($r) => month_name((int) $r['session_start_month']), 'Current session' => 'current_session', 'Students' => 'contracted_students',
                'Joined' => 'joined_on', 'Unpaid' => 'outstanding', 'Status' => 'status'],
        ]);
    }

    public function new()
    {
        if ($r = $this->guard('schools', 'create')) {
            return $r;
        }
        $school = [
            'id' => null, 'code' => '', 'slug' => '', 'name' => '', 'city' => '', 'address' => '', 'phone' => '', 'admin_email' => '', 'tagline' => '',
            'brand_color' => '#7A4F00', 'logo_url' => null, 'package_id' => $this->packages()[0]['id'] ?? null, 'billing_cycle' => 'yearly',
            'student_basis' => 'contract', 'bill_from' => 'start', 'contracted_students' => 500, 'session_start_month' => 4, 'joined_on' => date('Y-m-d'), 'status' => 'Active',
        ];
        $lead = null;
        if ($leadId = (int) $this->request->getGet('lead')) {
            $lead = $this->db->table('leads')->where('id', $leadId)->get()->getRowArray();
            if ($lead) {
                $school = array_merge($school, ['name' => $lead['school_name'], 'city' => $lead['city'], 'phone' => $lead['phone'], 'admin_email' => $lead['email'] ?? '',
                    'contracted_students' => $lead['students'] ?: 500, 'package_id' => $lead['package_id'] ?: $school['package_id']]);
            }
        }

        return $this->render('schools/form', ['title' => 'Add school', 'page' => 'schools', 'school' => $school, 'lead' => $lead, 'packages' => $this->packages()]);
    }

    public function edit(int $id)
    {
        if ($r = $this->guard('schools', 'edit')) {
            return $r;
        }
        $school = $this->findOr404($id);

        return $this->render('schools/form', ['title' => 'Edit ' . $school['name'], 'page' => 'schools', 'school' => $school, 'lead' => null, 'packages' => $this->packages(false)]);
    }

    protected function rules(?int $id = null): array
    {
        $ignore = $id ? ',id,' . $id : '';

        return [
            'name'                => 'required|max_length[150]',
            'code'                => 'required|alpha|min_length[2]|max_length[6]|is_unique[schools.code' . $ignore . ']',
            'slug'                => 'required|alpha_dash|max_length[80]|is_unique[schools.slug' . $ignore . ']',
            'city'                => 'required|max_length[80]',
            'admin_email'         => 'permit_empty|valid_email',
            'phone'               => 'permit_empty|max_length[20]',
            'brand_color'         => 'required|regex_match[/^#[0-9A-Fa-f]{6}$/]',
            'package_id'          => 'required|is_not_unique[packages.id]',
            'billing_cycle'       => 'required|in_list[monthly,quarterly,half_yearly,yearly]',
            'bill_from'           => 'required|in_list[start,session]',
            'gst_mode'            => 'required|in_list[default,none,custom]',
            'gst_custom'          => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[50]',
            'student_basis'       => 'required|in_list[contract,enrolled]',
            'contracted_students' => 'required|is_natural',
            'session_start_month' => 'required|is_natural_no_zero|less_than_equal_to[12]',
            'joined_on'           => 'required|valid_date[Y-m-d]',
            'logo'                => 'permit_empty|is_image[logo]|max_size[logo,1024]|ext_in[logo,png,jpg,jpeg,webp,svg]',
        ];
    }

    protected function messages(): array
    {
        return [
            'code'         => ['is_unique' => 'This code is already used by another school.', 'alpha' => 'Use letters only for the code.'],
            'slug'         => ['is_unique' => 'This web name is already used by another school.', 'alpha_dash' => 'Use lowercase letters, numbers and dashes only.'],
            'brand_color'  => ['regex_match' => 'Pick a colour.'],
            'admin_password' => ['min_length' => 'The password needs at least 8 characters.'],
        ];
    }

    protected function payload(): array
    {
        $p = $this->request->getPost();

        return [
            'name' => trim($p['name']), 'code' => strtoupper(trim($p['code'])), 'slug' => strtolower(trim($p['slug'])), 'city' => trim($p['city']),
            'address' => trim($p['address'] ?? '') ?: null, 'phone' => trim($p['phone'] ?? '') ?: null, 'admin_email' => trim($p['admin_email'] ?? '') ?: null,
            'tagline' => trim($p['tagline'] ?? '') ?: null, 'brand_color' => strtoupper($p['brand_color']),
            'package_id' => (int) $p['package_id'], 'billing_cycle' => $p['billing_cycle'], 'bill_from' => $p['bill_from'],
            'gst_pct' => match ($p['gst_mode'] ?? 'default') { 'none' => 0.0, 'custom' => is_numeric($p['gst_custom'] ?? '') ? (float) $p['gst_custom'] : null, default => null }, 'student_basis' => $p['student_basis'],
            'contracted_students' => (int) $p['contracted_students'], 'session_start_month' => (int) $p['session_start_month'],
        ];
    }

    protected function cycleAllowed(int $packageId, string $cycle): bool
    {
        $c = $this->db->table('package_cycles')->where(['package_id' => $packageId, 'billing_cycle' => $cycle])->get()->getRow();

        return ! $c || (int) $c->allowed === 1;
    }

    protected function saveLogo(): ?string
    {
        $file = $this->request->getFile('logo');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $dir = FCPATH . 'uploads/logos';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($dir, $name);

        return 'uploads/logos/' . $name;
    }

    public function create()
    {
        if ($r = $this->guard('schools', 'create')) {
            return $r;
        }
        $rules = $this->rules() + [
            'admin_name'     => 'required|max_length[120]',
            'admin_login'    => 'required|valid_email',
            'admin_password' => 'required|min_length[8]',
        ];
        if (! $this->validate($rules, $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload();
        if (! $this->cycleAllowed($data['package_id'], $data['billing_cycle'])) {
            return redirect()->back()->withInput()->with('error', 'That package does not allow ' . cycle_label($data['billing_cycle']) . ' billing.');
        }
        $data += ['joined_on' => $this->request->getPost('joined_on'), 'status' => 'Active', 'created_by' => $this->me['id'], 'logo_url' => $this->saveLogo()];

        $db = $this->db;
        $db->transStart();
        $db->table('schools')->insert($data);
        $id = (int) $db->insertID();

        // School admin login (level 2: created by the super admin)
        $db->table('users')->insert([
            'school_id' => $id, 'role_id' => $db->table('roles')->where('role_key', 'school_admin')->get()->getRow()->id,
            'name' => $this->request->getPost('admin_name'), 'email' => strtolower($this->request->getPost('admin_login')), 'username' => strtolower($this->request->getPost('admin_login')),
            'password_hash' => password_hash((string) $this->request->getPost('admin_password'), PASSWORD_DEFAULT), 'status' => 'Active', 'created_by' => $this->me['id'],
        ]);

        // Modules start on the default pages
        foreach ($db->table('module_types')->get()->getResultArray() as $m) {
            $db->table('school_modules')->insert(['school_id' => $id, 'module_id' => $m['id'], 'mode' => 'default', 'enabled' => 1]);
        }

        // Current session switched on, with classes 1–10 and section A ready to edit
        $current = $db->table('academic_sessions')->where('is_current', 1)->get()->getRowArray();
        if ($current) {
            $db->table('school_sessions')->insert(['school_id' => $id, 'session_id' => $current['id'], 'is_active' => 1, 'is_current' => 1, 'activated_on' => date('Y-m-d')]);
        }
        for ($c = 1; $c <= 10; $c++) {
            $db->table('classes')->insert(['school_id' => $id, 'name' => (string) $c, 'sort_order' => $c]);
            $classId = $db->insertID();
            $db->table('sections')->insert(['school_id' => $id, 'class_id' => $classId, 'name' => 'A', 'capacity' => 40]);
            $sectionId = $db->insertID();
            if ($current) {
                $db->table('session_classes')->insert(['school_id' => $id, 'session_id' => $current['id'], 'class_id' => $classId, 'is_active' => 1]);
                $db->table('session_sections')->insert(['school_id' => $id, 'session_id' => $current['id'], 'section_id' => $sectionId, 'is_active' => 1]);
            }
        }

        if ($leadId = (int) $this->request->getPost('lead_id')) {
            $db->table('leads')->where('id', $leadId)->update(['school_id' => $id, 'stage' => 'Won', 'follow_up_on' => null]);
            $db->table('lead_notes')->insert(['lead_id' => $leadId, 'user_id' => $this->me['id'], 'note' => 'Onboarded as school ' . $data['code'] . '.']);
        }
        $pkg = $db->table('packages')->where('id', $data['package_id'])->get()->getRow()->name;
        $this->log($id, 'School onboarded on ' . $pkg . ' (' . cycle_label($data['billing_cycle']) . '), session starts in ' . month_name($data['session_start_month']));
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The school could not be saved. Please try again.');
        }

        $created = $this->billing->generate(null, $id);

        return redirect()->to(site_url('super-admin/schools/' . $id))
            ->with('success', $data['name'] . ' added.' . ($created ? ' ' . count($created) . ' receipt(s) created: ' . implode(', ', array_column($created, 'receipt_no')) . '.' : ''));
    }

    public function update(int $id)
    {
        if ($r = $this->guard('schools', 'edit')) {
            return $r;
        }
        $old = $this->findOr404($id);
        if (! $this->validate($this->rules($id), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->payload() + ['joined_on' => $this->request->getPost('joined_on')];
        if (! $this->cycleAllowed($data['package_id'], $data['billing_cycle'])) {
            return redirect()->back()->withInput()->with('error', 'That package does not allow ' . cycle_label($data['billing_cycle']) . ' billing.');
        }
        if ($logo = $this->saveLogo()) {
            $data['logo_url'] = $logo;
        } elseif ($this->request->getPost('remove_logo')) {
            $data['logo_url'] = null;
        }
        $this->db->table('schools')->where('id', $id)->update($data);
        if (array_key_exists('logo_url', $data) && $old['logo_url'] && $old['logo_url'] !== $data['logo_url']) {
            \App\Libraries\Uploads::deleteOld($old['logo_url']);   // old photo removed from the server
        }

        // History for billing-related changes
        $changes = [];
        if ((int) $old['package_id'] !== $data['package_id']) {
            $changes[] = 'package → ' . $this->db->table('packages')->where('id', $data['package_id'])->get()->getRow()->name;
        }
        if ($old['billing_cycle'] !== $data['billing_cycle']) {
            $changes[] = 'billing → ' . cycle_label($data['billing_cycle']);
        }
        if (($old['gst_pct'] === null ? null : (float) $old['gst_pct']) !== $data['gst_pct']) {
            $changes[] = 'GST → ' . ($data['gst_pct'] === null ? 'company default (' . Billing::gstLabel(Billing::gstFor([])) . ')' : Billing::gstLabel($data['gst_pct']));
        }
        if ($old['joined_on'] !== $data['joined_on']) {
            $changes[] = 'joining / billing start → ' . d_fmt($data['joined_on']);
        }
        if ($old['bill_from'] !== $data['bill_from']) {
            $changes[] = 'billing periods → ' . ($data['bill_from'] === 'start' ? 'full cycles from joining' : 'follow the session');
        }
        if ((int) $old['session_start_month'] !== $data['session_start_month']) {
            $changes[] = 'session start → ' . month_name($data['session_start_month']);
        }
        if ((int) $old['contracted_students'] !== $data['contracted_students'] || $old['student_basis'] !== $data['student_basis']) {
            $changes[] = 'students → ' . ($data['student_basis'] === 'enrolled' ? 'enrolled count' : $data['contracted_students'] . ' (contract)');
        }
        $revised = [];
        if ($changes && $this->request->getPost('reprice_unpaid')) {
            $revised = $this->billing->reprice($id, false, implode(', ', $changes));
        }
        if ($changes) {
            $this->log($id, 'Changed ' . implode(', ', $changes) . '.' . ($revised ? ' Unpaid receipts re-priced: ' . \App\Libraries\Billing::describe($revised) . '.' : ' Applies from the next receipt.'));
        }

        return redirect()->to(site_url('super-admin/schools/' . $id))->with('success', 'School details saved.' . ($changes ? ($revised ? ' ' . 'Unpaid receipts updated: ' . \App\Libraries\Billing::describe($revised) . '.' : ' Billing changes apply from the next receipt' . ($this->request->getPost('reprice_unpaid') ? ' (no unpaid receipt to change).' : '; unpaid receipts kept as they were.')) : ''));
    }

    /** JSON: what unpaid receipts would become with the settings typed in the form (nothing is saved) */
    public function repricePreview(int $id)
    {
        if ($r = $this->guard('schools', 'edit')) {
            return $r;
        }
        $this->findOr404($id);
        $g    = $this->request->getGet();
        $keep = $this->db->table('schools')->where('id', $id)->get()->getRowArray();
        // try the form's values inside a transaction that is rolled back
        $this->db->transBegin();
        $this->db->table('schools')->where('id', $id)->update(['package_id' => (int) ($g['package_id'] ?? $keep['package_id']), 'billing_cycle' => $g['billing_cycle'] ?? $keep['billing_cycle'],
            'bill_from' => in_array($g['bill_from'] ?? '', ['start', 'session'], true) ? $g['bill_from'] : $keep['bill_from'],
            'gst_pct' => ($g['gst'] ?? 'keep') === 'keep' ? $keep['gst_pct'] : (is_numeric($g['gst']) ? max(0, min(50, (float) $g['gst'])) : null),
            'joined_on' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['joined_on'] ?? '') && strtotime($g['joined_on']) ? $g['joined_on'] : $keep['joined_on'],
            'student_basis' => in_array($g['student_basis'] ?? '', ['contract', 'enrolled'], true) ? $g['student_basis'] : $keep['student_basis'], 'contracted_students' => (int) ($g['contracted_students'] ?? $keep['contracted_students'])]);
        $rows = $this->billing->reprice($id, true);
        $this->db->transRollback();
        $unpaid = $this->db->table('subscription_receipts')->where(['school_id' => $id, 'paid_on' => null])->countAllResults();

        return $this->response->setJSON(['unpaid' => $unpaid, 'rows' => $rows]);
    }

    /** Re-price unpaid receipts now (after a package price change) */
    public function reprice(int $id)
    {
        if ($r = $this->guard('schools', 'edit')) {
            return $r;
        }
        $this->findOr404($id);
        $rows = $this->billing->reprice($id, false, 'current package price');
        $rows && $this->log($id, 'Unpaid receipts re-priced: ' . \App\Libraries\Billing::describe($rows) . '.');

        return redirect()->to(site_url('super-admin/schools/' . $id))->with($rows ? 'success' : 'info', $rows ? 'Unpaid receipts updated: ' . \App\Libraries\Billing::describe($rows) . '.' : 'Unpaid receipts already match the current package.');
    }

    public function show(int $id)
    {
        $school   = $this->findOr404($id);
        $pkg      = $this->billing->package((int) $school['package_id']);
        $receipts = $this->db->table('subscription_receipts r')->select('r.*, a.label session')->join('academic_sessions a', 'a.id = r.session_id')
            ->where('r.school_id', $id)->orderBy('r.period_start', 'DESC')->get()->getResultArray();
        $modules = $this->db->query('SELECT m.*, COALESCE(sm.mode, "default") mode, COALESCE(sm.enabled, 1) enabled FROM module_types m
            LEFT JOIN school_modules sm ON sm.module_id = m.id AND sm.school_id = ? ORDER BY m.built_in DESC, m.name', [$id])->getResultArray();
        $admins = $this->db->table('users u')->select('u.id, u.name, u.email, u.username, u.status, u.last_login_at, r.name role, r.role_key')->join('roles r', 'r.id = u.role_id')->where('u.school_id', $id)
            ->whereIn('r.role_key', ['school_admin', 'teacher'])->get()->getResultArray();
        $history = $this->db->table('school_history h')->select('h.*, u.name by_name')->join('users u', 'u.id = h.created_by', 'left')
            ->where('h.school_id', $id)->orderBy('h.created_at', 'DESC')->orderBy('h.id', 'DESC')->limit(15)->get()->getResultArray();
        $counts = $this->db->query('SELECT (SELECT COUNT(*) FROM students WHERE school_id = ?) students,
            (SELECT COUNT(*) FROM guardians WHERE school_id = ?) parents,
            (SELECT COUNT(*) FROM guardians WHERE school_id = ? AND user_id IS NOT NULL) parent_logins,
            (SELECT COUNT(*) FROM classes WHERE school_id = ?) classes', [$id, $id, $id, $id])->getRowArray();
        $sbills  = $this->db->query('SELECT b.*, (SELECT GROUP_CONCAT(l.description ORDER BY l.id SEPARATOR " · ") FROM service_bill_lines l WHERE l.bill_id = b.id) items FROM service_bills b WHERE b.school_id = ? ORDER BY b.issued_on DESC, b.id DESC LIMIT 20', [$id])->getResultArray();
        $subs    = $this->db->table('service_subscriptions')->where('school_id', $id)->orderBy("FIELD(status, 'Active', 'Paused', 'Ended')", '', false)->orderBy('next_bill_on')->get()->getResultArray();
        $creator = $school['created_by'] ? $this->db->table('users')->select('name')->where('id', $school['created_by'])->get()->getRow()?->name : null;

        return $this->render('schools/show', [
            'title' => $school['name'], 'page' => 'schools', 'school' => $school, 'pkg' => $pkg, 'receipts' => $receipts, 'modules' => $modules,
            'admins' => $admins, 'history' => $history, 'counts' => $counts, 'creator' => $creator, 'sbills' => $sbills, 'subs' => $subs,
            'preview' => $school['status'] === 'Active' ? $this->billing->preview($school, 3) : [],
        ]);
    }

    public function status(int $id)
    {
        if ($r = $this->guard('schools', 'edit')) {
            return $r;
        }
        $school = $this->findOr404($id);
        $to     = $school['status'] === 'Active' ? 'Suspended' : 'Active';
        $this->db->table('schools')->where('id', $id)->update(['status' => $to]);
        $reason = trim((string) $this->request->getPost('reason'));
        $this->log($id, $to === 'Suspended' ? 'School suspended' . ($reason ? ': ' . $reason : '') . '. Billing paused.' : 'School activated again. Billing resumes.');
        $msg = $to === 'Suspended' ? $school['name'] . ' suspended. No new receipts are created while suspended.' : $school['name'] . ' is active again.';
        if ($to === 'Active') {
            $n = count($this->billing->generate(null, $id));
            $msg .= $n ? ' ' . $n . ' receipt(s) created for the missed period.' : '';
        }

        return $this->back('success', $msg);
    }

    public function modules(int $id)
    {
        if ($r = $this->guard('modules', 'edit')) {
            return $r;
        }
        $this->findOr404($id);
        $mode = (array) $this->request->getPost('mode');
        foreach ($this->db->table('module_types')->get()->getResultArray() as $m) {
            $val = ($mode[$m['id']] ?? 'default') === 'custom' ? 'custom' : 'default';
            $this->db->query('INSERT INTO school_modules (school_id, module_id, mode, enabled) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE mode = VALUES(mode)', [$id, $m['id'], $val]);
        }

        return $this->back('success', 'Module pages saved.');
    }

    public function generate(int $id)
    {
        if ($r = $this->guard('receipts', 'create')) {
            return $r;
        }
        $created = $this->billing->generate(null, $id);

        return $this->back($created ? 'success' : 'info', $created ? count($created) . ' receipt(s) created: ' . implode(', ', array_column($created, 'receipt_no')) : 'All receipts are up to date for this school.');
    }

    /** JSON: price per cycle for the form's live preview */
    public function quote()
    {
        $packageId = (int) $this->request->getGet('package_id');
        $cycle     = (string) $this->request->getGet('cycle');
        if (! $packageId || ! isset(Billing::CYCLES[$cycle])) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Choose a package and cycle']);
        }
        $g   = $this->request->getGet('gst');
        $gst = is_numeric($g) ? max(0, min(50, (float) $g)) : null;   // '' = company default
        $q   = $this->billing->quote($packageId, $cycle, (int) $this->request->getGet('students'), $gst);
        $all = [];
        foreach (array_keys(Billing::CYCLES) as $c) {
            $all[$c] = $this->billing->quote($packageId, $c, (int) $this->request->getGet('students'), $gst);
        }

        return $this->response->setJSON(['quote' => $q, 'cycles' => $all]);
    }

    protected function findOr404(int $id): array
    {
        $s = $this->db->table('schools')->where('id', $id)->get()->getRowArray();
        if (! $s) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('School not found');
        }

        return $s;
    }

    /**
     * Reset a school admin's password: generated, or typed by the super admin.
     * The new password goes back to this browser once (JSON) and is never logged or stored in plain text.
     */
    public function adminPassword(int $schoolId, int $userId)
    {
        $out = fn (array $j) => $this->response->setJSON($j + ['csrf' => csrf_hash()]);
        if (! can('schools', 'edit')) {
            return $out(['error' => 'Your role cannot reset school admin passwords.']);
        }
        $u = $this->db->table('users u')->select('u.*, s.name school, s.slug, s.whatsapp_no, s.phone school_phone')->join('roles r', 'r.id = u.role_id')->join('schools s', 's.id = u.school_id')
            ->where(['u.id' => $userId, 'u.school_id' => $schoolId, 'r.role_key' => 'school_admin'])->get()->getRowArray();
        if (! $u) {
            return $out(['error' => 'School admin not found.']);
        }
        $mode = (string) $this->request->getPost('mode');
        if ($mode === 'custom') {
            $pw = (string) $this->request->getPost('password');
            if (strlen($pw) < 8 || strlen($pw) > 64 || ! preg_match('/[A-Za-z]/', $pw) || ! preg_match('/\d/', $pw)) {
                return $out(['error' => 'Use 8 to 64 characters with at least one letter and one number.']);
            }
        } else {
            $pw = \App\Libraries\SchoolService::password(10);
        }
        $upd = ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)];
        $this->request->getPost('activate') && $upd['status'] = 'Active';
        $this->db->table('users')->where('id', $userId)->update($upd);
        $this->log($schoolId, 'Password reset for school admin ' . $u['name'] . ($mode === 'custom' ? ' (set by hand)' : ''));

        return $out(['message' => 'Password reset for ' . $u['name'] . ' (' . $u['school'] . ').', 'password' => $pw, 'login' => $u['email'] ?: $u['username'],
            'name' => $u['name'], 'school' => $u['school'], 'url' => site_url('s/' . $u['slug']), 'whatsapp' => preg_replace('/\D/', '', (string) ($u['whatsapp_no'] ?: $u['school_phone']))]);
    }
}
