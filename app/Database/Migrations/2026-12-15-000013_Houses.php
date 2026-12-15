<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * School houses (e.g. Red Mustang, Golden Stallion) and each student's house.
 */
class Houses extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE houses (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id  INT UNSIGNED NOT NULL,
            name       VARCHAR(40)  NOT NULL,
            color      CHAR(7)      NOT NULL DEFAULT '#1F6FEB',
            sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY uq_house (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        ) ENGINE=InnoDB");
        $this->db->query('ALTER TABLE students ADD COLUMN house_id INT UNSIGNED NULL, ADD INDEX ix_house (house_id),
            ADD CONSTRAINT fk_student_house FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE SET NULL');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE students DROP FOREIGN KEY fk_student_house, DROP INDEX ix_house, DROP COLUMN house_id');
        $this->forge->dropTable('houses', true);
    }
}
