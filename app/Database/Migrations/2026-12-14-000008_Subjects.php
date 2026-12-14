<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Subjects with a short name and type (scholastic, co-scholastic, practical, other),
 * and which subjects each class section studies in each session.
 */
class Subjects extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE subjects
            ADD COLUMN short_name VARCHAR(15) NULL AFTER school_id,
            ADD COLUMN type ENUM('scholastic','co_scholastic','practical','other') NOT NULL DEFAULT 'scholastic' AFTER name,
            ADD COLUMN sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER type,
            ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ADD INDEX ix_school_type (school_id, type, sort_order)");
        $this->db->query('UPDATE subjects SET sort_order = id');

        // subjects taught in a section in one session (a class = its sections)
        $this->db->query('CREATE TABLE section_subjects (
            school_id  INT UNSIGNED      NOT NULL,
            session_id SMALLINT UNSIGNED NOT NULL,
            section_id INT UNSIGNED      NOT NULL,
            subject_id INT UNSIGNED      NOT NULL,
            PRIMARY KEY (session_id, section_id, subject_id),
            INDEX ix_school_session (school_id, session_id),
            INDEX ix_subject (subject_id),
            FOREIGN KEY (school_id, session_id) REFERENCES school_sessions(school_id, session_id),
            FOREIGN KEY (section_id) REFERENCES sections(id),
            FOREIGN KEY (subject_id) REFERENCES subjects(id)
        ) ENGINE=InnoDB');
    }

    public function down()
    {
        $this->forge->dropTable('section_subjects', true);
        $this->db->query('ALTER TABLE subjects DROP INDEX ix_school_type, DROP COLUMN short_name, DROP COLUMN type, DROP COLUMN sort_order, DROP COLUMN created_at');
    }
}
