<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Feed;
use RuntimeException;

/** Контакты и компании: таблица и своя карточка со сделками и лентой. */
class People extends Crm
{
    /** Менеджер видит людей, с которыми у него есть сделка или которых завёл сам */
    public static function rows(string $what, string $q = '', array $ids = []): array
    {
        $col = $what === 'contacts' ? 'contact_id' : 'company_id';
        $t   = 'crm_' . $what;
        $b   = crm($what)->select("$t.*" . ($what === 'contacts' ? ', c.name company' : ''));
        if ($what === 'contacts') {
            $b->join('crm_companies c', "c.id = $t.company_id", 'left');
        }
        if (! Access::all()) {
            $me = (int) Access::me()->id;
            $b->where("($t.user_id = $me OR $t.id IN (SELECT $col FROM crm_deals WHERE user_id = $me AND $col IS NOT NULL))");
        }
        if ($q !== '') {
            $b->groupStart()->like("$t.name", $q)->orLike("$t.email", $q);
            $what === 'contacts' ? $b->orLike('c.name', $q) : $b->orLike("$t.city", $q)->orLike("$t.sphere", $q);
            if (strlen($d = preg_replace('/\D/', '', $q)) >= 4 && $what === 'contacts') {
                $b->orLike("$t.phone_key", $d);
            }
            $b->groupEnd();
        }
        $ids && $b->whereIn("$t.id", $ids);
        $rows = $b->orderBy("$t.name")->findAll();
        $sum  = [];
        $c    = Access::scope(crm('deals')->select("$col ref, COUNT(*) n, SUM(IF(s.kind = 'open', budget, 0)) work, SUM(IF(s.kind = 'won', budget, 0)) paid, MAX(crm_deals.updated_at) last")->join('crm_stages s', 's.id = stage_id'), 'crm_deals.user_id');
        foreach ($c->where("$col IS NOT NULL")->groupBy($col)->findAll() as $r) {
            $sum[$r->ref] = $r;
        }
        foreach ($rows as $r) {
            $r->sum = $sum[$r->id] ?? (object) ['n' => 0, 'work' => 0, 'paid' => 0, 'last' => null];
        }

        return $rows;
    }

    public function index(string $what): string
    {
        $q = trim((string) $this->request->getGet('q'));

        return $this->page('people/index', $what === 'contacts' ? 'Контакты' : 'Компании', $what, ['what' => $what, 'rows' => self::rows($what, $q), 'q' => $q]);
    }

    public function show(string $what, int $id): string
    {
        $row = self::rows($what, '', [$id])[0] ?? null;
        if (! $row) {
            return $this->denied($what);
        }
        $deals = Deals::find([$what === 'contacts' ? 'contact' : 'company' => $id]);

        return $this->page('people/show', $row->name, $what, ['what' => $what, 'row' => $row, 'deals' => $deals,
            'people' => $what === 'companies' ? crm('contacts')->where('company_id', $id)->findAll() : [],
            'events' => $deals ? Feed::list(['crm_events.deal_id' => array_column($deals, 'id')], 80) : []]);
    }

    public function save(string $what, int $id)
    {
        return $this->act(function () use ($what, $id) {
            self::rows($what, '', [$id]) || throw new RuntimeException('Нет доступа');
            $name = $this->in('name');
            in_array($name, $what === 'contacts' ? ['name', 'position', 'phone', 'email', 'company'] : ['name', 'city', 'sphere', 'phone', 'email', 'site'], true) || throw new RuntimeException('Нет такого поля');
            $val = trim($this->in('value'));
            $name !== 'name' || $val !== '' || throw new RuntimeException('Имя не может быть пустым');
            $set = $name === 'company' ? ['company_id' => Deals::company($val, Access::me()->id)->id ?? null] : [$name => $val ?: null];
            crm($what)->update($id, $set + ($name === 'phone' && $what === 'contacts' ? ['phone_key' => crm_phone($val)] : []));

            return [];
        });
    }

    public function create(string $what)
    {
        return $this->act(function () use ($what) {
            $me = Access::me()->id;
            if ($what === 'contacts') {
                $before = crm('contacts')->countAllResults();
                $row = Deals::contact($this->request->getPost(['name', 'position', 'phone', 'email']) + ['company_id' => Deals::company($this->in('company'), $me)->id ?? null, 'user_id' => $me]);
                $new = crm('contacts')->countAllResults() > $before;
            } else {
                $new = ! crm('companies')->where('name', trim($this->in('name')))->first();
                $row = Deals::company($this->in('name'), $me, array_map(fn ($v) => $v ?: null, $this->request->getPost(['city', 'sphere', 'phone', 'email'])));
            }
            $row || throw new RuntimeException('Напишите имя');

            return ['go' => "/app/$what/$row->id", 'toast' => $new ? 'Добавлено' : 'Уже есть в базе, открываю'];
        });
    }
}
