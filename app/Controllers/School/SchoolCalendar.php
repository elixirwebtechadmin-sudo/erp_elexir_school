<?php

namespace App\Controllers\School;

use App\Libraries\ServerTable;

/**
 * School calendar: add events, celebrations and holidays with a from–to date; month view, list, Excel import.
 * Shown on the dashboard calendar.
 */
class SchoolCalendar extends BaseSchool
{
    public const TYPES     = ['Event', 'Celebration', 'Holiday'];
    public const AUDIENCES = ['Everyone', 'Students', 'Staff', 'Parents'];

    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    public function index(string $slug)
    {
        $c = $this->db->query('SELECT type, COUNT(*) n, SUM(to_date >= CURDATE()) upcoming FROM school_events WHERE school_id = ? GROUP BY type', [$this->sid()])->getResultArray();

        return $this->render('calendar', ['title' => 'School Calendar', 'page' => 'calendar', 'counts' => array_column($c, null, 'type')]);
    }

    /** Events overlapping a month (for the month grid) */
    public function month(string $slug)
    {
        $m = (string) $this->request->getGet('month');
        if (! preg_match('/^\d{4}-\d{2}$/', $m)) {
            $m = date('Y-m');
        }
        $from = $m . '-01';
        $to   = date('Y-m-t', strtotime($from));
        // the grid shows up to 6 days either side
        $rows = $this->db->query('SELECT id, title, type, from_date, to_date, audience, description FROM school_events WHERE school_id = ? AND from_date <= ? AND to_date >= ? ORDER BY from_date, id',
            [$this->sid(), date('Y-m-d', strtotime($to . ' +7 days')), date('Y-m-d', strtotime($from . ' -7 days'))])->getResultArray();

        $c = $this->db->query('SELECT type, COUNT(*) n, SUM(to_date >= CURDATE()) upcoming FROM school_events WHERE school_id = ? GROUP BY type', [$this->sid()])->getResultArray();

        return $this->json(['month' => $m, 'events' => $rows, 'counts' => array_column($c, null, 'type')]);
    }

    public function listData(string $slug)
    {
        $b = $this->db->table('school_events ev')->select('ev.id, ev.title, ev.type, ev.from_date, ev.to_date, ev.audience, ev.description, DATEDIFF(ev.to_date, ev.from_date) + 1 days, u.name by_name', false)
            ->join('users u', 'u.id = ev.created_by', 'left')->where('ev.school_id', $this->sid());
        ($t = (string) $this->request->getGet('type')) !== '' && in_array($t, self::TYPES, true) && $b->where('ev.type', $t);
        $w = (string) $this->request->getGet('when');
        $w === 'upcoming' && $b->where('ev.to_date >=', date('Y-m-d'));
        $w === 'past' && $b->where('ev.to_date <', date('Y-m-d'));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('from'))) {
            $b->where('ev.to_date >=', $this->request->getGet('from'));
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('to'))) {
            $b->where('ev.from_date <=', $this->request->getGet('to'));
        }

        return ServerTable::respond($b, ['search' => ['ev.title', 'ev.description'], 'sort' => ['from_date' => 'ev.from_date', 'title' => 'ev.title', 'days' => 'days', 'type' => 'ev.type'],
            'default' => ['ev.from_date', 'ASC'], 'file' => 'school-calendar',
            'csv' => ['Title' => 'title', 'Type' => 'type', 'From' => 'from_date', 'To' => 'to_date', 'Days' => 'days', 'For' => 'audience', 'Description' => 'description']]);
    }

    /** Clean one event; returns [data, error] */
    protected function clean(array $r): array
    {
        $title = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($r['title'] ?? '')))), 0, 150);
        $type  = self::type((string) ($r['type'] ?? ''));
        $from  = self::date((string) ($r['from_date'] ?? ''));
        $to    = trim((string) ($r['to_date'] ?? '')) === '' ? $from : self::date((string) $r['to_date']);
        $aud   = self::audience((string) ($r['audience'] ?? ''));
        $desc  = mb_substr(trim(strip_tags((string) ($r['description'] ?? ''))), 0, 500);
        $err = match (true) {
            $title === ''        => 'Title is empty',
            ! $type              => 'Type must be Event, Celebration or Holiday',
            ! $from              => 'From date is missing or not a date',
            ! $to                => 'To date is not a date',
            $to < $from          => 'To date is before the from date',
            (strtotime($to) - strtotime($from)) / 86400 > 366 => 'An event can last at most a year',
            ! $aud               => 'For must be Everyone, Students, Staff or Parents',
            default              => null,
        };

        return [['title' => $title, 'type' => $type, 'from_date' => $from, 'to_date' => $to, 'audience' => $aud, 'description' => $desc ?: null], $err];
    }

    public static function type(string $t): ?string
    {
        $t = strtolower(trim($t));

        return match (true) {
            $t === '' || str_starts_with($t, 'event') || $t === 'programme' || $t === 'program' => 'Event',
            str_starts_with($t, 'celebrat') || $t === 'festival' || $t === 'function'          => 'Celebration',
            str_starts_with($t, 'holiday') || $t === 'leave' || $t === 'vacation'               => 'Holiday',
            default                                                                              => null,
        };
    }

    public static function audience(string $a): ?string
    {
        $a = strtolower(trim($a));

        return match (true) {
            $a === '' || in_array($a, ['everyone', 'all', 'school', 'whole school'], true) => 'Everyone',
            str_starts_with($a, 'student')                                                 => 'Students',
            str_starts_with($a, 'staff') || str_starts_with($a, 'teacher')                 => 'Staff',
            str_starts_with($a, 'parent')                                                  => 'Parents',
            default                                                                        => null,
        };
    }

    /** yyyy-mm-dd, dd-mm-yyyy, dd/mm/yyyy, dd.mm.yyyy (2-digit years too) → yyyy-mm-dd */
    public static function date(string $d): ?string
    {
        $d = trim($d);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $d, $m)) {
            [$y, $mo, $da] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{2}|\d{4})$#', $d, $m)) {
            [$da, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            $y < 100 && $y += 2000;
        } else {
            return null;
        }

        return $y >= 2000 && $y <= 2100 && checkdate($mo, $da, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $da) : null;
    }

    public function save(string $slug)
    {
        [$d, $err] = $this->clean($this->request->getPost());
        if ($err) {
            return $this->json(['error' => $err . '.']);
        }
        $id = (int) $this->request->getPost('id');
        if ($id) {
            if (! $this->db->table('school_events')->where(['id' => $id, 'school_id' => $this->sid()])->countAllResults()) {
                return $this->json(['error' => 'Event not found.']);
            }
            $this->db->table('school_events')->where('id', $id)->update($d);
        } else {
            $this->db->table('school_events')->insert($d + ['school_id' => $this->sid(), 'created_by' => (int) $this->me['id']]);
        }
        $this->forgetDash();

        return $this->json(['message' => $d['type'] . ' “' . $d['title'] . '” ' . ($id ? 'updated' : 'added') . ' (' . self::range($d['from_date'], $d['to_date']) . ').']);
    }

    public function delete(string $slug)
    {
        $ids = array_filter(array_map('intval', (array) ($this->request->getPost('ids') ?: [$this->request->getPost('id')])));
        if (! $ids) {
            return $this->json(['error' => 'Choose the events to delete.']);
        }
        $this->db->table('school_events')->where('school_id', $this->sid())->whereIn('id', $ids)->delete();
        $n = $this->db->affectedRows();
        $this->forgetDash();

        return $this->json(['message' => $n . ' event' . ($n === 1 ? '' : 's') . ' deleted.']);
    }

    /** Rows read from the Excel sheet in the browser; check=1 only validates */
    public function import(string $slug)
    {
        $rows  = array_slice((array) (json_decode((string) $this->request->getPost('rows'), true) ?: []), 0, 2000);
        $check = (bool) $this->request->getPost('check') || str_ends_with(rtrim($this->request->getUri()->getPath(), '/'), '/check');
        $skip  = (bool) $this->request->getPost('skip_same');
        $have  = [];
        foreach ($this->db->query('SELECT LOWER(title) t, from_date, to_date FROM school_events WHERE school_id = ?', [$this->sid()])->getResultArray() as $e) {
            $have[$e['t'] . '|' . $e['from_date'] . '|' . $e['to_date']] = true;
        }
        $res = [];
        $ok  = [];
        $seen = [];
        foreach ($rows as $i => $r) {
            [$d, $err] = $this->clean(is_array($r) ? $r : []);
            $k = mb_strtolower($d['title']) . '|' . $d['from_date'] . '|' . $d['to_date'];
            $rn = (int) ($r['_row'] ?? 0) ?: $i + 2;   // row number in the sheet
            $same = ! $err && (isset($have[$k]) || isset($seen[$k]));
            if (! $err && isset($seen[$k])) {
                $err = 'Same as row ' . $seen[$k];
            }
            $seen[$k] ??= $rn;
            $res[] = ['row' => $rn, 'error' => $err, 'exists' => $same && ! $err, 'data' => $d];
            if (! $err && ! ($same && $skip)) {
                $ok[] = $d;
            }
        }
        $bad = count(array_filter($res, static fn ($r) => $r['error']));
        if ($check) {
            return $this->json(['rows' => $res, 'ready' => count($ok), 'bad' => $bad]);
        }
        if ($bad) {
            return $this->json(['error' => 'Fix the ' . $bad . ' row' . ($bad === 1 ? '' : 's') . ' with problems in the sheet first, or remove them.', 'rows' => $res]);
        }
        if (! $ok) {
            return $this->json(['error' => 'No new events to add.']);
        }
        $this->db->transStart();
        foreach (array_chunk($ok, 200) as $chunk) {
            $this->db->table('school_events')->insertBatch(array_map(fn ($d) => $d + ['school_id' => $this->sid(), 'created_by' => (int) $this->me['id']], $chunk));
        }
        $this->db->transComplete();
        $this->forgetDash();
        $by = array_count_values(array_column($ok, 'type'));

        return $this->json(['message' => count($ok) . ' added from Excel: ' . implode(', ', array_map(static fn ($t, $n) => $n . ' ' . strtolower($t) . ($n === 1 ? '' : 's'), array_keys($by), $by)) . '.']);
    }

    public static function range(string $f, string $t): string
    {
        return $f === $t ? date('d M Y', strtotime($f)) : date('d M', strtotime($f)) . ' – ' . date('d M Y', strtotime($t));
    }

    /** The dashboard calendar caches for 2 minutes; drop it so a change shows at once */
    protected function forgetDash(): void
    {
        try {
            cache()->deleteMatching('dash_cal_' . $this->sid() . '_*');
        } catch (\Throwable) {
        }
    }
}
