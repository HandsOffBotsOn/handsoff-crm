<?php

namespace Modules\Crm\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use OneShot\Core\Controllers\App;
use RuntimeException;

/** Общее для разделов CRM: свой плотный макет, ответы действиям и проверка доступа. */
abstract class Crm extends App
{
    protected string $layout = 'Crm::layout';

    public function initController($request, $response, $logger): void
    {
        parent::initController($request, $response, $logger);
        helper(['oneshot', 'crm']);
    }

    protected function page(string $view, string $title, string $section, array $data = []): string
    {
        return $this->render('Crm::' . $view, $data + ['title' => $title, 'section' => $section, 'me' => Access::me(), 'boss' => Access::boss(), 'staff' => Access::staff(), 'stages' => Deals::stages()]);
    }

    /** Действие: ошибка словами вместо страницы с кодом. Возврат - массив для браузера. */
    protected function act(callable $do): ResponseInterface
    {
        if (! in_array($this->request->getHeaderLine('Sec-Fetch-Site'), ['', 'same-origin', 'none'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Запрос пришёл с другого сайта']);
        }
        try {
            return $this->response->setJSON(['ok' => true] + ((array) $do()));
        } catch (RuntimeException $e) {
            return $this->response->setJSON(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    protected function in(string $key, string $default = ''): string
    {
        $v = $this->request->getPost($key);

        return is_string($v) ? $v : $default;
    }

    protected function deal(int $id): object
    {
        $deal = crm('deals')->find($id);
        if (! $deal) {
            throw PageNotFoundException::forPageNotFound('Сделки нет');
        }

        return $deal;
    }

    /** Сделка для изменения: чужую менеджер не трогает */
    protected function mine(int $id): object
    {
        $deal = $this->deal($id);
        Access::sees($deal) || throw new RuntimeException('Нет доступа: это сделка другого менеджера');

        return $deal;
    }

    protected function denied(string $section = 'deals'): string
    {
        $this->response->setStatusCode(403);

        return $this->page('denied', 'Нет доступа', $section);
    }
}
