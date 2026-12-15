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
    /**
     * Grid columns: key => [label, type, options / maxlength, width px]
     * types: text | select | date | phone | roll | adm | section (sections of the class) | house | aadhaar (type 12 digits to replace) | ro (read only)
     * $view: 'all' (every detail, the order schools use) or 'caste' (religion, category, caste, sub-caste)
     */
    public static function columns(int $schoolId, string $view = 'all'): array
    {
        $o      = F::options($schoolId);
        $houses = array_column(db_connect()->query('SELECT id, name FROM houses WHERE school_id = ? ORDER BY sort_order, name', [$schoolId])->getResultArray(), 'name', 'id');
        if ($view === 'caste') {
            return [
                'name'         => ['Name', 'ro', null, 200],
                'admission_no' => ['Admission no.', 'ro', null, 130],
                'gender'       => ['Gender', 'ro', null, 90],
                'religion'     => ['Religion', 'select', $o['religion'], 130],
                'category'     => ['Category', 'select', $o['category'], 120],
                'caste'        => ['Caste', 'text', 40, 160],
                'sub_caste'    => ['Sub-caste', 'text', 40, 160],
                'apl_bpl'      => ['APL / BPL', 'select', ['None', 'APL', 'BPL'], 110],
                'nationality'  => ['Nationality', 'select', F::NATIONALITY, 110],
            ];
        }

        return [
            'name'              => ['Name', 'text', 120, 200],
            'section_id'        => ['Section', 'section', null, 90],
            'roll_no'           => ['Roll', 'roll', 999, 64],
            'admission_no'      => ['Admission no.', 'adm', 20, 140],
            'username'          => ['Username', 'ro', null, 130],
            'gender'            => ['Gender', 'select', $o['gender'], 100],
            'dob'               => ['Date of birth', 'date', null, 140],
            'house_id'          => ['House', 'house', $houses, 140],
            'aadhaar_no'        => ['Aadhaar', 'aadhaar', 14, 150],
            'father_name'       => ['Father’s name', 'text', 120, 180],
            'father_phone'      => ['Father’s number', 'phone', 14, 130],
            'mother_name'       => ['Mother’s name', 'text', 120, 180],
            'mother_phone'      => ['Mother’s number', 'phone', 14, 130],
            'address'           => ['Address', 'text', 255, 260],
            'pincode'           => ['Pincode', 'text', 6, 90],
            'religion'          => ['Religion', 'select', $o['religion'], 120],
            'category'          => ['Category', 'select', $o['category'], 110],
            'caste'             => ['Caste', 'text', 40, 130],
            'sub_caste'         => ['Sub-caste', 'text', 40, 130],
            'blood_group'       => ['Blood group', 'select', F::BLOOD, 100],
            'mother_tongue'     => ['Mother tongue', 'text', 40, 130],
            'nationality'       => ['Nationality', 'select', F::NATIONALITY, 110],
            'register_no'       => ['Register no.', 'text', 30, 120],
            'sts_no'            => ['STS no.', 'text', 30, 120],
            'father_occupation' => ['Father’s occupation', 'text', 80, 150],
        ];
    }

    public function index(string $slug)
    {
        return $this->grid('all');
    }

    /** Student Mgmt → Caste / Category: the same grid with only those columns */
    public function caste(string $slug)
    {
        return $this->grid('caste');
    }

    protected function grid(string $view)
    {
        $running = $this->session ? $this->svc->running((int) $this->school['id'], (int) $this->session['id']) : [];

        return $this->render('students_bulk', ['title' => $view === 'caste' ? 'Caste / Category' : 'Bulk update students', 'page' => $view === 'caste' ? 'castecat' : 'bulk',
            'view' => $view, 'running' => $running, 'columns' => self::columns((int) $this->school['id'], $view), 'lists' => Masters::lists((int) $this->school['id'])]);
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
            ->select('st.id, e.id enrollment_id, e.section_id, sec.name section, e.roll_no, st.status, st.aadhaar_last4, u.username, st.admission_no, st.name, st.gender, st.dob, st.house_id,
                st.father_name, st.father_phone, st.mother_name, st.mother_phone, st.address, st.religion, st.category, st.caste, st.sub_caste, st.blood_group, st.mother_tongue,
                st.nationality, st.register_no, st.sts_no, st.father_occupation, st.apl_bpl')
            ->join('students st', 'st.id = e.student_id')->join('sections sec', 'sec.id = e.section_id')->join('users u', 'u.id = st.user_id', 'left')
            ->where(['e.school_id' => $this->school['id'], 'e.session_id' => $this->session['id'], 'e.class_id' => $cls])
            ->orderBy('sec.name, e.roll_no');
        if ($sec) {
            $b->where('e.section_id', $sec);
        }
        // sections a student of this class can be moved to (open this session)
        $sections = $this->db->query('SELECT sec.id, sec.name FROM sections sec JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE sec.class_id = ? AND sec.school_id = ? ORDER BY sec.name', [$this->session['id'], $cls, $this->school['id']])->getResultArray();

        return $this->response->setJSON(['rows' => $b->get()->getResultArray(), 'sections' => $sections, 'csrf' => csrf_hash()]);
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
        $cols = self::columns((int) $this->school['id'], (string) ($body['view'] ?? 'all'));
        $ids  = array_map('intval', array_keys($changes));
        $cur  = [];
        foreach ($this->db->table('student_enrollments e')->select('st.*, e.id enrollment_id, e.section_id, e.class_id, e.roll_no')->join('students st', 'st.id = e.student_id')
            ->where(['e.school_id' => $sid, 'e.session_id' => $this->session['id']])->whereIn('st.id', $ids)->get()->getResultArray() as $r) {
            $cur[(int) $r['id']] = $r;
        }

        $errors = [];
        $upd    = [];   // student id => students columns
        $rolls  = [];   // student id => new roll
        $adm    = [];   // student id => new admission no.
        $moves  = [];   // student id => new section id
        $houses = array_map('intval', array_column($this->db->table('houses')->select('id')->where('school_id', $sid)->get()->getResultArray(), 'id'));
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
                    case 'ro':
                        break;
                    case 'section':
                        $ok = $this->db->query('SELECT 1 FROM sections sec JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
                            WHERE sec.id = ? AND sec.class_id = ? AND sec.school_id = ?', [$this->session['id'], (int) $v, $cur[$id]['class_id'], $sid])->getRow();
                        if (! $ok) {
                            $err = 'Choose a section of this class that is open this session.';
                        } elseif ((int) $v !== (int) $cur[$id]['section_id']) {
                            $moves[$id] = (int) $v;
                        }
                        break;
                    case 'house':
                        if ($v === '' || $v === '0') {
                            $upd[$id]['house_id'] = null;
                        } elseif (! in_array((int) $v, $houses, true)) {
                            $err = 'Choose a house from the list.';
                        } else {
                            $upd[$id]['house_id'] = (int) $v;
                        }
                        break;
                    case 'aadhaar':
                        if ($v === '') {
                            break;   // empty keeps the saved number
                        }
                        if (! ($dg = \App\Libraries\SchoolService::aadhaar($v))) {
                            $err = 'Enter a valid 12-digit Aadhaar number.';
                        } else {
                            $hash = \App\Libraries\SchoolService::aadhaarHash($dg);
                            if ($this->db->table('students')->where(['school_id' => $sid, 'aadhaar_hash' => $hash])->where('id <>', $id)->countAllResults()
                                || in_array($hash, array_column(array_filter($upd, static fn ($r) => isset($r['aadhaar_hash'])), 'aadhaar_hash'), true)) {
                                $err = 'Another student has this Aadhaar number.';
                            } else {
                                $upd[$id]['aadhaar_hash']  = $hash;
                                $upd[$id]['aadhaar_last4'] = substr($dg, -4);
                            }
                        }
                        break;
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

        // rolls stay unique inside each section after all changes (including students moved between sections)
        if ($rolls || $moves) {
            $classIds = array_unique(array_map(static fn ($id) => (int) $cur[$id]['class_id'], array_keys($rolls + $moves)));
            $final    = [];   // "section:roll" => [student ids]
            foreach ($this->db->table('student_enrollments')->select('student_id, section_id, roll_no')->where('session_id', $this->session['id'])->whereIn('class_id', $classIds)->get()->getResultArray() as $e) {
                $stu = (int) $e['student_id'];
                if (isset($moves[$stu]) && ! isset($rolls[$stu])) {
                    continue;   // moved without a roll: gets the next free roll in the new section
                }
                $key = ($moves[$stu] ?? (int) $e['section_id']) . ':' . ($rolls[$stu] ?? (int) $e['roll_no']);
                $final[$key][] = $stu;
            }
            foreach ($final as $key => $ids) {
                if (count($ids) > 1) {
                    foreach ($ids as $stu) {
                        if (isset($rolls[$stu]) || isset($moves[$stu])) {
                            $errors[$stu][isset($rolls[$stu]) ? 'roll_no' : 'section_id'] = 'Roll ' . explode(':', $key)[1] . ' would be used twice in that section. Change the roll too.';
                        }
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
        // section / roll in two steps so swapping rolls (or moving students) never clashes on the way
        $tmp = 60000;
        foreach ($rolls + $moves as $id => $x) {
            $this->db->table('student_enrollments')->where('id', $cur[$id]['enrollment_id'])->update(['roll_no' => $tmp++]);
        }
        foreach ($rolls + $moves as $id => $x) {
            $set = ['section_id' => $moves[$id] ?? (int) $cur[$id]['section_id']];
            if (isset($rolls[$id]) || ! isset($moves[$id])) {
                $set['roll_no'] = $rolls[$id] ?? (int) $cur[$id]['roll_no'];
            }
            $this->db->table('student_enrollments')->where('id', $cur[$id]['enrollment_id'])->update($set);
        }
        // a moved student without a new roll gets the next free roll in the new section
        foreach ($moves as $id => $secId) {
            if (! isset($rolls[$id])) {
                $next = (int) $this->db->query('SELECT COALESCE(MAX(roll_no), 0) + 1 n FROM student_enrollments WHERE section_id = ? AND session_id = ? AND roll_no < 60000',
                    [$secId, $this->session['id']])->getRow()->n;   // ignore the temporary numbers used above
                $this->db->table('student_enrollments')->where('id', $cur[$id]['enrollment_id'])->update(['roll_no' => $next]);
            }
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
