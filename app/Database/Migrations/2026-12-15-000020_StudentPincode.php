<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Pincode for students (and admission applications, so it carries over when admission is granted) */
class StudentPincode extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE students ADD pincode CHAR(6) NULL AFTER address');
        $this->db->query('ALTER TABLE admission_applications ADD pincode CHAR(6) NULL AFTER address');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE students DROP COLUMN pincode');
        $this->db->query('ALTER TABLE admission_applications DROP COLUMN pincode');
    }
}
