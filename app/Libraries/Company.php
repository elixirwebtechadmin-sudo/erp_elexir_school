<?php

namespace App\Libraries;

/**
 * Company details set by the super admin (Super admin → Company settings).
 * Cached for an hour; saving the settings clears the cache.
 */
class Company
{
    public const FIELDS = ['name', 'tagline', 'logo_url', 'address', 'phone', 'email', 'website', 'gstin', 'helpline', 'helpline_hours', 'payment_note', 'gst_pct'];
    private const CACHE = 'company_settings';
    private static ?array $memo = null;

    public static function get(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        $c   = config('Company');
        $out = ['name' => $c->name, 'tagline' => $c->tagline, 'gstin' => $c->gstin, 'address' => $c->address, 'email' => $c->email, 'payment_note' => $c->paymentNote];
        $out += array_fill_keys(self::FIELDS, '');

        $saved = cache(self::CACHE);
        if (! is_array($saved)) {
            $saved = [];
            try {
                foreach (db_connect()->table('company_settings')->get()->getResultArray() as $r) {
                    $saved[$r['setting_key']] = (string) $r['value'];
                }
                cache()->save(self::CACHE, $saved, HOUR);
            } catch (\Throwable $e) {
                // table not created yet (before php spark migrate): use the defaults
            }
        }
        foreach ($saved as $k => $v) {
            if ($v !== '' || in_array($k, ['gstin', 'address', 'email', 'payment_note', 'tagline'], true)) {
                $out[$k] = $v;
            }
        }
        $out['name']     = $out['name'] !== '' ? $out['name'] : 'Elexirweb Tech';
        $out['gst_pct']  = is_numeric($out['gst_pct']) ? (float) $out['gst_pct'] : 18.0;   // default GST on bills
        $out['logo_src'] = $out['logo_url'] !== '' ? base_url($out['logo_url']) : '';

        return self::$memo = $out;
    }

    public static function save(array $values, ?int $userId): void
    {
        $db = db_connect();
        foreach ($values as $k => $v) {
            if (! in_array($k, self::FIELDS, true)) {
                continue;
            }
            $db->query('INSERT INTO company_settings (setting_key, value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by)',
                [$k, $v === null ? '' : trim((string) $v), $userId]);
        }
        cache()->delete(self::CACHE);
        self::$memo = null;
    }

    /** Small logo + name block (HTML) for footers and "powered by" lines */
    public static function mark(int $size = 28, string $bg = 'rgba(255,255,255,.18)'): string
    {
        $c = self::get();
        if ($c['logo_src']) {
            return '<img src="' . esc($c['logo_src'], 'attr') . '" alt="' . esc($c['name'], 'attr') . ' logo" style="width:' . $size . 'px;height:' . $size . 'px;border-radius:' . round($size / 3.4) . 'px;object-fit:contain;background:#FFF;padding:2px;box-sizing:border-box;flex:0 0 auto">';
        }

        return '<span style="width:' . $size . 'px;height:' . $size . 'px;border-radius:' . round($size / 3.4) . 'px;background:' . $bg . ';color:currentColor;display:inline-grid;place-items:center;flex:0 0 auto">'
            . '<svg viewBox="0 0 24 24" width="' . round($size * .55) . '" height="' . round($size * .55) . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/></svg></span>';
    }

    /** tel: link value */
    public static function tel(string $phone): string
    {
        return preg_replace('/[^\d+]/', '', $phone);
    }
}
