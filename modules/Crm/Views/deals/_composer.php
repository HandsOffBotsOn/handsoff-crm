<?php /** Строка внизу ленты: примечание, задача, ответ клиенту */ ?>
<div class="composer" data-composer>
    <div class="modes-row"><?php if ($chat): ?><button class="on" data-mode="chat">Чат</button><?php endif ?><button class="<?= $chat ? '' : 'on' ?>" data-mode="note">Примечание</button><button data-mode="mail">Письмо</button><button data-mode="task">Поставить задачу</button></div>
    <?php if ($chat): ?><form data-ajax data-mode-form="chat" action="/app/chats/<?= $chat->id ?>/send"><textarea name="message" rows="1" placeholder="Ответить в Telegram: <?= esc($chat->name) ?>"></textarea><?php if ($chat->waiting): ?><em class="wait">Ждёт ответа</em><?php endif ?><button class="btn main">Отправить</button></form><?php endif ?>
    <form data-ajax data-mode-form="note" action="<?= $save ?>/note" <?= $chat ? 'hidden' : '' ?>><textarea name="text" rows="1" placeholder="Примечание для своих" data-grow></textarea><button class="btn main">Добавить</button></form>
    <form data-ajax data-mode-form="mail" action="/app/deals/<?= $deal->id ?>/mail" hidden class="mail-form"><p><span class="dim">Кому: <?= esc($contact->email ?? 'почта не указана') ?></span><select data-template><option value="">Шаблон</option><?php foreach (crm('templates')->map() as $t): ?><option data-subject="<?= esc($t->subject) ?>" data-body="<?= esc($t->body) ?>"><?= esc($t->name) ?></option><?php endforeach ?></select></p><input name="subject" placeholder="Тема"><textarea name="body" rows="3" placeholder="Текст письма"></textarea><button class="btn main">Отправить письмо</button></form>
    <form data-ajax data-mode-form="task" action="<?= $save ?>/task" hidden class="task-form">
        <input name="task" placeholder="Что сделать" autocomplete="off"><select name="type"><?php foreach (\Modules\Crm\Controllers\Tasks::TYPES as $t): ?><option><?= $t ?></option><?php endforeach ?></select>
        <input type="date" name="due_at" value="<?= date('Y-m-d') ?>"><input type="time" name="time">
        <select name="responsible"><?php foreach ($staff as $s): ?><option value="<?= $s->id ?>" <?= $s->id == $deal->user_id ? 'selected' : '' ?>><?= esc($s->name) ?></option><?php endforeach ?></select><button class="btn main">Сохранить</button>
    </form>
</div>
