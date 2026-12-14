<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * For many users at once:
 * - ci_sessions: store logins in the database (set session.driver in .env) so several web servers can share them
 * - extra indexes for the server-side lists
 */
class ScaleSupport extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS ci_sessions (
            id VARCHAR(128) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
            data BLOB NOT NULL,
            PRIMARY KEY (id),
            KEY ci_sessions_timestamp (timestamp)
        ) ENGINE=InnoDB");
        $this->db->query('CREATE INDEX ix_receipts_issued ON subscription_receipts (issued_on, id)');
        $this->db->query('CREATE INDEX ix_leads_created ON leads (created_at)');
        $this->db->query('CREATE INDEX ix_students_admission ON students (admission_no)');
        $this->db->query('CREATE INDEX ix_enrol_session_school ON student_enrollments (session_id, school_id)');
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS ci_sessions');
        $this->db->query('DROP INDEX ix_receipts_issued ON subscription_receipts');
        $this->db->query('DROP INDEX ix_leads_created ON leads');
        $this->db->query('DROP INDEX ix_students_admission ON students');
        $this->db->query('DROP INDEX ix_enrol_session_school ON student_enrollments');
    }
}
