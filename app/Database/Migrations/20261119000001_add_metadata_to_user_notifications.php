<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMetadataToUserNotifications extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE user_notifications ADD COLUMN IF NOT EXISTS metadata JSONB NULL');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE user_notifications DROP COLUMN IF EXISTS metadata');
    }
}
