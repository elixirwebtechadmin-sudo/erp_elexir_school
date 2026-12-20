<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * School ↔ staff chat: groups made by the admin (picked staff, by designation, or all staff), messages with photos
 * and PDFs, delete with undo, and a complete log of everything that happened.
 */
class StaffChat extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE chat_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            name VARCHAR(80) NOT NULL,
            description VARCHAR(255) NULL,
            kind ENUM('members','designation','all') NOT NULL DEFAULT 'members' COMMENT 'members: picked staff; designation: staff with these designations (kept up to date); all: every staff member',
            admins_only TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'only admins can post (announcements)',
            color VARCHAR(7) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            archived_at DATETIME NULL,
            KEY ix_school (school_id),
            CONSTRAINT fk_cg_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE chat_group_designations (
            group_id INT UNSIGNED NOT NULL,
            designation VARCHAR(60) NOT NULL,
            PRIMARY KEY (group_id, designation),
            CONSTRAINT fk_cgd_group FOREIGN KEY (group_id) REFERENCES chat_groups (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE chat_members (
            group_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            source ENUM('manual','auto','admin') NOT NULL DEFAULT 'manual' COMMENT 'auto: added by designation / all staff; admin: a school admin reading (not a listed member)',
            is_admin TINYINT(1) NOT NULL DEFAULT 0,
            last_read_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            added_by INT UNSIGNED NULL,
            added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (group_id, user_id),
            KEY ix_user (user_id),
            CONSTRAINT fk_cm_group FOREIGN KEY (group_id) REFERENCES chat_groups (id) ON DELETE CASCADE,
            CONSTRAINT fk_cm_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE chat_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            group_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NULL,
            kind ENUM('text','image','file','system') NOT NULL DEFAULT 'text',
            body TEXT NULL,
            file_path VARCHAR(255) NULL,
            thumb_path VARCHAR(255) NULL,
            file_name VARCHAR(180) NULL,
            file_size INT UNSIGNED NULL,
            file_mime VARCHAR(60) NULL,
            width SMALLINT UNSIGNED NULL,
            height SMALLINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
            deleted_at DATETIME NULL,
            deleted_by INT UNSIGNED NULL,
            KEY ix_group (group_id, id),
            KEY ix_changed (group_id, updated_at),
            CONSTRAINT fk_cmsg_group FOREIGN KEY (group_id) REFERENCES chat_groups (id) ON DELETE CASCADE,
            CONSTRAINT fk_cmsg_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // the log keeps its own copy of names and text, so it stays complete even if a message, group or user goes
        $this->db->query("CREATE TABLE chat_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            group_id INT UNSIGNED NULL,
            group_name VARCHAR(80) NULL,
            message_id BIGINT UNSIGNED NULL,
            user_id INT UNSIGNED NULL,
            user_name VARCHAR(120) NULL,
            action VARCHAR(30) NOT NULL,
            detail TEXT NULL,
            file_name VARCHAR(180) NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_school (school_id, id),
            KEY ix_group (group_id, id),
            KEY ix_message (message_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        foreach (['chat_log', 'chat_messages', 'chat_members', 'chat_group_designations', 'chat_groups'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
