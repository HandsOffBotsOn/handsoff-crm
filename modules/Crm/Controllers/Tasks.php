<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use RuntimeException;

class Tasks extends Crm
{
    public const TYPES = ['Связаться', 'Встреча', 'Смета', 'Съёмка', 'Отправить материал'];

    public static function query(array $f = []): array
    {
        $b = crm('tasks')->select('crm_tasks.*, d.title deal, d.user_id deal_user, c.name company, p.name contact')->join('crm_deals d', 'd.id = crm_tasks.deal_id', 'left')
            ->join('crm_companies c', 'c.id = d.company_id', 'left')->join('crm_contacts p', 'p.id = d.contact_id', 'left');
        Access::scope($b, 'crm_tasks.user_id');
        foreach (['user' => 'crm_tasks.user_id', 'type' => 'crm_tasks.type'] as $k => $col) {
            empty($f[$k]) || $b->where($col, $f[$k]);
        }
        ($f['done'] ?? false) ? $b->where('crm_tasks.done_at IS NOT NULL') : $b->where('crm_tasks.done_at', null);
        empty($f['q']) || $b->groupStart()->like('crm_tasks.text', $f['q'])->orLike('d.title', $f['q'])->orLike('c.name', $f['q'])->groupEnd();

        return $b->orderBy(($f['done'] ?? false) ? 'crm_tasks.done_at DESC' : 'crm_tasks.due_at')->findAll(500);
    }

    /** Куда попадает срок: late, today, tomorrow, week, later */
    public static function bucket(string $due): string
    {
        $d = substr($due, 0, 10);

        return match (true) {
            $due < date('Y-m-d H:i:s') => 'late', $d === date('Y-m-d') => 'today', $d === date('Y-m-d', strtotime('+1 day')) => 'tomorrow',
            $d <= date('Y-m-d', strtotime('+7 days')) => 'week', default => 'later',
        };
    }

    public function index(): string
    {
        $f     = array_filter($this->request->getGet(['q', 'user', 'type']) ?? []);
        $view  = in_array($v = $this->request->getGet('view'), ['list', 'month', 'done'], true) ? $v : 'board';
        $tasks = self::query($f + ['done' => $view === 'done']);
        $cols  = array_fill_keys(['late', 'today', 'tomorrow', 'week', 'later'], []);
        foreach ($view === 'done' ? [] : $tasks as $t) {
            $cols[self::bucket($t->due_at)][] = $t;
        }
        $month = preg_match('/^\d{4}-\d\d$/', $m = (string) $this->request->getGet('m')) ? $m : date('Y-m');

        return $this->page('tasks', 'Задачи', 'tasks', ['tasks' => $tasks, 'cols' => $cols, 'view' => $view, 'f' => $f, 'types' => self::TYPES, 'month' => $month]);
    }

    public function create()
    {
        return $this->act(function () {
            $deal = (int) $this->in('deal');
            $deal && $this->mine($deal);
            Deals::task(['deal_id' => $deal, 'text' => $this->in('task'), 'type' => $this->in('type', 'Связаться'), 'due_at' => $this->in('due_at'), 'time' => $this->in('time'), 'user_id' => Access::boss() ? (int) $this->in('responsible') : Access::me()->id], Access::me()->id);

            return ['toast' => 'Задача поставлена', 'close' => true];
        });
    }

    private function own(int $id): object
    {
        $t = crm('tasks')->find($id);
        $t && (Access::boss() || $t->user_id == Access::me()->id) || throw new RuntimeException('Нет доступа к этой задаче');

        return $t;
    }

    public function done(int $id)
    {
        return $this->act(function () use ($id) {
            $this->own($id);
            Deals::done($id, $this->in('result'), Access::me()->id);

            return ['toast' => 'Задача закрыта'];
        });
    }

    public function shift(int $id)
    {
        return $this->act(function () use ($id) {
            $t    = $this->own($id);
            $days = ['late' => 0, 'today' => 0, 'tomorrow' => 1, 'week' => 3, 'later' => 14][$this->in('to')] ?? 0;
            crm('tasks')->update($id, ['due_at' => date('Y-m-d', strtotime("+$days days")) . ' ' . (substr($t->due_at, 11) < date('H:i:s') && ! $days ? '23:59:00' : substr($t->due_at, 11))]);

            return [];
        });
    }
}
