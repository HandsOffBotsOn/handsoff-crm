<?php

$p = config('Prefixes');
$c = '\Modules\Crm\Controllers\\';

$routes->match(['GET', 'POST'], 'zayavka', $c . 'Incoming::form');
$routes->match(['GET', 'POST'], 'forma/(:segment)', $c . 'Incoming::form/$1');

$routes->group($p->app, ['filter' => 'auth'], function ($r) use ($c) {
    $r->get('deals', $c . 'Board::index', ['as' => 'crm.deals']);
    $r->post('deals/create', $c . 'Board::create');
    $r->post('deals/bulk', $c . 'Board::bulk');
    $r->post('deals/filters', $c . 'Board::saveFilter');
    $r->post('deals/filters/(:num)/delete', $c . 'Board::dropFilter/$1');
    $r->get('deals/export', $c . 'Incoming::export');
    $r->get('import', $c . 'Incoming::import');
    $r->post('import/file', $c . 'Incoming::upload');
    $r->post('import/load', $c . 'Incoming::load');
    $r->post('requests/(:num)/accept', $c . 'Incoming::accept/$1');
    $r->post('requests/(:num)/decline', $c . 'Incoming::decline/$1');
    $r->get('deals/(:num)', $c . 'Card::show/$1', ['as' => 'crm.deal']);
    foreach (['move', 'field', 'service', 'note', 'task', 'tags', 'delete'] as $do) {
        $r->post('deals/(:num)/' . $do, $c . 'Card::' . $do . '/$1');
    }
    $r->get('deals/(:num)/contract', $c . 'Card::contract/$1');
    $r->post('deals/(:num)/contract', $c . 'Card::issue/$1');
    $r->post('deals/(:num)/qty/(:num)', $c . 'Card::qty/$1/$2');
    $r->post('deals/(:num)/(contact|company)', $c . 'Card::person/$1/$2');

    $r->get('tasks', $c . 'Tasks::index', ['as' => 'crm.tasks']);
    $r->post('tasks/create', $c . 'Tasks::create');
    $r->post('tasks/(:num)/done', $c . 'Tasks::done/$1');
    $r->post('tasks/(:num)/shift', $c . 'Tasks::shift/$1');

    $r->get('(contacts|companies)', $c . 'People::index/$1');
    $r->post('(contacts|companies)/create', $c . 'People::create/$1');
    $r->get('(contacts|companies)/(:num)', $c . 'People::show/$1/$2');
    $r->post('(contacts|companies)/(:num)/save', $c . 'People::save/$1/$2');

    $r->get('chats', $c . 'Chat::index', ['as' => 'crm.chats']);
    $r->get('chats/(:num)', $c . 'Chat::index/$1');
    $r->post('chats/(:num)/send', $c . 'Chat::send/$1');
    $r->post('chats/(:num)/(close|star)', $c . 'Chat::mark/$1/$2');

    $r->get('mail', $c . 'Mail::index', ['as' => 'crm.mail']);
    $r->post('deals/(:num)/mail', $c . 'Mail::write/$1');
    $r->post('mail/(:num)/again', $c . 'Mail::again/$1');
    $r->post('mail/templates', $c . 'Mail::template');
    $r->post('mail/templates/(:num)', $c . 'Mail::template/$1');
    $r->post('mail/templates/(:num)/delete', $c . 'Mail::dropTemplate/$1');

    $r->get('digital', $c . 'Funnel::index', ['as' => 'crm.digital']);
    $r->post('digital/save', $c . 'Funnel::save');
    $r->post('digital/save/(:num)', $c . 'Funnel::save/$1');
    $r->post('digital/(:num)/toggle', $c . 'Funnel::toggle/$1');
    $r->post('digital/(:num)/delete', $c . 'Funnel::delete/$1');

    $r->get('desktop', $c . 'Analytics::desktop', ['as' => 'crm.desktop']);
    $r->get('customers', $c . 'Analytics::customers', ['as' => 'crm.customers']);
    $r->post('customers/(:num)/offer', $c . 'Analytics::offer/$1');
    $r->get('analytics/(summary|sales|staff|events)', $c . 'Analytics::show/$1');

    $r->get('settings/(pipeline|fields|tags|forms|users)', $c . 'Settings::show/$1');
    $r->post('settings/(pipeline|reasons|fields|tags|forms|users)/save', $c . 'Settings::save/$1');
    $r->post('settings/(pipeline|reasons|fields|tags|forms|users)/save/(:num)', $c . 'Settings::save/$1/$2');
    $r->post('settings/(pipeline|reasons|fields)/sort', $c . 'Settings::sort/$1');
    $r->post('settings/(pipeline|reasons|fields|tags|forms)/delete/(:num)', $c . 'Settings::drop/$1/$2');

    $r->get('lists', $c . 'Lists::index', ['as' => 'crm.lists']);
    $r->post('lists/create', $c . 'Lists::save');
    $r->post('lists/(:num)/save', $c . 'Lists::save/$1');
    $r->post('lists/(:num)/delete', $c . 'Lists::drop/$1');
    $r->get('search', $c . 'Search::index');
    $r->get('pulse', $c . 'Search::pulse');
});
