<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Права менеджеров. Нет записи - обычные: видит своё, выгружает своё, не удаляет и не передаёт. */
class Prava extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE crm_rights (id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL, look VARCHAR(5) NOT NULL DEFAULT 'own', export VARCHAR(5) NOT NULL DEFAULT 'own', remove VARCHAR(5) NOT NULL DEFAULT 'none', assign VARCHAR(5) NOT NULL DEFAULT 'none', created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id), UNIQUE KEY (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        $this->forge->dropTable('crm_rights', true);
    }
}
