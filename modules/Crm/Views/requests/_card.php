<article class="req">
    <p class="req-src"><?= crm_icon($r->source === 'telegram' ? 'chats' : 'desktop') ?><?= \Modules\Crm\Services\Requests::SOURCES[$r->source] ?><time><?= crm_date($r->created_at) ?></time></p>
    <b><?= esc($r->company ?: $r->contact) ?></b>
    <p><?= esc(implode(', ', array_filter([$r->company ? $r->contact : null, $r->phone]))) ?></p>
    <?php if ($r->comment): ?><p class="req-text"><?= esc($r->comment) ?></p><?php endif ?>
    <p class="req-act"><button class="btn small main" data-post="/app/requests/<?= $r->id ?>/accept">Принять</button><button class="btn small" data-post="/app/requests/<?= $r->id ?>/decline">Отклонить</button></p>
</article>
