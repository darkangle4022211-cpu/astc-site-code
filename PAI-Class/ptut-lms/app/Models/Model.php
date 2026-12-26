<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Generic base model providing common CRUD over a Mongo collection.
 */
abstract class Model
{
    protected static string $collection = '';

    public static function db(): Database
    {
        return Database::instance();
    }

    public static function all(array $filter = [], array $options = []): array
    {
        return self::db()->find(static::$collection, $filter, $options);
    }

    public static function find(array $filter = [], array $options = []): array
    {
        return self::db()->find(static::$collection, $filter, $options);
    }

    public static function findOne(array $filter = [], array $options = []): ?array
    {
        return self::db()->findOne(static::$collection, $filter, $options);
    }

    public static function findById(string $id): ?array
    {
        return self::db()->findById(static::$collection, $id);
    }

    public static function create(array $data): string
    {
        return self::db()->insert(static::$collection, $data);
    }

    public static function createMany(array $docs): void
    {
        self::db()->insertMany(static::$collection, $docs);
    }

    public static function updateById(string $id, array $update, array $options = []): int
    {
        return self::db()->updateById(static::$collection, $id, $update, $options);
    }

    public static function update(array $filter, array $update, array $options = []): int
    {
        return self::db()->update(static::$collection, $filter, $update, $options);
    }

    public static function deleteById(string $id): int
    {
        return self::db()->deleteById(static::$collection, $id);
    }

    public static function delete(array $filter): int
    {
        return self::db()->delete(static::$collection, $filter);
    }

    public static function count(array $filter = []): int
    {
        return self::db()->count(static::$collection, $filter);
    }

    public static function aggregate(array $pipeline): array
    {
        return self::db()->aggregate(static::$collection, $pipeline);
    }
}
