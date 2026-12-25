<?php
$right = '<a class="btn" href="/app/deals/export">' . crm_icon('down') . 'Экспорт</a>';
echo render('Crm::top', compact('right') + get_defined_vars()) ?>
<div class="sheet pad import">
<?php if ($error): ?><p class="alert"><?= esc($error) ?></p><?php endif ?>
<?php if ($done): ?>
    <div class="done"><h2>Загружено: <?= crm_plural($done['made'], 'сделка', 'сделки', 'сделок') ?></h2>
        <ul><li><b><?= $done['companies'] ?></b>новых компаний</li><li><b><?= $done['contacts'] ?></b>новых контактов</li><li><b><?= $done['same'] ?></b>уже были в CRM</li></ul>
        <p><a class="btn main" href="/app/deals">Открыть воронку</a> <a class="btn" href="/app/import">Загрузить ещё</a></p></div>
<?php elseif ($step === 'file'): ?>
    <form class="drop-file" method="post" action="/app/import/file" enctype="multipart/form-data"><?= crm_icon('up') ?><h2>Таблица с клиентами и сделками</h2><p>Файл xlsx, первая строка с названиями столбцов. Перед загрузкой покажем, что получится.</p><label class="btn main">Выбрать файл<input type="file" name="file" accept=".xlsx" data-submit></label></form>
<?php else: ?>
    <div class="import-head"><div><h2><?= esc($name) ?></h2><p>В таблице <?= crm_plural($plan['rows'], 'сделка', 'сделки', 'сделок') ?> на <?= crm_money($plan['sum']) ?></p></div>
        <ul><li><b><?= $plan['new'] ?></b>новых сделок</li><li><b><?= $plan['companies'] ?></b>новых компаний</li><li><b><?= $plan['old'] ?></b>уже в CRM</li></ul>
        <form method="post" action="/app/import/load"><input type="hidden" name="f" value="<?= esc($token) ?>"><?php foreach ($map as $i => $v): ?><input type="hidden" name="m[<?= $i ?>]" value="<?= esc($v) ?>"><?php endforeach ?><button class="btn main" <?= $error ? 'disabled' : '' ?>>Загрузить</button> <a class="btn" href="/app/import">Другой файл</a></form></div>
    <form method="get" class="scroll map"><input type="hidden" name="f" value="<?= esc($token) ?>"><table class="grid"><thead><tr><?php foreach ($sheet[0] as $i => $h): ?><th><?= esc($h) ?><select name="m[<?= $i ?>]" data-submit><option value="">Не загружать</option><?php foreach (\Modules\Crm\Services\Importer::FIELDS as $k => [$label]): ?><option value="<?= $k ?>" <?= ($map[$i] ?? '') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></th><?php endforeach ?></tr></thead>
        <tbody><?php foreach (array_slice($sheet, 1, 60) as $row): ?><tr><?php foreach (array_keys($sheet[0]) as $i): $v = $row[$i] ?? ''; $k = $map[$i] ?? ''; ?><td class="<?= $k === 'budget' ? 'num' : '' ?>"><?= in_array($k, ['created', 'closed'], true) && $v !== '' ? date('d.m.Y', strtotime(\Modules\Crm\Services\Sheet::date($v))) : ($k === 'budget' ? crm_money($v) : esc($v)) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody></table></form>
<?php endif ?>
</div>
