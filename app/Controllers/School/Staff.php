<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\ServerTable;
use App\Libraries\Uploads;

/**
 * Staff Mgmt: add / edit staff with personal, job, bank and statutory details; all staff and disabled staff lists;
 * designations master. Staff are users of the school (school admin or teacher role) with a staff profile.
 */
class Staff extends BaseSchool
{
    public const DEFAULT_DESIGNATIONS = ['Director', 'Chairman', 'Principal', 'Vice Principal', 'HOD', 'Teacher', 'Asst. Teacher', 'Librarian', 'Accountant',
        'Driver', 'Conductor', 'Bus Owner', 'Peon', 'Office Staff', 'Non Teaching Staff', 'Administrator', 'Cashier', 'Coordinator', 'Security', 'Cook', 'Teaching Assistant'];
    public const PAYMENT_MODES = ['SB', 'OB', 'Cash'];
    public const EMP_CATEGORIES = ['LA', 'LAP', 'Vol', 'DW'];
    public const BLOOD = ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    /** The school's designations (starting list added the first time) */
    protected function designations(): array
    {
        $rows = $this->db->query('SELECT d.*, (SELECT COUNT(*) FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = d.school_id AND sp.designation = d.name) staff
            FROM designations d WHERE d.school_id = ? ORDER BY d.sort_order, d.name', [$this->sid()])->getResultArray();
        if (! $rows && ! $this->db->table('designations')->where('school_id', $this->sid())->countAllResults()) {
            foreach (self::DEFAULT_DESIGNATIONS as $i => $n) {
                $this->db->query('INSERT IGNORE INTO designations (school_id, name, sort_order) VALUES (?, ?, ?)', [$this->sid(), $n, $i + 1]);
            }

            return $this->designations();
        }

        return $rows;
    }

    /** Staff of this school: school admins and teachers */
    protected function staffBuilder()
    {
        return $this->db->table('users u')
            ->select('u.id, u.name, u.email, u.status, u.username, COALESCE(sp.phone, u.phone) phone, r.role_key, sp.employee_code, sp.gender, sp.department, sp.designation, sp.qualification,
                sp.address, sp.whatsapp_no, sp.dob, sp.doj, sp.blood_group, sp.spouse_name, sp.bank_account, sp.ifsc, sp.bank_name, sp.aadhaar_last4, sp.pan, sp.payment_mode,
                sp.employment_category, sp.uan, sp.salary_start, sp.relieving_date, sp.signature_url, sp.photo_url, sp.staff_category, sp.status_note', false)
            ->join('roles r', 'r.id = u.role_id')->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where('u.school_id', $this->sid())->whereIn('r.role_key', ['school_admin', 'teacher']);
    }

    public function index(string $slug)
    {
        return $this->listPage('Active');
    }

    public function disabled(string $slug)
    {
        return $this->listPage('Inactive');
    }

    protected function listPage(string $status)
    {
        $counts = array_column($this->db->query('SELECT u.status, COUNT(*) n FROM users u JOIN roles r ON r.id = u.role_id WHERE u.school_id = ? AND r.role_key IN ("school_admin","teacher") GROUP BY u.status', [$this->sid()])->getResultArray(), 'n', 'status');

        return $this->render('staff_list', ['title' => $status === 'Active' ? 'All staff' : 'Disabled staff', 'page' => $status === 'Active' ? 'staff' : 'staff-off',
            'status' => $status, 'counts' => $counts, 'designations' => $this->designations()]);
    }

    public function list(string $slug)
    {
        $status = $this->request->getGet('status') === 'Inactive' ? 'Inactive' : 'Active';
        $b      = $this->staffBuilder()->where('u.status', $status);
        if ($d = (string) $this->request->getGet('designation')) {
            $b->where('sp.designation', $d);
        }
        if ($c = (string) $this->request->getGet('category')) {
            $b->where('sp.staff_category', $c);
        }
        $date = static fn ($v) => $v ? date('d-m-Y', strtotime($v)) : '';

        return ServerTable::respond($b, [
            'search'  => ['u.name', 'sp.employee_code', 'u.email', 'sp.phone', 'u.phone', 'sp.designation', 'sp.department'],
            'sort'    => ['employee_code' => 'sp.employee_code', 'name' => 'u.name', 'department' => 'sp.department', 'designation' => 'sp.designation', 'doj' => 'sp.doj', 'dob' => 'sp.dob'],
            'default' => ['sp.employee_code', 'ASC'],
            'file'    => 'staff-' . strtolower($this->school['code']) . ($status === 'Inactive' ? '-disabled' : ''),
            'csv'     => ['Staff ID' => 'employee_code', 'Staff name' => 'name', 'Gender' => 'gender', 'Staff category' => 'staff_category', 'Department' => 'department',
                'Designation' => 'designation', 'Qualification' => 'qualification', 'Address' => 'address', 'Phone' => 'phone', 'WhatsApp' => 'whatsapp_no', 'Email' => 'email',
                'DOB' => fn ($r) => $date($r['dob']), 'DOJ' => fn ($r) => $date($r['doj']), 'Blood group' => 'blood_group', 'Spouse name' => 'spouse_name',
                'Bank A/c no.' => 'bank_account', 'IFSC code' => 'ifsc', 'Bank name' => 'bank_name', 'Aadhaar' => fn ($r) => $r['aadhaar_last4'] ? 'xxxx xxxx ' . $r['aadhaar_last4'] : '',
                'PAN no.' => 'pan', 'Mode of payment' => 'payment_mode', 'Employee category' => 'employment_category', 'UAN' => 'uan',
                'Salary start month' => fn ($r) => $r['salary_start'] ? date('M Y', strtotime($r['salary_start'])) : '', 'Relieving date' => fn ($r) => $date($r['relieving_date']),
                'Status' => 'status'],
        ]);
    }

    /* ------------------------------------------------------------------ add / edit */

    protected function staff(int $id): ?array
    {
        return $this->staffBuilder()->where('u.id', $id)->get()->getRowArray();
    }

    protected function formData(?array $st): array
    {
        $deps = array_column($this->db->query('SELECT DISTINCT sp.department d FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.department IS NOT NULL ORDER BY 1', [$this->sid()])->getResultArray(), 'd');
        $cats = array_values(array_unique(array_merge(self::EMP_CATEGORIES, array_column($this->db->query('SELECT DISTINCT sp.employment_category c FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.employment_category IS NOT NULL', [$this->sid()])->getResultArray(), 'c'))));

        return ['st' => $st, 'designations' => $this->designations(), 'departments' => $deps, 'empCats' => $cats, 'nextCode' => $this->nextCode()];
    }

    protected function nextCode(): string
    {
        $prefix = $this->school['code'] . '-';
        $row    = $this->db->query('SELECT MAX(CAST(SUBSTRING(sp.employee_code, ?) AS UNSIGNED)) n FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.employee_code LIKE ?',
            [strlen($prefix) + 1, $this->sid(), $prefix . '%'])->getRow();

        return $prefix . str_pad((string) (((int) ($row->n ?? 0)) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function new(string $slug)
    {
        return $this->render('staff_form', ['title' => 'Add staff', 'page' => 'staff-add'] + $this->formData(null));
    }

    public function edit(string $slug, int $id)
    {
        $st = $this->staff($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Staff not found');

        return $this->render('staff_form', ['title' => 'Edit ' . $st['name'], 'page' => 'staff'] + $this->formData($st));
    }

    /** Check the form; returns [users row, staff_profiles row] or redirects back with errors */
    protected function collect(?array $st)
    {
        $rules = [
            'name'           => ['label' => 'Name', 'rules' => 'required|max_length[120]'],
            'gender'         => ['label' => 'Gender', 'rules' => 'required|in_list[Male,Female,Other]'],
            'email'          => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[150]'],
            'phone'          => ['label' => 'Phone', 'rules' => 'required'],
            'dob'            => ['label' => 'Date of birth', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'doj'            => ['label' => 'Date of joining', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'relieving_date' => ['label' => 'Relieving date', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'salary_start'   => ['label' => 'Salary start month', 'rules' => 'permit_empty|regex_match[/^\d{4}-\d{2}$/]'],
            'designation'    => ['label' => 'Designation', 'rules' => 'required|max_length[60]'],
            'staff_category' => ['label' => 'Staff category', 'rules' => 'required|in_list[Teaching,Non-Teaching]'],
            'payment_mode'   => ['label' => 'Mode of payment', 'rules' => 'required|in_list[' . implode(',', self::PAYMENT_MODES) . ']'],
            'employment_category' => ['label' => 'Employment category', 'rules' => 'required|max_length[20]'],
            'status'         => ['label' => 'Account status', 'rules' => 'required|in_list[Active,Inactive]'],
            'blood_group'    => ['label' => 'Blood group', 'rules' => 'permit_empty|in_list[' . implode(',', self::BLOOD) . ']'],
            'qualification'  => ['label' => 'Qualification', 'rules' => 'permit_empty|max_length[120]'],
            'department'     => ['label' => 'Department', 'rules' => 'permit_empty|max_length[60]'],
            'spouse_name'    => ['label' => 'Spouse name', 'rules' => 'permit_empty|max_length[120]'],
            'address'        => ['label' => 'Address', 'rules' => 'permit_empty|max_length[255]'],
            'bank_name'      => ['label' => 'Bank name', 'rules' => 'permit_empty|max_length[80]'],
            'employee_code'  => ['label' => 'Staff ID', 'rules' => 'permit_empty|max_length[20]'],
            'photo'          => ['label' => 'Photo', 'rules' => 'permit_empty|is_image[photo]|max_size[photo,2048]'],
            'signature'      => ['label' => 'Signature', 'rules' => 'permit_empty|is_image[signature]|max_size[signature,2048]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $p    = $this->request->getPost();
        $t    = static fn (string $k) => ($v = trim(preg_replace('/\s+/', ' ', (string) ($p[$k] ?? '')))) === '' ? null : $v;
        $err  = [];
        $id   = (int) ($st['id'] ?? 0);
        $mail = strtolower($t('email'));
        $phone = SchoolService::mobile($p['phone'] ?? '');
        if (! $phone) {
            $err['phone'] = 'Enter a valid 10-digit mobile number.';
        }
        $wa = $t('whatsapp_no');
        if ($wa !== null && ! ($wa = SchoolService::mobile($wa))) {
            $err['whatsapp_no'] = 'Enter a valid 10-digit WhatsApp number.';
        }
        if ($this->db->table('users')->where(['school_id' => $this->sid(), 'email' => $mail])->where('id <>', $id)->countAllResults()
            || $this->db->table('users')->where(['school_id' => $this->sid(), 'username' => $mail])->where('id <>', $id)->countAllResults()) {
            $err['email'] = 'Another login in this school already uses this email.';
        }
        $code = strtoupper($t('employee_code') ?? '') ?: ($st['employee_code'] ?? $this->nextCode());
        if (! preg_match('#^[A-Z0-9/\-]{1,20}$#', $code)) {
            $err['employee_code'] = 'Staff ID can have letters, numbers, / and - only.';
        } elseif ($this->db->query('SELECT 1 FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.employee_code = ? AND u.id <> ?', [$this->sid(), $code, $id])->getRow()) {
            $err['employee_code'] = 'Staff ID ' . $code . ' is already used.';
        }
        $ifsc = strtoupper($t('ifsc') ?? '');
        if ($ifsc !== '' && ! preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
            $err['ifsc'] = 'IFSC is 11 characters, like SBIN0001234.';
        }
        $pan = strtoupper($t('pan') ?? '');
        if ($pan !== '' && ! preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
            $err['pan'] = 'PAN looks like ABCDE1234F.';
        }
        $acc = preg_replace('/\s+/', '', (string) ($p['bank_account'] ?? ''));
        if ($acc !== '' && ! preg_match('/^\d{6,20}$/', $acc)) {
            $err['bank_account'] = 'Bank account number is 6 to 20 digits.';
        }
        $uan = preg_replace('/\s+/', '', (string) ($p['uan'] ?? ''));
        if ($uan !== '' && ! preg_match('/^\d{12}$/', $uan)) {
            $err['uan'] = 'UAN is 12 digits.';
        }
        if (! in_array($t('designation'), array_column($this->designations(), 'name'), true)) {
            $err['designation'] = 'Choose a designation from the list (add new ones in Designations).';
        }
        $profile = [];
        if (($a = $t('aadhaar_no')) !== null) {
            if (! ($d = SchoolService::aadhaar($a))) {
                $err['aadhaar_no'] = 'This Aadhaar number is not valid. Check the 12 digits.';
            } else {
                $profile['aadhaar_hash']  = SchoolService::aadhaarHash($d);
                $profile['aadhaar_last4'] = substr($d, -4);
            }
        }
        if ($t('dob') && $t('dob') >= date('Y-m-d')) {
            $err['dob'] = 'Date of birth must be in the past.';
        }
        if ($t('relieving_date') && $t('doj') && $t('relieving_date') < $t('doj')) {
            $err['relieving_date'] = 'Relieving date can’t be before the joining date.';
        }
        if ($id && $id === (int) $this->me['id'] && $p['status'] === 'Inactive') {
            $err['status'] = 'You can’t switch off your own login.';
        }
        if ($err) {
            return redirect()->back()->withInput()->with('errors', $err);
        }

        $user = ['name' => $t('name'), 'email' => $mail, 'status' => $p['status']];
        // the staff phone is also the login phone when no other login (e.g. their parent login) uses it
        $user['phone'] = $this->db->table('users')->where(['school_id' => $this->sid(), 'phone' => $phone])->where('id <>', $id)->countAllResults() ? null : $phone;
        $profile += ['employee_code' => $code, 'phone' => $phone, 'gender' => $p['gender'], 'whatsapp_no' => $wa, 'dob' => $t('dob'), 'spouse_name' => $t('spouse_name'),
            'address' => $t('address'), 'blood_group' => $t('blood_group'), 'designation' => $t('designation'), 'qualification' => $t('qualification'),
            'department' => $t('department'), 'staff_category' => $p['staff_category'], 'bank_account' => $acc ?: null, 'ifsc' => $ifsc ?: null, 'bank_name' => $t('bank_name'),
            'pan' => $pan ?: null, 'uan' => $uan ?: null, 'doj' => $t('doj'), 'relieving_date' => $t('relieving_date'),
            'salary_start' => $t('salary_start') ? $t('salary_start') . '-01' : null, 'payment_mode' => $p['payment_mode'], 'employment_category' => $t('employment_category')];

        return [$user, $profile];
    }

    /** Store cropped photo / signature; returns [field => path] */
    protected function uploads(): array
    {
        $out = [];
        foreach (['photo' => 'photo_url', 'signature' => 'signature_url'] as $field => $col) {
            $f = $this->request->getFile($field);
            if ($f && $f->isValid() && ! $f->hasMoved()) {
                $dir = FCPATH . 'uploads/staff';
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $name = $field . '-' . bin2hex(random_bytes(8)) . '.' . ($f->guessExtension() ?: 'png');
                $f->move($dir, $name);
                $out[$col] = 'uploads/staff/' . $name;
            } elseif ($this->request->getPost('remove_' . $field)) {
                $out[$col] = null;
            }
        }

        return $out;
    }

    public function create(string $slug)
    {
        $r = $this->collect(null);
        if (! is_array($r)) {
            return $r;
        }
        [$user, $profile] = $r;
        $this->db->transStart();
        $this->db->table('users')->insert($user + ['school_id' => $this->sid(), 'role_id' => $this->svc->roleId('teacher'), 'username' => $user['email'],
            'password_hash' => '', 'created_by' => $this->me['id']]);
        $uid = (int) $this->db->insertID();
        $this->db->table('staff_profiles')->insert($profile + $this->uploads() + ['user_id' => $uid]);
        $this->db->transComplete();

        return redirect()->to($this->url('staff'))->with('success', $user['name'] . ' added as ' . $profile['designation'] . ' (' . $profile['employee_code'] . ').');
    }

    /** Staff given the Staff module can't change school admins or their own record (that would let them give themselves more) */
    private function notYours(array $st): ?string
    {
        if (\App\Libraries\Permissions::$current === null) {
            return null;
        }
        if ($st['role_key'] === 'school_admin') {
            return 'Only a school admin can change a school admin.';
        }

        return (int) $st['id'] === (int) $this->me['id'] ? 'Ask the school admin to change your own staff record (designation decides your permissions).' : null;
    }

    public function update(string $slug, int $id)
    {
        $st = $this->staff($id);
        if (! $st) {
            return redirect()->to($this->url('staff'))->with('error', 'Staff not found.');
        }
        if ($why = $this->notYours($st)) {
            return redirect()->back()->with('error', $why);
        }
        $r = $this->collect($st);
        if (! is_array($r)) {
            return $r;
        }
        [$user, $profile] = $r;
        $files = $this->uploads();
        $this->db->transStart();
        $this->db->table('users')->where('id', $id)->update($user + ($st['role_key'] === 'teacher' ? ['username' => $user['email']] : []));
        $this->db->query('INSERT INTO staff_profiles (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id', [$id]);
        $this->db->table('staff_profiles')->where('user_id', $id)->update($profile + $files);
        $this->db->transComplete();
        foreach ($files as $col => $path) {
            if ($st[$col] && $st[$col] !== $path) {
                Uploads::deleteOld($st[$col]);
            }
        }

        return redirect()->to($this->url($user['status'] === 'Active' ? 'staff' : 'staff/disabled'))->with('success', $user['name'] . '’s details saved.');
    }

    /** Disable / enable a staff member (their login too). Disabled staff move to the Disabled staff list. */
    public function status(string $slug, int $id)
    {
        $st = $this->staff($id);
        if (! $st) {
            return redirect()->back()->with('error', 'Staff not found.');
        }
        if ($why = $this->notYours($st)) {
            return redirect()->back()->with('error', $why);
        }
        $on = (bool) $this->request->getPost('on');
        if (! $on && $id === (int) $this->me['id']) {
            return redirect()->back()->with('error', 'You can’t disable yourself.');
        }
        $note = mb_substr(trim(strip_tags((string) $this->request->getPost('note'))), 0, 255);
        $this->db->table('users')->where('id', $id)->update(['status' => $on ? 'Active' : 'Inactive']);
        $this->db->query('INSERT INTO staff_profiles (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id', [$id]);
        $set = ['status_note' => $on ? null : ($note ?: null)];
        if (! $on && $this->request->getPost('relieving_date')) {
            $set['relieving_date'] = $this->request->getPost('relieving_date');
        }
        $this->db->table('staff_profiles')->where('user_id', $id)->update($set);

        return redirect()->back()->with('success', $on ? $st['name'] . ' is enabled again.' : $st['name'] . ' is disabled and moved to Disabled staff.');
    }

    /* ------------------------------------------------------------------ designations */

    public function designationsPage(string $slug)
    {
        return $this->render('designations', ['title' => 'Designations', 'page' => 'designations', 'designations' => $this->designations()]);
    }

    public function saveDesignation(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $name = trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->request->getPost('name'))));
        $back = redirect()->to($this->url('staff/designations'));
        if ($name === '' || mb_strlen($name) > 60) {
            return $back->with('error', 'Enter a designation (up to 60 characters).');
        }
        if ($this->db->table('designations')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $back->with('error', '“' . $name . '” is already in the list.');
        }
        if ($id) {
            $old = $this->db->table('designations')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
            if (! $old) {
                return $back->with('error', 'Designation not found.');
            }
            $this->db->transStart();
            $this->db->table('designations')->where('id', $id)->update(['name' => $name]);
            $this->db->query('UPDATE staff_profiles sp JOIN users u ON u.id = sp.user_id SET sp.designation = ? WHERE u.school_id = ? AND sp.designation = ?', [$name, $this->sid(), $old['name']]);
            $n = $this->db->affectedRows();
            $this->db->transComplete();

            return $back->with('success', 'Renamed to ' . $name . ($n ? ' (also for ' . $n . ' staff)' : '') . '.');
        }
        $next = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM designations WHERE school_id = ?', [$this->sid()])->getRow()->n;
        $this->db->table('designations')->insert(['school_id' => $this->sid(), 'name' => $name, 'sort_order' => $next]);

        return $back->with('success', $name . ' added.');
    }

    public function deleteDesignation(string $slug, int $id)
    {
        $d    = $this->db->table('designations')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        $back = redirect()->to($this->url('staff/designations'));
        if (! $d) {
            return $back->with('error', 'Designation not found.');
        }
        $n = (int) $this->db->query('SELECT COUNT(*) n FROM staff_profiles sp JOIN users u ON u.id = sp.user_id WHERE u.school_id = ? AND sp.designation = ?', [$this->sid(), $d['name']])->getRow()->n;
        if ($n) {
            return $back->with('error', $n . ' staff ' . ($n === 1 ? 'has' : 'have') . ' “' . $d['name'] . '”, so it can’t be deleted. Rename it, or change their designation first.');
        }
        $this->db->table('designations')->where('id', $id)->delete();

        return $back->with('success', $d['name'] . ' deleted.');
    }
}
