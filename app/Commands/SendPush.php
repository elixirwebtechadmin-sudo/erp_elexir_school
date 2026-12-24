<?php

namespace App\Commands;

use App\Libraries\Push;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Sends queued push notifications (mobile app, Firebase).
 *
 * Cron (every minute):
 *   * * * * * cd /path/to/app && php spark push:send >> writable/logs/push.log 2>&1
 */
class SendPush extends BaseCommand
{
    protected $group       = 'App';
    protected $name        = 'push:send';
    protected $description = 'Send queued push notifications to the mobile app (Firebase).';

    public function run(array $params)
    {
        $db = db_connect();
        // stuck for a day: give up; old rows: clean up after 60 days
        $db->table('push_queue')->where('status', 'queued')->where('created_at <', date('Y-m-d H:i:s', strtotime('-1 day')))->update(['status' => 'failed', 'error' => 'Not sent within a day']);
        $db->table('push_queue')->where('created_at <', date('Y-m-d H:i:s', strtotime('-60 days')))->delete();
        $r = Push::process($db, null, 50, 5000);
        CLI::write(date('Y-m-d H:i:s') . ' push: ' . $r['sent'] . ' sent, ' . $r['failed'] . ' failed');
    }
}
