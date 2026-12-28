<?php
$stage = $stages[$deal->stage_id];
if (class_exists(\Modules\Amo\Services\Bridge::class)) {
    $stages = \Modules\Amo\Services\Bridge::stages($stages, \Modules\Amo\Services\Bridge::pipeline($stage->id));
    $staff += array_intersect_key(\Modules\Amo\Services\Bridge::owners(), [$deal->user_id => true]);
}
$save  = "/app/deals/$deal->id";
$tab   = 'main';
$first = strtotime($deal->created_at);
$days  = max(0, (int) floor((time() - strtotime($deal->stage_at ?? $deal->created_at)) / 86400));
$field = function ($label, $html, $cls = '') { return '<label class="f ' . $cls . '"><span>' . $label . '</span>' . $html . '</label>'; };
$input = fn ($url, $name, $val, $attr = '') => '<input data-save="' . $url . '" name="' . $name . '" value="' . esc($val ?? '') . '" placeholder="..." ' . $attr . '>';
?>
<div class="card">
    <aside class="card-left">
        <div class="card-head" style="--c:<?= $stage->color ?>">
            <p class="card-top"><a href="/app/deals" class="back"><?= crm_icon('back') ?>Сделки</a><span>№ <?= $deal->id ?></span>
                <button class="doc-btn" <?= $missing ? 'data-open="no-contract"' : 'data-post="' . $save . '/contract"' ?>><?= crm_icon('note') ?>Договор<?= $contract ? ' ' . $contract->number : '' ?></button>
                <?php if (\Modules\Crm\Services\Access::can('remove')): ?><button class="ghost" data-post="<?= $save ?>/delete" data-ask="Удалить сделку вместе с лентой?" title="Удалить сделку"><?= crm_icon('trash') ?></button><?php endif ?></p>
            <textarea class="card-title" name="title" rows="1" data-save="<?= $save ?>/field"><?= esc($deal->title) ?></textarea>
            <div class="tags" data-tags="<?= $save ?>/tags">
                <?php foreach ($tags as $t): ?><i class="tag" style="background:<?= $t->color ?>" data-tag="<?= esc($t->name) ?>"><?= esc($t->name) ?><button title="Убрать тег">×</button></i><?php endforeach ?>
                <input placeholder="+ тег" list="tags-list" aria-label="Новый тег"><datalist id="tags-list"><?php foreach ($allTags as $t): ?><option value="<?= esc($t->name) ?>"><?php endforeach ?></datalist>
            </div>
            <div class="stagebar">
                <?php $on = true; foreach ($stages as $s): if ($s->kind === 'lost') continue; ?><i style="--c:<?= $s->color ?>" class="<?= $stage->kind !== 'lost' && $s->sort <= $stage->sort ? 'on' : '' ?>"></i><?php endforeach ?>
            </div>
            <label class="stagepick"><select name="stage" data-stage-select="<?= $save ?>/move"><?php foreach ($stages as $s): ?><option value="<?= $s->id ?>" data-kind="<?= $s->kind ?>" <?= $s->id == $stage->id ? 'selected' : '' ?>><?= esc($s->name) ?></option><?php endforeach ?></select><em><?= $days ? crm_plural($days, 'день', 'дня', 'дней') : 'сегодня' ?></em></label>
        </div>
        <div class="tabs" data-tabs><button class="on" data-tab="main">Основное</button><button data-tab="services">Услуги<?= $rows ? ' ' . count($rows) : '' ?></button><button data-tab="stats">Статистика</button></div>

        <div class="card-body" data-pane="main">
            <?= $field('Ответственный', '<select data-save="' . $save . '/field" name="responsible" ' . (\Modules\Crm\Services\Access::can('assign') ? '' : 'disabled') . '>' . implode('', array_map(fn ($s) => '<option value="' . $s->id . '"' . ($s->id == $deal->user_id ? ' selected' : '') . '>' . esc($s->name) . '</option>', $staff)) . '</select>') ?>
            <?= $field('Бюджет', $input("$save/field", 'budget', $deal->budget ? crm_money($deal->budget) : '', 'inputmode="numeric" data-money') . ($deal->budget_manual ? '<em class="hint">задан вручную</em>' : ($rows ? '<em class="hint">из услуг</em>' : ''))) ?>
            <?= $field('Источник', $input("$save/field", 'source', $deal->source)) ?>
            <?php if ($deal->reason_id): ?><?= $field('Причина отказа', '<b>' . esc($reasons[$deal->reason_id]->name ?? '') . '</b>') ?><?php endif ?>
            <?php foreach ($groups as $g => $fs): ?>
                <h3><?= esc($g) ?></h3>
                <?php foreach ($fs as $x):
                    $n = 'f' . $x->id;
                    echo $field(esc($x->name), match ($x->type) {
                        'date'  => '<input type="date" data-save="' . $save . '/field" name="' . $n . '" value="' . esc($x->value) . '" class="' . ($x->value ? '' : 'empty') . '">',
                        'flag'  => '<input type="checkbox" data-save="' . $save . '/field" name="' . $n . '" value="1" ' . ($x->value ? 'checked' : '') . '>',
                        'list'  => '<select data-save="' . $save . '/field" name="' . $n . '"><option value=""></option>' . implode('', array_map(fn ($o) => '<option' . ($o === $x->value ? ' selected' : '') . '>' . esc($o) . '</option>', array_filter(array_map('trim', explode("\n", (string) $x->options))))) . '</select>',
                        'link'  => $input("$save/field", $n, $x->value, 'inputmode="url"') . ($x->value ? '<a class="hint" target="_blank" rel="noopener" href="' . esc(preg_match('~^https?://~', $x->value) ? $x->value : 'https://' . $x->value) . '">открыть</a>' : ''),
                        default => $input("$save/field", $n, $x->value, $x->type === 'number' ? 'inputmode="numeric"' : ''),
                    }, $x->required_stage_id && ! $x->value ? 'need' : '');
                endforeach ?>
            <?php endforeach ?>

            <div class="person">
                <?php if ($contact): ?>
                <p class="person-head"><?= crm_face($contact->name) ?><a href="/app/contacts/<?= $contact->id ?>"><?= esc($contact->name) ?></a></p>
                <?= $field('Телефон', $input("$save/contact", 'phone', $contact->phone, 'inputmode="tel"') . ($contact->phone ? '<a class="hint" href="tel:' . esc(preg_replace('/[^\d+]/', '', $contact->phone)) . '">позвонить</a>' : '')) ?>
                <?= $field('Почта', $input("$save/contact", 'email', $contact->email, 'inputmode="email"')) ?>
                <?= $field('Должность', $input("$save/contact", 'position', $contact->position)) ?>
                <?php else: ?>
                <p class="person-add"><?= crm_icon('user') ?><input data-save="<?= $save ?>/contact" name="attach" placeholder="Добавить контакт"></p>
                <?php endif ?>
            </div>
            <div class="person">
                <?php if ($company): ?>
                <p class="person-head"><span class="face sq" style="background:<?= crm_tint($company->name) ?>"><?= esc(crm_initials($company->name)) ?></span><a href="/app/companies/<?= $company->id ?>"><?= esc($company->name) ?></a><?php if ($other): ?><a class="hint" href="/app/deals?view=list&amp;company=<?= $company->id ?>">ещё <?= crm_plural($other, 'сделка', 'сделки', 'сделок') ?></a><?php endif ?></p>
                <?= $field('Сфера', $input("$save/company", 'sphere', $company->sphere)) ?>
                <?= $field('Город', $input("$save/company", 'city', $company->city)) ?>
                <?php else: ?>
                <p class="person-add"><?= crm_icon('companies') ?><input data-save="<?= $save ?>/company" name="attach" placeholder="Добавить компанию"></p>
                <?php endif ?>
            </div>
        </div>

        <div class="card-body" data-pane="services" hidden>
            <?php foreach ($rows as $r): ?>
            <div class="srv"><span><b><?= esc($r->name) ?></b><em><?= esc($r->category) ?> · <?= crm_money($r->price) ?></em></span>
                <input type="number" min="1" value="<?= $r->qty ?>" data-save="<?= $save ?>/qty/<?= $r->id ?>" name="qty" aria-label="Количество"><strong><?= crm_money($r->qty * $r->price) ?></strong><button class="ghost" data-post="<?= $save ?>/qty/<?= $r->id ?>" data-value="0" title="Убрать услугу"><?= crm_icon('close') ?></button></div>
            <?php endforeach ?>
            <div class="srv-sum"><span>Итого</span><strong><?= crm_money(array_sum(array_map(fn ($r) => $r->qty * $r->price, $rows))) ?></strong></div>
            <?php if ($deal->budget_manual): ?><p class="hint-box">Бюджет <?= crm_money($deal->budget) ?> задан вручную, услуги его не меняют. <button class="link" data-post="<?= $save ?>/field" data-name="budget" data-value="">Считать из услуг</button></p><?php endif ?>
            <button class="btn wide" data-toggle="add-service"><?= crm_icon('plus') ?>Добавить услугу</button>
            <div id="add-service" hidden><select name="service" data-pick="<?= $save ?>/service"><option value="">Выберите услугу</option><?php foreach ($services as $s): ?><option value="<?= $s->id ?>" data-label="<?= esc($s->name) ?>"><?= esc($s->name) ?>, <?= crm_money($s->price) ?></option><?php endforeach ?></select></div>
        </div>

        <div class="card-body stats" data-pane="stats" hidden>
            <?= $field('Создана', '<b>' . crm_date($deal->created_at) . '</b>') ?>
            <?= $field('Возраст сделки', '<b>' . crm_plural(max(0, (int) floor((strtotime($deal->closed_at ?? 'now') - $first) / 86400)), 'день', 'дня', 'дней') . '</b>') ?>
            <?= $field('На этапе', '<b>' . crm_plural($days, 'день', 'дня', 'дней') . '</b>') ?>
            <?= $field('Переходов', '<b>' . count(array_filter($events, fn ($e) => $e->type === 'stage')) . '</b>') ?>
            <?= $field('Сообщений', '<b>' . count(array_filter($events, fn ($e) => $e->type === 'message')) . '</b>') ?>
        </div>
        <?php if (class_exists(\Modules\Amo\Services\Bridge::class)) echo \Modules\Amo\Services\Bridge::details('leads', $deal); ?>
    </aside>

    <section class="feed">
        <header class="feed-head"><div class="feed-types" data-feed-filter><button class="on" data-type="">Все события</button><?php foreach (['note' => 'Примечания', 'message' => 'Сообщения', 'mail' => 'Письма', 'task' => 'Задачи', 'stage' => 'Этапы'] as $k => $n): ?><button data-type="<?= $k ?>"><?= $n ?></button><?php endforeach ?></div></header>
        <ol class="events" data-feed>
            <?php $day = ''; foreach ($events as $e): if ($day !== $d = crm_date(substr($e->created_at, 0, 10), false)): $day = $d; ?><li class="day"><span><?= $d ?></span></li><?php endif; echo render('Crm::deals/_event', ['e' => $e, 'staff' => $staff]); endforeach ?>
        </ol>
        <div class="feed-foot">
            <?php foreach ($tasks as $t): $late = $t->due_at < date('Y-m-d H:i:s'); ?>
            <div class="todo-row <?= $late ? 'late' : '' ?>"><?= crm_icon('tasks') ?><span><b><?= crm_date($t->due_at) ?></b> для <?= esc($staff[$t->user_id]->name ?? '') ?><br><?= esc($t->type) ?>: <?= esc($t->text) ?></span>
                <form data-ajax action="/app/tasks/<?= $t->id ?>/done"><input name="result" placeholder="Результат"><button class="btn small">Выполнить</button></form></div>
            <?php endforeach ?>
            <?= render('Crm::deals/_composer', get_defined_vars()) ?>
        </div>
    </section>
</div>
<?php if ($missing): ?><?= render('Crm::deals/_missing', ['missing' => $missing]) ?><?php endif ?>
<?= render('Crm::deals/_reason', ['reasons' => $reasons]) ?>
