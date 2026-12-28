<?php

namespace Modules\Amo\Services;

use RuntimeException;

final class Source
{
    private string $base;
    private string $token;
    private \CurlHandle $client;
    public int $account;

    public function __construct()
    {
        if (PHP_SAPI !== 'cli') {
            throw new RuntimeException('CLI only');
        }
        $this->client = curl_init();
        $file = getenv('AMO_IMPORT_CONFIG') ?: __DIR__ . '/../Config/import.local.php';
        if (!is_file($file)) {
            throw new RuntimeException('Create import.local.php from import.example.php');
        }
        $cfg = require $file;
        $this->base = rtrim($cfg['base_url'], '/');
        $this->token = trim($cfg['long_term_token']);
        $this->account = (int) $cfg['account_id'];
        if (!preg_match('~^https://[a-z0-9-]+\.amocrm\.ru$~D', $this->base)
            || !preg_match('/^\S+$/D', $this->token) || $this->account <= 0) {
            throw new RuntimeException('Invalid amoCRM configuration');
        }
        if (($this->get('account')['id'] ?? null) !== $this->account) {
            throw new RuntimeException('Account mismatch');
        }
    }

    public function get(string $path, array $params = []): array
    {
        for ($i = 0; $i < 5; $i++) {
            usleep(500000);
            $c = $this->client;
            curl_setopt($c, CURLOPT_URL, $this->base . '/api/v4/' . $path . '?' . http_build_query($params));
            curl_setopt_array($c, [
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->token, 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_ENCODING => '', CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($c);
            $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
            $err = curl_errno($c);
            if ($code === 204) {
                return [];
            }
            if ($code === 200 && is_string($body)) {
                return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            }
            if ($err === 0 && $code !== 429 && $code < 500) {
                break;
            }
            sleep(1 << $i);
        }
        throw new RuntimeException("$path HTTP $code curl $err");
    }
}
