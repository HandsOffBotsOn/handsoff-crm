<?php
$right = $boss ? '<button class="btn main" data-open="new-service">' . crm_icon('plus') . 'Новая услуга</button>' : '';
$total = crm_plural(count($rows), 'услуга', 'услуги', 'услуг');
$mid   = '<div class="tabs-line"><a class="on" href="/app/lists">Услуги</a></div>';
$cell  = fn ($r, $n, $v, $a = '') => $boss ? '<input class="cell" data-save="/app/lists/' . $r->id . '/save" name="' . $n . '" value="' . esc($v) . '" ' . $a . '>' : esc($v);
echo render('Crm::top', compact('mid', 'total', 'right') + get_defined_vars()) ?>
<div class="sheet"><div class="scroll"><table class="grid">
    <thead><tr><th>Услуга</th><th>Категория</th><th>Описание</th><th class="num">Цена</th><th class="num">В сделках</th><th class="num">На сумму</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $r): $u = $used[$r->id] ?? null; ?><tr><td class="strong"><?= $cell($r, 'title', $r->name) ?></td><td><?= $cell($r, 'category', $r->category) ?></td><td><?= $cell($r, 'note', $r->note) ?></td><td class="num"><?= $cell($r, 'price', crm_money($r->price), 'data-money') ?></td><td class="num"><?= $u->n ?? 0 ?></td><td class="num"><?= crm_money($u->total ?? 0) ?></td><td class="num"><?php if ($boss && ! $u): ?><button class="ghost" data-post="/app/lists/<?= $r->id ?>/delete" title="Удалить"><?= crm_icon('trash') ?></button><?php endif ?></td></tr><?php endforeach ?></tbody>
</table></div></div>
<dialog class="modal" id="new-service"><form data-ajax action="/app/lists/create"><h2>Новая услуга</h2>
    <label class="row">Название<input name="name" required></label><label class="row">Категория<input name="category" placeholder="Фото, Видео, Выезд"></label><label class="row">Цена, ₽<input name="price" inputmode="numeric"></label><label class="row">Описание<input name="note"></label>
    <div class="modal-end"><button class="btn main">Сохранить</button><button type="button" class="btn" data-close>Отмена</button></div></form></dialog>
