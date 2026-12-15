<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Hostel: buildings, rooms (with any number of key numbers), beds, and which student has which bed.
 * A student with a bed is marked hostel (students.hostel = 1), so the fee heads ticked "Hostel students only"
 * are billed to them, from the month they join (student_enrollments.hostel_from) and, after leaving,
 * till the month chosen (hostel_to).
 */
class Hostel extends Migration
{
    public function up()
    {
        $db = $this->db;
        $db->query('ALTER TABLE student_enrollments ADD hostel_from TINYINT UNSIGNED NULL, ADD hostel_to TINYINT UNSIGNED NULL');

        $db->query("CREATE TABLE hostel_buildings (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id    INT UNSIGNED NOT NULL,
            name         VARCHAR(80) NOT NULL,
            type         ENUM('Boys','Girls','Co-ed') NOT NULL DEFAULT 'Boys',
            warden_name  VARCHAR(80) NULL,
            warden_phone VARCHAR(15) NULL,
            note         VARCHAR(255) NULL,
            status       ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_name (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        $db->query("CREATE TABLE hostel_rooms (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id    INT UNSIGNED NOT NULL,
            building_id  INT UNSIGNED NOT NULL,
            room_no      VARCHAR(20) NOT NULL,
            floor        VARCHAR(20) NULL,
            room_type    VARCHAR(40) NULL,
            note         VARCHAR(255) NULL,
            status       ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            UNIQUE KEY uq_room (building_id, room_no),
            FOREIGN KEY (building_id) REFERENCES hostel_buildings (id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        $db->query('CREATE TABLE hostel_room_keys (
            id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            room_id  INT UNSIGNED NOT NULL,
            key_no   VARCHAR(30) NOT NULL,
            holder   VARCHAR(80) NULL,
            UNIQUE KEY uq_key (room_id, key_no),
            FOREIGN KEY (room_id) REFERENCES hostel_rooms (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->query("CREATE TABLE hostel_beds (
            id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            room_id  INT UNSIGNED NOT NULL,
            bed_no   VARCHAR(10) NOT NULL,
            status   ENUM('Available','Blocked') NOT NULL DEFAULT 'Available',
            note     VARCHAR(150) NULL,
            UNIQUE KEY uq_bed (room_id, bed_no),
            FOREIGN KEY (room_id) REFERENCES hostel_rooms (id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        // one active bed per student and one active student per bed, enforced by the database
        $db->query("CREATE TABLE hostel_allocations (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id   INT UNSIGNED NOT NULL,
            student_id  BIGINT UNSIGNED NOT NULL,
            bed_id      INT UNSIGNED NOT NULL,
            from_date   DATE NOT NULL,
            to_date     DATE NULL,
            status      ENUM('Active','Left','Shifted') NOT NULL DEFAULT 'Active',
            note        VARCHAR(255) NULL,
            created_by  INT UNSIGNED NULL,
            ended_by    INT UNSIGNED NULL,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            active_bed  INT UNSIGNED AS (IF(status = 'Active', bed_id, NULL)) PERSISTENT,
            active_stu  BIGINT UNSIGNED AS (IF(status = 'Active', student_id, NULL)) PERSISTENT,
            UNIQUE KEY uq_active_bed (active_bed),
            UNIQUE KEY uq_active_student (active_stu),
            KEY ix_school (school_id, status),
            FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
            FOREIGN KEY (bed_id) REFERENCES hostel_beds (id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        foreach (['hostel_allocations', 'hostel_beds', 'hostel_room_keys', 'hostel_rooms', 'hostel_buildings'] as $t) {
            $this->forge->dropTable($t, true);
        }
        $this->db->query('ALTER TABLE student_enrollments DROP COLUMN hostel_from, DROP COLUMN hostel_to');
    }
}
