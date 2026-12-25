<?php

namespace Modules\Crm\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Данные для примера: вымышленная студия съёмок, 60 сделок. Только в пустую CRM: php spark crm:demo */
class Demo extends BaseCommand
{
    protected $group       = 'crm';
    protected $name        = 'crm:demo';
    protected $description = 'Загружает данные для примера в пустую CRM и заводит двух менеджеров';

    /** День, к которому привязаны даты примера: при загрузке они сдвигаются к сегодняшнему */
    private const DAY = '2026-12-24';

    public function run(array $params)
    {
        helper(['oneshot', 'crm']);
        $db = db_connect();
        if (crm('deals')->countAllResults() || crm('users')->countAllResults() !== 1) {
            CLI::error('Пример ставится только в новую CRM: без сделок и с одним сотрудником.');

            return EXIT_ERROR;
        }

        $boss  = (int) crm('users')->first()->id;
        $ids   = [1 => $boss];
        $logins = [];
        foreach ([2 => ['Анна Соколова', 'anna@example.com'], 3 => ['Илья Петров', 'ilya@example.com']] as $old => [$name, $mail]) {
            $password  = bin2hex(random_bytes(6));
            $ids[$old] = (int) crm('users')->addGet(['email' => $mail, 'password' => password_hash($password, PASSWORD_DEFAULT), 'name' => $name, 'role' => 'user', 'lang' => 'ru', 'timezone' => 'Europe/Moscow', 'status' => 'active', 'email_verified_at' => date('Y-m-d H:i:s')])->id;
            $logins[]  = "{$name}: {$mail} / {$password}";
        }

        $shift = (int) (new \DateTime(self::DAY))->diff(new \DateTime('today'))->format('%r%a');
        $data  = json_decode((string) file_get_contents(ROOTPATH . 'demo/crm.json'), true, 512, JSON_THROW_ON_ERROR);
        $db->transStart();
        foreach ($data as $table => $rows) {
            $db->table($table)->emptyTable();
            foreach ($rows as &$row) {
                foreach ($row as $key => &$value) {
                    if ($value !== null && ($key === 'user_id' || $key === 'author_id')) {
                        $value = $ids[(int) $value] ?? $value;
                    } elseif (is_string($value) && preg_match('/^\d{4}-\d\d-\d\d( \d\d:\d\d:\d\d)?$/', $value)) {
                        $value = date(strlen($value) > 10 ? 'Y-m-d H:i:s' : 'Y-m-d', strtotime("{$value} {$shift} days"));
                    }
                }
                unset($value);
            }
            unset($row);
            foreach (array_chunk($rows, 100) as $part) {
                $db->table($table)->insertBatch($part);
            }
        }
        $db->transComplete();
        if (! $db->transStatus()) {
            CLI::error('Не получилось, база не изменена.');

            return EXIT_ERROR;
        }

        CLI::write('Готово. Входы менеджеров, пароли показаны один раз:');
        array_map([CLI::class, 'write'], $logins);
    }
}
