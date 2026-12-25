<?php

namespace Modules\Crm\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Первый этап: воронка, сделки, контакты, компании, услуги, задачи, теги, поля и лента событий. */
class Sdelki extends Migration
{
    private const TABLES = [
        'stages'        => "name VARCHAR(60) NOT NULL, color CHAR(7) NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'open', sort INT NOT NULL DEFAULT 0",
        'reasons'       => 'name VARCHAR(80) NOT NULL, sort INT NOT NULL DEFAULT 0',
        'companies'     => 'name VARCHAR(160) NOT NULL, city VARCHAR(80) NULL, sphere VARCHAR(80) NULL, phone VARCHAR(40) NULL, email VARCHAR(160) NULL, site VARCHAR(160) NULL, user_id INT UNSIGNED NULL, KEY (name)',
        'contacts'      => 'name VARCHAR(160) NOT NULL, position VARCHAR(80) NULL, phone VARCHAR(40) NULL, phone_key VARCHAR(20) NULL, email VARCHAR(160) NULL, company_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, KEY (phone_key), KEY (email), KEY (company_id)',
        'deals'         => 'title VARCHAR(190) NOT NULL, stage_id INT UNSIGNED NOT NULL, budget INT NOT NULL DEFAULT 0, budget_manual TINYINT NOT NULL DEFAULT 0, company_id INT UNSIGNED NULL, contact_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, source VARCHAR(40) NULL, reason_id INT UNSIGNED NULL, lost_stage_id INT UNSIGNED NULL, stage_at DATETIME NULL, closed_at DATETIME NULL, import_key CHAR(32) NULL, KEY (stage_id), KEY (user_id), KEY (company_id), KEY (contact_id)',
        'services'      => 'category VARCHAR(80) NOT NULL, name VARCHAR(120) NOT NULL, price INT NOT NULL DEFAULT 0, note VARCHAR(255) NULL, sort INT NOT NULL DEFAULT 0',
        'deal_services' => 'deal_id INT UNSIGNED NOT NULL, service_id INT UNSIGNED NOT NULL, qty INT NOT NULL DEFAULT 1, price INT NOT NULL DEFAULT 0, KEY (deal_id)',
        'tasks'         => "deal_id INT UNSIGNED NULL, user_id INT UNSIGNED NOT NULL, author_id INT UNSIGNED NULL, type VARCHAR(30) NOT NULL DEFAULT 'Связаться', text VARCHAR(255) NOT NULL, due_at DATETIME NOT NULL, done_at DATETIME NULL, result VARCHAR(255) NULL, KEY (deal_id), KEY (user_id, done_at)",
        'events'        => 'deal_id INT UNSIGNED NULL, contact_id INT UNSIGNED NULL, company_id INT UNSIGNED NULL, user_id INT UNSIGNED NULL, type VARCHAR(20) NOT NULL, text TEXT NULL, was VARCHAR(190) NULL, now VARCHAR(190) NULL, ref_id INT UNSIGNED NULL, KEY (deal_id), KEY (created_at)',
        'tags'          => 'name VARCHAR(60) NOT NULL, color CHAR(7) NOT NULL, UNIQUE KEY (name)',
        'deal_tags'     => 'deal_id INT UNSIGNED NOT NULL, tag_id INT UNSIGNED NOT NULL, UNIQUE KEY (deal_id, tag_id)',
        'fields'        => "name VARCHAR(80) NOT NULL, type VARCHAR(12) NOT NULL DEFAULT 'text', options TEXT NULL, grp VARCHAR(60) NOT NULL DEFAULT 'Основное', required_stage_id INT UNSIGNED NULL, sort INT NOT NULL DEFAULT 0",
        'field_values'  => 'deal_id INT UNSIGNED NOT NULL, field_id INT UNSIGNED NOT NULL, value TEXT NULL, UNIQUE KEY (deal_id, field_id)',
        'filters'       => 'user_id INT UNSIGNED NOT NULL, name VARCHAR(60) NOT NULL, query VARCHAR(255) NOT NULL',
    ];

    public function up()
    {
        foreach (self::TABLES as $name => $cols) {
            $keys = '';
            if (preg_match('/^(.*?)((?:, (?:UNIQUE )?KEY .*)?)$/', $cols, $m)) {
                [, $cols, $keys] = $m;
            }
            $this->db->query("CREATE TABLE crm_{$name} (id INT UNSIGNED NOT NULL AUTO_INCREMENT, {$cols}, created_at DATETIME NULL, updated_at DATETIME NULL, PRIMARY KEY (id){$keys}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        $this->seed();
    }

    private function seed(): void
    {
        $now = date('Y-m-d H:i:s');
        $put = fn (string $t, array $keys, array $rows) => $this->db->table('crm_' . $t)->insertBatch(array_map(fn ($i, $r) => array_combine($keys, (array) $r) + ['created_at' => $now, 'updated_at' => $now], array_keys($rows), $rows));

        $put('stages', ['name', 'color', 'kind', 'sort'], [['Новая заявка', '#5aa9e6', 'open', 1], ['Бриф и смета', '#f2c14e', 'open', 2], ['Съёмка', '#f08a4b', 'open', 3], ['Монтаж', '#a78bda', 'open', 4], ['Оплачено', '#5cb270', 'won', 5], ['Отказ', '#9aa3a8', 'lost', 6]]);
        $put('reasons', ['name', 'sort'], [['Дорого', 1], ['Выбрали другую студию', 2], ['Перенесли на весну', 3], ['Перестали отвечать', 4], ['Сняли сами', 5]]);
        $put('services', ['category', 'name', 'price', 'note', 'sort'], [
            ['Фото', 'Съёмка меню', 35000, 'До 15 блюд, обработка всех кадров', 1],
            ['Фото', 'Предметная съёмка', 60000, 'До 40 предметов, белый или цветной фон', 2],
            ['Видео', 'Видеоролик', 90000, 'До минуты, сценарий и монтаж', 3],
            ['Видео', 'Версии для соцсетей', 20000, 'Три вертикальных ролика из готового материала', 4],
            ['Выезд', 'Выезд со светом', 10000, 'Комплект света и ассистент', 5],
        ]);
        $put('fields', ['name', 'type', 'options', 'grp', 'required_stage_id', 'sort'], [
            ['Дата съёмки', 'date', null, 'Съёмка', 3, 1], ['Адрес съёмки', 'text', null, 'Съёмка', null, 2],
            ['Референсы', 'link', null, 'Съёмка', null, 3],
        ]);
        $put('tags', ['name', 'color'], [['меню', '#e7f1e4'], ['видео', '#e6ecf8'], ['каталог', '#f8eddc'], ['услуги', '#efe9f6'], ['повторный', '#fbe5df'], ['сайт', '#e2f1f3']]);
    }

    public function down()
    {
        foreach (array_reverse(array_keys(self::TABLES)) as $name) {
            $this->forge->dropTable('crm_' . $name, true);
        }
    }
}
