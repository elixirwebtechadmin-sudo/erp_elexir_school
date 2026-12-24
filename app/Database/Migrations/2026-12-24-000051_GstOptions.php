<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * GST on subscription bills:
 *  - company default rate (Company settings → gst_pct, 18 when not set)
 *  - per school: NULL = company default, 0 = bills without GST, or its own rate
 *  - per receipt: the rate used, so a single unpaid bill can be switched between GST and without-GST
 */
class GstOptions extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE schools ADD gst_pct DECIMAL(5,2) NULL DEFAULT NULL AFTER bill_from');
        $this->db->query('ALTER TABLE subscription_receipts ADD gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18 AFTER amount');
        $this->db->query('UPDATE subscription_receipts SET gst_pct = IF(amount > 0, ROUND(tax * 100 / amount), 18)');
    }

    public function down()
    {
        $this->forge->dropColumn('schools', 'gst_pct');
        $this->forge->dropColumn('subscription_receipts', 'gst_pct');
    }
}
