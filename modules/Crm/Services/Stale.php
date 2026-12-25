<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Дорогая сделка стоит без движения - пишем руководителям в Telegram. По одной сделке один раз, пока она не сдвинется. */
class Stale
{
    public const SUM   = 100000; // дороже этой суммы
    public const DAYS  = 3;
    private const EACH = 60;     // раз в минуту: не дёргаем базу зря, а без связи не стучимся в Telegram каждую секунду

    private static int $next = 0;

    public static function due(): void
    {
        if (time() < self::$next) {
            return;
        }
        self::$next = time() + self::EACH;
        foreach (self::find() as $d) {
            self::tell($d);
        }
    }

    /** Стоящие сделки, о которых ещё не писали. В ->moved последнее движение. */
    private static function find(): array
    {
        $edge  = date('Y-m-d H:i:s', strtotime('-' . self::DAYS . ' days'));
        $deals = crm('deals')->select('crm_deals.*, c.name company, p.name contact, s.name stage, a.moved_at told')
            ->join('crm_stages s', 's.id = crm_deals.stage_id')->join('crm_companies c', 'c.id = crm_deals.company_id', 'left')
            ->join('crm_contacts p', 'p.id = crm_deals.contact_id', 'left')->join('crm_alerts a', 'a.deal_id = crm_deals.id', 'left')
            ->where('s.kind', 'open')->where('crm_deals.budget >', self::SUM)->where('COALESCE(crm_deals.stage_at, crm_deals.created_at) <=', $edge)
            ->orderBy('crm_deals.id')->findAll();
        if (! $deals) {
            return [];
        }
        // Движение - всё, что сделали сотрудник или клиент. Задача или тег от робота сделку не двигают
        $last = array_column(crm('events')->select('deal_id, MAX(created_at) at')->whereIn('deal_id', array_column($deals, 'id'))
            ->groupStart()->where('user_id IS NOT NULL')->orWhere('type', 'message')->groupEnd()->groupBy('deal_id')->findAll(), 'at', 'deal_id');
        foreach ($deals as $d) {
            $d->moved = max($d->stage_at ?? $d->created_at, $last[$d->id] ?? '');
        }

        return array_filter($deals, fn ($d) => $d->moved <= $edge && $d->moved > (string) $d->told);
    }

    private static function tell(object $d): void
    {
        $days = intdiv(time() - strtotime($d->moved), 86400);
        $text = implode("\n", [
            'Сделка стоит без движения ' . crm_plural($days, 'день', 'дня', 'дней'),
            '',
            'Клиент: ' . (implode(', ', array_filter([$d->company, $d->contact])) ?: 'не указан'),
            'Сделка: № ' . $d->id . ' «' . $d->title . '»',
            'Сумма: ' . crm_money($d->budget),
            'Этап: ' . $d->stage,
            'Ведёт: ' . ($d->user_id ? Access::name($d->user_id) : 'никто не назначен'),
        ]);
        // Отметка до отправки: команду остановили посередине - второго сообщения не будет. Telegram отказал - отметку снимаем и пробуем позже
        $old = crm('alerts')->where('deal_id', $d->id)->first();
        $old ? crm('alerts')->update($old->id, ['moved_at' => $d->moved]) : crm('alerts')->add(['deal_id' => $d->id, 'moved_at' => $d->moved]);
        try {
            Chats::leaders($text);
        } catch (RuntimeException $e) {
            $old ? crm('alerts')->update($old->id, ['moved_at' => $old->moved_at]) : crm('alerts')->where('deal_id', $d->id)->delete();
            throw $e;
        }
    }
}
