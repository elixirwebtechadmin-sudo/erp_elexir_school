<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Exams & hall tickets: the existing exams table gets a short code, end date, instructions, hall ticket settings and
 * "published to parents"; which classes take an exam; the subject / date / time of each paper per class; tickets
 * released by the office despite fee dues; and a print log.
 */
class HallTickets extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        $this->db->query("ALTER TABLE exams
            ADD short_name VARCHAR(12) NULL AFTER name,
            ADD ends_on DATE NULL AFTER starts_on,
            ADD instructions TEXT NULL,
            ADD settings JSON NULL,
            ADD published TINYINT(1) NOT NULL DEFAULT 0,
            ADD created_by INT UNSIGNED NULL,
            ADD updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP");
        $this->db->query("CREATE TABLE exam_classes (
            exam_id INT UNSIGNED NOT NULL,
            class_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (exam_id, class_id),
            CONSTRAINT fk_exc_exam FOREIGN KEY (exam_id) REFERENCES exams (id) ON DELETE CASCADE,
            CONSTRAINT fk_exc_class FOREIGN KEY (class_id) REFERENCES classes (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE exam_schedule (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            exam_id INT UNSIGNED NOT NULL,
            class_id INT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            start_time TIME NULL,
            end_time TIME NULL,
            max_marks DECIMAL(6,2) NULL,
            room VARCHAR(40) NULL,
            note VARCHAR(120) NULL,
            UNIQUE KEY uq_paper (exam_id, class_id, subject_id),
            KEY ix_date (exam_id, date),
            CONSTRAINT fk_exs_exam FOREIGN KEY (exam_id) REFERENCES exams (id) ON DELETE CASCADE,
            CONSTRAINT fk_exs_class FOREIGN KEY (class_id) REFERENCES classes (id) ON DELETE CASCADE,
            CONSTRAINT fk_exs_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE hall_ticket_release (
            exam_id INT UNSIGNED NOT NULL,
            enrollment_id BIGINT UNSIGNED NOT NULL,
            note VARCHAR(150) NULL,
            released_by INT UNSIGNED NULL,
            released_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (exam_id, enrollment_id),
            CONSTRAINT fk_htr_exam FOREIGN KEY (exam_id) REFERENCES exams (id) ON DELETE CASCADE,
            CONSTRAINT fk_htr_enr FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE hall_ticket_prints (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            exam_id INT UNSIGNED NOT NULL,
            enrollment_id BIGINT UNSIGNED NOT NULL,
            by_parent TINYINT(1) NOT NULL DEFAULT 0,
            printed_by INT UNSIGNED NULL,
            printed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_exam (exam_id, enrollment_id),
            CONSTRAINT fk_htp_exam FOREIGN KEY (exam_id) REFERENCES exams (id) ON DELETE CASCADE
        ) $o");
    }

    public function down()
    {
        foreach (['hall_ticket_prints', 'hall_ticket_release', 'exam_schedule', 'exam_classes'] as $t) {
            $this->forge->dropTable($t, true);
        }
        $this->db->query('ALTER TABLE exams DROP short_name, DROP ends_on, DROP instructions, DROP settings, DROP published, DROP created_by, DROP updated_at');
    }
}
