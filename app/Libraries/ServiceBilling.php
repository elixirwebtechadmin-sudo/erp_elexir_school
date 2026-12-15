<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Extra services billed to schools: domain, hosting renewal, page design, AMC… (Super admin → Extra Services).
 * One-time bills with any lines, or subscriptions that bill themselves every month / quarter / half-year / year.
 * Bill numbers follow the Indian financial year: EWT/SV/2627/0001.
 */
class ServiceBilling
{
    public const DUE_DAYS = 15;
    public const CYCLES   = ['monthly' => [1, 'Monthly', 'month'], 'quarterly' => [3, 'Quarterly', 'quarter'], 'half_yearly' => [6, 'Half-yearly', 'half-year'], 'yearly' => [12, 'Yearly', 'year']];
    public const MODES    = ['UPI', 'NEFT', 'Net banking', 'Cheque', 'Cash', 'Card'];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function status(array $b): string
    {
        return match (true) {
            ! empty($b['cancelled_at']) => 'Cancelled',
            ! empty($b['paid_on'])      => 'Paid',
            $b['due_on'] < date('Y-m-d') => 'Overdue',
            default                      => 'Due',
        };
    }

    /** SQL for the same status (alias b) */
    public const STATUS_SQL = "CASE WHEN b.cancelled_at IS NOT NULL THEN 'Cancelled' WHEN b.paid_on IS NOT NULL THEN 'Paid' WHEN b.due_on < CURDATE() THEN 'Overdue' ELSE 'Due' END";

    /** Financial year of a date: 2026-12-15 → 2627 */
    public static function fy(string $date): string
    {
        $y = (int) substr($date, 0, 4);
        $y = (int) substr($date, 5, 2) >= 4 ? $y : $y - 1;

        return substr((string) $y, 2) . substr((string) ($y + 1), 2);
    }

    /** End of a billing period that starts on $start: 2026-04-15 + yearly → 2027-04-14 */
    public static function periodEnd(string $start, string $cycle): string
    {
        return date('Y-m-d', strtotime(self::addMonths($start, self::CYCLES[$cycle][0]) . ' -1 day'));
    }

    /** Add months keeping the day where possible (31 Jan + 1 month → 28/29 Feb) */
    public static function addMonths(string $date, int $n): string
    {
        $d = new \DateTimeImmutable($date);
        $day = (int) $d->format('j');
        $first = $d->modify('first day of this month')->modify('+' . $n . ' months');

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), min($day, (int) $first->format('t')))->format('Y-m-d');
    }

    protected function nextNo(string $issued): string
    {
        $prefix = 'EWT/SV/' . self::fy($issued) . '/';
        $last   = $this->db->query('SELECT bill_no FROM service_bills WHERE bill_no LIKE ? ORDER BY bill_no DESC LIMIT 1 FOR UPDATE', [$prefix . '%'])->getRow();

        return $prefix . str_pad((string) ($last ? (int) substr($last->bill_no, strlen($prefix)) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Work out the money for lines: each line [description, qty, rate, gst_pct, item_id?, period_start?, period_end?].
     * The discount (an amount) is shared across lines in proportion, before GST.
     */
    public static function totals(array $lines, float $discount = 0): array
    {
        $sub = 0.0;
        foreach ($lines as &$l) {
            $l['qty']    = round((float) $l['qty'], 2);
            $l['rate']   = round((float) $l['rate'], 2);
            $l['amount'] = round($l['qty'] * $l['rate'], 2);
            $sub += $l['amount'];
        }
        unset($l);
        $discount = round(min(max(0, $discount), $sub), 2);
        $tax = 0.0;
        foreach ($lines as &$l) {
            $taxable  = $sub > 0 ? $l['amount'] - $discount * $l['amount'] / $sub : 0;
            $l['tax'] = round($taxable * (float) $l['gst_pct'] / 100, 2);
            $tax += $l['tax'];
        }
        unset($l);

        return ['lines' => $lines, 'subtotal' => round($sub, 2), 'discount' => $discount, 'tax' => round($tax, 2), 'total' => round($sub - $discount + $tax, 2)];
    }

    /**
     * Create one bill. $b: school_id, issued_on, due_on?, discount?, notes?, subscription_id?, period_start?, period_end?, created_by?
     */
    public function create(array $b, array $lines): array
    {
        if (! $lines) {
            throw new RuntimeException('Add at least one line to the bill.');
        }
        $t = self::totals($lines, (float) ($b['discount'] ?? 0));
        if ($t['total'] <= 0) {
            throw new RuntimeException('The bill total must be more than zero.');
        }
        $this->db->transException(true)->transStart();
        $row = ['bill_no' => $this->nextNo($b['issued_on']), 'school_id' => (int) $b['school_id'], 'subscription_id' => $b['subscription_id'] ?? null,
            'period_start' => $b['period_start'] ?? null, 'period_end' => $b['period_end'] ?? null, 'issued_on' => $b['issued_on'],
            'due_on' => $b['due_on'] ?? date('Y-m-d', strtotime($b['issued_on'] . ' +' . self::DUE_DAYS . ' days')),
            'subtotal' => $t['subtotal'], 'discount' => $t['discount'], 'tax' => $t['tax'], 'total' => $t['total'], 'notes' => $b['notes'] ?? null, 'created_by' => $b['created_by'] ?? null];
        $this->db->table('service_bills')->insert($row);
        $row['id'] = (int) $this->db->insertID();
        foreach ($t['lines'] as $l) {
            $this->db->table('service_bill_lines')->insert(['bill_id' => $row['id'], 'item_id' => $l['item_id'] ?? null, 'description' => mb_substr($l['description'], 0, 150),
                'period_start' => $l['period_start'] ?? null, 'period_end' => $l['period_end'] ?? null, 'qty' => $l['qty'], 'rate' => $l['rate'], 'amount' => $l['amount'],
                'gst_pct' => $l['gst_pct'], 'tax' => $l['tax']]);
        }
        $this->db->transComplete();
        $this->db->transException(false);

        return $row;
    }

    /** The bill for one period of a subscription */
    protected function billPeriod(array $s, string $start, ?int $by): array
    {
        $end = self::periodEnd($start, $s['cycle']);

        return $this->create(['school_id' => $s['school_id'], 'issued_on' => min($start, date('Y-m-d')), 'subscription_id' => $s['id'], 'period_start' => $start, 'period_end' => $end, 'created_by' => $by,
            'notes' => $s['notes'] ?: null], [['description' => $s['description'], 'qty' => $s['qty'], 'rate' => $s['rate'], 'gst_pct' => $s['gst_pct'], 'item_id' => $s['item_id'],
            'period_start' => $start, 'period_end' => $end]]);
    }

    /**
     * Bill every subscription period that has started (up to $upTo, default today), for active schools.
     * Catches up missed periods. Safe to run many times: one bill per subscription period.
     */
    public function generate(?string $upTo = null, ?int $subscriptionId = null, ?int $by = null): array
    {
        $upTo ??= date('Y-m-d');
        $q = $this->db->table('service_subscriptions s')->select('s.*')->join('schools sc', 'sc.id = s.school_id')
            ->where('s.status', 'Active')->where('sc.status', 'Active')->where('s.next_bill_on <=', $upTo);
        $subscriptionId && $q->where('s.id', $subscriptionId);
        $made = [];
        foreach ($q->get()->getResultArray() as $s) {
            $next = $s['next_bill_on'];
            for ($i = 0; $i < 36 && $next <= $upTo && (! $s['end_on'] || $next <= $s['end_on']); $i++) {
                if (! $this->db->table('service_bills')->where(['subscription_id' => $s['id'], 'period_start' => $next])->countAllResults()) {
                    $made[] = $this->billPeriod($s, $next, $by);
                }
                $next = self::addMonths($next, self::CYCLES[$s['cycle']][0]);
            }
            $upd = ['next_bill_on' => $next];
            $s['end_on'] && $next > $s['end_on'] && $upd['status'] = 'Ended';
            $this->db->table('service_subscriptions')->where('id', $s['id'])->update($upd);
        }

        return $made;
    }

    /** Subscription bills coming up in the next $days days */
    public function upcoming(int $days = 30): array
    {
        return $this->db->query('SELECT s.*, sc.name school FROM service_subscriptions s JOIN schools sc ON sc.id = s.school_id
            WHERE s.status = "Active" AND sc.status = "Active" AND s.next_bill_on BETWEEN CURDATE() AND ? AND (s.end_on IS NULL OR s.next_bill_on <= s.end_on) ORDER BY s.next_bill_on',
            [date('Y-m-d', strtotime('+' . $days . ' days'))])->getResultArray();
    }

    public static function cycleLabel(?string $c): string
    {
        return self::CYCLES[$c][1] ?? 'One-time';
    }

    /** Amount of one period of a subscription, with GST */
    public static function periodTotal(array $s): float
    {
        return self::totals([['description' => '', 'qty' => $s['qty'], 'rate' => $s['rate'], 'gst_pct' => $s['gst_pct']]])['total'];
    }
}
