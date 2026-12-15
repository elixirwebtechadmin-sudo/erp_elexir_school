<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Communication: circulars, notices, assignments, homework, diary notes and messages from the school to families.
 * Each message is copied to every student it is sent to (message_recipients) at the moment it is sent, so the school
 * can see exactly who saw it in their list, who opened it (and how often), and who replied.
 */
class Communication extends Migration
{
    public function up()
    {
        $db = $this->db;
        $db->query("CREATE TABLE messages (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id      INT UNSIGNED NOT NULL,
            session_id     SMALLINT UNSIGNED NOT NULL,
            type           ENUM('message','circular','notice','assignment','homework','diary') NOT NULL,
            subject_id     INT UNSIGNED NULL,
            title          VARCHAR(200) NOT NULL,
            body_html      MEDIUMTEXT NULL,
            audience       ENUM('school','sections','students') NOT NULL,
            audience_label VARCHAR(255) NOT NULL,
            recipients     INT UNSIGNED NOT NULL DEFAULT 0,
            reply_allowed  TINYINT(1) NOT NULL DEFAULT 0,
            reply_due      DATETIME NULL,
            sent_by        INT UNSIGNED NULL,
            sent_at        DATETIME NOT NULL,
            status         ENUM('Sent','Trash') NOT NULL DEFAULT 'Sent',
            trashed_at     DATETIME NULL,
            KEY ix_list (school_id, status, type, sent_at),
            FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL
        ) ENGINE=InnoDB");
        $db->query('CREATE TABLE message_recipients (
            message_id     INT UNSIGNED NOT NULL,
            enrollment_id  BIGINT UNSIGNED NOT NULL,
            student_id     BIGINT UNSIGNED NOT NULL,
            seen_at        DATETIME NULL,
            opened_at      DATETIME NULL,
            last_opened_at DATETIME NULL,
            open_count     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            opened_by      VARCHAR(20) NULL,
            replied_at     DATETIME NULL,
            PRIMARY KEY (message_id, enrollment_id),
            KEY ix_enrollment (enrollment_id, opened_at),
            FOREIGN KEY (message_id) REFERENCES messages (id) ON DELETE CASCADE,
            FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->query('CREATE TABLE message_replies (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            message_id     INT UNSIGNED NOT NULL,
            enrollment_id  BIGINT UNSIGNED NOT NULL,
            user_id        INT UNSIGNED NULL,
            body           TEXT NULL,
            created_at     DATETIME NOT NULL,
            read_at        DATETIME NULL,
            KEY ix_msg (message_id, enrollment_id),
            KEY ix_unread (read_at),
            FOREIGN KEY (message_id) REFERENCES messages (id) ON DELETE CASCADE,
            FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->query('CREATE TABLE message_files (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            message_id  INT UNSIGNED NOT NULL,
            reply_id    INT UNSIGNED NULL,
            path        VARCHAR(255) NOT NULL,
            name        VARCHAR(150) NOT NULL,
            size        INT UNSIGNED NOT NULL,
            mime        VARCHAR(100) NOT NULL,
            KEY ix_msg (message_id, reply_id),
            FOREIGN KEY (message_id) REFERENCES messages (id) ON DELETE CASCADE,
            FOREIGN KEY (reply_id) REFERENCES message_replies (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
    }

    public function down()
    {
        foreach (['message_files', 'message_replies', 'message_recipients', 'messages'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
