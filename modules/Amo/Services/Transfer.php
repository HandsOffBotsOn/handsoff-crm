<?php
namespace Modules\Amo\Services;

use Modules\Amo\Models\Records;
use RuntimeException;

final class Transfer
{
    private Records $records;
    private array $ids = [], $counts = [], $missing = [], $tags = [], $stages = [], $fields = [];
    private int $account, $admin, $sum = 0;
    private string $dir;

    public function run(string $dir): array
    {
        $this->records = new Records();
        $this->dir = $dir;
        if ($this->records->countAllResults()) {
            throw new RuntimeException('Destination already imported');
        }
        $this->account = Snapshot::verify($dir);
        $admin = crm('users')->where(['role'=>'admin','status'=>'active','deleted_at'=>null])->orderBy('id')->first();
        if (!$admin) {
            throw new RuntimeException('Active administrator required');
        }
        $this->admin = (int)$admin->id;
        $before = crm('deals')->select('COUNT(*) n, SUM(budget) amount')->first();
        $this->catalogs();
        foreach (['companies','contacts','leads','tasks'] as $type) {
            foreach ($this->rows($type) as $r) {
                $id = match ($type) {
                    'companies','contacts' => $this->person($type, $r),
                    'leads' => $this->deal($r),
                    'tasks' => $this->task($r),
                };
                $this->remember($type, $r, $id);
            }
        }
        foreach (['leads','contacts','companies'] as $type) {
            foreach ($this->rows("$type-notes") as $r) {
                $this->remember("$type-notes", $r, $this->note($type, $r));
            }
        }
        $this->records->verify($this->counts, $this->sum, (int)$before->n + ($this->counts['leads'] ?? 0), (int)$before->amount);
        return ['rows'=>$this->counts,'budget'=>$this->sum,'unlinked'=>$this->missing];
    }

    private function rows(string $type): \Generator
    {
        $f = fopen("$this->dir/$type.jsonl", 'rb');
        while (($line = fgets($f)) !== false) {
            $r = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            if (empty($r['id']) || (int)($r['account_id'] ?? $this->account) !== $this->account) {
                throw new RuntimeException("Invalid $type");
            }
            yield $r;
        }
        if (!feof($f)) {
            throw new RuntimeException("Incomplete $type");
        }
        fclose($f);
    }

    private function remember(string $type, array $r, ?int $id, int $parent = 0): void
    {
        $this->counts[$type] = ($this->counts[$type] ?? 0) + 1;
        if ($id && !str_ends_with($type, '-notes') && $type !== 'tasks') {
            $this->ids[$type][$r['id']] = $id;
        }
        $this->records->queue('amo_records', [
            'account'=>$this->account, 'entity'=>$type, 'remote_id'=>$r['id'], 'parent_id'=>$parent,
            'local_id'=>$id, 'payload'=>json_encode($r, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    private function catalogs(): void
    {
        foreach ($this->rows('users') as $u) {
            // Historical owners are not login accounts. Never grant a role from amoCRM.
            $id = $this->records->queue('auth_users', [
                'name'=>mb_substr($u['name'],0,255), 'email'=>"amo-{$this->account}-{$u['id']}@example.invalid",
                'status'=>'inactive', 'password'=>'', 'role'=>'user', 'lang'=>'ru',
            ]);
            $this->remember('users', array_intersect_key($u, array_flip(['id','name','email'])), $id);
        }
        $sort = (int)crm('stages')->selectMax('sort')->first()->sort;
        foreach ($this->rows('leads-pipelines') as $p) {
            $this->remember('leads-pipelines', $p, null);
            $stages = $p['_embedded']['statuses'];
            usort($stages, fn($a,$b)=>$a['sort'] <=> $b['sort']);
            foreach ($stages as $s) {
                $id = $this->records->queue('crm_stages', [
                    'name'=>mb_substr($s['name'],0,60),
                    'color'=>preg_match('/^#[a-f0-9]{6}$/iD',$s['color']) ? $s['color'] : '#999999',
                    'sort'=>++$sort, 'kind'=>match ($s['id']) {142=>'won',143=>'lost',default=>'open'},
                ]);
                $this->stages[$p['id']][$s['id']] = $id;
                $this->remember('stages',$s,$id,$p['id']);
            }
        }
        foreach ($this->rows('leads-loss_reasons') as $r) {
            $this->remember('reasons',$r,$this->records->queue('crm_reasons',['name'=>mb_substr($r['name'],0,80)]));
        }
        foreach (['companies','contacts','leads'] as $type) {
            foreach ($this->rows("$type-custom_fields") as $f) {
                $id = null;
                if ($type === 'leads') {
                    $id = $this->records->queue('crm_fields', ['name'=>mb_substr($f['name'],0,80),'type'=>'text','grp'=>'amoCRM','sort'=>$f['sort']]);
                    $this->fields[$f['id']] = $id;
                }
                $this->remember("$type-custom_fields",$f,$id);
            }
        }
        foreach (crm('tags')->findAll() as $t) {
            $this->tags[mb_strtolower($t->name)] = $t->id;
        }
    }

    private function dates(array $r): array
    {
        return ['created_at'=>date('Y-m-d H:i:s',$r['created_at']), 'updated_at'=>date('Y-m-d H:i:s',$r['updated_at'])];
    }

    private function owner(array $r): int
    {
        return $this->ids['users'][$r['responsible_user_id'] ?? 0] ?? $this->admin;
    }

    private function person(string $type, array $r): int
    {
        $fields = [];
        foreach ($r['custom_fields_values'] ?? [] as $f) {
            $v = $f['values'][0]['value'] ?? null;
            if (is_scalar($v)) {
                $fields[$f['field_code'] ?: mb_strtolower($f['field_name'])] = (string)$v;
            }
        }
        $row = ['name'=>mb_substr($r['name'] ?: '#'.$r['id'],0,160),'user_id'=>$this->owner($r),
            'phone'=>mb_substr($fields['PHONE'] ?? '',0,40),'email'=>mb_substr($fields['EMAIL'] ?? '',0,160)];
        if ($type === 'companies') {
            $row += ['site'=>mb_substr($fields['WEB'] ?? '',0,160),'city'=>mb_substr($fields['город'] ?? '',0,80),
                'sphere'=>mb_substr($fields['отрасль'] ?? '',0,80)];
        } else {
            $row += ['position'=>mb_substr($fields['POSITION'] ?? '',0,80),'phone_key'=>crm_phone($row['phone']),
                'company_id'=>$this->link('companies',$r['_embedded']['companies'][0]['id'] ?? null)];
        }
        return $this->records->queue("crm_$type",$row + $this->dates($r));
    }

    private function link(string $key, ?int $remote): ?int
    {
        if (!$remote) {
            return null;
        }
        if (!isset($this->ids[$key][$remote])) {
            $this->missing[$key] = ($this->missing[$key] ?? 0) + 1;
        }
        return $this->ids[$key][$remote] ?? null;
    }

    private function deal(array $r): int
    {
        $contacts = $r['_embedded']['contacts'] ?? [];
        $main = array_values(array_filter($contacts,fn($c)=>!empty($c['is_main'])))[0] ?? $contacts[0] ?? [];
        $stage = $this->stages[$r['pipeline_id']][$r['status_id']] ?? throw new RuntimeException('Unknown stage');
        $this->sum += $r['price'];
        $id = $this->records->queue('crm_deals', [
            'title'=>mb_substr($r['name'] ?: '#'.$r['id'],0,190),'stage_id'=>$stage,
            'company_id'=>$this->link('companies',$r['_embedded']['companies'][0]['id'] ?? null),
            'contact_id'=>$this->link('contacts',$main['id'] ?? null),'user_id'=>$this->owner($r),
            'budget'=>$r['price'],'budget_manual'=>1,'source'=>'amoCRM',
            'reason_id'=>$this->link('reasons',$r['loss_reason_id'] ?? null),
            'stage_at'=>date('Y-m-d H:i:s',$r['closed_at'] ?: $r['updated_at']),
            'closed_at'=>$r['closed_at'] ? date('Y-m-d H:i:s',$r['closed_at']) : null,
        ] + $this->dates($r));
        $seen = [];
        foreach ($r['_embedded']['tags'] ?? [] as $t) {
            $name = mb_substr(trim($t['name']),0,60);
            $key = mb_strtolower($name);
            if ($name === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $tag = $this->tags[$key] ??= $this->records->queue('crm_tags',['name'=>$name,'color'=>'#d6ecff']);
            $this->records->queue('crm_deal_tags',['deal_id'=>$id,'tag_id'=>$tag]);
        }
        foreach ($r['custom_fields_values'] ?? [] as $field) {
            $fid = $this->fields[$field['field_id']] ?? null;
            if ($fid) {
                $values = array_map(fn($v)=>is_scalar($v['value']) ? (string)$v['value'] : json_encode($v['value'], JSON_UNESCAPED_UNICODE), $field['values']);
                $this->records->queue('crm_field_values',['deal_id'=>$id,'field_id'=>$fid,'value'=>mb_strcut(implode(', ',$values),0,65000)]);
            }
        }
        return $id;
    }

    private function task(array $r): int
    {
        $deal = ($r['entity_type'] ?? '') === 'leads' ? $this->link('leads',$r['entity_id']) : null;
        return $this->records->queue('crm_tasks', [
            'deal_id'=>$deal,'user_id'=>$this->owner($r),'author_id'=>$this->ids['users'][$r['created_by']] ?? null,
            'type'=>match ($r['task_type_id']) {1=>'Звонок',2=>'Встреча',default=>'Задача'},
            'text'=>mb_substr($r['text'] ?: 'Задача amoCRM',0,255),'due_at'=>date('Y-m-d H:i:s',$r['complete_till']),
            'done_at'=>$r['is_completed'] ? date('Y-m-d H:i:s',$r['updated_at']) : null,
            'result'=>mb_substr($r['result']['text'] ?? '',0,255),
        ] + $this->dates($r));
    }

    private function note(string $type, array $r): ?int
    {
        $parent = $this->link($type,$r['entity_id']);
        if (!$parent) {
            return null;
        }
        $p = $r['params'] ?? [];
        $label = match ($r['note_type']) {
            'call_in'=>'Входящий звонок','call_out'=>'Исходящий звонок','attachment'=>'Вложение',
            'amomail_message'=>'Письмо','common'=>'','link_followed'=>'Переход по ссылке',
            default=>$r['note_type'],
        };
        $text = array_filter([$label, $p['text'] ?? null, $p['subject'] ?? null, $p['file_name'] ?? null,
            $p['phone'] ?? null, isset($p['duration']) ? $p['duration'].' с' : null], 'is_scalar');
        return $this->records->queue('crm_events', [
            'deal_id'=>$type === 'leads' ? $parent : null,'contact_id'=>$type === 'contacts' ? $parent : null,
            'company_id'=>$type === 'companies' ? $parent : null,'user_id'=>$this->ids['users'][$r['created_by']] ?? null,
            'type'=>'note','text'=>mb_strcut(trim(implode("\n",$text)),0,65000),
        ] + $this->dates($r));
    }
}
