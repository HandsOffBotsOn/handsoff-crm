<?php
$names = ['offer' => ['Пора предложить', '#e4552f'], 'soon' => ['Скоро', '#f2c14e'], 'later' => ['Ещё рано', '#5aa9e6'], 'work' => ['Снова в работе', '#5cb270']];
$all   = array_merge(...array_values($cols));
$total = crm_plural(count($all), 'покупатель', 'покупателя', 'покупателей') . ': <b>' . crm_money(array_sum(array_column($all, 'sum'))) . '</b>';
echo render('Crm::top', compact('total') + get_defined_vars()) ?>
<?php if (! $all): ?><div class="blank"><div class="blank-mark"><?= crm_icon('customers') ?></div><h2><?= $q ? 'Никого не нашлось' : 'Покупателей пока нет' ?></h2><p>Клиент появится здесь после первой оплаченной сделки, а CRM подскажет, когда предложить следующую съёмку.</p></div>
<?php else: ?>
<div class="board customers">
    <?php foreach ($names as $k => [$n, $c]): $rows = $cols[$k]; ?>
    <section class="col"><header style="--c:<?= $c ?>"><h2><?= $n ?></h2><p><?= $rows ? crm_plural(count($rows), 'покупатель', 'покупателя', 'покупателей') . ': ' . crm_money(array_sum(array_column($rows, 'sum'))) : 'Никого' ?></p></header>
        <div class="col-list"><?php foreach ($rows as $r): ?>
        <article class="buyer">
            <p class="deal-who"><span><?= esc($r->contact) ?></span><time><?= $r->phone ? esc($r->phone) : '' ?></time></p>
            <a class="deal-title" href="/app/companies/<?= $r->company->id ?>"><?= esc($r->company->name) ?></a>
            <p><b><?= crm_money($r->sum) ?></b> за <?= crm_plural($r->n, 'покупку', 'покупки', 'покупок') ?><?= $r->n > 1 ? ', в среднем ' . crm_money($r->avg) : '' ?></p>
            <p class="dim">Последняя: <?= esc($r->last->title) ?>, <?= crm_date($r->last->closed_at, false) ?></p>
            <?php if ($r->open): ?><p class="buyer-foot"><a href="/app/deals/<?= $r->open->id ?>"><?= esc($r->open->title) ?></a><span class="stage" style="--c:<?= $stages[$r->open->stage_id]->color ?>"><?= esc($r->open->stage) ?></span></p>
            <?php else: ?><p class="buyer-foot"><em class="todo <?= $k === 'offer' ? 'late' : ($k === 'soon' ? 'none' : 'ok') ?>"><?= $k === 'offer' ? ($r->days ? 'Пора уже ' . crm_plural($r->days, 'день', 'дня', 'дней') : 'Пора сегодня') : 'Предложить ' . crm_date(date('Y-m-d', $r->next), false) ?></em><?php if ($k !== 'later'): ?><button class="btn small" data-post="/app/customers/<?= $r->company->id ?>/offer">Предложить</button><?php endif ?></p><?php endif ?>
        </article><?php endforeach ?></div>
    </section>
    <?php endforeach ?>
</div>
<?php endif ?>
