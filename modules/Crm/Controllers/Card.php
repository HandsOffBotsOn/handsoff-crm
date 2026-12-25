<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Contract;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Feed;
use RuntimeException;

/** Карточка сделки. Каждое поле сохраняется само и сразу пишется в ленту. */
class Card extends Crm
{
    public function show(int $id): string
    {
        $deal = $this->deal($id);
        if (! Access::sees($deal)) {
            return $this->denied();
        }
        $values = array_column(crm('field_values')->where('deal_id', $id)->findAll(), 'value', 'field_id');
        $groups = [];
        foreach (crm('fields')->orderBy('sort')->findAll() as $f) {
            $f->value = $values[$f->id] ?? '';
            $groups[$f->grp][] = $f;
        }

        return $this->page('deals/card', $deal->title, 'deals', [
            'deal' => $deal, 'groups' => $groups,
            'contact' => $deal->contact_id ? crm('contacts')->find($deal->contact_id) : null, 'company' => $deal->company_id ? crm('companies')->find($deal->company_id) : null,
            'rows' => crm('deal_services')->select('crm_deal_services.*, s.name, s.category')->join('crm_services s', 's.id = service_id')->where('deal_id', $id)->findAll(),
            'services' => crm('services')->map([], 'sort'), 'reasons' => crm('reasons')->map([], 'sort'), 'tags' => Deals::tagNames([$id])[$id] ?? [], 'allTags' => crm('tags')->map([], 'name'),
            'tasks' => crm('tasks')->where(['deal_id' => $id, 'done_at' => null])->orderBy('due_at')->findAll(),
            'events' => array_reverse(Feed::list(['deal_id' => $id])),
            'contract' => Contract::of($id), 'missing' => Contract::missing($deal),
            'chat' => crm('chats')->where('deal_id', $id)->first(),
            'other' => $deal->company_id ? count(array_filter(Deals::find(['company' => $deal->company_id]), fn ($d) => $d->id != $id)) : 0,
        ]);
    }

    /** Договор для печати. Данных стало не хватать - возвращаем в карточку, там подсказка. */
    public function contract(int $id)
    {
        $deal = $this->deal($id);
        if (! Access::sees($deal)) {
            return $this->denied();
        }
        $contract = Contract::of($id);
        if (! $contract || Contract::missing($deal)) {
            return redirect()->to("/app/deals/$id");
        }

        return render('Crm::deals/contract', Contract::build($deal, $contract) + ['deal' => $deal, 'contract' => $contract, 'company' => crm('companies')->find($deal->company_id)->name ?? $deal->title]);
    }

    public function issue(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            Contract::issue($id, $me);

            return ['go' => "/app/deals/$id/contract"];
        });
    }

    private function run(int $id, callable $do)
    {
        return $this->act(function () use ($id, $do) {
            $this->mine($id);

            return $do((int) Access::me()->id);
        });
    }

    public function move(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            Deals::move($id, (int) $this->in('stage'), $me, (int) $this->in('reason') ?: null);

            return [];
        });
    }

    public function field(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            $name = $this->in('name');
            str_starts_with($name, 'f') && ctype_digit(substr($name, 1)) ? Deals::custom($id, (int) substr($name, 1), $this->in('value'), $me) : Deals::field($id, $name === 'responsible' ? 'user_id' : $name, $this->in('value'), $me);

            return [];
        });
    }

    /** Контакт и компания правятся прямо в карточке сделки */
    public function person(int $id, string $what)
    {
        return $this->run($id, function ($me) use ($id, $what) {
            $deal = Deals::get($id);
            $name = $this->in('name');
            $val  = trim($this->in('value'));
            $col  = $what === 'contact' ? 'contact_id' : 'company_id';
            if ($name === 'attach') {
                $new = $what === 'contact' ? Deals::contact(['name' => $val, 'company_id' => $deal->company_id, 'user_id' => $deal->user_id]) : Deals::company($val, $deal->user_id);
                $new || throw new RuntimeException('Напишите имя');
                crm('deals')->update($id, [$col => $new->id]);
                Feed::add('field', $deal, $me, ['text' => $what === 'contact' ? 'Контакт' : 'Компания', 'was' => '', 'now' => $new->name]);

                return [];
            }
            $names = ['name' => 'Имя', 'position' => 'Должность', 'phone' => 'Телефон', 'email' => 'Почта', 'city' => 'Город', 'sphere' => 'Сфера', 'site' => 'Сайт'];
            isset($names[$name]) && $deal->$col || throw new RuntimeException('Нет такого поля');
            $t   = $what === 'contact' ? 'contacts' : 'companies';
            $old = crm($t)->find($deal->$col);
            crm($t)->update($old->id, [$name => $val ?: null] + ($name === 'phone' && $t === 'contacts' ? ['phone_key' => crm_phone($val)] : []));
            if ((string) $old->$name !== $val) {
                Feed::add('field', $deal, $me, ['text' => $names[$name], 'was' => (string) $old->$name, 'now' => $val]);
            }

            return [];
        });
    }

    public function service(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            Deals::addService($id, (int) $this->in('service'), $me);

            return [];
        });
    }

    public function qty(int $id, int $row)
    {
        return $this->run($id, function ($me) use ($id, $row) {
            Deals::setQty($id, $row, (int) $this->in('value'), $me);

            return [];
        });
    }

    public function note(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            Deals::note($id, $this->in('text'), $me);

            return ['clear' => true];
        });
    }

    public function task(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            Deals::task(['deal_id' => $id, 'text' => $this->in('task'), 'type' => $this->in('type', 'Связаться'), 'due_at' => $this->in('due_at'), 'time' => $this->in('time'), 'user_id' => (int) $this->in('responsible')], $me);

            return ['clear' => true, 'toast' => 'Задача поставлена'];
        });
    }

    public function tags(int $id)
    {
        return $this->run($id, function ($me) use ($id) {
            Deals::tags($id, explode(',', $this->in('value')), $me);

            return [];
        });
    }

    public function delete(int $id)
    {
        return $this->run($id, function () use ($id) {
            Access::can('remove') || throw new RuntimeException('Удалять сделки может только руководитель');
            Deals::delete($id);

            return ['go' => '/app/deals'];
        });
    }
}
