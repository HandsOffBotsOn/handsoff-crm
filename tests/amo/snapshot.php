<?php

// Standalone test, no credentials, network or CRM database required.
use Modules\Amo\Services\Snapshot;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/modules/Amo/Services/Snapshot.php';

function expectRejection(callable $action): void
{
    try {
        $action();
    } catch (RuntimeException) {
        return;
    }
    throw new LogicException('Invalid snapshot was accepted');
}

$dir = sys_get_temp_dir() . '/amo-test-' . bin2hex(random_bytes(12));
if (!mkdir($dir, 0700)) {
    throw new RuntimeException('Cannot create temporary test directory');
}
try {
    expectRejection(fn () => Snapshot::seal($dir, 1));
    foreach (Snapshot::FILES as $key) {
        file_put_contents("$dir/$key.jsonl", '');
    }
    expectRejection(fn () => Snapshot::seal($dir, 0));
    $file = "$dir/leads.jsonl";
    $lead = json_encode(['id' => 42, 'account_id' => 1]) . "\n";
    file_put_contents($file, $lead);
    Snapshot::seal($dir, 1);
    if (Snapshot::verify($dir) !== 1) {
        throw new LogicException('Account mismatch');
    }
    file_put_contents($file, $lead, FILE_APPEND);
    expectRejection(fn () => Snapshot::verify($dir));
    unlink($file);
    expectRejection(fn () => Snapshot::verify($dir));
    echo "Snapshot checks passed\n";
} finally {
    foreach (glob("$dir/*") as $path) {
        unlink($path);
    }
    rmdir($dir);
}
