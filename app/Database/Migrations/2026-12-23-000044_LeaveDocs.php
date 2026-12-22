<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Leave applications with a supporting document (PDF / photo, kept privately); leave types can require one above a number of days */
class LeaveDocs extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE staff_leaves ADD doc_path VARCHAR(255) NULL AFTER reason, ADD doc_name VARCHAR(150) NULL AFTER doc_path, ADD doc_mime VARCHAR(60) NULL AFTER doc_name');
        // 0 = never; 1 = always; n = when the leave is n days or more
        $this->db->query('ALTER TABLE leave_types ADD doc_from_days TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER days');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE staff_leaves DROP doc_path, DROP doc_name, DROP doc_mime');
        $this->db->query('ALTER TABLE leave_types DROP doc_from_days');
    }
}
