<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff attendance: one mark per staff per day (P present, A absent, HD half day, L on leave) – by the office, or by
 * the staff member checking in on their phone inside the campus radius (location and distance kept) – and a monthly
 * "unpaid days for salary" figure the office can set by hand (wins over the worked-out one), and monthly leave rules
 * (free leave days a month; a reward – one day's salary or a fixed amount – for a month without leave).
 */
class StaffAttendance extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE staff_attendance (
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            status ENUM('P','A','HD','L') NOT NULL,
            leave_type_id INT UNSIGNED NULL,
            in_time TIME NULL,
            out_time TIME NULL,
            source ENUM('office','self') NOT NULL DEFAULT 'office',
            in_lat DECIMAL(9,6) NULL,
            in_lng DECIMAL(9,6) NULL,
            in_distance SMALLINT UNSIGNED NULL COMMENT 'metres from the campus point at check-in',
            in_accuracy SMALLINT UNSIGNED NULL,
            out_distance SMALLINT UNSIGNED NULL,
            note VARCHAR(150) NULL,
            marked_by INT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, date),
            KEY ix_school_date (school_id, date),
            CONSTRAINT fk_sa_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_sa_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE staff_month_unpaid (
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            month DATE NOT NULL,
            days DECIMAL(5,1) NOT NULL,
            note VARCHAR(150) NULL,
            set_by INT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, month),
            KEY ix_school (school_id, month),
            CONSTRAINT fk_smu_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_smu_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) $o");
        // monthly leave rule: free leave days a month, and a reward for a month with no leave
        $this->db->query("CREATE TABLE leave_rules (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            designation VARCHAR(60) NOT NULL DEFAULT '' COMMENT '\'\' = all staff',
            free_days DECIMAL(4,1) NOT NULL DEFAULT 0 COMMENT 'leave days a month not cut from salary',
            reward ENUM('none','day','fixed') NOT NULL DEFAULT 'none' COMMENT 'when no leave in the month',
            reward_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            reward_name VARCHAR(60) NOT NULL DEFAULT 'Leave compensation',
            active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_des (school_id, designation),
            CONSTRAINT fk_lr_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) $o");
    }

    public function down()
    {
        $this->forge->dropTable('leave_rules', true);
        $this->forge->dropTable('staff_month_unpaid', true);
        $this->forge->dropTable('staff_attendance', true);
    }
}
