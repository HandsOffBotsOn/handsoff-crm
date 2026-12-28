<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/Services/Source.php';
require __DIR__ . '/Services/Snapshot.php';
$sets = [
    'seal' => [],
    'main' => ['leads/pipelines','users','leads/loss_reasons','leads/custom_fields','contacts/custom_fields','companies/custom_fields','companies','leads'],
    'people' => ['contacts','tasks'],
    'notes' => ['leads/notes','contacts/notes','companies/notes'],
];
try {
    $group = $argv[1] ?? '';
    $run = $argv[2] ?? '';
    if (!isset($sets[$group]) || !preg_match('/^\d{8}-\d{4}$/D', $run)) {
        throw new RuntimeException('Usage: php modules/Amo/export.php main|people|notes|seal YYYYMMDD-HHMM');
    }
    umask(0077);
    $dir = sys_get_temp_dir() . '/handsoff-amo-' . $run;
    if (is_link($dir) || (is_dir($dir) && function_exists('posix_geteuid')
        && (fileowner($dir) !== posix_geteuid() || (fileperms($dir) & 0077) !== 0))) {
        throw new RuntimeException('Use a private snapshot directory');
    }
    if (!is_dir($dir) && !mkdir($dir, 0700) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create snapshot');
    }
    $api = new Modules\Amo\Services\Source();
    if ($group === 'seal') {
        Modules\Amo\Services\Snapshot::seal($dir, $api->account);
    }
    foreach ($sets[$group] as $path) {
        $key = basename($path);
        $file = $dir . '/' . str_replace('/', '-', $path) . '.jsonl';
        if (is_file($file)) {
            continue;
        }
        $part = $file . '.' . bin2hex(random_bytes(8)) . '.part';
        $out = fopen($part, 'xb');
        $count = 0;
        $extra = match ($path) {
            'leads' => ['with'=>'contacts,loss_reason'],
            'contacts' => ['with'=>'leads'],
            'companies' => ['with'=>'contacts,leads'],
            default => [],
        };
        for ($page = 1; ; $page++) {
            $data = $api->get($path, $key === 'pipelines' ? [] : ['page'=>$page,'limit'=>250] + $extra);
            $rows = $data === [] ? [] : ($data['_embedded'][$key] ?? null);
            if (!is_array($rows) || (isset($data['_page']) && (int)$data['_page'] !== $page)) {
                throw new RuntimeException("Unexpected response $path page $page");
            }
            foreach ($rows as $row) {
                if (empty($row['id']) || (int)($row['account_id'] ?? $api->account) !== $api->account) {
                    throw new RuntimeException("Invalid row $path");
                }
                unset($row['_links']);
                if ($path === 'users') {
                    $row = array_intersect_key($row, array_flip(['id','name','email','account_id']));
                }
                $line = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
                if (fwrite($out, $line) !== strlen($line)) {
                    throw new RuntimeException('Write failed');
                }
                $count++;
            }
            if (!isset($data['_links']['next']) && count($rows) < 250) {
                break;
            }
            if ($page % 20 === 0) {
                echo "$path $count ...\n";
            }
        }
        fclose($out);
        if (!rename($part,$file)) {
            throw new RuntimeException('Rename failed');
        }
        echo "$path $count\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
