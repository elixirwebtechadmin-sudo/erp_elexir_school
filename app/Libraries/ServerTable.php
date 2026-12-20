<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Server-side lists for EwtUI.DataTable({ server: { url } }).
 * Search, sort, paging and CSV export all run in the database, so a list of lakhs
 * of rows only ever sends one page to the browser.
 *
 *   return ServerTable::respond($builder, [
 *       'search' => ['s.name', 's.code'],                    // LIKE on these columns
 *       'sort'   => ['name' => 's.name', 'joined' => 's.joined_on'],   // allowed sort keys → SQL
 *       'default'=> ['s.name', 'ASC'],
 *       'map'    => fn (array $row) => $row,                 // optional per-row change
 *       'csv'    => ['School' => 'name', 'City' => fn ($r) => $r['city']],
 *       'file'   => 'schools',
 *       'count'  => fn () => 123,                            // optional cheaper count when nothing is searched
 *       'ids'    => fn ($limit, $offset) => [ids…],          // optional: sort narrow rows first …
 *       'page'   => fn (array $ids) => [rows…],              // … then load only those rows, in that order
 *   ]);
 */
class ServerTable
{
    public const MAX_PAGE   = 100;
    public const MAX_EXPORT = 200000;

    public static function respond(BaseBuilder $b, array $opt): ResponseInterface
    {
        $req = service('request');
        $q   = trim((string) $req->getGet('q'));
        if ($q !== '' && ! empty($opt['search'])) {
            $b->groupStart();
            foreach ($opt['search'] as $i => $col) {
                $i ? $b->orLike($col, $q) : $b->like($col, $q);
            }
            $b->groupEnd();
        }

        $sortKey = (string) $req->getGet('sort');
        $dir     = strtolower((string) $req->getGet('dir')) === 'desc' ? 'DESC' : 'ASC';
        if ($sortKey !== '' && isset($opt['sort'][$sortKey])) {
            $b->orderBy($opt['sort'][$sortKey], $dir, false);
        } elseif (! empty($opt['default'])) {
            $b->orderBy($opt['default'][0], $opt['default'][1] ?? 'ASC', false);
        }
        if (! empty($opt['tiebreak'])) {
            $b->orderBy($opt['tiebreak'], 'DESC', false);
        }

        if ($req->getGet('export') === 'csv' && ! empty($opt['csv'])) {
            return self::csv($b, $opt);
        }

        $size  = max(1, min(self::MAX_PAGE, (int) ($req->getGet('size') ?: 10)));
        $page  = max(1, (int) ($req->getGet('page') ?: 1));
        // 'count' => fn () => int : a cheaper count (e.g. one table, no joins) used when nothing is typed in search
        $total = ($q === '' && ! empty($opt['count'])) ? (int) ($opt['count'])() : (clone $b)->countAllResults(false);
        // 'ids' => fn ($limit, $offset) => [...]: sort narrow rows first, then load only this page (big default lists)
        if ($q === '' && $sortKey === '' && ! empty($opt['ids'])) {
            $ids  = array_map('intval', ($opt['ids'])($size, ($page - 1) * $size));
            $rows = [];
            if ($ids) {
                $b->resetQuery();
                $rows = ($opt['page'])($ids);
            }
        } else {
            $rows = $b->limit($size, ($page - 1) * $size)->get()->getResultArray();
        }
        if (! empty($opt['map'])) {
            $rows = array_map($opt['map'], $rows);
        }

        $rows = array_map([Permissions::class, 'maskRow'], $rows);   // phone numbers only for staff allowed to see them

        return service('response')->setJSON(['rows' => $rows, 'total' => $total, 'page' => $page, 'size' => $size, 'csrf' => csrf_hash()]);
    }

    /** CSV written to a temporary file and sent as a download, so big exports don't fill PHP memory. */
    protected static function csv(BaseBuilder $b, array $opt): ResponseInterface
    {
        $path = WRITEPATH . 'cache/export-' . bin2hex(random_bytes(6)) . '.csv';
        $fh   = fopen($path, 'wb');
        fwrite($fh, "\xEF\xBB\xBF");   // Excel-friendly UTF-8
        fputcsv($fh, array_keys($opt['csv']));
        // one query, rows read one at a time from the result (no re-sorting per chunk)
        $query = $b->limit(self::MAX_EXPORT)->get();
        while ($r = $query->getUnbufferedRow('array')) {
            if (! empty($opt['map'])) {
                $r = ($opt['map'])($r);
            }
            $r    = Permissions::maskRow($r);
            $line = [];
            foreach ($opt['csv'] as $get) {
                $v      = (string) ($get instanceof \Closure ? $get($r) : ($r[$get] ?? ''));
                $line[] = preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;   // stop spreadsheet formulas
            }
            fputcsv($fh, $line);
        }
        $query->freeResult();
        fclose($fh);
        register_shutdown_function(static fn () => @unlink($path));

        return service('response')->download($path, null)->setFileName(($opt['file'] ?? 'export') . '-' . date('Y-m-d') . '.csv');
    }
}
