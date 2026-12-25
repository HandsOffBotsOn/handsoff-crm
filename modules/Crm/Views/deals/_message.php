<?php $m = $e->msg ?? null; $in = $e->was === 'in'; ?>
<div class="msg <?= $in ? 'in' : 'out' ?>"><p><?= nl2br(esc($e->text)) ?></p><small><?= $in ? 'Telegram, от клиента' : 'Telegram, ' . (['queued' => 'отправляется', 'sent' => 'доставлено', 'error' => 'не отправлено: ' . esc($m->error ?? '')][$m->status ?? 'sent']) ?></small></div>
