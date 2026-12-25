<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Deals;

/** Общий поиск: сделки, контакты, компании разом. */
class Search extends Crm
{
    public function pulse()
    {
        return $this->response->setJSON(['key' => \Modules\Crm\Services\Pulse::state()['key']]);
    }

    public function index()
    {
        $q   = trim((string) $this->request->getGet('q'));
        $out = [];
        if (mb_strlen($q) >= 2) {
            foreach (array_slice(Deals::find(['q' => $q]), 0, 7) as $d) {
                $out['Сделки'][] = ['url' => '/app/deals/' . $d->id, 'title' => $d->title, 'note' => implode(', ', array_filter([$d->contact, $d->company])), 'side' => $d->stage, 'color' => Deals::stages()[$d->stage_id]->color];
            }
            foreach (['contacts' => 'Контакты', 'companies' => 'Компании'] as $what => $label) {
                foreach (array_slice(People::rows($what, $q), 0, 5) as $r) {
                    $out[$label][] = ['url' => "/app/$what/$r->id", 'title' => $r->name, 'note' => implode(', ', array_filter($what === 'contacts' ? [$r->position, $r->company] : [$r->sphere, $r->city])), 'side' => $r->phone ?? '', 'color' => null];
                }
            }
        }

        return $this->response->setJSON($out ?: new \stdClass());
    }
}
