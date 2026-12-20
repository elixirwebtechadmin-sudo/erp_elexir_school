<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Combined periods (electives across sections): e.g. Science for 3-A and 3-B at the same time, students split by
 * their choice: PCB sits in 3-A with one teacher, PCM in 3-B with another.
 */
class CombinedPeriods extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE tt_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            name VARCHAR(80) NOT NULL,
            short_name VARCHAR(20) NOT NULL,
            subject_id INT UNSIGNED NULL COMMENT 'the subject these periods replace in each section (e.g. Science)',
            periods TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'periods a week',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            KEY ix_school (school_id, session_id),
            CONSTRAINT fk_ttg_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_ttg_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE tt_group_sections (
            group_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (group_id, section_id),
            CONSTRAINT fk_ttgs_group FOREIGN KEY (group_id) REFERENCES tt_groups (id) ON DELETE CASCADE,
            CONSTRAINT fk_ttgs_section FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE tt_group_options (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            group_id INT UNSIGNED NOT NULL,
            name VARCHAR(40) NOT NULL,
            subject_id INT UNSIGNED NULL,
            teacher_id INT UNSIGNED NULL,
            room_section_id INT UNSIGNED NULL COMMENT 'students of this option sit in this section''s classroom',
            room VARCHAR(40) NULL COMMENT 'or another room (lab, hall…)',
            sort TINYINT UNSIGNED NOT NULL DEFAULT 0,
            CONSTRAINT fk_ttgo_group FOREIGN KEY (group_id) REFERENCES tt_groups (id) ON DELETE CASCADE,
            CONSTRAINT fk_ttgo_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL,
            CONSTRAINT fk_ttgo_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT fk_ttgo_room FOREIGN KEY (room_section_id) REFERENCES sections (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE student_group_choices (
            enrollment_id BIGINT UNSIGNED NOT NULL,
            group_id INT UNSIGNED NOT NULL,
            option_id INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (enrollment_id, group_id),
            KEY ix_option (option_id),
            CONSTRAINT fk_sgc_enr FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE,
            CONSTRAINT fk_sgc_group FOREIGN KEY (group_id) REFERENCES tt_groups (id) ON DELETE CASCADE,
            CONSTRAINT fk_sgc_option FOREIGN KEY (option_id) REFERENCES tt_group_options (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("ALTER TABLE tt_entries ADD group_id INT UNSIGNED NULL AFTER teacher_id,
            ADD KEY ix_group (version_id, group_id, day, period_no),
            ADD CONSTRAINT fk_te_group FOREIGN KEY (group_id) REFERENCES tt_groups (id) ON DELETE CASCADE");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE tt_entries DROP FOREIGN KEY fk_te_group, DROP KEY ix_group, DROP COLUMN group_id');
        foreach (['student_group_choices', 'tt_group_options', 'tt_group_sections', 'tt_groups'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
