<?php
use Modules\Crm\Services\Digital;
$n     = array_sum(array_map('count', $cols));
$total = $n ? crm_plural($n, 'действие', 'действия', 'действий') : '';
echo render('Crm::top', compact('total') + get_defined_vars());
$what = fn ($r) => match ($r->action) {
    'task' => $r->data['text'] ?? '', 'mail' => ($templates[$r->data['template'] ?? 0]->name ?? 'Шаблон удалён') . ', ' . (($r->data['to'] ?? 'boss') === 'client' ? 'клиенту' : 'руководителю'),
    'stage' => 'В «' . ($stages[$r->data['to_stage'] ?? 0]->name ?? '') . '»', 'tag' => $r->data['tag'] ?? '' };
$cond = fn ($r) => implode(', ', array_filter([! empty($r->data['if_tag']) ? 'тег ' . ($tags[$r->data['if_tag']]->name ?? '') : null, ! empty($r->data['if_user']) ? ($staff[$r->data['if_user']]->name ?? '') : null, ! empty($r->data['if_budget']) ? 'от ' . crm_money($r->data['if_budget']) : null]));
?>
<div class="board digital">
    <?php foreach ($stages as $s): ?>
    <section class="col"><header style="--c:<?= $s->color ?>"><h2><?= esc($s->name) ?></h2><p><?= $cols[$s->id] ? crm_plural(count($cols[$s->id]), 'действие', 'действия', 'действий') : 'Действий нет' ?></p></header>
        <div class="col-list">
        <?php foreach ($cols[$s->id] as $r): ?>
            <article class="rule <?= $r->active ? '' : 'off' ?>" data-rule>
                <p class="rule-when"><?= Digital::when($r) ?></p>
                <p class="rule-what"><?= crm_icon(['task' => 'tasks', 'mail' => 'mail', 'stage' => 'stage', 'tag' => 'tag'][$r->action]) ?><b><?= Digital::ACTIONS[$r->action] ?></b></p><p><?= esc($what($r)) ?></p>
                <?php if ($cond($r)): ?><p class="dim">Если: <?= esc($cond($r)) ?></p><?php endif ?>
                <p class="rule-foot"><span><?= $r->runs->done ? 'Сработало: ' . $r->runs->done : 'Ещё не срабатывало' ?><?= $r->runs->wait ? ', ждут: ' . $r->runs->wait : '' ?></span><?php if ($boss): ?><button class="ghost" data-rule-edit title="Изменить"><?= crm_icon('field') ?></button><button class="ghost" data-post="/app/digital/<?= $r->id ?>/toggle" title="<?= $r->active ? 'Выключить' : 'Включить' ?>"><?= crm_icon($r->active ? 'robot' : 'plus') ?></button><button class="ghost" data-post="/app/digital/<?= $r->id ?>/delete" data-ask="Удалить действие?" title="Удалить"><?= crm_icon('trash') ?></button><?php endif ?></p>
            </article>
            <?php if ($boss) echo render('Crm::digital/_form', ['s' => $s, 'r' => $r] + get_defined_vars()) ?>
        <?php endforeach ?>
        <?php if ($boss): ?><div class="rule-new"><button class="quick-open" data-rule-new>Добавить действие</button><div hidden><?= render('Crm::digital/_form', ['s' => $s, 'r' => null] + get_defined_vars()) ?></div></div><?php endif ?>
        </div>
    </section>
    <?php endforeach ?>
</div>
