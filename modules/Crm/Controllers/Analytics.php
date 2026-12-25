<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Feed;
use Modules\Crm\Services\Reports;
use RuntimeException;

/** Рабочий стол, четыре отчёта и покупатели. */
class Analytics extends Crm
{
    private const PERIODS = ['' => 'Всё время', 'week' => 'Неделя', 'month' => 'Месяц', 'quarter' => 'Квартал', 'half' => 'Полгода'];

    private function filter(): array
    {
        $f = array_filter($this->request->getGet(['period', 'user', 'from', 'to']) ?? []);
        $back = ['week' => '-6 days', 'month' => '-1 month', 'quarter' => '-3 months', 'half' => '-6 months'][$f['period'] ?? ''] ?? null;
        if ($back) {
            $f['from'] = date('Y-m-d', strtotime($back));
        }

        return $f;
    }

    public function desktop(): string
    {
        $f     = $this->filter();
        $user  = Access::all() ? ($f['user'] ?? '') : Access::me()->id;
        $deals = Deals::find(['user' => $user]);
        $days  = ['week' => 6, 'month' => 30][$f['period'] ?? ''] ?? 0;
        $from  = date('Y-m-d 00:00:00', strtotime("-$days days"));
        $tasks = Tasks::query(['user' => $user]);

        return $this->page('desktop', 'Рабочий стол', 'desktop', [
            'f' => $f, 'user' => $user, 'deals' => $deals, 'open' => Reports::kind($deals, 'open'), 'period' => $f['period'] ?? 'today',
            'fresh' => array_filter($deals, fn ($d) => $d->created_at >= $from), 'won' => array_filter($deals, fn ($d) => $d->kind === 'won' && $d->closed_at >= $from), 'lost' => array_filter($deals, fn ($d) => $d->kind === 'lost' && $d->closed_at >= $from), 'from' => substr($from, 0, 10),
            'last' => Feed::list(array_filter(['d.user_id' => (int) $user ?: null]), 8),
            'late' => array_values(array_filter($tasks, fn ($t) => Tasks::bucket($t->due_at) === 'late')), 'today' => array_values(array_filter($tasks, fn ($t) => Tasks::bucket($t->due_at) === 'today')),
            'requests' => count(\Modules\Crm\Services\Requests::open()), 'waiting' => \Modules\Crm\Services\Chats::list(['show' => 'waiting']), 'customers' => Reports::customers(),
        ]);
    }

    public function show(string $what): string
    {
        $f    = $this->filter();
        $data = ['f' => $f, 'what' => $what, 'periods' => self::PERIODS];
        if ($what === 'events') {
            $w = [];
            Access::all() || $w['d.user_id'] = Access::me()->id;
            $type = (string) $this->request->getGet('type');
            isset(Feed::TYPES[$type]) && $w['crm_events.type'] = $type;
            $by = (string) $this->request->getGet('by');
            $by === '' || $w['crm_events.user_id'] = $by === 'robot' ? null : (int) $by;
            empty($f['from']) || $w['crm_events.created_at >='] = $f['from'] . ' 00:00:00';

            return $this->page('analytics/events', 'Список событий', 'analytics', $data + ['events' => Feed::list($w, 300), 'type' => $type, 'by' => $by]);
        }
        $deals = Deals::find(['user' => $f['user'] ?? '', 'from' => $f['from'] ?? '', 'to' => $f['to'] ?? '']);

        return $this->page('analytics/' . $what, ['summary' => 'Сводный отчёт', 'sales' => 'Анализ продаж', 'staff' => 'Отчёт по сотрудникам'][$what], 'analytics', $data + ['deals' => $deals]);
    }

    public function customers(): string
    {
        $q = trim((string) $this->request->getGet('q'));

        return $this->page('customers', 'Покупатели', 'customers', ['cols' => Reports::customers($q), 'q' => $q]);
    }

    /** Покупателю пора писать: новая сделка тому же человеку одним нажатием */
    public function offer(int $company)
    {
        return $this->act(function () use ($company) {
            $won = Deals::find(['company' => $company, 'kind' => 'won']);
            $won || throw new RuntimeException('Нет доступа к этому покупателю');
            $d = Deals::create(['title' => 'Новая съёмка: ' . $won[0]->company, 'company_id' => $company, 'contact_id' => $won[0]->contact_id, 'user_id' => $won[0]->user_id, 'source' => 'Повторная продажа'], Access::me()->id);
            Deals::tags($d->id, ['повторный'], Access::me()->id);
            Deals::task(['deal_id' => $d->id, 'text' => 'Предложить новую съёмку', 'due_at' => 'today'], Access::me()->id);

            return ['go' => '/app/deals/' . $d->id];
        });
    }
}
