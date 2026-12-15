<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Teacher assignment per session: the class teacher of each section, and the teacher of each subject in each section.
 */
class TeacherAssign extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE class_teachers (
            school_id   INT UNSIGNED NOT NULL,
            session_id  SMALLINT UNSIGNED NOT NULL,
            section_id  INT UNSIGNED NOT NULL,
            user_id     INT UNSIGNED NOT NULL,
            assigned_by INT UNSIGNED NULL,
            updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (session_id, section_id),
            KEY ix_school_session (school_id, session_id),
            KEY ix_user (user_id),
            FOREIGN KEY (school_id, session_id) REFERENCES school_sessions (school_id, session_id),
            FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        // a subject row stays when the section's subject list is saved again; rows for subjects no longer taught are skipped / cleaned
        $this->db->query('CREATE TABLE subject_teachers (
            school_id   INT UNSIGNED NOT NULL,
            session_id  SMALLINT UNSIGNED NOT NULL,
            section_id  INT UNSIGNED NOT NULL,
            subject_id  INT UNSIGNED NOT NULL,
            user_id     INT UNSIGNED NOT NULL,
            assigned_by INT UNSIGNED NULL,
            updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (session_id, section_id, subject_id),
            KEY ix_school_session (school_id, session_id),
            KEY ix_user (user_id),
            FOREIGN KEY (school_id, session_id) REFERENCES school_sessions (school_id, session_id),
            FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
    }

    public function down()
    {
        $this->forge->dropTable('subject_teachers', true);
        $this->forge->dropTable('class_teachers', true);
    }
}
