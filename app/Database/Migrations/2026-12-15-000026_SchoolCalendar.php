<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** School calendar: events, celebrations and holidays with a from–to date */
class SchoolCalendar extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE school_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            title VARCHAR(150) NOT NULL,
            type ENUM('Event','Celebration','Holiday') NOT NULL DEFAULT 'Event',
            from_date DATE NOT NULL,
            to_date DATE NOT NULL,
            audience ENUM('Everyone','Students','Staff','Parents') NOT NULL DEFAULT 'Everyone',
            description VARCHAR(500) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_school_dates (school_id, from_date, to_date),
            CONSTRAINT fk_events_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        $this->forge->dropTable('school_events', true);
    }
}
