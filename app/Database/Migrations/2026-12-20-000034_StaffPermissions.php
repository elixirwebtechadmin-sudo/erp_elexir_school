<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff permissions for the admin panel: modules by designation and per person (person wins),
 * and which classes / sections a person may work with.
 */
class StaffPermissions extends Migration
{
    public function up()
    {
        $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE designation_permissions (
            school_id INT UNSIGNED NOT NULL, designation VARCHAR(60) NOT NULL, module VARCHAR(30) NOT NULL, level ENUM('view','full') NOT NULL,
            updated_by INT UNSIGNED NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (school_id, designation, module),
            CONSTRAINT fk_dp_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE user_permissions (
            user_id INT UNSIGNED NOT NULL, module VARCHAR(30) NOT NULL, level ENUM('none','view','full') NOT NULL COMMENT 'none = no access even if the designation has it',
            updated_by INT UNSIGNED NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, module),
            CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE) $t");
        $this->db->query("ALTER TABLE users ADD class_scope ENUM('all','own','list') NOT NULL DEFAULT 'all' COMMENT 'admin panel: all classes, their class / subject teacher sections, or the sections listed (user_sections)' AFTER work_session_id");
        $this->db->query("CREATE TABLE user_sections (
            user_id INT UNSIGNED NOT NULL, section_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (user_id, section_id),
            CONSTRAINT fk_us_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_us_section FOREIGN KEY (section_id) REFERENCES sections (id) ON DELETE CASCADE) $t");
    }

    public function down()
    {
        $this->forge->dropTable('user_sections', true);
        $this->db->query('ALTER TABLE users DROP COLUMN class_scope');
        $this->forge->dropTable('user_permissions', true);
        $this->forge->dropTable('designation_permissions', true);
    }
}
