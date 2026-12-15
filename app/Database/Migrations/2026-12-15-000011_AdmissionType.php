<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * New or old student: "Old" is a child already studying in the school whose record is entered now
 * (own admission no., admission date in the past). Fees can treat new admissions differently later.
 */
class AdmissionType extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE students ADD COLUMN admission_type ENUM('New','Old') NOT NULL DEFAULT 'New' AFTER admitted_on");
        // students admitted before the school's first session in this system count as old
        $this->db->query("UPDATE students SET admission_type = 'Old' WHERE admitted_on < DATE_SUB(CURDATE(), INTERVAL 1 YEAR)");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE students DROP COLUMN admission_type');
    }
}
