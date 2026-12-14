<?php

namespace App\Controllers\SuperAdmin;

use App\Libraries\ActivityLog;

class Activity extends BaseSA
{
    public function index()
    {
        if (! is_super()) {
            return redirect()->to(site_url('super-admin'))->with('error', 'Only a super admin can see the activity log.');
        }
        $scope = (string) $this->request->getGet('scope');           // '' all, 'team', or a school id
        $from  = $this->request->getGet('from') ?: date('Y-m-d', strtotime('-' . (ActivityLog::KEEP_DAYS - 1) . ' days'));
        $to    = $this->request->getGet('to') ?: date('Y-m-d');

        return $this->render('activity', [
            'title' => 'Activity log', 'page' => 'activity', 'scope' => $scope, 'from' => $from, 'to' => $to,
            'schools' => $this->db->table('schools')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'oldest'  => $this->db->table('activity_logs')->selectMin('created_at')->get()->getRow()->created_at,
        ]);
    }

    /** JSON / CSV, server-side */
    public function list()
    {
        if (! is_super()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Super admin only']);
        }
        $g    = $this->request->getGet();
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['from'] ?? '') ? $g['from'] : date('Y-m-d', strtotime('-29 days'));
        $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $g['to'] ?? '') ? $g['to'] : date('Y-m-d');
        $b    = $this->db->table('activity_logs l')->select('l.*, s.name school, s.code')->join('schools s', 's.id = l.school_id', 'left')
            ->where('l.created_at >=', $from . ' 00:00:00')->where('l.created_at <=', $to . ' 23:59:59');
        $scope = (string) ($g['scope'] ?? '');
        if ($scope === 'team') {
            $b->where('l.school_id', null);
        } elseif (ctype_digit($scope)) {
            $b->where('l.school_id', (int) $scope);
        }

        return \App\Libraries\ServerTable::respond($b, [
            'search'   => ['l.user_name', 'l.action', 'l.details', 'l.role', 'l.ip'],
            'sort'     => ['created_at' => 'l.id', 'user_name' => 'l.user_name', 'action' => 'l.action'],
            'default'  => ['l.id', 'DESC'],
            'file'     => 'activity-log',
            'csv'      => ['When' => 'created_at', 'Who' => 'user_name', 'Role' => 'role', 'School' => fn ($r) => $r['school'] ?? 'Elexirweb team', 'Action' => 'action',
                'Details' => 'details', 'IP' => 'ip', 'Page' => fn ($r) => $r['method'] . ' ' . $r['path']],
        ]);
    }
}
