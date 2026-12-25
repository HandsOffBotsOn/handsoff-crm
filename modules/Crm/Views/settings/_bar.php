<?php
$tabs = ['pipeline' => 'Воронка', 'fields' => 'Поля', 'tags' => 'Теги', 'forms' => 'Формы', 'users' => 'Пользователи'];
$mid  = '<div class="tabs-line">' . implode('', array_map(fn ($k, $n) => '<a class="' . ($what === $k ? 'on' : '') . '" href="/app/settings/' . $k . '">' . $n . '</a>', array_keys($tabs), $tabs)) . '</div>';
echo render('Crm::top', compact('mid') + ['right' => $right ?? ''] + get_defined_vars());
