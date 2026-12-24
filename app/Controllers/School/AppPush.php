<?php

namespace App\Controllers\School;

use App\Libraries\Permissions;
use App\Libraries\Push;

/**
 * Configuration → App & Push: the Firebase service-account key (JSON upload, kept encrypted), which events send a
 * push to the mobile app, a connection check, a test notification and recent pushes. School admins only.
 */
class AppPush extends BaseSchool
{
    private function guard()
    {
        return Permissions::$current === null ? null : $this->json(['error' => 'Only the school admin can change app keys.']);
    }

    private function push(): Push
    {
        return new Push($this->db, (int) $this->school['id']);
    }

    public function index(string $slug)
    {
        if (Permissions::$current !== null) {
            return redirect()->to($this->url())->with('error', 'Only the school admin can open App & Push.');
        }
        $sid = (int) $this->school['id'];
        $dev = $this->db->query('SELECT r.role_key, COUNT(*) n FROM app_devices d JOIN users u ON u.id = d.user_id JOIN roles r ON r.id = u.role_id WHERE d.school_id = ? GROUP BY r.role_key', [$sid])->getResultArray();
        $by  = $this->push()->info()['updated_by'] ?? null;

        return $this->render('app_push', ['title' => 'App & Push (Firebase)', 'page' => 'app-push', 'info' => $this->push()->info(), 'settings' => $this->push()->settings(), 'events' => Push::EVENTS,
            'devices' => array_column($dev, 'n', 'role_key'), 'byName' => $by ? ($this->db->table('users')->select('name')->where('id', $by)->get()->getRow()->name ?? null) : null,
            'mine' => $this->db->table('app_devices')->where(['school_id' => $sid, 'user_id' => $this->me['id']])->countAllResults(),
            'recent' => $this->db->query('SELECT q.title, q.status, q.error, q.created_at, q.sent_at, u.name FROM push_queue q LEFT JOIN users u ON u.id = q.user_id WHERE q.school_id = ? ORDER BY q.id DESC LIMIT 30', [$sid])->getResultArray(),
            'counts' => $this->db->query('SELECT status, COUNT(*) n FROM push_queue WHERE school_id = ? AND created_at >= ? GROUP BY status', [$sid, date('Y-m-d H:i:s', strtotime('-7 days'))])->getResultArray()]);
    }

    /** Upload the service-account JSON (Firebase console → Project settings → Service accounts → Generate new private key) */
    public function upload(string $slug)
    {
        if ($g = $this->guard()) {
            return $g;
        }
        $f = $this->request->getFile('key');
        if (! $f || ! $f->isValid()) {
            return $this->json(['error' => 'Choose the .json key file.']);
        }
        if ($f->getSize() > 20 * 1024) {
            return $this->json(['error' => 'That file is too big for a Firebase key (most are about 2 KB).']);
        }
        $json = (string) file_get_contents($f->getTempName());
        @unlink($f->getTempName());
        if ($err = $this->push()->saveServiceAccount($json, (int) $this->me['id'])) {
            return $this->json(['error' => $err]);
        }
        [$tok, $msg] = $this->push()->accessToken(true);

        return $this->json(['ok' => true, 'message' => 'Firebase key saved (encrypted).' . ($tok ? ' Connection to Google works.' : ' But: ' . $msg), 'warn' => $tok ? null : $msg]);
    }

    public function check(string $slug)
    {
        if ($g = $this->guard()) {
            return $g;
        }
        [$tok, $msg] = $this->push()->accessToken(true);

        return $this->json($tok ? ['ok' => true, 'message' => 'Connected to Firebase project ' . $msg . '.'] : ['error' => $msg]);
    }

    /** Test notification to the admin's own phones (signed in to the app) */
    public function test(string $slug)
    {
        if ($g = $this->guard()) {
            return $g;
        }
        $p = $this->push();
        $n = $p->toUsers([(int) $this->me['id']], 'Test from ' . ($this->school['short_name'] ?: $this->school['name']), 'Push notifications are working. 🎉', ['type' => 'test']);
        if (! $n) {
            return $this->json(['error' => $p->info() ? 'Your phone is not registered yet: sign in to the school app (Staff tab) and allow notifications, then try again.' : 'Upload the Firebase key first.']);
        }
        $r = Push::process($this->db, (int) $this->school['id'], 8);

        return $this->json($r['sent'] ? ['ok' => true, 'message' => 'Sent to ' . $r['sent'] . ' phone(s).'] : ['error' => 'Not sent: ' . ($this->db->table('push_queue')->select('error')->where('school_id', $this->school['id'])->orderBy('id', 'DESC')->get()->getRow()->error ?? 'unknown error')]);
    }

    public function settings(string $slug)
    {
        if ($g = $this->guard()) {
            return $g;
        }
        $this->push()->saveSettings((bool) $this->request->getPost('enabled'), (array) $this->request->getPost('events'), (int) $this->me['id']);

        return $this->json(['ok' => true, 'message' => 'Push settings saved']);
    }

    public function remove(string $slug)
    {
        if ($g = $this->guard()) {
            return $g;
        }
        $this->push()->remove((int) $this->me['id']);

        return $this->json(['ok' => true, 'message' => 'Firebase key removed. No push notifications will be sent.']);
    }
}
