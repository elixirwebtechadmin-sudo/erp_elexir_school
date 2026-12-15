<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Each school's own student masters (Configuration → Student Masters):
 * castes and sub-castes (a sub-caste can belong to a caste or stand alone), and the religion, category and gender lists.
 * Students keep the chosen names as text, so certificates never change when a list is tidied up; renaming updates students.
 */
class StudentMasters extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE castes (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id  INT UNSIGNED NOT NULL,
            name       VARCHAR(40)  NOT NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_caste (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        ) ENGINE=InnoDB');
        $this->db->query('CREATE TABLE sub_castes (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id  INT UNSIGNED NOT NULL,
            caste_id   INT UNSIGNED NULL,                          -- NULL = sub-caste without a caste
            name       VARCHAR(40)  NOT NULL,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sub (school_id, caste_id, name),
            INDEX ix_school (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools(id),
            FOREIGN KEY (caste_id) REFERENCES castes(id) ON DELETE SET NULL
        ) ENGINE=InnoDB');

        $this->db->query("CREATE TABLE school_masters (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id  INT UNSIGNED NOT NULL,
            type       ENUM('religion','category','gender') NOT NULL,
            name       VARCHAR(30)  NOT NULL,
            sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY uq_master (school_id, type, name),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        ) ENGINE=InnoDB");
        // gender becomes free text so a school can add its own options
        $this->db->query('ALTER TABLE students MODIFY gender VARCHAR(20) NOT NULL');
        foreach ($this->db->table('schools')->select('id')->get()->getResultArray() as $sc) {
            \App\Libraries\StudentFields::seedMasters((int) $sc['id'], $this->db);
        }

        // start from what students already have
        $this->db->query('INSERT IGNORE INTO castes (school_id, name) SELECT DISTINCT school_id, caste FROM students WHERE caste IS NOT NULL AND caste <> ""');
        $this->db->query('INSERT IGNORE INTO sub_castes (school_id, caste_id, name)
            SELECT DISTINCT st.school_id, c.id, st.sub_caste FROM students st LEFT JOIN castes c ON c.school_id = st.school_id AND c.name = st.caste
            WHERE st.sub_caste IS NOT NULL AND st.sub_caste <> ""');
    }

    public function down()
    {
        $this->forge->dropTable('school_masters', true);
        $this->forge->dropTable('sub_castes', true);
        $this->forge->dropTable('castes', true);
    }
}
