<?php
/** Форма действия. $s - этап, $r - правило или null */
use Modules\Crm\Services\Digital;
$d = $r->data ?? [];
$a = $r->action ?? 'task';
$o = function ($rows, $cur, $empty = null) { $h = $empty === null ? '' : '<option value="">' . $empty . '</option>'; foreach ($rows as $k => $v) $h .= '<option value="' . esc($k) . '"' . ((string) $cur === (string) $k ? ' selected' : '') . '>' . esc($v) . '</option>'; return $h; };
$delay = (int) ($r->delay ?? 0);
$unit  = $delay && $delay % 1440 === 0 ? 1440 : ($delay && $delay % 60 === 0 ? 60 : 1);
$names = fn ($rows) => array_map(fn ($x) => $x->name, $rows);
?>
<form data-ajax class="rule-form" action="/app/digital/save<?= $r ? '/' . $r->id : '' ?>" <?= $r ? 'hidden' : '' ?>>
    <input type="hidden" name="stage" value="<?= $s->id ?>">
    <label>Что сделать<select name="action" data-rule-action><?= $o(Digital::ACTIONS, $a) ?></select></label>
    <label>Когда<select name="when"><?= $o(Digital::MOMENTS, $r->moment ?? 'enter') ?></select></label>
    <label>Через<span class="two"><input name="delay" inputmode="numeric" value="<?= $delay ? $delay / $unit : 0 ?>"><select name="unit"><?= $o([1 => 'мин', 60 => 'ч', 1440 => 'дн'], $unit) ?></select></span></label>
    <div data-for="task" <?= $a === 'task' ? '' : 'hidden' ?>><label>Задача<input name="text" value="<?= esc($d['text'] ?? '') ?>" placeholder="Что сделать"></label>
        <label>Кому<select name="user"><?= $o($names($staff), $d['user'] ?? '', 'Ответственному') ?></select></label><label>Срок<select name="days"><?= $o([0 => 'В тот же день', 1 => 'На следующий день', 3 => 'Через 3 дня', 7 => 'Через неделю'], $d['days'] ?? 0) ?></select></label></div>
    <div data-for="mail" <?= $a === 'mail' ? '' : 'hidden' ?>><label>Письмо<select name="template"><?= $o($names($templates), $d['template'] ?? '') ?></select></label><label>Кому<select name="to"><?= $o(['boss' => 'Руководителю', 'client' => 'Клиенту'], $d['to'] ?? 'boss') ?></select></label></div>
    <div data-for="stage" <?= $a === 'stage' ? '' : 'hidden' ?>><label>Перевести в<select name="to_stage"><?= $o($names(array_filter($stages, fn ($x) => $x->id != $s->id && $x->kind !== 'lost')), $d['to_stage'] ?? '', 'Выберите этап') ?></select></label></div>
    <div data-for="tag" <?= $a === 'tag' ? '' : 'hidden' ?>><label>Тег<input name="tag" value="<?= esc($d['tag'] ?? '') ?>"></label></div>
    <details <?= array_intersect_key($d, ['if_tag' => 1, 'if_user' => 1, 'if_budget' => 1]) ? 'open' : '' ?>><summary>Условия</summary>
        <label>Тег<select name="if_tag"><?= $o($names($tags), $d['if_tag'] ?? '', 'Любой') ?></select></label><label>Менеджер<select name="if_user"><?= $o($names($staff), $d['if_user'] ?? '', 'Любой') ?></select></label><label>Бюджет от<input name="if_budget" inputmode="numeric" value="<?= esc($d['if_budget'] ?? '') ?>"></label></details>
    <p><button class="btn main small">Сохранить</button><button type="button" class="btn small" data-rule-close>Отмена</button></p>
</form>
