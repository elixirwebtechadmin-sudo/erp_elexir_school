<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Staff management: full staff details (job, bank, statutory) on staff_profiles, and each school's designation list.
 * Staff are users of the school (school admin / teacher roles) with a staff profile.
 */
class StaffManagement extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE staff_profiles
            ADD COLUMN employee_code      VARCHAR(20)  NULL AFTER user_id,
            ADD COLUMN phone              VARCHAR(20)  NULL AFTER employee_code,
            ADD COLUMN staff_category     ENUM('Teaching','Non-Teaching') NULL,
            ADD COLUMN bank_account       VARCHAR(30)  NULL,
            ADD COLUMN ifsc               VARCHAR(11)  NULL,
            ADD COLUMN bank_name          VARCHAR(80)  NULL,
            ADD COLUMN pan                VARCHAR(10)  NULL,
            ADD COLUMN uan                VARCHAR(12)  NULL,
            ADD COLUMN doj                DATE         NULL,
            ADD COLUMN relieving_date     DATE         NULL,
            ADD COLUMN salary_start       DATE         NULL,          -- first month salary is paid (1st of the month)
            ADD COLUMN payment_mode       VARCHAR(10)  NULL,          -- SB / OB / Cash
            ADD COLUMN employment_category VARCHAR(20) NULL,          -- school's own codes, e.g. LA, LAP, Vol, DW
            ADD COLUMN status_note        VARCHAR(255) NULL,
            ADD INDEX ix_code (employee_code)");
        $this->db->query("CREATE TABLE designations (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id  INT UNSIGNED NOT NULL,
            name       VARCHAR(60)  NOT NULL,
            sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY uq_designation (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        ) ENGINE=InnoDB");
        // staff already in the system get a staff ID
        foreach ($this->db->query("SELECT u.id, u.school_id, s.code FROM users u JOIN roles r ON r.id = u.role_id JOIN schools s ON s.id = u.school_id
            WHERE r.role_key IN ('school_admin','teacher') ORDER BY u.school_id, u.id")->getResultArray() as $i => $u) {
            $this->db->query('INSERT INTO staff_profiles (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id', [$u['id']]);
            $n = (int) $this->db->query("SELECT COUNT(*) n FROM staff_profiles sp JOIN users x ON x.id = sp.user_id WHERE x.school_id = ? AND sp.employee_code IS NOT NULL", [$u['school_id']])->getRow()->n;
            $this->db->query('UPDATE staff_profiles SET employee_code = ? WHERE user_id = ? AND employee_code IS NULL', [$u['code'] . '-' . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT), $u['id']]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('designations', true);
        $this->db->query('ALTER TABLE staff_profiles DROP INDEX ix_code, DROP COLUMN employee_code, DROP COLUMN phone, DROP COLUMN staff_category, DROP COLUMN bank_account,
            DROP COLUMN ifsc, DROP COLUMN bank_name, DROP COLUMN pan, DROP COLUMN uan, DROP COLUMN doj, DROP COLUMN relieving_date, DROP COLUMN salary_start,
            DROP COLUMN payment_mode, DROP COLUMN employment_category, DROP COLUMN status_note');
    }
}
