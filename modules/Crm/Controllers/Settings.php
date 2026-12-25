<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Requests;
use RuntimeException;

/** Настройки: воронка, поля, теги, формы, сотрудники. Меняет только руководитель. */
class Settings extends Crm
{
    public const TYPES = ['text' => 'Текст', 'number' => 'Число', 'list' => 'Список', 'date' => 'Дата', 'flag' => 'Флажок', 'link' => 'Ссылка'];

    public function show(string $what): string
    {
        if (! Access::boss()) {
            return $this->denied('settings');
        }
        $count = fn ($t, $col) => array_column(crm($t)->select("$col ref, COUNT(*) n")->groupBy($col)->findAll(), 'n', 'ref');
        $data  = match ($what) {
            'pipeline' => ['rows' => Deals::stages(), 'used' => $count('deals', 'stage_id'), 'reasons' => crm('reasons')->map([], 'sort'), 'lost' => $count('deals', 'reason_id')],
            'fields'   => ['rows' => crm('fields')->map([], 'sort'), 'used' => $count('field_values', 'field_id'), 'types' => self::TYPES],
            'tags'     => ['rows' => crm('tags')->map([], 'name'), 'used' => $count('deal_tags', 'tag_id')],
            'forms'    => ['rows' => crm('forms')->map(), 'used' => $count('requests', 'form_id'), 'names' => Requests::FIELDS],
            'users'    => ['rows' => Access::staff(), 'used' => $count('deals', 'user_id')],
        };

        return $this->page('settings/' . $what, 'Настройки', 'settings', $data + ['what' => $what]);
    }

    public function save(string $what, int $id = 0)
    {
        return $this->act(function () use ($what, $id) {
            Access::boss() || throw new RuntimeException('Настройки меняет руководитель');
            $in = $this->request->getPost();
            // Правка одного поля на месте: name и value; новая запись - вся форма
            $set = $id && isset($in['value']) ? [$in['name'] => trim($in['value'])] : array_map(fn ($v) => is_string($v) ? trim($v) : $v, $in);
            $allow = ['pipeline' => ['title', 'color'], 'reasons' => ['title'], 'fields' => ['title', 'type', 'options', 'grp', 'required_stage_id'], 'tags' => ['title', 'color'], 'forms' => ['title', 'head', 'note', 'button', 'thanks', 'tags', 'stage_id', 'fields'], 'users' => ['title', 'email', 'password', 'look', 'export', 'remove', 'assign']][$what];
            $set = array_intersect_key($set, array_flip($allow));
            if (isset($set['title'])) {
                $set['title'] !== '' || throw new RuntimeException('Название не может быть пустым');
                $set['name'] = $set['title'];
                unset($set['title']);
            }
            if ($what === 'users') {
                return $this->user($id, $set);
            }
            if ($what === 'forms') {
                if (isset($set['head'])) {
                    $set['title'] = $set['head'];
                    unset($set['head']);
                }
                if (isset($in['on']) || ! $id) {
                    $on = (array) ($in['on'] ?? ['contact', 'phone']);
                    array_intersect($on, ['phone', 'email']) || throw new RuntimeException('Оставьте телефон или почту, иначе клиенту не ответить');
                    $set['fields'] = json_encode(array_map(fn ($n) => [$n, in_array($n, (array) ($in['need'] ?? [])) ? 1 : 0], array_values(array_intersect(array_keys(Requests::FIELDS), $on))));
                }
                $id || $set += ['slug' => bin2hex(random_bytes(4)), 'title' => $set['name'], 'button' => 'Отправить заявку', 'thanks' => 'Мы скоро ответим.'];
            }
            foreach (['stage_id', 'required_stage_id'] as $k) {
                isset($set[$k]) && $set[$k] = (int) $set[$k] ?: null;
            }
            $table = $what === 'pipeline' ? 'stages' : $what;
            $row   = crm($table);
            if ($id) {
                $set && $row->update($id, $set);
            } else {
                isset($set['name']) || throw new RuntimeException('Напишите название');
                if ($what === 'pipeline') {
                    // Новый этап встаёт перед Оплачено
                    $won = Deals::stageByKind('won')->sort;
                    crm('stages')->builder()->where('sort >=', $won)->set('sort', 'sort + 1', false)->update();
                    $set += ['sort' => $won, 'kind' => 'open', 'color' => '#5aa9e6'];
                } elseif (in_array($what, ['reasons', 'fields'], true)) {
                    $set['sort'] = 1 + (int) crm($table)->selectMax('sort')->first()->sort;
                } elseif ($what === 'tags') {
                    crm('tags')->where('name', mb_strtolower($set['name']))->first() && throw new RuntimeException('Такой тег уже есть');
                    $set = ['name' => mb_strtolower($set['name'])] + $set + ['color' => '#e6ecf8'];
                }
                $row->add($set);
            }
            Deals::forget();

            return $id ? [] : ['toast' => 'Добавлено'];
        });
    }

    private function user(int $id, array $set): array
    {
        $rights = array_intersect_key($set, Access::RIGHTS);
        $user   = array_intersect_key($set, ['name' => 1, 'email' => 1, 'password' => 1]);
        if (isset($user['email'])) {
            filter_var($user['email'], FILTER_VALIDATE_EMAIL) || throw new RuntimeException('Проверьте почту');
            crm('users')->where('email', $user['email'])->where('id !=', $id)->first() && throw new RuntimeException('Сотрудник с такой почтой уже есть');
        }
        if (isset($user['password'])) {
            mb_strlen($user['password']) >= 8 || throw new RuntimeException('Пароль от 8 символов');
            $user['password'] = password_hash($user['password'], PASSWORD_DEFAULT);
        }
        if (! $id) {
            count($user) === 3 || throw new RuntimeException('Заполните имя, почту и пароль');
            $id = crm('users')->add($user + ['role' => 'user', 'lang' => 'ru', 'timezone' => 'Europe/Moscow', 'status' => 'active', 'email_verified_at' => date('Y-m-d H:i:s')]);
        } elseif ($user) {
            crm('users')->update($id, $user);
        }
        if ($rights) {
            $old = crm('rights')->where('user_id', $id)->first();
            $old ? crm('rights')->update($old->id, $rights) : crm('rights')->add(['user_id' => $id] + $rights);
        }

        return ['toast' => 'Сохранено'];
    }

    public function sort(string $what)
    {
        return $this->act(function () use ($what) {
            Access::boss() || throw new RuntimeException('Настройки меняет руководитель');
            $table = ['pipeline' => 'stages', 'fields' => 'fields', 'reasons' => 'reasons'][$what];
            $ids   = array_filter(array_map('intval', explode(',', $this->in('value'))));
            if ($what === 'pipeline') {
                $kinds = array_map(fn ($i) => Deals::stages()[$i]->kind ?? '', $ids);
                array_slice($kinds, -2) === ['won', 'lost'] || throw new RuntimeException('Оплачено и Отказ всегда последние');
            }
            foreach ($ids as $n => $id) {
                crm($table)->update($id, ['sort' => $n + 1]);
            }
            Deals::forget();

            return [];
        });
    }

    public function drop(string $what, int $id)
    {
        return $this->act(function () use ($what, $id) {
            Access::boss() || throw new RuntimeException('Настройки меняет руководитель');
            if ($what === 'pipeline') {
                $s = Deals::stages()[$id] ?? throw new RuntimeException('Этапа нет');
                $s->kind === 'open' || throw new RuntimeException('Оплачено и Отказ удалить нельзя');
                crm('deals')->where('stage_id', $id)->countAllResults() && throw new RuntimeException('На этапе есть сделки, сначала перенесите их');
                crm('rules')->where('stage_id', $id)->delete();
            }
            $what === 'reasons' && crm('deals')->where('reason_id', $id)->countAllResults() && throw new RuntimeException('Причина стоит в сделках, удалить её нельзя');
            $what === 'fields' && crm('field_values')->where('field_id', $id)->delete();
            $what === 'tags' && crm('deal_tags')->where('tag_id', $id)->delete();
            $what === 'forms' && crm('forms')->find($id)->slug === 'zayavka' && throw new RuntimeException('Это форма сайта, её можно только менять');
            crm($what === 'pipeline' ? 'stages' : $what)->delete($id);
            Deals::forget();

            return ['toast' => 'Удалено'];
        });
    }
}
