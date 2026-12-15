<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Admission applications (Admission Mgmt → Applications), kept apart from students until the school grants admission.
 * Parents fill them from the school's public link, staff from the admin panel. Aadhaar numbers: secure code + last 4 digits only.
 * Also adds the extra registration fields to students so nothing is lost when an application becomes a student.
 */
class AdmissionApplications extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE students
            ADD COLUMN other_languages  VARCHAR(120) NULL,
            ADD COLUMN transport        TINYINT(1)   NOT NULL DEFAULT 0,
            ADD COLUMN area             VARCHAR(80)  NULL,
            ADD COLUMN apl_bpl          ENUM('None','APL','BPL') NULL,
            ADD COLUMN previous_school  VARCHAR(150) NULL,
            ADD COLUMN previous_class   VARCHAR(40)  NULL,
            ADD COLUMN father_employer  VARCHAR(120) NULL,
            ADD COLUMN mother_email     VARCHAR(150) NULL,
            ADD COLUMN mother_occupation VARCHAR(80) NULL,
            ADD COLUMN mother_employer  VARCHAR(120) NULL,
            ADD COLUMN application_id   BIGINT UNSIGNED NULL");

        $this->db->query("ALTER TABLE schools ADD COLUMN online_admission TINYINT(1) NOT NULL DEFAULT 1");

        $this->db->query("CREATE TABLE admission_applications (
            id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id         INT UNSIGNED      NOT NULL,
            app_no            VARCHAR(20)       NOT NULL,                 -- 'APP/2026/0001'
            token             CHAR(32)          NOT NULL,                 -- private link for the parent to view / print
            source            ENUM('parent','staff') NOT NULL,
            status            ENUM('Pending','Admitted','Rejected') NOT NULL DEFAULT 'Pending',
            session_id        SMALLINT UNSIGNED NULL,                     -- session applied for
            seeking_class_id  INT UNSIGNED      NULL,
            -- student
            name VARCHAR(120) NOT NULL, gender VARCHAR(20) NOT NULL, dob DATE NOT NULL,
            aadhaar_hash CHAR(64) NULL, aadhaar_last4 CHAR(4) NULL,
            nationality VARCHAR(30) NOT NULL DEFAULT 'Indian', religion VARCHAR(30) NULL, category VARCHAR(20) NULL,
            caste VARCHAR(40) NULL, sub_caste VARCHAR(40) NULL, blood_group VARCHAR(4) NULL, mother_tongue VARCHAR(40) NULL,
            other_languages VARCHAR(120) NULL, address VARCHAR(255) NULL, transport TINYINT(1) NOT NULL DEFAULT 0, area VARCHAR(80) NULL,
            apl_bpl ENUM('None','APL','BPL') NULL, previous_school VARCHAR(150) NULL, previous_class VARCHAR(40) NULL, sts_no VARCHAR(30) NULL,
            photo_url VARCHAR(255) NULL,
            -- parents
            father_name VARCHAR(120) NULL, father_phone VARCHAR(20) NULL, father_email VARCHAR(150) NULL, father_occupation VARCHAR(80) NULL,
            father_employer VARCHAR(120) NULL, father_aadhaar_hash CHAR(64) NULL, father_aadhaar_last4 CHAR(4) NULL,
            mother_name VARCHAR(120) NULL, mother_phone VARCHAR(20) NULL, mother_email VARCHAR(150) NULL, mother_occupation VARCHAR(80) NULL,
            mother_employer VARCHAR(120) NULL, mother_aadhaar_hash CHAR(64) NULL, mother_aadhaar_last4 CHAR(4) NULL,
            -- office
            remarks       VARCHAR(255) NULL,
            decided_by    INT UNSIGNED NULL,
            decided_at    DATETIME     NULL,
            student_id    BIGINT UNSIGNED NULL,
            created_by    INT UNSIGNED NULL,
            ip            VARCHAR(45)  NULL,
            created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at    TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_app_no (school_id, app_no),
            UNIQUE KEY uq_token (token),
            INDEX ix_school_status (school_id, status, id),
            INDEX ix_phone (school_id, father_phone),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('admission_applications', true);
        $this->db->query('ALTER TABLE schools DROP COLUMN online_admission');
        $this->db->query('ALTER TABLE students DROP COLUMN other_languages, DROP COLUMN transport, DROP COLUMN area, DROP COLUMN apl_bpl, DROP COLUMN previous_school,
            DROP COLUMN previous_class, DROP COLUMN father_employer, DROP COLUMN mother_email, DROP COLUMN mother_occupation, DROP COLUMN mother_employer, DROP COLUMN application_id');
    }
}
