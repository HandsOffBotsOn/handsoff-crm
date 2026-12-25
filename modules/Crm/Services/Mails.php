<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Письма через Resend: ставятся в очередь, уходят фоном, след остаётся в ленте сделки. */
class Mails
{
    public static function key(): string
    {
        return (string) getenv('RESEND_API_KEY');
    }

    public static function boss(): string
    {
        return env('CRM_MAIL_TO') ?: (array_values(array_filter(Access::staff(), fn ($u) => $u->role === 'admin'))[0]->email ?? '');
    }

    /** {сделка} {компания} {контакт} {сумма} {менеджер} {этап} */
    public static function fill(string $text, object $deal): string
    {
        return strtr($text, [
            '{сделка}' => $deal->title, '{сумма}' => str_replace("\u{00A0}", ' ', crm_money($deal->budget)), '{менеджер}' => Access::name($deal->user_id), '{этап}' => Deals::stages()[$deal->stage_id]->name ?? '',
            '{компания}' => $deal->company_id ? crm('companies')->find($deal->company_id)->name : 'без компании', '{контакт}' => $deal->contact_id ? crm('contacts')->find($deal->contact_id)->name : 'Клиент',
        ]);
    }

    public static function queue(object $deal, string $email, string $subject, string $body, ?int $by): int
    {
        filter_var($email, FILTER_VALIDATE_EMAIL) || throw new RuntimeException('У клиента не указана почта');
        trim($subject) !== '' && trim($body) !== '' || throw new RuntimeException('Напишите тему и текст письма');
        $id = crm('mails')->add(['deal_id' => $deal->id, 'user_id' => $by, 'email' => $email, 'subject' => mb_substr(self::fill($subject, $deal), 0, 190), 'body' => self::fill($body, $deal)]);
        Feed::add('mail', $deal, $by, ['text' => mb_substr(self::fill($subject, $deal), 0, 190), 'ref_id' => $id]);

        return $id;
    }

    public static function flush(): void
    {
        foreach (crm('mails')->where(['status' => 'queued', 'dir' => 'out'])->orderBy('id')->findAll(10) as $m) {
            try {
                $allow = array_filter(array_map('trim', explode(',', (string) env('CRM_MAIL_ALLOW'))));
                if ($allow && ! in_array($m->email, $allow, true)) {
                    throw new RuntimeException('Адрес не разрешён: пока письма уходят только руководителю');
                }
                $r = Http::json((getenv('CRM_RESEND_URL') ?: 'https://api.resend.com') . '/emails', ['from' => crm_brand() . ' <' . (env('CRM_MAIL_FROM') ?: 'onboarding@resend.dev') . '>', 'to' => [$m->email], 'subject' => $m->subject, 'html' => self::html($m), 'text' => $m->body], ['Authorization: Bearer ' . self::key(), 'Idempotency-Key: rakurs-' . $m->id . '-' . strtotime($m->created_at)]);
                crm('mails')->update($m->id, ['status' => 'sent', 'external_id' => $r['id'] ?? null, 'error' => null]);
            } catch (RuntimeException $e) {
                crm('mails')->update($m->id, ['status' => 'error', 'error' => mb_substr($e->getMessage(), 0, 190)]);
            }
        }
    }

    /** Строки вида «Сумма: 120 000 ₽» становятся таблицей, остальное абзацами */
    private static function html(object $m): string
    {
        $out = '';
        foreach (preg_split('/\n{2,}/', $m->body) as $block) {
            $lines = explode("\n", $block);
            $out .= count($lines) > 1 && ! array_filter($lines, fn ($l) => ! preg_match('/^[^:]{2,20}: .+/u', $l))
                ? '<table cellpadding="0" cellspacing="0" style="margin:12px 0">' . implode('', array_map(fn ($l) => '<tr><td style="padding:5px 24px 5px 0;color:#7b858b">' . esc(strstr($l, ':', true)) . '</td><td style="padding:5px 0;font-weight:600">' . esc(trim(substr(strstr($l, ':'), 1))) . '</td></tr>', $lines)) . '</table>'
                : '<p style="margin:0 0 12px">' . nl2br(esc($block)) . '</p>';
        }

        return '<div style="font:16px/1.45 Segoe UI,Arial,sans-serif;color:#24292d;max-width:560px"><p style="margin:0 0 18px;padding:10px 14px;background:#20282b;color:#fff;font-weight:700">' . esc(crm_brand()) . '</p>' . $out . '</div>';
    }
}
