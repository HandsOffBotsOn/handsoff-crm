<?php
$c     = $what === 'contacts';
$total = $c ? crm_plural(count($rows), 'контакт', 'контакта', 'контактов') : crm_plural(count($rows), 'компания', 'компании', 'компаний');
$right = '<button class="btn main" data-open="new-row">' . crm_icon('plus') . ($c ? 'Новый контакт' : 'Новая компания') . '</button>';
echo render('Crm::top', compact('total', 'right') + get_defined_vars()) ?>
<div class="sheet"><div class="scroll"><table class="grid">
    <thead><tr><?php foreach ($c ? ['Контакт', 'Компания', 'Должность', 'Телефон', 'Почта'] : ['Компания', 'Сфера', 'Город'] as $h): ?><th><?= $h ?></th><?php endforeach ?><th class="num">Сделок</th><th class="num">В работе</th><th class="num">Оплачено</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr>
        <td><a class="name with-face" href="/app/<?= $what ?>/<?= $r->id ?>"><?= $c ? crm_face($r->name) : '<span class="face sq" style="background:' . crm_tint($r->name) . '">' . esc(crm_initials($r->name)) . '</span>' ?><?= esc($r->name) ?></a></td>
        <?php if ($c): ?><td><?= $r->company ? '<a href="/app/companies/' . $r->company_id . '">' . esc($r->company) . '</a>' : '' ?></td><td class="dim"><?= esc($r->position) ?></td><td><a href="tel:<?= esc(preg_replace('/[^\d+]/', '', (string) $r->phone)) ?>"><?= esc($r->phone) ?></a></td><td><a href="mailto:<?= esc($r->email) ?>"><?= esc($r->email) ?></a></td>
        <?php else: ?><td class="dim"><?= esc($r->sphere) ?></td><td class="dim"><?= esc($r->city) ?></td><?php endif ?>
        <td class="num"><?= $r->sum->n ?></td><td class="num"><?= $r->sum->work ? crm_money($r->sum->work) : '<span class="dim">0</span>' ?></td><td class="num"><?= $r->sum->paid ? crm_money($r->sum->paid) : '<span class="dim">0</span>' ?></td>
    </tr><?php endforeach ?>
    <?php if (! $rows): ?><tr><td colspan="8" class="nothing"><?= $q ? 'Ничего не нашлось' : 'Пока пусто' ?></td></tr><?php endif ?></tbody>
</table></div></div>
<dialog class="modal" id="new-row"><form data-ajax action="/app/<?= $what ?>/create"><h2><?= $c ? 'Новый контакт' : 'Новая компания' ?></h2>
    <label class="row"><?= $c ? 'Имя' : 'Название' ?><input name="name" required></label>
    <?php if ($c): ?><label class="row">Компания<input name="company"></label><label class="row">Должность<input name="position"></label><?php else: ?><label class="row">Сфера<input name="sphere"></label><label class="row">Город<input name="city"></label><?php endif ?>
    <label class="row">Телефон<input name="phone" inputmode="tel"></label><label class="row">Почта<input name="email" type="email"></label>
    <div class="modal-end"><button class="btn main">Сохранить</button><button type="button" class="btn" data-close>Отмена</button></div></form></dialog>
