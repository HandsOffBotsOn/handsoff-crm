<?php
namespace Modules\Amo\Services;

final class Snapshot
{
    public const FILES = [
        'leads-pipelines','users','leads-loss_reasons','leads-custom_fields','contacts-custom_fields',
        'companies-custom_fields','companies','contacts','leads','tasks','leads-notes','contacts-notes','companies-notes',
    ];

    public static function seal(string $dir, int $account): void
    {
        if ($account <= 0) {
            throw new \RuntimeException('Invalid account');
        }
        $meta = ['account'=>$account];
        foreach (self::FILES as $key) {
            $file = "$dir/$key.jsonl";
            if (!is_file($file) || is_link($file)) {
                throw new \RuntimeException("Incomplete snapshot: $key");
            }
            $meta['files'][$key] = hash_file('sha256',$file);
        }
        $json = json_encode($meta, JSON_THROW_ON_ERROR);
        $out = fopen("$dir/manifest.json", 'xb');
        if (!$out || fwrite($out, $json) !== strlen($json) || !fclose($out)) {
            throw new \RuntimeException('Cannot write snapshot manifest');
        }
    }

    public static function verify(string $dir): int
    {
        $meta = json_decode(file_get_contents("$dir/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
        if (!is_int($meta['account'] ?? null) || $meta['account'] <= 0) {
            throw new \RuntimeException('Invalid account');
        }
        foreach (self::FILES as $key) {
            $path = "$dir/$key.jsonl";
            if (!is_file($path) || is_link($path) || !is_string($meta['files'][$key] ?? null)
                || !hash_equals($meta['files'][$key], hash_file('sha256', $path))) {
                throw new \RuntimeException("Changed or missing file $key");
            }
        }
        return $meta['account'];
    }
}
