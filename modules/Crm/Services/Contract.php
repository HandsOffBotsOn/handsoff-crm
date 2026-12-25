<?php

namespace Modules\Crm\Services;

use CodeIgniter\Database\Exceptions\DatabaseException;
use RuntimeException;

/** Договор по сделке: чего не хватает, номер и текст из шаблона. Данные берутся по меткам шаблона вида [Компания]. */
class Contract
{
    public const FILE = ROOTPATH . 'Договор студии.docx';

    /** Метки строки таблицы: строка с ними повторяется для каждой услуги */
    private const ROW = ['n', 'услуга', 'кол-во', 'цена', 'сумма'];

    /** Выданный договор сделки. Номер готовой строкой в ->number */
    public static function of(int $dealId): ?object
    {
        $c = crm('contracts')->where('deal_id', $dealId)->first();
        if ($c) {
            $c->number = sprintf('%d-%03d', $c->year, $c->num);
        }

        return $c;
    }

    /** Чего не хватает для договора: [[что сделать, вкладка карточки, поле]]. Пусто - можно печатать. */
    public static function missing(object $deal): array
    {
        try {
            $need = (new Docx(self::FILE))->marks();
        } catch (RuntimeException $e) {
            return [[$e->getMessage(), '', '']];
        }
        $d    = self::data($deal);
        $out  = [];
        $say  = function (string $mark, string $text, string $tab, string $field) use ($need, $d, &$out) {
            if (in_array($mark, $need, true) && ($d['one'][$mark] ?? '') === '') {
                $out[] = [$text, $tab, $field];
            }
        };
        $say('компания', 'Компания', 'main', "[data-save$='/company'][name=attach]");
        if (! $deal->contact_id) {
            $say('контактное лицо', 'Контактное лицо, должность и телефон', 'main', "[data-save$='/contact'][name=attach]");
        } else {
            $say('должность', 'Должность контакта', 'main', "[data-save$='/contact'][name=position]");
            $say('телефон', 'Телефон контакта', 'main', "[data-save$='/contact'][name=phone]");
        }
        $say('дата съемки', $d['date_field'] ? 'Дата съёмки' : 'Поле «Дата съёмки»: его нет в настройках', 'main', $d['date_field'] ? '[name=f' . $d['date_field'] . ']' : '');

        $sum = array_sum(array_column($d['rows'], 'total'));
        if (! $d['rows']) {
            $out[] = ['Услуги', 'services', '[data-pick]'];
        } elseif (! $sum) {
            $out[] = ['Цены у услуг', 'services', ''];
        } elseif ($sum !== (int) $deal->budget) {
            $out[] = ['Бюджет ' . crm_money($deal->budget) . ' задан вручную, а услуги стоят ' . crm_money($sum) . '. Сделайте суммы одинаковыми', 'main', '[name=budget]'];
        }
        foreach (array_diff($need, array_keys($d['one']), self::ROW) as $mark) {
            $out[] = ['В шаблоне договора незнакомая метка [' . $mark . ']', '', ''];
        }

        return $out;
    }

    /** Присвоить номер. Повторное нажатие вернёт тот же. */
    public static function issue(int $dealId, ?int $by): object
    {
        $deal = Deals::get($dealId);
        if ($no = self::missing($deal)) {
            throw new RuntimeException('Для договора не хватает: ' . implode('; ', array_column($no, 0)));
        }
        // Двое нажали одновременно: одинаковый номер база не примет, берём следующий
        for ($try = 0; $try < 5; $try++) {
            if ($c = self::of($dealId)) {
                return $c;
            }
            $last = crm('contracts')->where('year', date('Y'))->orderBy('num', 'DESC')->first();
            try {
                $new = crm('contracts')->insert(['deal_id' => $dealId, 'year' => (int) date('Y'), 'num' => ($last->num ?? 0) + 1, 'user_id' => $by]);
            } catch (DatabaseException) {
                continue;
            }
            if ($new) {
                $c = self::of($dealId);
                Feed::add('field', $deal, $by, ['text' => 'Договор', 'was' => '', 'now' => '№ ' . $c->number]);

                return $c;
            }
        }
        throw new RuntimeException('Не получилось присвоить номер, нажмите ещё раз');
    }

    /** Готовый договор: ['html' => текст, 'margins' => поля листа] */
    public static function build(object $deal, object $contract): array
    {
        $d   = self::data($deal);
        $doc = new Docx(self::FILE);
        $doc->rows('услуга', array_column($d['rows'], 'marks'));
        $doc->fill(['номер договора' => $contract->number, 'дата договора' => self::day($contract->created_at)] + $d['one']);

        return ['html' => $doc->html(), 'margins' => $doc->margins()];
    }

    private static function data(object $deal): array
    {
        $company = $deal->company_id ? crm('companies')->find($deal->company_id) : null;
        $contact = $deal->contact_id ? crm('contacts')->find($deal->contact_id) : null;
        $fields  = array_filter(crm('fields')->where('type', 'date')->findAll(), fn ($f) => Docx::key($f->name) === 'дата съемки');
        $field   = $fields ? (int) reset($fields)->id : 0;
        $date    = $field ? crm('field_values')->where(['deal_id' => $deal->id, 'field_id' => $field])->first() : null;
        $money   = fn (int $n) => trim(str_replace('₽', '', crm_money($n)), " \u{00A0}");
        $rows    = [];
        foreach (crm('deal_services')->select('crm_deal_services.qty, crm_deal_services.price, s.name')->join('crm_services s', 's.id = service_id')->where('deal_id', $deal->id)->orderBy('crm_deal_services.id')->findAll() as $i => $r) {
            $total  = $r->qty * $r->price;
            $rows[] = ['total' => $total, 'marks' => ['n' => (string) ($i + 1), 'услуга' => $r->name, 'кол-во' => (string) $r->qty, 'цена' => $money((int) $r->price), 'сумма' => $money($total)]];
        }
        $post = trim($contact->position ?? '');
        // Должность стоит внутри фразы: «Управляющая» пишем со строчной, сокращения вроде «PR-директор» не трогаем
        if (preg_match('/^\p{Lu}\p{Ll}/u', $post)) {
            $post = mb_strtolower(mb_substr($post, 0, 1)) . mb_substr($post, 1);
        }

        return ['rows' => $rows, 'date_field' => $field, 'one' => [
            'номер договора' => '', 'дата договора' => '',
            'компания' => trim($company->name ?? ''), 'контактное лицо' => trim($contact->name ?? ''), 'должность' => $post, 'телефон' => trim($contact->phone ?? ''),
            'дата съемки' => self::day($date->value ?? null), 'общая сумма' => $money((int) $deal->budget),
        ]];
    }

    /** 30 декабря 2026 года */
    private static function day(?string $at): string
    {
        $t = $at ? strtotime($at) : false;
        if (! $t) {
            return '';
        }
        $mon = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];

        return date('j', $t) . "\u{00A0}" . $mon[(int) date('n', $t)] . ' ' . date('Y', $t) . "\u{00A0}года";
    }
}
