<?php

namespace Modules\Crm\Services;

/** Кто вошёл и что ему видно. Руководитель видит всё, менеджер столько, сколько разрешено в настройках. */
class Access
{
    public const RIGHTS = ['look' => ['Видит сделки', ['own' => 'Только свои', 'all' => 'Все']], 'export' => ['Экспорт', ['own' => 'Что видит', 'none' => 'Запрещено']], 'remove' => ['Удаление', ['none' => 'Запрещено', 'own' => 'Что видит']], 'assign' => ['Передать сделку', ['none' => 'Запрещено', 'own' => 'Может']]];

    private static ?object $me     = null;
    private static array $staff    = [];
    private static ?object $rights = null;

    public static function me(): object
    {
        $id = (int) session('user_id');
        if (! self::$me || self::$me->id != $id) {
            self::$me     = crm('users')->find($id) ?? (object) ['id' => 0, 'name' => '', 'role' => 'user'];
            self::$rights = null;
        }

        return self::$me;
    }

    public static function forget(): void
    {
        self::$me    = null;
        self::$staff = [];
    }

    public static function boss(): bool
    {
        return self::me()->role === 'admin';
    }

    public static function rights(int $userId): object
    {
        return crm('rights')->where('user_id', $userId)->first() ?? (object) ['look' => 'own', 'export' => 'own', 'remove' => 'none', 'assign' => 'none'];
    }

    public static function can(string $what): bool
    {
        if (self::boss()) {
            return true;
        }
        self::$rights ??= self::rights((int) self::me()->id);

        return self::$rights->$what !== 'none';
    }

    /** Видит чужие сделки */
    public static function all(): bool
    {
        return self::boss() || (self::can('look') && self::$rights->look === 'all');
    }

    /** Сотрудники: id => запись */
    public static function staff(): array
    {
        return self::$staff ?: self::$staff = crm('users')->map(['status' => 'active', 'deleted_at' => null]);
    }

    public static function name(int|string|null $id): string
    {
        if (!$id) {
            return 'Робот';
        }
        static $historical = null;
        if (!isset(self::staff()[$id]) && class_exists(\Modules\Amo\Services\Bridge::class)) {
            $historical ??= \Modules\Amo\Services\Bridge::owners();
        }
        return self::staff()[$id]->name ?? $historical[$id]->name ?? 'Сотрудник';
    }

    /** Ограничить выборку своими записями */
    public static function scope($builder, string $column = 'user_id')
    {
        return self::all() ? $builder : $builder->where($column, self::me()->id);
    }

    public static function sees(?object $row): bool
    {
        return $row && (self::all() || $row->user_id == self::me()->id);
    }
}
