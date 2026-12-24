<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Mobile app sign-in.
 *  - api_tokens: one per signed-in device; only a SHA-256 hash of the token is kept, expires after 90 days unused, revoked at sign-out
 *  - api_sso_codes: one-time codes (60 seconds) that turn an app token into a normal web session for the in-app browser (staff panel, report cards…)
 */
class ApiTokens extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        $this->db->query("CREATE TABLE api_tokens (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL,
            device VARCHAR(120) NULL,
            platform VARCHAR(20) NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_used_at DATETIME NULL,
            expires_at DATETIME NOT NULL,
            revoked_at DATETIME NULL,
            UNIQUE KEY at_hash (token_hash),
            KEY at_user (user_id)
        ) $o");
        $this->db->query("CREATE TABLE api_sso_codes (
            code_hash CHAR(64) NOT NULL PRIMARY KEY,
            token_id INT UNSIGNED NOT NULL,
            path VARCHAR(255) NOT NULL,
            child_id INT UNSIGNED NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL
        ) $o");
    }

    public function down()
    {
        $this->forge->dropTable('api_sso_codes', true);
        $this->forge->dropTable('api_tokens', true);
    }
}
