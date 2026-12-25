<dialog class="modal small" id="no-contract">
    <form method="dialog">
        <h2>Для договора не хватает</h2>
        <p>Нажмите на строку, и карточка откроет нужное место.</p>
        <div class="reasons"><?php foreach ($missing as [$text, $tab, $field]): ?><?php if ($tab): ?><button type="button" data-goto="<?= esc($field, 'attr') ?>" data-goto-tab="<?= $tab ?>"><?= esc($text) ?></button><?php else: ?><p class="alert"><?= esc($text) ?></p><?php endif ?><?php endforeach ?></div>
        <div class="modal-end"><button type="button" class="btn" data-close>Закрыть</button></div>
    </form>
</dialog>
