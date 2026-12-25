<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Переписка с клиентами. Бот сам спрашивает Telegram о новых сообщениях, поэтому сервер в интернете не нужен. */
class Chats
{
    public static function token(): string
    {
        return (string) getenv('TELEGRAM_BOT_TOKEN');
    }

    private static function api(string $method, array $data, int $timeout = 20): array
    {
        return Http::json((getenv('CRM_TELEGRAM_URL') ?: 'https://api.telegram.org') . '/bot' . self::token() . '/' . $method, $data, [], $timeout)['result'] ?? [];
    }

    /** Группа руководителей. Пусто - уведомления выключены. */
    public static function leadersChat(): string
    {
        return (string) getenv('TELEGRAM_LEADERS_CHAT');
    }

    /** Написать в группу руководителей */
    public static function leaders(string $text): void
    {
        self::api('sendMessage', ['chat_id' => self::leadersChat(), 'text' => $text]);
    }

    /** Новые сообщения из Telegram. Место чтения хранится в базе и переживает перезапуск. */
    public static function poll(int $wait = 1): int
    {
        $state = crm('state')->where('name', 'telegram')->first() ?? crm('state')->addGet(['name' => 'telegram', 'value' => '0']);
        $new   = self::api('getUpdates', ['offset' => (int) $state->value, 'timeout' => $wait, 'allowed_updates' => ['message']], $wait + 15);
        foreach ($new as $u) {
            if (($u['message']['chat']['type'] ?? '') === 'private') {
                self::receive($u['message']);
            }
            crm('state')->update($state->id, ['value' => $u['update_id'] + 1]);
        }

        return count($new);
    }

    private static function receive(array $m): void
    {
        $text = $m['text'] ?? trim((isset($m['photo']) ? 'Фото. ' : (isset($m['voice']) ? 'Голосовое сообщение. ' : (isset($m['document']) ? 'Файл: ' . ($m['document']['file_name'] ?? '') . '. ' : 'Вложение. '))) . ($m['caption'] ?? ''));
        if (str_starts_with($text, '/start')) {
            self::api('sendMessage', ['chat_id' => $m['chat']['id'], 'text' => 'Здравствуйте! Это ' . crm_brand() . '. Напишите, что вас интересует, менеджер ответит здесь.']);

            return;
        }
        $ext  = (string) $m['chat']['id'];
        $name = trim(($m['from']['first_name'] ?? '') . ' ' . ($m['from']['last_name'] ?? '')) ?: 'Клиент';
        $chat = crm('chats')->where(['channel' => 'telegram', 'external_id' => $ext])->first() ?? crm('chats')->addGet(['external_id' => $ext, 'name' => $name, 'username' => $m['from']['username'] ?? null]);
        if (crm('messages')->where(['chat_id' => $chat->id, 'dir' => 'in', 'external_id' => $m['message_id']])->countAllResults()) {
            return;
        }
        $id = crm('messages')->add(['chat_id' => $chat->id, 'dir' => 'in', 'text' => $text, 'external_id' => $m['message_id']]);
        crm('chats')->update($chat->id, ['waiting' => 1, 'closed' => 0, 'last_text' => mb_substr($text, 0, 190), 'last_at' => date('Y-m-d H:i:s')]);
        $deal = $chat->deal_id ? crm('deals')->find($chat->deal_id) : null;
        if ($deal && Deals::stages()[$deal->stage_id]->kind === 'open') {
            self::event($deal, $id, 'in', $text, null);
        } elseif (! crm('requests')->where(['chat_id' => $chat->id, 'status' => 'new'])->countAllResults()) {
            Requests::add(['source' => 'telegram', 'chat_id' => $chat->id, 'contact' => $name, 'comment' => $text]);
        }
    }

    private static function event(object $deal, int $id, string $dir, string $text, ?int $by, ?string $at = null): void
    {
        Feed::add('message', $deal, $by, ['text' => $text, 'was' => $dir, 'ref_id' => $id] + ($at ? ['created_at' => $at] : []));
    }

    /** Обращение приняли: диалог привязан к сделке, прежние сообщения встают в её ленту */
    public static function attach(int $chatId, object $deal): void
    {
        $chat = crm('chats')->find($chatId);
        crm('chats')->update($chatId, ['deal_id' => $deal->id, 'contact_id' => $deal->contact_id, 'user_id' => $deal->user_id]);
        $seen = array_column(crm('events')->select('ref_id')->where('type', 'message')->findAll(), 'ref_id');
        foreach (crm('messages')->where('chat_id', $chat->id)->findAll() as $m) {
            in_array($m->id, $seen) || self::event($deal, $m->id, $m->dir, $m->text, $m->user_id, $m->created_at);
        }
    }

    /** Ответ клиенту ложится в очередь, отправляет его фоновая команда */
    public static function reply(int $chatId, string $text, int $by): void
    {
        $text = trim($text);
        $text !== '' || throw new RuntimeException('Напишите сообщение');
        $chat = crm('chats')->find($chatId) ?? throw new RuntimeException('Диалог не найден');
        self::sees($chat) || throw new RuntimeException('Нет доступа: диалог ведёт другой менеджер');
        $id   = crm('messages')->add(['chat_id' => $chatId, 'dir' => 'out', 'text' => $text, 'user_id' => $by, 'status' => 'queued']);
        crm('chats')->update($chatId, ['waiting' => 0, 'last_text' => mb_substr($text, 0, 190), 'last_at' => date('Y-m-d H:i:s')]);
        if ($chat->deal_id && $deal = crm('deals')->find($chat->deal_id)) {
            self::event($deal, $id, 'out', $text, $by);
        }
    }

    public static function flush(): void
    {
        foreach (crm('messages')->where('status', 'queued')->orderBy('id')->findAll(20) as $m) {
            try {
                $r = self::api('sendMessage', ['chat_id' => crm('chats')->find($m->chat_id)->external_id, 'text' => $m->text]);
                crm('messages')->update($m->id, ['status' => 'sent', 'external_id' => $r['message_id'] ?? null, 'error' => null]);
            } catch (RuntimeException $e) {
                crm('messages')->update($m->id, ['status' => 'error', 'error' => mb_substr($e->getMessage(), 0, 190)]);
            }
        }
    }

    /** Свой диалог или ещё ничей */
    public static function sees(object $chat): bool
    {
        return Access::all() || ! $chat->user_id || $chat->user_id == Access::me()->id;
    }

    public static function list(array $f = []): array
    {
        $b = crm('chats')->select('crm_chats.*, d.title deal, d.stage_id, d.budget, d.user_id owner, c.name company, p.name contact, r.id request_id')
            ->join('crm_deals d', 'd.id = crm_chats.deal_id', 'left')->join('crm_companies c', 'c.id = d.company_id', 'left')->join('crm_contacts p', 'p.id = crm_chats.contact_id', 'left')
            ->join('crm_requests r', "r.chat_id = crm_chats.id AND r.status = 'new'", 'left');
        if (! Access::all()) {
            $b->groupStart()->where('crm_chats.user_id', Access::me()->id)->orWhere('crm_chats.user_id', null)->groupEnd();
        }
        match ($f['show'] ?? '') { 'waiting' => $b->where('waiting', 1)->where('closed', 0), 'closed' => $b->where('closed', 1), 'starred' => $b->where('starred', 1), default => $b->where('closed', 0) };
        if (! empty($f['q'])) {
            $b->groupStart()->like('crm_chats.name', $f['q'])->orLike('crm_chats.last_text', $f['q'])->orLike('d.title', $f['q'])->orLike('c.name', $f['q'])->groupEnd();
        }

        return $b->orderBy('last_at DESC')->findAll(200);
    }
}
