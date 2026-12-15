<?php

namespace App\Commands;

use App\Libraries\Billing;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DateTimeImmutable;

/**
 * Daily job: create every subscription receipt that is due.
 *
 *   php spark receipts:generate
 *   php spark receipts:generate --date 2027-04-01     (as if it were that day)
 *
 * Cron (every day at 06:00):
 *   0 6 * * * cd /path/to/app && php spark receipts:generate >> writable/logs/receipts.log 2>&1
 */
class GenerateReceipts extends BaseCommand
{
    protected $group       = 'Billing';
    protected $name        = 'receipts:generate';
    protected $description = 'Create subscription receipts that are due for all active schools.';
    protected $usage       = 'receipts:generate [--date YYYY-MM-DD]';
    protected $options     = ['--date' => 'Generate as of this date instead of today'];

    public function run(array $params)
    {
        $date = CLI::getOption('date');
        $upTo = $date ? new DateTimeImmutable($date) : new DateTimeImmutable('today');
        $rows = (new Billing())->generate($upTo);
        foreach ((new \App\Libraries\ServiceBilling())->generate($upTo->format('Y-m-d')) as $b) {
            CLI::write(sprintf('%s  school #%d  extra service %s → %s  ₹%s', $b['bill_no'], $b['school_id'], $b['period_start'], $b['period_end'], number_format($b['total'])));
        }

        if (! $rows) {
            CLI::write('No receipts due on ' . $upTo->format('d M Y') . '.', 'green');

            return;
        }
        foreach ($rows as $r) {
            CLI::write(sprintf('%s  school #%d  %s → %s  %s  ₹%s', $r['receipt_no'], $r['school_id'], $r['period_start'], $r['period_end'], $r['kind'], number_format($r['total'])));
        }
        CLI::write(count($rows) . ' receipt(s) created.', 'green');
        cache()->save('receipts_generated_on', date('Y-m-d'), DAY);
    }
}
