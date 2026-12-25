<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Письма с шаблонами и Digital воронка: правила под этапами и отметка, что правило по сделке уже сработало. */
class Pochta extends Migration
{
    public function up()
    {
        $end = 'created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->query("CREATE TABLE crm_templates (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(80) NOT NULL, subject VARCHAR(190) NOT NULL, body TEXT NOT NULL, {$end}");
        $this->db->query("CREATE TABLE crm_mails (id INT UNSIGNED NOT NULL AUTO_INCREMENT, deal_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, dir VARCHAR(3) NOT NULL DEFAULT 'out', email VARCHAR(160) NOT NULL, subject VARCHAR(190) NOT NULL, body TEXT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'queued', error VARCHAR(190) NULL, external_id VARCHAR(80) NULL, KEY (status), KEY (deal_id), {$end}");
        $this->db->query("CREATE TABLE crm_rules (id INT UNSIGNED NOT NULL AUTO_INCREMENT, stage_id INT UNSIGNED NOT NULL, action VARCHAR(10) NOT NULL, moment VARCHAR(10) NOT NULL DEFAULT 'enter', delay INT NOT NULL DEFAULT 0, data TEXT NULL, active TINYINT NOT NULL DEFAULT 1, KEY (stage_id), {$end}");
        $this->db->query("CREATE TABLE crm_rule_runs (id INT UNSIGNED NOT NULL AUTO_INCREMENT, rule_id INT UNSIGNED NOT NULL, deal_id INT UNSIGNED NOT NULL, due_at DATETIME NOT NULL, done_at DATETIME NULL, result VARCHAR(190) NULL, UNIQUE KEY (rule_id, deal_id), KEY (done_at, due_at), {$end}");
        $now = date('Y-m-d H:i:s');
        $this->db->table('crm_templates')->insertBatch([
            ['name' => 'Сделка оплачена', 'subject' => 'Оплачено: {сделка}, {сумма}', 'body' => "Сделка оплачена.\n\nСделка: {сделка}\nКомпания: {компания}\nСумма: {сумма}\nМенеджер: {менеджер}", 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Смета готова', 'subject' => 'Смета: {сделка}', 'body' => "{контакт}, здравствуйте!\n\nСмета по проекту «{сделка}» готова: {сумма}. Если всё подходит, выберем день съёмки.\n\n{менеджер}", 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down()
    {
        foreach (['crm_rule_runs', 'crm_rules', 'crm_mails', 'crm_templates'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
