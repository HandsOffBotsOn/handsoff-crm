<?php
namespace Modules\Amo\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAmoRecords extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS amo_records (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            account BIGINT UNSIGNED NOT NULL, entity VARCHAR(40) NOT NULL,
            remote_id BIGINT UNSIGNED NOT NULL, parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            local_id INT UNSIGNED NULL, payload MEDIUMTEXT NOT NULL,
            created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
            UNIQUE KEY source_id(account,entity,parent_id,remote_id),
            KEY lookup(entity,local_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->forge->dropTable('amo_records', true);
    }
}
