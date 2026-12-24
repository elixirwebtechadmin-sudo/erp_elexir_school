<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Push notifications to the mobile app through Firebase Cloud Messaging (HTTP v1).
 *
 * The school uploads its Firebase **service-account JSON** in Configuration → App & Push. The private key is kept
 * encrypted (Secrets); a short-lived Google access token is made from it (signed JWT) and cached for 50 minutes.
 * Notifications are queued (push_queue) and sent by the request that queued them (a few seconds at most) and
 * by `php spark push:send` every minute for the rest.
 */
class Push
{
    public const EVENTS = [
        'homework' => 'Homework & diary sent to students',
        'notices'  => 'Circulars & notices',
        'messages' => 'Messages to families',
        'leave'    => 'Leave approved / rejected (to the staff member)',
    ];

    public function __construct(private BaseConnection $db, private int $school)
    {
    }

    /* ---------------------------------------------------------------- settings */

    public function row(): ?array
    {
        return $this->db->table('school_integrations')->where(['school_id' => $this->school, 'kind' => 'firebase'])->get()->getRowArray();
    }

    /** What the admin page may show (never the private key) */
    public function info(): ?array
    {
        $r = $this->row();
        if (! $r || ! $r['secret_blob']) {
            return null;
        }

        return (json_decode((string) $r['public_json'], true) ?: []) + ['updated_at' => $r['updated_at'], 'updated_by' => $r['updated_by']];
    }

    public function settings(): array
    {
        $s = json_decode((string) ($this->row()['settings'] ?? ''), true) ?: [];

        return ['enabled' => (bool) ($s['enabled'] ?? true), 'events' => array_values(array_intersect(array_keys(self::EVENTS), (array) ($s['events'] ?? array_keys(self::EVENTS))))];
    }

    public function saveSettings(bool $enabled, array $events, int $by): void
    {
        $set = json_encode(['enabled' => $enabled, 'events' => array_values(array_intersect(array_keys(self::EVENTS), $events))]);
        if ($this->row()) {
            $this->db->table('school_integrations')->where(['school_id' => $this->school, 'kind' => 'firebase'])->update(['settings' => $set, 'updated_by' => $by, 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $this->db->table('school_integrations')->insert(['school_id' => $this->school, 'kind' => 'firebase', 'settings' => $set, 'updated_by' => $by, 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    /** Check an uploaded service-account JSON; [public info, error] */
    public static function parseServiceAccount(string $json): array
    {
        $j = json_decode($json, true);
        if (! is_array($j)) {
            return [null, 'This is not a JSON file.'];
        }
        if (($j['type'] ?? '') !== 'service_account') {
            return [null, isset($j['project_info']) ? 'This is the app file (google-services.json). Upload the service-account key instead: Firebase console → Project settings → Service accounts → Generate new private key.' : 'This is not a Firebase service-account key (its "type" must be "service_account").'];
        }
        foreach (['project_id', 'client_email', 'private_key'] as $k) {
            if (empty($j[$k]) || ! is_string($j[$k])) {
                return [null, 'The key file has no ' . $k . '.'];
            }
        }
        if (! preg_match('/^[a-z0-9-]{4,40}$/', $j['project_id']) || ! filter_var($j['client_email'], FILTER_VALIDATE_EMAIL)) {
            return [null, 'The project id or client email in the file is not valid.'];
        }
        $k = openssl_pkey_get_private($j['private_key']);
        if (! $k) {
            return [null, 'The private key in the file cannot be read. Download a new key from Firebase.'];
        }

        return [['project_id' => $j['project_id'], 'client_email' => $j['client_email'], 'key_id' => substr((string) ($j['private_key_id'] ?? ''), -6)], null];
    }

    public function saveServiceAccount(string $json, int $by): ?string
    {
        [$pub, $err] = self::parseServiceAccount($json);
        if ($err) {
            return $err;
        }
        $j    = json_decode($json, true);
        $keep = json_encode(['project_id' => $j['project_id'], 'client_email' => $j['client_email'], 'private_key' => $j['private_key'], 'private_key_id' => $j['private_key_id'] ?? null]);
        $row  = ['public_json' => json_encode($pub + ['uploaded_at' => date('Y-m-d H:i:s')]), 'secret_blob' => Secrets::encrypt($keep), 'updated_by' => $by, 'updated_at' => date('Y-m-d H:i:s')];
        if ($this->row()) {
            $this->db->table('school_integrations')->where(['school_id' => $this->school, 'kind' => 'firebase'])->update($row);
        } else {
            $this->db->table('school_integrations')->insert($row + ['school_id' => $this->school, 'kind' => 'firebase', 'settings' => json_encode(['enabled' => true, 'events' => array_keys(self::EVENTS)])]);
        }
        cache()->delete($this->cacheKey());

        return null;
    }

    public function remove(int $by): void
    {
        $this->db->table('school_integrations')->where(['school_id' => $this->school, 'kind' => 'firebase'])->update(['public_json' => null, 'secret_blob' => null, 'updated_by' => $by, 'updated_at' => date('Y-m-d H:i:s')]);
        cache()->delete($this->cacheKey());
    }

    /* ---------------------------------------------------------------- Google access token */

    private function cacheKey(): string
    {
        return 'fcm_token_' . $this->school;
    }

    private function account(): ?array
    {
        $r = $this->row();
        $p = $r && $r['secret_blob'] ? Secrets::decrypt($r['secret_blob']) : null;

        return $p ? json_decode($p, true) : null;
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function http(string $url, array $headers, string $body): array
    {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5]);
        $res  = curl_exec($c);
        $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        $err  = curl_error($c);
        curl_close($c);

        return [$code, $res === false ? null : json_decode((string) $res, true), $err];
    }

    /** [access token, project id] or [null, error] */
    public function accessToken(bool $fresh = false): array
    {
        $a = $this->account();
        if (! $a) {
            return [null, 'Firebase is not set up: upload the service-account key in Configuration → App & Push.'];
        }
        if (! $fresh && ($t = cache($this->cacheKey()))) {
            return [$t, $a['project_id']];
        }
        $now = time();
        $url = (string) env('firebase.tokenUrl', 'https://oauth2.googleapis.com/token');
        $jwt = self::b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $a['private_key_id'] ?? null])) . '.' . self::b64(json_encode([
            'iss' => $a['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging', 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
        ]));
        $key = openssl_pkey_get_private($a['private_key']);
        if (! $key || ! openssl_sign($jwt, $sig, $key, OPENSSL_ALGO_SHA256)) {
            return [null, 'The saved private key cannot sign. Upload a new key.'];
        }
        [$code, $j, $err] = self::http($url, ['Content-Type: application/x-www-form-urlencoded'], http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt . '.' . self::b64($sig)]));
        if ($code !== 200 || empty($j['access_token'])) {
            return [null, $err ? 'Could not reach Google: ' . $err : 'Google refused the key: ' . ($j['error_description'] ?? $j['error'] ?? 'HTTP ' . $code) . '. Check the key is active in Firebase / Google Cloud.'];
        }
        cache()->save($this->cacheKey(), $j['access_token'], min(3000, max(60, (int) ($j['expires_in'] ?? 3600) - 300)));

        return [$j['access_token'], $a['project_id']];
    }

    /* ---------------------------------------------------------------- devices & queue */

    public static function registerDevice(BaseConnection $db, array $user, ?int $tokenId, string $fcm, string $platform): void
    {
        $h   = hash('sha256', $fcm);
        $row = ['school_id' => $user['school_id'], 'user_id' => $user['id'], 'token_id' => $tokenId, 'fcm_token' => $fcm, 'platform' => mb_substr($platform, 0, 20), 'updated_at' => date('Y-m-d H:i:s')];
        if ($db->table('app_devices')->where('fcm_hash', $h)->countAllResults()) {
            $db->table('app_devices')->where('fcm_hash', $h)->update($row);   // the phone changed hands / signed in again
        } else {
            $db->table('app_devices')->insert($row + ['fcm_hash' => $h]);
        }
    }

    public function enabledFor(string $event): bool
    {
        $s = $this->settings();

        return $s['enabled'] && in_array($event, $s['events'], true) && $this->info() !== null;
    }

    /** Queue a notification to every app device of these users; returns how many phones */
    public function toUsers(array $userIds, string $title, string $body, array $data = [], ?string $event = null): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (! $userIds || ($event && ! $this->enabledFor($event)) || (! $event && ! $this->info())) {
            return 0;
        }
        $n = 0;
        foreach (array_chunk($userIds, 500) as $chunk) {
            $devs = $this->db->table('app_devices')->select('id, user_id')->where('school_id', $this->school)->whereIn('user_id', $chunk)->get()->getResultArray();
            $rows = array_map(fn ($d) => ['school_id' => $this->school, 'user_id' => $d['user_id'], 'device_id' => $d['id'], 'title' => mb_substr($title, 0, 150), 'body' => mb_substr($body, 0, 500) ?: null,
                'data_json' => $data ? json_encode(array_map('strval', $data)) : null], $devs);
            foreach (array_chunk($rows, 500) as $r) {
                $this->db->table('push_queue')->insertBatch($r);
            }
            $n += count($rows);
        }

        return $n;
    }

    /** Families of these enrollments: the students' own logins and their parents' logins */
    public function familyUsers(array $enrollmentIds): array
    {
        if (! $enrollmentIds) {
            return [];
        }
        $in = implode(',', array_map('intval', $enrollmentIds));

        return array_map('intval', array_column($this->db->query('SELECT st.user_id u FROM student_enrollments e JOIN students st ON st.id = e.student_id WHERE e.id IN (' . $in . ') AND st.user_id IS NOT NULL
            UNION SELECT g.user_id FROM student_enrollments e JOIN student_guardians sg ON sg.student_id = e.student_id JOIN guardians g ON g.id = sg.guardian_id WHERE e.id IN (' . $in . ') AND g.user_id IS NOT NULL')->getResultArray(), 'u'));
    }

    /** Send queued notifications (this school only when $school given); stops after $seconds */
    public static function process(BaseConnection $db, ?int $school = null, int $seconds = 4, int $limit = 500): array
    {
        $done  = ['sent' => 0, 'failed' => 0];
        $start = microtime(true);
        $b     = $db->table('push_queue q')->select('q.*, d.fcm_token, d.platform')->join('app_devices d', 'd.id = q.device_id', 'left')->where('q.status', 'queued')->orderBy('q.id')->limit($limit);
        $school && $b->where('q.school_id', $school);
        $byS = [];
        foreach ($b->get()->getResultArray() as $q) {
            $byS[(int) $q['school_id']][] = $q;
        }
        foreach ($byS as $sid => $items) {
            $p = new self($db, $sid);
            [$tok, $project] = $p->accessToken();
            if (! $tok) {
                $db->table('push_queue')->whereIn('id', array_column($items, 'id'))->update(['status' => 'failed', 'error' => mb_substr((string) $project, 0, 255)]);
                $done['failed'] += count($items);
                continue;
            }
            $url = rtrim((string) env('firebase.fcmUrl', 'https://fcm.googleapis.com'), '/') . '/v1/projects/' . $project . '/messages:send';
            foreach (array_chunk($items, 25) as $batch) {
                if (microtime(true) - $start > $seconds) {
                    return $done;
                }
                $mh = curl_multi_init();
                $hs = [];
                foreach ($batch as $q) {
                    if (! $q['fcm_token']) {
                        $db->table('push_queue')->where('id', $q['id'])->update(['status' => 'failed', 'error' => 'Device removed']);
                        $done['failed']++;
                        continue;
                    }
                    $data = json_decode((string) $q['data_json'], true) ?: [];
                    $msg  = ['message' => ['token' => $q['fcm_token'], 'notification' => ['title' => $q['title'], 'body' => (string) $q['body']], 'data' => (object) $data,
                        'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'school']], 'apns' => ['payload' => ['aps' => ['sound' => 'default']]]]];
                    $c = curl_init($url);
                    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($msg), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5,
                        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok, 'Content-Type: application/json']]);
                    curl_multi_add_handle($mh, $c);
                    $hs[] = [$c, $q];
                }
                do {
                    $st = curl_multi_exec($mh, $run);
                    $run && curl_multi_select($mh, 1.0);
                } while ($run && $st === CURLM_OK);
                foreach ($hs as [$c, $q]) {
                    $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
                    $res  = json_decode((string) curl_multi_getcontent($c), true);
                    curl_multi_remove_handle($mh, $c);
                    curl_close($c);
                    if ($code === 200) {
                        $db->table('push_queue')->where('id', $q['id'])->update(['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s'), 'tries' => $q['tries'] + 1]);
                        $done['sent']++;
                        continue;
                    }
                    $why = (string) ($res['error']['details'][0]['errorCode'] ?? $res['error']['status'] ?? ('HTTP ' . $code));
                    // the app was removed / signed out on that phone: forget the device
                    if (in_array($why, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true) || $code === 404) {
                        $db->table('app_devices')->where('id', $q['device_id'])->delete();
                    }
                    $retry = in_array($code, [0, 429, 500, 502, 503], true) && $q['tries'] < 3;
                    if ($code === 401) {
                        cache()->delete('fcm_token_' . $sid);
                        $retry = $q['tries'] < 2;
                    }
                    $db->table('push_queue')->where('id', $q['id'])->update(['status' => $retry ? 'queued' : 'failed', 'tries' => $q['tries'] + 1, 'error' => mb_substr($why . (isset($res['error']['message']) ? ': ' . $res['error']['message'] : ''), 0, 255)]);
                    $retry || $done['failed']++;
                }
                curl_multi_close($mh);
            }
        }

        return $done;
    }
}
