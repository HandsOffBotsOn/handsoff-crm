<?php
$tabs = ['' => 'Открытые', 'waiting' => 'Ждут ответа', 'starred' => 'Избранные', 'closed' => 'Закрытые'];
$mid  = '<div class="tabs-line">' . implode('', array_map(fn ($k, $n) => '<a class="' . (($f['show'] ?? '') === $k ? 'on' : '') . '" href="/app/chats' . ($k ? '?show=' . $k : '') . '">' . $n . '</a>', array_keys($tabs), $tabs)) . '</div>';
$total = crm_plural(count($list), 'диалог', 'диалога', 'диалогов');
echo render('Crm::top', compact('mid', 'total') + get_defined_vars()) ?>
<div class="chats <?= $chat ? 'has' : '' ?>">
    <div class="dialogs">
        <?php foreach ($list as $c): ?>
        <a href="/app/chats/<?= $c->id ?><?= $f ? '?' . esc(http_build_query($f)) : '' ?>" class="<?= $chat && $chat->id == $c->id ? 'on' : '' ?>">
            <?= crm_face($c->contact ?: $c->name, 'big') ?>
            <span class="dlg"><span class="dlg-top"><b><?= esc($c->contact ?: $c->name) ?></b><time><?= crm_date($c->last_at) ?></time></span><span class="dlg-text"><?= esc($c->last_text) ?></span>
                <span class="dlg-foot"><?php if ($c->waiting): ?><em class="wait">Ждёт ответа</em><?php endif ?><?php if ($c->request_id): ?><em>Неразобранное</em><?php elseif ($c->stage_id): ?><span class="stage" style="--c:<?= $stages[$c->stage_id]->color ?>"><?= esc($stages[$c->stage_id]->name) ?></span><?php endif ?></span></span>
        </a>
        <?php endforeach ?>
        <?php if (! $list): ?><p class="nothing"><?= $f ? 'Здесь пусто' : ($ready ? 'Диалогов пока нет. Напишите боту студии, и разговор появится здесь.' : 'Бот не подключён') ?></p><?php endif ?>
    </div>
    <?php if ($chat): ?>
    <section class="talk">
        <header><a href="/app/chats" class="back"><?= crm_icon('back') ?></a><b><?= esc($chat->contact ?: $chat->name) ?></b><span class="dim">Telegram<?= $chat->username ? ', @' . esc($chat->username) : '' ?></span>
            <button class="ghost <?= $chat->starred ? 'on' : '' ?>" data-post="/app/chats/<?= $chat->id ?>/star" title="Избранное"><?= crm_icon('star') ?></button><button class="btn small" data-post="/app/chats/<?= $chat->id ?>/close"><?= $chat->closed ? 'Открыть снова' : 'Закрыть диалог' ?></button></header>
        <div class="events msgs" data-feed><?php $day = ''; foreach ($messages as $m): if ($day !== $d = crm_date(substr($m->created_at, 0, 10), false)): $day = $d; ?><p class="day"><span><?= $d ?></span></p><?php endif; echo render('Crm::chats/_bubble', ['m' => $m, 'staff' => $staff]); endforeach ?></div>
        <form data-ajax data-composer class="answer" action="/app/chats/<?= $chat->id ?>/send"><textarea name="message" rows="1" placeholder="Ответить клиенту"></textarea><button class="btn main">Отправить</button></form>
    </section>
    <aside class="talk-deal">
        <?php if ($chat->deal_id): ?>
        <h3>Сделка</h3><p class="td-title"><a href="/app/deals/<?= $chat->deal_id ?>"><?= esc($chat->deal) ?></a></p><p class="td-sum"><?= $chat->budget ? crm_money($chat->budget) : 'Без суммы' ?></p>
        <label class="row">Этап<select name="stage" data-stage-select="/app/deals/<?= $chat->deal_id ?>/move"><?php foreach ($stages as $s): ?><option value="<?= $s->id ?>" data-kind="<?= $s->kind ?>" <?= $s->id == $chat->stage_id ? 'selected' : '' ?>><?= esc($s->name) ?></option><?php endforeach ?></select></label>
        <dl><dt>Ответственный</dt><dd><?= esc($staff[$chat->owner]->name ?? 'Не назначен') ?></dd><?php if ($chat->company): ?><dt>Компания</dt><dd><?= esc($chat->company) ?></dd><?php endif ?></dl>
        <a class="btn wide" href="/app/deals/<?= $chat->deal_id ?>">Открыть сделку</a>
        <?php elseif ($chat->request_id): ?>
        <h3>Неразобранное</h3><p class="dim">Обращение ещё никто не принял. Примите его, и диалог станет сделкой.</p><p class="req-act"><button class="btn main" data-post="/app/requests/<?= $chat->request_id ?>/accept">Принять</button><button class="btn" data-post="/app/requests/<?= $chat->request_id ?>/decline">Отклонить</button></p>
        <?php else: ?><h3>Сделки нет</h3><p class="dim">Обращение отклонено. Следующее сообщение снова попадёт в Неразобранное.</p><?php endif ?>
    </aside>
    <?= render('Crm::deals/_reason', ['reasons' => crm('reasons')->map([], 'sort')]) ?>
    <?php else: ?><div class="blank"><div class="blank-mark"><?= crm_icon('chats') ?></div><h2>Выберите диалог</h2><p>Слева все, кто писал студии. Кто ждёт ответа, отмечен.</p></div><?php endif ?>
</div>
