<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff profile details (My Profile): personal info, qualification, photo and signature.
 * Aadhaar is kept only as a keyed hash + last 4 digits, like parents.
 */
class StaffProfiles extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE staff_profiles (
            user_id        INT UNSIGNED NOT NULL PRIMARY KEY,
            gender         ENUM('Male','Female','Other') NULL,
            whatsapp_no    VARCHAR(20)  NULL,
            dob            DATE NULL,
            spouse_name    VARCHAR(120) NULL,
            aadhaar_hash   CHAR(64) NULL,
            aadhaar_last4  CHAR(4)  NULL,
            address        VARCHAR(255) NULL,
            blood_group    ENUM('A+','A-','B+','B-','O+','O-','AB+','AB-') NULL,
            designation    VARCHAR(60)  NULL,
            qualification  VARCHAR(120) NULL,
            department     VARCHAR(60)  NULL,
            photo_url      VARCHAR(255) NULL,
            signature_url  VARCHAR(255) NULL,
            updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS staff_profiles');
    }
}
