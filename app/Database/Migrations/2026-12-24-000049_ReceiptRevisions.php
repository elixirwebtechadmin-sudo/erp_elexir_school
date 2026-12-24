<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Unpaid subscription receipts can be re-priced when a school's package (or the package price) changes: keep what it was */
class ReceiptRevisions extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE subscription_receipts ADD revised_at DATETIME NULL AFTER reference, ADD revision_note VARCHAR(255) NULL AFTER revised_at');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE subscription_receipts DROP revised_at, DROP revision_note');
    }
}
