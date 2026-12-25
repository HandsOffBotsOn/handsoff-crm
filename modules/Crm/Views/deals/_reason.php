<dialog class="modal small" id="reason">
    <form method="dialog">
        <h2>Причина отказа</h2>
        <p>Без причины сделка в Отказ не переходит.</p>
        <div class="reasons"><?php foreach ($reasons as $r): ?><button type="button" data-reason="<?= $r->id ?>"><?= esc($r->name) ?></button><?php endforeach ?></div>
        <div class="modal-end"><button type="button" class="btn" data-close>Отмена</button></div>
    </form>
</dialog>
