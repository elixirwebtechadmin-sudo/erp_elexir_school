<?php

namespace App\Commands;

use App\Libraries\ActivityLog;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Delete staff activity older than 30 days.
 *
 *   php spark logs:purge
 *
 * Cron (every day at 02:00):
 *   0 2 * * * cd /path/to/app && php spark logs:purge
 */
class PurgeActivityLog extends BaseCommand
{
    protected $group       = 'Maintenance';
    protected $name        = 'logs:purge';
    protected $description = 'Delete staff activity log entries older than 30 days.';

    public function run(array $params)
    {
        $n = ActivityLog::purge();
        cache()->save('activity_purged_on', date('Y-m-d'), DAY);
        CLI::write($n . ' activity log entr' . ($n === 1 ? 'y' : 'ies') . ' older than ' . ActivityLog::KEEP_DAYS . ' days deleted.', 'green');
    }
}
