<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Chats;
use RuntimeException;

/** Раздел чатов: диалоги, переписка и сделка рядом. */
class Chat extends Crm
{
    public function index(int $id = 0): string
    {
        $f    = array_filter($this->request->getGet(['show', 'q']) ?? []);
        $list = Chats::list($f);
        $chat = $id ? crm('chats')->find($id) : null;
        if ($chat && ! Chats::sees($chat)) {
            return $this->denied('chats');
        }
        $row = $chat ? (array_values(array_filter($list, fn ($c) => $c->id == $id))[0] ?? array_values(array_filter(array_merge(Chats::list(), Chats::list(['show' => 'closed'])), fn ($c) => $c->id == $id))[0] ?? null) : null;

        return $this->page('chats/index', 'Чаты', 'chats', ['f' => $f, 'list' => $list, 'chat' => $row, 'messages' => $row ? crm('messages')->where('chat_id', $id)->orderBy('id')->findAll() : [], 'ready' => Chats::token() !== '']);
    }

    public function send(int $id)
    {
        return $this->act(function () use ($id) {
            Chats::reply($id, $this->in('message'), Access::me()->id);

            return [];
        });
    }

    public function mark(int $id, string $what)
    {
        return $this->act(function () use ($id, $what) {
            $c = crm('chats')->find($id);
            $c && Chats::sees($c) || throw new RuntimeException('Нет доступа');
            crm('chats')->update($id, $what === 'close' ? ['closed' => (int) ! $c->closed, 'waiting' => 0] : ['starred' => (int) ! $c->starred]);

            return $what === 'close' ? ['toast' => $c->closed ? 'Диалог открыт' : 'Диалог закрыт'] : [];
        });
    }
}
