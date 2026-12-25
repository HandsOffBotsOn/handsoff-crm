<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** О каких стоящих сделках руководителям уже написали. moved_at - последнее движение на тот момент: сдвинулась сделка, можно писать снова. */
class Napominaniya extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE crm_alerts (id INT UNSIGNED NOT NULL AUTO_INCREMENT, deal_id INT UNSIGNED NOT NULL, moved_at DATETIME NOT NULL, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id), UNIQUE KEY (deal_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function down()
    {
        $this->forge->dropTable('crm_alerts', true);
    }
}
