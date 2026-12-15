<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Timetable: bell schedule (period master), periods per week, availability (subject / class / teacher),
 * teacher settings, generated versions with their cells, staff leave and substitutes. All per school + session.
 */
class Timetable extends Migration
{
    public function up()
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE tt_settings (
            school_id INT UNSIGNED NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            start_time TIME NOT NULL DEFAULT '08:00:00',
            working_days VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5,6',
            sections VARCHAR(2000) NULL,
            class_teacher_first TINYINT(1) NOT NULL DEFAULT 1,
            practical_exclusive TINYINT(1) NOT NULL DEFAULT 1,
            max_same_subject_day TINYINT UNSIGNED NOT NULL DEFAULT 2,
            max_continuous TINYINT UNSIGNED NOT NULL DEFAULT 4,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (school_id, session_id),
            CONSTRAINT fk_tts_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE tt_slots (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            type ENUM('Assembly','Attendance','Period','Short Break','Lunch','Other') NOT NULL DEFAULT 'Period',
            name VARCHAR(40) NOT NULL,
            minutes SMALLINT UNSIGNED NOT NULL DEFAULT 40,
            days VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5,6',
            period_no TINYINT UNSIGNED NULL,
            KEY ix_ses (school_id, session_id, sort),
            CONSTRAINT fk_tsl_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE tt_loads (
            school_id INT UNSIGNED NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            periods TINYINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (session_id, section_id, subject_id),
            KEY ix_school (school_id, session_id),
            CONSTRAINT fk_tl_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_tl_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
            CONSTRAINT fk_tl_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
        ) $opt");

        // cells a subject / class / teacher can NOT have (only the blocked ones are stored)
        $this->db->query("CREATE TABLE tt_blocks (
            school_id INT UNSIGNED NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            kind ENUM('subject','class','teacher') NOT NULL,
            ref_id INT UNSIGNED NOT NULL,
            day TINYINT UNSIGNED NOT NULL,
            period_no TINYINT UNSIGNED NOT NULL,
            PRIMARY KEY (school_id, session_id, kind, ref_id, day, period_no),
            CONSTRAINT fk_tb_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE tt_teachers (
            school_id INT UNSIGNED NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            max_day TINYINT UNSIGNED NOT NULL DEFAULT 6,
            max_week TINYINT UNSIGNED NULL,
            subjects VARCHAR(500) NULL,
            classes VARCHAR(500) NULL,
            PRIMARY KEY (session_id, user_id),
            KEY ix_school (school_id, session_id),
            CONSTRAINT fk_tt_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_tt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE tt_versions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            name VARCHAR(80) NOT NULL,
            status ENUM('Draft','Applied','Saved') NOT NULL DEFAULT 'Draft',
            score INT NOT NULL DEFAULT 0,
            stats TEXT NULL,
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL,
            applied_at DATETIME NULL,
            KEY ix_ses (school_id, session_id, status),
            CONSTRAINT fk_tv_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE tt_entries (
            version_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            day TINYINT UNSIGNED NOT NULL,
            period_no TINYINT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NULL,
            teacher_id INT UNSIGNED NULL,
            locked TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (version_id, section_id, day, period_no),
            KEY ix_teacher (version_id, teacher_id, day, period_no),
            CONSTRAINT fk_te_version FOREIGN KEY (version_id) REFERENCES tt_versions(id) ON DELETE CASCADE,
            CONSTRAINT fk_te_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
            CONSTRAINT fk_te_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
            CONSTRAINT fk_te_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
        ) $opt");

        $this->db->query("CREATE TABLE tt_leaves (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            periods VARCHAR(60) NULL,
            reason VARCHAR(150) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_date (school_id, user_id, date),
            CONSTRAINT fk_tlv_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_tlv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) $opt");

        $this->db->query("CREATE TABLE tt_subs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            period_no TINYINT UNSIGNED NOT NULL,
            subject_id INT UNSIGNED NULL,
            absent_id INT UNSIGNED NULL,
            sub_id INT UNSIGNED NULL,
            note VARCHAR(150) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_slot (school_id, date, section_id, period_no),
            KEY ix_sub (school_id, date, sub_id),
            CONSTRAINT fk_tsb_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_tsb_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
            CONSTRAINT fk_tsb_sub FOREIGN KEY (sub_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_tsb_abs FOREIGN KEY (absent_id) REFERENCES users(id) ON DELETE SET NULL
        ) $opt");
    }

    public function down()
    {
        foreach (['tt_subs', 'tt_leaves', 'tt_entries', 'tt_versions', 'tt_teachers', 'tt_blocks', 'tt_loads', 'tt_slots', 'tt_settings'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
