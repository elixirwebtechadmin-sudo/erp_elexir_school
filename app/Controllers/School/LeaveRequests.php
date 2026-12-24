<?php

namespace App\Controllers\School;

/** Leave applied by staff in their portal: approve (maybe as another leave type) or reject */
class LeaveRequests extends HrBase
{
    public function index(string $slug)
    {
        return $this->page('leave_requests', 'Leave Requests', 'leave-requests', ['types' => $this->pay()->leaveTypes(), 'canDecide' => \App\Libraries\Permissions::levelOf('leave_approve') === 'full', 'meId' => (int) $this->me['id']]);
    }

    public function data(string $slug)
    {
        $st = in_array($this->request->getGet('status'), ['pending', 'approved', 'rejected', 'cancelled', 'all'], true) ? $this->request->getGet('status') : 'pending';
        $b  = $this->db->table('staff_leaves l')->select('l.*, u.name, sp.designation, sp.employee_code, t.name type, t.code, t.color, t.paid, d.name decided_name')
            ->join('users u', 'u.id = l.user_id')->join('staff_profiles sp', 'sp.user_id = l.user_id', 'left')->join('leave_types t', 't.id = l.type_id')->join('users d', 'd.id = l.decided_by', 'left')
            ->where(['l.school_id' => $this->school['id'], 'l.self_applied' => 1]);
        $st !== 'all' && $b->where('l.status', $st);
        $rows = $b->orderBy($st === 'pending' ? 'l.from_date' : 'l.created_at', $st === 'pending' ? 'ASC' : 'DESC')->limit(500)->get()->getResultArray();
        $bal  = $rows ? $this->pay()->leaveBalances(array_values(array_unique(array_map('intval', array_column($rows, 'user_id'))))) : [];
        // who else is away on those dates (for cover planning)
        foreach ($rows as &$r) {
            $r['balance'] = $bal[(int) $r['user_id']] ?? [];
            $r['others']  = $r['status'] === 'pending' ? array_column($this->db->query('SELECT DISTINCT u.name FROM staff_leaves l JOIN users u ON u.id = l.user_id WHERE l.school_id = ? AND l.status = "approved" AND l.user_id <> ? AND l.from_date <= ? AND l.to_date >= ? LIMIT 8',
                [$this->school['id'], $r['user_id'], $r['to_date'], $r['from_date']])->getResultArray(), 'name') : [];
            $r['periods'] = $r['status'] === 'pending' ? $this->periodsAway((int) $r['user_id'], $r['from_date'], $r['to_date']) : null;
        }
        unset($r);

        return $this->json(['rows' => $rows, 'pending' => $this->db->table('staff_leaves')->where(['school_id' => $this->school['id'], 'status' => 'pending'])->countAllResults()]);
    }

    /** The document attached to an application (anyone who can open Leave Requests) */
    public function doc(string $slug, string $id)
    {
        return \App\Libraries\LeaveDocs::send($this->response, $this->db->table('staff_leaves')->where(['id' => (int) $id, 'school_id' => $this->school['id']])->get()->getRowArray());
    }

    /** How many timetable periods the teacher has on the leave days (that will need a substitute) */
    private function periodsAway(int $u, string $from, string $to): int
    {
        $tt = new \App\Libraries\Timetable($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
        $v  = $tt->applied();
        if (! $v) {
            return 0;
        }
        $perDay = array_column($this->db->query('SELECT day, COUNT(*) n FROM tt_entries WHERE version_id = ? AND teacher_id = ? GROUP BY day', [$v['id'], $u])->getResultArray(), 'n', 'day');
        $n      = 0;
        for ($d = $from; $d <= $to && $d <= date('Y-m-d', strtotime($from . ' +60 days')); $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $n += (int) ($perDay[(int) date('N', strtotime($d))] ?? 0);
        }

        return $n;
    }

    private function pending(string $id): ?array
    {
        return $this->db->table('staff_leaves l')->select('l.*, u.name, t.code, t.paid')->join('users u', 'u.id = l.user_id')->join('leave_types t', 't.id = l.type_id')
            ->where(['l.id' => (int) $id, 'l.school_id' => $this->school['id'], 'l.status' => 'pending'])->get()->getRowArray();
    }

    public function approve(string $slug, string $id)
    {
        $l   = $this->pending($id);
        $pay = $this->pay();
        if (! $l) {
            return $this->err('This request is not waiting any more.');
        }
        if ((int) $l['user_id'] === (int) $this->me['id']) {
            return $this->err('You can’t approve your own leave. Someone else with this permission has to.');
        }
        $type = (int) ($this->request->getPost('type_id') ?: $l['type_id']);
        $t    = array_column($pay->leaveTypes(false), null, 'id')[$type] ?? null;
        if (! $t) {
            return $this->err('Choose the leave type.');
        }
        if ($t['paid']) {
            $b = $pay->leaveBalances([(int) $l['user_id']])[(int) $l['user_id']][$type]['balance'] ?? 0;
            if ($l['days'] > $b && $this->request->getPost('allow_over') !== '1') {
                return $this->json(['error' => $l['name'] . ' has only ' . (float) $b . ' day(s) of ' . $t['code'] . ' left; this is ' . (float) $l['days'] . '. Approve as Leave Without Pay, or tick “Allow beyond balance”.', 'over' => true]);
            }
        }
        $clash = $this->db->table('staff_leaves')->where(['school_id' => $this->school['id'], 'user_id' => $l['user_id'], 'status' => 'approved'])->where('from_date <=', $l['to_date'])->where('to_date >=', $l['from_date'])->countAllResults();
        if ($clash) {
            return $this->err($l['name'] . ' already has approved leave on some of these dates.');
        }
        $this->db->transStart();
        $this->db->table('staff_leaves')->where('id', $l['id'])->update(['status' => 'approved', 'type_id' => $type, 'decided_by' => $this->me['id'], 'decided_at' => date('Y-m-d H:i:s'),
            'decision_note' => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null]);
        $pay->leaveEffects((int) $l['id'], (int) $this->me['id']);
        $this->db->transComplete();

        $this->pushLeave((int) $l['user_id'], 'Leave approved', $t['code'] . ' · ' . (float) $l['days'] . ' day(s) from ' . date('d M', strtotime($l['from_date'])));

        return $this->ok('Leave approved: ' . $l['name'] . ' · ' . $t['code'] . ' · ' . (float) $l['days'] . ' day(s) from ' . date('d-m-Y', strtotime($l['from_date'])) . ($type !== (int) $l['type_id'] ? ' (applied as ' . $l['code'] . ')' : '') . ' – marked in staff attendance and Leave & Substitutes');
    }

    public function reject(string $slug, string $id)
    {
        $l    = $this->pending($id);
        $note = mb_substr(trim((string) $this->request->getPost('note')), 0, 255);
        if (! $l) {
            return $this->err('This request is not waiting any more.');
        }
        if ((int) $l['user_id'] === (int) $this->me['id']) {
            return $this->err('You can’t decide on your own leave.');
        }
        if ($note === '') {
            return $this->err('Write the reason – the staff member will see it.');
        }
        $this->db->table('staff_leaves')->where('id', $l['id'])->update(['status' => 'rejected', 'decided_by' => $this->me['id'], 'decided_at' => date('Y-m-d H:i:s'), 'decision_note' => $note]);

        $this->pushLeave((int) $l['user_id'], 'Leave not approved', $l['code'] . ' from ' . date('d M', strtotime($l['from_date'])) . ' – ' . $note);

        return $this->ok('Leave rejected: ' . $l['name'] . ' · ' . $l['code'] . ' from ' . date('d-m-Y', strtotime($l['from_date'])));
    }

    /** Tell the staff member on their phone (if Firebase is set up and they use the app) */
    private function pushLeave(int $userId, string $title, string $body): void
    {
        try {
            $p = new \App\Libraries\Push($this->db, (int) $this->school['id']);
            $p->toUsers([$userId], $title, $body, ['type' => 'leave'], 'leave') && \App\Libraries\Push::process($this->db, (int) $this->school['id'], 3);
        } catch (\Throwable $e) {
            log_message('error', 'Leave push: ' . $e->getMessage());
        }
    }
}
