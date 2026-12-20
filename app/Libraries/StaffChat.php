<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * School ↔ staff chat, shared by the school admin panel and the staff portal.
 *
 * - School admins see every group of their school; staff see the groups they belong to.
 * - Groups list picked staff, staff of some designations (kept up to date), or all staff.
 * - Text, photos (re-encoded, so camera location data is removed) and PDFs.
 * - Delete is a soft delete: whoever deleted can undo for 10 minutes; school admins can restore any time.
 * - Every action goes into chat_log with its own copy of the text, so the log stays complete.
 */
class StaffChat
{
    public const UNDO_SECONDS = 600;
    public const MAX_TEXT     = 4000;
    public const MAX_FILE     = 10 * 1024 * 1024;
    public const PAGE         = 40;

    public bool $isAdmin;
    private int $uid;

    public function __construct(private BaseConnection $db, private int $sid, private array $me)
    {
        $this->uid     = (int) $me['id'];
        $this->isAdmin = ($me['role_key'] ?? '') === 'school_admin';
    }

    /* ------------------------------------------------------------ membership */

    /** Active staff of the school (admins and teachers) with their designation */
    public function staff(): array
    {
        return $this->db->query('SELECT u.id, u.name, u.status, r.role_key, COALESCE(NULLIF(sp.designation, ""), r.name) designation, sp.department, sp.employee_code
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.school_id = ? AND r.role_key IN ("school_admin","teacher") ORDER BY u.status = "Active" DESC, u.name', [$this->sid])->getResultArray();
    }

    /** Brings designation / all-staff groups up to date (new staff join, staff who changed designation leave) */
    public function sync(?int $gid = null): void
    {
        $groups = $this->db->table('chat_groups')->select('id, kind')->where('school_id', $this->sid)->where('kind !=', 'members')->where('archived_at', null);
        if ($gid) {
            $groups->where('id', $gid);
        }
        $groups = $groups->get()->getResultArray();
        if (! $groups) {
            return;
        }
        $staff = array_filter($this->staff(), static fn ($s) => $s['status'] === 'Active');
        foreach ($groups as $g) {
            $want = [];
            if ($g['kind'] === 'all') {
                $want = array_column($staff, 'id');
            } else {
                $des  = array_map('mb_strtolower', array_column($this->db->table('chat_group_designations')->where('group_id', $g['id'])->get()->getResultArray(), 'designation'));
                $want = array_column(array_filter($staff, static fn ($s) => in_array(mb_strtolower((string) $s['designation']), $des, true)), 'id');
            }
            $want = array_map('intval', $want);
            $have = [];
            foreach ($this->db->table('chat_members')->where('group_id', $g['id'])->get()->getResultArray() as $m) {
                $have[(int) $m['user_id']] = $m['source'];
            }
            $names = array_column($staff, 'name', 'id');
            $added = $removed = [];
            foreach ($want as $u) {
                if (! isset($have[$u])) {
                    $this->db->table('chat_members')->insert(['group_id' => $g['id'], 'user_id' => $u, 'source' => 'auto']);
                    $added[] = $names[$u] ?? '#' . $u;
                } elseif ($have[$u] === 'admin') {
                    $this->db->table('chat_members')->where(['group_id' => $g['id'], 'user_id' => $u])->update(['source' => 'auto']);
                }
            }
            foreach ($have as $u => $src) {
                if ($src === 'auto' && ! in_array($u, $want, true)) {
                    $this->db->table('chat_members')->where(['group_id' => $g['id'], 'user_id' => $u])->delete();
                    $removed[] = $names[$u] ?? $this->userName($u);
                }
            }
            $why = $g['kind'] === 'all' ? 'all staff' : 'by designation';
            if ($added) {
                $this->log('member_added', (int) $g['id'], null, self::people($added) . " (automatically, $why)", null, false);
            }
            if ($removed) {
                $this->log('member_removed', (int) $g['id'], null, self::people($removed) . ' (automatically: designation changed or login switched off)', null, false);
            }
        }
    }

    /** "3 people: Asha, Ravi, Meena" for the log (every name is kept) */
    public static function people(array $names): string
    {
        $n = count($names);

        return $n . ' ' . ($n === 1 ? 'person' : 'people') . ': ' . implode(', ', $names);
    }

    /** The group, if this user may open it (null otherwise). Adds 'member' (row or null) and 'mod' (can delete others' messages). */
    public function group(int $gid): ?array
    {
        $g = $this->db->table('chat_groups')->where(['id' => $gid, 'school_id' => $this->sid])->get()->getRowArray();
        if (! $g) {
            return null;
        }
        $m = $this->db->table('chat_members')->where(['group_id' => $gid, 'user_id' => $this->uid])->get()->getRowArray();
        if ($m && $m['source'] === 'admin') {
            $m['listed'] = false;
        }
        if (! $this->isAdmin && (! $m || $g['archived_at'])) {
            return null;
        }
        $g['member']   = $m;
        $g['mod']      = $this->isAdmin || ($m && $m['is_admin']);
        $g['can_post'] = ! $g['archived_at'] && (! $g['admins_only'] || $g['mod']);

        return $g;
    }

    /** Groups for the side list, with unread counts and the last message */
    public function groups(): array
    {
        $join = $this->isAdmin ? 'LEFT JOIN' : 'JOIN';
        $rows = $this->db->query("SELECT g.id, g.name, g.description, g.kind, g.admins_only, g.color, g.archived_at, COALESCE(cm.last_read_id, 0) last_read, COALESCE(cm.is_admin, 0) is_mod,
                (SELECT COUNT(*) FROM chat_members x WHERE x.group_id = g.id AND x.source <> 'admin') members,
                (SELECT MAX(id) FROM chat_messages m WHERE m.group_id = g.id) last_id
            FROM chat_groups g $join chat_members cm ON cm.group_id = g.id AND cm.user_id = ?
            WHERE g.school_id = ? " . ($this->isAdmin ? '' : 'AND g.archived_at IS NULL ') . 'ORDER BY g.archived_at IS NOT NULL, last_id IS NULL, last_id DESC, g.name', [$this->uid, $this->sid])->getResultArray();
        if (! $rows) {
            return [];
        }
        $last = array_filter(array_column($rows, 'last_id'));
        $msgs = $last ? array_column($this->db->query('SELECT m.id, m.kind, m.body, m.file_name, m.deleted_at, m.created_at, m.user_id, u.name FROM chat_messages m LEFT JOIN users u ON u.id = m.user_id WHERE m.id IN ?', [array_values($last)])->getResultArray(), null, 'id') : [];
        $unread = [];
        foreach ($this->db->query('SELECT m.group_id, COUNT(*) n FROM chat_messages m JOIN chat_members cm ON cm.group_id = m.group_id AND cm.user_id = ?
                WHERE m.id > cm.last_read_id AND m.deleted_at IS NULL AND m.kind <> "system" AND (m.user_id IS NULL OR m.user_id <> ?) GROUP BY m.group_id', [$this->uid, $this->uid])->getResultArray() as $u) {
            $unread[$u['group_id']] = (int) $u['n'];
        }
        $out = [];
        foreach ($rows as $r) {
            $m = $msgs[$r['last_id']] ?? null;
            $n = $unread[$r['id']] ?? 0;   // a school admin starts counting from the first time they open a group
            $out[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'desc' => $r['description'], 'kind' => $r['kind'], 'admins_only' => (bool) $r['admins_only'], 'color' => $r['color'],
                'archived' => (bool) $r['archived_at'], 'members' => (int) $r['members'], 'unread' => $n,
                'last' => $m ? ['who' => (int) $m['user_id'] === $this->uid ? 'You' : (string) $m['name'], 'text' => $this->preview($m), 'at' => $m['created_at']] : null];
        }

        return $out;
    }

    public function unreadTotal(): int
    {
        return array_sum(array_column($this->groups(), 'unread'));
    }

    private function preview(array $m): string
    {
        if ($m['deleted_at']) {
            return 'Message deleted';
        }

        return match ($m['kind']) {
            'image' => '📷 Photo' . ($m['body'] ? ' · ' . mb_substr($m['body'], 0, 60) : ''),
            'file'  => '📄 ' . $m['file_name'],
            default => mb_substr((string) $m['body'], 0, 80),
        };
    }

    /** Members as shown in the group's info panel */
    public function members(int $gid): array
    {
        return $this->db->query('SELECT u.id, u.name, cm.is_admin, cm.source, COALESCE(NULLIF(sp.designation, ""), r.name) designation
            FROM chat_members cm JOIN users u ON u.id = cm.user_id JOIN roles r ON r.id = u.role_id LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE cm.group_id = ? AND cm.source <> "admin" ORDER BY cm.is_admin DESC, u.name', [$gid])->getResultArray();
    }

    /* -------------------------------------------------------------- messages */

    private const COLS = 'm.id, m.user_id, m.kind, m.body, m.file_name, m.file_size, m.file_mime, m.width, m.height, m.created_at, m.deleted_at, m.deleted_by, m.updated_at, u.name, d.name deleted_by_name';

    private function select(): string
    {
        return 'SELECT ' . self::COLS . ' FROM chat_messages m LEFT JOIN users u ON u.id = m.user_id LEFT JOIN users d ON d.id = m.deleted_by ';
    }

    /** Latest page, or the page before $before */
    public function messages(array $g, int $before = 0): array
    {
        $rows = $this->db->query($this->select() . 'WHERE m.group_id = ? ' . ($before ? 'AND m.id < ? ' : '') . 'ORDER BY m.id DESC LIMIT ' . (self::PAGE + 1), array_filter([$g['id'], $before]))->getResultArray();
        $more = count($rows) > self::PAGE;

        return ['msgs' => array_map(fn ($r) => $this->shape($r, $g), array_reverse(array_slice($rows, 0, self::PAGE))), 'more' => $more];
    }

    /** New messages after $after, and earlier ones deleted / restored since $since */
    public function changes(array $g, int $after, string $since): array
    {
        $new = $this->db->query($this->select() . 'WHERE m.group_id = ? AND m.id > ? ORDER BY m.id LIMIT 200', [$g['id'], $after])->getResultArray();
        $chg = $since !== '' ? $this->db->query($this->select() . 'WHERE m.group_id = ? AND m.id <= ? AND m.updated_at > ? ORDER BY m.id', [$g['id'], $after, $since])->getResultArray() : [];

        return ['msgs' => array_map(fn ($r) => $this->shape($r, $g), $new), 'changed' => array_map(fn ($r) => $this->shape($r, $g), $chg)];
    }

    public function now(): string
    {
        return (string) $this->db->query('SELECT DATE_FORMAT(NOW(3), "%Y-%m-%d %H:%i:%s.%f") t')->getRow()->t;
    }

    /** What the browser gets for one message (deleted text is withheld from everyone in the chat) */
    private function shape(array $r, array $g): array
    {
        $mine = (int) $r['user_id'] === $this->uid;
        $o = ['id' => (int) $r['id'], 'uid' => (int) $r['user_id'], 'name' => $r['name'] ?? 'Former staff', 'kind' => $r['kind'], 'at' => $r['created_at'], 'mine' => $mine];
        if ($r['deleted_at']) {
            $o['deleted'] = true;
            $o['del_by']  = (int) $r['deleted_by'] === $this->uid ? 'you' : (string) $r['deleted_by_name'];
            $o['undo']    = (int) $r['deleted_by'] === $this->uid && strtotime($r['deleted_at']) > time() - self::UNDO_SECONDS;
            $o['restore'] = $this->isAdmin;

            return $o;
        }
        $o['body'] = (string) $r['body'];
        if ($r['kind'] === 'image' || $r['kind'] === 'file') {
            $o += ['file' => $r['file_name'], 'size' => (int) $r['file_size'], 'w' => (int) $r['width'], 'h' => (int) $r['height']];
        }
        $o['can_del'] = $r['kind'] !== 'system' && ($mine || $g['mod']);

        return $o;
    }

    public function message(int $id): ?array
    {
        $m = $this->db->query('SELECT m.*, g.school_id, g.name group_name FROM chat_messages m JOIN chat_groups g ON g.id = m.group_id WHERE m.id = ? AND g.school_id = ?', [$id, $this->sid])->getRowArray();

        return $m ?: null;
    }

    public function send(array $g, string $text, ?UploadedFile $file): array
    {
        if (! $g['can_post']) {
            return ['error' => $g['archived_at'] ? 'This group is archived.' : 'Only group admins can post in this group.'];
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        $text = preg_replace('/[^\P{C}\n\t]/u', '', $text) ?? '';   // drop control characters
        if (mb_strlen($text) > self::MAX_TEXT) {
            return ['error' => 'A message can be at most ' . self::MAX_TEXT . ' characters.'];
        }
        $row = ['group_id' => $g['id'], 'user_id' => $this->uid, 'kind' => 'text', 'body' => $text];
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $f = $this->store($file);
            if (isset($f['error'])) {
                return $f;
            }
            $row = $f + $row;
        } elseif ($text === '') {
            return ['error' => 'Type a message or attach a photo / PDF.'];
        }
        $row['body'] = $text !== '' ? $text : null;
        $this->db->table('chat_messages')->insert($row);
        $id = (int) $this->db->insertID();
        $this->setRead((int) $g['id'], $id);
        $this->log('sent', (int) $g['id'], $id, $row['kind'] === 'text' ? $text : '[' . ($row['kind'] === 'image' ? 'Photo' : 'PDF') . ']' . ($text !== '' ? ' ' . $text : ''), $row['file_name'] ?? null);

        return ['ok' => true, 'id' => $id];
    }

    /** Checks and saves a photo or PDF privately. Photos are re-encoded, which also removes location data. */
    private function store(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            $max = ini_get('upload_max_filesize');

            return ['error' => in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? "That file is larger than this server allows ($max)." : 'The file could not be uploaded. Please try again.'];
        }
        if ($file->getSize() > self::MAX_FILE) {
            return ['error' => 'Files can be at most 10 MB.'];
        }
        $tmp  = $file->getTempName();
        $name = preg_replace('/[^\pL\pN ._()-]+/u', '_', mb_substr($file->getClientName(), 0, 150)) ?: 'file';
        $dir  = 'chat/' . $this->sid . '/' . date('Y/m');
        if (! is_dir(WRITEPATH . 'uploads/' . $dir)) {
            mkdir(WRITEPATH . 'uploads/' . $dir, 0775, true);
        }
        $key = bin2hex(random_bytes(16));

        $fi   = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $fi->file($tmp);
        if ($mime === 'application/pdf') {
            $fh = fopen($tmp, 'rb');
            $head = (string) fread($fh, 5);
            fclose($fh);
            if ($head !== '%PDF-') {
                return ['error' => 'That PDF looks damaged.'];
            }
            $path = "$dir/$key.pdf";
            if (! copy($tmp, WRITEPATH . 'uploads/' . $path)) {
                return ['error' => 'Could not save the file.'];
            }
            if (! str_ends_with(mb_strtolower($name), '.pdf')) {
                $name .= '.pdf';
            }

            return ['kind' => 'file', 'file_path' => $path, 'file_name' => $name, 'file_size' => filesize(WRITEPATH . 'uploads/' . $path), 'file_mime' => 'application/pdf'];
        }

        $info = @getimagesize($tmp);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            return ['error' => 'Only photos (JPG, PNG, WebP, GIF) and PDF files can be shared.'];
        }
        if ($info[0] * $info[1] > 50_000_000) {
            return ['error' => 'That photo is too large.'];
        }
        $src = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp), IMAGETYPE_PNG => @imagecreatefrompng($tmp), IMAGETYPE_WEBP => @imagecreatefromwebp($tmp), default => @imagecreatefromgif($tmp) };
        if (! $src) {
            return ['error' => 'That photo could not be read.'];
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {   // turn phone photos the right way up
            $o = (int) (@exif_read_data($tmp)['Orientation'] ?? 1);
            $src = match ($o) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => $src };
        }
        $png  = $info[2] === IMAGETYPE_PNG;
        $full = $this->resize($src, 1600, $png);
        $thmb = $this->resize($src, 480, $png);
        $ext  = $png ? 'png' : 'jpg';
        $path = "$dir/$key.$ext";
        $tpath = "$dir/{$key}_t.$ext";
        $png ? imagepng($full, WRITEPATH . 'uploads/' . $path, 7) : imagejpeg($full, WRITEPATH . 'uploads/' . $path, 82);
        $png ? imagepng($thmb, WRITEPATH . 'uploads/' . $tpath, 7) : imagejpeg($thmb, WRITEPATH . 'uploads/' . $tpath, 78);
        $w = imagesx($full);
        $h = imagesy($full);
        $name = preg_replace('/\.\w+$/', '', $name) . '.' . $ext;

        return ['kind' => 'image', 'file_path' => $path, 'thumb_path' => $tpath, 'file_name' => $name, 'file_size' => filesize(WRITEPATH . 'uploads/' . $path), 'file_mime' => $png ? 'image/png' : 'image/jpeg', 'width' => $w, 'height' => $h];
    }

    private function resize(\GdImage $src, int $max, bool $alpha): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $k = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $k));
        $nh = max(1, (int) round($h * $k));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($alpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        } else {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // transparent GIF / WebP → white, not black
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $dst;
    }

    public function delete(int $id): array
    {
        $m = $this->message($id);
        $g = $m ? $this->group((int) $m['group_id']) : null;
        if (! $m || ! $g || $m['kind'] === 'system') {
            return ['error' => 'Message not found.'];
        }
        if ($m['deleted_at']) {
            return ['ok' => true];
        }
        if ((int) $m['user_id'] !== $this->uid && ! $g['mod']) {
            return ['error' => 'You can delete only your own messages.'];
        }
        $this->db->table('chat_messages')->where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => $this->uid]);
        $who = (int) $m['user_id'] === $this->uid ? '' : ' (sent by ' . $this->userName((int) $m['user_id']) . ')';
        $this->log('deleted', (int) $m['group_id'], $id, $this->snapshot($m) . $who, $m['file_name']);

        return ['ok' => true, 'undo_seconds' => self::UNDO_SECONDS];
    }

    /** Undo (by whoever deleted it, within 10 minutes) or restore (school admins, any time) */
    public function restore(int $id): array
    {
        $m = $this->message($id);
        $g = $m ? $this->group((int) $m['group_id']) : null;
        if (! $m || (! $g && ! $this->isAdmin)) {
            return ['error' => 'Message not found.'];
        }
        if (! $m['deleted_at']) {
            return ['ok' => true];
        }
        $undo = (int) $m['deleted_by'] === $this->uid && strtotime($m['deleted_at']) > time() - self::UNDO_SECONDS;
        if (! $undo && ! $this->isAdmin) {
            return ['error' => 'Undo is available for 10 minutes after deleting.'];
        }
        $this->db->table('chat_messages')->where('id', $id)->update(['deleted_at' => null, 'deleted_by' => null]);
        $this->log($undo ? 'undone' : 'restored', (int) $m['group_id'], $id, $this->snapshot($m), $m['file_name']);

        return ['ok' => true];
    }

    private function snapshot(array $m): string
    {
        $t = (string) $m['body'];

        return match ($m['kind']) { 'image' => '[Photo]' . ($t !== '' ? ' ' . $t : ''), 'file' => '[PDF]' . ($t !== '' ? ' ' . $t : ''), default => $t };
    }

    /** Who has seen a message (members whose read marker passed it) */
    public function seen(int $id): ?array
    {
        $m = $this->message($id);
        $g = $m ? $this->group((int) $m['group_id']) : null;
        if (! $m || ! $g) {
            return null;
        }
        $seen = $not = [];
        foreach ($this->members((int) $g['id']) as $u) {
            if ((int) $u['id'] === (int) $m['user_id']) {
                continue;
            }
            $r = $this->db->table('chat_members')->select('last_read_id')->where(['group_id' => $g['id'], 'user_id' => $u['id']])->get()->getRow();
            if ($r && $r->last_read_id >= $id) {
                $seen[] = $u['name'];
            } else {
                $not[] = $u['name'];
            }
        }

        return ['seen' => $seen, 'not' => $not, 'at' => $m['created_at']];
    }

    /** Moves this user's read marker forward (school admins get a hidden row) */
    public function setRead(int $gid, int $id): void
    {
        if ($id <= 0) {
            return;
        }
        $n = $this->db->query('UPDATE chat_members SET last_read_id = GREATEST(last_read_id, ?) WHERE group_id = ? AND user_id = ?', [$id, $gid, $this->uid]);
        if ($this->isAdmin && ! $this->db->affectedRows()) {
            $this->db->query('INSERT IGNORE INTO chat_members (group_id, user_id, source, last_read_id) VALUES (?, ?, "admin", ?)', [$gid, $this->uid, $id]);
        }
    }

    /** Path of a message's file, if this user may see it (deleted files: school admins only) */
    public function filePath(int $id, bool $thumb): ?array
    {
        $m = $this->message($id);
        if (! $m || ! $m['file_path']) {
            return null;
        }
        $g = $this->group((int) $m['group_id']);
        if (! $g && ! $this->isAdmin) {
            return null;
        }
        if ($m['deleted_at'] && ! $this->isAdmin) {
            return null;
        }
        $p = WRITEPATH . 'uploads/' . ($thumb && $m['thumb_path'] ? $m['thumb_path'] : $m['file_path']);

        return is_file($p) ? ['path' => $p, 'name' => $m['file_name'], 'mime' => $m['file_mime']] : null;
    }

    /* ------------------------------------------------------------------- log */

    public function userName(int $id): string
    {
        return (string) ($this->db->table('users')->select('name')->where('id', $id)->get()->getRow()->name ?? 'Former staff');
    }

    public function log(string $action, ?int $gid, ?int $mid, ?string $detail, ?string $file = null, bool $byMe = true): void
    {
        static $gname = [];
        if ($gid && ! isset($gname[$gid])) {
            $gname[$gid] = $this->db->table('chat_groups')->select('name')->where('id', $gid)->get()->getRow()->name ?? null;
        }
        $this->db->table('chat_log')->insert([
            'school_id' => $this->sid, 'group_id' => $gid, 'group_name' => $gid ? $gname[$gid] : null, 'message_id' => $mid,
            'user_id' => $byMe ? $this->uid : null, 'user_name' => $byMe ? ($this->me['name'] ?? null) : 'System',
            'action' => $action, 'detail' => $detail !== null ? mb_substr($detail, 0, 4100) : null, 'file_name' => $file,
            'ip' => $byMe ? service('request')->getIPAddress() : null,
        ]);
    }
}
