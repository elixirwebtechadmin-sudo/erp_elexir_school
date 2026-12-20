<?php

namespace App\Controllers\Concerns;

use App\Libraries\StaffChat;

/**
 * Chat endpoints shared by the school admin panel (School\StaffChat) and the staff portal (Staff\Chat).
 * The using controller provides chat(): StaffChat and reply(array): Response (JSON with the next CSRF token).
 */
trait ChatEndpoints
{
    abstract protected function chat(): StaffChat;

    abstract protected function reply(array $data);

    /** Group list + (when a group is open) new and changed messages; also moves the read marker */
    public function poll(string $slug)
    {
        $c = $this->chat();
        session()->close();   // don't hold the session lock while polling
        $gid = (int) $this->request->getGet('g');
        $out = ['now' => $c->now()];
        if ($this->request->getGet('list')) {
            if (! cache()->get('chat_sync_' . $c->isAdmin . '_' . session('school_user')['school_id'])) {   // designation groups: re-check once a minute
                $c->sync();
                cache()->save('chat_sync_' . $c->isAdmin . '_' . session('school_user')['school_id'], 1, 60);
            }
            $out['groups'] = $c->groups();
        }
        if ($gid) {
            $g = $c->group($gid);
            if (! $g) {
                return $this->reply($out + ['gone' => true]);
            }
            if ($this->request->getGet('open')) {
                $out += $c->messages($g) + ['group' => $this->groupInfo($c, $g)];
            } else {
                $out += $c->changes($g, (int) $this->request->getGet('after'), (string) $this->request->getGet('since'));
            }
            $read = (int) $this->request->getGet('read');
            if ($read) {
                $c->setRead($gid, $read);
            }
        }

        return $this->reply($out);
    }

    public function older(string $slug)
    {
        $c = $this->chat();
        session()->close();
        $g = $c->group((int) $this->request->getGet('g'));

        return $g ? $this->reply($c->messages($g, (int) $this->request->getGet('before'))) : $this->reply(['error' => 'Group not found.']);
    }

    private function groupInfo(StaffChat $c, array $g): array
    {
        return ['id' => (int) $g['id'], 'name' => $g['name'], 'desc' => $g['description'], 'kind' => $g['kind'], 'can_post' => $g['can_post'], 'mod' => $g['mod'],
            'admins_only' => (bool) $g['admins_only'], 'archived' => (bool) $g['archived_at'], 'members' => $c->members((int) $g['id'])];
    }

    public function send(string $slug)
    {
        $c = $this->chat();
        $g = $c->group((int) $this->request->getPost('g'));
        if (! $g) {
            return $this->reply(['error' => 'Group not found.']);
        }
        $f = $this->request->getFile('file');

        return $this->reply($c->send($g, (string) $this->request->getPost('text'), $f));
    }

    public function deleteMessage(string $slug, string $id)
    {
        return $this->reply($this->chat()->delete((int) $id));
    }

    public function restoreMessage(string $slug, string $id)
    {
        return $this->reply($this->chat()->restore((int) $id));
    }

    public function seen(string $slug, string $id)
    {
        $s = $this->chat()->seen((int) $id);

        return $this->reply($s ?? ['error' => 'Message not found.']);
    }

    public function file(string $slug, string $id)
    {
        $f = $this->chat()->filePath((int) $id, (bool) $this->request->getGet('thumb'));
        if (! $f) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File not found');
        }
        session()->close();
        $r = $this->response->download($f['path'], null)->setFileName($f['name'])->setContentType($f['mime'])
            ->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('Cache-Control', 'private, max-age=86400');

        return $this->request->getGet('dl') ? $r : $r->inline();
    }
}
