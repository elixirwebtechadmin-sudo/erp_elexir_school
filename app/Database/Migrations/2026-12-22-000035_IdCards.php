<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** ID cards: design settings for student and staff cards, and a log of what was printed */
class IdCards extends Migration
{
    public function up()
    {
        $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE id_card_settings (
            school_id INT UNSIGNED NOT NULL, kind ENUM('student','staff') NOT NULL, settings JSON NOT NULL, signature_url VARCHAR(255) NULL,
            updated_by INT UNSIGNED NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (school_id, kind),
            CONSTRAINT fk_ics_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE id_card_prints (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, kind ENUM('student','staff') NOT NULL,
            person_id BIGINT UNSIGNED NOT NULL COMMENT 'enrollment id (student) or user id (staff)', variant VARCHAR(12) NULL COMMENT 'transport / regular / staff',
            batch VARCHAR(16) NOT NULL, printed_by INT UNSIGNED NULL, printed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_person (school_id, kind, person_id), KEY ix_batch (batch)) $t");
    }

    public function down()
    {
        $this->forge->dropTable('id_card_prints', true);
        $this->forge->dropTable('id_card_settings', true);
    }
}
