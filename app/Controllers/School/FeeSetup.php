<?php

namespace App\Controllers\School;

use App\Libraries\Fees;

/**
 * Fee Management setup: fee heads, fee structure (class × head per session), fee months (which heads in which month),
 * concession types (% per head), and "update student bills" after a change.
 */
class FeeSetup extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function heads(): array
    {
        return $this->db->query('SELECT h.*, (SELECT COUNT(*) FROM student_fees f WHERE f.fee_head_id = h.id) bill_lines FROM fee_heads h WHERE h.school_id = ? AND h.is_transport = 0 AND h.is_prev_due = 0 ORDER BY h.sort_order, h.id', [$this->sid()])->getResultArray();
    }

    protected function sessionsList(): array
    {
        return $this->db->query('SELECT a.id, a.label, a.short_code, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY a.start_year DESC', [$this->sid()])->getResultArray();
    }

    protected function pickSession(): int
    {
        $ids = array_map('intval', array_column($this->sessionsList(), 'id'));
        $s   = (int) ($this->request->getGetPost('ses') ?: ($this->session['id'] ?? 0));

        return in_array($s, $ids, true) ? $s : ($ids[0] ?? 0);
    }

    protected function classes(): array
    {
        return $this->db->table('classes')->select('id, name')->where('school_id', $this->sid())->orderBy('sort_order')->get()->getResultArray();
    }

    /* ------------------------------------------------------------------ fee heads */

    public function headsPage(string $slug)
    {
        return $this->render('fee_heads', ['title' => 'Fee heads', 'page' => 'fee-heads', 'heads' => $this->heads()]);
    }

    public function saveHead(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $name = trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->request->getPost('name'))));
        $back = redirect()->to($this->url('fees/heads'));
        if ($name === '' || mb_strlen($name) > 60) {
            return $back->with('error', 'Enter a fee head name (up to 60 characters).');
        }
        $row = ['name' => $name, 'for_old' => (int) (bool) $this->request->getPost('for_old'), 'for_new' => (int) (bool) $this->request->getPost('for_new'),
            'hostel_only' => (int) (bool) $this->request->getPost('hostel_only')];
        $row['is_deposit'] = (int) (bool) $this->request->getPost('is_deposit');
        if ($row['is_deposit']) {   // a security deposit is taken once, at admission
            $row['for_new'] = 1;
            $row['for_old'] = 0;
            $row['hostel_only'] = 0;
        }
        if (! $row['for_old'] && ! $row['for_new']) {
            return $back->with('error', 'Tick Old student, New admission or both, so the head is charged to someone.');
        }
        if ($this->db->table('fee_heads')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $back->with('error', '“' . $name . '” is already a fee head.');
        }
        if ($id) {
            $this->db->table('fee_heads')->where(['id' => $id, 'school_id' => $this->sid(), 'is_transport' => 0, 'is_prev_due' => 0])->update($row);

            return $back->with('success', $name . ' saved. Use “Update student bills” in Fee Structure to apply changes to students.');
        }
        $next = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM fee_heads WHERE school_id = ?', [$this->sid()])->getRow()->n;
        $this->db->table('fee_heads')->insert($row + ['school_id' => $this->sid(), 'sort_order' => $next]);

        return $back->with('success', $name . ' added. Set its amount per class in Fee Structure, and its months in Fee Months.');
    }

    public function deleteHead(string $slug, int $id)
    {
        $h    = $this->db->table('fee_heads')->where(['id' => $id, 'school_id' => $this->sid(), 'is_transport' => 0, 'is_prev_due' => 0])->get()->getRowArray();
        $back = redirect()->to($this->url('fees/heads'));
        if (! $h) {
            return $back->with('error', 'Fee head not found.');
        }
        if ($this->db->table('student_fees')->where('fee_head_id', $id)->groupStart()->where('paid >', 0)->orWhere('discount >', 0)->groupEnd()->countAllResults()) {
            return $back->with('error', $h['name'] . ' has payments on it, so it can’t be deleted. Rename it instead.');
        }
        $this->db->transStart();
        $this->db->table('student_fees')->where('fee_head_id', $id)->delete();
        $this->db->table('student_fee_heads')->where('fee_head_id', $id)->delete();
        $this->db->table('fee_structure')->where('fee_head_id', $id)->delete();
        $this->db->table('fee_heads')->where('id', $id)->delete();
        $this->db->transComplete();

        return $back->with('success', $h['name'] . ' deleted, with its unpaid bill lines.');
    }

    /* ------------------------------------------------------------------ fee structure */

    public function structure(string $slug)
    {
        $ses = $this->pickSession();
        $amt = [];
        foreach ($this->db->table('fee_structure')->where(['school_id' => $this->sid(), 'session_id' => $ses])->get()->getResultArray() as $r) {
            $amt[$r['fee_head_id']][$r['class_id']] = (float) $r['amount'];
        }

        return $this->render('fee_structure', ['title' => 'Fee structure', 'page' => 'fee-structure', 'heads' => $this->heads(), 'classes' => $this->classes(),
            'sessions' => $this->sessionsList(), 'ses' => $ses, 'amt' => $amt]);
    }

    public function saveStructure(string $slug)
    {
        $ses = $this->pickSession();
        $in  = (array) $this->request->getPost('amt');   // amt[head][class]
        $heads   = array_map('intval', array_column($this->heads(), 'id'));
        $classes = array_map('intval', array_column($this->classes(), 'id'));
        $n = 0;
        $this->db->transStart();
        foreach ($in as $hid => $row) {
            if (! in_array((int) $hid, $heads, true) || ! is_array($row)) {
                continue;
            }
            foreach ($row as $cid => $v) {
                if (! in_array((int) $cid, $classes, true)) {
                    continue;
                }
                $v = trim((string) $v);
                if ($v === '' || (float) $v <= 0) {
                    $this->db->table('fee_structure')->where(['school_id' => $this->sid(), 'session_id' => $ses, 'class_id' => (int) $cid, 'fee_head_id' => (int) $hid])->delete();
                    continue;
                }
                $this->db->query('INSERT INTO fee_structure (school_id, session_id, class_id, fee_head_id, amount) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE amount = VALUES(amount)',
                    [$this->sid(), $ses, (int) $cid, (int) $hid, round(min((float) $v, 9999999), 2)]);
                $n++;
            }
        }
        $this->db->transComplete();

        return redirect()->to($this->url('fees/structure?ses=' . $ses))->with('success', 'Fee structure saved (' . $n . ' amounts). Click “Update student bills” to apply it to students.');
    }

    public function copyStructure(string $slug)
    {
        $ses  = $this->pickSession();
        $from = (int) $this->request->getPost('from');
        if (! $from || $from === $ses) {
            return redirect()->back()->with('error', 'Choose another session to copy from.');
        }
        $this->db->transStart();
        $this->db->table('fee_structure')->where(['school_id' => $this->sid(), 'session_id' => $ses])->delete();
        $this->db->query('INSERT INTO fee_structure (school_id, session_id, class_id, fee_head_id, amount) SELECT school_id, ?, class_id, fee_head_id, amount FROM fee_structure WHERE school_id = ? AND session_id = ?', [$ses, $this->sid(), $from]);
        $this->db->table('fee_head_months')->where(['school_id' => $this->sid(), 'session_id' => $ses])->delete();
        $this->db->query('INSERT INTO fee_head_months (school_id, session_id, class_id, month_no, fee_head_id) SELECT school_id, ?, class_id, month_no, fee_head_id FROM fee_head_months WHERE school_id = ? AND session_id = ?', [$ses, $this->sid(), $from]);
        $this->db->transComplete();

        return redirect()->to($this->url('fees/structure?ses=' . $ses))->with('success', 'Fee structure and fee months copied from the other session.');
    }

    /* ------------------------------------------------------------------ fee months */

    public function months(string $slug)
    {
        $ses    = $this->pickSession();
        $months = $this->db->table('session_months')->where(['school_id' => $this->sid(), 'session_id' => $ses])->orderBy('position')->get()->getResultArray();
        $assign = [];   // class => month => [heads]
        foreach ($this->db->table('fee_head_months')->where(['school_id' => $this->sid(), 'session_id' => $ses])->get()->getResultArray() as $a) {
            $assign[$a['class_id']][$a['month_no']][] = (int) $a['fee_head_id'];
        }

        return $this->render('fee_months', ['title' => 'Fee months', 'page' => 'fee-months', 'heads' => $this->heads(), 'classes' => $this->classes(),
            'sessions' => $this->sessionsList(), 'ses' => $ses, 'months' => $months, 'assign' => $assign]);
    }

    /** Save the head × month ticks for one class, and copy them to other ticked classes */
    public function saveMonths(string $slug)
    {
        $ses     = $this->pickSession();
        $classes = array_map('intval', array_column($this->classes(), 'id'));
        $heads   = array_map('intval', array_column($this->heads(), 'id'));
        $targets = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('classes')), $classes));
        $ticks   = (array) $this->request->getPost('tick');   // tick[month][] = head
        if (! $targets) {
            return redirect()->back()->with('error', 'Choose at least one class.');
        }
        $rows = [];
        foreach ($ticks as $m => $hs) {
            if ((int) $m < 1 || (int) $m > 12) {
                continue;
            }
            foreach ((array) $hs as $h) {
                if (in_array((int) $h, $heads, true)) {
                    $rows[] = [(int) $m, (int) $h];
                }
            }
        }
        $this->db->transStart();
        foreach ($targets as $cid) {
            $this->db->table('fee_head_months')->where(['school_id' => $this->sid(), 'session_id' => $ses, 'class_id' => $cid])->delete();
            if ($rows) {
                $this->db->table('fee_head_months')->insertBatch(array_map(fn ($r) => ['school_id' => $this->sid(), 'session_id' => $ses, 'class_id' => $cid, 'month_no' => $r[0], 'fee_head_id' => $r[1]], $rows));
            }
        }
        $this->db->transComplete();

        return redirect()->to($this->url('fees/months?ses=' . $ses . '&class=' . $targets[0]))->with('success', 'Fee months saved for ' . count($targets) . ' class' . (count($targets) === 1 ? '' : 'es') . '. Click “Update student bills” to apply.');
    }

    /* ------------------------------------------------------------------ concession types */

    public function concessionTypes(string $slug)
    {
        $types = $this->db->query('SELECT t.*, (SELECT COUNT(*) FROM student_enrollments e WHERE e.concession_type_id = t.id AND e.concession_on = 1 AND e.session_id = ?) students
            FROM concession_types t WHERE t.school_id = ? ORDER BY t.name', [(int) ($this->session['id'] ?? 0), $this->sid()])->getResultArray();
        $pct = [];
        foreach ($types ? $this->db->table('concession_type_heads')->whereIn('concession_type_id', array_column($types, 'id'))->get()->getResultArray() : [] as $r) {
            $pct[$r['concession_type_id']][$r['fee_head_id']] = (float) $r['percent'];
        }

        return $this->render('fee_concession_types', ['title' => 'Concession types', 'page' => 'fee-ctypes', 'types' => $types, 'pct' => $pct, 'heads' => $this->heads()]);
    }

    public function saveConcessionType(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $name = trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->request->getPost('name'))));
        $back = redirect()->to($this->url('fees/concession-types'));
        if ($name === '' || mb_strlen($name) > 60) {
            return $back->with('error', 'Enter a concession type name (up to 60 characters).');
        }
        if ($this->db->table('concession_types')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $back->with('error', '“' . $name . '” already exists.');
        }
        $row = ['name' => $name, 'apply_full_month' => (int) (bool) $this->request->getPost('apply_full_month')];
        $this->db->transStart();
        if ($id) {
            if (! $this->db->table('concession_types')->where(['id' => $id, 'school_id' => $this->sid()])->countAllResults()) {
                return $back->with('error', 'Concession type not found.');
            }
            $this->db->table('concession_types')->where('id', $id)->update($row);
        } else {
            $this->db->table('concession_types')->insert($row + ['school_id' => $this->sid()]);
            $id = (int) $this->db->insertID();
        }
        $this->db->table('concession_type_heads')->where('concession_type_id', $id)->delete();
        $heads = array_map('intval', array_column($this->heads(), 'id'));
        foreach ((array) $this->request->getPost('pct') as $hid => $v) {
            $v = (float) $v;
            if (in_array((int) $hid, $heads, true) && $v > 0) {
                $this->db->table('concession_type_heads')->insert(['concession_type_id' => $id, 'fee_head_id' => (int) $hid, 'percent' => min(100, round($v, 2))]);
            }
        }
        $this->db->transComplete();

        return $back->with('success', $name . ' saved. Students with this concession get it when their bill is updated.');
    }

    public function deleteConcessionType(string $slug, int $id)
    {
        $t = $this->db->table('concession_types')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if ($t) {
            $this->db->table('concession_types')->where('id', $id)->delete();   // students' type becomes empty
        }

        return redirect()->to($this->url('fees/concession-types'))->with($t ? 'success' : 'error', $t ? $t['name'] . ' deleted. Update student bills to remove it from their fees.' : 'Not found.');
    }

    /* ------------------------------------------------------------------ update bills (batched) */

    /** JSON: build bills for the next batch of students. Called repeatedly by the page until done. */
    public function apply(string $slug)
    {
        $ses    = $this->pickSession();
        $class  = (int) $this->request->getPost('class') ?: null;
        $offset = max(0, (int) $this->request->getPost('offset'));
        [$done, $total] = (new Fees())->generateBatch($this->sid(), $ses, $class, $offset, 300);

        return $this->response->setJSON(['done' => $done, 'total' => $total, 'finished' => $done >= $total, 'csrf' => csrf_hash(),
            'message' => $done >= $total ? 'Bills updated for ' . $total . ' student' . ($total === 1 ? '' : 's') . '.' : null]);
    }
}
