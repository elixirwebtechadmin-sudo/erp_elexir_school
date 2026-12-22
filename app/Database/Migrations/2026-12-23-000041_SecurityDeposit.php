<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Security deposit: a fee head marked "refundable deposit" (new admissions only, billed once), and its settlement when
 * the student leaves – refunded, adjusted against fees due (a fee receipt), and / or deducted (damage, etc.).
 */
class SecurityDeposit extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE fee_heads ADD is_deposit TINYINT(1) NOT NULL DEFAULT 0 AFTER is_prev_due');
        $this->db->query("CREATE TABLE deposit_refunds (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            enrollment_id BIGINT UNSIGNED NULL,
            refund_no VARCHAR(30) NOT NULL,
            refund_date DATE NOT NULL,
            held DECIMAL(12,2) NOT NULL COMMENT 'deposit held when settled',
            adjusted DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'used for fees due (fee receipt)',
            deducted DECIMAL(12,2) NOT NULL DEFAULT 0,
            deduct_note VARCHAR(200) NULL,
            refunded DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'paid back',
            pay_mode VARCHAR(20) NULL,
            reference VARCHAR(60) NULL,
            paid_to VARCHAR(120) NULL,
            note VARCHAR(255) NULL,
            fee_payment_id INT UNSIGNED NULL,
            status ENUM('done','cancelled') NOT NULL DEFAULT 'done',
            cancel_reason VARCHAR(200) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_no (school_id, refund_no),
            KEY ix_student (school_id, student_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    public function down()
    {
        $this->forge->dropTable('deposit_refunds', true);
        $this->db->query('ALTER TABLE fee_heads DROP is_deposit');
    }
}
