<?php
$tabs = ['summary' => 'Сводный отчёт', 'sales' => 'Анализ продаж', 'staff' => 'Отчёт по сотрудникам', 'events' => 'Список событий'];
$keep = http_build_query(array_filter(array_intersect_key($f, ['period' => 1, 'user' => 1]) + (empty($f['period']) ? array_intersect_key($f, ['from' => 1, 'to' => 1]) : [])));
$mid  = '<div class="tabs-line">' . implode('', array_map(fn ($k, $n) => '<a class="' . ($what === $k ? 'on' : '') . '" href="/app/analytics/' . $k . ($keep ? '?' . esc($keep) : '') . '">' . $n . '</a>', array_keys($tabs), $tabs)) . '</div>';
$o    = fn ($rows, $cur) => implode('', array_map(fn ($k, $v) => '<option value="' . $k . '"' . ((string) $cur === (string) $k ? ' selected' : '') . '>' . esc($v) . '</option>', array_keys($rows), $rows));
$right = '<form class="picks" method="get"><select name="period" data-submit>' . $o($periods, $f['period'] ?? '') . '</select>' . ($boss && $what !== 'events' ? '<select name="user" data-submit><option value="">Все сотрудники</option>' . $o(array_map(fn ($s) => $s->name, $staff), $f['user'] ?? '') . '</select>' : '') . ($more ?? '') . '</form>';
$head  = 'Аналитика';
echo '<div class="rep-top">' . render('Crm::top', compact('mid', 'right', 'head') + get_defined_vars()) . '</div>';
