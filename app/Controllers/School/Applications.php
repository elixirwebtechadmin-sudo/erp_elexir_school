<?php

namespace App\Controllers\School;

use App\Libraries\Applications as Apps;
use App\Libraries\ServerTable;
use App\Libraries\StudentFields;
use App\Libraries\Uploads;
use RuntimeException;

/**
 * Admission Mgmt → Applications: forms filled by parents (public link) or staff, kept apart from students.
 * The school reviews them, edits, prints, rejects, or grants admission into a session / class / section.
 */
class Applications extends BaseSchool
{
    protected Apps $apps;

    protected function apps(): Apps
    {
        return $this->apps ??= new Apps();
    }

    protected function app(int $id): ?array
    {
        return $this->db->query('SELECT ap.*, c.name class_name, a.label session_label, st.admission_no student_admission_no, u.name decided_by_name, cu.name created_by_name
            FROM admission_applications ap LEFT JOIN classes c ON c.id = ap.seeking_class_id LEFT JOIN academic_sessions a ON a.id = ap.session_id
            LEFT JOIN students st ON st.id = ap.student_id LEFT JOIN users u ON u.id = ap.decided_by LEFT JOIN users cu ON cu.id = ap.created_by
            WHERE ap.id = ? AND ap.school_id = ?', [$id, $this->school['id']])->getRowArray();
    }

    protected function formData(): array
    {
        $sid = (int) $this->school['id'];

        return ['appSessions' => $this->apps()->openSessions($sid), 'classesAll' => $this->apps()->classes($sid)];
    }

    public function index(string $slug)
    {
        $sid    = (int) $this->school['id'];
        $counts = array_column($this->db->query('SELECT status, COUNT(*) n FROM admission_applications WHERE school_id = ? GROUP BY status', [$sid])->getResultArray(), 'n', 'status');

        return $this->render('applications', ['title' => 'Admission applications', 'page' => 'applications', 'counts' => $counts,
            'publicUrl' => site_url('s/' . $this->school['slug'] . '/apply'), 'staffUrl' => $this->url('applications/new')] + $this->formData());
    }

    /** Server-side list (JSON / CSV) */
    public function list(string $slug)
    {
        $sid    = (int) $this->school['id'];
        $status = (string) $this->request->getGet('status');
        $cls    = (int) $this->request->getGet('class');
        $ses    = (int) $this->request->getGet('session');
        $b = $this->db->table('admission_applications ap')
            ->select('ap.id, ap.app_no, ap.name, ap.gender, ap.dob, ap.source, ap.status, ap.created_at, DATE(ap.created_at) applied_on, ap.father_name, ap.father_phone,
                ap.mother_name, ap.mother_phone, ap.photo_url, ap.student_id, ap.remarks, c.name class_name, a.label session_label,
                st.admission_no, CONCAT(ec.name, "-", es.name) admitted_to, ea.label admitted_session', false)
            ->join('classes c', 'c.id = ap.seeking_class_id', 'left')->join('academic_sessions a', 'a.id = ap.session_id', 'left')
            // where the student was admitted: their first class after the application was granted
            ->join('students st', 'st.id = ap.student_id', 'left')
            ->join('student_enrollments e', 'e.id = (SELECT MIN(e2.id) FROM student_enrollments e2 WHERE e2.student_id = ap.student_id)', 'left')
            ->join('classes ec', 'ec.id = e.class_id', 'left')->join('sections es', 'es.id = e.section_id', 'left')->join('academic_sessions ea', 'ea.id = e.session_id', 'left')
            ->where('ap.school_id', $sid);
        if (in_array($status, ['Pending', 'Admitted', 'Rejected'], true)) {
            $b->where('ap.status', $status);
        }
        if ($cls) {
            $b->where('ap.seeking_class_id', $cls);
        }
        if ($ses) {
            $b->where('ap.session_id', $ses);
        }

        return ServerTable::respond($b, [
            'search'  => ['ap.name', 'ap.app_no', 'ap.father_name', 'ap.father_phone', 'ap.mother_phone'],
            'sort'    => ['app_no' => 'ap.id', 'name' => 'ap.name', 'class_name' => 'c.sort_order', 'father_name' => 'ap.father_name', 'applied_on' => 'ap.id',
                'status' => 'ap.status', 'admitted_to' => 'ec.sort_order', 'admitted_session' => 'ea.start_year'],
            'default' => ['ap.id', 'DESC'],
            'file'    => 'applications-' . strtolower($this->school['code']),
            'csv'     => ['Application no.' => 'app_no', 'Name' => 'name', 'Gender' => 'gender', 'Date of birth' => 'dob', 'Admission seeking for' => 'class_name', 'Year applied' => 'session_label',
                'Father’s name' => 'father_name', 'Father’s phone' => 'father_phone', 'Mother’s name' => 'mother_name', 'Mother’s phone' => 'mother_phone',
                'Status' => fn ($r) => $r['status'] === 'Admitted' ? 'Approved' : $r['status'], 'Applied on' => 'applied_on', 'Admitted to' => 'admitted_to',
                'Admitted session' => 'admitted_session', 'Admission no.' => 'admission_no', 'Filled by' => 'source', 'Remarks' => 'remarks'],
        ]);
    }

    /* ------------------------------------------------------------- staff entry */

    public function new(string $slug)
    {
        if (! $this->formData()['appSessions']) {
            return redirect()->to($this->url('applications'))->with('error', 'Switch a session on in Configuration first.');
        }

        return $this->render('application_form', ['title' => 'Admission form', 'page' => 'appform', 'ap' => null] + $this->formData());
    }

    public function create(string $slug)
    {
        try {
            $row = $this->apps()->fromPost($this->request->getPost(), (int) $this->school['id']);
            if (! $this->validate(['photo' => StudentFields::rules()['photo']])) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            if ($photo = StudentFields::savePhoto($this->request->getFile('photo'))) {
                $row['photo_url'] = $photo;
            }
            [$id, $no] = $this->apps()->create((int) $this->school['id'], $row, 'staff', (int) $this->me['id'], $this->request->getIPAddress());
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }

        return redirect()->to($this->url('applications/' . $id))->with('success', 'Application ' . $no . ' saved for ' . $row['name'] . '.');
    }

    protected function fail(\Throwable $e)
    {
        $errs = json_decode($e->getMessage(), true);

        return is_array($errs) ? redirect()->back()->withInput()->with('errors', $errs) : redirect()->back()->withInput()->with('error', $e->getMessage());
    }

    /* ------------------------------------------------------------- view / edit */

    public function show(string $slug, int $id)
    {
        $ap = $this->app($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Application not found');
        $running = [];
        foreach ($this->apps()->openSessions((int) $this->school['id']) as $s) {
            $running[$s['id']] = ['label' => $s['label'], 'classes' => array_map(static fn ($cid, $c) => ['id' => $cid, 'name' => $c['name'],
                'sections' => array_map(static fn ($x) => ['id' => (int) $x['section_id'], 'name' => $x['section'], 'n' => (int) $x['students'], 'cap' => (int) $x['capacity']], $c['sections'])],
                array_keys($r = $this->svc->running((int) $this->school['id'], (int) $s['id'])), $r)];
        }

        return $this->render('application', ['title' => 'Application ' . $ap['app_no'], 'page' => 'applications', 'ap' => $ap, 'running' => $running,
            'parent' => $ap['status'] === 'Pending' ? $this->apps()->existingParent($ap) : null]);
    }

    public function edit(string $slug, int $id)
    {
        $ap = $this->app($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Application not found');
        if ($ap['status'] === 'Admitted') {
            return redirect()->to($this->url('students/' . $ap['student_id'] . '/edit'))->with('info', 'This application is admitted. Edit the student’s details instead.');
        }

        return $this->render('application_form', ['title' => 'Edit ' . $ap['app_no'], 'page' => 'applications', 'ap' => $ap] + $this->formData());
    }

    public function update(string $slug, int $id)
    {
        $ap = $this->app($id);
        if (! $ap || $ap['status'] === 'Admitted') {
            return redirect()->to($this->url('applications'))->with('error', 'This application can’t be edited.');
        }
        try {
            $row = $this->apps()->fromPost($this->request->getPost(), (int) $this->school['id'], $ap);
            if (! $this->validate(['photo' => StudentFields::rules()['photo']])) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
        } catch (RuntimeException $e) {
            return $this->fail($e);
        }
        if ($photo = StudentFields::savePhoto($this->request->getFile('photo'))) {
            $row['photo_url'] = $photo;
        } elseif ($this->request->getPost('remove_photo')) {
            $row['photo_url'] = null;
        }
        $this->db->table('admission_applications')->where('id', $id)->update($row);
        if (array_key_exists('photo_url', $row) && $ap['photo_url']) {
            Uploads::deleteOld($ap['photo_url']);
        }

        return redirect()->to($this->url('applications/' . $id))->with('success', 'Application ' . $ap['app_no'] . ' updated.');
    }

    /* ------------------------------------------------------------- decisions */

    public function reject(string $slug, int $id)
    {
        $ap = $this->app($id);
        if (! $ap || $ap['status'] !== 'Pending') {
            return redirect()->back()->with('error', 'Only pending applications can be rejected.');
        }
        $why = mb_substr(trim(strip_tags((string) $this->request->getPost('remarks'))), 0, 255);
        $this->db->table('admission_applications')->where('id', $id)->update(['status' => 'Rejected', 'remarks' => $why ?: null, 'decided_by' => $this->me['id'], 'decided_at' => date('Y-m-d H:i:s')]);

        return redirect()->to($this->url('applications/' . $id))->with('success', 'Application ' . $ap['app_no'] . ' rejected.');
    }

    public function reopen(string $slug, int $id)
    {
        $ap = $this->app($id);
        if (! $ap || $ap['status'] !== 'Rejected') {
            return redirect()->back()->with('error', 'Only rejected applications can be reopened.');
        }
        $this->db->table('admission_applications')->where('id', $id)->update(['status' => 'Pending', 'decided_by' => null, 'decided_at' => null]);

        return redirect()->to($this->url('applications/' . $id))->with('success', 'Application ' . $ap['app_no'] . ' is pending again.');
    }

    /** Grant admission into the chosen session / class / section */
    public function admit(string $slug, int $id)
    {
        $ap = $this->app($id);
        if (! $ap || $ap['status'] !== 'Pending') {
            return redirect()->back()->with('error', 'Only pending applications can be admitted.');
        }
        $p = $this->request->getPost();
        if (empty($p['section_id']) || empty($p['session_id'])) {
            return redirect()->back()->with('error', 'Choose the academic year, class and section.');
        }
        try {
            $out = $this->apps()->admit($this->school, $ap, ['session_id' => (int) $p['session_id'], 'section_id' => (int) $p['section_id'], 'roll_no' => (int) ($p['roll_no'] ?? 0),
                'login_parent' => $p['login_parent'] ?? 'father', 'aadhaar' => trim((string) ($p['aadhaar'] ?? '')), 'sibling' => ! empty($p['sibling'])], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        cache()->delete('school_dash_' . $this->school['id'] . '_' . ($this->session['id'] ?? 0));

        return redirect()->to($this->url('admission/done'))->with('admission', $out)
            ->with('success', $ap['app_no'] . ': ' . $out['student_name'] . ' admitted to Class ' . $out['class'] . ' (' . $out['session'] . ', ' . $out['admission_no'] . ')'
                . ($out['sibling'] ? ' as a sibling of an existing family.' : '.'));
    }

    /** Printable application form (A4, letterhead, office-use block) */
    public function print(string $slug, int $id)
    {
        $ap = $this->app($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Application not found');

        return view('school/application_print', ['school' => $this->school, 'ap' => $ap, 'back' => $this->url('applications/' . $id)]);
    }

    /** Switch the parents' online form on / off */
    public function online(string $slug)
    {
        $on = (int) (bool) $this->request->getPost('on');
        $this->db->table('schools')->where('id', $this->school['id'])->update(['online_admission' => $on]);

        return redirect()->to($this->url('applications'))->with('success', $on ? 'The parents’ admission link is open.' : 'The parents’ admission link is closed. Parents see a “not taking applications” message.');
    }
}
