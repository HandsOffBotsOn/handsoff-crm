<?php
$lk = fn ($k) => '/app/deals?' . http_build_query($f + ['view' => 'list', 'sort' => $sort === $k ? '-' . $k : $k]);
$th = fn ($k, $name, $c = '') => '<th class="' . $c . '"><a href="' . esc($lk($k)) . '">' . $name . (ltrim($sort, '-') === $k ? ($sort[0] === '-' ? ' ↓' : ' ↑') : '') . '</a></th>';
echo render('Crm::deals/_bar', get_defined_vars()) ?>
<div class="sheet" data-bulk>
    <div class="bulk" hidden>
        <b data-bulk-count></b>
        <form data-ajax action="/app/deals/bulk"><input type="hidden" name="ids"><input type="hidden" name="do" value="stage"><select name="stage" data-auto><option value="">Сменить этап</option><?php foreach ($stages as $s): if ($s->kind !== 'lost'): ?><option value="<?= $s->id ?>"><?= esc($s->name) ?></option><?php endif; endforeach ?></select></form>
        <?php if ($boss): ?><form data-ajax action="/app/deals/bulk"><input type="hidden" name="ids"><input type="hidden" name="do" value="user"><select name="user" data-auto><option value="">Сменить ответственного</option><?php foreach ($staff as $s): ?><option value="<?= $s->id ?>"><?= esc($s->name) ?></option><?php endforeach ?></select></form><?php endif ?>
        <form data-ajax action="/app/deals/bulk"><input type="hidden" name="ids"><input type="hidden" name="do" value="tag"><input name="tag" placeholder="Добавить тег" list="tags-list"><button class="link">Добавить</button></form>
        <?php if ($boss): ?><form data-ajax action="/app/deals/bulk" data-ask="Удалить выбранные сделки?"><input type="hidden" name="ids"><input type="hidden" name="do" value="delete"><button class="link danger">Удалить</button></form><?php endif ?>
        <datalist id="tags-list"><?php foreach ($tags as $t): ?><option value="<?= esc($t->name) ?>"><?php endforeach ?></datalist>
    </div>
    <div class="scroll"><table class="grid">
        <thead><tr><th class="chk"><input type="checkbox" data-all aria-label="Выбрать все"></th><?= $th('title', 'Сделка') . $th('contact', 'Контакт') . $th('company', 'Компания') . $th('stage_sort', 'Этап') . $th('budget', 'Бюджет', 'num') . $th('user_id', 'Ответственный') . $th('created_at', 'Создана') ?><th>Задача</th><th>Теги</th></tr></thead>
        <tbody>
        <?php foreach ($deals as $d): ?>
        <tr>
            <td class="chk"><input type="checkbox" value="<?= $d->id ?>" aria-label="Выбрать"></td>
            <td><a class="name" href="/app/deals/<?= $d->id ?>"><?= esc($d->title) ?></a></td>
            <td><?= $d->contact ? '<a href="/app/contacts/' . $d->contact_id . '">' . esc($d->contact) . '</a>' : '' ?></td>
            <td><?= $d->company ? '<a href="/app/companies/' . $d->company_id . '">' . esc($d->company) . '</a>' : '' ?></td>
            <td><span class="stage" style="--c:<?= $stages[$d->stage_id]->color ?>"><?= esc($d->stage) ?></span></td>
            <td class="num"><?= crm_money($d->budget) ?></td>
            <td><?= esc($d->user_id ? \Modules\Crm\Services\Access::name($d->user_id) : 'Не назначен') ?></td>
            <td class="dim"><?= crm_date($d->created_at, false) ?></td>
            <td><?php if ($d->kind === 'open'): ?><em class="todo <?= ! $d->task ? 'none' : ($d->late ? 'late' : 'ok') ?>"><?= $d->task ? crm_date($d->task->due_at, false) : 'Нет задач' ?></em><?php elseif ($d->reason): ?><span class="dim"><?= esc($d->reason) ?></span><?php endif ?></td>
            <td><?php foreach ($d->tags as $t): ?><i class="tag" style="background:<?= $t->color ?>"><?= esc($t->name) ?></i> <?php endforeach ?></td>
        </tr>
        <?php endforeach ?>
        <?php if (! $deals): ?><tr><td colspan="10" class="nothing">По этому фильтру сделок нет. <a href="/app/deals?view=list">Показать все</a></td></tr><?php endif ?>
        </tbody>
    </table></div>
</div>
