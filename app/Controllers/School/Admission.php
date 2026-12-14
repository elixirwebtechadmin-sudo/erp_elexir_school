<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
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
        return [
            'name'        => ['label' => 'Student name', 'rules' => 'required|max_length[120]'],
            'gender'      => ['label' => 'Gender', 'rules' => 'required|in_list[Male,Female,Other]'],
            'dob'         => ['label' => 'Date of birth', 'rules' => 'required|valid_date[Y-m-d]'],
            'section_id'  => ['label' => 'Class and section', 'rules' => 'required|is_natural_no_zero'],
            'admitted_on' => ['label' => 'Admission date', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'relation'    => ['label' => 'Relation', 'rules' => 'required|in_list[' . implode(',', self::RELATIONS) . ']'],
        ];
    }

    protected function studentData(): array
    {
        $p = $this->request->getPost();
        if (($p['dob'] ?? '') >= date('Y-m-d')) {
            throw new RuntimeException('Date of birth must be in the past.');
        }

        return ['name' => $p['name'], 'gender' => $p['gender'], 'dob' => $p['dob'], 'section_id' => (int) $p['section_id'], 'admitted_on' => $p['admitted_on'] ?? null];
    }

    public function new(string $slug)
    {
        return $this->render('admission', ['title' => 'New admission', 'page' => 'admission', 'running' => $this->runningNow(), 'relations' => self::RELATIONS]);
    }

    protected function runningNow(): array
    {
        return $this->session ? $this->svc->running((int) $this->school['id'], (int) $this->session['id']) : [];
    }

    public function create(string $slug)
    {
        $rules = $this->studentRules() + [
            'parent_name' => ['label' => 'Parent name', 'rules' => 'required|max_length[120]'],
            'phone'       => ['label' => 'Mobile number', 'rules' => 'required'],
            'aadhaar'     => ['label' => 'Aadhaar number', 'rules' => 'required'],
            'email'       => ['label' => 'Email', 'rules' => 'permit_empty|valid_email'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $p = $this->request->getPost();
        if (! SchoolService::mobile($p['phone'])) {
            return redirect()->back()->withInput()->with('errors', ['phone' => 'Enter a valid 10-digit mobile number.']);
        }
        if (! SchoolService::aadhaar($p['aadhaar'])) {
            return redirect()->back()->withInput()->with('errors', ['aadhaar' => 'This Aadhaar number is not valid. Check the 12 digits.']);
        }
        try {
            $out = $this->svc->admit($this->school, $this->studentData(), [
                'name' => $p['parent_name'], 'phone' => $p['phone'], 'aadhaar' => $p['aadhaar'], 'email' => $p['email'] ?? '',
                'occupation' => $p['occupation'] ?? '', 'address' => $p['address'] ?? '', 'relation' => $p['relation'],
            ], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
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

        return $this->render('sibling', ['title' => 'Add sibling', 'page' => 'sibling', 'guardian' => $guardian, 'running' => $this->runningNow(), 'relations' => self::RELATIONS]);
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
            $out = $this->svc->admit($this->school, $this->studentData(), ['guardian_id' => $gid, 'relation' => $this->request->getPost('relation')], (int) $this->me['id']);
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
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
