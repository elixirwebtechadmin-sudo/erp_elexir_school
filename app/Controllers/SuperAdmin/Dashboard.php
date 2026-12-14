<?php

namespace App\Controllers\SuperAdmin;

class Dashboard extends BaseSA
{
    /** Working out every school's next receipt is heavy with thousands of schools: cache it for 10 minutes */
    protected function upcomingCached(): array
    {
        $rows = cache('sa_upcoming_receipts');
        if (! is_array($rows)) {
            $rows = array_slice($this->billing->upcoming(45), 0, 6);
            cache()->save('sa_upcoming_receipts', $rows, 600);
        }

        return $rows;
    }

    public function index()
    {
        $db      = $this->db;
        $session = $db->table('academic_sessions')->where('is_current', 1)->get()->getRowArray()
            ?? $db->table('academic_sessions')->orderBy('start_year', 'DESC')->get()->getRowArray();

        $schools = $db->table('schools')->select('status, COUNT(*) n, SUM(contracted_students) students')->groupBy('status')->get()->getResultArray();
        $byStatus = array_column($schools, null, 'status');

        $billed = $db->table('subscription_receipts')->select('SUM(total) total, SUM(IF(paid_on IS NULL, 0, total)) paid, SUM(IF(paid_on IS NULL AND due_on < CURDATE(), total, 0)) overdue, SUM(IF(paid_on IS NULL AND due_on < CURDATE(), 1, 0)) overdue_n')
            ->where('session_id', $session['id'] ?? 0)->get()->getRowArray();

        // Collected per month, last 6 months
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("first day of -{$i} months"))] = 0;
        }
        foreach ($db->query("SELECT DATE_FORMAT(paid_on, '%Y-%m') ym, SUM(total) t FROM subscription_receipts WHERE paid_on >= ? GROUP BY ym", [array_key_first($months) . '-01'])->getResultArray() as $r) {
            if (isset($months[$r['ym']])) {
                $months[$r['ym']] = (float) $r['t'];
            }
        }

        $leads = $db->table('leads')->select('stage, COUNT(*) n')->groupBy('stage');
        if (! is_super() && ! can('leads', 'delete')) {
            $leads->where('owner_id', $this->me['id']);
        }
        $leadStages = array_column($leads->get()->getResultArray(), 'n', 'stage');

        $recent = $db->table('schools s')->select('s.*, p.name package')->join('packages p', 'p.id = s.package_id')->orderBy('s.joined_on', 'DESC')->limit(5)->get()->getResultArray();
        $overdueList = $db->table('subscription_receipts r')->select('r.id, r.receipt_no, r.total, r.due_on, s.name school, s.city')
            ->join('schools s', 's.id = r.school_id')->where('r.paid_on', null)->where('r.due_on <', date('Y-m-d'))->orderBy('r.due_on')->limit(6)->get()->getResultArray();

        return $this->render('dashboard', [
            'title'       => 'Overview',
            'page'        => 'overview',
            'session'     => $session,
            'active'      => (int) ($byStatus['Active']['n'] ?? 0),
            'suspended'   => (int) ($byStatus['Suspended']['n'] ?? 0),
            'students'    => (int) $db->table('student_enrollments')->where('session_id', $session['id'] ?? 0)->countAllResults(),
            'contracted'  => (int) ($byStatus['Active']['students'] ?? 0),
            'billed'      => $billed,
            'months'      => $months,
            'leadStages'  => $leadStages,
            'upcoming'    => can('receipts') ? $this->upcomingCached() : [],
            'recent'      => $recent,
            'overdueList' => can('receipts') ? $overdueList : [],
        ]);
    }
}
