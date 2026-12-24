<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * How a school's billing periods run:
 *  - start   : full cycles from the joining date (yearly = 12 months from joining, e.g. Dec → Nov)
 *  - session : cycles follow the academic session; the first bill is pro-rata up to the session end
 * Schools that exist keep 'session' (how they have been billed so far); new schools default to 'start'.
 */
class BillFrom extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE schools ADD bill_from ENUM('start','session') NOT NULL DEFAULT 'start' AFTER billing_cycle");
        $this->db->query("UPDATE schools SET bill_from = 'session'");
    }

    public function down()
    {
        $this->forge->dropColumn('schools', 'bill_from');
    }
}
