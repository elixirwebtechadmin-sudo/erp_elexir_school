<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff see their own salary slips behind a second password (separate from the sign-in password).
 *  - staff_payslip_secrets: the hashed salary-slip password, wrong tries and lock-out
 *  - payslip_access_log: every unlock, wrong try, view and reset
 */
class PayslipSecret extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        $this->db->query("CREATE TABLE staff_payslip_secrets (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            secret_hash VARCHAR(255) NOT NULL,
            fails TINYINT UNSIGNED NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            set_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY sps_school (school_id)
        ) $o");
        $this->db->query("CREATE TABLE payslip_access_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            action ENUM('set','change','unlock','wrong','locked','view','reset') NOT NULL,
            payroll_id INT UNSIGNED NULL,
            by_user INT UNSIGNED NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY pal_user (user_id, created_at)
        ) $o");
    }

    public function down()
    {
        $this->forge->dropTable('payslip_access_log', true);
        $this->forge->dropTable('staff_payslip_secrets', true);
    }
}
