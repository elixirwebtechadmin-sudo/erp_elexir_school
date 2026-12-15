<?php

namespace App\Controllers\School;

use App\Libraries\StudentFields;

/**
 * Configuration → Student Masters: the school's own lists for the student form.
 *  - Caste & Sub-caste: sub-castes can sit under a caste or stand alone; the student form searches them and can add new ones on the spot.
 *  - Religion, Category, Gender: simple lists; an entry used by students can be renamed but not deleted.
 * Renaming an entry also renames it on students who have it.
 */
class Masters extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function clean($v): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags((string) $v)));
    }

    protected function back(string $type, string $msg, string $anchor = '')
    {
        return redirect()->to($this->url('masters') . $anchor)->with($type, $msg);
    }

    /** Both lists for pickers: castes [id, name] and sub-castes [id, name, caste_id] */
    public static function lists(int $schoolId): array
    {
        $db = db_connect();

        return [
            'castes' => $db->query('SELECT id, name FROM castes WHERE school_id = ? ORDER BY name', [$schoolId])->getResultArray(),
            'subs'   => $db->query('SELECT id, name, caste_id FROM sub_castes WHERE school_id = ? ORDER BY name', [$schoolId])->getResultArray(),
        ];
    }

    public function index(string $slug)
    {
        $sid   = $this->sid();
        $lists = self::lists($sid);
        $used  = [];
        foreach ($this->db->query('SELECT caste, sub_caste, COUNT(*) n FROM students WHERE school_id = ? AND (caste IS NOT NULL OR sub_caste IS NOT NULL) GROUP BY caste, sub_caste', [$sid])->getResultArray() as $r) {
            if ($r['caste']) {
                $used['c:' . mb_strtolower($r['caste'])] = ($used['c:' . mb_strtolower($r['caste'])] ?? 0) + $r['n'];
            }
            if ($r['sub_caste']) {
                $used['s:' . mb_strtolower($r['sub_caste'])] = ($used['s:' . mb_strtolower($r['sub_caste'])] ?? 0) + $r['n'];
            }
        }
        $have    = array_map('mb_strtolower', array_column($lists['castes'], 'name'));
        $missing = count(array_filter(array_diff(StudentFields::CASTES, ['Not applicable']), static fn ($c) => ! in_array(mb_strtolower($c), $have, true)));

        $simple = [];
        StudentFields::options($sid);   // seeds the starting lists the first time
        foreach ($this->db->query('SELECT m.*, (SELECT COUNT(*) FROM students st WHERE st.school_id = m.school_id AND (
                (m.type = "gender" AND st.gender = m.name) OR (m.type = "religion" AND st.religion = m.name) OR (m.type = "category" AND st.category = m.name))) used
            FROM school_masters m WHERE m.school_id = ? ORDER BY m.sort_order, m.name', [$sid])->getResultArray() as $m) {
            $simple[$m['type']][] = $m;
        }

        $houses = $this->db->query('SELECT h.*, (SELECT COUNT(*) FROM students st WHERE st.house_id = h.id AND st.status IN ("Active","Inactive")) students
            FROM houses h WHERE h.school_id = ? ORDER BY h.sort_order, h.name', [$sid])->getResultArray();

        return $this->render('masters', ['title' => 'Student Masters', 'page' => 'masters'] + $lists + ['used' => $used, 'readyMissing' => $missing, 'simple' => $simple, 'houses' => $houses]);
    }

    /** Add or edit a house (name and colour) */
    public function saveHouse(string $slug)
    {
        $id    = (int) $this->request->getPost('id');
        $name  = $this->clean($this->request->getPost('name'));
        $color = (string) $this->request->getPost('color');
        if ($name === '' || mb_strlen($name) > 40) {
            return $this->back('error', 'Enter a house name (up to 40 characters).', '#houses');
        }
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#1F6FEB';
        }
        if ($this->db->table('houses')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults()) {
            return $this->back('error', '“' . $name . '” is already a house.', '#houses');
        }
        if ($id) {
            $this->db->table('houses')->where(['id' => $id, 'school_id' => $this->sid()])->update(['name' => $name, 'color' => $color]);

            return $this->back('success', 'House ' . $name . ' saved.', '#houses');
        }
        $next = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM houses WHERE school_id = ?', [$this->sid()])->getRow()->n;
        $this->db->table('houses')->insert(['school_id' => $this->sid(), 'name' => $name, 'color' => $color, 'sort_order' => $next]);

        return $this->back('success', 'House ' . $name . ' added. Assign students in Student Mgmt → House Assign.', '#houses');
    }

    public function deleteHouse(string $slug, int $id)
    {
        $h = $this->db->table('houses')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $h) {
            return $this->back('error', 'House not found.', '#houses');
        }
        $n = $this->db->table('students')->where('house_id', $id)->countAllResults();
        $this->db->table('houses')->where('id', $id)->delete();   // students' house becomes empty (ON DELETE SET NULL)

        return $this->back('success', 'House ' . $h['name'] . ' removed' . ($n ? '; ' . $n . ' student' . ($n === 1 ? ' has' : 's have') . ' no house now.' : '.'), '#houses');
    }

    public const SIMPLE = ['religion' => 'Religion', 'category' => 'Category', 'gender' => 'Gender'];

    /** Add or rename a religion / category / gender */
    public function saveMaster(string $slug)
    {
        $type = (string) $this->request->getPost('type');
        $id   = (int) $this->request->getPost('id');
        $name = $this->clean($this->request->getPost('name'));
        if (! isset(self::SIMPLE[$type])) {
            return $this->back('error', 'Unknown list.');
        }
        $label = self::SIMPLE[$type];
        if ($name === '' || mb_strlen($name) > ($type === 'gender' ? 20 : 30) || str_contains($name, ',')) {
            return $this->back('error', 'Enter a ' . strtolower($label) . ' name (up to ' . ($type === 'gender' ? 20 : 30) . ' characters, no commas).', '#' . $type);
        }
        $dup = $this->db->table('school_masters')->where(['school_id' => $this->sid(), 'type' => $type])->where('LOWER(name)', mb_strtolower($name))->where('id <>', $id)->countAllResults();
        if ($dup) {
            return $this->back('error', '“' . $name . '” is already in the ' . strtolower($label) . ' list.', '#' . $type);
        }
        if ($id) {
            $old = $this->db->table('school_masters')->where(['id' => $id, 'school_id' => $this->sid(), 'type' => $type])->get()->getRowArray();
            if (! $old) {
                return $this->back('error', 'Entry not found.', '#' . $type);
            }
            $this->db->transStart();
            $this->db->table('school_masters')->where('id', $id)->update(['name' => $name]);
            $this->db->table('students')->where(['school_id' => $this->sid(), $type => $old['name']])->update([$type => $name]);
            $n = $this->db->affectedRows();
            $this->db->transComplete();

            return $this->back('success', $label . ' renamed to ' . $name . ($n ? ' (also on ' . $n . ' student' . ($n === 1 ? '' : 's') . ')' : '') . '.', '#' . $type);
        }
        $next = (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 n FROM school_masters WHERE school_id = ? AND type = ? AND sort_order < 99', [$this->sid(), $type])->getRow()->n;
        $this->db->table('school_masters')->insert(['school_id' => $this->sid(), 'type' => $type, 'name' => $name, 'sort_order' => $next]);

        return $this->back('success', $name . ' added to the ' . strtolower($label) . ' list.', '#' . $type);
    }

    public function deleteMaster(string $slug, int $id)
    {
        $m = $this->db->table('school_masters')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $m) {
            return $this->back('error', 'Entry not found.');
        }
        $label = self::SIMPLE[$m['type']];
        $n = $this->db->table('students')->where(['school_id' => $this->sid(), $m['type'] => $m['name']])->countAllResults();
        if ($n) {
            return $this->back('error', $n . ' student' . ($n === 1 ? ' has' : 's have') . ' “' . $m['name'] . '”, so it can’t be deleted. Rename it, or change those students first.', '#' . $m['type']);
        }
        if ($this->db->table('school_masters')->where(['school_id' => $this->sid(), 'type' => $m['type']])->countAllResults() <= 1) {
            return $this->back('error', 'Keep at least one ' . strtolower($label) . ' in the list.', '#' . $m['type']);
        }
        $this->db->table('school_masters')->where('id', $id)->delete();

        return $this->back('success', $m['name'] . ' removed from the ' . strtolower($label) . ' list.', '#' . $m['type']);
    }

    /** Is the name already in that list? Sub-castes: same name under the same caste (or both without a caste). */
    protected function taken(string $table, string $name, ?int $casteId, int $exceptId = 0): bool
    {
        $b = $this->db->table($table)->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->where('id <>', $exceptId);
        if ($table === 'sub_castes') {
            $casteId ? $b->where('caste_id', $casteId) : $b->where('caste_id', null);
        }

        return $b->countAllResults() > 0;
    }

    /** Add or rename a caste */
    public function saveCaste(string $slug)
    {
        $id   = (int) $this->request->getPost('id');
        $name = $this->clean($this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 40) {
            return $this->back('error', 'Enter a caste name (up to 40 characters).');
        }
        if ($this->taken('castes', $name, null, $id)) {
            return $this->back('error', '“' . $name . '” is already in the caste list.');
        }
        if ($id) {
            $old = $this->db->table('castes')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
            if (! $old) {
                return $this->back('error', 'Caste not found.');
            }
            $this->db->transStart();
            $this->db->table('castes')->where('id', $id)->update(['name' => $name]);
            $n = $this->db->table('students')->where(['school_id' => $this->sid(), 'caste' => $old['name']])->update(['caste' => $name]) ? $this->db->affectedRows() : 0;
            $this->db->transComplete();

            return $this->back('success', 'Renamed to ' . $name . ($n ? ' (also on ' . $n . ' student' . ($n === 1 ? '' : 's') . ')' : '') . '.', '#c' . $id);
        }
        $this->db->table('castes')->insert(['school_id' => $this->sid(), 'name' => $name]);

        return $this->back('success', $name . ' added. Add its sub-castes next.', '#c' . $this->db->insertID());
    }

    public function deleteCaste(string $slug, int $id)
    {
        $c = $this->db->table('castes')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $c) {
            return $this->back('error', 'Caste not found.');
        }
        $this->db->transStart();
        // its sub-castes stay, without a caste (skip ones that would duplicate a stand-alone entry)
        foreach ($this->db->table('sub_castes')->where('caste_id', $id)->get()->getResultArray() as $s) {
            if ($this->taken('sub_castes', $s['name'], null)) {
                $this->db->table('sub_castes')->where('id', $s['id'])->delete();
            } else {
                $this->db->table('sub_castes')->where('id', $s['id'])->update(['caste_id' => null]);
            }
        }
        $this->db->table('castes')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->back('success', $c['name'] . ' removed from the list. Its sub-castes are kept under “Without a caste”. Students keep what they have.');
    }

    /** Add one or many sub-castes (comma or new line separated), or rename one */
    public function saveSub(string $slug)
    {
        $id      = (int) $this->request->getPost('id');
        $casteId = (int) $this->request->getPost('caste_id') ?: null;
        if ($casteId && ! $this->db->table('castes')->where(['id' => $casteId, 'school_id' => $this->sid()])->countAllResults()) {
            return $this->back('error', 'Choose a caste from the list.');
        }
        if ($id) {
            $old  = $this->db->table('sub_castes')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
            $name = $this->clean($this->request->getPost('name'));
            if (! $old || $name === '' || mb_strlen($name) > 40) {
                return $this->back('error', 'Enter a sub-caste name (up to 40 characters).');
            }
            if ($this->taken('sub_castes', $name, $casteId, $id)) {
                return $this->back('error', '“' . $name . '” is already there.');
            }
            $this->db->transStart();
            $this->db->table('sub_castes')->where('id', $id)->update(['name' => $name, 'caste_id' => $casteId]);
            $n = 0;
            if ($name !== $old['name']) {
                $this->db->table('students')->where(['school_id' => $this->sid(), 'sub_caste' => $old['name']])->update(['sub_caste' => $name]);
                $n = $this->db->affectedRows();
            }
            $this->db->transComplete();

            return $this->back('success', $name . ' saved' . ($n ? ' (renamed on ' . $n . ' student' . ($n === 1 ? '' : 's') . ')' : '') . '.', $casteId ? '#c' . $casteId : '#none');
        }
        $names = array_values(array_unique(array_filter(array_map(fn ($v) => $this->clean($v), preg_split('/[,\n]+/', (string) $this->request->getPost('names'))))));
        if (! $names) {
            return $this->back('error', 'Type at least one sub-caste name.');
        }
        $added = $skipped = 0;
        foreach ($names as $n) {
            if (mb_strlen($n) > 40 || $this->taken('sub_castes', $n, $casteId)) {
                $skipped++;
                continue;
            }
            $this->db->table('sub_castes')->insert(['school_id' => $this->sid(), 'caste_id' => $casteId, 'name' => $n]);
            $added++;
        }
        $where = $casteId ? 'under ' . $this->db->table('castes')->select('name')->where('id', $casteId)->get()->getRow()->name : 'without a caste';

        return $this->back($added ? 'success' : 'info', $added . ' sub-caste' . ($added === 1 ? '' : 's') . ' added ' . $where . '.' . ($skipped ? ' ' . $skipped . ' skipped (already there or too long).' : ''), $casteId ? '#c' . $casteId : '#none');
    }

    public function deleteSub(string $slug, int $id)
    {
        $s = $this->db->table('sub_castes')->where(['id' => $id, 'school_id' => $this->sid()])->get()->getRowArray();
        if (! $s) {
            return $this->back('error', 'Sub-caste not found.');
        }
        $this->db->table('sub_castes')->where('id', $id)->delete();

        return $this->back('success', $s['name'] . ' removed from the list. Students keep what they have.', $s['caste_id'] ? '#c' . $s['caste_id'] : '#none');
    }

    /** Add the common caste list */
    public function ready(string $slug)
    {
        $n = 0;
        foreach (array_diff(StudentFields::CASTES, ['Not applicable']) as $c) {
            if (! $this->taken('castes', $c, null)) {
                $this->db->table('castes')->insert(['school_id' => $this->sid(), 'name' => $c]);
                $n++;
            }
        }

        return $this->back($n ? 'success' : 'info', $n ? $n . ' common castes added. Edit or remove any you don’t need.' : 'You already have every caste from the common list.');
    }

    /** From the student form: add a caste or sub-caste on the spot (JSON) */
    public function quick(string $slug)
    {
        $kind  = (string) $this->request->getPost('kind');
        $name  = $this->clean($this->request->getPost('name'));
        $reply = fn (array $d, int $code = 200) => $this->response->setStatusCode($code)->setJSON($d + ['csrf' => csrf_hash()]);
        if ($name === '' || mb_strlen($name) > 40) {
            return $reply(['error' => 'Enter a name up to 40 characters.'], 422);
        }
        if ($kind === 'caste') {
            $row = $this->db->table('castes')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($name))->get()->getRowArray();
            if (! $row) {
                $this->db->table('castes')->insert(['school_id' => $this->sid(), 'name' => $name]);
                $row = ['id' => (int) $this->db->insertID(), 'name' => $name];
            }

            return $reply(['message' => 'Caste ' . $row['name'] . ' added to your list.', 'item' => ['id' => (int) $row['id'], 'name' => $row['name']]]);
        }
        if ($kind === 'sub') {
            $casteName = $this->clean($this->request->getPost('caste'));
            $casteId   = null;
            if ($casteName !== '' && $this->request->getPost('standalone') !== '1') {
                $c = $this->db->table('castes')->where('school_id', $this->sid())->where('LOWER(name)', mb_strtolower($casteName))->get()->getRowArray();
                if (! $c) {
                    $this->db->table('castes')->insert(['school_id' => $this->sid(), 'name' => $casteName]);
                    $c = ['id' => (int) $this->db->insertID()];
                }
                $casteId = (int) $c['id'];
            }
            if (! $this->taken('sub_castes', $name, $casteId)) {
                $this->db->table('sub_castes')->insert(['school_id' => $this->sid(), 'caste_id' => $casteId, 'name' => $name]);
            }

            return $reply(['message' => 'Sub-caste ' . $name . ' added' . ($casteId ? ' under ' . $casteName : ' without a caste') . '.', 'item' => ['name' => $name, 'caste_id' => $casteId]]);
        }

        return $reply(['error' => 'Unknown request.'], 400);
    }
}
