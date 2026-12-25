<?= render('Crm::top', get_defined_vars()) ?>
<div class="blank">
    <div class="blank-mark"><?= crm_icon('close') ?></div>
    <h2>Нет доступа</h2>
    <p>Эта запись принадлежит другому менеджеру. Попросите руководителя передать её вам.</p>
    <a class="btn" href="/app/deals">К своим сделкам</a>
</div>
