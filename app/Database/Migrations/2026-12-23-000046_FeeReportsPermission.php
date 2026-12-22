<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** The new "Fee Reports" permission: everyone who already has Fee Management gets it at the same level */
class FeeReportsPermission extends Migration
{
    public function up()
    {
        $this->db->query('INSERT IGNORE INTO designation_permissions (school_id, designation, module, level)
            SELECT school_id, designation, "fee_reports", level FROM designation_permissions WHERE module = "fees"');
        $this->db->query('INSERT IGNORE INTO user_permissions (user_id, module, level) SELECT user_id, "fee_reports", level FROM user_permissions WHERE module = "fees"');
    }

    public function down()
    {
    }
}
