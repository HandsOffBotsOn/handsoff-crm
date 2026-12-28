<?php
namespace Modules\Amo\Models;

use OneShot\Core\Models\Base;
use RuntimeException;

final class Records extends Base
{
    protected $table = 'amo_records';
    protected $allowedFields = ['account','entity','remote_id','parent_id','local_id','payload'];

    private array $next = [];
    private array $pending = [];

    // Explicit IDs let us resolve links before flushing a batch. An ID collision
    // fails the transaction, never overwrites an existing CRM row.
    public function queue(string $table, array $row): int
    {
        if (!isset($this->next[$table])) {
            $this->next[$table] = (int)$this->db->table($table)->selectMax('id')->get()->getRow()->id;
        }
        $id = ++$this->next[$table];
        $this->pending[$table][] = ['id'=>$id] + $row + ['created_at'=>date('Y-m-d H:i:s')];
        if (count($this->pending[$table]) >= 100) {
            $this->flush($table);
        }
        return $id;
    }

    public function flush(?string $only = null): void
    {
        foreach ($only ? [$only] : array_keys($this->pending) as $table) {
            $rows = $this->pending[$table];
            if ($this->db->table($table)->insertBatch($rows) !== count($rows)) {
                throw new RuntimeException("Batch failed: $table");
            }
            unset($this->pending[$table]);
        }
    }

    public function verify(array $expected, int $sum, int $before, int $budget): void
    {
        $this->flush();
        foreach ($this->builder()->select('entity,COUNT(*) n')->groupBy('entity')->get()->getResult() as $row) {
            if (($expected[$row->entity] ?? 0) !== (int)$row->n) {
                throw new RuntimeException("Mismatch: $row->entity");
            }
            unset($expected[$row->entity]);
        }
        $actual = crm('deals')->select('COUNT(*) n, SUM(budget) amount')->first();
        if ($expected || (int)$actual->n !== $before || (int)$actual->amount !== $sum + $budget) {
            throw new RuntimeException('Totals mismatch');
        }
    }
}
