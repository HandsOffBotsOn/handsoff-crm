<?php

namespace Modules\Crm\Services;

/** Лента: каждое изменение сделки пишется сюда, отсюда же читают карточка и список событий. */
class Feed
{
    public const TYPES = ['create' => 'Создание', 'note' => 'Примечания', 'stage' => 'Этапы', 'field' => 'Поля', 'service' => 'Услуги', 'task' => 'Задачи', 'message' => 'Сообщения', 'mail' => 'Письма', 'tag' => 'Теги', 'file' => 'Импорт'];

    /** $by: id сотрудника, null - робот */
    public static function add(string $type, object $deal, ?int $by, array $data = []): int
    {
        return crm('events')->add($data + ['type' => $type, 'deal_id' => $deal->id ?? null, 'contact_id' => $deal->contact_id ?? null, 'company_id' => $deal->company_id ?? null, 'user_id' => $by]);
    }

    public static function list(array $where, int $limit = 200): array
    {
        $b = crm('events')->select('crm_events.*, d.title deal_title, d.user_id owner_id')->join('crm_deals d', 'd.id = crm_events.deal_id', 'left');
        foreach ($where as $k => $v) {
            is_array($v) ? $b->whereIn($k, $v) : $b->where($k, $v);
        }

        $rows = $b->orderBy('crm_events.created_at DESC, crm_events.id DESC')->findAll($limit);
        $ids  = array_column(array_filter($rows, fn ($e) => $e->type === 'message'), 'ref_id');
        $msg  = $ids ? array_column(crm('messages')->whereIn('id', $ids)->findAll(), null, 'id') : [];
        $ids  = array_column(array_filter($rows, fn ($e) => $e->type === 'mail'), 'ref_id');
        $mail = $ids ? array_column(crm('mails')->whereIn('id', $ids)->findAll(), null, 'id') : [];
        foreach ($rows as $e) {
            $e->mail = $e->type === 'mail' ? $mail[$e->ref_id] ?? null : null;
            $e->msg = $e->type === 'message' ? $msg[$e->ref_id] ?? null : null;
        }

        return $rows;
    }
}
