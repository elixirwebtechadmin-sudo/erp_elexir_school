<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\StudentFields;
use RuntimeException;

/**
 * New admission: the first child of a family creates the parent's login (mobile number = user ID).
 * Add sibling: find the parent by Aadhaar, then admit another child under the same login.
 * Every student gets a login too (admission number = user ID).
 */
class Admission extends BaseSchool
{
    public const RELATIONS = ['Father', 'Mother', 'Guardian', 'Grandparent', 'Other'];

    protected function studentRules(): array
    {
        return StudentFields::rules((int) $this->school['id']) + [
            'section_id' => ['label' => 'Class and section', 'rules' => 'required|is_natural_no_zero'],
            'roll_no'    => ['label' => 'Roll number', 'rules' => 'permit_empty|is_natural_no_zero|less_than[1000]'],
            'relation'   => ['label' => 'Relation', 'rules' => 'permit_empty|in_list[' . implode(',', self::RELATIONS) . ']'],
        ];
    }

    /** Clean student data for admit(); throws RuntimeException(JSON field errors) */
    protected function studentData(): array
    {
        $p = $this->request->getPost();
        $d = StudentFields::data($p);
        $d['admission_type'] = ($p['admission_type'] ?? '') === 'Old' ? 'Old' : 'New';
        if ($d['admission_type'] === 'Old' && trim((string) ($p['admission_no'] ?? '')) === '') {
            throw new RuntimeException(json_encode(['admission_no' => 'Enter the old student’s existing admission number.']));
        }

        return ['name' => $d['name'], 'gender' => $d['gender'], 'dob' => $d['dob'], 'section_id' => (int) $p['section_id'], 'admitted_on' => $p['admitted_on'] ?? null,
            'admission_no' => ! empty($p['adm_auto']) && $d['admission_type'] === 'New' ? '' : trim((string) ($p['admission_no'] ?? '')), 'roll_no' => (int) ($p['roll_no'] ?? 0),
            'details' => array_diff_key($d, array_flip(['name', 'gender', 'dob']))];
    }

    protected function formData(): array
    {
        return ['running' => $this->runningNow(), 'relations' => self::RELATIONS,
            'nextAdm' => $this->session ? $this->svc->nextAdmissionNo($this->school, (int) $this->session['start_year']) : null];
    }

    /** Back to the form with field errors (from validation or StudentFields::data) */
    protected function fail(\Throwable $e)
    {
        $errs = json_decode($e->getMessage(), true);

        return is_array($errs) ? redirect()->back()->withInput()->with('errors', $errs) : redirect()->back()->withInput()->with('error', $e->getMessage());
    }

    public function new(string $slug)
    {
        return $this->render('admission', ['title' => 'Add student', 'page' => 'admission'] + $this->formData());
    }

    protected function runningNow(): array
    {
        return $this->session ? $this->svc->running((int) $this->school['id'], (int) $this->session['id']) : [];
    }

    public function create(string $slug)
    {
        if (! $this->validate($this->studentRules() + ['login_parent' => ['label' => 'Parent login', 'rules' => 'required|in_list[father,mother]']])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $p   = $this->request->getPost();
        $who = $p['login_parent'];
        $errs = [];
        if (trim((string) ($p[$who . '_name'] ?? '')) === '') {
            $errs[$who . '_name'] = 'Enter the ' . $who . '’s name (they get the parent login).';
        }
        if (! SchoolService::mobile($p[$who . '_phone'] ?? '')) {
            $errs[$who . '_phone'] = 'Enter the ' . $who . '’s 10-digit mobile number (it becomes the parent login).';
        }
        if (! SchoolService::aadhaar($p[$who . '_aadhaar'] ?? '')) {
            $errs[$who . '_aadhaar'] = 'Enter the ' . $who . '’s 12-digit Aadhaar number (used to add siblings later).';
        }
        if ($errs) {
            return redirect()->back()->withInput()->with('errors', $errs);
        }
        try {
            $student = $this->studentData();
            if ($photo = StudentFields::savePhoto($this->request->getFile('photo'))) {
                $student['details']['photo_url'] = $photo;
            }
            $out = $this->svc->admit($this->school, $student, [
                'name' => trim($p[$who . '_name']), 'phone' => $p[$who . '_phone'], 'aadhaar' => $p[$who . '_aadhaar'],
                'email' => $who === 'father' ? ($p['father_email'] ?? '') : '', 'occupation' => $who === 'father' ? ($p['father_occupation'] ?? '') : '',
                'address' => $p['address'] ?? '', 'relation' => ucfirst($who),
            ], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            if (! empty($photo)) {
                @unlink(FCPATH . $photo);
            }

            return $this->fail($e);
        }

        cache()->delete('school_dash_' . $this->school['id'] . '_' . ($this->session['id'] ?? 0));

        return redirect()->to($this->url('admission/done'))->with('admission', $out)
            ->with('success', $out['student_name'] . ' admitted to Class ' . $out['class'] . ' (' . $out['admission_no'] . ').');
    }

    public function sibling(string $slug)
    {
        $gid      = (int) session('sibling_guardian_' . $this->school['id']);
        $guardian = null;
        if ($gid) {
            $guardian = $this->db->table('guardians')->where(['id' => $gid, 'school_id' => $this->school['id']])->get()->getRowArray();
            if ($guardian) {
                $guardian['children'] = $this->svc->children($gid);
            }
        }

        $family = [];
        if ($guardian && $guardian['children']) {   // same family: start from the older child's details
            $kid = $this->db->table('students')->where('id', $guardian['children'][0]['id'])->get()->getRowArray();
            $family = array_intersect_key($kid, array_flip(['nationality', 'religion', 'category', 'caste', 'sub_caste', 'mother_tongue', 'address',
                'father_name', 'father_phone', 'father_email', 'father_occupation', 'father_aadhaar_last4', 'mother_name', 'mother_phone', 'mother_aadhaar_last4']));
            $family['relation'] = $guardian['children'][0]['relation'] ?? 'Father';
        }

        return $this->render('sibling', ['title' => 'Add sibling', 'page' => 'sibling', 'guardian' => $guardian, 'family' => $family] + $this->formData());
    }

    public function findParent(string $slug)
    {
        $key = 'sibling_guardian_' . $this->school['id'];
        if ($this->request->getPost('clear')) {
            session()->remove($key);

            return redirect()->to($this->url('admission/sibling'));
        }
        $a = (string) $this->request->getPost('aadhaar');
        if (! SchoolService::aadhaar($a)) {
            return redirect()->to($this->url('admission/sibling'))->with('error', 'Enter the parent’s 12-digit Aadhaar number.');
        }
        $g = $this->svc->findParentByAadhaar((int) $this->school['id'], $a);
        if (! $g) {
            session()->remove($key);

            return redirect()->to($this->url('admission/sibling'))->with('error', 'No parent with this Aadhaar number in ' . $this->school['name'] . '. For a new family, use the Admission form.');
        }
        session()->set($key, (int) $g['id']);

        return redirect()->to($this->url('admission/sibling'))->with('info', 'Found ' . $g['name'] . ' (' . count($g['children']) . ' child' . (count($g['children']) === 1 ? '' : 'ren') . ').');
    }

    public function createSibling(string $slug)
    {
        $key = 'sibling_guardian_' . $this->school['id'];
        $gid = (int) session($key);
        if (! $gid) {
            return redirect()->to($this->url('admission/sibling'))->with('error', 'Find the parent by Aadhaar first.');
        }
        if (! $this->validate($this->studentRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        try {
            $student = $this->studentData();
            // Aadhaar of a parent left empty: keep the last 4 digits already known for this family
            $known = $this->db->query('SELECT st.father_aadhaar_last4, st.mother_aadhaar_last4 FROM student_guardians sg JOIN students st ON st.id = sg.student_id WHERE sg.guardian_id = ? LIMIT 1', [$gid])->getRowArray() ?? [];
            foreach ($known as $k => $val) {
                $student['details'][$k] ??= $val;
            }
            if ($photo = StudentFields::savePhoto($this->request->getFile('photo'))) {
                $student['details']['photo_url'] = $photo;
            }
            $out = $this->svc->admit($this->school, $student, ['guardian_id' => $gid, 'relation' => $this->request->getPost('relation') ?: 'Father'], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            if (! empty($photo)) {
                @unlink(FCPATH . $photo);
            }

            return $this->fail($e);
        }
        session()->remove($key);
        cache()->delete('school_dash_' . $this->school['id'] . '_' . ($this->session['id'] ?? 0));

        return redirect()->to($this->url('admission/done'))->with('admission', $out)
            ->with('success', $out['student_name'] . ' admitted to Class ' . $out['class'] . ' as a sibling. ' . $out['parent_name'] . ' sees both children with the same login.');
    }

    public function done(string $slug)
    {
        $a = session('admission');
        if (! $a) {
            return redirect()->to($this->url('students'));
        }

        return $this->render('admission_done', ['title' => 'Admission slip', 'page' => 'admission', 'a' => $a]);
    }
}
