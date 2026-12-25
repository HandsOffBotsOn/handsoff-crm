<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use RuntimeException;

/** Списки: услуги студии с ценами. */
class Lists extends Crm
{
    public function index(): string
    {
        $used = array_column(crm('deal_services')->select('service_id, SUM(qty) n, SUM(qty * price) total')->groupBy('service_id')->findAll(), null, 'service_id');

        return $this->page('lists', 'Списки', 'lists', ['rows' => crm('services')->map([], 'sort'), 'used' => $used]);
    }

    public function save(int $id = 0)
    {
        return $this->act(function () use ($id) {
            Access::boss() || throw new RuntimeException('Цены меняет руководитель');
            $in = $this->request->getPost(['category', 'name', 'price', 'note']);
            if ($id) {
                $name = $this->in('name');
                in_array($name, ['category', 'title', 'price', 'note'], true) || throw new RuntimeException('Нет такого поля');
                $v = trim($this->in('value'));
                crm('services')->update($id, [$name === 'title' ? 'name' : $name => $name === 'price' ? (int) preg_replace('/\D/', '', $v) : $v]);

                return [];
            }
            trim($in['name']) !== '' || throw new RuntimeException('Напишите название услуги');
            crm('services')->add(['category' => trim($in['category']) ?: 'Прочее', 'name' => trim($in['name']), 'price' => (int) preg_replace('/\D/', '', $in['price']), 'note' => $in['note'], 'sort' => 100]);

            return ['toast' => 'Услуга добавлена', 'close' => true];
        });
    }

    public function drop(int $id)
    {
        return $this->act(function () use ($id) {
            Access::boss() || throw new RuntimeException('Услуги удаляет руководитель');
            crm('deal_services')->where('service_id', $id)->countAllResults() && throw new RuntimeException('Услуга есть в сделках, удалить её нельзя');
            crm('services')->delete($id);

            return ['toast' => 'Услуга удалена'];
        });
    }
}
