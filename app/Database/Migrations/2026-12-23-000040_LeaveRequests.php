<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Staff apply for leave themselves: pending → approved / rejected by someone allowed to approve */
class LeaveRequests extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE staff_leaves
            MODIFY status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'approved',
            ADD self_applied TINYINT(1) NOT NULL DEFAULT 0 AFTER reason,
            ADD over_balance TINYINT(1) NOT NULL DEFAULT 0 AFTER self_applied,
            ADD decided_by INT UNSIGNED NULL AFTER created_at,
            ADD decided_at DATETIME NULL AFTER decided_by,
            ADD decision_note VARCHAR(255) NULL AFTER decided_at,
            ADD KEY ix_status (school_id, status)");
    }

    public function down()
    {
        $this->db->query("UPDATE staff_leaves SET status = 'cancelled' WHERE status IN ('pending','rejected')");
        $this->db->query("ALTER TABLE staff_leaves DROP KEY ix_status, DROP self_applied, DROP over_balance, DROP decided_by, DROP decided_at, DROP decision_note,
            MODIFY status ENUM('approved','cancelled') NOT NULL DEFAULT 'approved'");
    }
}
