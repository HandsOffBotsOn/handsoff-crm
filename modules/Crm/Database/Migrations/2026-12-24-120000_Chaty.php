<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Переписка: диалоги Telegram, сообщения и место, до которого бот уже прочитал. */
class Chaty extends Migration
{
    public function up()
    {
        $end = 'created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE crm_chats (id INT UNSIGNED NOT NULL AUTO_INCREMENT, channel VARCHAR(20) NOT NULL DEFAULT 'telegram', external_id VARCHAR(40) NOT NULL, name VARCHAR(160) NOT NULL, username VARCHAR(80) NULL, contact_id INT UNSIGNED NULL, deal_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, waiting TINYINT NOT NULL DEFAULT 0, closed TINYINT NOT NULL DEFAULT 0, starred TINYINT NOT NULL DEFAULT 0, last_text VARCHAR(190) NULL, last_at DATETIME NULL, UNIQUE KEY (channel, external_id), KEY (deal_id), {$end}");
        $this->db->query("CREATE TABLE crm_messages (id INT UNSIGNED NOT NULL AUTO_INCREMENT, chat_id INT UNSIGNED NOT NULL, dir VARCHAR(3) NOT NULL, text TEXT NOT NULL, user_id INT UNSIGNED NULL, status VARCHAR(10) NOT NULL DEFAULT 'sent', error VARCHAR(190) NULL, external_id VARCHAR(40) NULL, KEY (chat_id), KEY (status), {$end}");
        $this->db->query("CREATE TABLE crm_state (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(40) NOT NULL, value VARCHAR(190) NULL, UNIQUE KEY (name), {$end}");
    }

    public function down()
    {
        foreach (['crm_state', 'crm_messages', 'crm_chats'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
