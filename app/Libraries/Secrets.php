<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Encrypts keys saved from the admin panel (libsodium secretbox).
 * Key: `secrets.key` in .env (64 hex characters) – or, if not set, a random key created once in writable/keys/secrets.key.
 * Losing the key only means re-uploading the keys; never commit it.
 */
class Secrets
{
    private static function key(): string
    {
        $hex = (string) env('secrets.key', '');
        if (preg_match('/^[a-f0-9]{64}$/i', $hex)) {
            return sodium_hex2bin($hex);
        }
        $dir  = WRITEPATH . 'keys';
        $file = $dir . '/secrets.key';
        if (! is_file($file)) {
            is_dir($dir) || mkdir($dir, 0700, true);
            @file_put_contents($dir . '/index.html', '');
            if (file_put_contents($file, sodium_bin2hex(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)), LOCK_EX) === false) {
                throw new RuntimeException('Could not create the encryption key in writable/keys.');
            }
            @chmod($file, 0600);
        }
        $k = trim((string) file_get_contents($file));
        if (! preg_match('/^[a-f0-9]{64}$/i', $k)) {
            throw new RuntimeException('writable/keys/secrets.key is damaged.');
        }

        return sodium_hex2bin($k);
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function decrypt(string $blob): ?string
    {
        if (! str_starts_with($blob, 'v1:')) {
            return null;
        }
        $raw = base64_decode(substr($blob, 3), true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + 16) {
            return null;
        }
        $out = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());

        return $out === false ? null : $out;
    }
}
