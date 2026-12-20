<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Optional activity fees (sports, summer camp, excursions…): an activity with its dates, a payment window that can be
 * extended, a fee for each class; collected per student at the office (receipt in fee_payments, kind "activity") or
 * paid by parents via UPI and verified by the office. A student can pay an activity only once.
 */
class ActivityFees extends Migration
{
    public function up()
    {
        $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("ALTER TABLE fee_payments MODIFY kind ENUM('fees','transport','activity') NOT NULL DEFAULT 'fees'");
        $this->db->query("ALTER TABLE schools ADD upi_id VARCHAR(60) NULL COMMENT 'parents pay activity fees here', ADD upi_name VARCHAR(80) NULL");
        $this->db->query("CREATE TABLE activities (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, session_id SMALLINT UNSIGNED NOT NULL,
            name VARCHAR(120) NOT NULL, category VARCHAR(40) NULL, description TEXT NULL, venue VARCHAR(120) NULL, timing VARCHAR(80) NULL,
            starts_on DATE NOT NULL, ends_on DATE NOT NULL COMMENT 'when the activity runs',
            pay_from DATE NOT NULL, pay_till DATE NOT NULL COMMENT 'payment window (can be extended)',
            seats INT UNSIGNED NULL COMMENT 'optional limit', parent_pay TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'parents can pay from their panel',
            active TINYINT(1) NOT NULL DEFAULT 1, created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_school (school_id, session_id),
            CONSTRAINT fk_act_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_act_session FOREIGN KEY (session_id) REFERENCES academic_sessions (id)) $t");
        $this->db->query("CREATE TABLE activity_fees (
            activity_id INT UNSIGNED NOT NULL, class_id INT UNSIGNED NOT NULL, amount DECIMAL(10,2) NOT NULL,
            PRIMARY KEY (activity_id, class_id),
            CONSTRAINT fk_actf_act FOREIGN KEY (activity_id) REFERENCES activities (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE activity_extensions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, activity_id INT UNSIGNED NOT NULL, old_till DATE NOT NULL, new_till DATE NOT NULL,
            note VARCHAR(255) NULL, by_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_acte_act FOREIGN KEY (activity_id) REFERENCES activities (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE activity_payments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, activity_id INT UNSIGNED NOT NULL, enrollment_id BIGINT UNSIGNED NOT NULL,
            payment_id BIGINT UNSIGNED NULL COMMENT 'the receipt (fee_payments) once paid',
            fee DECIMAL(10,2) NOT NULL, discount DECIMAL(10,2) NOT NULL DEFAULT 0, discount_reason VARCHAR(120) NULL, net DECIMAL(10,2) NOT NULL,
            status ENUM('pending','paid','rejected','cancelled') NOT NULL DEFAULT 'paid',
            live TINYINT(1) NULL DEFAULT 1 COMMENT '1 while pending / paid, NULL otherwise – one live payment per student and activity',
            source ENUM('office','parent') NOT NULL DEFAULT 'office', mode VARCHAR(20) NULL, utr VARCHAR(40) NULL,
            proof_path VARCHAR(255) NULL, proof_mime VARCHAR(60) NULL,
            submitted_by INT UNSIGNED NULL, submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            verified_by INT UNSIGNED NULL, verified_at DATETIME NULL, reject_reason VARCHAR(255) NULL,
            UNIQUE KEY uq_live (activity_id, enrollment_id, live), KEY ix_enr (enrollment_id), KEY ix_pay (payment_id), KEY ix_status (school_id, status),
            CONSTRAINT fk_actp_act FOREIGN KEY (activity_id) REFERENCES activities (id),
            CONSTRAINT fk_actp_enr FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id)) $t");
    }

    public function down()
    {
        foreach (['activity_payments', 'activity_extensions', 'activity_fees', 'activities'] as $x) {
            $this->forge->dropTable($x, true);
        }
        $this->db->query('ALTER TABLE schools DROP COLUMN upi_id, DROP COLUMN upi_name');
        $this->db->query("ALTER TABLE fee_payments MODIFY kind ENUM('fees','transport') NOT NULL DEFAULT 'fees'");
    }
}
