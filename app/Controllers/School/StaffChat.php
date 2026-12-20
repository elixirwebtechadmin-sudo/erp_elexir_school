<?php

namespace App\Controllers\School;

use App\Controllers\Concerns\ChatEndpoints;
use App\Libraries\ServerTable;
use App\Libraries\StaffChat as Chat;

/**
 * Staff Chat for school admins: the chat itself (every group), managing groups, and the complete chat log.
 */
class StaffChat extends BaseSchool
{
    use ChatEndpoints;

    private ?Chat $c = null;

    protected function chat(): Chat
    {
        return $this->c ??= new Chat($this->db, (int) $this->school['id'], $this->me);
    }

    protected function reply(array $data)
    {
        return $this->json($data);
    }

    public function index(string $slug)
    {
        $this->chat()->sync();

        return $this->render('staff_chat', ['title' => 'Staff Chat', 'page' => 'staff-chat', 'open' => (int) $this->request->getGet('g')]);
    }

    /* ---------------------------------------------------------------- groups */

    public function groups(string $slug)
    {
        $c = $this->chat();
        $c->sync();
        $staff = $c->staff();
        $des   = array_values(array_unique(array_filter(array_merge(
            array_column($this->db->table('designations')->select('name')->where('school_id', $this->school['id'])->orderBy('name')->get()->getResultArray(), 'name'),
            array_column($staff, 'designation')
        ))));
        natcasesort($des);

        return $this->render('staff_chat_groups', ['title' => 'Staff Chat Groups', 'page' => 'staff-chat-groups', 'staff' => $staff, 'designations' => array_values($des), 'groups' => $this->groupRows()]);
    }

    private function groupRows(): array
    {
        $rows = $this->db->query('SELECT g.*, u.name created_by_name,
                (SELECT COUNT(*) FROM chat_members m WHERE m.group_id = g.id AND m.source <> "admin") members,
                (SELECT COUNT(*) FROM chat_messages x WHERE x.group_id = g.id AND x.kind <> "system") messages,
                (SELECT MAX(created_at) FROM chat_messages x WHERE x.group_id = g.id) last_at
            FROM chat_groups g LEFT JOIN users u ON u.id = g.created_by WHERE g.school_id = ? ORDER BY g.archived_at IS NOT NULL, g.name', [$this->school['id']])->getResultArray();
        foreach ($rows as &$r) {
            $r['designations'] = array_column($this->db->table('chat_group_designations')->where('group_id', $r['id'])->get()->getResultArray(), 'designation');
            $r['member_ids']   = [];
            $r['admin_ids']    = [];
            foreach ($this->db->table('chat_members')->where('group_id', $r['id'])->where('source !=', 'admin')->get()->getResultArray() as $m) {
                if ($m['source'] === 'manual') {
                    $r['member_ids'][] = (int) $m['user_id'];
                }
                if ($m['is_admin']) {
                    $r['admin_ids'][] = (int) $m['user_id'];
                }
            }
        }

        return $rows;
    }

    public function saveGroup(string $slug)
    {
        $c    = $this->chat();
        $sid  = (int) $this->school['id'];
        $id   = (int) $this->request->getPost('id');
        $name = trim((string) $this->request->getPost('name'));
        $kind = (string) $this->request->getPost('kind');
        if ($name === '' || mb_strlen($name) > 80) {
            return $this->json(['error' => 'Give the group a name (up to 80 characters).']);
        }
        if (! in_array($kind, ['members', 'designation', 'all'], true)) {
            return $this->json(['error' => 'Choose who is in the group.']);
        }
        $staffIds = array_map('intval', array_column(array_filter($c->staff(), static fn ($s) => $s['status'] === 'Active'), 'id'));
        $picked   = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('members')), $staffIds));
        $admins   = array_values(array_intersect(array_map('intval', (array) $this->request->getPost('admins')), $staffIds));
        $des      = array_values(array_unique(array_filter(array_map(static fn ($d) => mb_substr(trim((string) $d), 0, 60), (array) $this->request->getPost('designations')))));
        if ($kind === 'members' && ! $picked) {
            return $this->json(['error' => 'Pick at least one staff member.']);
        }
        if ($kind === 'designation' && ! $des) {
            return $this->json(['error' => 'Pick at least one designation.']);
        }
        $dupe = $this->db->table('chat_groups')->where(['school_id' => $sid, 'name' => $name])->where('id !=', $id)->countAllResults();
        if ($dupe) {
            return $this->json(['error' => 'There is already a group called “' . $name . '”.']);
        }
        $row = ['name' => $name, 'description' => mb_substr(trim((string) $this->request->getPost('description')), 0, 255) ?: null, 'kind' => $kind,
            'admins_only' => $this->request->getPost('admins_only') ? 1 : 0, 'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) $this->request->getPost('color')) ? $this->request->getPost('color') : null];

        $old = $id ? $this->db->table('chat_groups')->where(['id' => $id, 'school_id' => $sid])->get()->getRowArray() : null;
        if ($id && ! $old) {
            return $this->json(['error' => 'Group not found.']);
        }
        $this->db->transStart();
        if ($id) {
            $this->db->table('chat_groups')->where('id', $id)->update($row);
            $changes = [];
            foreach (['name' => 'name', 'description' => 'description', 'kind' => 'members', 'admins_only' => 'who can post'] as $k => $lab) {
                if ((string) $old[$k] !== (string) $row[$k]) {
                    $changes[] = $lab;
                }
            }
            $c->log('group_updated', $id, null, $changes ? 'Changed ' . implode(', ', $changes) . ($old['name'] !== $name ? ' (was “' . $old['name'] . '”)' : '') : 'Saved (members checked)');
        } else {
            $this->db->table('chat_groups')->insert($row + ['school_id' => $sid, 'created_by' => $this->me['id']]);
            $id = (int) $this->db->insertID();
            $c->log('group_created', $id, null, $name . ' · ' . ['members' => 'picked staff', 'designation' => 'designations: ' . implode(', ', $des), 'all' => 'all staff'][$kind]);
        }

        // designations
        $this->db->table('chat_group_designations')->where('group_id', $id)->delete();
        if ($kind === 'designation') {
            $this->db->table('chat_group_designations')->insertBatch(array_map(static fn ($d) => ['group_id' => $id, 'designation' => $d], $des));
        }

        // members: picked staff are 'manual'; for designation / all groups the picked ones are extra people on top
        $names = array_column($c->staff(), 'name', 'id');
        $have  = [];
        $added = $removed = [];
        foreach ($this->db->table('chat_members')->where('group_id', $id)->get()->getResultArray() as $m) {
            $have[(int) $m['user_id']] = $m;
        }
        foreach ($have as $u => $m) {
            if ($m['source'] === 'manual' && ! in_array($u, $picked, true)) {
                $this->db->table('chat_members')->where(['group_id' => $id, 'user_id' => $u])->delete();
                $removed[] = $names[$u] ?? '#' . $u;
                unset($have[$u]);
            } elseif ($m['source'] === 'auto' && $kind === 'members') {   // switched to picked staff: designation members not picked leave
                $this->db->table('chat_members')->where(['group_id' => $id, 'user_id' => $u])->delete();
                $removed[] = $names[$u] ?? '#' . $u;
                unset($have[$u]);
            }
        }
        foreach ($picked as $u) {
            if (! isset($have[$u])) {
                $this->db->table('chat_members')->insert(['group_id' => $id, 'user_id' => $u, 'source' => 'manual', 'added_by' => $this->me['id']]);
                $added[] = $names[$u] ?? '#' . $u;
            } elseif ($have[$u]['source'] !== 'manual') {
                $this->db->table('chat_members')->where(['group_id' => $id, 'user_id' => $u])->update(['source' => 'manual', 'added_by' => $this->me['id']]);
            }
        }
        if ($added) {
            $c->log('member_added', $id, null, Chat::people($added));
        }
        if ($removed) {
            $c->log('member_removed', $id, null, Chat::people($removed));
        }
        $c->sync($id);
        // group admins (can delete anyone's message; can post in “admins only” groups)
        $before = array_map('intval', array_column($this->db->table('chat_members')->select('user_id')->where(['group_id' => $id, 'is_admin' => 1])->get()->getResultArray(), 'user_id'));
        $this->db->table('chat_members')->where('group_id', $id)->update(['is_admin' => 0]);
        if ($admins) {
            $this->db->table('chat_members')->where('group_id', $id)->whereIn('user_id', $admins)->where('source !=', 'admin')->update(['is_admin' => 1]);
        }
        $after = array_map('intval', array_column($this->db->table('chat_members')->select('user_id')->where(['group_id' => $id, 'is_admin' => 1])->get()->getResultArray(), 'user_id'));
        $nm = static fn ($ids) => Chat::people(array_map(static fn ($u) => $names[$u] ?? '#' . $u, array_values($ids)));
        if ($x = array_diff($after, $before)) {
            $c->log('admin_added', $id, null, $nm($x));
        }
        if ($x = array_diff($before, $after)) {
            $c->log('admin_removed', $id, null, $nm($x));
        }
        $this->db->transComplete();

        $n = $this->db->table('chat_members')->where('group_id', $id)->where('source !=', 'admin')->countAllResults();

        return $this->json(['ok' => true, 'message' => "Group “{$name}” saved · {$n} members", 'groups' => $this->groupRows()]);
    }

    public function archiveGroup(string $slug, string $id)
    {
        $g = $this->db->table('chat_groups')->where(['id' => (int) $id, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $g) {
            return $this->json(['error' => 'Group not found.']);
        }
        $arch = ! $g['archived_at'];
        $this->db->table('chat_groups')->where('id', $g['id'])->update(['archived_at' => $arch ? date('Y-m-d H:i:s') : null]);
        $this->chat()->log($arch ? 'group_archived' : 'group_unarchived', (int) $g['id'], null, $g['name']);
        if (! $arch) {
            $this->chat()->sync((int) $g['id']);
        }

        return $this->json(['ok' => true, 'message' => $arch ? "“{$g['name']}” archived – staff no longer see it; the history is kept." : "“{$g['name']}” is back for its members.", 'groups' => $this->groupRows()]);
    }

    /** Only empty groups can be deleted, so no chat history is ever lost */
    public function deleteGroup(string $slug, string $id)
    {
        $g = $this->db->table('chat_groups')->where(['id' => (int) $id, 'school_id' => $this->school['id']])->get()->getRowArray();
        if (! $g) {
            return $this->json(['error' => 'Group not found.']);
        }
        if ($this->db->table('chat_messages')->where('group_id', $g['id'])->where('kind !=', 'system')->countAllResults()) {
            return $this->json(['error' => 'This group has messages, so it can only be archived (the chat history is kept).']);
        }
        $this->chat()->log('group_deleted', (int) $g['id'], null, $g['name']);
        $this->db->table('chat_groups')->where('id', $g['id'])->delete();

        return $this->json(['ok' => true, 'message' => "Group “{$g['name']}” deleted.", 'groups' => $this->groupRows()]);
    }

    /* ------------------------------------------------------------------- log */

    public const ACTIONS = ['sent' => 'Sent', 'deleted' => 'Deleted', 'undone' => 'Delete undone', 'restored' => 'Restored by admin', 'group_created' => 'Group created', 'group_updated' => 'Group changed',
        'member_added' => 'Member added', 'member_removed' => 'Member removed', 'admin_added' => 'Made group admin', 'admin_removed' => 'Group admin removed',
        'group_archived' => 'Group archived', 'group_unarchived' => 'Group un-archived', 'group_deleted' => 'Group deleted'];

    public function log(string $slug)
    {
        $groups = $this->db->table('chat_log')->select('group_id id, MAX(group_name) name')->where('school_id', $this->school['id'])->where('group_id IS NOT NULL')->groupBy('group_id')->orderBy('name')->get()->getResultArray();
        $people = $this->db->table('chat_log')->select('user_id id, MAX(user_name) name')->where('school_id', $this->school['id'])->where('user_id IS NOT NULL')->groupBy('user_id')->orderBy('name')->get()->getResultArray();

        return $this->render('staff_chat_log', ['title' => 'Staff Chat Log', 'page' => 'staff-chat-log', 'groups' => $groups, 'people' => $people, 'actions' => self::ACTIONS, 'group' => (int) $this->request->getGet('g')]);
    }

    public function logList(string $slug)
    {
        $r = $this->request;
        $b = $this->db->table('chat_log l')->select('l.*, m.kind msg_kind, m.deleted_at msg_deleted, (m.file_path IS NOT NULL) has_file', false)
            ->join('chat_messages m', 'm.id = l.message_id', 'left')->where('l.school_id', $this->school['id']);
        if ($g = (int) $r->getGet('group')) {
            $b->where('l.group_id', $g);
        }
        if ($u = (int) $r->getGet('user')) {
            $b->where('l.user_id', $u);
        }
        $a = (string) $r->getGet('action');
        if ($a === 'messages') {
            $b->whereIn('l.action', ['sent', 'deleted', 'undone', 'restored']);
        } elseif ($a === 'groups') {
            $b->whereNotIn('l.action', ['sent', 'deleted', 'undone', 'restored']);
        } elseif (isset(self::ACTIONS[$a])) {
            $b->where('l.action', $a);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->getGet('from'))) {
            $b->where('l.created_at >=', $r->getGet('from') . ' 00:00:00');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $r->getGet('to'))) {
            $b->where('l.created_at <=', $r->getGet('to') . ' 23:59:59');
        }
        $acts = self::ACTIONS;

        return ServerTable::respond($b, [
            'search'  => ['l.user_name', 'l.group_name', 'l.detail', 'l.file_name'],
            'sort'    => ['created_at' => 'l.id', 'user_name' => 'l.user_name', 'group_name' => 'l.group_name', 'action' => 'l.action'],
            'default' => ['l.id', 'DESC'],
            'file'    => 'staff-chat-log-' . strtolower($this->school['code']),
            'csv'     => ['When' => 'created_at', 'Group' => 'group_name', 'Who' => 'user_name', 'Action' => fn ($x) => $acts[$x['action']] ?? $x['action'], 'Message / detail' => 'detail', 'File' => 'file_name', 'Message no.' => 'message_id', 'IP' => 'ip'],
        ]);
    }
}
