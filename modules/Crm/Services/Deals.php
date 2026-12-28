<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Всё, что меняет сделку. Контроллеры, форма, импорт, бот и правила воронки ходят только сюда. */
class Deals
{
    private static ?array $stages = null;

    public static function stages(): array
    {
        return self::$stages ??= crm('stages')->map([], 'sort');
    }

    public static function forget(): void
    {
        self::$stages = null;
    }

    public static function first(): object
    {
        return array_values(self::stages())[0];
    }

    public static function stageByKind(string $kind): object
    {
        foreach (self::stages() as $s) {
            if ($s->kind === $kind) {
                return $s;
            }
        }
        throw new RuntimeException('Нет этапа ' . $kind);
    }

    public static function get(int $id): object
    {
        return crm('deals')->find($id) ?? throw new RuntimeException('Сделка не найдена');
    }

    /** Новая сделка. company и contact можно передать названием: найдём прежних или заведём. */
    public static function create(array $in, ?int $by): object
    {
        $title = trim($in['title'] ?? '');
        if ($title === '') {
            throw new RuntimeException('Напишите название сделки');
        }
        $owner   = (int) ($in['user_id'] ?? $by ?? 0) ?: null;
        $company = ! empty($in['company_id']) ? crm('companies')->find($in['company_id']) : self::company($in['company'] ?? '', $owner);
        $contact = ! empty($in['contact_id']) ? crm('contacts')->find($in['contact_id']) : self::contact(['name' => $in['contact'] ?? '', 'phone' => $in['phone'] ?? '', 'email' => $in['email'] ?? '', 'position' => $in['position'] ?? '', 'company_id' => $company->id ?? null, 'user_id' => $owner]);
        if (! $company && $contact && $contact->company_id) {
            $company = crm('companies')->find($contact->company_id);
        }
        if (! $contact && $company) {
            $contact = crm('contacts')->where('company_id', $company->id)->first();
        }
        $stage  = self::stages()[(int) ($in['stage_id'] ?? 0)] ?? self::first();
        $budget = (int) preg_replace('/\D/', '', (string) ($in['budget'] ?? ''));
        $deal   = crm('deals')->addGet(['title' => $title, 'stage_id' => $stage->id, 'budget' => $budget, 'budget_manual' => $budget > 0 ? 1 : 0, 'company_id' => $company->id ?? null, 'contact_id' => $contact->id ?? null, 'user_id' => $owner, 'source' => $in['source'] ?? 'Вручную', 'stage_at' => date('Y-m-d H:i:s')]);
        Feed::add('create', $deal, $by, ['text' => 'Сделка создана', 'now' => $deal->source]);
        Digital::fire($deal->id, 'create');

        return self::get($deal->id);
    }

    public static function company(string $name, ?int $owner, array $more = []): ?object
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        return crm('companies')->where('name', $name)->first() ?? crm('companies')->addGet(['name' => $name, 'user_id' => $owner] + $more);
    }

    /** Тот же телефон или почта - тот же человек: второй контакт не заводим. */
    public static function contact(array $in): ?object
    {
        $in  = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $in);
        $key = crm_phone($in['phone'] ?? '');
        $old = $key ? crm('contacts')->where('phone_key', $key)->first() : null;
        $old ??= ! empty($in['email']) ? crm('contacts')->where('email', $in['email'])->first() : null;
        if ($old) {
            $add = array_filter($in, fn ($v, $k) => $v && empty($old->$k), ARRAY_FILTER_USE_BOTH);
            if ($add) {
                crm('contacts')->update($old->id, $add + ['phone_key' => $old->phone_key ?: $key]);
            }

            return crm('contacts')->find($old->id);
        }
        if (empty($in['name']) && ! $key) {
            return null;
        }

        return crm('contacts')->addGet(['name' => $in['name'] ?: $in['phone'], 'phone_key' => $key] + array_map(fn ($v) => $v === '' ? null : $v, $in));
    }

    public static function move(int $id, int $stageId, ?int $by, ?int $reasonId = null): void
    {
        $deal = self::get($id);
        $to   = self::stages()[$stageId] ?? throw new RuntimeException('Такого этапа нет');
        $from = self::stages()[$deal->stage_id] ?? null;
        if ($deal->stage_id == $stageId) {
            return;
        }
        if ($to->kind === 'lost' && ! $reasonId) {
            throw new RuntimeException('Выберите причину отказа');
        }
        self::required($deal, $to);
        $set = ['stage_id' => $stageId, 'stage_at' => date('Y-m-d H:i:s'), 'closed_at' => $to->kind === 'open' ? null : date('Y-m-d H:i:s'), 'reason_id' => null, 'lost_stage_id' => null];
        if ($to->kind === 'lost') {
            $set = ['reason_id' => $reasonId, 'lost_stage_id' => $deal->stage_id] + $set;
        }
        crm('deals')->update($id, $set);
        $why = $to->kind === 'lost' ? 'Причина: ' . (crm('reasons')->find($reasonId)->name ?? '') : null;
        Feed::add('stage', $deal, $by, ['was' => $from->name ?? '', 'now' => $to->name, 'text' => $why]);
        Digital::fire($id, 'enter');
    }

    /** Поля, обязательные с этого этапа */
    private static function required(object $deal, object $to): void
    {
        if ($to->kind !== 'open') {
            return;
        }
        $need = array_filter(crm('fields')->findAll(), fn ($f) => $f->required_stage_id && isset(self::stages()[$f->required_stage_id]) && self::stages()[$f->required_stage_id]->sort <= $to->sort);
        if ($need && class_exists(\Modules\Amo\Services\Bridge::class)) {
            $need = array_filter($need, fn ($field) => \Modules\Amo\Services\Bridge::pipeline($field->required_stage_id) === \Modules\Amo\Services\Bridge::pipeline($to->id));
        }
        if (! $need) {
            return;
        }
        $have = array_column(crm('field_values')->where('deal_id', $deal->id)->where('value !=', '')->findAll(), 'field_id');
        foreach ($need as $f) {
            if (! in_array($f->id, $have)) {
                throw new RuntimeException('Заполните поле «' . $f->name . '»: без него сделку в «' . $to->name . '» не перевести');
            }
        }
    }

    public static function field(int $id, string $name, string $value, ?int $by): void
    {
        $deal  = self::get($id);
        $value = trim($value);
        $label = ['title' => 'Название', 'budget' => 'Бюджет', 'user_id' => 'Ответственный', 'source' => 'Источник'][$name] ?? throw new RuntimeException('Нет такого поля');
        [$was, $now] = [(string) $deal->$name, $value];
        if ($name === 'title' && $value === '') {
            throw new RuntimeException('Название не может быть пустым');
        }
        $set = [$name => $value];
        if ($name === 'budget') {
            $n   = (int) preg_replace('/\D/', '', $value);
            $set = ['budget' => $n, 'budget_manual' => $value === '' ? 0 : 1];
            crm('deals')->update($id, $set);
            if ($value === '') {
                self::recount($id);
            }
            [$was, $now] = [crm_money($deal->budget), crm_money(self::get($id)->budget)];
        } elseif ($name === 'user_id') {
            if ($by !== null && ! Access::can('assign')) {
                throw new RuntimeException('Передать сделку может только руководитель');
            }
            [$was, $now] = [Access::name($deal->user_id), Access::name($value)];
            crm('deals')->update($id, $set);
            crm('chats')->builder()->where('deal_id', $id)->update(['user_id' => (int) $value]);
        } else {
            crm('deals')->update($id, $set);
        }
        if ($was !== $now) {
            Feed::add('field', $deal, $by, ['text' => $label, 'was' => mb_substr($was, 0, 190), 'now' => mb_substr($now, 0, 190)]);
        }
    }

    public static function custom(int $id, int $fieldId, string $value, ?int $by): void
    {
        $deal = self::get($id);
        $f    = crm('fields')->find($fieldId) ?? throw new RuntimeException('Нет такого поля');
        $old  = crm('field_values')->where(['deal_id' => $id, 'field_id' => $fieldId])->first();
        $value = trim($value);
        if (($old->value ?? '') === $value) {
            return;
        }
        $old ? crm('field_values')->update($old->id, ['value' => $value]) : crm('field_values')->add(['deal_id' => $id, 'field_id' => $fieldId, 'value' => $value]);
        $show = fn ($v) => $f->type === 'date' && $v ? crm_date($v, false) : ($f->type === 'flag' ? ($v ? 'Да' : 'Нет') : (string) $v);
        Feed::add('field', $deal, $by, ['text' => $f->name, 'was' => $show($old->value ?? ''), 'now' => mb_substr($show($value), 0, 190)]);
    }

    public static function addService(int $id, int $serviceId, ?int $by, int $qty = 1): void
    {
        $deal = self::get($id);
        $s    = crm('services')->find($serviceId) ?? throw new RuntimeException('Выберите услугу');
        $old  = crm('deal_services')->where(['deal_id' => $id, 'service_id' => $serviceId])->first();
        $old ? crm('deal_services')->update($old->id, ['qty' => $old->qty + $qty]) : crm('deal_services')->add(['deal_id' => $id, 'service_id' => $serviceId, 'qty' => $qty, 'price' => $s->price]);
        self::recount($id);
        Feed::add('service', $deal, $by, ['text' => 'Добавлена услуга: ' . $s->name, 'was' => crm_money($deal->budget), 'now' => crm_money(self::get($id)->budget)]);
    }

    public static function setQty(int $id, int $rowId, int $qty, ?int $by): void
    {
        $deal = self::get($id);
        $row  = crm('deal_services')->where('deal_id', $id)->find($rowId) ?? throw new RuntimeException('Услуги нет в сделке');
        $s    = crm('services')->find($row->service_id);
        $qty > 0 ? crm('deal_services')->update($rowId, ['qty' => $qty]) : crm('deal_services')->delete($rowId);
        self::recount($id);
        Feed::add('service', $deal, $by, ['text' => ($qty > 0 ? 'Количество: ' : 'Убрана услуга: ') . ($s->name ?? '') . ($qty > 0 ? ' × ' . $qty : ''), 'was' => crm_money($deal->budget), 'now' => crm_money(self::get($id)->budget)]);
    }

    /** Сумма складывается из услуг, пока её не поставили руками. */
    public static function recount(int $id): void
    {
        $deal = self::get($id);
        if ($deal->budget_manual) {
            return;
        }
        $sum = 0;
        foreach (crm('deal_services')->where('deal_id', $id)->findAll() as $r) {
            $sum += $r->qty * $r->price;
        }
        crm('deals')->update($id, ['budget' => $sum]);
    }

    public static function note(int $id, string $text, ?int $by): void
    {
        trim($text) !== '' || throw new RuntimeException('Напишите примечание');
        Feed::add('note', self::get($id), $by, ['text' => trim($text)]);
    }

    public static function task(array $in, ?int $by): int
    {
        $text = trim($in['text'] ?? '');
        $text !== '' || throw new RuntimeException('Напишите, что сделать');
        $deal = ! empty($in['deal_id']) ? self::get((int) $in['deal_id']) : null;
        $user = (int) ($in['user_id'] ?? 0) ?: (int) ($deal->user_id ?? $by);
        $due  = date('Y-m-d H:i:s', strtotime(($in['due_at'] ?? '') ?: 'today') );
        $due  = substr($due, 0, 10) . ' ' . (preg_match('/^\d\d:\d\d$/', $in['time'] ?? '') ? $in['time'] . ':00' : (substr($due, 11) === '00:00:00' ? '23:59:00' : substr($due, 11)));
        $id   = crm('tasks')->add(['deal_id' => $deal->id ?? null, 'user_id' => $user, 'author_id' => $by, 'type' => $in['type'] ?? 'Связаться', 'text' => mb_substr($text, 0, 255), 'due_at' => $due]);
        if ($deal) {
            Feed::add('task', $deal, $by, ['text' => $text, 'was' => 'Поставлена задача', 'now' => Access::name($user) . ', ' . crm_date($due), 'ref_id' => $id]);
        }

        return $id;
    }

    public static function done(int $taskId, string $result, ?int $by): void
    {
        $t = crm('tasks')->find($taskId) ?? throw new RuntimeException('Задача не найдена');
        if ($t->done_at) {
            return;
        }
        crm('tasks')->update($taskId, ['done_at' => date('Y-m-d H:i:s'), 'result' => mb_substr(trim($result), 0, 255) ?: null]);
        if ($t->deal_id) {
            Feed::add('task', self::get($t->deal_id), $by, ['text' => $t->text, 'was' => 'Задача выполнена', 'now' => trim($result) ?: null, 'ref_id' => $taskId]);
        }
    }

    /** Набор тегов целиком, новые заводятся сами */
    public static function tags(int $id, array $names, ?int $by, bool $add = false): void
    {
        $deal = self::get($id);
        $was  = self::tagNames([$id])[$id] ?? [];
        $names = array_values(array_unique(array_filter(array_map(fn ($n) => mb_strtolower(trim($n)), $add ? array_merge(array_column($was, 'name'), $names) : $names))));
        $old  = array_column($was, 'name');
        if (! array_diff($names, $old) && ! array_diff($old, $names)) {
            return;
        }
        crm('deal_tags')->where('deal_id', $id)->delete();
        $palette = ['#e7f1e4', '#e6ecf8', '#f8eddc', '#efe9f6', '#fbe5df', '#e2f1f3'];
        foreach ($names as $n) {
            $tag = crm('tags')->where('name', $n)->first() ?? crm('tags')->addGet(['name' => $n, 'color' => $palette[crc32($n) % 6]]);
            crm('deal_tags')->add(['deal_id' => $id, 'tag_id' => $tag->id]);
        }
        Feed::add('tag', $deal, $by, ['text' => 'Теги', 'was' => implode(', ', $old), 'now' => implode(', ', $names)]);
    }

    /** [id сделки => [теги]] */
    public static function tagNames(array $ids): array
    {
        $out = [];
        if ($ids) {
            foreach (crm('deal_tags')->select('deal_id, t.id, t.name, t.color')->join('crm_tags t', 't.id = tag_id')->whereIn('deal_id', $ids)->orderBy('t.name')->findAll() as $r) {
                $out[$r->deal_id][] = $r;
            }
        }

        return $out;
    }

    public static function delete(int $id): void
    {
        foreach (['rule_runs', 'alerts', 'mails', 'deal_services', 'deal_tags', 'field_values', 'tasks', 'events'] as $t) {
            crm($t)->where('deal_id', $id)->delete();
        }
        crm('chats')->builder()->where('deal_id', $id)->update(['deal_id' => null]);
        crm('deals')->delete($id);
    }

    /** Сделки с именами для воронки, списка и отчётов. $f: q, stage, user, tag, from, to, task */
    public static function find(array $f = []): array
    {
        $b = crm('deals')->select('crm_deals.*, c.name company, p.name contact, p.phone, p.email, s.name stage, s.kind, s.sort stage_sort, r.name reason')
            ->join('crm_companies c', 'c.id = crm_deals.company_id', 'left')->join('crm_contacts p', 'p.id = crm_deals.contact_id', 'left')
            ->join('crm_stages s', 's.id = crm_deals.stage_id')->join('crm_reasons r', 'r.id = crm_deals.reason_id', 'left');
        Access::scope($b, 'crm_deals.user_id');
        if (!empty($f['pipeline']) && class_exists(\Modules\Amo\Services\Bridge::class)) {
            if (!is_string($f['pipeline'])) {
                return [];
            }
            $group = \Modules\Amo\Services\Bridge::stages(self::stages(), $f['pipeline']);
            $b->whereIn('crm_deals.stage_id', array_keys($group) ?: [0]);
        }
        if (($q = trim($f['q'] ?? '')) !== '') {
            $b->groupStart()->like('crm_deals.title', $q)->orLike('c.name', $q)->orLike('p.name', $q)->orLike('p.email', $q);
            if (strlen($d = preg_replace('/\D/', '', $q)) >= 4) {
                $b->orLike('p.phone_key', $d);
            }
            $b->groupEnd();
        }
        foreach (['stage' => 'crm_deals.stage_id', 'user' => 'crm_deals.user_id', 'company' => 'crm_deals.company_id', 'contact' => 'crm_deals.contact_id', 'reason' => 'crm_deals.reason_id', 'source' => 'crm_deals.source', 'kind' => 's.kind'] as $k => $col) {
            if (! empty($f[$k])) {
                $b->where($col, $f[$k]);
            }
        }
        if (! empty($f['ids'])) {
            $b->whereIn('crm_deals.id', $f['ids']);
        }
        if (! empty($f['from'])) {
            $b->where('crm_deals.created_at >=', $f['from'] . ' 00:00:00');
        }
        if (! empty($f['to'])) {
            $b->where('crm_deals.created_at <=', $f['to'] . ' 23:59:59');
        }
        if (! empty($f['tag'])) {
            $b->join('crm_deal_tags ft', 'ft.deal_id = crm_deals.id')->where('ft.tag_id', $f['tag']);
        }
        $deals = $b->orderBy('crm_deals.stage_at DESC, crm_deals.id DESC')->findAll();
        $ids   = array_column($deals, 'id');
        $tags  = self::tagNames($ids);
        $next  = [];
        if ($ids) {
            foreach (crm('tasks')->whereIn('deal_id', $ids)->where('done_at', null)->orderBy('due_at DESC')->findAll() as $t) {
                $next[$t->deal_id] = $t;
            }
        }
        $wait = $ids ? array_column(crm('chats')->select('deal_id')->whereIn('deal_id', $ids)->where('waiting', 1)->findAll(), 'deal_id') : [];
        foreach ($deals as $d) {
            $d->wait = in_array($d->id, $wait);
            $d->tags = $tags[$d->id] ?? [];
            $d->task = $next[$d->id] ?? null;
            $d->late = $d->task && $d->task->due_at < date('Y-m-d H:i:s');
        }
        $t = $f['task'] ?? '';

        return $t === '' ? $deals : array_values(array_filter($deals, fn ($d) => $d->kind === 'open' && ($t === 'none' ? ! $d->task : ($t === 'late' ? $d->late : $d->task && substr($d->task->due_at, 0, 10) === date('Y-m-d')))));
    }
}
