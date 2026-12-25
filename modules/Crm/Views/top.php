<?php /** Верхняя строка раздела: заголовок, вкладки, поиск, справа итог и кнопки. $mid и $right - готовая разметка */ ?>
<header class="top">
    <button class="burger" data-menu aria-label="Меню"><?= crm_icon('menu') ?></button>
    <h1><?= esc($head ?? $title) ?></h1>
    <?= $mid ?? '' ?>
    <div class="find" data-find>
        <?= crm_icon('search') ?>
        <input type="search" name="q" placeholder="<?= isset($filter) ? 'Поиск и фильтр' : 'Поиск' ?>" value="<?= esc($f['q'] ?? $q ?? '') ?>" autocomplete="off">
        <?php foreach ($chips ?? [] as $text => $url): ?><a class="chip" href="<?= esc($url) ?>"><?= esc($text) ?> <i>×</i></a><?php endforeach ?>
        <?= $filter ?? '' ?>
    </div>
    <?php if (! empty($total)): ?><div class="total"><?= $total ?></div><?php endif ?>
    <?= $right ?? '' ?>
</header>
