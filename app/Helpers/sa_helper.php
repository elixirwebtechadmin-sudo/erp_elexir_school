<?php

/**
 * Super admin view helpers: permissions, icons, money, dates.
 */

use App\Libraries\Billing;

if (! function_exists('sa_user')) {
    /** The logged-in platform user (array) or null. */
    function sa_user(): ?array
    {
        return session('sa_user');
    }
}

if (! function_exists('can')) {
    /**
     * Can the logged-in user do $action (view|create|edit|delete) in $module?
     * Super admin can always do everything.
     */
    function can(string $module, string $action = 'view'): bool
    {
        $u = sa_user();
        if (! $u) {
            return false;
        }
        if ($u['role_key'] === 'super_admin') {
            return true;
        }

        return ! empty($u['perms'][$module][$action]);
    }
}

if (! function_exists('is_super')) {
    function is_super(): bool
    {
        return (sa_user()['role_key'] ?? '') === 'super_admin';
    }
}

if (! function_exists('ic')) {
    /** Inline icon from the sprite in the layout. */
    function ic(string $name, string $style = ''): string
    {
        return '<svg class="ico" aria-hidden="true"' . ($style ? ' style="' . esc($style, 'attr') . '"' : '') . '><use href="#sa-' . esc($name, 'attr') . '"/></svg>';
    }
}

if (! function_exists('inr')) {
    /** Indian number format with ₹: 1234567 → ₹12,34,567 */
    function inr(float|int|string|null $n, bool $symbol = true): string
    {
        $n   = round((float) $n);
        $neg = $n < 0;
        $s   = (string) abs((int) $n);
        if (strlen($s) > 3) {
            $last = substr($s, -3);
            $rest = substr($s, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $s    = $rest . ',' . $last;
        }

        return ($neg ? '-' : '') . ($symbol ? '₹' : '') . $s;
    }
}

if (! function_exists('d_fmt')) {
    /** 2026-04-01 → 01 Apr 2026 */
    function d_fmt(?string $d, string $format = 'd M Y'): string
    {
        return $d ? date($format, strtotime($d)) : '—';
    }
}

if (! function_exists('cycle_label')) {
    function cycle_label(?string $cycle): string
    {
        return Billing::CYCLES[$cycle]['label'] ?? ucfirst((string) $cycle);
    }
}

if (! function_exists('month_name')) {
    function month_name(int $m, bool $short = false): string
    {
        return date($short ? 'M' : 'F', mktime(0, 0, 0, $m, 1));
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $out = '';
        foreach (preg_split('/\s+/', trim(preg_replace('/[^\p{L}\s]/u', ' ', $name))) as $w) {
            $out .= mb_substr($w, 0, 1);
        }

        return mb_strtoupper(mb_substr($out, 0, 2));
    }
}

if (! function_exists('status_pill')) {
    function status_pill(string $status): string
    {
        $c = ['Paid' => 'green', 'Due' => 'orange', 'Overdue' => 'red', 'Active' => 'green', 'Suspended' => 'red', 'Inactive' => 'red',
            'New' => 'blue', 'Contacted' => 'blue', 'Demo Scheduled' => 'purple', 'Proposal Sent' => 'orange', 'Negotiation' => 'orange', 'Won' => 'green', 'Lost' => 'red', 'Cancelled' => 'red', 'Paused' => 'orange', 'Ended' => 'purple'][$status] ?? 'blue';

        return '<span class="pill ' . $c . '">' . esc($status) . '</span>';
    }
}

if (! function_exists('role_color')) {
    function role_color(string $roleKey): string
    {
        return ['super_admin' => 'orange', 'accounts' => 'green', 'bde' => 'blue', 'telecaller' => 'purple', 'support' => 'red'][$roleKey] ?? 'blue';
    }
}
