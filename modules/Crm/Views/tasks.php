<?php
$url  = fn (array $q) => '/app/tasks?' . http_build_query(array_filter($q + $f + ['view' => $view === 'board' ? '' : $view]));
$tabs = ['board' => 'Доска', 'month' => 'Месяц', 'list' => 'Список', 'done' => 'Закрытые'];
$mid  = '<div class="tabs-line">' . implode('', array_map(fn ($k, $n) => '<a class="' . ($view === $k ? 'on' : '') . '" href="' . esc('/app/tasks?' . http_build_query(array_filter($f + ['view' => $k === 'board' ? '' : $k]))) . '">' . $n . '</a>', array_keys($tabs), $tabs)) . '</div>';
$right = '<form class="picks" method="get"><input type="hidden" name="view" value="' . $view . '">' . ($boss ? '<select name="user" data-submit><option value="">Все сотрудники</option>' . implode('', array_map(fn ($s) => '<option value="' . $s->id . '"' . (($f['user'] ?? '') == $s->id ? ' selected' : '') . '>' . esc($s->name) . '</option>', $staff)) . '</select>' : '')
    . '<select name="type" data-submit><option value="">Любой тип</option>' . implode('', array_map(fn ($t) => '<option' . (($f['type'] ?? '') === $t ? ' selected' : '') . '>' . $t . '</option>', $types)) . '</select></form><button class="btn main" data-open="new-task">' . crm_icon('plus') . 'Поставить задачу</button>';
echo render('Crm::top', compact('mid', 'right') + get_defined_vars());
$one = function ($t) use ($staff) {
    $late = ! $t->done_at && $t->due_at < date('Y-m-d H:i:s'); ?>
    <article class="task <?= $late ? 'late' : '' ?>" data-task="<?= $t->id ?>">
        <p class="task-top"><b><?= crm_date($t->due_at) ?></b><span><?= esc($staff[$t->user_id]->name ?? '') ?></span></p>
        <p class="task-text"><i><?= esc($t->type) ?></i> <?= esc($t->text) ?></p>
        <?php if ($t->deal): ?><p class="task-deal"><a href="/app/deals/<?= $t->deal_id ?>"><?= esc($t->deal) ?></a><span><?= esc(implode(', ', array_filter([$t->contact, $t->company]))) ?></span></p><?php endif ?>
        <?php if (! $t->done_at): ?><form data-ajax action="/app/tasks/<?= $t->id ?>/done"><input name="result" placeholder="Результат"><button class="btn small">Выполнить</button></form><?php elseif ($t->result): ?><p class="dim"><?= esc($t->result) ?></p><?php endif ?>
    </article>
<?php };
if ($view === 'board'): $names = ['late' => ['Просрочены', '#d9534f'], 'today' => ['Сегодня', '#5cb270'], 'tomorrow' => ['Завтра', '#5aa9e6'], 'week' => ['На неделе', '#a78bda'], 'later' => ['Позже', '#9aa3a8']]; ?>
<div class="board tasks-board" data-tasks>
    <?php foreach ($names as $k => [$n, $c]): ?>
    <section class="col" data-bucket="<?= $k ?>"><header style="--c:<?= $c ?>"><h2><?= $n ?></h2><p><?= crm_plural(count($cols[$k]), 'задача', 'задачи', 'задач') ?></p></header><div class="col-list"><?php foreach ($cols[$k] as $t) $one($t); if (! $cols[$k]): ?><p class="col-empty">Задач нет</p><?php endif ?></div></section>
    <?php endforeach ?>
</div>
<?php elseif ($view === 'month'):
    $start = strtotime($month . '-01'); $from = strtotime('monday this week', $start); $by = [];
    foreach ($tasks as $t) $by[substr($t->due_at, 0, 10)][] = $t;
    $mn = ['', 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'][(int) date('n', $start)]; ?>
<div class="sheet pad"><div class="cal-head"><a class="btn small" href="<?= esc($url(['m' => date('Y-m', strtotime('-1 month', $start))])) ?>">←</a><h2><?= $mn . ' ' . date('Y', $start) ?></h2><a class="btn small" href="<?= esc($url(['m' => date('Y-m', strtotime('+1 month', $start))])) ?>">→</a></div>
<div class="cal"><?php foreach (['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'] as $w): ?><b><?= $w ?></b><?php endforeach;
    for ($i = 0; $i < 42; $i++): $d = date('Y-m-d', strtotime("+$i days", $from)); if ($i > 27 && $i % 7 === 0 && substr($d, 0, 7) > $month) break; ?>
    <div class="<?= substr($d, 0, 7) === $month ? '' : 'out' ?> <?= $d === date('Y-m-d') ? 'now' : '' ?>"><time><?= (int) substr($d, 8) ?></time><?php foreach ($by[$d] ?? [] as $t): ?><a class="<?= $t->due_at < date('Y-m-d H:i:s') ? 'late' : '' ?>" href="<?= $t->deal_id ? '/app/deals/' . $t->deal_id : '#' ?>" title="<?= esc($t->text) ?>"><?= esc($t->text) ?></a><?php endforeach ?></div>
    <?php endfor ?></div></div>
<?php else: ?>
<div class="sheet"><div class="scroll"><table class="grid"><thead><tr><th>Срок</th><th>Задача</th><th>Сделка</th><th>Клиент</th><th>Ответственный</th><th><?= $view === 'done' ? 'Результат' : '' ?></th></tr></thead><tbody>
    <?php foreach ($tasks as $t): ?><tr><td class="<?= ! $t->done_at && $t->due_at < date('Y-m-d H:i:s') ? 'red' : '' ?>"><?= crm_date($t->done_at ?: $t->due_at) ?></td><td><i class="dim"><?= esc($t->type) ?></i> <?= esc($t->text) ?></td><td><?php if ($t->deal): ?><a class="name" href="/app/deals/<?= $t->deal_id ?>"><?= esc($t->deal) ?></a><?php endif ?></td><td><?= esc(implode(', ', array_filter([$t->contact, $t->company]))) ?></td><td><?= esc($staff[$t->user_id]->name ?? '') ?></td><td><?php if ($t->done_at): ?><?= esc($t->result) ?><?php else: ?><form data-ajax action="/app/tasks/<?= $t->id ?>/done" class="inline"><input name="result" placeholder="Результат"><button class="btn small">Выполнить</button></form><?php endif ?></td></tr><?php endforeach ?>
    <?php if (! $tasks): ?><tr><td colspan="6" class="nothing">Задач нет</td></tr><?php endif ?>
</tbody></table></div></div>
<?php endif ?>
<dialog class="modal" id="new-task"><form data-ajax action="/app/tasks/create"><h2>Новая задача</h2>
    <label class="row">Что сделать<input name="task" required></label>
    <label class="row">Сделка<select name="deal"><option value="">Без сделки</option><?php foreach (\Modules\Crm\Services\Deals::find(['kind' => 'open']) as $d): ?><option value="<?= $d->id ?>"><?= esc($d->title . ($d->company ? ', ' . $d->company : '')) ?></option><?php endforeach ?></select></label>
    <label class="row">Тип<select name="type"><?php foreach ($types as $t): ?><option><?= $t ?></option><?php endforeach ?></select></label>
    <label class="row">Срок<span class="two"><input type="date" name="due_at" value="<?= date('Y-m-d') ?>"><input type="time" name="time"></span></label>
    <?php if ($boss): ?><label class="row">Ответственный<select name="responsible"><?php foreach ($staff as $s): ?><option value="<?= $s->id ?>"><?= esc($s->name) ?></option><?php endforeach ?></select></label><?php endif ?>
    <div class="modal-end"><button class="btn main">Сохранить</button><button type="button" class="btn" data-close>Отмена</button></div></form></dialog>
