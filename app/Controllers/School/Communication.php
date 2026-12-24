<?php

namespace App\Controllers\School;

use App\Libraries\Messaging;
use App\Libraries\ServerTable;
use RuntimeException;

/**
 * Communication: compose circulars, notices, assignments, homework, diary notes and messages to the whole school,
 * sections or chosen students; see each one's delivery (seen, opened, replied) student by student; replies inbox; trash.
 */
class Communication extends BaseSchool
{
    protected function sid(): int
    {
        return (int) $this->school['id'];
    }

    protected function ses(): int
    {
        return (int) ($this->session['id'] ?? 0);
    }

    protected function unreadReplies(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) n FROM message_replies r JOIN messages m ON m.id = r.message_id WHERE m.school_id = ? AND r.read_at IS NULL AND m.status = "Sent"', [$this->sid()])->getRow()->n;
    }

    /** The type a page is working in (from ?type=), or null for "all" */
    protected function ctx(): ?string
    {
        $t = (string) $this->request->getGet('type');

        return isset(Messaging::TYPES[$t]) ? $t : null;
    }

    /** Counts shown on the Compose / Sent / Inbox / Trash buttons, for one type or all */
    protected function tabs(?string $type, string $on): array
    {
        $w = $type ? ' AND m.type = ' . $this->db->escape($type) : '';
        $r = $this->db->query('SELECT SUM(m.status = "Sent") sent, SUM(m.status = "Trash") trash FROM messages m WHERE m.school_id = ?' . $w, [$this->sid()])->getRowArray();
        $u = $this->db->query('SELECT COUNT(*) n FROM message_replies x JOIN messages m ON m.id = x.message_id WHERE m.school_id = ? AND m.status = "Sent" AND x.read_at IS NULL' . $w, [$this->sid()])->getRow()->n;

        return ['type' => $type, 'on' => $on, 'sent' => (int) $r['sent'], 'trash' => (int) $r['trash'], 'unread' => (int) $u];
    }

    /** Menu item to light up: the type's own item when working inside a type */
    protected function pageKey(?string $type, string $fallback): string
    {
        return $type ? 'comm-' . $type : $fallback;
    }

    /* ------------------------------------------------------------------ compose & send */

    public function compose(string $slug)
    {
        if (! $this->ctx()) {   // compose always happens inside a module (Circulars, Notices, …)
            return redirect()->to($this->url('comm/compose?type=circular'));
        }
        $type = (string) $this->request->getGet('type');
        $ctx  = $this->ctx();
        $sections = $this->db->query('SELECT sec.id, sec.name, c.id class_id, c.name class_name,
                (SELECT COUNT(*) FROM student_enrollments e JOIN students st ON st.id = e.student_id AND st.status = "Active" WHERE e.section_id = sec.id AND e.session_id = ?) students
            FROM sections sec JOIN classes c ON c.id = sec.class_id
            JOIN session_classes sc ON sc.class_id = c.id AND sc.session_id = ? AND sc.is_active = 1
            JOIN session_sections x ON x.section_id = sec.id AND x.session_id = ? AND x.is_active = 1
            WHERE c.school_id = ?' . \App\Libraries\Permissions::scopeSql('sec.id') . ' ORDER BY c.sort_order, c.id, sec.name', [$this->ses(), $this->ses(), $this->ses(), $this->sid()])->getResultArray();

        return $this->render('comm_compose', ['title' => Messaging::TYPES[$ctx][1] . ' · Compose', 'page' => $this->pageKey($ctx, 'comm-compose'), 'tabs' => $this->tabs($ctx, 'compose'), 'type' => isset(Messaging::TYPES[$type]) ? $type : 'circular', 'sections' => $sections,
            'schoolCount' => count(Messaging::recipients($this->sid(), $this->ses(), 'school', [])),
            'groups' => in_array($ctx, Messaging::GROUP_TYPES, true) ? $this->groupOptions() : null,
            'subjects' => $this->db->table('subjects')->select('id, name')->where('school_id', $this->sid())->orderBy('name')->get()->getResultArray(), 'unread' => $this->unreadReplies()]);
    }

    /** Counts for each student group, and the buses and trips with their students */
    protected function groupOptions(): array
    {
        $count = fn (string $g, int $id = 0) => count(Messaging::recipients($this->sid(), $this->ses(), 'group', [$g, $id]));
        $out   = ['counts' => [], 'buses' => [], 'trips' => []];
        foreach (['new', 'hostel', 'hostel_new', 'transport', 'transport_new'] as $g) {
            $out['counts'][$g] = $count($g);
        }
        foreach ($this->db->query('SELECT v.id, v.bus_no, v.reg_no FROM vehicles v WHERE v.school_id = ? AND v.status = "Active" ORDER BY v.bus_no + 0, v.bus_no', [$this->sid()])->getResultArray() as $v) {
            $out['buses'][] = $v + ['n' => $count('bus', (int) $v['id'])];
        }
        foreach ($this->db->query('SELECT b.id, b.name, b.direction, b.start_time, v.bus_no, v.reg_no FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id
                WHERE b.school_id = ? AND b.session_id = ? AND b.is_active = 1 ORDER BY v.bus_no + 0, b.direction, b.start_time', [$this->sid(), $this->ses()])->getResultArray() as $t) {
            $out['trips'][] = $t + ['n' => $count('trip', (int) $t['id'])];
        }

        return $out;
    }

    /** JSON: students to pick by name / admission no. */
    public function searchStudents(string $slug)
    {
        $q = trim((string) $this->request->getGet('q'));
        $b = $this->db->table('student_enrollments e')->select('e.id, st.name, st.admission_no, c.name class_name, sec.name section')
            ->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where(['e.school_id' => $this->sid(), 'e.session_id' => $this->ses(), 'st.status' => 'Active']);
        \App\Libraries\Permissions::scope($b, 'e.section_id');
        if ($q !== '') {
            $b->groupStart()->like('st.name', $q)->orLike('st.admission_no', $q)->orLike('st.father_phone', $q)->groupEnd();
        }

        return $this->response->setJSON(['students' => $b->orderBy('st.name')->limit(20)->get()->getResultArray()]);
    }

    public function send(string $slug)
    {
        $p    = $this->request->getPost();
        $back = fn () => redirect()->back()->withInput();
        $type = $p['type'] ?? '';
        if (! isset(Messaging::TYPES[$type])) {
            return $back()->with('error', 'Choose what you are sending.');
        }
        $title = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($p['title'] ?? ''))));
        if ($title === '' || mb_strlen($title) > 200) {
            return $back()->with('error', 'Write a title (up to 200 characters).');
        }
        $body     = Messaging::sanitize((string) ($p['body'] ?? ''));
        $hasFiles = array_filter((array) ($this->request->getFileMultiple('files') ?? []), static fn ($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE);
        if ($body === '' && ! $hasFiles) {
            return $back()->with('error', 'Write the message or attach a file.');
        }
        if (strlen($body) > 500000) {
            return $back()->with('error', 'The message is too long.');
        }
        $aud = in_array($p['audience'] ?? '', ['school', 'sections', 'students', 'group'], true) ? $p['audience'] : '';
        $ids = $aud === 'sections' ? (array) ($p['sections'] ?? []) : array_filter(explode(',', (string) ($p['students'] ?? '')));
        if ($aud === 'group') {
            $g  = (string) ($p['group'] ?? '');
            $gid = $g === 'bus' ? (int) ($p['bus_id'] ?? 0) : ($g === 'trip' ? (int) ($p['trip_id'] ?? 0) : 0);
            if (! in_array($type, Messaging::GROUP_TYPES, true) || ! isset(Messaging::GROUPS[$g])) {
                return $back()->with('error', 'Choose a student group.');
            }
            $gLabel = Messaging::GROUPS[$g];
            if ($g === 'bus') {
                $v = $this->db->table('vehicles')->where(['id' => $gid, 'school_id' => $this->sid()])->get()->getRowArray();
                if (! $v) {
                    return $back()->with('error', 'Choose the bus.');
                }
                $gLabel = 'Bus ' . ($v['bus_no'] ?: $v['reg_no']) . ' students (all trips)';
            } elseif ($g === 'trip') {
                $tr = $this->db->query('SELECT b.name, b.direction, v.bus_no, v.reg_no FROM bus_trips b JOIN vehicles v ON v.id = b.vehicle_id WHERE b.id = ? AND b.school_id = ?', [$gid, $this->sid()])->getRowArray();
                if (! $tr) {
                    return $back()->with('error', 'Choose the trip.');
                }
                $gLabel = 'Bus ' . ($tr['bus_no'] ?: $tr['reg_no']) . ' · ' . $tr['name'] . ' (' . $tr['direction'] . ') students';
            }
            $ids = [$g, $gid];
        }
        $to  = $aud ? Messaging::recipients($this->sid(), $this->ses(), $aud, $ids) : [];
        if (! $to) {
            return $back()->with('error', $aud === 'group' ? 'No active students are in that group right now.' : 'Choose who it goes to: the whole school, sections, or students. (Only active students of this session receive it.)');
        }
        // a short "to" label for lists
        if ($aud === 'group') {
            $label = $gLabel;
        } elseif ($aud === 'school') {
            $label = 'Whole school';
        } elseif ($aud === 'sections') {
            $names = array_column($this->db->query('SELECT CONCAT(c.name, "-", sec.name) n FROM sections sec JOIN classes c ON c.id = sec.class_id WHERE sec.id IN ? AND c.school_id = ? ORDER BY c.sort_order, sec.name',
                [array_map('intval', $ids), $this->sid()])->getResultArray(), 'n');
            $label = implode(', ', $names);
        } else {
            $names = array_column($this->db->query('SELECT st.name FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.id IN ? ORDER BY st.name LIMIT 3', [array_column($to, 'enrollment_id')])->getResultArray(), 'name');
            $label = implode(', ', $names) . (count($to) > 3 ? ' +' . (count($to) - 3) . ' more' : '');
        }
        $reply = ! empty($p['reply_allowed']);
        $due   = null;
        if ($reply && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['reply_date'] ?? ''))) {
            $due = $p['reply_date'] . ' ' . (preg_match('/^\d{2}:\d{2}$/', (string) ($p['reply_time'] ?? '')) ? $p['reply_time'] : '23:59') . ':00';
            if ($due < date('Y-m-d H:i:s')) {
                return $back()->with('error', 'The last date to reply is already over.');
            }
        }
        $subject = (int) ($p['subject_id'] ?? 0);
        if ($subject && ! $this->db->table('subjects')->where(['id' => $subject, 'school_id' => $this->sid()])->countAllResults()) {
            $subject = 0;
        }

        $this->db->transBegin();
        try {
            $this->db->table('messages')->insert(['school_id' => $this->sid(), 'session_id' => $this->ses(), 'type' => $type, 'subject_id' => $subject ?: null,
                'title' => $title, 'body_html' => $body, 'audience' => $aud, 'audience_label' => mb_substr($label, 0, 255), 'recipients' => count($to),
                'reply_allowed' => (int) $reply, 'reply_due' => $due, 'sent_by' => (int) $this->me['id'], 'sent_at' => date('Y-m-d H:i:s')]);
            $mid = (int) $this->db->insertID();
            foreach (array_chunk($to, 1000) as $chunk) {
                $this->db->table('message_recipients')->insertBatch(array_map(static fn ($r) => ['message_id' => $mid, 'enrollment_id' => $r['enrollment_id'], 'student_id' => $r['student_id']], $chunk));
            }
            $saved = Messaging::saveFiles($hasFiles, $this->sid(), $mid);
            $this->db->transCommit();
        } catch (RuntimeException $e) {
            $this->db->transRollback();
            Messaging::deleteFiles(array_column($saved ?? [], 'path'));

            return $back()->with('error', $e->getMessage());
        }

        // push to the families' phones (students' and parents' app logins)
        $pushed = 0;
        try {
            $push = new \App\Libraries\Push($this->db, $this->sid());
            $box  = Messaging::box($type);
            if ($push->enabledFor($box)) {
                $pushed = $push->toUsers($push->familyUsers(array_column($to, 'enrollment_id')), Messaging::TYPES[$type][0] . ($subject ? ' · ' . ($this->db->table('subjects')->select('name')->where('id', $subject)->get()->getRow()->name ?? '') : ''),
                    $title, ['type' => 'message', 'id' => (string) $mid, 'box' => $box], $box);
                $pushed && \App\Libraries\Push::process($this->db, $this->sid(), 4);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Push after message ' . $mid . ': ' . $e->getMessage());   // sending the message itself has worked
        }

        return redirect()->to($this->url('comm/message/' . $mid))->with('success', Messaging::TYPES[$type][0] . ' sent to ' . number_format(count($to)) . ' student' . (count($to) === 1 ? '' : 's') . '. Track below who has seen and opened it.');
    }

    /* ------------------------------------------------------------------ sent lists */

    public function list(string $slug, string $type)
    {
        $type = isset(Messaging::TYPES[$type]) ? $type : 'all';

        $ctx  = $type === 'all' ? null : $type;

        return $this->render('comm_list', ['title' => $type === 'all' ? 'Sent' : Messaging::TYPES[$type][1], 'page' => 'comm-' . $type, 'type' => $type, 'trash' => false, 'unread' => $this->unreadReplies(), 'tabs' => $this->tabs($ctx, 'sent')]);
    }

    public function trash(string $slug)
    {
        $ctx = $this->ctx();

        return $this->render('comm_list', ['title' => $ctx ? Messaging::TYPES[$ctx][1] . ' · Trash' : 'Trash', 'page' => $this->pageKey($ctx, 'comm-trash'), 'type' => $ctx ?? 'all', 'trash' => true, 'unread' => $this->unreadReplies(), 'tabs' => $this->tabs($ctx, 'trash')]);
    }

    public function listData(string $slug)
    {
        $type  = (string) $this->request->getGet('type');
        $trash = $this->request->getGet('trash') === '1';
        $b = $this->db->table('messages m')->select('m.id, m.type, m.title, m.audience_label, m.recipients, m.sent_at, m.reply_allowed, m.reply_due, m.trashed_at, u.name by_name, s.name subject,
                (SELECT COUNT(*) FROM message_recipients r WHERE r.message_id = m.id AND r.opened_at IS NOT NULL) opened,
                (SELECT COUNT(*) FROM message_recipients r WHERE r.message_id = m.id AND (r.seen_at IS NOT NULL OR r.opened_at IS NOT NULL)) seen,
                (SELECT COUNT(*) FROM message_recipients r WHERE r.message_id = m.id AND r.replied_at IS NOT NULL) replied,
                (SELECT COUNT(*) FROM message_replies x WHERE x.message_id = m.id AND x.read_at IS NULL) new_replies,
                (SELECT COUNT(*) FROM message_files f WHERE f.message_id = m.id AND f.reply_id IS NULL) files', false)
            ->join('users u', 'u.id = m.sent_by', 'left')->join('subjects s', 's.id = m.subject_id', 'left')
            ->where(['m.school_id' => $this->sid(), 'm.status' => $trash ? 'Trash' : 'Sent']);
        if (isset(Messaging::TYPES[$type])) {
            $b->where('m.type', $type);
        }
        $labels = array_map(static fn ($t) => $t[0], Messaging::TYPES);

        return ServerTable::respond($b, ['search' => ['m.title', 'm.audience_label', 'u.name'], 'sort' => ['sent_at' => 'm.sent_at', 'title' => 'm.title', 'opened' => 'opened'],
            'default' => ['m.sent_at', 'DESC'], 'file' => 'messages',
            'csv' => ['Type' => fn ($r) => $labels[$r['type']], 'Title' => 'title', 'To' => 'audience_label', 'Students' => 'recipients', 'Sent' => 'sent_at', 'By' => 'by_name',
                'Opened' => 'opened', 'Not opened' => fn ($r) => $r['recipients'] - $r['opened'], 'Replied' => 'replied']]);
    }

    /** Move to trash / restore / delete forever (several at once) */
    public function bulk(string $slug)
    {
        $act = (string) $this->request->getPost('act');
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $this->request->getPost('ids')))));
        if (! $ids || ! in_array($act, ['trash', 'restore', 'purge'], true)) {
            return redirect()->back()->with('error', 'Choose messages first.');
        }
        $own = array_map('intval', array_column($this->db->table('messages')->select('id')->where('school_id', $this->sid())->whereIn('id', $ids)->get()->getResultArray(), 'id'));
        if (! $own) {
            return redirect()->back()->with('error', 'Messages not found.');
        }
        $n = count($own);
        if ($act === 'purge') {
            $own = array_map('intval', array_column($this->db->table('messages')->select('id')->whereIn('id', $own)->where('status', 'Trash')->get()->getResultArray(), 'id'));
            if ($own) {
                Messaging::deleteFiles(array_column($this->db->table('message_files')->select('path')->whereIn('message_id', $own)->get()->getResultArray(), 'path'));
                $this->db->table('messages')->whereIn('id', $own)->delete();
            }
            $msg = count($own) . ' deleted forever with their attachments and replies.';
        } else {
            $this->db->table('messages')->whereIn('id', $own)->update($act === 'trash' ? ['status' => 'Trash', 'trashed_at' => date('Y-m-d H:i:s')] : ['status' => 'Sent', 'trashed_at' => null]);
            $msg = $n . ($act === 'trash' ? ' moved to trash. Families no longer see ' . ($n === 1 ? 'it' : 'them') . '; restore from Trash if needed.' : ' restored. Families can see ' . ($n === 1 ? 'it' : 'them') . ' again.');
        }

        return redirect()->back()->with('success', $msg);
    }

    /* ------------------------------------------------------------------ one message + tracking */

    protected function message(int $id): ?array
    {
        return $this->db->query('SELECT m.*, u.name by_name, s.name subject FROM messages m LEFT JOIN users u ON u.id = m.sent_by LEFT JOIN subjects s ON s.id = m.subject_id
            WHERE m.id = ? AND m.school_id = ?', [$id, $this->sid()])->getRowArray();
    }

    public function show(string $slug, int $id)
    {
        $m = $this->message($id) ?? throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Message not found');
        $stats = $this->db->query('SELECT COUNT(*) total, SUM(opened_at IS NOT NULL) opened, SUM(seen_at IS NOT NULL AND opened_at IS NULL) seen_only,
                SUM(seen_at IS NULL AND opened_at IS NULL) unseen, SUM(replied_at IS NOT NULL) replied, SUM(open_count) opens FROM message_recipients WHERE message_id = ?', [$id])->getRowArray();
        $bySection = $this->db->query('SELECT sec.id, CONCAT(c.name, "-", sec.name) label, COUNT(*) total, SUM(r.opened_at IS NOT NULL) opened FROM message_recipients r
            JOIN student_enrollments e ON e.id = r.enrollment_id JOIN classes c ON c.id = e.class_id JOIN sections sec ON sec.id = e.section_id
            WHERE r.message_id = ? GROUP BY c.id, sec.id, c.name, sec.name, c.sort_order ORDER BY c.sort_order, sec.name', [$id])->getResultArray();

        return $this->render('comm_message', ['title' => $m['title'], 'page' => 'comm-' . $m['type'], 'tabs' => $this->tabs($m['type'], 'sent'), 'm' => $m, 'stats' => $stats, 'bySection' => $bySection,
            'files' => $this->db->table('message_files')->where('message_id', $id)->where('reply_id IS NULL')->get()->getResultArray()]);
    }

    /** JSON: every recipient with what they did */
    public function recipients(string $slug, int $id)
    {
        if (! $this->message($id)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }
        $b = $this->db->table('message_recipients r')->select('r.enrollment_id id, r.seen_at, r.opened_at, r.last_opened_at, r.open_count, r.opened_by, r.replied_at,
                st.name, st.admission_no, st.father_name, st.father_phone, c.name class_name, sec.name section, e.roll_no,
                (SELECT COUNT(*) FROM message_replies x WHERE x.message_id = r.message_id AND x.enrollment_id = r.enrollment_id) replies', false)
            ->join('student_enrollments e', 'e.id = r.enrollment_id')->join('students st', 'st.id = e.student_id')->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')
            ->where('r.message_id', $id);
        switch ((string) $this->request->getGet('state')) {
            case 'read': $b->where('r.opened_at IS NOT NULL'); break;
            case 'unread': $b->where('r.opened_at IS NULL'); break;
            case 'seen': $b->where('r.seen_at IS NOT NULL')->where('r.opened_at IS NULL'); break;
            case 'unseen': $b->where('r.seen_at IS NULL')->where('r.opened_at IS NULL'); break;
            case 'replied': $b->where('r.replied_at IS NOT NULL'); break;
            case 'noreply': $b->where('r.replied_at IS NULL'); break;
        }
        ($s = (int) $this->request->getGet('section')) && $b->where('e.section_id', $s);
        $st = static fn ($r) => $r['opened_at'] ? 'Read' : ($r['seen_at'] ? 'Seen, not opened' : 'Not seen');

        return ServerTable::respond($b, ['search' => ['st.name', 'st.admission_no', 'st.father_name'], 'sort' => ['name' => 'st.name', 'class_name' => 'c.sort_order', 'opened_at' => 'r.opened_at', 'open_count' => 'r.open_count'],
            'default' => ['c.sort_order, sec.name, e.roll_no + 0, st.name', 'ASC'], 'file' => 'message-' . $id . '-tracking',
            'csv' => ['Student' => 'name', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'Roll' => 'roll_no', 'Adm. no.' => 'admission_no', 'Father' => 'father_name', 'Phone' => 'father_phone',
                'Status' => $st, 'Seen in list' => 'seen_at', 'First opened' => 'opened_at', 'Last opened' => 'last_opened_at', 'Times opened' => 'open_count', 'Opened by' => 'opened_by', 'Replied' => 'replied_at']]);
    }

    /** JSON: replies of one student to a message (marks them read) */
    public function replies(string $slug, int $id)
    {
        if (! $this->message($id)) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Not found']);
        }
        $enr  = (int) $this->request->getGet('enr');
        $rows = $this->db->query('SELECT x.id, x.body, x.created_at, u.name by_name, u.role_id FROM message_replies x LEFT JOIN users u ON u.id = x.user_id WHERE x.message_id = ? AND x.enrollment_id = ? ORDER BY x.created_at', [$id, $enr])->getResultArray();
        $files = [];
        foreach ($rows ? $this->db->table('message_files')->whereIn('reply_id', array_column($rows, 'id'))->get()->getResultArray() : [] as $f) {
            $files[$f['reply_id']][] = ['id' => (int) $f['id'], 'name' => $f['name'], 'size' => Messaging::size((int) $f['size'])];
        }
        $this->db->table('message_replies')->where(['message_id' => $id, 'enrollment_id' => $enr])->where('read_at IS NULL')->update(['read_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON(['replies' => array_map(static fn ($r) => ['body' => $r['body'], 'at' => $r['created_at'], 'by' => $r['by_name'], 'files' => $files[$r['id']] ?? []], $rows)]);
    }

    /* ------------------------------------------------------------------ inbox (replies from families) */

    public function inbox(string $slug)
    {
        $ctx = $this->ctx();

        return $this->render('comm_inbox', ['title' => $ctx ? Messaging::TYPES[$ctx][1] . ' · Inbox' : 'Inbox', 'page' => $this->pageKey($ctx, 'comm-inbox'), 'type' => $ctx, 'unread' => $this->tabs($ctx, 'inbox')['unread'], 'tabs' => $this->tabs($ctx, 'inbox')]);
    }

    public function inboxData(string $slug)
    {
        $b = $this->db->table('message_replies x')->select('x.id, x.message_id, x.enrollment_id, x.body, x.created_at, x.read_at, m.title, m.type, st.name, c.name class_name, sec.name section, u.name by_name,
                (SELECT COUNT(*) FROM message_files f WHERE f.reply_id = x.id) files', false)
            ->join('messages m', 'm.id = x.message_id')->join('student_enrollments e', 'e.id = x.enrollment_id')->join('students st', 'st.id = e.student_id')
            ->join('classes c', 'c.id = e.class_id')->join('sections sec', 'sec.id = e.section_id')->join('users u', 'u.id = x.user_id', 'left')
            ->where(['m.school_id' => $this->sid(), 'm.status' => 'Sent']);
        if ($this->request->getGet('unread') === '1') {
            $b->where('x.read_at IS NULL');
        }
        if ($t = $this->ctx()) {
            $b->where('m.type', $t);
        }

        return ServerTable::respond($b, ['search' => ['st.name', 'm.title', 'x.body'], 'sort' => ['created_at' => 'x.created_at', 'name' => 'st.name'], 'default' => ['x.read_at IS NULL DESC, x.created_at', 'DESC'],
            'file' => 'replies', 'csv' => ['Student' => 'name', 'Class' => fn ($r) => $r['class_name'] . '-' . $r['section'], 'From' => 'by_name', 'On message' => 'title', 'Reply' => 'body', 'Received' => 'created_at']]);
    }

    /* ------------------------------------------------------------------ files */

    public function file(string $slug, int $id)
    {
        $f = $this->db->query('SELECT f.* FROM message_files f JOIN messages m ON m.id = f.message_id WHERE f.id = ? AND m.school_id = ?', [$id, $this->sid()])->getRowArray();
        $path = $f ? WRITEPATH . 'uploads/' . $f['path'] : null;
        if (! $f || ! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File not found');
        }

        return $this->response->download($path, null)->setFileName($f['name'])->inline()->setHeader('X-Content-Type-Options', 'nosniff');
    }
}
