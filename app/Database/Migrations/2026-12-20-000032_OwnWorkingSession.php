<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * A staff member's own working session: an accountant can work in last year's session (e.g. old dues) without
 * changing the session the rest of the school works in. NULL = follow the school's session.
 */
class OwnWorkingSession extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE users ADD work_session_id SMALLINT UNSIGNED NULL COMMENT 'own working session in the admin panel; NULL = the school''s session' AFTER last_login_at,
            ADD CONSTRAINT fk_users_work_session FOREIGN KEY (work_session_id) REFERENCES academic_sessions (id) ON DELETE SET NULL");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE users DROP FOREIGN KEY fk_users_work_session, DROP COLUMN work_session_id');
    }
}
