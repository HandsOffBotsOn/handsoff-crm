<?php
/** Строка над воронкой и списком: переключатель вида, фильтр, итог, новая сделка */
$url  = fn (array $q) => '/app/deals' . (($s = http_build_query(array_filter($q, fn ($v) => $v !== '' && $v !== null))) ? '?' . $s : '');
$base = $f + ($list ? ['view' => 'list'] : []);
$groups = class_exists(\Modules\Amo\Services\Bridge::class) ? \Modules\Amo\Services\Bridge::groups() : [];
$owners = $staff + ($groups && $boss ? \Modules\Amo\Services\Bridge::owners() : []);
$chips = [];
$names = ['stage' => fn ($v) => $stages[$v]->name ?? '', 'user' => fn ($v) => $staff[$v]->name ?? '', 'tag' => fn ($v) => $tags[$v]->name ?? '', 'reason' => fn ($v) => $reasons[$v]->name ?? '', 'task' => fn ($v) => ['none' => 'Без задач', 'late' => 'Просрочены', 'today' => 'Задачи сегодня'][$v] ?? '',
    'from' => fn ($v) => 'с ' . crm_date($v, false), 'to' => fn ($v) => 'по ' . crm_date($v, false), 'source' => fn ($v) => $v, 'kind' => fn ($v) => ['open' => 'В работе', 'won' => 'Оплачено', 'lost' => 'Отказ'][$v] ?? '', 'company' => fn ($v) => 'Компания', 'contact' => fn ($v) => 'Контакт'];
foreach ($f as $k => $v) {
    if (isset($names[$k])) {
        $chips[$names[$k]($v)] = $url(array_diff_key($base, [$k => 1]));
    }
}
$sel = function ($name, $all, $rows) use ($f) {
    $o = "<option value=\"\">$all</option>";
    foreach ($rows as $k => $v) {
        $o .= '<option value="' . $k . '"' . ((string) ($f[$name] ?? '') === (string) $k ? ' selected' : '') . '>' . esc($v) . '</option>';
    }

    return "<select name=\"$name\">$o</select>";
};
ob_start(); ?>
<div class="drop filter">
    <div class="filter-saved">
        <a href="<?= $url($list ? ['view' => 'list'] : []) ?>">Все сделки</a>
        <a href="<?= $url(['kind' => 'open'] + ($list ? ['view' => 'list'] : [])) ?>">Только в работе</a>
        <a href="<?= $url(['task' => 'none'] + ($list ? ['view' => 'list'] : [])) ?>">Без задач</a>
        <a href="<?= $url(['task' => 'late'] + ($list ? ['view' => 'list'] : [])) ?>">С просроченными</a>
        <?php foreach ($saved as $s): ?><span><a href="/app/deals?<?= esc($s->query) ?>"><?= esc($s->name) ?></a><button data-post="/app/deals/filters/<?= $s->id ?>/delete" title="Удалить фильтр">×</button></span><?php endforeach ?>
        <?php if ($f): ?><form data-ajax action="/app/deals/filters"><input type="hidden" name="query" value="<?= esc(http_build_query($base)) ?>"><input name="name" placeholder="Назвать фильтр"><button class="link">Сохранить фильтр</button></form><?php endif ?>
    </div>
    <form class="filter-form" method="get" action="/app/deals">
        <?php if ($list): ?><input type="hidden" name="view" value="list"><?php endif ?>
        <?php if (isset($f['pipeline'])): ?><input type="hidden" name="pipeline" value="<?= esc($f['pipeline']) ?>"><?php endif ?>
        <label>Этап<?= $sel('stage', 'Все этапы', array_map(fn ($s) => $s->name, $stages)) ?></label>
        <?php if ($boss): ?><label>Менеджер<?= $sel('user', 'Все', array_map(fn ($s) => $s->name, $owners)) ?></label><?php endif ?>
        <label>Тег<?= $sel('tag', 'Любой', array_map(fn ($s) => $s->name, $tags)) ?></label>
        <label>Причина отказа<?= $sel('reason', 'Любая', array_map(fn ($s) => $s->name, $reasons)) ?></label>
        <label>Задачи<?= $sel('task', 'Не важно', ['none' => 'Нет задач', 'late' => 'Просрочены', 'today' => 'На сегодня']) ?></label>
        <label>Создана<span class="two"><input type="date" name="from" value="<?= esc($f['from'] ?? '') ?>"><input type="date" name="to" value="<?= esc($f['to'] ?? '') ?>"></span></label>
        <div class="filter-end"><button class="btn main">Применить</button><a class="btn" href="<?= $url($list ? ['view' => 'list'] : []) ?>">Сбросить</a></div>
    </form>
</div>
<?php $filter = ob_get_clean();
$mid = '<div class="modes"><a href="' . $url($f) . '" class="' . ($list ? '' : 'on') . '" title="Воронка">' . crm_icon('board') . '</a><a href="' . $url($f + ['view' => 'list']) . '" class="' . ($list ? 'on' : '') . '" title="Список">' . crm_icon('rows') . '</a></div>';
$open  = array_filter($deals, fn ($d) => $d->kind === 'open');
$total = crm_plural(count($deals), 'сделка', 'сделки', 'сделок') . ': <b>' . crm_money(array_sum(array_column($deals, 'budget'))) . '</b>';
$right = '<details class="more"><summary title="Ещё">' . crm_icon('more') . '</summary><div>' . ($boss ? '<a href="/app/import">' . crm_icon('up') . 'Импорт</a>' : '') . (! \Modules\Crm\Services\Access::can('export') ? '' : '<a href="/app/deals/export?' . esc(http_build_query($f)) . '">' . crm_icon('down') . 'Экспорт</a>') . ($boss ? '<a href="/app/settings/pipeline">' . crm_icon('settings') . 'Настроить воронку</a>' : '') . '</div></details>' . '<button class="btn main" data-open="new-deal">' . crm_icon('plus') . 'Новая сделка</button>';
if ($groups) {
    $mid .= render('Amo::pipelines', compact('groups','base','url','f'));
}
$head  = 'Сделки';
echo render('Crm::top', compact('head', 'mid', 'filter', 'chips', 'total', 'right', 'f') + get_defined_vars()); ?>

<dialog class="modal" id="new-deal">
    <form data-ajax action="/app/deals/create">
        <h2>Новая сделка</h2>
        <label class="row">Название<input name="title" required placeholder="Например, съёмка меню"></label>
        <label class="row">Компания<input name="company" list="companies-list"></label>
        <label class="row">Контакт<input name="contact" placeholder="Имя и фамилия"></label>
        <label class="row">Телефон<input name="phone" inputmode="tel" placeholder="+7"></label>
        <label class="row">Бюджет, ₽<input name="budget" inputmode="numeric" placeholder="Сложится из услуг"></label>
        <label class="row">Этап<select name="stage"><?php foreach ($stages as $s): if ($s->kind === 'open'): ?><option value="<?= $s->id ?>"><?= esc($s->name) ?></option><?php endif; endforeach ?></select></label>
        <?php if ($boss): ?><label class="row">Ответственный<select name="responsible"><?php foreach ($staff as $s): ?><option value="<?= $s->id ?>" <?= $s->id == $me->id ? 'selected' : '' ?>><?= esc($s->name) ?></option><?php endforeach ?></select></label><?php endif ?>
        <div class="modal-end"><button class="btn main">Сохранить</button><button type="button" class="btn" data-close>Отмена</button></div>
    </form>
</dialog>
<datalist id="companies-list"><?php foreach (crm('companies')->orderBy('name')->findAll() as $c): ?><option value="<?= esc($c->name) ?>"><?php endforeach ?></datalist>
<?= render('Crm::deals/_reason', ['reasons' => $reasons]) ?>
