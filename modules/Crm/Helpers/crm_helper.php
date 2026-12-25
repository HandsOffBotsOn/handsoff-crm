<?php

use Modules\Crm\Models\Row;

if (! function_exists('crm')) {
    function crm(string $table): Row
    {
        return Row::of($table);
    }

    /** Название компании: app.name из .env, его видят сотрудники и клиенты в форме заявки, письмах и Telegram */
    function crm_brand(): string
    {
        return (string) env('app.name', 'HandsOff CRM');
    }

    /** 1755000 -> 1 755 000 ₽ */
    function crm_money(int|string|null $n): string
    {
        return number_format((int) $n, 0, '', "\u{00A0}") . "\u{00A0}₽";
    }

    /** 2 сделки, 5 сделок */
    function crm_plural(int $n, string $one, string $few, string $many): string
    {
        $m = $n % 100;
        $w = $m > 10 && $m < 20 ? $many : match ($n % 10) { 1 => $one, 2, 3, 4 => $few, default => $many };

        return $n . "\u{00A0}" . $w;
    }

    /** Сегодня 14:20, Вчера, 12 дек, 12 дек 2025 */
    function crm_date(?string $at, bool $time = true): string
    {
        if (! $at) {
            return '';
        }
        $t   = strtotime($at);
        $mon = ['', 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
        $day = (int) round((strtotime(date('Y-m-d', $t)) - strtotime('today')) / 86400);
        $d   = match ($day) {
            0 => 'Сегодня', -1 => 'Вчера', 1 => 'Завтра',
            default => date('j ', $t) . $mon[(int) date('n', $t)] . (date('Y', $t) === date('Y') ? '' : date(' Y', $t)),
        };

        return $d . ($time && ! in_array(date('H:i', $t), ['00:00', '23:59'], true) ? ' ' . date('H:i', $t) : '');
    }

    /** Телефон для сравнения: последние 10 цифр */
    function crm_phone(?string $p): ?string
    {
        $d = preg_replace('/\D/', '', (string) $p);

        return strlen($d) >= 10 ? substr($d, -10) : null;
    }

    function crm_initials(?string $name): string
    {
        $w = preg_split('/\s+/u', trim((string) $name)) ?: [''];

        return mb_strtoupper(mb_substr($w[0], 0, 1) . mb_substr($w[1] ?? '', 0, 1));
    }

    /** Цвет кружка сотрудника или клиента по имени */
    function crm_tint(?string $name): string
    {
        $c = ['#c8553d', '#2a7f86', '#8a6d3b', '#5b6fb0', '#7a8f3c', '#a3557c', '#4b7f5b'];

        return $c[crc32((string) $name) % count($c)];
    }

    function crm_face(?string $name, string $cls = ''): string
    {
        return '<span class="face ' . $cls . '" style="background:' . crm_tint($name) . '" title="' . esc($name ?? '') . '">' . esc(crm_initials($name)) . '</span>';
    }

    function crm_icon(string $n): string
    {
        static $i = [
            'desktop' => '<path d="M4 13a8 8 0 1 1 16 0"/><path d="M12 13l4-4"/><path d="M4 17h16"/>',
            'deals' => '<rect x="4" y="4" width="4" height="16"/><rect x="10" y="4" width="4" height="10"/><rect x="16" y="4" width="4" height="13"/>',
            'tasks' => '<circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.2l2.4 2.4 4.6-5"/>',
            'contacts' => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c.6-4 3.4-6 7-6s6.4 2 7 6"/>',
            'companies' => '<path d="M5 20V5h9v15M14 10h5v10M3 20h18"/><path d="M8 9h3M8 13h3"/>',
            'lists' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h1M4 12h1M4 18h1"/>',
            'customers' => '<path d="M12 20s-7.5-4.5-7.5-10A4.2 4.2 0 0 1 12 7.5 4.2 4.2 0 0 1 19.5 10c0 5.5-7.5 10-7.5 10z"/>',
            'chats' => '<path d="M4 5h16v11H11l-4.5 4V16H4z"/>',
            'mail' => '<rect x="3.5" y="5.5" width="17" height="13"/><path d="M4 6.500l8 6.5 8-6.5"/>',
            'digital' => '<path d="M4 5h16l-6 7v6l-4 2v-8z"/>',
            'analytics' => '<path d="M4 20V4M4 20h16"/><path d="M8 16l4-5 3 3 5-7"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.600l2.1 2.100M16.3 16.300l2.1 2.100M18.4 5.600l-2.1 2.100M7.7 16.300l-2.1 2.1"/>',
            'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>', 'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
            'board' => '<rect x="4" y="4" width="4" height="16"/><rect x="10" y="4" width="4" height="10"/><rect x="16" y="4" width="4" height="13"/>',
            'rows' => '<path d="M4 6h16M4 12h16M4 18h16"/>', 'more' => '<path d="M5 12h.01M12 12h.01M19 12h.01"/>',
            'back' => '<path d="M14 5l-7 7 7 7"/>', 'phone' => '<path d="M6 4h3l1.5 4.500L8.5 10a12 12 0 0 0 5.5 5.500l1.5-2L20 15v3c0 1.1-.9 2-2 2C10.8 20 4 13.2 4 6c0-1.1.9-2 2-2z"/>',
            'note' => '<path d="M5 4h14v11l-5 5H5z"/><path d="M14 20v-5h5"/>', 'stage' => '<path d="M4 12h14M13 6l6 6-6 6"/>',
            'user' => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c.6-4 3.4-6 7-6s6.4 2 7 6"/>', 'tag' => '<path d="M4 4h8l8 8-8 8-8-8z"/><path d="M8 8h.01"/>',
            'field' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>', 'service' => '<rect x="4" y="7" width="16" height="12"/><path d="M9 7l1.5-3h3L15 7"/><circle cx="12" cy="13" r="3"/>',
            'robot' => '<rect x="5" y="8" width="14" height="11"/><path d="M12 8V4M9 13h.01M15 13h.01"/>', 'star' => '<path d="M12 4l2.5 5.2 5.5.8-4 4 1 5.7-5-2.8-5 2.8 1-5.7-4-4 5.5-.8z"/>',
            'down' => '<path d="M12 4v12M6 11l6 6 6-6M4 20h16"/>', 'up' => '<path d="M12 18V5M6 10l6-6 6 6M4 20h16"/>', 'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>', 'trash' => '<path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13"/>',
        ];

        return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($i[$n] ?? '') . '</svg>';
    }
}
