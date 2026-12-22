<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * HR & Payroll
 *  - pay_settings: per school (day basis, bank, voucher prefix…)
 *  - pay_heads: salary heads (earnings / deductions; fixed, % of basic, % of gross; cap, "only if gross up to")
 *  - pay_structures + pay_structure_lines: a staff member's salary from a month on
 *  - leave_types, leave_quota (days a session, by designation or person), staff_leaves (leave entries)
 *  - staff_loans + loan_txns (+ loan_holds): loans and salary advances, recovered from salary or paid back; transfer to another staff
 *  - payroll + payroll_lines: one row per staff per salary month (draft → locked → paid)
 */
class Payroll extends Migration
{
    public function up()
    {
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE pay_settings (
            school_id INT UNSIGNED NOT NULL PRIMARY KEY,
            settings JSON NOT NULL,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_pset_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE pay_heads (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            name VARCHAR(60) NOT NULL,
            short_name VARCHAR(12) NOT NULL,
            type ENUM('earning','deduction') NOT NULL,
            calc ENUM('fixed','pct_basic','pct_gross') NOT NULL DEFAULT 'fixed',
            pct DECIMAL(6,2) NOT NULL DEFAULT 0,
            cap DECIMAL(10,2) NULL COMMENT '% worked out on at most this much (e.g. PF on 15000)',
            upto DECIMAL(10,2) NULL COMMENT 'only when gross is up to this (e.g. ESI 21000)',
            is_basic TINYINT(1) NOT NULL DEFAULT 0,
            prorate TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'cut for unpaid days',
            epf_wage TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'part of EPF wages',
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            KEY ix_school (school_id, sort),
            CONSTRAINT fk_ph_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE pay_structures (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            from_month DATE NOT NULL COMMENT 'first day of the month it applies from',
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_month (user_id, from_month),
            KEY ix_school (school_id),
            CONSTRAINT fk_ps_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_ps_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE pay_structure_lines (
            structure_id INT UNSIGNED NOT NULL,
            head_id INT UNSIGNED NOT NULL,
            value DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'amount (fixed) or % (percent heads)',
            PRIMARY KEY (structure_id, head_id),
            CONSTRAINT fk_psl_s FOREIGN KEY (structure_id) REFERENCES pay_structures (id) ON DELETE CASCADE,
            CONSTRAINT fk_psl_h FOREIGN KEY (head_id) REFERENCES pay_heads (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE leave_types (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            name VARCHAR(50) NOT NULL,
            code VARCHAR(8) NOT NULL,
            paid TINYINT(1) NOT NULL DEFAULT 1,
            days DECIMAL(5,1) NOT NULL DEFAULT 0 COMMENT 'default days a session',
            color CHAR(7) NOT NULL DEFAULT '#2563EB',
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            KEY ix_school (school_id),
            CONSTRAINT fk_lt_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE leave_quota (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            type_id INT UNSIGNED NOT NULL,
            designation VARCHAR(60) NOT NULL DEFAULT '' COMMENT '\'\' = everyone',
            user_id INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = by designation',
            days DECIMAL(5,1) NOT NULL DEFAULT 0,
            UNIQUE KEY uq_q (school_id, session_id, type_id, designation, user_id),
            CONSTRAINT fk_lq_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_lq_type FOREIGN KEY (type_id) REFERENCES leave_types (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE staff_leaves (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            type_id INT UNSIGNED NOT NULL,
            from_date DATE NOT NULL,
            to_date DATE NOT NULL,
            half_day TINYINT(1) NOT NULL DEFAULT 0,
            days DECIMAL(5,1) NOT NULL,
            reason VARCHAR(255) NULL,
            status ENUM('approved','cancelled') NOT NULL DEFAULT 'approved',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            cancelled_by INT UNSIGNED NULL,
            cancelled_at DATETIME NULL,
            KEY ix_user (school_id, user_id, from_date),
            KEY ix_dates (school_id, from_date, to_date),
            CONSTRAINT fk_sl_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_sl_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_sl_type FOREIGN KEY (type_id) REFERENCES leave_types (id)
        ) $o");
        $this->db->query("CREATE TABLE staff_loans (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            kind ENUM('loan','advance') NOT NULL DEFAULT 'loan',
            loan_no VARCHAR(30) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            given_on DATE NOT NULL,
            pay_mode VARCHAR(20) NULL,
            reference VARCHAR(60) NULL,
            emi DECIMAL(10,2) NOT NULL,
            start_month DATE NOT NULL COMMENT 'first salary month it is recovered from',
            purpose VARCHAR(255) NULL,
            status ENUM('active','closed','transferred') NOT NULL DEFAULT 'active',
            closed_on DATE NULL,
            from_loan_id INT UNSIGNED NULL,
            to_loan_id INT UNSIGNED NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_no (school_id, loan_no),
            KEY ix_user (school_id, user_id, status),
            CONSTRAINT fk_sln_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_sln_user FOREIGN KEY (user_id) REFERENCES users (id)
        ) $o");
        $this->db->query("CREATE TABLE loan_txns (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            loan_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            kind ENUM('given','salary','repay','transfer_in','transfer_out','waive') NOT NULL,
            amount DECIMAL(12,2) NOT NULL COMMENT 'always positive; given / transfer_in add, the rest reduce',
            month DATE NULL,
            payroll_id INT UNSIGNED NULL,
            pay_mode VARCHAR(20) NULL,
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_loan (loan_id, date),
            KEY ix_payroll (payroll_id),
            CONSTRAINT fk_lt_loan FOREIGN KEY (loan_id) REFERENCES staff_loans (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE loan_holds (
            loan_id INT UNSIGNED NOT NULL,
            month DATE NOT NULL,
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            PRIMARY KEY (loan_id, month),
            CONSTRAINT fk_lh_loan FOREIGN KEY (loan_id) REFERENCES staff_loans (id) ON DELETE CASCADE
        ) $o");
        $this->db->query("CREATE TABLE payroll (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            session_id INT UNSIGNED NOT NULL,
            month DATE NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            structure_id INT UNSIGNED NULL,
            month_days DECIMAL(5,1) NOT NULL,
            lwp DECIMAL(5,1) NOT NULL DEFAULT 0 COMMENT 'unpaid days (leave without pay, not yet joined / left)',
            paid_days DECIMAL(5,1) NOT NULL,
            gross DECIMAL(12,2) NOT NULL DEFAULT 0,
            deductions DECIMAL(12,2) NOT NULL DEFAULT 0,
            recoveries DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'loans + advances',
            net DECIMAL(12,2) NOT NULL DEFAULT 0,
            inputs JSON NULL COMMENT 'edits for the month: lwp, head amounts, other earning / deduction, loan amounts',
            status ENUM('draft','locked','paid') NOT NULL DEFAULT 'draft',
            paid_on DATE NULL,
            pay_mode VARCHAR(20) NULL,
            pay_ref VARCHAR(60) NULL,
            voucher_no VARCHAR(30) NULL,
            paid_by INT UNSIGNED NULL,
            remarks VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_month_user (school_id, month, user_id),
            KEY ix_status (school_id, month, status),
            CONSTRAINT fk_pr_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
            CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users (id)
        ) $o");
        $this->db->query("CREATE TABLE payroll_lines (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            payroll_id INT UNSIGNED NOT NULL,
            kind ENUM('earning','deduction','recovery') NOT NULL,
            head_id INT UNSIGNED NULL,
            loan_id INT UNSIGNED NULL,
            name VARCHAR(80) NOT NULL,
            full_amount DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'for the full month',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            sort SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            KEY ix_pr (payroll_id),
            CONSTRAINT fk_pl_pr FOREIGN KEY (payroll_id) REFERENCES payroll (id) ON DELETE CASCADE
        ) $o");
    }

    public function down()
    {
        foreach (['payroll_lines', 'payroll', 'loan_holds', 'loan_txns', 'staff_loans', 'staff_leaves', 'leave_quota', 'leave_types', 'pay_structure_lines', 'pay_structures', 'pay_heads', 'pay_settings'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
