<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * - Each school picks its own current session (school_sessions.is_current)
 * - Logins by username inside a school: parent = mobile number, student = admission no., admin = email
 * - Students get their own login (students.user_id)
 * - Parents are found by Aadhaar for sibling admission. Only a keyed hash and the last 4 digits are stored.
 * - activity_logs: every staff sign-in and change (kept 30 days)
 */
class SchoolLoginsAndSessions extends Migration
{
    public function up()
    {
        $db = $this->db;
        $db->query('ALTER TABLE school_sessions ADD COLUMN is_current TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active');
        $db->query('ALTER TABLE users ADD COLUMN username VARCHAR(60) NULL AFTER role_id, ADD UNIQUE KEY uq_school_username (school_id, username)');
        $db->query('ALTER TABLE students ADD COLUMN user_id INT UNSIGNED NULL UNIQUE AFTER school_id, ADD CONSTRAINT fk_student_user FOREIGN KEY (user_id) REFERENCES users(id)');
        $db->query('ALTER TABLE guardians ADD COLUMN aadhaar_hash CHAR(64) NULL AFTER phone, ADD COLUMN aadhaar_last4 CHAR(4) NULL AFTER aadhaar_hash,
                    ADD UNIQUE KEY uq_school_aadhaar (school_id, aadhaar_hash)');

        $db->query("CREATE TABLE activity_logs (
            id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id   INT UNSIGNED NULL,                 -- NULL = Elexirweb team (super admin panel)
            user_id     INT UNSIGNED NULL,
            user_name   VARCHAR(120) NOT NULL,
            role        VARCHAR(60)  NOT NULL,
            action      VARCHAR(120) NOT NULL,             -- e.g. 'Signed in', 'Admission', 'Receipt paid'
            details     VARCHAR(500) NULL,
            method      VARCHAR(8)   NOT NULL,
            path        VARCHAR(255) NOT NULL,
            ip          VARCHAR(45)  NULL,
            user_agent  VARCHAR(255) NULL,
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX ix_created (created_at),
            INDEX ix_school_created (school_id, created_at),
            INDEX ix_user (user_id, created_at)
        ) ENGINE=InnoDB");

        // School staff already created sign in with their email
        $db->query('UPDATE users SET username = LOWER(email) WHERE school_id IS NOT NULL AND username IS NULL AND email IS NOT NULL');

        // Every school gets a current session: the platform's current one if active for the school, else its latest active one
        $current = $db->table('academic_sessions')->where('is_current', 1)->get()->getRow();
        foreach ($db->table('schools')->select('id')->get()->getResultArray() as $s) {
            $has = $db->table('school_sessions')->where(['school_id' => $s['id'], 'is_active' => 1])->countAllResults();
            if (! $has && $current) {
                $db->query('INSERT INTO school_sessions (school_id, session_id, is_active, activated_on) VALUES (?, ?, 1, CURDATE())
                            ON DUPLICATE KEY UPDATE is_active = 1', [$s['id'], $current->id]);
            }
            $pick = $db->query('SELECT ss.session_id FROM school_sessions ss JOIN academic_sessions a ON a.id = ss.session_id
                WHERE ss.school_id = ? AND ss.is_active = 1 ORDER BY (a.is_current = 1) DESC, a.start_year DESC LIMIT 1', [$s['id']])->getRow();
            if ($pick) {
                $db->table('school_sessions')->where(['school_id' => $s['id'], 'session_id' => $pick->session_id])->update(['is_current' => 1]);
            }
        }
    }

    public function down()
    {
        $db = $this->db;
        $db->query('DROP TABLE IF EXISTS activity_logs');
        $db->query('ALTER TABLE guardians DROP INDEX uq_school_aadhaar, DROP COLUMN aadhaar_hash, DROP COLUMN aadhaar_last4');
        $db->query('ALTER TABLE students DROP FOREIGN KEY fk_student_user, DROP COLUMN user_id');
        $db->query('ALTER TABLE users DROP INDEX uq_school_username, DROP COLUMN username');
        $db->query('ALTER TABLE school_sessions DROP COLUMN is_current');
    }
}
