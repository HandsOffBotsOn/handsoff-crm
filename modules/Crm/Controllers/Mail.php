<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Mails;
use RuntimeException;

/** Почта: письма по сделкам и шаблоны. */
class Mail extends Crm
{
    public function index(): string
    {
        $b = Access::scope(crm('mails')->select('crm_mails.*, d.title deal, c.name company')->join('crm_deals d', 'd.id = crm_mails.deal_id', 'left')->join('crm_companies c', 'c.id = d.company_id', 'left'), 'd.user_id');
        $q = trim((string) $this->request->getGet('q'));
        $q && $b->groupStart()->like('subject', $q)->orLike('crm_mails.email', $q)->orLike('d.title', $q)->orLike('c.name', $q)->groupEnd();
        $rows = $b->orderBy('crm_mails.id DESC')->findAll(300);
        $id   = (int) $this->request->getGet('id') ?: ($rows[0]->id ?? 0);

        return $this->page('mail/index', 'Почта', 'mail', ['tab' => $this->request->getGet('tab') === 'templates' ? 'templates' : 'letters', 'rows' => $rows, 'q' => $q, 'open' => array_values(array_filter($rows, fn ($r) => $r->id == $id))[0] ?? null, 'templates' => crm('templates')->map(), 'ready' => Mails::key() !== '']);
    }

    public function write(int $id)
    {
        return $this->act(function () use ($id) {
            $deal = $this->mine($id);
            Mails::queue($deal, (string) (crm('contacts')->find($deal->contact_id ?? 0)->email ?? ''), $this->in('subject'), $this->in('body'), Access::me()->id);

            return ['toast' => 'Письмо отправляется'];
        });
    }

    public function again(int $id)
    {
        return $this->act(function () use ($id) {
            $m = crm('mails')->find($id);
            $m && $this->mine((int) $m->deal_id) && $m->status === 'error' || throw new RuntimeException('Письмо уже отправлено');
            crm('mails')->update($id, ['status' => 'queued', 'error' => null]);

            return ['toast' => 'Отправляем ещё раз'];
        });
    }

    public function template(int $id = 0)
    {
        return $this->act(function () use ($id) {
            Access::boss() || throw new RuntimeException('Шаблоны меняет руководитель');
            $in = array_map('trim', $this->request->getPost(['name', 'subject', 'body']));
            min(array_map('mb_strlen', $in)) > 0 || throw new RuntimeException('Заполните название, тему и текст');
            $id ? crm('templates')->update($id, $in) : crm('templates')->add($in);

            return ['toast' => 'Шаблон сохранён'];
        });
    }

    public function dropTemplate(int $id)
    {
        return $this->act(function () use ($id) {
            Access::boss() || throw new RuntimeException('Шаблоны меняет руководитель');
            crm('rules')->like('data', '"template":"' . $id . '"')->countAllResults() && throw new RuntimeException('Шаблон стоит в Digital воронке, сначала уберите его оттуда');
            crm('templates')->delete($id);

            return ['toast' => 'Шаблон удалён'];
        });
    }
}
