<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Attendance of three kinds, one row per student per day:
 *  - class:  attendance (existing) P Present, A Absent, L Leave, H Holiday; now with remark and who marked it
 *  - bus:    bus_attendance, per direction (pickup / drop), with the bus trip it was taken on
 *  - hostel: hostel_attendance, per roll call (Morning / Night), with the building; L = on leave / out pass
 */
class AttendanceTypes extends Migration
{
    public function up()
    {
        $db = $this->db;
        $db->query('ALTER TABLE attendance ADD remark VARCHAR(100) NULL, ADD marked_by INT UNSIGNED NULL, ADD marked_at TIMESTAMP NULL DEFAULT NULL, ADD KEY ix_date (att_date)');
        $db->query("CREATE TABLE bus_attendance (
            enrollment_id BIGINT UNSIGNED NOT NULL,
            att_date      DATE NOT NULL,
            direction     ENUM('pickup','drop') NOT NULL,
            trip_id       INT UNSIGNED NULL,
            status        ENUM('P','A') NOT NULL,
            remark        VARCHAR(100) NULL,
            marked_by     INT UNSIGNED NULL,
            marked_at     TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (enrollment_id, att_date, direction),
            KEY ix_trip (trip_id, att_date),
            KEY ix_date (att_date),
            FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE,
            FOREIGN KEY (trip_id) REFERENCES bus_trips (id) ON DELETE SET NULL
        ) ENGINE=InnoDB");
        $db->query("CREATE TABLE hostel_attendance (
            enrollment_id BIGINT UNSIGNED NOT NULL,
            att_date      DATE NOT NULL,
            slot          ENUM('Morning','Night') NOT NULL,
            building_id   INT UNSIGNED NULL,
            status        ENUM('P','A','L') NOT NULL,
            remark        VARCHAR(100) NULL,
            marked_by     INT UNSIGNED NULL,
            marked_at     TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (enrollment_id, att_date, slot),
            KEY ix_building (building_id, att_date),
            KEY ix_date (att_date),
            FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE,
            FOREIGN KEY (building_id) REFERENCES hostel_buildings (id) ON DELETE SET NULL
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('hostel_attendance', true);
        $this->forge->dropTable('bus_attendance', true);
        $this->db->query('ALTER TABLE attendance DROP KEY ix_date, DROP COLUMN remark, DROP COLUMN marked_by, DROP COLUMN marked_at');
    }
}
