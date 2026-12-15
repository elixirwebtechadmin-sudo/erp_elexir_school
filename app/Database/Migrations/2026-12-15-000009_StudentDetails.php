<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Full student registration details (personal, academic, father and mother),
 * enable / disable (Inactive status), and issued documents: TC, bonafide, travel NOC, defaulter notice.
 * Aadhaar numbers are stored only as a secure code plus the last 4 digits.
 */
class StudentDetails extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE students
            MODIFY status ENUM('Active','Inactive','Left','Alumni') NOT NULL DEFAULT 'Active',
            ADD COLUMN aadhaar_hash        CHAR(64)     NULL,
            ADD COLUMN aadhaar_last4       CHAR(4)      NULL,
            ADD COLUMN nationality         VARCHAR(30)  NOT NULL DEFAULT 'Indian',
            ADD COLUMN religion            VARCHAR(30)  NULL,
            ADD COLUMN caste               VARCHAR(40)  NULL,
            ADD COLUMN sub_caste           VARCHAR(40)  NULL,
            ADD COLUMN category            VARCHAR(20)  NULL,
            ADD COLUMN blood_group         VARCHAR(4)   NULL,
            ADD COLUMN mother_tongue       VARCHAR(40)  NULL,
            ADD COLUMN register_no         VARCHAR(30)  NULL,
            ADD COLUMN sts_no              VARCHAR(30)  NULL,
            ADD COLUMN registered_on       DATE         NULL,
            ADD COLUMN address             VARCHAR(255) NULL,
            ADD COLUMN photo_url           VARCHAR(255) NULL,
            ADD COLUMN father_name         VARCHAR(120) NULL,
            ADD COLUMN father_phone        VARCHAR(20)  NULL,
            ADD COLUMN father_email        VARCHAR(150) NULL,
            ADD COLUMN father_occupation   VARCHAR(80)  NULL,
            ADD COLUMN father_aadhaar_last4 CHAR(4)     NULL,
            ADD COLUMN mother_name         VARCHAR(120) NULL,
            ADD COLUMN mother_phone        VARCHAR(20)  NULL,
            ADD COLUMN mother_aadhaar_last4 CHAR(4)     NULL,
            ADD COLUMN status_note         VARCHAR(255) NULL,
            ADD COLUMN updated_at          TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            ADD UNIQUE KEY uq_student_aadhaar (school_id, aadhaar_hash),
            ADD INDEX ix_school_status (school_id, status)");

        // fill father / mother from the linked parent of students admitted earlier
        $this->db->query("UPDATE students st JOIN student_guardians sg ON sg.student_id = st.id AND sg.is_primary = 1 JOIN guardians g ON g.id = sg.guardian_id
            SET st.father_name = IF(sg.relation = 'Father', g.name, st.father_name), st.father_phone = IF(sg.relation = 'Father', g.phone, st.father_phone),
                st.father_email = IF(sg.relation = 'Father', g.email, st.father_email), st.father_occupation = IF(sg.relation = 'Father', g.occupation, st.father_occupation),
                st.father_aadhaar_last4 = IF(sg.relation = 'Father', g.aadhaar_last4, st.father_aadhaar_last4),
                st.mother_name = IF(sg.relation = 'Mother', g.name, st.mother_name), st.mother_phone = IF(sg.relation = 'Mother', g.phone, st.mother_phone),
                st.mother_aadhaar_last4 = IF(sg.relation = 'Mother', g.aadhaar_last4, st.mother_aadhaar_last4),
                st.address = g.address, st.registered_on = st.admitted_on");

        // TC, bonafide, travel NOC and defaulter notices issued to students
        $this->db->query("CREATE TABLE student_documents (
            id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id   INT UNSIGNED    NOT NULL,
            student_id  BIGINT UNSIGNED NOT NULL,
            session_id  SMALLINT UNSIGNED NULL,
            type        ENUM('tc','bonafide','travel_noc','defaulter') NOT NULL,
            serial_no   VARCHAR(30)     NOT NULL,                -- 'TC/2026/0001'
            issued_on   DATE            NOT NULL,
            details     JSON            NULL,                    -- what was printed (reason, purpose, dates, amount …)
            issued_by   INT UNSIGNED    NULL,
            cancelled   TINYINT(1)      NOT NULL DEFAULT 0,
            created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_serial (school_id, type, serial_no),
            INDEX ix_student (student_id, type),
            FOREIGN KEY (school_id)  REFERENCES schools(id),
            FOREIGN KEY (student_id) REFERENCES students(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('student_documents', true);
        $this->db->query("ALTER TABLE students DROP INDEX uq_student_aadhaar, DROP INDEX ix_school_status,
            DROP COLUMN aadhaar_hash, DROP COLUMN aadhaar_last4, DROP COLUMN nationality, DROP COLUMN religion, DROP COLUMN caste, DROP COLUMN sub_caste,
            DROP COLUMN category, DROP COLUMN blood_group, DROP COLUMN mother_tongue, DROP COLUMN register_no, DROP COLUMN sts_no, DROP COLUMN registered_on,
            DROP COLUMN address, DROP COLUMN photo_url, DROP COLUMN father_name, DROP COLUMN father_phone, DROP COLUMN father_email, DROP COLUMN father_occupation,
            DROP COLUMN father_aadhaar_last4, DROP COLUMN mother_name, DROP COLUMN mother_phone, DROP COLUMN mother_aadhaar_last4, DROP COLUMN status_note, DROP COLUMN updated_at,
            MODIFY status ENUM('Active','Left','Alumni') NOT NULL DEFAULT 'Active'");
    }
}
