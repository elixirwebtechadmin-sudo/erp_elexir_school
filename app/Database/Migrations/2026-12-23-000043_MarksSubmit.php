<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Final submit of marks: once a subject's marks of an exam are submitted for a section, nobody can change them until
 * a staff member with the "Unlock submitted marks" permission (or the school admin) unlocks them. Report cards and the
 * parent app use only submitted marks.
 */
class MarksSubmit extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        $this->db->query("CREATE TABLE marks_submissions (
            exam_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            submitted_by INT UNSIGNED NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (exam_id, section_id, subject_id),
            KEY ms_section (section_id)
        ) $o");
        $this->db->query("CREATE TABLE marks_submit_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            exam_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            action ENUM('submit','unlock') NOT NULL,
            note VARCHAR(255) NULL,
            by_user INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY msl_exam (exam_id, section_id)
        ) $o");
        // marks entered before this feature count as submitted, so what parents already saw stays
        $this->db->query('INSERT IGNORE INTO marks_submissions (exam_id, section_id, subject_id)
            SELECT DISTINCT r.exam_id, e.section_id, r.subject_id FROM exam_results r JOIN student_enrollments e ON e.id = r.enrollment_id');
    }

    public function down()
    {
        $this->forge->dropTable('marks_submit_log', true);
        $this->forge->dropTable('marks_submissions', true);
    }
}
