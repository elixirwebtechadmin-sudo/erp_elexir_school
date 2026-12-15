<?php

namespace App\Controllers\School;

use App\Libraries\SchoolService;
use App\Libraries\StudentFields as F;

/**
 * Bulk update: edit a whole class (or one section) of the current session in a spreadsheet-like grid.
 * Only changed cells are sent; everything is checked first and saved together, or nothing is saved.
 */
class BulkStudents extends BaseSchool
{
    /** Grid columns: key => [label, type, options/maxlength, width px] — type: text | select | date | phone | roll | adm */
    public static function columns(int $schoolId): array
    {
        $o = F::options($schoolId);

        return [
            'roll_no'           => ['Roll', 'roll', 999, 64],
            'admission_no'      => ['Admission no.', 'adm', 20, 140],
            'name'              => ['Name', 'text', 120, 200],
            'gender'            => ['Gender', 'select', $o['gender'], 100],
            'dob'               => ['Date of birth', 'date', null, 140],
            'religion'          => ['Religion', 'select', $o['religion'], 120],
            'category'          => ['Category', 'select', $o['category'], 110],
            'caste'             => ['Caste', 'text', 40, 130],
            'sub_caste'         => ['Sub-caste', 'text', 40, 130],
            'blood_group'       => ['Blood group', 'select', F::BLOOD, 100],
            'mother_tongue'     => ['Mother tongue', 'text', 40, 130],
            'nationality'       => ['Nationality', 'select', F::NATIONALITY, 110],
            'register_no'       => ['Register no.', 'text', 30, 120],
            'sts_no'            => ['STS no.', 'text', 30, 120],
            'father_name'       => ['Father’s name', 'text', 120, 180],
            'father_phone'      => ['Father’s mobile', 'phone', 14, 130],
            'father_occupation' => ['Father’s occupation', 'text', 80, 150],
            'mother_name'       => ['Mother’s name', 'text', 120, 180],
            'mother_phone'      => ['Mother’s mobile', 'phone', 14, 130],
            'address'           => ['Address', 'text', 255, 260],
        ];
    }

    public function index(string $slug)
    {
        $running = $this->session ? $this->svc->running((int) $this->school['id'], (int) $this->session['id']) : [];

        return $this->render('students_bulk', ['title' => 'Bulk update students', 'page' => 'bulk', 'running' => $running, 'columns' => self::columns((int) $this->school['id']),
            'lists' => Masters::lists((int) $this->school['id'])]);
    }

    /** Rows of one class (all sections or one) in the current session */
    public function data(string $slug)
    {
        $cls = (int) $this->request->getGet('class');
        $sec = (int) $this->request->getGet('section');
        if (! $this->session || ! $cls) {
            return $this->response->setJSON(['rows' => []]);
        }
        $b = $this->db->table('student_enrollments e')
            ->select('st.id, e.id enrollment_id, sec.name section, e.roll_no, st.status, ' . implode(', ', array_map(static fn ($k) => 'st.' . $k, array_diff(array_keys(self::columns((int) $this->school['id'])), ['roll_no']))))
            ->join('students st', 'st.id = e.student_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->school['id'], 'e.session_id' => $this->session['id'], 'e.class_id' => $cls])
            ->orderBy('sec.name, e.roll_no');
        if ($sec) {
            $b->where('e.section_id', $sec);
        }

        return $this->response->setJSON(['rows' => $b->get()->getResultArray(), 'csrf' => csrf_hash()]);
    }

    /** Save changed cells: { changes: { studentId: { field: value } } } */
    public function save(string $slug)
    {
        $sid     = (int) $this->school['id'];
        $body    = $this->request->getJSON(true) ?? [];
        $changes = is_array($body['changes'] ?? null) ? $body['changes'] : [];
        $reply   = fn (array $d, int $code = 200) => $this->response->setStatusCode($code)->setJSON($d + ['csrf' => csrf_hash()]);
        if (! $this->session || ! $changes) {
            return $reply(['error' => 'Nothing to save.'], 400);
        }
        if (count($changes) > 1000) {
            return $reply(['error' => 'Save at most 1,000 students at a time.'], 400);
        }
        $cols = self::columns((int) $this->school['id']);
        $ids  = array_map('intval', array_keys($changes));
        $cur  = [];
        foreach ($this->db->table('student_enrollments e')->select('st.*, e.id enrollment_id, e.section_id, e.roll_no')->join('students st', 'st.id = e.student_id')
            ->where(['e.school_id' => $sid, 'e.session_id' => $this->session['id']])->whereIn('st.id', $ids)->get()->getResultArray() as $r) {
            $cur[(int) $r['id']] = $r;
        }

        $errors = [];
        $upd    = [];   // student id => students columns
        $rolls  = [];   // student id => new roll
        $adm    = [];   // student id => new admission no.
        foreach ($changes as $id => $fields) {
            $id = (int) $id;
            if (! isset($cur[$id]) || ! is_array($fields)) {
                $errors[$id]['_row'] = 'Student not found in this session.';
                continue;
            }
            foreach ($fields as $k => $v) {
                if (! isset($cols[$k])) {
                    continue;
                }
                [$label, $type, $opt] = $cols[$k];
                $v   = trim(preg_replace('/\s+/', ' ', (string) $v));
                $err = null;
                switch ($type) {
                    case 'roll':
                        if (! ctype_digit($v) || (int) $v < 1 || (int) $v > 999) {
                            $err = 'Roll must be 1 to 999.';
                        } else {
                            $rolls[$id] = (int) $v;
                        }
                        break;
                    case 'adm':
                        if (! preg_match('#^[A-Za-z0-9/\-]{1,20}$#', $v)) {
                            $err = 'Letters, numbers, / and - only (up to 20).';
                        } else {
                            $adm[$id] = $v;
                        }
                        break;
                    case 'select':
                        $match = null;
                        foreach ($opt as $o) {
                            if (strcasecmp($o, $v) === 0) {
                                $match = $o;
                            }
                        }
                        if ($v === '' && in_array($k, ['blood_group'], true)) {
                            $upd[$id][$k] = null;
                        } elseif (! $match) {
                            $err = 'Choose one of: ' . implode(', ', $opt) . '.';
                        } else {
                            $upd[$id][$k] = $match;
                        }
                        break;
                    case 'date':
                        $d = $this->parseDate($v);
                        if (! $d || $d >= date('Y-m-d')) {
                            $err = 'Enter a past date (YYYY-MM-DD or DD/MM/YYYY).';
                        } else {
                            $upd[$id][$k] = $d;
                        }
                        break;
                    case 'phone':
                        if ($v === '') {
                            $upd[$id][$k] = null;
                        } elseif (! ($m = SchoolService::mobile($v))) {
                            $err = 'Enter a 10-digit mobile number.';
                        } else {
                            $upd[$id][$k] = $m;
                        }
                        break;
                    default:
                        if ($k === 'name' && $v === '') {
                            $err = 'Name can’t be empty.';
                        } elseif (mb_strlen($v) > $opt) {
                            $err = 'Up to ' . $opt . ' characters.';
                        } else {
                            $upd[$id][$k] = $v === '' ? null : $v;
                        }
                }
                if ($err) {
                    $errors[$id][$k] = $label . ': ' . $err;
                }
            }
        }

        // rolls stay unique inside each section after all changes
        if ($rolls) {
            $secs = array_unique(array_map(static fn ($id) => (int) $cur[$id]['section_id'], array_keys($rolls)));
            foreach ($secs as $secId) {
                $final = [];
                foreach ($this->db->table('student_enrollments')->select('student_id, roll_no')->where(['section_id' => $secId, 'session_id' => $this->session['id']])->get()->getResultArray() as $e) {
                    $final[(int) $e['student_id']] = $rolls[(int) $e['student_id']] ?? (int) $e['roll_no'];
                }
                $seen = array_count_values($final);
                foreach ($rolls as $id => $r) {
                    if ((int) $cur[$id]['section_id'] === $secId && $seen[$r] > 1) {
                        $errors[$id]['roll_no'] = 'Roll: ' . $r . ' is used twice in this section.';
                    }
                }
            }
        }
        // admission numbers stay unique in the school
        if ($adm) {
            $dupe = array_count_values(array_map('strtoupper', $adm));
            foreach ($adm as $id => $a) {
                if ($dupe[strtoupper($a)] > 1 || ($a !== $cur[$id]['admission_no'] && $this->svc->admissionNoTaken($sid, $a, $id))) {
                    $errors[$id]['admission_no'] = 'Admission no.: ' . $a . ' is already used.';
                }
            }
        }
        if ($errors) {
            return $reply(['error' => count($errors) . ' student' . (count($errors) === 1 ? ' has' : 's have') . ' a problem. Fix the red cells and save again. Nothing was saved.', 'errors' => $errors], 422);
        }

        $this->db->transStart();
        foreach ($upd as $id => $row) {
            $this->db->table('students')->where(['id' => $id, 'school_id' => $sid])->update($row);
            if (isset($row['name']) && $cur[$id]['user_id']) {
                $this->db->table('users')->where('id', $cur[$id]['user_id'])->update(['name' => $row['name']]);
            }
        }
        foreach ($adm as $id => $a) {
            $this->db->table('students')->where('id', $id)->update(['admission_no' => $a]);
            if ($cur[$id]['user_id']) {
                $this->db->table('users')->where('id', $cur[$id]['user_id'])->update(['username' => strtoupper($a)]);
            }
        }
        // rolls in two steps so swapping two students' rolls works
        $tmp = 60000;
        foreach ($rolls as $id => $r) {
            $this->db->table('student_enrollments')->where('id', $cur[$id]['enrollment_id'])->update(['roll_no' => $tmp++]);
        }
        foreach ($rolls as $id => $r) {
            $this->db->table('student_enrollments')->where('id', $cur[$id]['enrollment_id'])->update(['roll_no' => $r]);
        }
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $reply(['error' => 'Could not save. Please try again.'], 500);
        }
        $n = count($changes);

        return $reply(['message' => $n . ' student' . ($n === 1 ? '' : 's') . ' saved.', 'saved' => $n]);
    }

    protected function parseDate(string $v): ?string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $f) {
            $d = \DateTime::createFromFormat('!' . $f, $v);
            if ($d && $d->format($f) === $v) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }
}
