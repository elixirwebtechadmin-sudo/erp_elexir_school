<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Libraries\Payroll;

/** Teacher portal: my leave balance, apply for leave, my applications (cancel while waiting) */
class Leave extends BaseController
{
    private function ctx(): array
    {
        $db     = db_connect();
        $me     = session('school_user');
        $school = $db->table('schools')->where('id', $me['school_id'])->get()->getRowArray();
        $ses    = (new \App\Libraries\SchoolService($db))->currentSession((int) $school['id']);
        $pay    = new Payroll($db, (int) $school['id'], (int) ($ses['id'] ?? 0));
        $pay->seed();

        return [$db, $me, $school, $pay];
    }

    private function reply(array $r)
    {
        return $this->response->setJSON($r + ['csrf' => csrf_hash()]);
    }

    public function index(string $slug)
    {
        [$db, $me, $school, $pay] = $this->ctx();
        helper(['sa', 'url']);
        $rows = $db->table('staff_leaves l')->select('l.*, t.name type, t.code, t.color, d.name decided_name')->join('leave_types t', 't.id = l.type_id')->join('users d', 'd.id = l.decided_by', 'left')
            ->where(['l.school_id' => $school['id'], 'l.user_id' => $me['id'], 'l.session_id' => $pay->session])->orderBy('l.from_date', 'DESC')->get()->getResultArray();
        $pend = [];
        foreach ($rows as $r) {
            $r['status'] === 'pending' && $pend[(int) $r['type_id']] = ($pend[(int) $r['type_id']] ?? 0) + (float) $r['days'];
        }
        $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($school['brand_color'] ?? '')) ? $school['brand_color'] : '#7A4F00';

        return view('school/staff/leave', ['school' => $school, 'me' => $me, 'color' => $color, 'base' => site_url('s/' . $school['slug'] . '/staff'), 'types' => $pay->leaveTypes(),
            'bal' => $pay->leaveBalances([(int) $me['id']])[(int) $me['id']] ?? [], 'pend' => $pend, 'rows' => $rows]);
    }

    public function apply(string $slug)
    {
        [$db, $me, $school, $pay] = $this->ctx();
        $p    = $this->request->getPost();
        $type = array_column($pay->leaveTypes(), null, 'id')[(int) ($p['type_id'] ?? 0)] ?? null;
        $ok   = static fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) ? $d : null;
        $from = $ok($p['from_date'] ?? '');
        $to   = $ok($p['to_date'] ?? '') ?? $from;
        $why  = trim((string) ($p['reason'] ?? ''));
        if (! $type) {
            return $this->reply(['error' => 'Choose the leave type.']);
        }
        if (! $from || $to < $from) {
            return $this->reply(['error' => 'Check the from and to dates.']);
        }
        if ($from < date('Y-m-d', strtotime('-7 days'))) {
            return $this->reply(['error' => 'Leave more than a week back is entered by the office.']);
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > 90) {
            return $this->reply(['error' => 'One application can cover at most 90 days.']);
        }
        if ($why === '') {
            return $this->reply(['error' => 'Write the reason.']);
        }
        $half = ! empty($p['half_day']) && $from === $to;
        $days = $pay->leaveDays($from, $to, $half);
        if ($days <= 0) {
            return $this->reply(['error' => 'Those dates are Sundays or school holidays.']);
        }
        $clash = $db->table('staff_leaves')->where(['school_id' => $school['id'], 'user_id' => $me['id']])->whereIn('status', ['approved', 'pending'])->where('from_date <=', $to)->where('to_date >=', $from)->countAllResults();
        if ($clash) {
            return $this->reply(['error' => 'You already have leave (or an application) on some of these dates.']);
        }
        $doc = \App\Libraries\LeaveDocs::store($this->request->getFile('doc'), (int) $school['id']);
        if (is_string($doc)) {
            return $this->reply(['error' => $doc]);
        }
        if (! $doc && \App\Libraries\LeaveDocs::needed($type, $days)) {
            return $this->reply(['error' => 'Attach a document (PDF or photo, e.g. medical certificate) for ' . $type['name'] . ($type['doc_from'] > 1 ? ' of ' . $type['doc_from'] . ' days or more' : '') . '.']);
        }
        $over = 0;
        if ($type['paid']) {
            $b    = $pay->leaveBalances([(int) $me['id']])[(int) $me['id']][$type['id']]['balance'] ?? 0;
            $pend = (float) ($db->query('SELECT COALESCE(SUM(days), 0) d FROM staff_leaves WHERE school_id = ? AND user_id = ? AND type_id = ? AND status = "pending"', [$school['id'], $me['id'], $type['id']])->getRow()->d ?? 0);
            $over = $days > $b - $pend ? 1 : 0;
        }
        $db->table('staff_leaves')->insert(($doc ?? []) + ['school_id' => $school['id'], 'session_id' => $pay->session, 'user_id' => $me['id'], 'type_id' => $type['id'], 'from_date' => $from, 'to_date' => $to,
            'half_day' => $half ? 1 : 0, 'days' => $days, 'reason' => mb_substr($why, 0, 255), 'self_applied' => 1, 'over_balance' => $over, 'status' => 'pending', 'created_by' => $me['id']]);

        return $this->reply(['ok' => true, 'message' => 'Leave applied: ' . $type['code'] . ' · ' . $days . ' day(s) from ' . date('d-m-Y', strtotime($from)) . ' – waiting for approval' . ($over ? '. More than your balance – the office may approve part of it as leave without pay.' : '')]);
    }

    /** My own leave document */
    public function doc(string $slug, string $id)
    {
        [$db, $me, $school] = $this->ctx();

        return \App\Libraries\LeaveDocs::send($this->response, $db->table('staff_leaves')->where(['id' => (int) $id, 'school_id' => $school['id'], 'user_id' => $me['id']])->get()->getRowArray());
    }

    public function cancel(string $slug, string $id)
    {
        [$db, $me, $school, $pay] = $this->ctx();
        $l = $db->table('staff_leaves')->where(['id' => (int) $id, 'school_id' => $school['id'], 'user_id' => $me['id']])->get()->getRowArray();
        if (! $l || ! ($l['status'] === 'pending' || ($l['status'] === 'approved' && $l['from_date'] > date('Y-m-d')))) {
            return $this->reply(['error' => 'Only an application waiting for approval, or approved leave that hasn’t started, can be cancelled.']);
        }
        $db->table('staff_leaves')->where('id', $l['id'])->update(['status' => 'cancelled', 'cancelled_by' => $me['id'], 'cancelled_at' => date('Y-m-d H:i:s')]);
        $l['status'] === 'approved' && $pay->leaveUndo($l);

        return $this->reply(['ok' => true, 'message' => 'Leave application cancelled']);
    }
}
