<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Digital воронка: действия под этапами. Каждое правило срабатывает по сделке один раз, вкладка для этого не нужна. */
class Digital
{
    public const ACTIONS = ['task' => 'Создать задачу', 'mail' => 'Отправить письмо', 'stage' => 'Сменить этап', 'tag' => 'Добавить тег'];
    public const MOMENTS = ['enter' => 'При переходе', 'create' => 'После создания'];

    /** Сделка создана на этапе или пришла на него */
    public static function fire(int $dealId, string $moment): void
    {
        $deal = Deals::get($dealId);
        foreach (crm('rules')->where(['stage_id' => $deal->stage_id, 'moment' => $moment, 'active' => 1])->orderBy('id')->findAll() as $r) {
            $d = json_decode($r->data, true) ?: [];
            if (! self::fits($deal, $d) || crm('rule_runs')->where(['rule_id' => $r->id, 'deal_id' => $dealId])->countAllResults()) {
                continue;
            }
            $id = crm('rule_runs')->add(['rule_id' => $r->id, 'deal_id' => $dealId, 'due_at' => date('Y-m-d H:i:s', time() + $r->delay * 60)]);
            if (! $r->delay) {
                self::run($id);
            }
        }
    }

    private static function fits(object $deal, array $d): bool
    {
        if (! empty($d['if_user']) && $d['if_user'] != $deal->user_id || ! empty($d['if_budget']) && $deal->budget < $d['if_budget']) {
            return false;
        }

        return empty($d['if_tag']) || in_array($d['if_tag'], array_column(Deals::tagNames([$deal->id])[$deal->id] ?? [], 'id'));
    }

    /** Всё, чему подошёл срок */
    public static function due(): void
    {
        foreach (crm('rule_runs')->where('done_at', null)->where('due_at <=', date('Y-m-d H:i:s'))->orderBy('due_at')->findAll(50) as $run) {
            self::run((int) $run->id);
        }
    }

    private static function run(int $runId): void
    {
        // Отметка ставится до действия: сорвалось посередине - второго письма клиенту не будет
        crm('rule_runs')->builder()->where(['id' => $runId, 'done_at' => null])->update(['done_at' => date('Y-m-d H:i:s')]);
        if (db_connect()->affectedRows() !== 1) {
            return;
        }
        $run  = crm('rule_runs')->find($runId);
        $r    = crm('rules')->find($run->rule_id);
        $deal = crm('deals')->find($run->deal_id);
        $say  = fn (string $t) => crm('rule_runs')->update($runId, ['result' => mb_substr($t, 0, 190)]);
        if (! $r || ! $r->active || ! $deal) {
            $say('Правило выключено или сделки нет');

            return;
        }
        if ($deal->stage_id != $r->stage_id) {
            $say('Сделка уже на другом этапе');

            return;
        }
        $d = json_decode($r->data, true) ?: [];
        try {
            match ($r->action) {
                'task'  => Deals::task(['deal_id' => $deal->id, 'text' => $d['text'] ?? '', 'type' => $d['type'] ?? 'Связаться', 'due_at' => '+' . (int) ($d['days'] ?? 0) . ' days 00:00', 'user_id' => $d['user'] ?? 0], null),
                'mail'  => self::mail($deal, $d),
                'stage' => Deals::move($deal->id, (int) $d['to_stage'], null),
                'tag'   => Deals::tags($deal->id, [$d['tag'] ?? ''], null, true),
            };
            $say('Сработало');
        } catch (RuntimeException $e) {
            $say($e->getMessage());
            Feed::add('note', $deal, null, ['text' => 'Правило «' . self::ACTIONS[$r->action] . '» не сработало: ' . $e->getMessage()]);
        }
    }

    private static function mail(object $deal, array $d): void
    {
        $t = crm('templates')->find($d['template'] ?? 0) ?? throw new RuntimeException('Шаблон письма удалён');
        Mails::queue($deal, ($d['to'] ?? 'boss') === 'client' ? (string) (crm('contacts')->find($deal->contact_id ?? 0)->email ?? '') : Mails::boss(), $t->subject, $t->body, null);
    }

    public static function when(object $r): string
    {
        $t = $r->delay % 1440 === 0 && $r->delay ? crm_plural(intdiv($r->delay, 1440), 'день', 'дня', 'дней') : ($r->delay % 60 === 0 && $r->delay ? crm_plural(intdiv($r->delay, 60), 'час', 'часа', 'часов') : crm_plural($r->delay, 'минуту', 'минуты', 'минут'));

        return $r->delay ? 'Через ' . $t . ' после ' . ($r->moment === 'create' ? 'создания' : 'перехода') : ($r->moment === 'create' ? 'Сразу при создании' : 'Сразу при переходе');
    }
}
