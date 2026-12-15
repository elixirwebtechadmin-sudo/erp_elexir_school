<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Student promotion to the next session (promote / detain / passed out / left), with unpaid fees carried
 * forward as a "Previous Due" bill line; staff promotions (designation, department, pay) with history.
 */
class Promotion extends Migration
{
    public function up()
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        // a system head that the fee setup never rebuilds or removes
        $this->db->query('ALTER TABLE fee_heads ADD is_prev_due TINYINT(1) NOT NULL DEFAULT 0 AFTER is_transport');

        $this->db->query("CREATE TABLE student_promotions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            batch CHAR(12) NOT NULL,
            student_id BIGINT UNSIGNED NOT NULL,
            from_session SMALLINT UNSIGNED NOT NULL,
            to_session SMALLINT UNSIGNED NOT NULL,
            from_enrollment BIGINT UNSIGNED NOT NULL,
            to_enrollment BIGINT UNSIGNED NULL,
            action ENUM('Promoted','Detained','Passed out','Left') NOT NULL,
            from_label VARCHAR(40) NOT NULL,
            to_label VARCHAR(40) NULL,
            carried DECIMAL(10,2) NOT NULL DEFAULT 0,
            carry_payment_id BIGINT UNSIGNED NULL,
            carry_line_id BIGINT UNSIGNED NULL,
            note VARCHAR(150) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            undone_at DATETIME NULL,
            undone_by INT UNSIGNED NULL,
            KEY ix_school (school_id, from_session, to_session),
            KEY ix_student (student_id),
            KEY ix_batch (batch),
            CONSTRAINT fk_sp_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_sp_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE staff_promotions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            effective_on DATE NOT NULL,
            from_designation VARCHAR(60) NULL,
            to_designation VARCHAR(60) NULL,
            from_department VARCHAR(60) NULL,
            to_department VARCHAR(60) NULL,
            from_category VARCHAR(20) NULL,
            to_category VARCHAR(20) NULL,
            pay DECIMAL(10,2) NULL,
            kind ENUM('Promotion','Increment','Transfer','Demotion') NOT NULL DEFAULT 'Promotion',
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_user (user_id, effective_on),
            CONSTRAINT fk_stp_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_stp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) $opt");
    }

    public function down()
    {
        $this->forge->dropTable('staff_promotions', true);
        $this->forge->dropTable('student_promotions', true);
        $this->db->query('ALTER TABLE fee_heads DROP COLUMN is_prev_due');
    }
}
