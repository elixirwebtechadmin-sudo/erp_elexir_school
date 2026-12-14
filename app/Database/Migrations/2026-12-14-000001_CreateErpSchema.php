<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Creates every ERP table from app/Database/Sql/schema.sql
 * (platform: packages, sessions, schools, receipts, users, leads …
 *  school: classes, sections, students, guardians, enrollments, exams, fees, attendance).
 */
class CreateErpSchema extends Migration
{
    public function up()
    {
        $sql = file_get_contents(APPPATH . 'Database/Sql/schema.sql');
        $sql = preg_replace('/--[^\n]*/', '', $sql);          // drop comments

        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $this->db->query($statement);
        }
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        preg_match_all('/CREATE TABLE (\w+)/', file_get_contents(APPPATH . 'Database/Sql/schema.sql'), $m);
        foreach (array_reverse($m[1]) as $table) {
            $this->forge->dropTable($table, true);
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
