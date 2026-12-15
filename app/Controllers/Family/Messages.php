<?php

namespace App\Controllers\Family;

use App\Libraries\Messaging;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

/**
 * School messages for the selected child: Homework & Diary, Circulars & Notices, Messages.
 * Listing marks them "seen"; opening one records when, how many times and by whom (parent / student).
 */
class Messages extends BaseFamily
{
    public function index(string $slug, string $box)
    {
        if (! isset(Messaging::BOXES[$box])) {
            throw PageNotFoundException::forPageNotFound();
        }
        [$label, $types] = Messaging::BOXES[$box];
        $rows = [];
        if ($this->enrollment) {
            $filter = (string) $this->request->getGet('show');
            $rows = $this->db->query('SELECT m.id, m.type, m.title, m.body_html, m.sent_at, m.reply_allowed, m.reply_due, s.name subject, u.name by_name, r.opened_at, r.replied_at,
                    (SELECT COUNT(*) FROM message_files f WHERE f.message_id = m.id AND f.reply_id IS NULL) files
                FROM message_recipients r JOIN messages m ON m.id = r.message_id LEFT JOIN subjects s ON s.id = m.subject_id LEFT JOIN users u ON u.id = m.sent_by
                WHERE r.enrollment_id = ? AND m.status = "Sent" AND m.type IN ? ' . ($filter === 'unread' ? 'AND r.opened_at IS NULL ' : '') . '
                ORDER BY m.sent_at DESC LIMIT 300', [$this->enrollment['id'], $types])->getResultArray();
            // seen in the list (not yet opened)
            $this->db->query('UPDATE message_recipients r JOIN messages m ON m.id = r.message_id SET r.seen_at = NOW()
                WHERE r.enrollment_id = ? AND r.seen_at IS NULL AND m.status = "Sent" AND m.type IN ?', [$this->enrollment['id'], $types]);
        }

        return $this->render('messages', ['title' => $label, 'page' => $box, 'box' => $box, 'rows' => $rows, 'filter' => $filter ?? '']);
    }

    protected function find(int $id): array
    {
        $m = $this->enrollment ? $this->db->query('SELECT m.*, s.name subject, u.name by_name, r.opened_at, r.replied_at FROM message_recipients r JOIN messages m ON m.id = r.message_id
            LEFT JOIN subjects s ON s.id = m.subject_id LEFT JOIN users u ON u.id = m.sent_by
            WHERE r.message_id = ? AND r.enrollment_id = ? AND m.status = "Sent" AND m.school_id = ?', [$id, $this->enrollment['id'], $this->school['id']])->getRowArray() : null;

        return $m ?? throw PageNotFoundException::forPageNotFound('Message not found');
    }

    protected function canReply(array $m): bool
    {
        return $m['reply_allowed'] && (! $m['reply_due'] || $m['reply_due'] >= date('Y-m-d H:i:s'));
    }

    public function show(string $slug, int $id)
    {
        $m   = $this->find($id);
        $now = date('Y-m-d H:i:s');
        $this->db->query('UPDATE message_recipients SET seen_at = COALESCE(seen_at, ?), opened_at = COALESCE(opened_at, ?), last_opened_at = ?, open_count = open_count + 1,
            opened_by = COALESCE(opened_by, ?) WHERE message_id = ? AND enrollment_id = ?', [$now, $now, $now, $this->me['role_key'] === 'parent' ? 'Parent' : 'Student', $id, $this->enrollment['id']]);

        $replies = $this->db->query('SELECT x.id, x.body, x.created_at, u.name by_name FROM message_replies x LEFT JOIN users u ON u.id = x.user_id
            WHERE x.message_id = ? AND x.enrollment_id = ? ORDER BY x.created_at', [$id, $this->enrollment['id']])->getResultArray();
        $files = $this->db->table('message_files')->where('message_id', $id)->groupStart()->where('reply_id IS NULL');
        if ($replies) {
            $files->orWhereIn('reply_id', array_column($replies, 'id'));
        }
        $files = $files->groupEnd()->get()->getResultArray();

        return $this->render('message', ['title' => Messaging::TYPES[$m['type']][0], 'page' => Messaging::box($m['type']), 'm' => $m, 'replies' => $replies, 'files' => $files, 'canReply' => $this->canReply($m)]);
    }

    public function reply(string $slug, int $id)
    {
        $m    = $this->find($id);
        $back = fn () => redirect()->to($this->url('message/' . $id))->withInput();
        if (! $this->canReply($m)) {
            return $back()->with('error', $m['reply_allowed'] ? 'The last date to reply is over.' : 'Replies are not open for this message.');
        }
        $body  = trim(str_replace("\r", '', strip_tags((string) $this->request->getPost('body'))));
        $files = array_filter((array) ($this->request->getFileMultiple('files') ?? []), static fn ($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE);
        if ($body === '' && ! $files) {
            return $back()->with('error', 'Write your reply or attach a file.');
        }
        if (mb_strlen($body) > 3000) {
            return $back()->with('error', 'Keep the reply under 3000 characters.');
        }
        $this->db->transBegin();
        try {
            $this->db->table('message_replies')->insert(['message_id' => $id, 'enrollment_id' => $this->enrollment['id'], 'user_id' => $this->me['id'] ?? null, 'body' => $body, 'created_at' => date('Y-m-d H:i:s')]);
            $rid   = (int) $this->db->insertID();
            $saved = Messaging::saveFiles($files, (int) $this->school['id'], $id, $rid);
            $this->db->table('message_recipients')->where(['message_id' => $id, 'enrollment_id' => $this->enrollment['id']])->update(['replied_at' => date('Y-m-d H:i:s')]);
            $this->db->transCommit();
        } catch (RuntimeException $e) {
            $this->db->transRollback();
            Messaging::deleteFiles(array_column($saved ?? [], 'path'));

            return $back()->with('error', $e->getMessage());
        }

        return redirect()->to($this->url('message/' . $id))->with('success', 'Reply sent to the school.');
    }

    /** Attachments of a message this child received (or of this child's own replies) */
    public function file(string $slug, int $id)
    {
        $f = $this->enrollment ? $this->db->query('SELECT f.* FROM message_files f JOIN message_recipients r ON r.message_id = f.message_id AND r.enrollment_id = ?
            JOIN messages m ON m.id = f.message_id AND m.status = "Sent"
            LEFT JOIN message_replies x ON x.id = f.reply_id
            WHERE f.id = ? AND (f.reply_id IS NULL OR x.enrollment_id = r.enrollment_id)', [$this->enrollment['id'], $id])->getRowArray() : null;
        $path = $f ? WRITEPATH . 'uploads/' . $f['path'] : null;
        if (! $f || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound('File not found');
        }

        return $this->response->download($path, null)->setFileName($f['name'])->inline()->setHeader('X-Content-Type-Options', 'nosniff');
    }
}
