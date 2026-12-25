<?php
/** Запись ленты. $e - событие, $staff */
$who  = $e->type === 'message' && $e->was === 'in' ? 'Клиент' : ($e->user_id ? ($staff[$e->user_id]->name ?? 'Сотрудник') : 'Робот');
$icon = ['create' => 'plus', 'note' => 'note', 'stage' => 'stage', 'field' => 'field', 'service' => 'service', 'task' => 'tasks', 'message' => 'chats', 'mail' => 'mail', 'tag' => 'tag', 'file' => 'up'][$e->type] ?? 'note';
$c    = fn ($name) => (function () use ($name) { foreach (\Modules\Crm\Services\Deals::stages() as $s) if ($s->name === $name) return $s->color; return '#9aa3a8'; })();
?>
<li class="ev ev-<?= $e->type ?>" data-type="<?= $e->type ?>">
    <span class="ev-ic"><?= crm_icon($e->user_id || in_array($e->type, ['message', 'mail', 'create'], true) ? $icon : 'robot') ?></span>
    <div class="ev-body">
        <p class="ev-head"><time><?= crm_date($e->created_at) ?></time> <span><?= esc($who) ?></span><?php if (! empty($withDeal) && $e->deal_id): ?> <a href="/app/deals/<?= $e->deal_id ?>"><?= esc($e->deal_title) ?></a><?php endif ?></p>
        <?php if ($e->type === 'stage'): ?>
            <p>Этап: <span class="stage" style="--c:<?= $c($e->was) ?>"><?= esc($e->was) ?></span> <i class="arr">→</i> <span class="stage" style="--c:<?= $c($e->now) ?>"><?= esc($e->now) ?></span></p><?php if ($e->text): ?><p class="dim"><?= esc($e->text) ?></p><?php endif ?>
        <?php elseif (in_array($e->type, ['field', 'tag'], true)): ?>
            <p><?= esc($e->text) ?>: <?php if ($e->was !== '' && $e->was !== null): ?><s><?= esc($e->was) ?></s> <i class="arr">→</i> <?php endif ?><b><?= esc($e->now !== '' && $e->now !== null ? $e->now : 'пусто') ?></b></p>
        <?php elseif ($e->type === 'service'): ?>
            <p><?= esc($e->text) ?></p><p class="dim">Бюджет: <?= esc($e->was) ?> <i class="arr">→</i> <b><?= esc($e->now) ?></b></p>
        <?php elseif ($e->type === 'task'): ?>
            <p><span class="dim"><?= esc($e->was) ?>:</span> <?= esc($e->text) ?></p><?php if ($e->now): ?><p class="dim"><?= esc($e->now) ?></p><?php endif ?>
        <?php elseif ($e->type === 'note'): ?>
            <div class="bubble"><?= nl2br(esc($e->text)) ?></div>
        <?php elseif (in_array($e->type, ['message', 'mail'], true)): ?>
            <?= render('Crm::deals/_' . $e->type, ['e' => $e]) ?>
        <?php else: ?>
            <p><?= esc($e->text) ?><?php if ($e->now): ?><span class="dim"> · <?= esc($e->now) ?></span><?php endif ?></p>
        <?php endif ?>
    </div>
</li>
