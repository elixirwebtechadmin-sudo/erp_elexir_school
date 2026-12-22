<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Syllabus and class diary.
 *  - syllabus_chapters / syllabus_topics: chapters and their topics for a class + subject in a session
 *  - lesson_logs: what was taught in one timetable period on a date (by the teacher, or the substitute)
 *  - lesson_log_sections: the sections a log counts for (a combined period covers several)
 *  - lesson_log_topics: topics covered in that period
 *  - syllabus_done: a chapter finished in a section (from a log, or marked by the office)
 */
class Syllabus extends Migration
{
    public function up()
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE syllabus_chapters (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            class_id INT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            name VARCHAR(200) NOT NULL,
            target_date DATE NULL COMMENT 'plan to finish by',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            KEY ix_cls (school_id, session_id, class_id, subject_id, sort),
            CONSTRAINT fk_syc_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_syc_class FOREIGN KEY (class_id) REFERENCES classes (id) ON DELETE CASCADE,
            CONSTRAINT fk_syc_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE
        ) $opt");
        $this->db->query("CREATE TABLE syllabus_topics (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            chapter_id INT UNSIGNED NOT NULL,
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            name VARCHAR(250) NOT NULL,
            KEY ix_ch (chapter_id, sort),
            CONSTRAINT fk_syt_ch FOREIGN KEY (chapter_id) REFERENCES syllabus_chapters (id) ON DELETE CASCADE
        ) $opt");
        $this->db->query("CREATE TABLE lesson_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            period_no TINYINT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL COMMENT 'the class the period is in (for a combined period: the option''s room section)',
            subject_id INT UNSIGNED NULL,
            group_id INT UNSIGNED NULL,
            option_id INT UNSIGNED NULL,
            teacher_id INT UNSIGNED NULL COMMENT 'who taught (the substitute when covered)',
            timetable_teacher_id INT UNSIGNED NULL COMMENT 'whose period it is in the timetable',
            is_sub TINYINT(1) NOT NULL DEFAULT 0,
            chapter_id INT UNSIGNED NULL,
            description TEXT NULL,
            homework VARCHAR(1000) NULL,
            submitted_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_slot (school_id, date, section_id, period_no),
            KEY ix_teacher (school_id, teacher_id, date),
            KEY ix_ses (school_id, session_id, date),
            CONSTRAINT fk_ll_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_ll_section FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE,
            CONSTRAINT fk_ll_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL,
            CONSTRAINT fk_ll_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT fk_ll_chapter FOREIGN KEY (chapter_id) REFERENCES syllabus_chapters (id) ON DELETE SET NULL
        ) $opt");
        $this->db->query("CREATE TABLE lesson_log_sections (
            log_id BIGINT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (log_id, section_id),
            KEY ix_sec (section_id),
            CONSTRAINT fk_lls_log FOREIGN KEY (log_id) REFERENCES lesson_logs (id) ON DELETE CASCADE,
            CONSTRAINT fk_lls_sec FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE
        ) $opt");
        $this->db->query("CREATE TABLE lesson_log_topics (
            log_id BIGINT UNSIGNED NOT NULL,
            topic_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (log_id, topic_id),
            KEY ix_topic (topic_id),
            CONSTRAINT fk_llt_log FOREIGN KEY (log_id) REFERENCES lesson_logs (id) ON DELETE CASCADE,
            CONSTRAINT fk_llt_topic FOREIGN KEY (topic_id) REFERENCES syllabus_topics (id) ON DELETE CASCADE
        ) $opt");
        $this->db->query("CREATE TABLE syllabus_done (
            section_id INT UNSIGNED NOT NULL,
            chapter_id INT UNSIGNED NOT NULL,
            done_on DATE NOT NULL,
            log_id BIGINT UNSIGNED NULL,
            done_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (section_id, chapter_id),
            KEY ix_log (log_id),
            CONSTRAINT fk_sd_sec FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE,
            CONSTRAINT fk_sd_ch FOREIGN KEY (chapter_id) REFERENCES syllabus_chapters (id) ON DELETE CASCADE,
            CONSTRAINT fk_sd_log FOREIGN KEY (log_id) REFERENCES lesson_logs (id) ON DELETE SET NULL
        ) $opt");
    }

    public function down()
    {
        foreach (['syllabus_done', 'lesson_log_topics', 'lesson_log_sections', 'lesson_logs', 'syllabus_topics', 'syllabus_chapters'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
