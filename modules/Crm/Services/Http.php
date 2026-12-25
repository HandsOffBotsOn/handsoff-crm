<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Запрос JSON наружу. Ответ с ошибкой сервиса - исключение со словами сервиса, адрес с ключом в текст не попадает. */
class Http
{
    public static function json(string $url, array $data, array $headers = [], int $timeout = 20): array
    {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8]);
        $body = curl_exec($c);
        $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
        if ($body === false) {
            throw new RuntimeException('Нет связи с сервисом');
        }
        $j = json_decode($body, true) ?: [];
        if ($code >= 400) {
            throw new RuntimeException($j['description'] ?? $j['message'] ?? 'Сервис ответил кодом ' . $code, $code);
        }

        return $j;
    }
}
