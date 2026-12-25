<?php

namespace Modules\Crm\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Crm\Services\Importer;
use Modules\Crm\Services\Sheet;

/** Загрузить таблицу из консоли: php spark crm:load clients.xlsx 14 */
class Load extends BaseCommand
{
    protected $group       = 'crm';
    protected $name        = 'crm:load';
    protected $description = 'Загружает таблицу клиентов, второй аргумент - сколько последних строк взять';

    public function run(array $params)
    {
        helper(['oneshot', 'crm']);
        $sheet = Sheet::read(ROOTPATH . $params[0]);
        $rows  = Importer::rows($sheet, Importer::guess($sheet[0]));
        if (! empty($params[1])) {
            $rows = array_slice($rows, -(int) $params[1]);
        }
        CLI::write(json_encode(Importer::load($rows, 1, pathinfo($params[0], PATHINFO_FILENAME)), JSON_UNESCAPED_UNICODE));
    }
}
