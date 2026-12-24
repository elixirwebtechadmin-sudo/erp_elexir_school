<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;

/**
 * Subscription billing for schools.
 *
 * Each school's session runs 12 months from its start month (e.g. April → March).
 * The session is split by the school's billing cycle:
 *   monthly = 12 receipts, quarterly = 4, half-yearly = 2, yearly = 1.
 * A receipt is created on the first day of each cycle. If a school joins
 * mid-cycle, or its start month / cycle changes, a pro-rata receipt covers
 * only the months in between, so no month is billed twice or skipped.
 *
 *   amount = yearly price × months ÷ 12 × (1 + cycle adjustment %),  then 18% GST
 *   yearly price = package price (fixed) or rate × students (per student, with a minimum)
 */
class Billing
{
    public const GST      = 0.18;
    public const DUE_DAYS = 15;
    public const CYCLES   = [
        'monthly'     => ['months' => 1, 'label' => 'Monthly', 'per' => 'month'],
        'quarterly'   => ['months' => 3, 'label' => 'Quarterly', 'per' => 'quarter'],
        'half_yearly' => ['months' => 6, 'label' => 'Half-yearly', 'per' => 'half-year'],
        'yearly'      => ['months' => 12, 'label' => 'Yearly', 'per' => 'year'],
    ];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /* ------------------------------------------------------------------ dates */

    public static function date(string|DateTimeImmutable $d): DateTimeImmutable
    {
        return $d instanceof DateTimeImmutable ? $d->setTime(0, 0) : new DateTimeImmutable(substr($d, 0, 10));
    }

    public static function firstOfMonth(int $year, int $month): DateTimeImmutable
    {
        return (new DateTimeImmutable())->setDate($year, $month, 1)->setTime(0, 0);
    }

    public static function addMonths(DateTimeImmutable $d, int $n): DateTimeImmutable
    {
        return self::firstOfMonth((int) $d->format('Y'), (int) $d->format('n'))->modify(($n >= 0 ? '+' : '') . $n . ' months');
    }

    /** $n months after $d on day $day of that month (clamped to the month's length: 31 → 28/30) */
    public static function addMonthsOnDay(DateTimeImmutable $d, int $n, int $day): DateTimeImmutable
    {
        $m = self::addMonths($d, $n);

        return $m->setDate((int) $m->format('Y'), (int) $m->format('n'), min($day, (int) $m->format('t')));
    }

    public static function monthsBetween(DateTimeImmutable $start, DateTimeImmutable $end): int
    {
        return ((int) $end->format('Y') - (int) $start->format('Y')) * 12 + (int) $end->format('n') - (int) $start->format('n') + 1;
    }

    /** '2026-2027' → '26-27' */
    public static function sessionShort(string $label): string
    {
        return substr($label, 2, 2) . '-' . substr($label, 7, 2);
    }

    /* --------------------------------------------------------------- lookups */

    public function sessions(): array
    {
        return $this->db->table('academic_sessions')->orderBy('start_year')->get()->getResultArray();
    }

    public function package(int $id): ?array
    {
        $pkg = $this->db->table('packages')->where('id', $id)->get()->getRowArray();
        if (! $pkg) {
            return null;
        }
        $pkg['cycles'] = [];
        foreach ($this->db->table('package_cycles')->where('package_id', $id)->get()->getResultArray() as $c) {
            $pkg['cycles'][$c['billing_cycle']] = $c;
        }

        return $pkg;
    }

    public function studentsFor(array $school, int $sessionId): int
    {
        if ($school['student_basis'] === 'enrolled') {
            $n = $this->db->table('student_enrollments')
                ->where(['school_id' => $school['id'], 'session_id' => $sessionId])
                ->whereIn('status', ['Studying', 'Promoted', 'Detained'])
                ->countAllResults();
            if ($n > 0) {
                return $n;
            }
        }

        return (int) $school['contracted_students'];
    }

    /* ----------------------------------------------------------- calculation */

    /**
     * How much one period costs for a school.
     *
     * @param array{start: DateTimeImmutable, end: DateTimeImmutable, kind: string} $period
     */
    public function calc(array $school, array $session, array $period, ?array $pkg = null): array
    {
        $pkg ??= $this->package((int) $school['package_id']);
        $cycle    = $school['billing_cycle'] ?: 'yearly';
        $months   = (int) ($period['months'] ?? 0) ?: self::monthsBetween($period['start'], $period['end']);
        $perStd   = $pkg['pricing_type'] === 'per_student';
        $students = $this->studentsFor($school, (int) $session['id']);
        $billed   = $perStd ? max($students, (int) $pkg['min_students']) : 0;
        $annual   = $perStd ? (float) $pkg['rate_per_student'] * $billed : (float) $pkg['annual_price'];
        $adj      = $period['kind'] === 'Adjustment' ? 0.0 : (float) ($pkg['cycles'][$cycle]['adjust_pct'] ?? 0);
        $amount   = round($annual * $months / 12 * (1 + $adj / 100));
        $gst      = self::gstFor($school);
        $tax      = round($amount * $gst / 100);

        return [
            'package_id' => (int) $pkg['id'], 'package' => $pkg['name'], 'pricing_type' => $pkg['pricing_type'],
            'cycle'      => $cycle, 'months' => $months, 'students' => $students, 'billed' => $billed,
            'rate'       => (float) $pkg['rate_per_student'], 'annual' => $annual, 'adjust_pct' => $adj,
            'amount'     => $amount, 'gst_pct' => $gst, 'tax' => $tax, 'total' => $amount + $tax,
        ];
    }

    /** GST % for a school's bills: its own rate (0 = without GST) or the company default */
    public static function gstFor(array $school): float
    {
        return isset($school['gst_pct']) && $school['gst_pct'] !== null && $school['gst_pct'] !== '' ? (float) $school['gst_pct'] : (float) Company::get()['gst_pct'];
    }

    /** '18%' / 'Without GST' */
    public static function gstLabel(float $pct): string
    {
        return $pct > 0 ? 'GST ' . rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.') . '%' : 'Without GST';
    }

    /** Price per cycle for any package/cycle/student count (used by forms and the calculator). */
    public function quote(int $packageId, string $cycle, int $students, ?float $gst = null): array
    {
        $pkg    = $this->package($packageId);
        $months = self::CYCLES[$cycle]['months'];
        $school = ['id' => 0, 'package_id' => $packageId, 'billing_cycle' => $cycle, 'student_basis' => 'contract', 'contracted_students' => $students, 'gst_pct' => $gst];
        $start  = self::firstOfMonth(2000, 1);
        $c      = $this->calc($school, ['id' => 0], ['start' => $start, 'end' => self::addMonths($start, $months)->modify('-1 day'), 'kind' => 'x'], $pkg);
        $c['allowed'] = (bool) ($pkg['cycles'][$cycle]['allowed'] ?? 1);

        return $c;
    }

    /* ------------------------------------------------------------ simulation */

    /**
     * The billing periods a school would get, from where its receipts stop, up to $upTo.
     */
    public function simulate(array $school, DateTimeImmutable $upTo, int $max = 0, ?string $lastEnd = null): array
    {
        $lastEnd ??= $this->db->table('subscription_receipts')->selectMax('period_end')->where('school_id', $school['id'])->get()->getRow()->period_end;

        $out       = [];
        $joined    = self::date($school['joined_on']);
        $joinStart = self::firstOfMonth((int) $joined->format('Y'), (int) $joined->format('n'));
        $cursor    = $lastEnd ? self::date($lastEnd)->modify('+1 day') : $joinStart;
        $hadAny    = (bool) $lastEnd;
        $cm        = self::CYCLES[$school['billing_cycle']]['months'] ?? 12;
        $label     = self::CYCLES[$school['billing_cycle']]['label'] ?? 'Yearly';
        $sm        = (int) $school['session_start_month'];

        // Full cycles from the start date (not tied to the session); each receipt belongs to the session it starts in
        if (($school['bill_from'] ?? 'session') === 'start') {
            // exact dates: joined 24 Dec 2026 → yearly 24 Dec 2026 – 23 Dec 2027, then 24 Dec 2027 …
            $cursor = $lastEnd ? self::date($lastEnd)->modify('+1 day') : $joined;
            $day    = (int) $cursor->format('j');   // after paid bills: carry on from where they end
            $sessions = $this->sessions();
            while ($cursor <= $upTo) {
                $sess = null;
                foreach ($sessions as $s) {
                    $ns = self::firstOfMonth((int) $s['start_year'], $sm);
                    if ($cursor >= $ns && $cursor <= self::addMonths($ns, 12)->modify('-1 day')) {
                        $sess = $s;
                        break;
                    }
                }
                if (! $sess) {
                    break;   // no academic session for this date yet
                }
                $next  = self::addMonthsOnDay($cursor, $cm, $day);
                $out[] = ['session' => $sess, 'start' => $cursor, 'end' => $next->modify('-1 day'), 'months' => $cm, 'kind' => $cm === 12 ? 'Annual' : $label];
                $cursor = $next;
                if ($max && count($out) >= $max) {
                    break;
                }
            }

            return $out;
        }

        foreach ($this->sessions() as $s) {
            $nomStart = self::firstOfMonth((int) $s['start_year'], $sm);
            $nomEnd   = self::addMonths($nomStart, 12)->modify('-1 day');
            if ($nomEnd < $joinStart || $nomEnd < $cursor) {
                continue;
            }
            if ($cursor < $nomStart) {
                if ($hadAny) {
                    if ($cursor > $upTo) {
                        return $out;
                    }
                    $out[] = ['session' => $s, 'start' => $cursor, 'end' => $nomStart->modify('-1 day'), 'kind' => 'Adjustment'];
                    if ($max && count($out) >= $max) {
                        return $out;
                    }
                }
                $cursor = $nomStart;
            }
            for ($k = 0; $k < 12; $k += $cm) {
                $cs = self::addMonths($nomStart, $k);
                $ce = self::addMonths($nomStart, $k + $cm)->modify('-1 day');
                if ($ce < $cursor) {
                    continue;
                }
                $st = $cs < $cursor ? $cursor : $cs;
                if ($st > $upTo) {
                    return $out;
                }
                $months = self::monthsBetween($st, $ce);
                $out[]  = ['session' => $s, 'start' => $st, 'end' => $ce, 'kind' => $months === $cm ? ($cm === 12 ? 'Annual' : $label) : 'Pro-rata'];
                $cursor = $ce->modify('+1 day');
                $hadAny = true;
                if ($max && count($out) >= $max) {
                    return $out;
                }
            }
        }

        return $out;
    }

    /** The next few receipts a school will get (for the school page and forms). */
    public function preview(array $school, int $count = 3): array
    {
        $far = (new DateTimeImmutable('today'))->modify('+4 years');
        $out = [];
        foreach ($this->simulate($school, $far, $count) as $p) {
            $c     = $this->calc($school, $p['session'], $p);
            $out[] = ['session' => $p['session']['label'], 'start' => $p['start']->format('Y-m-d'), 'end' => $p['end']->format('Y-m-d'), 'kind' => $p['kind']] + $c;
        }

        return $out;
    }

    /* ------------------------------------------------------------ generation */

    protected function nextReceiptNo(array $session): string
    {
        $prefix = 'EWT/' . self::sessionShort($session['label']) . '/';
        $last   = $this->db->table('subscription_receipts')->select('receipt_no')->like('receipt_no', $prefix, 'after')
            ->orderBy('receipt_no', 'DESC')->limit(1)->get()->getRow();
        $seq = $last ? (int) substr($last->receipt_no, strlen($prefix)) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** The database row of a receipt for one billing period */
    protected function receiptRow(array $school, array $p, array $c, string $no): array
    {
        $per = $c['pricing_type'] === 'per_student';

        return [
            'receipt_no'       => $no,
            'school_id'        => $school['id'],
            'session_id'       => $p['session']['id'],
            'package_id'       => $c['package_id'],
            'billing_cycle'    => $c['cycle'],
            'period_start'     => $p['start']->format('Y-m-d'),
            'period_end'       => $p['end']->format('Y-m-d'),
            'months'           => $c['months'],
            'kind'             => $p['kind'],
            'students_counted' => $per ? $c['students'] : null,
            'students_billed'  => $per ? $c['billed'] : null,
            'rate_per_student' => $per ? $c['rate'] : null,
            'annual_price'     => $c['annual'],
            'adjust_pct'       => $c['adjust_pct'],
            'amount'           => $c['amount'],
            'gst_pct'          => $c['gst_pct'],
            'tax'              => $c['tax'],
            'total'            => $c['total'],
            'issued_on'        => $p['start']->format('Y-m-d'),
            'due_on'           => $p['start']->modify('+' . self::DUE_DAYS . ' days')->format('Y-m-d'),
        ];
    }

    /**
     * Create every receipt that is due up to $upTo for all active schools.
     * Safe to run many times (daily cron: php spark receipts:generate).
     *
     * @return list<array> the receipts created
     */
    public function generate(?DateTimeImmutable $upTo = null, ?int $schoolId = null): array
    {
        $upTo ??= new DateTimeImmutable('today');
        $builder = $this->db->table('schools')->where('status', 'Active');
        if ($schoolId) {
            $builder->where('id', $schoolId);
        }
        $created = [];
        foreach ($builder->get()->getResultArray() as $school) {
            $pkg = $this->package((int) $school['package_id']);
            foreach ($this->simulate($school, $upTo) as $p) {
                $c   = $this->calc($school, $p['session'], $p, $pkg);
                $row = $this->receiptRow($school, $p, $c, $this->nextReceiptNo($p['session']));
                $this->db->table('subscription_receipts')->insert($row);
                $row['id'] = $this->db->insertID();
                $created[] = $row;
            }
        }

        return $created;
    }

    /**
     * Bring a school's UNPAID receipts in line with its current package, students and billing cycle.
     *  - same billing cycle: each unpaid receipt keeps its number, period and due date; amount, tax and total are re-calculated
     *  - billing cycle changed: the unpaid receipts are replaced by receipts of the new cycle, from where the paid ones end up to
     *    today (receipt numbers of the same session are reused in order, so there are no gaps)
     * Paid receipts never change.
     *
     * @param bool $dry true = only work out the changes (preview)
     * @return list<array{action:string, receipt_no:string, period:string, cycle:string, old:?float, new:?float}>
     */
    public function reprice(int $schoolId, bool $dry = false, string $why = ''): array
    {
        $school = $this->db->table('schools')->where('id', $schoolId)->get()->getRowArray();
        if (! $school) {
            return [];
        }
        $pkg    = $this->package((int) $school['package_id']);
        $unpaid = $this->db->table('subscription_receipts r')->select('r.*, a.label')->join('academic_sessions a', 'a.id = r.session_id')
            ->where('r.school_id', $schoolId)->where('r.paid_on', null)->orderBy('r.period_start')->get()->getResultArray();
        if (! $unpaid) {
            return [];
        }
        $cycleLabel = static fn ($c) => self::CYCLES[$c]['label'] ?? $c;
        $oldPkgName = fn ($id) => $this->db->table('packages')->select('name')->where('id', $id)->get()->getRow()->name ?? '';
        $out        = [];

        /* ---- cycle or billing periods changed: replace the unpaid receipts with the new periods ---- */
        $paidEnd = $this->db->table('subscription_receipts')->selectMax('period_end')->where('school_id', $schoolId)->where('paid_on IS NOT NULL')->get()->getRow()->period_end;
        $upTo    = max(new DateTimeImmutable('today'), self::date(max(array_column($unpaid, 'period_start'))));
        $periods = $this->simulate($school, $upTo, 0, $paidEnd ?? ''); // '' = nothing paid yet: start from joining
        $same    = array_map(static fn ($p) => $p['start']->format('Y-m-d') . $p['end']->format('Y-m-d'), $periods) === array_map(static fn ($r) => $r['period_start'] . $r['period_end'], $unpaid);
        if (! $same || array_filter($unpaid, static fn ($r) => $r['billing_cycle'] !== $school['billing_cycle'])) {
            // keep numbers: the old ones of the same session, in order
            $free = [];
            foreach ($unpaid as $r) {
                $free[(int) $r['session_id']][] = $r['receipt_no'];
                $out[] = ['action' => 'removed', 'receipt_no' => $r['receipt_no'], 'period' => $r['period_start'] . ' – ' . $r['period_end'], 'cycle' => $cycleLabel($r['billing_cycle']), 'old' => (float) $r['total'], 'new' => null];
            }
            $new = [];
            foreach ($periods as $p) {
                $c     = $this->calc($school, $p['session'], $p, $pkg);
                $no    = array_shift($free[(int) $p['session']['id']]) ?? null;
                $new[] = [$p, $c, $no];
                $out[] = ['action' => 'added', 'receipt_no' => $no ?? '(new number)', 'period' => $p['start']->format('Y-m-d') . ' – ' . $p['end']->format('Y-m-d'), 'cycle' => $cycleLabel($c['cycle']) . ($p['kind'] === 'Pro-rata' ? ' (pro-rata)' : ''), 'old' => null, 'new' => (float) $c['total']];
            }
            if ($dry) {
                return $out;
            }
            $note = mb_substr('Billing changed' . ($why !== '' ? ' (' . $why . ')' : '') . ': replaced unpaid ' . implode(', ', array_map(static fn ($r) => $r['receipt_no'] . ' ' . $cycleLabel($r['billing_cycle']) . ' ₹' . number_format((float) $r['total']), $unpaid)), 0, 255);
            $this->db->transStart();
            $this->db->table('subscription_receipts')->whereIn('id', array_column($unpaid, 'id'))->where('paid_on', null)->delete();
            foreach ($new as [$p, $c, $no]) {
                $row = $this->receiptRow($school, $p, $c, $no ?? $this->nextReceiptNo($p['session'])) + ['revised_at' => date('Y-m-d H:i:s'), 'revision_note' => $note];
                $this->db->table('subscription_receipts')->insert($row);
            }
            $this->db->transComplete();

            return $out;
        }

        /* ---- same cycle: re-calculate each unpaid receipt in place ---- */
        foreach ($unpaid as $r) {
            $period = ['start' => self::date($r['period_start']), 'end' => self::date($r['period_end']), 'kind' => $r['kind'], 'months' => (int) $r['months']];
            $c      = $this->calc($school, ['id' => (int) $r['session_id'], 'label' => $r['label']], $period, $pkg);
            if ((float) $c['total'] === (float) $r['total'] && (int) $c['package_id'] === (int) $r['package_id']) {
                continue;
            }
            $per   = $c['pricing_type'] === 'per_student';
            $out[] = ['action' => 'repriced', 'receipt_no' => $r['receipt_no'], 'period' => $r['period_start'] . ' – ' . $r['period_end'], 'cycle' => $cycleLabel($r['billing_cycle']), 'old' => (float) $r['total'], 'new' => (float) $c['total']];
            if ($dry) {
                continue;
            }
            $this->db->table('subscription_receipts')->where('id', $r['id'])->where('paid_on', null)->update([
                'package_id' => $c['package_id'], 'students_counted' => $per ? $c['students'] : null, 'students_billed' => $per ? $c['billed'] : null,
                'rate_per_student' => $per ? $c['rate'] : null, 'annual_price' => $c['annual'], 'adjust_pct' => $c['adjust_pct'],
                'amount' => $c['amount'], 'gst_pct' => $c['gst_pct'], 'tax' => $c['tax'], 'total' => $c['total'], 'revised_at' => date('Y-m-d H:i:s'),
                'revision_note' => mb_substr('Re-priced' . ($why !== '' ? ' (' . $why . ')' : '') . ': ' . $oldPkgName($r['package_id']) . ' ₹' . number_format((float) $r['total']) . ' → ' . $c['package'] . ' ₹' . number_format($c['total']), 0, 255),
            ]);
        }

        return $out;
    }

    /** One line per change, for messages and the school history */
    public static function describe(array $rows): string
    {
        return implode(', ', array_map(static fn ($r) => match ($r['action']) {
            'removed' => $r['receipt_no'] . ' (' . $r['cycle'] . ' ₹' . number_format((float) $r['old']) . ') replaced',
            'added'   => $r['receipt_no'] . ' ' . $r['cycle'] . ' ' . $r['period'] . ' ₹' . number_format((float) $r['new']),
            default   => $r['receipt_no'] . ' ₹' . number_format((float) $r['old']) . ' → ₹' . number_format((float) $r['new']),
        }, $rows));
    }

    /** Next receipt for every active school within $days (overview "upcoming" list). */
    public function upcoming(int $days = 60): array
    {
        $today = new DateTimeImmutable('today');
        $lim   = $today->modify('+' . $days . ' days');
        $out   = [];
        foreach ($this->db->table('schools')->where('status', 'Active')->get()->getResultArray() as $school) {
            foreach ($this->simulate($school, $lim, 400) as $p) {
                if ($p['start'] > $today) {
                    $c     = $this->calc($school, $p['session'], $p);
                    $out[] = ['school' => $school, 'start' => $p['start']->format('Y-m-d'), 'end' => $p['end']->format('Y-m-d'), 'kind' => $p['kind'], 'total' => $c['total'], 'cycle' => $c['cycle']];
                    break;
                }
            }
        }
        usort($out, static fn ($a, $b) => strcmp($a['start'], $b['start']));

        return $out;
    }

    public static function status(array $r): string
    {
        if (! empty($r['paid_on'])) {
            return 'Paid';
        }

        return date('Y-m-d') > $r['due_on'] ? 'Overdue' : 'Due';
    }
}
