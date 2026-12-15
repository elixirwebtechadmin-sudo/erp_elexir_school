<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Transport: areas with a monthly fee per session, buses (with live location), bus trips and the areas they serve,
 * and each student's transport for a session. Transport fees are bill lines (student_fees) on the school's
 * transport fee head, so they show up in Collect Fee as well as in the separate Transport collection.
 */
class Transport extends Migration
{
    public function up()
    {
        $db = $this->db;
        $db->query('ALTER TABLE fee_heads ADD is_transport TINYINT(1) NOT NULL DEFAULT 0 AFTER hostel_only');
        $db->query("ALTER TABLE fee_payments ADD kind ENUM('fees','transport') NOT NULL DEFAULT 'fees' AFTER status");
        $db->query('ALTER TABLE student_fees ADD transport_area_id INT UNSIGNED NULL AFTER discount');

        $db->query('CREATE TABLE transport_areas (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id   INT UNSIGNED NOT NULL,
            name        VARCHAR(80) NOT NULL,
            latitude    DECIMAL(10,7) NULL,
            longitude   DECIMAL(10,7) NULL,
            created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_area (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->query('CREATE TABLE transport_area_fees (
            school_id   INT UNSIGNED NOT NULL,
            session_id  SMALLINT UNSIGNED NOT NULL,
            area_id     INT UNSIGNED NOT NULL,
            amount      DECIMAL(10,2) NOT NULL,
            PRIMARY KEY (session_id, area_id),
            KEY ix_school (school_id, session_id),
            FOREIGN KEY (area_id) REFERENCES transport_areas (id) ON DELETE CASCADE,
            FOREIGN KEY (school_id, session_id) REFERENCES school_sessions (school_id, session_id)
        ) ENGINE=InnoDB');
        $db->query("CREATE TABLE vehicles (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id      INT UNSIGNED NOT NULL,
            reg_no         VARCHAR(20) NOT NULL,
            bus_no         VARCHAR(20) NULL,
            type           ENUM('Bus','Mini Bus','Van','Auto','Other') NOT NULL DEFAULT 'Bus',
            seats          SMALLINT UNSIGNED NULL,
            driver_name    VARCHAR(80) NULL,
            driver_phone   VARCHAR(15) NULL,
            helper_name    VARCHAR(80) NULL,
            helper_phone   VARCHAR(15) NULL,
            gps_url        VARCHAR(255) NULL,
            track_token    CHAR(32) NOT NULL,
            latitude       DECIMAL(10,7) NULL,
            longitude      DECIMAL(10,7) NULL,
            speed_kmph     DECIMAL(5,1) NULL,
            location_at    DATETIME NULL,
            insurance_upto DATE NULL,
            fitness_upto   DATE NULL,
            permit_upto    DATE NULL,
            puc_upto       DATE NULL,
            status         ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
            note           VARCHAR(255) NULL,
            created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_reg (school_id, reg_no),
            UNIQUE KEY uq_token (track_token),
            FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        $db->query("CREATE TABLE bus_trips (
            id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id   INT UNSIGNED NOT NULL,
            session_id  SMALLINT UNSIGNED NOT NULL,
            vehicle_id  INT UNSIGNED NOT NULL,
            name        VARCHAR(60) NOT NULL,
            direction   ENUM('pickup','drop') NOT NULL,
            start_time  TIME NULL,
            is_active   TINYINT(1) NOT NULL DEFAULT 1,
            KEY ix_school_session (school_id, session_id),
            FOREIGN KEY (vehicle_id) REFERENCES vehicles (id) ON DELETE CASCADE,
            FOREIGN KEY (school_id, session_id) REFERENCES school_sessions (school_id, session_id)
        ) ENGINE=InnoDB");
        $db->query('CREATE TABLE bus_trip_stops (
            trip_id     INT UNSIGNED NOT NULL,
            area_id     INT UNSIGNED NOT NULL,
            stop_time   TIME NULL,
            sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (trip_id, area_id),
            KEY ix_area (area_id),
            FOREIGN KEY (trip_id) REFERENCES bus_trips (id) ON DELETE CASCADE,
            FOREIGN KEY (area_id) REFERENCES transport_areas (id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $db->query("CREATE TABLE student_transport (
            enrollment_id  BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            school_id      INT UNSIGNED NOT NULL,
            session_id     SMALLINT UNSIGNED NOT NULL,
            status         TINYINT(1) NOT NULL DEFAULT 1,
            area_id        INT UNSIGNED NULL,
            start_month    TINYINT UNSIGNED NULL,
            end_month      TINYINT UNSIGNED NULL,
            pickup_trip_id INT UNSIGNED NULL,
            drop_trip_id   INT UNSIGNED NULL,
            conc_type      ENUM('none','amount','percent') NOT NULL DEFAULT 'none',
            conc_value     DECIMAL(10,2) NOT NULL DEFAULT 0,
            conc_note      VARCHAR(150) NULL,
            updated_by     INT UNSIGNED NULL,
            updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY ix_school_session (school_id, session_id, status),
            KEY ix_area (area_id),
            FOREIGN KEY (enrollment_id) REFERENCES student_enrollments (id) ON DELETE CASCADE,
            FOREIGN KEY (area_id) REFERENCES transport_areas (id) ON DELETE SET NULL,
            FOREIGN KEY (pickup_trip_id) REFERENCES bus_trips (id) ON DELETE SET NULL,
            FOREIGN KEY (drop_trip_id) REFERENCES bus_trips (id) ON DELETE SET NULL
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        foreach (['student_transport', 'bus_trip_stops', 'bus_trips', 'vehicles', 'transport_area_fees', 'transport_areas'] as $t) {
            $this->forge->dropTable($t, true);
        }
        $this->db->query('ALTER TABLE student_fees DROP COLUMN transport_area_id');
        $this->db->query('ALTER TABLE fee_payments DROP COLUMN kind');
        $this->db->query('ALTER TABLE fee_heads DROP COLUMN is_transport');
    }
}
