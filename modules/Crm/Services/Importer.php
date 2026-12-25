<?php

namespace Modules\Crm\Services;

use RuntimeException;

/** Таблица студии -> сделки со всеми связями. Повторная загрузка узнаёт свои сделки и ничего не удваивает. */
class Importer
{
    /** Поле -> заголовки, которые мы понимаем */
    public const FIELDS = [
        'company' => ['Компания', ['компания', 'организация', 'клиент']], 'city' => ['Город', ['город']], 'sphere' => ['Сфера', ['сфера', 'отрасль']],
        'contact' => ['Контакт', ['контакт', 'имя', 'фио']], 'position' => ['Должность', ['должность']], 'email' => ['Почта', ['почта', 'email', 'e-mail']], 'phone' => ['Телефон', ['телефон']],
        'title' => ['Сделка', ['сделка', 'название']], 'stage' => ['Этап', ['этап', 'статус']], 'budget' => ['Сумма', ['сумма', 'бюджет']], 'services' => ['Услуги', ['услуги', 'услуга']],
        'user' => ['Ответственный', ['ответственный', 'менеджер']], 'created' => ['Создана', ['создана', 'дата']], 'closed' => ['Закрыта', ['закрыта']],
        'reason' => ['Причина отказа', ['причина']], 'lost_stage' => ['Отказ на этапе', ['отказ на']], 'tags' => ['Теги', ['теги', 'метки']],
    ];

    /** Номер столбца -> поле. Сначала точное совпадение, потом по началу слова. */
    public static function guess(array $head): array
    {
        $map = [];
        foreach ($head as $i => $name) {
            $n = mb_strtolower(trim($name));
            foreach (self::FIELDS as $f => [, $words]) {
                foreach ($words as $w) {
                    if (! in_array($f, $map, true) && ($n === $w || str_starts_with($n, $w)) && ! ($f === 'title' && str_starts_with($n, 'сделок'))) {
                        $map[$i] = $f;
                        break 2;
                    }
                }
            }
        }

        return $map;
    }

    /** Строки в понятном виде: поле => значение */
    public static function rows(array $sheet, array $map): array
    {
        array_shift($sheet);

        return array_values(array_filter(array_map(function ($line) use ($map) {
            $r = array_fill_keys(array_keys(self::FIELDS), '');
            foreach ($map as $i => $f) {
                if ($f !== '') {
                    $r[$f] = trim((string) ($line[$i] ?? ''));
                }
            }

            return $r;
        }, $sheet), fn ($r) => $r['title'] !== ''));
    }

    private static function key(array $r): string
    {
        return md5(mb_strtolower($r['company'] . '|' . $r['title']) . '|' . Sheet::date($r['created']));
    }

    /** Что получится до загрузки */
    public static function preview(array $rows): array
    {
        $keys = array_map(self::key(...), $rows);
        $old  = $keys ? array_column(crm('deals')->select('import_key')->whereIn('import_key', $keys)->findAll(), 'import_key') : [];
        $have = array_map('mb_strtolower', array_column(crm('companies')->findAll(), 'name'));
        $co   = array_unique(array_filter(array_map(fn ($r) => mb_strtolower($r['company']), $rows)));

        return ['rows' => count($rows), 'new' => count($rows) - count(array_intersect($keys, $old)), 'old' => count(array_intersect($keys, $old)), 'companies' => count(array_diff($co, $have)), 'sum' => array_sum(array_map(fn ($r) => (int) $r['budget'], $rows))];
    }

    public static function load(array $rows, ?int $by, string $file): array
    {
        $stages  = array_column(Deals::stages(), null, 'name');
        $low     = fn ($s) => str_replace('ё', 'е', mb_strtolower(trim($s)));
        $byName  = fn (array $list) => array_combine(array_map($low, array_keys($list)), $list);
        $stages  = $byName($stages);
        $staff   = $byName(array_column(Access::staff(), null, 'name'));
        $reasons = $byName(array_column(crm('reasons')->findAll(), null, 'name'));
        $servs   = $byName(array_column(crm('services')->findAll(), null, 'name'));
        $before  = [crm('companies')->countAllResults(), crm('contacts')->countAllResults()];
        $made    = $same = 0;
        $db      = db_connect();
        $db->transException(true)->transStart();
        foreach ($rows as $n => $r) {
            $key = self::key($r);
            if (crm('deals')->where('import_key', $key)->countAllResults()) {
                $same++;
                continue;
            }
            $stage = $stages[$low($r['stage'])] ?? throw new RuntimeException('Строка ' . ($n + 2) . ': нет этапа «' . $r['stage'] . '»');
            $owner = $staff[$low($r['user'])]->id ?? $by;
            $born  = (Sheet::date($r['created']) ?? date('Y-m-d')) . sprintf(' %02d:%02d:00', 9 + crc32($key) % 9, crc32($key . 'm') % 60);
            $end   = ($d = Sheet::date($r['closed'])) ? $d . sprintf(' %02d:%02d:00', 11 + crc32($key) % 7, crc32($key . 'e') % 60) : null;
            $co    = Deals::company($r['company'], $owner, array_filter(['city' => $r['city'], 'sphere' => $r['sphere']]));
            $man   = Deals::contact(['name' => $r['contact'], 'position' => $r['position'], 'phone' => $r['phone'], 'email' => $r['email'], 'company_id' => $co->id ?? null, 'user_id' => $owner]);
            $why   = $reasons[$low($r['reason'])]->id ?? null;
            if ($stage->kind === 'lost' && ! $why) {
                throw new RuntimeException('Строка ' . ($n + 2) . ': у отказа нет причины');
            }
            $from  = $stage->kind === 'lost' ? ($stages[$low($r['lost_stage'])] ?? null) : null;
            $deal  = crm('deals')->addGet(['title' => $r['title'], 'stage_id' => $stage->id, 'budget' => (int) $r['budget'], 'company_id' => $co->id ?? null, 'contact_id' => $man->id ?? null, 'user_id' => $owner, 'source' => 'Таблица', 'reason_id' => $why,
                'lost_stage_id' => $from->id ?? null, 'stage_at' => $end ?? $born, 'closed_at' => $stage->kind === 'open' ? null : ($end ?? $born), 'import_key' => $key, 'created_at' => $born]);
            $sum = 0;
            foreach (array_filter(array_map('trim', explode(';', $r['services']))) as $s) {
                [$name, $qty] = preg_match('/^(.*?)\s*[x×х]\s*(\d+)$/u', $s, $m) ? [$m[1], (int) $m[2]] : [$s, 1];
                if ($v = $servs[$low($name)] ?? null) {
                    crm('deal_services')->add(['deal_id' => $deal->id, 'service_id' => $v->id, 'qty' => $qty, 'price' => $v->price]);
                    $sum += $qty * $v->price;
                }
            }
            if ($sum !== (int) $r['budget']) {
                crm('deals')->update($deal->id, ['budget_manual' => 1]);
            }
            foreach (array_filter(array_map(fn ($t) => mb_strtolower(trim($t)), explode(',', $r['tags']))) as $t) {
                $tag = crm('tags')->where('name', $t)->first() ?? crm('tags')->addGet(['name' => $t, 'color' => '#e6ecf8']);
                crm('deal_tags')->add(['deal_id' => $deal->id, 'tag_id' => $tag->id]);
            }
            Feed::add('create', $deal, $owner, ['text' => 'Сделка создана', 'now' => 'из таблицы ' . $file, 'created_at' => $born]);
            if ($end) {
                Feed::add('stage', $deal, $owner, ['was' => $from->name ?? 'Монтаж', 'now' => $stage->name, 'text' => $why ? 'Причина: ' . $r['reason'] : null, 'created_at' => $end]);
            }
            $made++;
        }
        $db->transComplete();

        return ['made' => $made, 'same' => $same, 'companies' => crm('companies')->countAllResults() - $before[0], 'contacts' => crm('contacts')->countAllResults() - $before[1]];
    }

    /** Те же столбцы, что в таблице студии: выгрузку можно загрузить обратно */
    public static function export(array $deals): array
    {
        $ids  = array_column($deals, 'id');
        $co   = crm('companies')->map();
        $men  = crm('contacts')->map();
        $list = [];
        foreach ($ids ? crm('deal_services')->select('deal_id, qty, s.name')->join('crm_services s', 's.id = service_id')->whereIn('deal_id', $ids)->findAll() : [] as $s) {
            $list[$s->deal_id][] = $s->name . ($s->qty > 1 ? ' x' . $s->qty : '');
        }
        $out = [array_map(fn ($f) => $f[0], array_values(self::FIELDS))];
        foreach (array_reverse($deals) as $d) {
            $c = $co[$d->company_id] ?? null;
            $p = $men[$d->contact_id] ?? null;
            $out[] = [$d->company, $c->city ?? '', $c->sphere ?? '', $d->contact, $p->position ?? '', $d->email, $d->phone, $d->title, $d->stage, (int) $d->budget, implode('; ', $list[$d->id] ?? []), Access::name($d->user_id),
                substr($d->created_at, 0, 10), $d->closed_at ? substr($d->closed_at, 0, 10) : '', $d->reason ?? '', Deals::stages()[$d->lost_stage_id]->name ?? '', implode(', ', array_column($d->tags, 'name'))];
        }

        return $out;
    }
}
