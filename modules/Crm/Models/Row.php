<?php

namespace Modules\Crm\Models;

use OneShot\Core\Models\Base;

/** Одна модель на все таблицы CRM: crm('deals'), crm('tasks'). */
class Row extends Base
{
    protected $useSoftDeletes = false;
    protected $protectFields  = false;

    public static function of(string $name): self
    {
        $row        = new self();
        $row->table = $name === 'users' ? 'auth_users' : 'crm_' . $name;
        $row->setTable($row->table);

        return $row;
    }

    /** Записи по условию, ключ - id. */
    public function map(array $where = [], string $order = 'id'): array
    {
        $out = [];
        foreach ($this->where($where ?: '1=1')->orderBy($order)->findAll() as $r) {
            $out[$r->id] = $r;
        }

        return $out;
    }
}
