<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Marks entry & report cards.
 *  - exams: monthly test or term exam, which term, default max marks, marks locked, results published
 *  - exam_results: absent / medical / exempt, who entered
 *  - exam_marks_setup: max marks of a subject in an exam for a class
 *  - grade_scales: % → grade (scholastic) and grade list (co-scholastic)
 *  - co_grades: co-scholastic grade per term; term_remarks: remark, height, weight, attendance per term (term 0 = annual)
 *  - report_settings: terms, dates, pass %, rank, annual weights, signatures, published report cards
 */
class ReportCards extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
        $this->db->query("ALTER TABLE exams
            ADD kind ENUM('term','monthly') NOT NULL DEFAULT 'term' AFTER short_name,
            ADD term TINYINT UNSIGNED NULL AFTER kind,
            ADD max_marks DECIMAL(6,2) NOT NULL DEFAULT 100 AFTER weight_pct,
            ADD marks_locked TINYINT(1) NOT NULL DEFAULT 0,
            ADD results_published TINYINT(1) NOT NULL DEFAULT 0");
        $this->db->query('UPDATE exams SET results_published = 1 WHERE id IN (SELECT DISTINCT exam_id FROM exam_results)');   // what parents already saw stays
        $this->db->query('UPDATE exams SET term = 1 WHERE kind = "term" AND term IS NULL');   // old exams count in term 1 until moved
        $this->db->query("ALTER TABLE exam_results
            MODIFY marks_obtained DECIMAL(6,2) NULL,
            MODIFY max_marks DECIMAL(6,2) NOT NULL DEFAULT 100.00,
            ADD status ENUM('P','AB','ML','EX') NOT NULL DEFAULT 'P' AFTER grade,
            ADD entered_by INT UNSIGNED NULL,
            ADD updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP");
        $this->db->query("CREATE TABLE exam_marks_setup (
            exam_id INT UNSIGNED NOT NULL,
            class_id INT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            max_marks DECIMAL(6,2) NOT NULL,
            PRIMARY KEY (exam_id, class_id, subject_id),
            CONSTRAINT fk_ems_exam FOREIGN KEY (exam_id) REFERENCES exams (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE grade_scales (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            kind ENUM('scholastic','co') NOT NULL DEFAULT 'scholastic',
            min_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
            grade VARCHAR(5) NOT NULL,
            point DECIMAL(4,1) NULL,
            remark VARCHAR(60) NULL,
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            KEY ix_ses (school_id, session_id, kind)
        ) $o");
        $this->db->query("CREATE TABLE co_grades (
            enrollment_id BIGINT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            term TINYINT UNSIGNED NOT NULL,
            grade VARCHAR(5) NOT NULL,
            updated_by INT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (enrollment_id, subject_id, term),
            CONSTRAINT fk_cg_enr FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE term_remarks (
            enrollment_id BIGINT UNSIGNED NOT NULL,
            term TINYINT UNSIGNED NOT NULL COMMENT '0 = annual',
            remark VARCHAR(500) NULL,
            height VARCHAR(10) NULL,
            weight VARCHAR(10) NULL,
            att_present SMALLINT UNSIGNED NULL,
            att_total SMALLINT UNSIGNED NULL,
            updated_by INT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (enrollment_id, term),
            CONSTRAINT fk_tr_enr FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE report_settings (
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            settings JSON NOT NULL,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (school_id, session_id)
        ) $o");
    }

    public function down()
    {
        foreach (['report_settings', 'term_remarks', 'co_grades', 'grade_scales', 'exam_marks_setup'] as $t) {
            $this->forge->dropTable($t, true);
        }
        $this->db->query('UPDATE exam_results SET marks_obtained = 0 WHERE marks_obtained IS NULL');
        $this->db->query('ALTER TABLE exam_results DROP status, DROP entered_by, DROP updated_at, MODIFY marks_obtained DECIMAL(5,2) NOT NULL, MODIFY max_marks DECIMAL(5,2) NOT NULL DEFAULT 100.00');
        $this->db->query('ALTER TABLE exams DROP kind, DROP term, DROP max_marks, DROP marks_locked, DROP results_published');
    }
}
