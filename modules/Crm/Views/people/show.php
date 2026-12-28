<?php
$c    = $what === 'contacts';
$url  = "/app/$what/$row->id/save";
$fs   = $c ? ['position' => 'Должность', 'phone' => 'Телефон', 'email' => 'Почта', 'company' => 'Компания'] : ['sphere' => 'Сфера', 'city' => 'Город', 'phone' => 'Телефон', 'email' => 'Почта', 'site' => 'Сайт'];
?>
<div class="card">
    <aside class="card-left">
        <div class="card-head" style="--c:#fff3">
            <p class="card-top"><a href="/app/<?= $what ?>" class="back"><?= crm_icon('back') ?><?= $title === $row->name ? ($c ? 'Контакты' : 'Компании') : '' ?></a></p>
            <textarea class="card-title" name="name" rows="1" data-save="<?= $url ?>"><?= esc($row->name) ?></textarea>
            <p class="card-sums"><span>В работе<b><?= crm_money($row->sum->work) ?></b></span><span>Оплачено<b><?= crm_money($row->sum->paid) ?></b></span></p>
        </div>
        <div class="card-body">
            <?php foreach ($fs as $k => $label): ?><label class="f"><span><?= $label ?></span><input data-save="<?= $url ?>" name="<?= $k ?>" value="<?= esc($row->$k ?? '') ?>" placeholder="..."></label><?php endforeach ?>
            <?php if ($people): ?><h3>Контакты</h3><?php foreach ($people as $p): ?><p class="person-head"><?= crm_face($p->name) ?><a href="/app/contacts/<?= $p->id ?>"><?= esc($p->name) ?></a><span class="dim"><?= esc($p->position) ?></span></p><?php endforeach; endif ?>
        </div>
        <?php if (class_exists(\Modules\Amo\Services\Bridge::class)) echo \Modules\Amo\Services\Bridge::details($what, $row); ?>
    </aside>
    <section class="feed">
        <header class="feed-head"><h2>Сделки: <?= count($deals) ?></h2></header>
        <div class="feed-scroll">
            <div class="mini-deals"><?php foreach ($deals as $d): ?><a href="/app/deals/<?= $d->id ?>"><b><?= esc($d->title) ?></b><span class="stage" style="--c:<?= $stages[$d->stage_id]->color ?>"><?= esc($d->stage) ?></span><strong><?= crm_money($d->budget) ?></strong><time><?= crm_date($d->created_at, false) ?></time></a><?php endforeach ?></div>
            <?php if ($events): ?><h3 class="feed-title">События</h3><ol class="events flat"><?php foreach ($events as $e) echo render('Crm::deals/_event', ['e' => $e, 'staff' => $staff, 'withDeal' => true]) ?></ol><?php endif ?>
        </div>
    </section>
</div>
