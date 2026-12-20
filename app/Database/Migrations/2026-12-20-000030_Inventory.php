<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tools management (inventory): buildings and rooms, items (consumable or asset), vendors, purchases with the bill,
 * consumable stock with issue / return / consumed, an asset register (each unit tracked: issue, room, transfer,
 * return, maintenance, scrap, dispose) and a log of every movement.
 */
class Inventory extends Migration
{
    public function up()
    {
        $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE inv_buildings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, name VARCHAR(80) NOT NULL, code VARCHAR(12) NULL, note VARCHAR(255) NULL,
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uq_name (school_id, name),
            CONSTRAINT fk_ib_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE inv_rooms (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, building_id INT UNSIGNED NOT NULL,
            name VARCHAR(80) NOT NULL, floor VARCHAR(20) NULL, kind VARCHAR(20) NOT NULL DEFAULT 'Classroom', is_store TINYINT(1) NOT NULL DEFAULT 0,
            store_kind ENUM('primary','temporary') NULL COMMENT 'set for store rooms: main store or a temporary one',
            in_charge_id INT UNSIGNED NULL COMMENT 'staff responsible for the room', active TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uq_name (building_id, name), KEY ix_school (school_id),
            CONSTRAINT fk_ir_building FOREIGN KEY (building_id) REFERENCES inv_buildings (id) ON DELETE CASCADE,
            CONSTRAINT fk_ir_incharge FOREIGN KEY (in_charge_id) REFERENCES users (id) ON DELETE SET NULL) $t");
        $this->db->query("CREATE TABLE inv_vendors (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, contact VARCHAR(80) NULL, phone VARCHAR(20) NULL,
            email VARCHAR(120) NULL, gstin VARCHAR(15) NULL, address VARCHAR(255) NULL, active TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uq_name (school_id, name),
            CONSTRAINT fk_iv_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE inv_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, category VARCHAR(60) NULL,
            type ENUM('consumable','asset') NOT NULL, unit VARCHAR(20) NOT NULL DEFAULT 'pcs', tag_prefix VARCHAR(8) NULL COMMENT 'assets: tag SPS/PRJ/0001',
            min_stock DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'consumables: low-stock alert below this', stock DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'consumables in store (kept by inv_moves)',
            track_expiry TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'consumables: enter expiry dates on purchase; earliest expiry is issued first',
            last_rate DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'last purchase rate incl. GST, for stock value', reorder_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
            vendor_id INT UNSIGNED NULL COMMENT 'restock from', restock_note VARCHAR(255) NULL COMMENT 'whom to contact to restock',
            description VARCHAR(255) NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_name (school_id, name), KEY ix_type (school_id, type),
            CONSTRAINT fk_ii_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_ii_vendor FOREIGN KEY (vendor_id) REFERENCES inv_vendors (id) ON DELETE SET NULL) $t");
        $this->db->query("CREATE TABLE inv_purchases (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, purchase_no VARCHAR(30) NOT NULL,
            vendor_id INT UNSIGNED NULL, bill_no VARCHAR(40) NULL, bill_date DATE NOT NULL, store_room_id INT UNSIGNED NULL,
            subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, tax DECIMAL(12,2) NOT NULL DEFAULT 0, discount DECIMAL(12,2) NOT NULL DEFAULT 0, other DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0,
            pay_status ENUM('Paid','Unpaid','Part paid') NOT NULL DEFAULT 'Paid', note VARCHAR(255) NULL,
            bill_path VARCHAR(255) NULL, bill_name VARCHAR(150) NULL, bill_mime VARCHAR(60) NULL,
            created_by INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, cancelled_at DATETIME NULL, cancel_reason VARCHAR(255) NULL,
            UNIQUE KEY uq_no (school_id, purchase_no), KEY ix_date (school_id, bill_date),
            CONSTRAINT fk_ip_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_ip_vendor FOREIGN KEY (vendor_id) REFERENCES inv_vendors (id) ON DELETE SET NULL,
            CONSTRAINT fk_ip_room FOREIGN KEY (store_room_id) REFERENCES inv_rooms (id) ON DELETE SET NULL) $t");
        $this->db->query("CREATE TABLE inv_purchase_lines (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, purchase_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL,
            qty DECIMAL(12,2) NOT NULL, rate DECIMAL(12,2) NOT NULL DEFAULT 0, gst DECIMAL(5,2) NOT NULL DEFAULT 0, amount DECIMAL(12,2) NOT NULL DEFAULT 0, expiry DATE NULL, note VARCHAR(255) NULL,
            CONSTRAINT fk_ipl_p FOREIGN KEY (purchase_id) REFERENCES inv_purchases (id) ON DELETE CASCADE,
            CONSTRAINT fk_ipl_item FOREIGN KEY (item_id) REFERENCES inv_items (id)) $t");
        $this->db->query("CREATE TABLE inv_assets (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL, purchase_id INT UNSIGNED NULL,
            tag VARCHAR(30) NOT NULL, serial_no VARCHAR(80) NULL, cost DECIMAL(12,2) NOT NULL DEFAULT 0, acquired_on DATE NULL, warranty_till DATE NULL,
            status ENUM('store','issued','room','maintenance','scrapped','disposed') NOT NULL DEFAULT 'store',
            staff_id INT UNSIGNED NULL COMMENT 'issued to', room_id INT UNSIGNED NULL COMMENT 'where it is (store room, assigned room, or where the staff uses it)',
            `condition` ENUM('New','Good','Fair','Poor','Damaged') NOT NULL DEFAULT 'New',
            request ENUM('return','problem') NULL COMMENT 'raised by the staff holding it', request_note VARCHAR(255) NULL, request_at DATETIME NULL,
            note VARCHAR(255) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tag (school_id, tag), KEY ix_item (item_id, status), KEY ix_staff (staff_id), KEY ix_room (room_id), KEY ix_req (school_id, request),
            CONSTRAINT fk_ia_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_ia_item FOREIGN KEY (item_id) REFERENCES inv_items (id),
            CONSTRAINT fk_ia_purchase FOREIGN KEY (purchase_id) REFERENCES inv_purchases (id) ON DELETE SET NULL,
            CONSTRAINT fk_ia_staff FOREIGN KEY (staff_id) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT fk_ia_room FOREIGN KEY (room_id) REFERENCES inv_rooms (id) ON DELETE SET NULL) $t");
        $this->db->query("CREATE TABLE inv_issues (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL,
            staff_id INT UNSIGNED NULL, room_id INT UNSIGNED NULL, from_room_id INT UNSIGNED NULL COMMENT 'store it was taken from', qty DECIMAL(12,2) NOT NULL,
            returned_qty DECIMAL(12,2) NOT NULL DEFAULT 0, consumed_qty DECIMAL(12,2) NOT NULL DEFAULT 0, pending_return DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'staff asked to return; stock comes in when accepted',
            purpose VARCHAR(255) NULL, status ENUM('open','closed') NOT NULL DEFAULT 'open',
            issued_by INT UNSIGNED NULL, issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, closed_at DATETIME NULL,
            KEY ix_school (school_id, status), KEY ix_staff (staff_id, status), KEY ix_item (item_id),
            CONSTRAINT fk_iis_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_iis_item FOREIGN KEY (item_id) REFERENCES inv_items (id),
            CONSTRAINT fk_iis_staff FOREIGN KEY (staff_id) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT fk_iis_room FOREIGN KEY (room_id) REFERENCES inv_rooms (id) ON DELETE SET NULL) $t");
        // consumable stock by store room (and expiry batch, for items that track expiry)
        $this->db->query("CREATE TABLE inv_stock (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL, room_id INT UNSIGNED NOT NULL,
            expiry DATE NULL, qty DECIMAL(12,2) NOT NULL DEFAULT 0, updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            KEY ix_item (item_id, room_id, expiry), KEY ix_room (room_id), KEY ix_exp (school_id, expiry),
            CONSTRAINT fk_ist_item FOREIGN KEY (item_id) REFERENCES inv_items (id) ON DELETE CASCADE,
            CONSTRAINT fk_ist_room FOREIGN KEY (room_id) REFERENCES inv_rooms (id)) $t");
        $this->db->query("CREATE TABLE inv_moves (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL, room_id INT UNSIGNED NULL,
            qty DECIMAL(12,2) NOT NULL COMMENT '+ in, - out', balance DECIMAL(12,2) NOT NULL COMMENT 'in that store after the move',
            kind VARCHAR(20) NOT NULL COMMENT 'purchase, issue, return, adjust, transfer, purchase_cancel', ref_id INT UNSIGNED NULL, note VARCHAR(255) NULL,
            by_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_item (item_id, id),
            CONSTRAINT fk_im_item FOREIGN KEY (item_id) REFERENCES inv_items (id) ON DELETE CASCADE) $t");
        $this->db->query("CREATE TABLE inv_maintenance (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, asset_id INT UNSIGNED NOT NULL,
            vendor VARCHAR(120) NULL, problem VARCHAR(255) NOT NULL, sent_on DATE NOT NULL, expected_on DATE NULL, back_on DATE NULL,
            cost DECIMAL(12,2) NOT NULL DEFAULT 0, result VARCHAR(255) NULL,
            prev_status VARCHAR(12) NULL, prev_staff_id INT UNSIGNED NULL, prev_room_id INT UNSIGNED NULL,
            sent_by INT UNSIGNED NULL, closed_by INT UNSIGNED NULL,
            KEY ix_school (school_id, back_on), KEY ix_asset (asset_id),
            CONSTRAINT fk_imn_asset FOREIGN KEY (asset_id) REFERENCES inv_assets (id) ON DELETE CASCADE) $t");
        // one log for every movement: an asset's timeline and a consumable issue's history are read from here
        $this->db->query("CREATE TABLE inv_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, school_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NULL,
            asset_id INT UNSIGNED NULL, issue_id INT UNSIGNED NULL, purchase_id INT UNSIGNED NULL,
            action VARCHAR(30) NOT NULL, qty DECIMAL(12,2) NULL,
            from_staff_id INT UNSIGNED NULL, from_room_id INT UNSIGNED NULL, staff_id INT UNSIGNED NULL, room_id INT UNSIGNED NULL,
            amount DECIMAL(12,2) NULL, note VARCHAR(255) NULL, by_id INT UNSIGNED NULL, by_name VARCHAR(120) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_school (school_id, id), KEY ix_asset (asset_id, id), KEY ix_issue (issue_id), KEY ix_item (item_id, id), KEY ix_staff (staff_id)) $t");
    }

    public function down()
    {
        foreach (['inv_log', 'inv_maintenance', 'inv_moves', 'inv_stock', 'inv_issues', 'inv_assets', 'inv_purchase_lines', 'inv_purchases', 'inv_items', 'inv_vendors', 'inv_rooms', 'inv_buildings'] as $x) {
            $this->forge->dropTable($x, true);
        }
    }
}
