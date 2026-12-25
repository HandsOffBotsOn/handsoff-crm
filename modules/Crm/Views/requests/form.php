<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($form->title) ?> | <?= esc(crm_brand()) ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/crm/logo.svg">
    <link rel="stylesheet" href="/assets/crm/form.css?v=<?= filemtime(FCPATH . 'assets/crm/form.css') ?>">
</head>
<body>
<main>
    <aside><p class="mark"><img src="/assets/crm/logo.svg" width="34" height="34" alt=""><?= esc(crm_brand()) ?></p><h2>Наши услуги</h2>
        <ul><?php foreach ($services as $s): ?><li><span><?= esc($s->name) ?></span><b><?= crm_money($s->price) ?></b></li><?php endforeach ?></ul></aside>
    <section>
    <?php if ($sent): ?>
        <div class="sent"><h1>Заявка отправлена</h1><p><?= esc($form->thanks) ?></p></div>
    <?php else: ?>
        <h1><?= esc($form->title) ?></h1><p class="note"><?= esc($form->note) ?></p>
        <form method="post" novalidate>
            <?php foreach ($form->fields as [$name, $need]): $v = $in[$name] ?? ''; $label = \Modules\Crm\Services\Requests::FIELDS[$name] ?? $name; ?>
            <label class="<?= isset($errors[$name]) ? 'bad' : '' ?>"><span><?= $label ?><?= $need ? '' : ' <i>необязательно</i>' ?></span>
                <?php if ($name === 'comment'): ?><textarea name="comment" rows="3"><?= esc($v) ?></textarea>
                <?php elseif ($name === 'service'): ?><select name="service"><option value="">Пока не знаю</option><?php foreach ($services as $s): ?><option <?= $v === $s->name ? 'selected' : '' ?>><?= esc($s->name) ?></option><?php endforeach ?></select>
                <?php else: ?><input name="<?= $name ?>" value="<?= esc($v) ?>" <?= ['phone' => 'type="tel" autocomplete="tel" placeholder="+7"', 'email' => 'type="email" autocomplete="email"', 'contact' => 'autocomplete="name"', 'company' => 'autocomplete="organization"'][$name] ?? '' ?>><?php endif ?>
                <?php if (isset($errors[$name])): ?><em><?= $errors[$name] ?></em><?php endif ?></label>
            <?php endforeach ?>
            <button><?= esc($form->button) ?></button>
        </form>
    <?php endif ?>
    </section>
</main>
</body>
</html>
