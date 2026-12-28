<?php
namespace Modules\Amo\Services;

use Modules\Amo\Models\Records;
use Modules\Crm\Services\Access;

final class Bridge
{
    private static ?array $groups = null;

    public static function groups(): array
    {
        if (self::$groups !== null) {
            return self::$groups;
        }
        self::$groups = [];
        if (!db_connect()->tableExists('amo_records')) {
            return [];
        }
        $items = (new Records())->whereIn('entity',['leads-pipelines','stages'])->orderBy('id')->findAll();
        foreach ($items as $r) {
            if ($r->entity === 'leads-pipelines') {
                self::$groups[$r->remote_id] = ['name'=>json_decode($r->payload)->name,'ids'=>[]];
            } else {
                self::$groups[$r->parent_id]['ids'][$r->local_id] = true;
            }
        }
        return self::$groups;
    }

    public static function pipeline(int $stage): string
    {
        foreach (self::groups() as $id=>$p) {
            if (isset($p['ids'][$stage])) {
                return (string)$id;
            }
        }
        return 'local';
    }

    public static function stages(array $stages, string $key): array
    {
        if ($key === '') {
            return $stages;
        }
        return array_filter($stages, fn($s)=>self::pipeline($s->id) === $key);
    }

    public static function owners(): array
    {
        if (!self::groups()) {
            return [];
        }
        $ids = (new Records())->where('entity','users')->findColumn('local_id');
        return $ids ? crm('users')->whereIn('id',$ids)->where('status','inactive')->map() : [];
    }

    public static function details(string $type, object $record): string
    {
        if (!self::groups() || !Access::sees($record)) {
            return '';
        }
        $r = (new Records())->where(['entity'=>$type,'local_id'=>$record->id])->first();
        if (!$r) {
            return '';
        }
        $row = json_decode($r->payload, true);
        $contacts = [];
        if ($type === 'leads') {
            $refs = array_column($row['_embedded']['contacts'] ?? [], 'id');
            if (count($refs)>1) {
                $ids = (new Records())->where('entity','contacts')->whereIn('remote_id',$refs)->findColumn('local_id');
                $contacts = $ids ? Access::scope(crm('contacts')->whereIn('id',$ids))->findAll() : [];
            }
        }
        return render('Amo::details', compact('row','contacts','type'));
    }
}
