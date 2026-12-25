<?php

namespace Modules\Crm\Services;

/** Отчёты считаются из тех же сделок, что стоят в воронке, поэтому суммы всегда сходятся. */
class Reports
{
    /** Сферы, где новую съёмку предлагают через 3 месяца; остальным через полгода */
    private const SEASON = ['кофейня', 'ресторан', 'пекарня', 'пиццерия', 'бар', 'кафе'];

    public static function sum(array $deals): int
    {
        return (int) array_sum(array_column($deals, 'budget'));
    }

    public static function kind(array $deals, string $kind): array
    {
        return array_values(array_filter($deals, fn ($d) => $d->kind === $kind));
    }

    /** Движение по этапам: сколько сделок дошло, пошло дальше, потеряно и стоит сейчас */
    public static function flow(array $deals): array
    {
        $stages = Deals::stages();
        $open   = array_values(array_filter($stages, fn ($s) => $s->kind === 'open'));
        $rows   = [];
        foreach ($open as $i => $s) {
            $rows[$i] = (object) ['stage' => $s, 'in' => 0, 'insum' => 0, 'next' => 0, 'lost' => 0, 'lostsum' => 0, 'now' => 0];
        }
        $pos = array_flip(array_column($open, 'id'));
        foreach ($deals as $d) {
            $far = match ($d->kind) { 'won' => count($open), 'lost' => $pos[$d->lost_stage_id] ?? 0, default => $pos[$d->stage_id] ?? 0 };
            foreach ($rows as $i => $r) {
                if ($i > $far) {
                    break;
                }
                $r->in++;
                $r->insum += $d->budget;
                if ($i < $far) {
                    $r->next++;
                } elseif ($d->kind === 'lost') {
                    $r->lost++;
                    $r->lostsum += $d->budget;
                } else {
                    $r->now++;
                }
            }
        }
        foreach ($rows as $r) {
            // Долю считаем по решённым: сделка, которая ещё стоит на этапе, не успех и не потеря
            $r->rate = $r->next + $r->lost ? (int) round($r->next / ($r->next + $r->lost) * 100) : null;
        }

        return $rows;
    }

    public static function reasons(array $deals): array
    {
        $out = [];
        foreach (self::kind($deals, 'lost') as $d) {
            $o = $out[$d->reason_id] ??= (object) ['id' => $d->reason_id, 'name' => $d->reason, 'n' => 0, 'sum' => 0];
            $o->n++;
            $o->sum += $d->budget;
        }
        usort($out, fn ($a, $b) => [$b->n, $b->sum] <=> [$a->n, $a->sum]);

        return $out;
    }

    /** Средний путь оплаченной сделки, дней */
    public static function days(array $deals): int
    {
        $won = self::kind($deals, 'won');

        return $won ? (int) round(array_sum(array_map(fn ($d) => (strtotime($d->closed_at) - strtotime($d->created_at)) / 86400, $won)) / count($won)) : 0;
    }

    public static function staff(array $deals): array
    {
        $late = $open = [];
        foreach (Access::scope(crm('tasks')->select("user_id, COUNT(*) n, SUM(due_at < '" . date('Y-m-d H:i:s') . "') late")->where('done_at', null))->groupBy('user_id')->findAll() as $t) {
            [$open[$t->user_id], $late[$t->user_id]] = [(int) $t->n, (int) $t->late];
        }
        $out = [];
        foreach (Access::staff() as $u) {
            $own = array_values(array_filter($deals, fn ($d) => $d->user_id == $u->id));
            if (! $own && ! Access::all() && $u->id != Access::me()->id) {
                continue;
            }
            $won = self::kind($own, 'won');
            $lost = self::kind($own, 'lost');
            $out[] = (object) ['user' => $u, 'all' => $own, 'open' => self::kind($own, 'open'), 'won' => $won, 'lost' => $lost, 'rate' => count($won) + count($lost) ? (int) round(count($won) / (count($won) + count($lost)) * 100) : null, 'tasks' => $open[$u->id] ?? 0, 'late' => $late[$u->id] ?? 0];
        }
        usort($out, fn ($a, $b) => count($b->all) <=> count($a->all));

        return $out;
    }

    /** Новые и оплаченные по месяцам или неделям */
    public static function timeline(array $deals): array
    {
        if (! $deals) {
            return [];
        }
        $dates = array_merge(array_column($deals, 'created_at'), array_filter(array_column($deals, 'closed_at')));
        $week  = strtotime(max($dates)) - strtotime(min($dates)) < 75 * 86400;
        $key   = fn ($at) => $week ? date('Y-m-d', strtotime('monday this week', strtotime($at))) : substr($at, 0, 7) . '-01';
        $out   = [];
        for ($t = strtotime($key(min($dates))); $t <= strtotime($key(max($dates))); $t = strtotime($week ? '+1 week' : '+1 month', $t)) {
            $out[date('Y-m-d', $t)] = (object) ['at' => $t, 'week' => $week, 'new' => 0, 'newsum' => 0, 'won' => 0, 'wonsum' => 0];
        }
        foreach ($deals as $d) {
            $o = $out[$key($d->created_at)];
            $o->new++;
            $o->newsum += $d->budget;
            if ($d->kind === 'won') {
                $o = $out[$key($d->closed_at)];
                $o->won++;
                $o->wonsum += $d->budget;
            }
        }

        return array_values($out);
    }

    /** Покупатели: кто заказывал и когда предложить следующую съёмку */
    public static function customers(string $q = ''): array
    {
        $by = [];
        foreach (Deals::find() as $d) {
            if ($d->company_id) {
                $by[$d->company_id][] = $d;
            }
        }
        $cos = $by ? array_column(crm('companies')->whereIn('id', array_keys($by))->findAll(), null, 'id') : [];
        $out = array_fill_keys(['offer', 'soon', 'later', 'work'], []);
        foreach ($by as $id => $deals) {
            $won = self::kind($deals, 'won');
            $co  = $cos[$id] ?? null;
            if (! $won || ! $co || ($q !== '' && mb_stripos($co->name . ' ' . $won[0]->contact, $q) === false)) {
                continue;
            }
            usort($won, fn ($a, $b) => $b->closed_at <=> $a->closed_at);
            $months = in_array(mb_strtolower((string) $co->sphere), self::SEASON, true) ? 3 : 6;
            $next   = strtotime("+$months months", strtotime(substr($won[0]->closed_at, 0, 10)));
            $row    = (object) ['company' => $co, 'contact' => $won[0]->contact, 'phone' => $won[0]->phone, 'last' => $won[0], 'n' => count($won), 'sum' => self::sum($won), 'avg' => (int) (self::sum($won) / count($won)), 'next' => $next, 'months' => $months, 'open' => self::kind($deals, 'open')[0] ?? null, 'days' => (int) round((strtotime('today') - $next) / 86400)];
            $out[$row->open ? 'work' : ($next <= strtotime('today') ? 'offer' : ($next <= strtotime('+30 days') ? 'soon' : 'later'))][] = $row;
        }
        foreach ($out as &$rows) {
            usort($rows, fn ($a, $b) => $a->next <=> $b->next);
        }

        return $out;
    }
}
