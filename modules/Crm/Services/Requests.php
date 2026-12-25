<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Неразобранное: заявка с формы или первое сообщение в чат. Видят все менеджеры, кто принял - тот и ведёт. */
class Requests
{
    public const SOURCES = ['form' => 'Заявка с сайта', 'telegram' => 'Telegram'];
    public const FIELDS  = ['contact' => 'Имя', 'company' => 'Компания', 'phone' => 'Телефон', 'email' => 'Почта', 'service' => 'Что снимаем', 'comment' => 'Комментарий'];

    public static function open(): array
    {
        return crm('requests')->where('status', 'new')->orderBy('id DESC')->findAll();
    }

    public static function add(array $in): int
    {
        return crm('requests')->add($in + ['status' => 'new']);
    }

    /** Заявка становится сделкой, контактом и компанией */
    public static function accept(int $id, int $by): object
    {
        $r = crm('requests')->find($id) ?? throw new RuntimeException('Заявка не найдена');
        if ($r->status !== 'new') {
            throw new RuntimeException($r->user_id ? 'Заявку уже принял ' . Access::name($r->user_id) : 'Заявка уже разобрана');
        }
        // Два менеджера нажали разом: заявку получает первый
        crm('requests')->builder()->where(['id' => $id, 'status' => 'new'])->update(['status' => 'accepted', 'user_id' => $by, 'updated_at' => date('Y-m-d H:i:s')]);
        if (db_connect()->affectedRows() !== 1) {
            throw new RuntimeException('Заявку уже принял другой менеджер');
        }
        $form = $r->form_id ? crm('forms')->find($r->form_id) : null;
        $deal = Deals::create(['title' => self::SOURCES[$r->source] . ': ' . ($r->company ?: $r->contact), 'company' => $r->company, 'contact' => $r->contact, 'phone' => $r->phone, 'email' => $r->email, 'user_id' => $by, 'contact_id' => $r->chat_id ? crm('chats')->find($r->chat_id)->contact_id ?? null : null, 'source' => self::SOURCES[$r->source], 'stage_id' => $form->stage_id ?? null], $by);
        if ($r->comment && $r->source === 'form') {
            Feed::add('note', $deal, $by, ['text' => 'Из заявки: ' . $r->comment]);
        }
        $form && $form->tags && Deals::tags($deal->id, explode(',', $form->tags), $by);
        $r->chat_id && Chats::attach($r->chat_id, $deal);
        crm('requests')->update($id, ['deal_id' => $deal->id]);

        return $deal;
    }

    public static function decline(int $id, int $by): void
    {
        $r = crm('requests')->find($id);
        $r && $r->status === 'new' || throw new RuntimeException('Заявка уже разобрана');
        crm('requests')->update($id, ['status' => 'declined', 'user_id' => $by]);
    }
}
