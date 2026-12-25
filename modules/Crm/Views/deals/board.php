<?= render('Crm::deals/_bar', get_defined_vars()) ?>
<div class="board" data-board>
    <?php if ($requests): ?>
    <section class="col inbox"><header style="--c:#e4552f"><h2>Неразобранное</h2><p><?= crm_plural(count($requests), 'заявка', 'заявки', 'заявок') ?></p></header><div class="col-list"><?php foreach ($requests as $r) echo render('Crm::requests/_card', ['r' => $r]) ?></div></section>
    <?php endif ?>
    <?php foreach ($stages as $s): $n = count($cols[$s->id]); $sum = array_sum(array_column($cols[$s->id], 'budget')); ?>
    <section class="col" data-stage="<?= $s->id ?>" data-kind="<?= $s->kind ?>">
        <header style="--c:<?= $s->color ?>"><h2><?= esc($s->name) ?></h2><p><?= $n ? crm_plural($n, 'сделка', 'сделки', 'сделок') . ': ' . crm_money($sum) : 'Нет сделок' ?></p></header>
        <div class="col-list">
            <?php if ($s->sort == min(array_column($stages, 'sort'))): ?>
            <form class="quick" data-ajax action="/app/deals/create" data-quick>
                <button type="button" class="quick-open">Быстрое добавление</button>
                <div class="quick-body">
                    <input name="title" placeholder="Название сделки" required><input name="company" placeholder="Компания" list="companies-list"><input name="contact" placeholder="Контакт"><input name="phone" placeholder="Телефон" inputmode="tel">
                    <input type="hidden" name="stage" value="<?= $s->id ?>">
                    <p><button class="btn main">Добавить</button><button type="button" class="btn" data-quick-close>Отмена</button></p>
                </div>
            </form>
            <?php endif ?>
            <?php foreach ($cols[$s->id] as $d) echo render('Crm::deals/_deal', ['d' => $d]) ?>
        </div>
    </section>
    <?php endforeach ?>
</div>
