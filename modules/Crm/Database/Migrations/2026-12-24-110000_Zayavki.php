<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Источники сделок: формы для сайта и Неразобранное. */
class Zayavki extends Migration
{
    public function up()
    {
        $end = 'created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE crm_forms (id INT UNSIGNED NOT NULL AUTO_INCREMENT, slug VARCHAR(40) NOT NULL, name VARCHAR(80) NOT NULL, title VARCHAR(120) NOT NULL, note VARCHAR(255) NULL, button VARCHAR(40) NOT NULL DEFAULT 'Отправить заявку', thanks VARCHAR(255) NULL, fields TEXT NOT NULL, tags VARCHAR(120) NULL, stage_id INT UNSIGNED NULL, UNIQUE KEY (slug), {$end}");
        $this->db->query("CREATE TABLE crm_requests (id INT UNSIGNED NOT NULL AUTO_INCREMENT, source VARCHAR(20) NOT NULL, form_id INT UNSIGNED NULL, chat_id INT UNSIGNED NULL, contact VARCHAR(160) NULL, company VARCHAR(160) NULL, phone VARCHAR(40) NULL, email VARCHAR(160) NULL, comment TEXT NULL, status VARCHAR(10) NOT NULL DEFAULT 'new', user_id INT UNSIGNED NULL, deal_id INT UNSIGNED NULL, KEY (status), KEY (chat_id), {$end}");
        $now = date('Y-m-d H:i:s');
        $this->db->table('crm_forms')->insert(['slug' => 'zayavka', 'name' => 'Заявка с сайта', 'title' => 'Расскажите, что снять', 'note' => 'Ответим в рабочий день и пришлём смету.', 'thanks' => 'Менеджер позвонит вам сегодня или завтра утром.',
            'fields' => json_encode([['contact', 1], ['company', 0], ['phone', 1], ['comment', 0]]), 'tags' => 'сайт', 'created_at' => $now, 'updated_at' => $now]);
    }

    public function down()
    {
        $this->forge->dropTable('crm_requests', true);
        $this->forge->dropTable('crm_forms', true);
    }
}
