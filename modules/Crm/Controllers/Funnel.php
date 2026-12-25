<?php

namespace Modules\Crm\Controllers;

use Modules\Crm\Services\Access;
use Modules\Crm\Services\Deals;
use Modules\Crm\Services\Digital;
use RuntimeException;

/** Digital воронка: плитки действий под этапами. */
class Funnel extends Crm
{
    public function index(): string
    {
        $cols = array_fill_keys(array_keys(Deals::stages()), []);
        $runs = array_column(crm('rule_runs')->select("rule_id, SUM(result = 'Сработало') done, SUM(done_at IS NULL) wait")->groupBy('rule_id')->findAll(), null, 'rule_id');
        foreach (crm('rules')->orderBy('id')->findAll() as $r) {
            $r->data = json_decode($r->data, true) ?: [];
            $r->runs = $runs[$r->id] ?? (object) ['done' => 0, 'wait' => 0];
            $cols[$r->stage_id][] = $r;
        }

        return $this->page('digital/index', 'Digital воронка', 'digital', ['cols' => $cols, 'tags' => crm('tags')->map([], 'name'), 'templates' => crm('templates')->map()]);
    }

    private function only(): void
    {
        Access::boss() || throw new RuntimeException('Правила воронки настраивает руководитель');
    }

    public function save(int $id = 0)
    {
        return $this->act(function () use ($id) {
            $this->only();
            $in = $this->request->getPost();
            $a  = $in['action'] ?? '';
            isset(Digital::ACTIONS[$a], Digital::MOMENTS[$in['when'] ?? '']) || throw new RuntimeException('Выберите действие');
            $delay = max(0, (int) ($in['delay'] ?? 0)) * (int) ($in['unit'] ?? 1);
            $stage = Deals::stages()[(int) ($in['stage'] ?? 0)] ?? throw new RuntimeException('Нет такого этапа');
            $data  = array_filter(array_intersect_key($in, array_flip(array_merge(['if_tag', 'if_user', 'if_budget'], ['task' => ['text', 'type', 'days', 'user'], 'mail' => ['template', 'to'], 'stage' => ['to_stage'], 'tag' => ['tag']][$a]))), fn ($v) => trim((string) $v) !== '');
            if ($a === 'stage') {
                $to = Deals::stages()[(int) ($data['to_stage'] ?? 0)] ?? throw new RuntimeException('Выберите, на какой этап перевести');
                $to->id != $stage->id || throw new RuntimeException('Сделка уже на этом этапе, выберите другой');
                $to->kind !== 'lost' || throw new RuntimeException('В Отказ сделку переводит человек: нужна причина');
                $delay > 0 || throw new RuntimeException('Для смены этапа нужна задержка хотя бы в минуту');
            }
            ($a !== 'task' || ! empty($data['text'])) && ($a !== 'tag' || ! empty($data['tag'])) && ($a !== 'mail' || ! empty($data['template'])) || throw new RuntimeException('Заполните, что именно сделать');
            $row = ['stage_id' => $stage->id, 'action' => $a, 'moment' => $in['when'], 'delay' => $delay, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)];
            $id ? crm('rules')->update($id, $row) : crm('rules')->add($row);

            return ['toast' => 'Действие сохранено'];
        });
    }

    public function toggle(int $id)
    {
        return $this->act(function () use ($id) {
            $this->only();
            $r = crm('rules')->find($id) ?? throw new RuntimeException('Правила нет');
            crm('rules')->update($id, ['active' => (int) ! $r->active]);

            return ['toast' => $r->active ? 'Действие выключено' : 'Действие включено'];
        });
    }

    public function delete(int $id)
    {
        return $this->act(function () use ($id) {
            $this->only();
            crm('rule_runs')->where('rule_id', $id)->delete();
            crm('rules')->delete($id);

            return ['toast' => 'Действие удалено'];
        });
    }
}
