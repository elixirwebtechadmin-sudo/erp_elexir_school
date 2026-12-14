<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The 12 months of each school's session (start month → end month) with collection settings:
 * full / fees / transport collection, due date and late fine.
 */
class SessionMonths extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE session_months (
            id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id            INT UNSIGNED NOT NULL,
            session_id           SMALLINT UNSIGNED NOT NULL,
            month_no             TINYINT UNSIGNED NOT NULL,             -- 1 = January … 12 = December
            year                 SMALLINT UNSIGNED NOT NULL,            -- calendar year of this month
            position             TINYINT UNSIGNED NOT NULL,             -- 1 … 12 inside the session
            full_collection      TINYINT(1) NOT NULL DEFAULT 0,         -- collect the whole year's fee in this month
            fees_collection      TINYINT(1) NOT NULL DEFAULT 1,
            transport_collection TINYINT(1) NOT NULL DEFAULT 1,
            due_date             DATE NOT NULL,
            fine_amount          DECIMAL(10,2) NOT NULL DEFAULT 0,
            fine_type            ENUM('monthly','daily') NOT NULL DEFAULT 'daily',
            updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_school_session_month (school_id, session_id, month_no),
            INDEX ix_due (school_id, due_date),
            FOREIGN KEY (school_id, session_id) REFERENCES school_sessions(school_id, session_id)
        ) ENGINE=InnoDB");

        // Months for every session already switched on
        $svc = new \App\Libraries\SchoolService($this->db);
        foreach ($this->db->table('school_sessions')->where('is_active', 1)->get()->getResultArray() as $ss) {
            $svc->generateMonths((int) $ss['school_id'], (int) $ss['session_id']);
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS session_months');
    }
}
