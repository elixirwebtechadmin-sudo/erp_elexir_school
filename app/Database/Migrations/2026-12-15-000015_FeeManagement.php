<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Fee management.
 *  fee_heads        + who pays it (old students, new admissions, hostel only)
 *  fee_structure      class × head amount per session (existing)
 *  fee_head_months    which heads are charged in which month, per class and session
 *  concession_types   + % per head (concession_type_heads), and whether it applies in the full-collection month
 *  student_enrollments + concession on/off and type for that session
 *  student_fee_heads  each student's yearly amount per head (can be changed for one student, with a remark)
 *  student_fees       the monthly bill lines (existing) + month, paid, discount
 *  fee_payments       receipts (existing) + discount, fine, adjustment, note, cancel
 *  fee_receipt_lines  what each receipt paid against which bill line
 */
class FeeManagement extends Migration
{
    public function up()
    {
        $db = $this->db;
        $db->query("ALTER TABLE fee_heads
            ADD COLUMN for_old     TINYINT(1) NOT NULL DEFAULT 1,
            ADD COLUMN for_new     TINYINT(1) NOT NULL DEFAULT 1,
            ADD COLUMN hostel_only TINYINT(1) NOT NULL DEFAULT 0,
            ADD COLUMN sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0");
        $db->query('UPDATE fee_heads SET sort_order = id');

        $db->query('CREATE TABLE fee_head_months (
            school_id   INT UNSIGNED NOT NULL,
            session_id  SMALLINT UNSIGNED NOT NULL,
            class_id    INT UNSIGNED NOT NULL,
            month_no    TINYINT UNSIGNED NOT NULL,
            fee_head_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (session_id, class_id, month_no, fee_head_id),
            INDEX ix_school (school_id, session_id),
            FOREIGN KEY (class_id) REFERENCES classes(id),
            FOREIGN KEY (fee_head_id) REFERENCES fee_heads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');

        $db->query('CREATE TABLE concession_types (
            id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            school_id        INT UNSIGNED NOT NULL,
            name             VARCHAR(60) NOT NULL,
            apply_full_month TINYINT(1) NOT NULL DEFAULT 1,      -- also give the concession in the full-collection month
            created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_ct (school_id, name),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        ) ENGINE=InnoDB');
        $db->query('CREATE TABLE concession_type_heads (
            concession_type_id INT UNSIGNED NOT NULL,
            fee_head_id        INT UNSIGNED NOT NULL,
            percent            DECIMAL(5,2) NOT NULL DEFAULT 0,
            PRIMARY KEY (concession_type_id, fee_head_id),
            FOREIGN KEY (concession_type_id) REFERENCES concession_types(id) ON DELETE CASCADE,
            FOREIGN KEY (fee_head_id) REFERENCES fee_heads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');

        $db->query('ALTER TABLE student_enrollments ADD COLUMN concession_on TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN concession_type_id INT UNSIGNED NULL,
            ADD CONSTRAINT fk_enr_concession FOREIGN KEY (concession_type_id) REFERENCES concession_types(id) ON DELETE SET NULL');
        $db->query('ALTER TABLE students ADD COLUMN hostel TINYINT(1) NOT NULL DEFAULT 0');

        $db->query('CREATE TABLE student_fee_heads (
            enrollment_id  BIGINT UNSIGNED NOT NULL,
            fee_head_id    INT UNSIGNED NOT NULL,
            amount         DECIMAL(10,2) NOT NULL DEFAULT 0,
            concession_pct DECIMAL(5,2)  NOT NULL DEFAULT 0,
            concession     DECIMAL(10,2) NOT NULL DEFAULT 0,
            remarks        VARCHAR(150)  NULL,
            is_custom      TINYINT(1)    NOT NULL DEFAULT 0,     -- changed for this student: kept when the structure is applied again
            updated_at     TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (enrollment_id, fee_head_id),
            FOREIGN KEY (enrollment_id) REFERENCES student_enrollments(id),
            FOREIGN KEY (fee_head_id) REFERENCES fee_heads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');

        $db->query('ALTER TABLE student_fees
            ADD COLUMN month_no TINYINT UNSIGNED NULL AFTER fee_head_id,
            ADD COLUMN paid     DECIMAL(10,2) NOT NULL DEFAULT 0,
            ADD COLUMN discount DECIMAL(10,2) NOT NULL DEFAULT 0,
            ADD INDEX ix_enr_month (enrollment_id, month_no)');
        $db->query('UPDATE student_fees SET month_no = MONTH(due_on)');

        $db->query("ALTER TABLE fee_payments
            ADD COLUMN session_id    SMALLINT UNSIGNED NULL,
            ADD COLUMN txn_no        VARCHAR(30)  NULL,
            ADD COLUMN heads_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,   -- paid against fee heads
            ADD COLUMN discount      DECIMAL(10,2) NOT NULL DEFAULT 0,
            ADD COLUMN fine          DECIMAL(10,2) NOT NULL DEFAULT 0,
            ADD COLUMN adjustment    DECIMAL(10,2) NOT NULL DEFAULT 0,   -- taken off the money received (e.g. rounding)
            ADD COLUMN note          VARCHAR(255) NULL,
            ADD COLUMN created_by    INT UNSIGNED NULL,
            ADD COLUMN status        ENUM('Paid','Cancelled') NOT NULL DEFAULT 'Paid',
            ADD COLUMN cancel_reason VARCHAR(255) NULL,
            ADD COLUMN cancelled_by  INT UNSIGNED NULL,
            ADD COLUMN cancelled_at  DATETIME NULL,
            ADD COLUMN created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ADD INDEX ix_school_date (school_id, paid_on)");
        $db->query('UPDATE fee_payments p JOIN student_enrollments e ON e.id = p.enrollment_id SET p.session_id = e.session_id, p.heads_amount = p.amount');

        $db->query('CREATE TABLE fee_receipt_lines (
            id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            payment_id     BIGINT UNSIGNED NOT NULL,
            student_fee_id BIGINT UNSIGNED NOT NULL,
            fee_head_id    INT UNSIGNED NOT NULL,
            month_no       TINYINT UNSIGNED NULL,
            paid           DECIMAL(10,2) NOT NULL DEFAULT 0,
            discount       DECIMAL(10,2) NOT NULL DEFAULT 0,
            INDEX ix_payment (payment_id),
            INDEX ix_line (student_fee_id),
            FOREIGN KEY (payment_id) REFERENCES fee_payments(id)
        ) ENGINE=InnoDB');

        // earlier demo payments: spread over the oldest bill lines first
        foreach ($db->query('SELECT id, enrollment_id, amount FROM fee_payments ORDER BY enrollment_id, paid_on, id')->getResultArray() as $p) {
            $left = (float) $p['amount'];
            foreach ($db->query('SELECT id, fee_head_id, month_no, amount - concession - paid - discount due FROM student_fees WHERE enrollment_id = ? HAVING due > 0 ORDER BY due_on, id', [$p['enrollment_id']])->getResultArray() as $l) {
                if ($left <= 0) {
                    break;
                }
                $pay = min($left, (float) $l['due']);
                $db->query('UPDATE student_fees SET paid = paid + ? WHERE id = ?', [$pay, $l['id']]);
                $db->table('fee_receipt_lines')->insert(['payment_id' => $p['id'], 'student_fee_id' => $l['id'], 'fee_head_id' => $l['fee_head_id'], 'month_no' => $l['month_no'], 'paid' => $pay]);
                $left -= $pay;
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('fee_receipt_lines', true);
        $this->db->query('ALTER TABLE fee_payments DROP INDEX ix_school_date, DROP COLUMN session_id, DROP COLUMN txn_no, DROP COLUMN heads_amount, DROP COLUMN discount, DROP COLUMN fine,
            DROP COLUMN adjustment, DROP COLUMN note, DROP COLUMN created_by, DROP COLUMN status, DROP COLUMN cancel_reason, DROP COLUMN cancelled_by, DROP COLUMN cancelled_at, DROP COLUMN created_at');
        $this->db->query('ALTER TABLE student_fees DROP INDEX ix_enr_month, DROP COLUMN month_no, DROP COLUMN paid, DROP COLUMN discount');
        $this->forge->dropTable('student_fee_heads', true);
        $this->db->query('ALTER TABLE students DROP COLUMN hostel');
        $this->db->query('ALTER TABLE student_enrollments DROP FOREIGN KEY fk_enr_concession, DROP COLUMN concession_on, DROP COLUMN concession_type_id');
        $this->forge->dropTable('concession_type_heads', true);
        $this->forge->dropTable('concession_types', true);
        $this->forge->dropTable('fee_head_months', true);
        $this->db->query('ALTER TABLE fee_heads DROP COLUMN for_old, DROP COLUMN for_new, DROP COLUMN hostel_only, DROP COLUMN sort_order');
    }
}
