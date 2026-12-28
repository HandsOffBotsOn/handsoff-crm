<?php
namespace Modules\Amo\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Amo\Services\Transfer;
use Throwable;

class Import extends BaseCommand
{
    protected $group = 'amo';
    protected $name = 'amo:import';
    protected $usage = 'amo:import <directory> [--commit]';
    protected $options = ['--commit' => 'Commit the import. Without this flag the transaction is rolled back.'];
    protected $description = 'Import a complete local amoCRM snapshot in a single transaction';

    public function run(array $params)
    {
        helper(['oneshot','crm']);
        $dir = realpath($params[0] ?? '');
        if (!$dir || !is_dir($dir) || !isset($params[0]) || !is_file($dir.'/manifest.json')) {
            CLI::error('Specify a verified snapshot directory');
            return EXIT_ERROR;
        }
        $db = db_connect();
        if (!$db->transException(true)->transBegin()) {
            CLI::error('Cannot start transaction');
            return EXIT_ERROR;
        }
        try {
            $report = (new Transfer())->run($dir);
            if (CLI::getOption('commit') !== true) {
                $db->transRollback();
                CLI::write('DRY RUN');
            } elseif (!$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('Commit failed');
            } else {
                CLI::write('COMMITTED');
            }
            CLI::write(json_encode($report, JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            $db->transRollback();
            CLI::error(get_class($e).' '.basename($e->getFile()).':'.$e->getLine().' code '.$e->getCode());
            if (get_class($e) === \RuntimeException::class) {
                CLI::error($e->getMessage());
            }
            return EXIT_ERROR;
        }
    }
}
