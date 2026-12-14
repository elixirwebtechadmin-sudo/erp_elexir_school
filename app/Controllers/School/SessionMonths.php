<?php

namespace App\Controllers\School;

/**
 * Configuration → Academic Session → Months:
 * the session's months (start → end month) with full / fees / transport collection, due date and fine.
 */
class SessionMonths extends BaseSchool
{
    protected function sessionRow(int $sessionId): ?array
    {
        return $this->db->query('SELECT a.*, ss.is_active, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.session_id = ?', [$this->school['id'], $sessionId])->getRowArray();
    }

    protected function back(int $sessionId, string $type, string $msg)
    {
        return redirect()->to($this->url('config/months/' . $sessionId))->with($type, $msg);
    }

    public function index(string $slug, int $sessionId)
    {
        $ses = $this->sessionRow($sessionId);
        if (! $ses) {
            return redirect()->to($this->url('config#sessions'))->with('error', 'Switch that session on first.');
        }
        $sid    = (int) $this->school['id'];
        $months = $this->db->table('session_months')->where(['school_id' => $sid, 'session_id' => $sessionId])->orderBy('position')->get()->getResultArray();
        $cal    = $this->svc->sessionCalendar($sid, $sessionId);
        $have   = array_map('intval', array_column($months, 'month_no'));
        $missing = array_values(array_filter($cal, static fn ($c) => ! in_array($c['month_no'], $have, true)));
        $others = $this->db->query('SELECT a.id, a.label FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
            WHERE ss.school_id = ? AND ss.session_id <> ? AND EXISTS (SELECT 1 FROM session_months m WHERE m.school_id = ss.school_id AND m.session_id = ss.session_id)
            ORDER BY a.start_year DESC', [$sid, $sessionId])->getResultArray();
        $all = $this->db->query('SELECT a.id, a.label, ss.is_current FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id WHERE ss.school_id = ? ORDER BY a.start_year DESC', [$sid])->getResultArray();

        return $this->render('session_months', [
            'title' => 'Session months · ' . $ses['label'], 'page' => 'config', 'ses' => $ses, 'months' => $months, 'missing' => $missing, 'cal' => $cal,
            'others' => $others, 'all' => $all,
            'stats' => ['total' => count($months), 'fees' => count(array_filter($months, static fn ($m) => $m['fees_collection'])),
                'transport' => count(array_filter($months, static fn ($m) => $m['transport_collection'])), 'fine' => count(array_filter($months, static fn ($m) => (float) $m['fine_amount'] > 0))],
        ]);
    }

    /** Add a month, or edit one (id given) */
    public function save(string $slug, int $sessionId)
    {
        if (! $this->sessionRow($sessionId)) {
            return redirect()->to($this->url('config#sessions'))->with('error', 'Switch that session on first.');
        }
        $rules = [
            'month_no'             => ['label' => 'Month', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[12]'],
            'full_collection'      => ['label' => 'Full collection', 'rules' => 'required|in_list[0,1]'],
            'fees_collection'      => ['label' => 'Fees collection', 'rules' => 'required|in_list[0,1]'],
            'transport_collection' => ['label' => 'Transport collection', 'rules' => 'required|in_list[0,1]'],
            'due_date'             => ['label' => 'Due date', 'rules' => 'required|valid_date[Y-m-d]'],
            'fine_amount'          => ['label' => 'Fine amount', 'rules' => 'required|numeric|greater_than_equal_to[0]|less_than[100000]'],
            'fine_type'            => ['label' => 'Fine type', 'rules' => 'required|in_list[monthly,daily]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $p   = $this->request->getPost();
        $sid = (int) $this->school['id'];
        $m   = (int) $p['month_no'];
        $cal = array_column($this->svc->sessionCalendar($sid, $sessionId), null, 'month_no');
        $pos = array_search($m, array_column($this->svc->sessionCalendar($sid, $sessionId), 'month_no'), true) + 1;
        $yr  = (int) $cal[$m]['year'];

        // the due date must fall in that month or the following one
        $first = sprintf('%04d-%02d-01', $yr, $m);
        $last  = date('Y-m-t', strtotime($first . ' +1 month'));
        if ($p['due_date'] < $first || $p['due_date'] > $last) {
            return redirect()->back()->withInput()->with('errors', ['due_date' => 'Pick a due date in ' . month_name($m) . ' ' . $yr . ' or the month after.']);
        }

        $row = ['full_collection' => (int) $p['full_collection'], 'fees_collection' => (int) $p['fees_collection'], 'transport_collection' => (int) $p['transport_collection'],
            'due_date' => $p['due_date'], 'fine_amount' => round((float) $p['fine_amount'], 2), 'fine_type' => $p['fine_type']];
        $id = (int) ($p['id'] ?? 0);
        if ($id) {
            $ok = $this->db->table('session_months')->where(['id' => $id, 'school_id' => $sid, 'session_id' => $sessionId, 'month_no' => $m])->update($row);
            $msg = month_name($m) . ' ' . $yr . ' saved.';
        } else {
            if ($this->db->table('session_months')->where(['school_id' => $sid, 'session_id' => $sessionId, 'month_no' => $m])->countAllResults()) {
                return redirect()->back()->withInput()->with('error', month_name($m) . ' is already in this session. Edit it in the list.');
            }
            $this->db->table('session_months')->insert($row + ['school_id' => $sid, 'session_id' => $sessionId, 'month_no' => $m, 'year' => $yr, 'position' => $pos]);
            $msg = month_name($m) . ' ' . $yr . ' added.';
        }

        // apply the same settings to every month (optional)
        if (! empty($p['apply_all'])) {
            foreach ($this->db->table('session_months')->where(['school_id' => $sid, 'session_id' => $sessionId])->get()->getResultArray() as $o) {
                $day = min((int) date('j', strtotime($p['due_date'])), (int) date('t', mktime(0, 0, 0, (int) $o['month_no'], 1, (int) $o['year'])));
                $this->db->table('session_months')->where('id', $o['id'])->update(['fees_collection' => $row['fees_collection'], 'transport_collection' => $row['transport_collection'],
                    'fine_amount' => $row['fine_amount'], 'fine_type' => $row['fine_type'], 'due_date' => sprintf('%04d-%02d-%02d', $o['year'], $o['month_no'], $day)]);
            }
            $msg .= ' Same settings and due day applied to every month (full collection left as it was).';
        }

        return $this->back($sessionId, 'success', $msg);
    }

    public function generate(string $slug, int $sessionId)
    {
        if (! $this->sessionRow($sessionId)) {
            return redirect()->to($this->url('config#sessions'))->with('error', 'Switch that session on first.');
        }
        $sid  = (int) $this->school['id'];
        $from = (int) $this->request->getPost('from');
        $tpl  = $from ? array_column($this->db->table('session_months')->where(['school_id' => $sid, 'session_id' => $from])->get()->getResultArray(), null, 'month_no') : null;
        $n    = $this->svc->generateMonths($sid, $sessionId, $tpl ?: null);

        return $this->back($sessionId, $n ? 'success' : 'info', $n ? $n . ' month' . ($n === 1 ? '' : 's') . ' added' . ($tpl ? ' with settings copied from the other session.' : ' with default settings (fees and transport collected, due on the 15th, no fine).') : 'All 12 months are already set up.');
    }

    public function delete(string $slug, int $sessionId, int $id)
    {
        $m = $this->db->table('session_months')->where(['id' => $id, 'school_id' => $this->school['id'], 'session_id' => $sessionId])->get()->getRowArray();
        if (! $m) {
            return $this->back($sessionId, 'error', 'Month not found.');
        }
        $this->db->table('session_months')->where('id', $id)->delete();

        return $this->back($sessionId, 'success', month_name((int) $m['month_no']) . ' ' . $m['year'] . ' removed. Generate months to add it back.');
    }
}
