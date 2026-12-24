<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Firebase push notifications for the mobile app.
 *  - school_integrations: per school keys (Firebase service-account JSON kept encrypted; only project id / client email shown)
 *  - app_devices: phones that can receive pushes (FCM token per signed-in device)
 *  - push_queue: notifications waiting / sent / failed (sent by the request that queued them, the rest by `php spark push:send`)
 */
class Firebase extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        $this->db->query("CREATE TABLE school_integrations (
            school_id INT UNSIGNED NOT NULL,
            kind VARCHAR(30) NOT NULL,
            public_json TEXT NULL,
            secret_blob MEDIUMTEXT NULL,
            settings TEXT NULL,
            updated_by INT UNSIGNED NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (school_id, kind)
        ) $o");
        $this->db->query("CREATE TABLE app_devices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            token_id INT UNSIGNED NULL,
            fcm_token VARCHAR(512) NOT NULL,
            fcm_hash CHAR(64) NOT NULL,
            platform VARCHAR(20) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY ad_hash (fcm_hash),
            KEY ad_user (user_id),
            KEY ad_token (token_id)
        ) $o");
        $this->db->query("CREATE TABLE push_queue (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            device_id INT UNSIGNED NOT NULL,
            title VARCHAR(150) NOT NULL,
            body VARCHAR(500) NULL,
            data_json TEXT NULL,
            status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
            tries TINYINT UNSIGNED NOT NULL DEFAULT 0,
            error VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL,
            KEY pq_status (status, id),
            KEY pq_school (school_id, created_at)
        ) $o");
    }

    public function down()
    {
        $this->forge->dropTable('push_queue', true);
        $this->forge->dropTable('app_devices', true);
        $this->forge->dropTable('school_integrations', true);
    }
}
