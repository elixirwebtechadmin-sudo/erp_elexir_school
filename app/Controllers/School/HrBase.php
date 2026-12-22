<?php

namespace App\Controllers\School;

use App\Libraries\Payroll;

/** Shared bits for the HR & Payroll pages */
abstract class HrBase extends BaseSchool
{
    private ?Payroll $pay = null;

    protected function pay(): Payroll
    {
        if (! $this->pay) {
            $this->pay = new Payroll($this->db, (int) $this->school['id'], (int) ($this->session['id'] ?? 0));
            $this->pay->seed();
        }

        return $this->pay;
    }

    protected function monthArg(?string $key = null): ?array
    {
        $p = $this->pay();

        return $p->month($key ?? (string) $this->request->getGetPost('month')) ?? $p->currentMonth();
    }

    protected function day(?string $d, ?string $default = null): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) && strtotime($d) ? $d : $default;
    }

    protected function money($v): float
    {
        return round(max(0, (float) str_replace(',', '', (string) $v)), 2);
    }

    /** Staff for pickers */
    protected function staffList(): array
    {
        return array_values(array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name'], 'code' => $s['employee_code'], 'designation' => $s['designation'], 'department' => $s['department']], $this->pay()->staff()));
    }

    protected function page(string $view, string $title, string $key, array $data = []): string
    {
        $p = $this->pay();

        return $this->render($view, $data + ['title' => $title, 'page' => $key, 'months' => $p->months(), 'month' => $this->monthArg(), 'staff' => $this->staffList(), 'paySettings' => $p->settings()]);
    }

    protected function ids(string $k = 'ids'): array
    {
        return array_values(array_filter(array_map('intval', (array) $this->request->getPost($k))));
    }

    protected function ok(string $msg, array $extra = [])
    {
        return $this->json(['ok' => true, 'message' => $msg] + $extra);
    }

    protected function err(string $msg)
    {
        return $this->json(['error' => $msg]);
    }

    /** Indian-style amount in words: "Twenty Three Thousand Four Hundred Rupees Only" */
    public static function words(float $n): string
    {
        $n = (int) round($n);
        if ($n === 0) {
            return 'Zero Rupees Only';
        }
        $a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $t = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $two = static fn (int $x) => $x < 20 ? $a[$x] : trim($t[intdiv($x, 10)] . ' ' . $a[$x % 10]);
        $out = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$d, $w]) {
            if ($n >= $d) {
                $q = intdiv($n, $d);
                $out[] = ($q >= 100 ? self::words($q) : $two($q)) . ' ' . $w;
                $n %= $d;
            }
        }
        $n && $out[] = $two($n);

        return trim(str_replace(' Rupees Only', '', implode(' ', $out))) . ' Rupees Only';
    }
}
