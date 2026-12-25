<?php
$menu = ['desktop' => 'Рабочий стол', 'deals' => 'Сделки', 'tasks' => 'Задачи', 'contacts' => 'Контакты', 'companies' => 'Компании', 'lists' => 'Списки', 'customers' => 'Покупатели', 'chats' => 'Чаты', 'mail' => 'Почта', 'digital' => 'Digital воронка', 'analytics' => 'Аналитика', 'settings' => 'Настройки'];
$href = fn ($k) => '/app/' . (['analytics' => 'analytics/summary', 'settings' => 'settings/pipeline'][$k] ?? $k);
$pulse = \Modules\Crm\Services\Pulse::state();
$v     = fn ($f) => '/assets/crm/' . $f . '?v=' . filemtime(FCPATH . 'assets/crm/' . $f);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> | <?= esc(crm_brand()) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/crm/logo.svg">
    <link rel="stylesheet" href="<?= $v('crm.css') ?>">
</head>
<body data-section="<?= $section ?>" data-pulse="<?= $pulse['key'] ?>">
<nav class="side" id="side">
    <a class="logo" href="/app/desktop" title="<?= esc(crm_brand(), 'attr') ?>"><img src="/assets/crm/logo.svg" alt="<?= esc(crm_brand(), 'attr') ?>" width="34" height="34"></a>
    <div class="side-list">
    <?php foreach ($menu as $k => $label): if ($k === 'settings' && ! $boss) continue; ?>
        <a href="<?= $href($k) ?>" class="<?= $section === $k ? 'on' : '' ?>"><?= crm_icon($k) ?><span><?= $label ?></span><?php if (! empty($pulse[$k])): ?><b class="cnt"><?= $pulse[$k] ?></b><?php endif ?></a>
    <?php endforeach ?>
    </div>
    <div class="side-me">
        <?= crm_face($me->name) ?>
        <a href="/auth/logout">Выйти</a>
    </div>
</nav>
<div id="page" class="page page-<?= $section ?>">
<?= $content ?>
</div>
<div class="veil" id="veil"></div>
<div id="toast" role="status"></div>
<script src="<?= $v('crm.js') ?>"></script>
</body>
</html>
