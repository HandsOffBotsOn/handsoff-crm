<?php

namespace Modules\Crm\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Importer;
use Modules\Crm\Services\Requests;
use Modules\Crm\Services\Sheet;
use RuntimeException;

/** Откуда берутся сделки: заявки с формы, таблица и выгрузка обратно. */
class Incoming extends Crm
{
    public function accept(int $id)
    {
        return $this->act(function () use ($id) {
            $deal = Requests::accept($id, Access::me()->id);

            return ['toast' => 'Сделка создана', 'id' => $deal->id];
        });
    }

    public function decline(int $id)
    {
        return $this->act(function () use ($id) {
            Requests::decline($id, Access::me()->id);

            return ['toast' => 'Заявка отклонена'];
        });
    }

    /** Форма на сайте студии, без входа */
    public function form(string $slug = 'zayavka')
    {
        $form = crm('forms')->where('slug', $slug)->first() ?? throw PageNotFoundException::forPageNotFound('Формы нет');
        $form->fields = json_decode($form->fields, true);
        $in = $errors = [];
        $sent = false;
        if ($this->request->is('post')) {
            foreach ($form->fields as [$name, $need]) {
                $in[$name] = trim(mb_substr((string) $this->request->getPost($name), 0, 1000));
                if ($need && $in[$name] === '') {
                    $errors[$name] = 'Заполните это поле';
                }
            }
            if (empty($errors['phone']) && ($in['phone'] ?? '') !== '' && ! crm_phone($in['phone'])) {
                $errors['phone'] = 'В номере не хватает цифр';
            }
            if (($in['email'] ?? '') !== '' && ! filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Проверьте адрес почты';
            }
            if (! $errors && ! service('throttler')->check('form' . md5($this->request->getIPAddress()), 10, MINUTE)) {
                $errors['comment'] = 'Слишком много заявок подряд, попробуйте через минуту';
            }
            if (! $errors) {
                $service = $in['service'] ?? '';
                unset($in['service']);
                $in['comment'] = trim(($service ? $service . '. ' : '') . ($in['comment'] ?? ''));
                Requests::add($in + ['source' => 'form', 'form_id' => $form->id]);
                $sent = true;
            }
        }

        return render('Crm::requests/form', ['form' => $form, 'in' => $in, 'errors' => $errors, 'sent' => $sent, 'services' => crm('services')->map([], 'sort')]);
    }

    private function file(string $token): string
    {
        $path = WRITEPATH . 'uploads/import-' . preg_replace('/\W/', '', $token) . '.xlsx';

        return is_file($path) ? $path : throw new RuntimeException('Загрузите таблицу ещё раз');
    }

    public function import()
    {
        if (! Access::boss()) {
            return $this->denied();
        }
        $data = ['step' => 'file', 'error' => session()->getFlashdata('error'), 'done' => session()->getFlashdata('done')];
        if ($token = (string) $this->request->getGet('f')) {
            try {
                $sheet = Sheet::read($this->file($token));
                $map   = $this->request->getGet('m');
                $map   = is_array($map) ? array_filter($map) : Importer::guess($sheet[0] ?? []);
                $rows  = Importer::rows($sheet, $map);
                in_array('title', $map, true) && in_array('stage', $map, true) || $data['error'] = 'Укажите столбцы с названием сделки и этапом';
                $data = ['step' => 'check', 'token' => $token, 'name' => session('import_name'), 'sheet' => $sheet, 'map' => $map, 'plan' => $rows ? Importer::preview($rows) : ['rows' => 0, 'new' => 0, 'old' => 0, 'companies' => 0, 'sum' => 0]] + $data;
            } catch (RuntimeException $e) {
                $data['error'] = $e->getMessage();
            }
        }

        return $this->page('requests/import', 'Импорт', 'deals', $data);
    }

    public function upload()
    {
        $f = $this->request->getFile('file');
        if (! Access::boss() || ! $f || ! $f->isValid() || strtolower($f->getClientExtension()) !== 'xlsx') {
            return redirect()->to('/app/import')->with('error', 'Нужна таблица xlsx');
        }
        $token = bin2hex(random_bytes(8));
        $f->move(WRITEPATH . 'uploads', "import-$token.xlsx");
        session()->set('import_name', pathinfo($f->getClientName(), PATHINFO_FILENAME));

        return redirect()->to('/app/import?f=' . $token);
    }

    public function load()
    {
        $token = $this->in('f');
        if (! Access::boss()) {
            return redirect()->to('/app/deals');
        }
        try {
            $path = $this->file($token);
            $map  = array_filter((array) $this->request->getPost('m'));
            $done = Importer::load(Importer::rows(Sheet::read($path), $map), Access::me()->id, session('import_name') ?: 'таблица');
            unlink($path);

            return redirect()->to('/app/import')->with('done', $done);
        } catch (RuntimeException $e) {
            return redirect()->to('/app/import?f=' . $token)->with('error', $e->getMessage());
        }
    }

    public function export()
    {
        if (! Access::can('export')) {
            return $this->denied();
        }
        $f = array_filter($this->request->getGet(['q', 'stage', 'user', 'tag', 'from', 'to', 'task', 'reason', 'kind', 'company', 'contact', 'pipeline']) ?? []);

        return $this->response->download('Сделки ' . date('d.m.Y') . '.xlsx', Sheet::make(Importer::export(Deals::find($f))), true);
    }
}
