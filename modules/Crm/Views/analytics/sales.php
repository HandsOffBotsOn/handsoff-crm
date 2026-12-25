<?php
use Modules\Crm\Services\Reports;
echo render('Crm::analytics/_bar', get_defined_vars());
$flow = Reports::flow($deals); $why = Reports::reasons($deals); $lost = Reports::kind($deals, 'lost'); $won = Reports::kind($deals, 'won');
$worst = array_reduce($flow, fn ($a, $r) => ! $a || $r->lost > $a->lost ? $r : $a);
$top  = max(1, $flow[0]->in); $m = max([1, ...array_column($why, 'n')]);
$link = fn ($a) => '/app/deals?' . http_build_query(array_filter($a + ['user' => $f['user'] ?? '', 'from' => $f['from'] ?? ''])); ?>
<div class="rep">
<?php if (! $deals): ?><p class="nothing">За этот период сделок нет</p><?php else: ?>
    <?php if ($lost): ?><p class="lead">Больше всего сделок теряется на этапе «<?= esc($worst->stage->name) ?>»: <b><?= $worst->lost ?> из <?= count($lost) ?></b>, на <?= crm_money($worst->lostsum) ?>. Чаще всего причина «<?= esc($why[0]->name) ?>».</p><?php endif ?>
    <section class="panel"><h2>Движение по этапам</h2>
        <div class="flow"><div class="flow-h"><span>Этап</span><span></span><span>Пришло</span><span>Дальше</span><span>Стоит</span><span>Отказ</span><span>Доля перехода</span></div>
        <?php foreach ($flow as $r): ?><div class="<?= $lost && $r === $worst ? 'worst' : '' ?>"><span><a href="<?= $link(['stage' => $r->stage->id]) ?>"><?= esc($r->stage->name) ?></a></span><span class="fbar"><i style="width:<?= $r->in / $top * 100 ?>%"><u style="width:<?= $r->in ? $r->next / $r->in * 100 : 0 ?>%;background:<?= $r->stage->color ?>"></u><s style="width:<?= $r->in ? $r->lost / $r->in * 100 : 0 ?>%"></s></i></span><span><?= $r->in ?><em><?= crm_money($r->insum) ?></em></span><span><?= $r->next ?></span><span><?= $r->now ?></span><span class="<?= $r->lost ? 'red' : 'dim' ?>"><?= $r->lost ?></span><span><b><?= $r->rate === null ? '' : $r->rate . '%' ?></b></span></div><?php endforeach ?>
        <div class="flow-won"><span>Оплачено</span><span class="fbar"><i style="width:<?= count($won) / $top * 100 ?>%"><u style="width:100%;background:#5cb270"></u></i></span><span><?= count($won) ?><em><?= crm_money(Reports::sum($won)) ?></em></span><span></span><span></span><span></span><span><b><?= count($won) + count($lost) ? round(count($won) / (count($won) + count($lost)) * 100) . '%' : '' ?></b></span></div></div>
        <p class="dim">Доля перехода считается по решённым сделкам: ушли дальше или в отказ. Средний путь до оплаты: <?= crm_plural(Reports::days($deals), 'день', 'дня', 'дней') ?>.</p></section>
    <section class="panel"><h2>Причины отказа</h2>
        <?php if (! $why): ?><p class="dim">Отказов нет</p><?php endif ?>
        <div class="why"><?php foreach ($why as $r): ?><a href="<?= $link(['reason' => $r->id]) ?>"><span><?= esc($r->name) ?></span><i><u style="width:<?= $r->n / $m * 100 ?>%"></u></i><b><?= $r->n ?></b><em><?= crm_money($r->sum) ?></em></a><?php endforeach ?></div></section>
<?php endif ?>
</div>
