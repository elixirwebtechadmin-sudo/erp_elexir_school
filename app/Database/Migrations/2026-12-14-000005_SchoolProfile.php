<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * School profile details edited by the school admin (Configuration → School Profile).
 */
class SchoolProfile extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE schools
            ADD COLUMN short_name         VARCHAR(60)  NULL AFTER name,
            ADD COLUMN whatsapp_no        VARCHAR(20)  NULL AFTER phone,
            ADD COLUMN reg_year           SMALLINT UNSIGNED NULL AFTER tagline,
            ADD COLUMN reg_no             VARCHAR(40)  NULL AFTER reg_year,
            ADD COLUMN affiliation_no     VARCHAR(40)  NULL AFTER reg_no,
            ADD COLUMN board              VARCHAR(60)  NULL AFTER affiliation_no,
            ADD COLUMN institution_code   VARCHAR(40)  NULL AFTER board,           -- e.g. UDISE code
            ADD COLUMN admission_no_start INT UNSIGNED NOT NULL DEFAULT 1 AFTER institution_code");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE schools DROP COLUMN short_name, DROP COLUMN whatsapp_no, DROP COLUMN reg_year, DROP COLUMN reg_no,
            DROP COLUMN affiliation_no, DROP COLUMN board, DROP COLUMN institution_code, DROP COLUMN admission_no_start');
    }
}
