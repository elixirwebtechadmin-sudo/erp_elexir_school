<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Company settings edited by the super admin (name, logo, address, phone, helpline …).
 * Shown on every school page; the helpline only on the sign-in pages.
 */
class CompanySettings extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE company_settings (
            setting_key  VARCHAR(60) NOT NULL PRIMARY KEY,
            value        TEXT NULL,
            updated_by   INT UNSIGNED NULL,
            updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        $c = config('Company');
        foreach (['name' => $c->name, 'tagline' => $c->tagline, 'gstin' => $c->gstin, 'address' => $c->address, 'email' => $c->email, 'payment_note' => $c->paymentNote] as $k => $v) {
            $this->db->table('company_settings')->insert(['setting_key' => $k, 'value' => (string) $v]);
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS company_settings');
    }
}
