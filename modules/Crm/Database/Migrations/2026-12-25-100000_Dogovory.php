<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Договоры: один на сделку, номер по порядку внутри года. */
class Dogovory extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE crm_contracts (id INT UNSIGNED NOT NULL AUTO_INCREMENT, deal_id INT UNSIGNED NOT NULL, year SMALLINT UNSIGNED NOT NULL, num INT UNSIGNED NOT NULL, user_id INT UNSIGNED NULL, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id), UNIQUE KEY (deal_id), UNIQUE KEY (year, num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function down()
    {
        $this->forge->dropTable('crm_contracts', true);
    }
}
