<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Extra services billed to schools (domain, hosting renewal, page design, AMC…): one-time bills or repeating subscriptions.
 */
class ServiceBilling extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE service_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description VARCHAR(255) NULL,
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18,
            billing ENUM('one_time','recurring') NOT NULL DEFAULT 'one_time',
            cycle ENUM('monthly','quarterly','half_yearly','yearly') NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_service_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE service_subscriptions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            item_id INT UNSIGNED NULL,
            description VARCHAR(150) NOT NULL,
            qty DECIMAL(10,2) NOT NULL DEFAULT 1,
            rate DECIMAL(12,2) NOT NULL,
            gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18,
            cycle ENUM('monthly','quarterly','half_yearly','yearly') NOT NULL,
            start_on DATE NOT NULL,
            next_bill_on DATE NOT NULL,
            end_on DATE NULL,
            status ENUM('Active','Paused','Ended') NOT NULL DEFAULT 'Active',
            notes VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            KEY ix_due (status, next_bill_on),
            CONSTRAINT fk_ssub_school FOREIGN KEY (school_id) REFERENCES schools (id),
            CONSTRAINT fk_ssub_item FOREIGN KEY (item_id) REFERENCES service_items (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE service_bills (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            bill_no VARCHAR(24) NOT NULL,
            school_id INT UNSIGNED NOT NULL,
            subscription_id INT UNSIGNED NULL,
            period_start DATE NULL,
            period_end DATE NULL,
            issued_on DATE NOT NULL,
            due_on DATE NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL,
            discount DECIMAL(12,2) NOT NULL DEFAULT 0,
            tax DECIMAL(12,2) NOT NULL,
            total DECIMAL(12,2) NOT NULL,
            notes VARCHAR(500) NULL,
            paid_on DATE NULL,
            payment_mode VARCHAR(20) NULL,
            reference VARCHAR(60) NULL,
            cancelled_at DATETIME NULL,
            cancel_reason VARCHAR(255) NULL,
            cancelled_by INT UNSIGNED NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_bill_no (bill_no),
            UNIQUE KEY uq_sub_period (subscription_id, period_start),
            KEY ix_school (school_id),
            KEY ix_due (paid_on, due_on),
            CONSTRAINT fk_sbill_school FOREIGN KEY (school_id) REFERENCES schools (id),
            CONSTRAINT fk_sbill_sub FOREIGN KEY (subscription_id) REFERENCES service_subscriptions (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE service_bill_lines (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            bill_id INT UNSIGNED NOT NULL,
            item_id INT UNSIGNED NULL,
            description VARCHAR(150) NOT NULL,
            period_start DATE NULL,
            period_end DATE NULL,
            qty DECIMAL(10,2) NOT NULL DEFAULT 1,
            rate DECIMAL(12,2) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            gst_pct DECIMAL(5,2) NOT NULL DEFAULT 18,
            tax DECIMAL(12,2) NOT NULL DEFAULT 0,
            CONSTRAINT fk_sline_bill FOREIGN KEY (bill_id) REFERENCES service_bills (id) ON DELETE CASCADE,
            CONSTRAINT fk_sline_item FOREIGN KEY (item_id) REFERENCES service_items (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $items = [
            ['Domain registration / renewal', 'School website domain (.in / .com / .edu.in), one year', 1200, 'recurring', 'yearly'],
            ['Hosting renewal', 'Website and app hosting, one year', 6000, 'recurring', 'yearly'],
            ['SSL certificate', 'Secure https certificate, one year', 1500, 'recurring', 'yearly'],
            ['Annual maintenance (AMC)', 'Website maintenance and updates, one year', 10000, 'recurring', 'yearly'],
            ['Website design', 'Complete school website design', 25000, 'one_time', null],
            ['Page design', 'One extra website page (design and content)', 3000, 'one_time', null],
            ['Custom development', 'Custom feature or report, per the agreed scope', 5000, 'one_time', null],
            ['Data migration', 'Moving old student, staff and fee data into the ERP', 5000, 'one_time', null],
            ['Staff training', 'Training session for school staff', 2000, 'one_time', null],
            ['SMS credits', 'Pack of 1,000 SMS', 250, 'one_time', null],
        ];
        foreach ($items as $i => $it) {
            $this->db->table('service_items')->insert(['name' => $it[0], 'description' => $it[1], 'price' => $it[2], 'gst_pct' => 18, 'billing' => $it[3], 'cycle' => $it[4], 'sort_order' => $i + 1]);
        }
        // team roles get the same access to extra services as they have to subscription receipts
        $this->db->query("INSERT IGNORE INTO role_permissions (role_id, module, can_view, can_create, can_edit, can_delete)
            SELECT role_id, 'services', can_view, can_create, can_edit, can_delete FROM role_permissions WHERE module = 'receipts'");
    }

    public function down()
    {
        $this->db->query("DELETE FROM role_permissions WHERE module = 'services'");
        foreach (['service_bill_lines', 'service_bills', 'service_subscriptions', 'service_items'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
