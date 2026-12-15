<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Library rules shared by books, issue / return and the parent panel */
class LibraryService
{
    public function __construct(protected BaseConnection $db, protected int $schoolId)
    {
    }

    public function settings(): array
    {
        $s = $this->db->table('library_settings')->where('school_id', $this->schoolId)->get()->getRowArray();
        if (! $s) {
            $this->db->table('library_settings')->ignore(true)->insert(['school_id' => $this->schoolId]);
            $s = $this->db->table('library_settings')->where('school_id', $this->schoolId)->get()->getRowArray();
        }

        return $s;
    }

    /** Next free accession number (prefix + number); call inside a transaction after lockSettings() */
    public function nextAccession(): string
    {
        $s   = $this->settings();
        $pre = (string) $s['acc_prefix'];   // letters, / and - only (checked when saved)
        // only automatic-style numbers (prefix + digits) count, so hand-written ones like "B101" don't move the series
        $n = (int) $this->db->query('SELECT COALESCE(MAX(CAST(SUBSTRING(accession_no, ?) AS UNSIGNED)), 0) n FROM library_copies WHERE school_id = ? AND accession_no REGEXP ?',
            [strlen($pre) + 1, $this->schoolId, '^' . $pre . '[0-9]+$'])->getRow()->n;

        return $s['acc_prefix'] . ($n + 1);
    }

    /** Serialises accession numbering between two people adding books at the same time */
    public function lockSettings(): void
    {
        $this->settings();
        $this->db->query('SELECT school_id FROM library_settings WHERE school_id = ? FOR UPDATE', [$this->schoolId]);
    }

    /**
     * Turn "101-105, 110, A-7" into a list of accession numbers.
     * Ranges only between plain numbers (with the same prefix): "B101-B105".
     */
    public static function parseAccessions(string $text, int $max = 500): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', trim($text)) as $part) {
            if ($part === '') {
                continue;
            }
            if (preg_match('/^([A-Za-z\/-]*?)(\d+)-\1?(\d+)$/', $part, $m) && (int) $m[3] >= (int) $m[2]) {
                if ((int) $m[3] - (int) $m[2] + 1 + count($out) > $max) {
                    throw new RuntimeException('Too many accession numbers at once (up to ' . $max . ').');
                }
                $w = strlen($m[2]);
                for ($i = (int) $m[2]; $i <= (int) $m[3]; $i++) {
                    $out[] = $m[1] . str_pad((string) $i, $w, '0', STR_PAD_LEFT);
                }
            } else {
                if (! preg_match('/^[A-Za-z0-9\/._-]{1,30}$/', $part)) {
                    throw new RuntimeException('“' . $part . '” isn’t a valid accession number (letters, numbers, / . _ - only).');
                }
                $out[] = $part;
            }
        }
        if (count($out) !== count(array_unique(array_map('strtolower', $out)))) {
            throw new RuntimeException('The same accession number is written twice.');
        }

        return $out;
    }

    /** Accession numbers among $list already used in this school */
    public function taken(array $list): array
    {
        if (! $list) {
            return [];
        }

        return array_column($this->db->table('library_copies')->select('accession_no')->where('school_id', $this->schoolId)->whereIn('accession_no', $list)->get()->getResultArray(), 'accession_no');
    }

    /** Add copies to a book; $acc = explicit numbers, or null for $count automatic ones. Call inside a transaction. */
    public function addCopies(int $bookId, ?array $acc, int $count = 0): array
    {
        $this->lockSettings();
        if ($acc === null) {
            $s     = $this->settings();
            $start = (int) substr($this->nextAccession(), strlen($s['acc_prefix']));
            $acc   = [];
            for ($i = 0; $i < $count; $i++) {
                $acc[] = $s['acc_prefix'] . ($start + $i);
            }
        }
        if ($t = $this->taken($acc)) {
            throw new RuntimeException('Accession no. ' . implode(', ', array_slice($t, 0, 5)) . (count($t) > 5 ? ' …' : '') . ' already used.');
        }
        foreach (array_chunk($acc, 500) as $chunk) {
            $this->db->table('library_copies')->insertBatch(array_map(fn ($a) => ['school_id' => $this->schoolId, 'book_id' => $bookId, 'accession_no' => $a], $chunk));
        }

        return $acc;
    }

    /** Fine for returning on $on (late days × fine per day) */
    public function fine(string $dueOn, string $on): array
    {
        $late = max(0, (int) floor((strtotime($on) - strtotime($dueOn)) / 86400));

        return ['late_days' => $late, 'fine' => round($late * (float) $this->settings()['fine_per_day'], 2)];
    }

    /** Books a member holds now */
    public function held(string $type, int $id): array
    {
        $col = $type === 'staff' ? 'i.staff_user_id' : 'i.student_id';

        return $this->db->query('SELECT i.id, i.issued_on, i.due_on, c.accession_no, b.title, b.author, DATEDIFF(CURDATE(), i.due_on) late
            FROM library_issues i JOIN library_copies c ON c.id = i.copy_id JOIN library_books b ON b.id = i.book_id
            WHERE i.school_id = ? AND ' . $col . ' = ? AND i.returned_on IS NULL ORDER BY i.due_on', [$this->schoolId, $id])->getResultArray();
    }
}
