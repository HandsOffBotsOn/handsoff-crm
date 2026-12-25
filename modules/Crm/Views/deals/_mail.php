<?php $m = $e->mail ?? null; ?>
<details class="msg mailing"><summary><b>Письмо: <?= esc($e->text) ?></b><small><?= $m ? esc($m->email) . ' · ' . ['queued' => 'отправляется', 'sent' => 'отправлено', 'error' => '<span class="red">не отправлено: ' . esc($m->error) . '</span>'][$m->status] : '' ?></small></summary><?php if ($m): ?><p><?= nl2br(esc($m->body)) ?></p><?php endif ?></details>
<?php if ($m && $m->status === 'error'): ?><button class="link" data-post="/app/mail/<?= $m->id ?>/again">Отправить ещё раз</button><?php endif ?>
