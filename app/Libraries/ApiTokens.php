<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Bearer tokens for the mobile app. The plain token is shown to the app once; only its SHA-256 is stored.
 * ApiTokens::$user holds the signed-in user (same array as session('school_user')) for the current API request.
 */
class ApiTokens
{
    public const DAYS      = 90;
    public const MAX_PER_USER = 10;

    /** signed-in user of this API request (null = not an API request) */
    public static ?array $user = null;
    public static ?array $token = null;

    public static function issue(BaseConnection $db, array $sess, string $device, string $platform, string $ip): array
    {
        $plain = 'ewt_' . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $exp   = date('Y-m-d H:i:s', time() + self::DAYS * 86400);
        $db->table('api_tokens')->insert(['school_id' => $sess['school_id'], 'user_id' => $sess['id'], 'token_hash' => hash('sha256', $plain),
            'device' => mb_substr($device, 0, 120) ?: null, 'platform' => mb_substr($platform, 0, 20) ?: null, 'ip' => $ip, 'expires_at' => $exp, 'last_used_at' => date('Y-m-d H:i:s')]);
        // keep the newest devices only
        $old = $db->query('SELECT id FROM api_tokens WHERE user_id = ? AND revoked_at IS NULL ORDER BY id DESC LIMIT 100 OFFSET ' . self::MAX_PER_USER, [$sess['id']])->getResultArray();
        $old && $db->table('api_tokens')->whereIn('id', array_column($old, 'id'))->update(['revoked_at' => date('Y-m-d H:i:s')]);

        return ['token' => $plain, 'expires_at' => $exp];
    }

    /** Bearer token from the request header, or null */
    public static function bearer(\CodeIgniter\HTTP\RequestInterface $request): ?string
    {
        $h = $request->getHeaderLine('Authorization');

        return preg_match('/^Bearer\s+(ewt_[A-Za-z0-9_-]{20,})$/', trim($h), $m) ? $m[1] : null;
    }

    /** [token row, user array] for a valid token, else null. Also slides the expiry and notes last use. */
    public static function resolve(BaseConnection $db, string $plain): ?array
    {
        $t = $db->table('api_tokens')->where('token_hash', hash('sha256', $plain))->get()->getRowArray();
        if (! $t || $t['revoked_at'] || strtotime($t['expires_at']) < time()) {
            return null;
        }
        $u = $db->query('SELECT u.*, r.role_key, r.name role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.school_id = ?', [$t['user_id'], $t['school_id']])->getRowArray();
        $s = $db->table('schools')->where('id', $t['school_id'])->get()->getRowArray();
        if (! $u || ! $s || $u['status'] !== 'Active' || $s['status'] !== 'Active') {
            return null;
        }
        if (! $t['last_used_at'] || strtotime($t['last_used_at']) < time() - 300) {
            $db->table('api_tokens')->where('id', $t['id'])->update(['last_used_at' => date('Y-m-d H:i:s'), 'expires_at' => date('Y-m-d H:i:s', time() + self::DAYS * 86400)]);
        }

        return [$t, SchoolLogins::sessionUser($db, $s, $u), $s];
    }

    public static function revoke(BaseConnection $db, int $tokenId): void
    {
        $db->table('api_tokens')->where('id', $tokenId)->update(['revoked_at' => date('Y-m-d H:i:s')]);
        $db->table('api_sso_codes')->where('token_id', $tokenId)->delete();
        $db->tableExists('app_devices') && $db->table('app_devices')->where('token_id', $tokenId)->delete();   // no pushes to a signed-out phone
    }

    /** After a password change or reset: sign the user out of the app on every device (except, optionally, this one) */
    public static function revokeUser(BaseConnection $db, int $userId, ?int $keepTokenId = null): void
    {
        $b = $db->table('api_tokens')->where('user_id', $userId)->where('revoked_at', null);
        $keepTokenId && $b->where('id !=', $keepTokenId);
        $ids = array_column((clone $b)->select('id')->get()->getResultArray(), 'id');
        $b->update(['revoked_at' => date('Y-m-d H:i:s')]);
        $ids && $db->tableExists('app_devices') && $db->table('app_devices')->whereIn('token_id', $ids)->delete();
    }

    /** One-time code to open a web page signed in (60 seconds, single use) */
    public static function ssoCode(BaseConnection $db, int $tokenId, string $path, ?int $child): string
    {
        $db->table('api_sso_codes')->where('expires_at <', date('Y-m-d H:i:s', time() - 3600))->delete();
        $plain = bin2hex(random_bytes(24));
        $db->table('api_sso_codes')->insert(['code_hash' => hash('sha256', $plain), 'token_id' => $tokenId, 'path' => $path, 'child_id' => $child, 'expires_at' => date('Y-m-d H:i:s', time() + 60)]);

        return $plain;
    }
}
