<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Misc. Account: items the school buys and sells (books, uniform, stationery…) in two separate registers –
 * Deposit items and Non-deposit items – each with opening stock, purchases, sales, stock and profit / loss.
 * Cost is the weighted average purchase rate (without GST); profit = sale value without GST − cost of what was sold.
 */
class MiscAccount extends Migration
{
    public function up()
    {
        $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE misc_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, book ENUM('deposit','non_deposit') NOT NULL,
            name VARCHAR(120) NOT NULL, category VARCHAR(60) NULL, unit VARCHAR(20) NOT NULL DEFAULT 'pcs', code VARCHAR(30) NULL, hsn VARCHAR(10) NULL,
            purchase_rate DECIMAL(12,2) NOT NULL DEFAULT 0, sale_rate DECIMAL(12,2) NOT NULL DEFAULT 0, gst DECIMAL(5,2) NOT NULL DEFAULT 0,
            min_stock DECIMAL(12,2) NOT NULL DEFAULT 0, stock DECIMAL(12,2) NOT NULL DEFAULT 0, avg_cost DECIMAL(12,4) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_name (school_id, book, name),
            CONSTRAINT fk_mi_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE misc_purchases (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, book ENUM('deposit','non_deposit') NOT NULL, kind ENUM('purchase','opening') NOT NULL DEFAULT 'purchase',
            purchase_no VARCHAR(30) NOT NULL, vendor_id INT UNSIGNED NULL COMMENT 'from the vendor list', vendor_name VARCHAR(120) NULL COMMENT 'as typed, or the vendor''s name',
            vendor_phone VARCHAR(20) NULL, bill_no VARCHAR(40) NULL, bill_date DATE NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, tax DECIMAL(12,2) NOT NULL DEFAULT 0, discount DECIMAL(12,2) NOT NULL DEFAULT 0, other DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0,
            pay_mode VARCHAR(20) NULL, paid DECIMAL(12,2) NOT NULL DEFAULT 0, note VARCHAR(255) NULL, bill_path VARCHAR(255) NULL, bill_name VARCHAR(150) NULL, bill_mime VARCHAR(60) NULL,
            created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, cancelled_at DATETIME NULL, cancel_reason VARCHAR(255) NULL,
            UNIQUE KEY uq_no (school_id, purchase_no), KEY ix_book (school_id, book, bill_date),
            CONSTRAINT fk_mp_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_mp_vendor FOREIGN KEY (vendor_id) REFERENCES inv_vendors (id) ON DELETE SET NULL) $t");
        $this->db->query("CREATE TABLE misc_purchase_lines (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, purchase_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL,
            qty DECIMAL(12,2) NOT NULL, rate DECIMAL(12,2) NOT NULL, gst DECIMAL(5,2) NOT NULL DEFAULT 0, amount DECIMAL(12,2) NOT NULL,
            CONSTRAINT fk_mpl_p FOREIGN KEY (purchase_id) REFERENCES misc_purchases (id) ON DELETE CASCADE,
            CONSTRAINT fk_mpl_item FOREIGN KEY (item_id) REFERENCES misc_items (id)) $t");
        $this->db->query("CREATE TABLE misc_sales (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, book ENUM('deposit','non_deposit') NOT NULL,
            sale_no VARCHAR(30) NOT NULL, sale_date DATE NOT NULL,
            buyer_type ENUM('student','staff','other') NOT NULL DEFAULT 'other', enrollment_id BIGINT UNSIGNED NULL, user_id INT UNSIGNED NULL,
            buyer_name VARCHAR(120) NOT NULL, buyer_phone VARCHAR(20) NULL, buyer_info VARCHAR(120) NULL COMMENT 'class / admission no. / designation at the time',
            subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, tax DECIMAL(12,2) NOT NULL DEFAULT 0, discount DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0,
            cost DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'cost of the goods sold, for profit',
            paid DECIMAL(12,2) NOT NULL DEFAULT 0, pay_mode VARCHAR(20) NULL, txn_ref VARCHAR(60) NULL, note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, cancelled_at DATETIME NULL, cancel_reason VARCHAR(255) NULL,
            UNIQUE KEY uq_no (school_id, sale_no), KEY ix_book (school_id, book, sale_date), KEY ix_enr (enrollment_id), KEY ix_user (user_id),
            CONSTRAINT fk_ms_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE misc_sale_lines (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, sale_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL,
            qty DECIMAL(12,2) NOT NULL, rate DECIMAL(12,2) NOT NULL, gst DECIMAL(5,2) NOT NULL DEFAULT 0, amount DECIMAL(12,2) NOT NULL COMMENT 'qty × rate, without GST',
            cost DECIMAL(12,2) NOT NULL DEFAULT 0,
            CONSTRAINT fk_msl_s FOREIGN KEY (sale_id) REFERENCES misc_sales (id) ON DELETE CASCADE,
            CONSTRAINT fk_msl_item FOREIGN KEY (item_id) REFERENCES misc_items (id)) $t");
        $this->db->query("CREATE TABLE misc_payments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, sale_id INT UNSIGNED NOT NULL,
            amount DECIMAL(12,2) NOT NULL, mode VARCHAR(20) NOT NULL, txn_ref VARCHAR(60) NULL, paid_on DATE NOT NULL, by_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_sale (sale_id), KEY ix_date (school_id, paid_on),
            CONSTRAINT fk_mpay_s FOREIGN KEY (sale_id) REFERENCES misc_sales (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE misc_moves (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL,
            move_date DATE NOT NULL, kind VARCHAR(20) NOT NULL COMMENT 'opening, purchase, sale, sale_cancel, purchase_cancel',
            qty DECIMAL(12,2) NOT NULL COMMENT '+ in, - out', rate DECIMAL(12,4) NOT NULL DEFAULT 0 COMMENT 'cost per unit', balance DECIMAL(12,2) NOT NULL, ref_id INT UNSIGNED NULL,
            by_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_item (item_id, move_date, id),
            CONSTRAINT fk_mm_item FOREIGN KEY (item_id) REFERENCES misc_items (id) ON DELETE CASCADE) $t");
    }

    public function down()
    {
        foreach (['misc_moves', 'misc_payments', 'misc_sale_lines', 'misc_sales', 'misc_purchase_lines', 'misc_purchases', 'misc_items'] as $x) {
            $this->forge->dropTable($x, true);
        }
    }
}
