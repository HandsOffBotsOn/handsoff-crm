<?php

namespace Modules\Crm\Services;

/** Счётчики меню и отпечаток состояния: браузер спрашивает его раз в две секунды и обновляет экран, если что-то пришло. */
class Pulse
{
    public static function state(): array
    {
        $late = Access::scope(crm('tasks')->where('done_at', null)->where('due_at <=', date('Y-m-d 23:59:59')))->countAllResults();
        $last = crm('events')->selectMax('id')->first()->id ?? 0;

        $req  = crm('requests')->where('status', 'new')->countAllResults();

        $wait = count(Chats::list(['show' => 'waiting']));
        $msg  = crm('messages')->select("SUM(status = 'queued') at, COUNT(*) n")->first();

        $post = crm('mails')->select("SUM(status = 'queued') q, SUM(status = 'error') e")->first();

        return ['chats' => $wait ?: null, 'deals' => $req ?: null, 'tasks' => $late ?: null, 'key' => md5($last . '-' . $late . '-' . $req . '-' . $msg->at . $msg->n . '-' . $wait . '-' . $post->q . '-' . $post->e)];
    }
}
