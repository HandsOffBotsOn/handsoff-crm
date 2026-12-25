<?php
$mid   = '<div class="tabs-line"><a class="' . ($tab === 'letters' ? 'on' : '') . '" href="/app/mail">Письма</a><a class="' . ($tab === 'templates' ? 'on' : '') . '" href="/app/mail?tab=templates">Шаблоны</a></div>';
$total = $tab === 'letters' ? crm_plural(count($rows), 'письмо', 'письма', 'писем') : '';
$right = $tab === 'templates' && $boss ? '<button class="btn main" data-open="new-template">' . crm_icon('plus') . 'Новый шаблон</button>' : '';
$stat  = ['queued' => ['Отправляется', '#5aa9e6'], 'sent' => ['Отправлено', '#5cb270'], 'error' => ['Ошибка', '#d2433b']];
echo render('Crm::top', compact('mid', 'total', 'right') + get_defined_vars()) ?>
<?php if ($tab === 'letters'): ?>
<div class="chats <?= $open ? 'has' : '' ?>">
    <div class="dialogs"><?php foreach ($rows as $r): ?><a href="/app/mail?id=<?= $r->id ?>" class="<?= $open && $open->id == $r->id ? 'on' : '' ?>"><span class="ev-ic"><?= crm_icon($r->dir === 'in' ? 'down' : 'up') ?></span><span class="dlg"><span class="dlg-top"><b><?= esc($r->subject) ?></b><time><?= crm_date($r->created_at) ?></time></span><span class="dlg-text"><?= $r->dir === 'in' ? 'От: ' : 'Кому: ' ?><?= esc($r->email) ?></span><span class="dlg-foot"><span class="stage" style="--c:<?= $stat[$r->status][1] ?>"><?= $stat[$r->status][0] ?></span></span></span></a><?php endforeach ?>
        <?php if (! $rows): ?><p class="nothing"><?= $q ? 'Ничего не нашлось' : 'Писем пока нет. Их отправляют из карточки сделки или правила Digital воронки.' ?></p><?php endif ?></div>
    <?php if ($open): ?><section class="talk letter"><header><a href="/app/mail" class="back"><?= crm_icon('back') ?></a><b><?= esc($open->subject) ?></b></header><div class="feed-scroll"><p class="dim">Кому: <?= esc($open->email) ?>, <?= crm_date($open->created_at) ?>, от <?= esc($open->user_id ? ($staff[$open->user_id]->name ?? '') : 'правила Digital воронки') ?></p>
        <?php if ($open->status === 'error'): ?><p class="alert">Не отправлено: <?= esc($open->error) ?> <button class="link" data-post="/app/mail/<?= $open->id ?>/again">Отправить ещё раз</button></p><?php endif ?>
        <div class="letter-body"><?= nl2br(esc($open->body)) ?></div><?php if ($open->deal): ?><p><a class="btn" href="/app/deals/<?= $open->deal_id ?>">Открыть сделку: <?= esc($open->deal) ?></a></p><?php endif ?></div></section>
    <?php else: ?><div class="blank"><div class="blank-mark"><?= crm_icon('mail') ?></div><h2><?= $ready ? 'Почта подключена' : 'Почта ждёт ключ' ?></h2><p><?= $ready ? 'Письма уходят через Resend и остаются в ленте сделки.' : 'Ключ Resend берётся из переменной окружения RESEND_API_KEY.' ?></p></div><?php endif ?>
</div>
<?php else: ?>
<div class="sheet pad templates"><p class="dim">Подстановки: {сделка} {компания} {контакт} {сумма} {менеджер} {этап}</p>
    <?php foreach ($templates as $t): ?><form data-ajax action="/app/mail/templates/<?= $t->id ?>" class="tpl"><input name="name" value="<?= esc($t->name) ?>"><input name="subject" value="<?= esc($t->subject) ?>"><textarea name="body" rows="6"><?= esc($t->body) ?></textarea><?php if ($boss): ?><p><button class="btn small main">Сохранить</button> <button type="button" class="btn small" data-post="/app/mail/templates/<?= $t->id ?>/delete" data-ask="Удалить шаблон?">Удалить</button></p><?php endif ?></form><?php endforeach ?>
</div>
<dialog class="modal" id="new-template"><form data-ajax action="/app/mail/templates"><h2>Новый шаблон</h2><label class="row">Название<input name="name" required></label><label class="row">Тема<input name="subject" required></label><label class="row">Текст<textarea name="body" rows="7" required></textarea></label><div class="modal-end"><button class="btn main">Сохранить</button><button type="button" class="btn" data-close>Отмена</button></div></form></dialog>
<?php endif ?>
