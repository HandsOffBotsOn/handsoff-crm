<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Requests;
use RuntimeException;

/** Сделки: воронка, список и действия над несколькими сразу. */
class Board extends Crm
{
    public function index(): string
    {
        $f     = array_filter($this->request->getGet(['q', 'stage', 'user', 'tag', 'from', 'to', 'task', 'company', 'contact', 'reason', 'source', 'kind']) ?? [], fn ($v) => is_string($v) && $v !== '');
        $stages = Deals::stages();
        $pipeline = $this->request->getGet('pipeline');
        if (class_exists(\Modules\Amo\Services\Bridge::class) && is_string($pipeline) && $pipeline !== '') {
            $selected = \Modules\Amo\Services\Bridge::stages($stages, $pipeline);
            if ($selected) {
                $stages = $selected;
                $f['pipeline'] = $pipeline;
            }
        }
        $deals = Deals::find($f);
        $list  = $this->request->getGet('view') === 'list';
        $data  = ['deals' => $deals, 'f' => $f, 'list' => $list, 'tags' => crm('tags')->map([], 'name'), 'reasons' => crm('reasons')->map([], 'sort'), 'saved' => crm('filters')->where('user_id', Access::me()->id)->findAll()];
        $data['stages'] = $stages;
        if ($list) {
            $sort = $this->request->getGet('sort') ?? '';
            $key  = ltrim($sort, '-');
            if (in_array($key, ['title', 'contact', 'company', 'stage_sort', 'budget', 'user_id', 'created_at'], true)) {
                usort($deals, fn ($a, $b) => $a->$key <=> $b->$key);
                $data['deals'] = $sort[0] === '-' ? array_reverse($deals) : $deals;
            }

            return $this->page('deals/list', 'Сделки', 'deals', $data + ['sort' => $sort]);
        }
        $cols = array_fill_keys(array_keys(Deals::stages()), []);
        foreach ($deals as $d) {
            $cols[$d->stage_id][] = $d;
        }

        return $this->page('deals/board', 'Сделки', 'deals', $data + ['cols' => $cols, 'requests' => $f ? [] : Requests::open()]);
    }

    public function create()
    {
        return $this->act(function () {
            $in   = $this->request->getPost(['title', 'company', 'contact', 'phone', 'email', 'position', 'budget']);
            $user = (int) $this->in('responsible');
            $deal = Deals::create($in + ['stage_id' => (int) $this->in('stage'), 'user_id' => Access::boss() && $user ? $user : Access::me()->id], Access::me()->id);
            if ($s = (int) $this->in('service')) {
                Deals::addService($deal->id, $s, Access::me()->id);
            }

            return ['id' => $deal->id, 'toast' => 'Сделка создана', 'close' => true];
        });
    }

    public function bulk()
    {
        return $this->act(function () {
            $ids = array_filter(array_map('intval', explode(',', $this->in('ids'))));
            $ids || throw new RuntimeException('Отметьте сделки');
            $me = Access::me()->id;
            foreach ($ids as $id) {
                $this->mine($id);
                match ($this->in('do')) {
                    'stage'  => Deals::move($id, (int) $this->in('stage'), $me, (int) $this->in('reason') ?: null),
                    'user'   => Deals::field($id, 'user_id', $this->in('user'), $me),
                    'tag'    => Deals::tags($id, [$this->in('tag')], $me, true),
                    'delete' => Access::can('remove') ? Deals::delete($id) : throw new RuntimeException('Удалять сделки может только руководитель'),
                    default  => throw new RuntimeException('Выберите действие'),
                };
            }

            return ['toast' => 'Готово: ' . crm_plural(count($ids), 'сделка', 'сделки', 'сделок')];
        });
    }

    public function saveFilter()
    {
        return $this->act(function () {
            $name = trim($this->in('name')) ?: throw new RuntimeException('Назовите фильтр');
            crm('filters')->add(['user_id' => Access::me()->id, 'name' => $name, 'query' => $this->in('query')]);

            return ['toast' => 'Фильтр сохранён'];
        });
    }

    public function dropFilter(int $id)
    {
        return $this->act(fn () => (bool) crm('filters')->where('user_id', Access::me()->id)->delete($id) ? [] : []);
    }
}
