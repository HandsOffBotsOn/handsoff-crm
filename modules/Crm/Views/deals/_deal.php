<?php /** Карточка сделки в колонке */ ?>
<a class="deal <?= $d->late ? 'is-late' : '' ?>" href="/app/deals/<?= $d->id ?>" data-deal="<?= $d->id ?>" draggable="false">
    <span class="deal-who"><span><?= esc(implode(', ', array_filter([$d->contact, $d->company]))) ?: 'Без контакта' ?></span><time><?= crm_date($d->created_at, false) ?></time></span>
    <b class="deal-title"><?= esc($d->title) ?></b>
    <span class="deal-foot">
        <span class="deal-sum"><?= $d->budget ? crm_money($d->budget) : 'Нет цены' ?></span>
        <?php if ($d->kind === 'open'): ?>
            <?php if ($d->wait): ?><em class="todo late">Ждёт ответа</em><?php elseif (! $d->task): ?><em class="todo none">Нет задач</em><?php elseif ($d->late): ?><em class="todo late"><?= crm_date($d->task->due_at, false) ?></em><?php else: ?><em class="todo ok"><?= crm_date($d->task->due_at, false) ?></em><?php endif ?>
        <?php elseif ($d->reason): ?><em class="todo why"><?= esc($d->reason) ?></em><?php endif ?>
    </span>
    <?php if ($d->tags): ?><span class="deal-tags"><?php foreach (array_slice($d->tags, 0, 3) as $t): ?><i class="tag" style="background:<?= $t->color ?>"><?= esc($t->name) ?></i><?php endforeach ?></span><?php endif ?>
</a>
