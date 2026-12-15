<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Messages can go to a student group: new students, hostel, transport, one bus or one trip */
class MessageGroups extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE messages MODIFY audience ENUM('school','sections','students','group') NOT NULL");
    }

    public function down()
    {
        $this->db->query("UPDATE messages SET audience = 'students' WHERE audience = 'group'");
        $this->db->query("ALTER TABLE messages MODIFY audience ENUM('school','sections','students') NOT NULL");
    }
}
