<?php

namespace Modules\Crm\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Crm\Services\Access;
use Modules\Crm\Services\Chats;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Digital;
use Modules\Crm\Services\Mails;
use Modules\Crm\Services\Stale;
use Throwable;

/** Фоновая работа CRM: одна команда крутится рядом с сервером и делает всё, что не должно ждать открытой вкладки. */
class Work extends BaseCommand
{
    protected $group       = 'crm';
    protected $name        = 'crm:work';
    protected $description = 'Сообщения Telegram, письма, правила воронки и стоящие сделки, пока запущена';

    public function run(array $params)
    {
        helper(['oneshot', 'crm']);
        if (! rds('crm-work-' . db_connect()->getDatabase())) {
            CLI::write('Фоновая команда уже работает');

            return;
        }
        $jobs = $this->jobs();
        CLI::write('Работаю: ' . (implode(', ', array_keys($jobs)) ?: 'ключей нет'));
        $quiet = [];
        while (true) {
            Deals::forget();
            Access::forget();
            foreach ($jobs as $name => $do) {
                try {
                    $do();
                    unset($quiet[$name]);
                } catch (Throwable $e) {
                    if (($quiet[$name] ?? '') !== $e->getMessage()) {
                        l($name . ': ' . $e->getMessage(), 'crm');
                        $quiet[$name] = $e->getMessage();
                    }
                    try {
                        db_connect()->reconnect();
                    } catch (Throwable) {
                        sleep(3);
                    }
                }
            }
            usleep(700000);
        }
    }

    private function jobs(): array
    {
        $jobs = ['правила воронки' => Digital::due(...)];
        if (Mails::key() !== '') {
            $jobs['письма'] = Mails::flush(...);
        }
        if (Chats::token() !== '') {
            if (Chats::leadersChat() !== '') {
                $jobs['стоящие сделки'] = Stale::due(...);
            }
            $jobs += ['ответы клиентам' => Chats::flush(...), 'сообщения Telegram' => fn () => Chats::poll()];
        }

        return $jobs;
    }
}
