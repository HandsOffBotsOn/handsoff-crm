<?php
$tabs = ['today' => 'Сегодня', 'week' => 'Неделя', 'month' => 'Месяц'];
$mid  = '<div class="tabs-line">' . implode('', array_map(fn ($k, $n) => '<a class="' . ($period === $k ? 'on' : '') . '" href="/app/desktop?' . http_build_query(array_filter(['period' => $k === 'today' ? '' : $k, 'user' => $f['user'] ?? ''])) . '">' . $n . '</a>', array_keys($tabs), $tabs)) . '</div>';
$right = $boss ? '<form class="picks" method="get"><input type="hidden" name="period" value="' . ($period === 'today' ? '' : $period) . '"><select name="user" data-submit><option value="">Вся студия</option>' . implode('', array_map(fn ($s) => '<option value="' . $s->id . '"' . ($user == $s->id ? ' selected' : '') . '>' . esc($s->name) . '</option>', $staff)) . '</select></form>' : '';
$sum  = fn ($rows) => crm_money(array_sum(array_column($rows, 'budget')));
$word = ['today' => 'сегодня', 'week' => 'за неделю', 'month' => 'за месяц'][$period];
$go   = fn ($a) => '/app/deals?' . http_build_query(array_filter($a + ['user' => $f['user'] ?? '']));
$max  = max(1, ...array_map(fn ($s) => array_sum(array_column(array_filter($open, fn ($d) => $d->stage_id == $s->id), 'budget')), $stages));
$src  = [];
foreach ($deals as $d) if ($d->kind === 'open') $src[$d->source ?: 'Не указан'] = ($src[$d->source ?: 'Не указан'] ?? 0) + 1;
arsort($src);
echo render('Crm::top', compact('mid', 'right') + get_defined_vars());
$task = function ($t) use ($staff) { ?><li><a href="<?= $t->deal_id ? '/app/deals/' . $t->deal_id : '/app/tasks' ?>"><b><?= esc($t->text) ?></b><span><?= esc($t->company ?: $t->deal) ?></span></a><em><?= esc(explode(' ', $staff[$t->user_id]->name ?? '')[0]) ?></em></li><?php };
?>
<div class="desk">
    <a class="w w-money" href="<?= $go(['kind' => 'open']) ?>"><h3>В работе</h3><strong><?= $sum($open) ?></strong><p><?= crm_plural(count($open), 'сделка', 'сделки', 'сделок') ?></p></a>
    <a class="w" href="<?= $go(['from' => $from]) ?>"><h3>Новые <?= $word ?></h3><strong><?= count($fresh) ?></strong><p><?= $sum($fresh) ?></p></a>
    <a class="w" href="<?= $go(['kind' => 'won']) ?>"><h3>Оплачено <?= $word ?></h3><strong><?= $sum($won) ?></strong><p><?= crm_plural(count($won), 'сделка', 'сделки', 'сделок') ?></p></a>
    <a class="w" href="<?= $go(['kind' => 'lost']) ?>"><h3>Отказы <?= $word ?></h3><strong><?= count($lost) ?></strong><p><?= $sum($lost) ?></p></a>
    <a class="w <?= $requests + count($waiting) ? 'w-hot' : '' ?>" href="<?= $waiting ? '/app/chats?show=waiting' : '/app/deals' ?>"><h3>Ждут ответа</h3><strong><?= $requests + count($waiting) ?></strong><p><?= crm_plural($requests, 'заявка', 'заявки', 'заявок') ?>, <?= crm_plural(count($waiting), 'диалог', 'диалога', 'диалогов') ?></p></a>

    <section class="w w-list"><h3>Задачи на сегодня <i><?= count($today) ?></i></h3><ul><?php foreach (array_slice($today, 0, 6) as $t) $task($t) ?></ul><?php if (! $today): ?><p>На сегодня задач нет</p><?php endif ?></section>
    <section class="w w-list <?= $late ? 'w-late' : '' ?>"><h3>Просрочены <i><?= count($late) ?></i></h3><ul><?php foreach (array_slice($late, 0, 6) as $t) $task($t) ?></ul><?php if (! $late): ?><p>Просроченных нет</p><?php endif ?></section>
    <section class="w w-list"><h3>Пора предложить съёмку <i><?= count($customers['offer']) ?></i></h3><ul><?php foreach (array_slice($customers['offer'], 0, 6) as $c): ?><li><a href="/app/companies/<?= $c->company->id ?>"><b><?= esc($c->company->name) ?></b><span>заказывали <?= crm_date($c->last->closed_at, false) ?></span></a><em><?= crm_money($c->sum) ?></em></li><?php endforeach ?></ul></section>

    <section class="w w-stages"><h3>Деньги по этапам</h3><?php foreach ($stages as $s): if ($s->kind !== 'open') continue; $rows = array_filter($open, fn ($d) => $d->stage_id == $s->id); $m = array_sum(array_column($rows, 'budget')); ?><a href="<?= $go(['stage' => $s->id]) ?>"><span><?= esc($s->name) ?></span><i><u style="width:<?= max(1, round($m / $max * 100)) ?>%;background:<?= $s->color ?>"></u></i><b><?= crm_money($m) ?></b><em><?= count($rows) ?></em></a><?php endforeach ?></section>
    <section class="w w-stages w-src"><h3>Источники сделок в работе</h3><?php $m = max([1, ...array_values($src)]); foreach (array_slice($src, 0, 5, true) as $name => $n): ?><a href="<?= $go(['source' => $name, 'kind' => 'open']) ?>"><span><?= esc($name) ?></span><i><u style="width:<?= round($n / $m * 100) ?>%"></u></i><b><?= $n ?></b></a><?php endforeach ?></section>
    <section class="w w-list w-wide"><h3>Последнее в сделках</h3><ul><?php foreach ($last as $e): ?><li><time><?= crm_date($e->created_at) ?></time><a href="/app/deals/<?= $e->deal_id ?>"><b><?= esc($e->deal_title) ?></b></a><p><?= esc($e->type === 'create' ? 'Новая сделка' : ($e->type === 'stage' ? $e->was . ' → ' . $e->now : ($e->type === 'task' ? $e->was . ': ' . $e->text : ($e->type === 'mail' ? 'Письмо: ' : '') . $e->text))) ?></p><em><?= $e->type === 'message' && $e->was === 'in' ? 'Клиент' : esc($staff[$e->user_id]->name ?? 'Робот') ?></em></li><?php endforeach ?></ul></section>
</div>
