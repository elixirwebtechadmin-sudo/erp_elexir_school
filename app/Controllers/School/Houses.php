<?php

namespace App\Controllers\School;

/**
 * Student Mgmt → House Assign: put students of a class (or the whole school) into houses,
 * by hand or "Auto assign equally", then save. Houses are set up in Configuration → Student Masters.
 */
class Houses extends BaseSchool
{
    protected function houses(): array
    {
        return $this->db->query('SELECT id, name, color FROM houses WHERE school_id = ? ORDER BY sort_order, name', [$this->school['id']])->getResultArray();
    }

    public function index(string $slug)
    {
        $running = $this->session ? $this->svc->running((int) $this->school['id'], (int) $this->session['id']) : [];

        return $this->render('houses', ['title' => 'House assign', 'page' => 'houses', 'houses' => $this->houses(), 'running' => $running]);
    }

    /** Students of one class (or all classes, class = all) studying in the current session */
    public function data(string $slug)
    {
        $cls = (string) $this->request->getGet('class');
        if (! $this->session || $cls === '') {
            return $this->response->setJSON(['rows' => []]);
        }
        $b = $this->db->table('student_enrollments e')
            ->select('st.id, st.admission_no, st.name, st.gender, st.house_id, c.name class_name, sec.name section, e.roll_no')
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->school['id'], 'e.session_id' => $this->session['id']])->where('st.status', 'Active')
            ->orderBy('c.sort_order, sec.name, e.roll_no');
        if ($cls !== 'all') {
            $b->where('e.class_id', (int) $cls);
        }

        return $this->response->setJSON(['rows' => $b->get()->getResultArray(), 'csrf' => csrf_hash()]);
    }

    /** Save { changes: { studentId: houseId|0 } } */
    public function save(string $slug)
    {
        $body    = $this->request->getJSON(true) ?? [];
        $changes = is_array($body['changes'] ?? null) ? $body['changes'] : [];
        $reply   = fn (array $d, int $code = 200) => $this->response->setStatusCode($code)->setJSON($d + ['csrf' => csrf_hash()]);
        if (! $changes) {
            return $reply(['error' => 'Nothing to save.'], 400);
        }
        if (count($changes) > 20000) {
            return $reply(['error' => 'Save at most 20,000 students at a time.'], 400);
        }
        $valid = array_map('intval', array_column($this->houses(), 'id'));
        $by    = [];   // house id (0 = none) => [student ids]
        foreach ($changes as $sid => $hid) {
            $hid = (int) $hid;
            if ($hid && ! in_array($hid, $valid, true)) {
                return $reply(['error' => 'A house in the list no longer exists. Reload the page.'], 422);
            }
            $by[$hid][] = (int) $sid;
        }
        $this->db->transStart();
        foreach ($by as $hid => $ids) {
            foreach (array_chunk($ids, 1000) as $chunk) {   // one query per house and 1,000 students
                $this->db->table('students')->where('school_id', $this->school['id'])->whereIn('id', $chunk)->update(['house_id' => $hid ?: null]);
            }
        }
        $this->db->transComplete();
        $n = count($changes);

        return $reply(['message' => 'House saved for ' . $n . ' student' . ($n === 1 ? '' : 's') . '.']);
    }
}
