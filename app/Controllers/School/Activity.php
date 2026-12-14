<?php

namespace App\Controllers\School;

use App\Libraries\ActivityLog;
use App\Libraries\ServerTable;

/** School Report → Activity Log: this school's staff only, last 30 days */
class Activity extends BaseSchool
{
    public function index(string $slug)
    {
        return $this->render('activity', ['title' => 'Activity log', 'page' => 'activity']);
    }

    public function list(string $slug)
    {
        $b = $this->db->table('activity_logs')->where('school_id', $this->school['id'])
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-' . ActivityLog::KEEP_DAYS . ' days')));

        return ServerTable::respond($b, [
            'search'  => ['user_name', 'action', 'details'],
            'sort'    => ['created_at' => 'id', 'user_name' => 'user_name', 'action' => 'action'],
            'default' => ['id', 'DESC'],
            'file'    => 'activity-' . strtolower($this->school['code']),
            'csv'     => ['When' => 'created_at', 'Who' => 'user_name', 'Role' => 'role', 'Action' => 'action', 'Details' => 'details', 'IP' => 'ip'],
        ]);
    }
}
