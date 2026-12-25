<?php /** Договор для печати. $deal, $contract, $company, $html, $margins */
$v = fn ($f) => '/assets/crm/' . $f . '?v=' . filemtime(FCPATH . 'assets/crm/' . $f);
[$top, $right, $bottom, $left] = $margins;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Договор № <?= esc($contract->number) ?>, <?= esc($company) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/crm/logo.svg">
    <link rel="stylesheet" href="<?= $v('contract.css') ?>">
</head>
<body>
<header class="bar"><a href="/app/deals/<?= $deal->id ?>"><?= crm_icon('back') ?>К сделке</a><b>Договор № <?= esc($contract->number) ?></b><button onclick="print()">Печать</button></header>
<!-- Поля листа держит таблица: её верх и низ браузер повторяет на каждой странице, а своих строк с адресом не печатает -->
<table class="paper" style="--top:<?= $top ?>mm;--right:<?= $right ?>mm;--bottom:<?= $bottom ?>mm;--left:<?= $left ?>mm">
    <thead><tr><td></td></tr></thead>
    <tfoot><tr><td></td></tr></tfoot>
    <tbody><tr><td><?= $html ?></td></tr></tbody>
</table>
</body>
</html>
