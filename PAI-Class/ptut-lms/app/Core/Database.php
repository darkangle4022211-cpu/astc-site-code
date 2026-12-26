<?php

declare(strict_types=1);

namespace App\Core;

use App\Database\Schema;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Command;
use MongoDB\Driver\Exception\BulkWriteException;
use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;

/**
 * Unified database interface supporting both MongoDB and SQLite/PostgreSQL PDO.
 */
class Database
{
    private static ?Database $instance = null;
    private ?Manager $manager = null;
    private ?Connection $connection = null;
    private string $dbName;
    private bool $isMongo = false;
    private array $columnsCache = [];

    private function __construct()
    {
        $this->dbName = (string) config('database.name', 'ptut_lms');
        $driver = strtolower((string) config('database.driver', 'sqlite'));

        if ($driver === 'mongodb' && class_exists(Manager::class)) {
            $this->isMongo = true;
            $this->manager = new Manager(config('database.dsn'), config('database.options'));
        } else {
            $this->isMongo = false;
            $this->connection = Connection::instance();
            Schema::create($this->connection);
        }
    }

    public static function instance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function manager(): ?Manager
    {
        return $this->manager;
    }

    public function connection(): ?Connection
    {
        return $this->connection;
    }

    public function isMongo(): bool
    {
        return $this->isMongo;
    }

    public function name(): string
    {
        return $this->dbName;
    }

    public function ns(string $collection): string
    {
        return $this->dbName . '.' . $collection;
    }

    /* ------------------------- CRUD helpers ------------------------- */

    public function find(string $collection, array $filter = [], array $options = []): array
    {
        if ($this->isMongo) {
            $query = new Query($filter, $this->queryOptions($options));
            $cursor = $this->manager->executeQuery($this->ns($collection), $query);
            return $this->cursorToArray($cursor);
        }

        return $this->sqlFind($collection, $filter, $options);
    }

    public function findOne(string $collection, array $filter = [], array $options = []): ?array
    {
        $options['limit'] = 1;
        $results = $this->find($collection, $filter, $options);
        return $results[0] ?? null;
    }

    public function findById(string $collection, string $id): ?array
    {
        if (!self::isObjectId($id)) {
            return null;
        }
        return $this->findOne($collection, ['_id' => $id]);
    }

    public function insert(string $collection, array $doc): string
    {
        $cols = $this->getColumns($collection);
        if (isset($cols['_id']) && !isset($doc['_id'])) {
            $doc['_id'] = self::newId();
        }
        $id = (string)($doc['_id'] ?? ($doc['key'] ?? self::newId()));

        if ($this->isMongo) {
            $doc['createdAt'] = new UTCDateTime();
            if (!isset($doc['updatedAt'])) {
                $doc['updatedAt'] = $doc['createdAt'];
            }
            $bulk = new BulkWrite();
            $bulk->insert($doc);
            $this->executeMongo($collection, $bulk);
            return $id;
        }

        $now = date('Y-m-d H:i:s');
        if (!isset($doc['createdAt'])) {
            $doc['createdAt'] = $now;
        }
        if (!isset($doc['updatedAt'])) {
            $doc['updatedAt'] = $now;
        }

        $this->sqlInsert($collection, $doc);
        return $id;
    }

    public function insertMany(string $collection, array $docs): void
    {
        if (empty($docs)) {
            return;
        }

        if ($this->isMongo) {
            $bulk = new BulkWrite();
            $now = new UTCDateTime();
            foreach ($docs as $doc) {
                if (!isset($doc['_id'])) {
                    $doc['_id'] = self::newId();
                }
                $doc['createdAt'] = $now;
                $doc['updatedAt'] = $now;
                $bulk->insert($doc);
            }
            $this->executeMongo($collection, $bulk);
            return;
        }

        $this->connection->transaction(function () use ($collection, $docs) {
            foreach ($docs as $doc) {
                $this->insert($collection, $doc);
            }
        });
    }

    public function update(string $collection, array $filter, array $update, array $options = []): int
    {
        if (empty($update)) {
            return 0;
        }

        if ($this->isMongo) {
            $bulk = new BulkWrite();
            $opts = ['multi' => (bool)($options['multi'] ?? false), 'upsert' => (bool)($options['upsert'] ?? false)];
            if (isset($update['$set']) || isset($update['$inc']) || isset($update['$push']) || isset($update['$pull']) || isset($update['$unset']) || isset($update['$addToSet'])) {
                $doc = $update;
            } else {
                $doc = ['$set' => $update];
            }
            if (!isset($doc['$set'])) {
                $doc['$set'] = [];
            }
            $doc['$set']['updatedAt'] = new UTCDateTime();
            $bulk->update($filter, $doc, $opts);
            return $this->executeMongo($collection, $bulk);
        }

        return $this->sqlUpdate($collection, $filter, $update, $options);
    }

    public function updateById(string $collection, string $id, array $update, array $options = []): int
    {
        if (!self::isObjectId($id)) {
            return 0;
        }
        return $this->update($collection, ['_id' => $id], $update, $options);
    }

    public function delete(string $collection, array $filter): int
    {
        if ($this->isMongo) {
            $bulk = new BulkWrite();
            $bulk->delete($filter);
            return $this->executeMongo($collection, $bulk);
        }

        return $this->sqlDelete($collection, $filter);
    }

    public function deleteById(string $collection, string $id): int
    {
        if (!self::isObjectId($id)) {
            return 0;
        }
        return $this->delete($collection, ['_id' => $id]);
    }

    public function count(string $collection, array $filter = []): int
    {
        if ($this->isMongo) {
            $cmd = new Command([
                'count' => $collection,
                'query' => $filter ?: new \stdClass(),
            ]);
            $res = $this->manager->executeCommand($this->dbName, $cmd)->toArray();
            return (int)($res[0]->n ?? 0);
        }

        return $this->sqlCount($collection, $filter);
    }

    public function aggregate(string $collection, array $pipeline): array
    {
        if ($this->isMongo) {
            $cmd = new Command([
                'aggregate' => $collection,
                'pipeline' => $pipeline,
                'cursor' => new \stdClass(),
            ]);
            $cursor = $this->manager->executeCommand($this->dbName, $cmd);
            $out = [];
            foreach ($cursor as $doc) {
                $out[] = normalize($doc);
            }
            return $out;
        }

        return $this->sqlAggregate($collection, $pipeline);
    }

    public function distinct(string $collection, string $field, array $filter = []): array
    {
        if ($this->isMongo) {
            $cmd = new Command([
                'distinct' => $collection,
                'key' => $field,
                'query' => $filter ?: new \stdClass(),
            ]);
            $res = $this->manager->executeCommand($this->dbName, $cmd)->toArray();
            return $res[0]->values ?? [];
        }

        return $this->sqlDistinct($collection, $field, $filter);
    }

    public function createIndex(string $collection, array $keys, array $options = []): void
    {
        if ($this->isMongo) {
            $cmd = new Command([
                'createIndexes' => $collection,
                'indexes' => [[
                    'key' => $keys,
                    'name' => implode('_', array_map(fn($k, $v) => $k . '_' . $v, array_keys($keys), $keys)),
                    'unique' => (bool)($options['unique'] ?? false),
                ]],
            ]);
            try {
                $this->manager->executeCommand($this->dbName, $cmd);
            } catch (\Throwable $e) {
                Logger::warning('createIndex failed', ['collection' => $collection, 'error' => $e->getMessage()]);
            }
        }
    }

    public function runCommand(array $cmd): array
    {
        if ($this->isMongo) {
            $res = $this->manager->executeCommand($this->dbName, new Command($cmd));
            return normalize($res->toArray());
        }

        if (isset($cmd['listCollections'])) {
            return array_map(fn($t) => ['name' => $t], Schema::tableNames());
        }

        if (isset($cmd['create'])) {
            return ['ok' => 1];
        }

        return ['ok' => 1];
    }

    public function dropCollection(string $collection): void
    {
        if ($this->isMongo) {
            $this->manager->executeCommand($this->dbName, new Command(['drop' => $collection]));
            return;
        }

        $sql = 'DELETE FROM ' . $this->connection->quote($collection);
        $this->connection->execute($sql);
    }

    public function listCollections(): array
    {
        if ($this->isMongo) {
            $res = $this->manager->executeCommand($this->dbName, new Command(['listCollections' => 1]))->toArray();
            $out = [];
            foreach ($res as $c) {
                $out[] = $c->name;
            }
            return $out;
        }

        return Schema::tableNames();
    }

    /* ------------------------- SQL Engine Implementation ------------------------- */

    private function getColumns(string $table): array
    {
        if (isset($this->columnsCache[$table])) {
            return $this->columnsCache[$table];
        }

        try {
            $rows = $this->connection->select('PRAGMA table_info(' . $this->connection->quote($table) . ')');
            $cols = [];
            foreach ($rows as $r) {
                $cols[$r['name']] = strtolower((string)($r['type'] ?? ''));
            }
            $this->columnsCache[$table] = $cols;
            return $cols;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function ensureColumns(string $table, array $fields): void
    {
        $cols = $this->getColumns($table);
        if (empty($cols)) return;

        foreach ($fields as $field) {
            if ($field === '_id' || isset($cols[$field])) continue;
            try {
                $sql = sprintf('ALTER TABLE %s ADD COLUMN %s TEXT', $this->connection->quote($table), $this->connection->quote($field));
                $this->connection->execute($sql);
                $cols[$field] = 'text';
            } catch (\Throwable $e) {
                /* Column may already exist */
            }
        }
        $this->columnsCache[$table] = $cols;
    }

    private function sqlFind(string $collection, array $filter, array $options): array
    {
        $cols = $this->getColumns($collection);
        if (empty($cols)) {
            return [];
        }

        [$whereSql, $params] = $this->buildWhere($filter, $cols);

        $sql = 'SELECT * FROM ' . $this->connection->quote($collection);
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
        }

        if (isset($options['sort']) && is_array($options['sort'])) {
            $sortParts = [];
            foreach ($options['sort'] as $field => $dir) {
                if (isset($cols[$field])) {
                    $direction = ($dir === -1 || strtolower((string)$dir) === 'desc') ? 'DESC' : 'ASC';
                    $sortParts[] = $this->connection->quote($field) . ' ' . $direction;
                }
            }
            if (!empty($sortParts)) {
                $sql .= ' ORDER BY ' . implode(', ', $sortParts);
            }
        }

        if (isset($options['limit'])) {
            $sql .= ' LIMIT ' . (int)$options['limit'];
            if (isset($options['skip'])) {
                $sql .= ' OFFSET ' . (int)$options['skip'];
            }
        }

        $rows = $this->connection->select($sql, $params);
        return array_map(fn($row) => $this->decodeRow($row, $cols), $rows);
    }

    private function sqlInsert(string $collection, array $doc): void
    {
        $doc = normalize($doc);
        $this->ensureColumns($collection, array_keys($doc));
        $cols = $this->getColumns($collection);
        if (empty($cols)) {
            return;
        }

        $insertData = [];
        $params = [];

        foreach ($doc as $k => $v) {
            if (isset($cols[$k])) {
                $insertData[$k] = $v;
            }
        }

        $fields = [];
        $placeholders = [];
        $i = 0;
        foreach ($insertData as $k => $v) {
            $fields[] = $this->connection->quote($k);
            $paramName = 'p' . $i++;
            $placeholders[] = ':' . $paramName;

            if (is_array($v) || is_object($v)) {
                $params[$paramName] = json_encode($v, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($v)) {
                $params[$paramName] = $v ? 1 : 0;
            } else {
                $params[$paramName] = $v;
            }
        }

        if (empty($fields)) {
            return;
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->connection->quote($collection),
            implode(', ', $fields),
            implode(', ', $placeholders)
        );

        $this->connection->execute($sql, $params);
    }

    private function sqlUpdate(string $collection, array $filter, array $update, array $options): int
    {
        $cols = $this->getColumns($collection);
        if (empty($cols)) {
            return 0;
        }

        // Fetch target records first if multi is false or if updating via array operators
        $records = $this->sqlFind($collection, $filter, $options);
        if (empty($records)) {
            if (!empty($options['upsert'])) {
                $newDoc = $filter;
                if (isset($update['$set'])) {
                    $newDoc = array_merge($newDoc, $update['$set']);
                } else {
                    $newDoc = array_merge($newDoc, $update);
                }
                $this->insert($collection, $newDoc);
                return 1;
            }
            return 0;
        }

        $updatedCount = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($records as $record) {
            $id = $record['_id'];
            $newRecord = $record;

            if (isset($update['$set'])) {
                foreach ($update['$set'] as $k => $v) {
                    $newRecord[$k] = normalize($v);
                }
            }
            if (isset($update['$inc'])) {
                foreach ($update['$inc'] as $k => $v) {
                    $newRecord[$k] = ($newRecord[$k] ?? 0) + $v;
                }
            }
            if (isset($update['$push'])) {
                foreach ($update['$push'] as $k => $v) {
                    if (!isset($newRecord[$k]) || !is_array($newRecord[$k])) {
                        $newRecord[$k] = [];
                    }
                    $newRecord[$k][] = normalize($v);
                }
            }
            if (isset($update['$pull'])) {
                foreach ($update['$pull'] as $k => $v) {
                    if (isset($newRecord[$k]) && is_array($newRecord[$k])) {
                        $target = normalize($v);
                        $newRecord[$k] = array_values(array_filter($newRecord[$k], fn($item) => $item !== $target));
                    }
                }
            }
            if (isset($update['$unset'])) {
                foreach ($update['$unset'] as $k => $v) {
                    unset($newRecord[$k]);
                }
            }
            if (!isset($update['$set']) && !isset($update['$inc']) && !isset($update['$push']) && !isset($update['$pull']) && !isset($update['$unset'])) {
                foreach ($update as $k => $v) {
                    $newRecord[$k] = normalize($v);
                }
            }

            $newRecord['updatedAt'] = $now;

            $this->ensureColumns($collection, array_keys($newRecord));
            $cols = $this->getColumns($collection);

            // Perform SQL UPDATE
            $setParts = [];
            $params = ['idParam' => $id];
            $i = 0;

            foreach ($newRecord as $k => $v) {
                if ($k === '_id' || !isset($cols[$k])) {
                    continue;
                }
                $paramName = 'u' . $i++;
                $setParts[] = $this->connection->quote($k) . ' = :' . $paramName;

                if (is_array($v) || is_object($v)) {
                    $params[$paramName] = json_encode($v, JSON_UNESCAPED_UNICODE);
                } elseif (is_bool($v)) {
                    $params[$paramName] = $v ? 1 : 0;
                } else {
                    $params[$paramName] = $v;
                }
            }

            if (!empty($setParts)) {
                $sql = sprintf(
                    'UPDATE %s SET %s WHERE %s = :idParam',
                    $this->connection->quote($collection),
                    implode(', ', $setParts),
                    $this->connection->quote('_id')
                );
                $updatedCount += $this->connection->execute($sql, $params);
            }

            if (empty($options['multi'])) {
                break;
            }
        }

        return $updatedCount;
    }

    private function sqlDelete(string $collection, array $filter): int
    {
        $cols = $this->getColumns($collection);
        if (empty($cols)) {
            return 0;
        }

        [$whereSql, $params] = $this->buildWhere($filter, $cols);

        $sql = 'DELETE FROM ' . $this->connection->quote($collection);
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
        }

        return $this->connection->execute($sql, $params);
    }

    private function sqlCount(string $collection, array $filter): int
    {
        $cols = $this->getColumns($collection);
        if (empty($cols)) {
            return 0;
        }

        [$whereSql, $params] = $this->buildWhere($filter, $cols);

        $sql = 'SELECT COUNT(*) FROM ' . $this->connection->quote($collection);
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
        }

        return (int)$this->connection->scalar($sql, $params);
    }

    private function sqlDistinct(string $collection, string $field, array $filter): array
    {
        $cols = $this->getColumns($collection);
        if (!isset($cols[$field])) {
            return [];
        }

        [$whereSql, $params] = $this->buildWhere($filter, $cols);

        $sql = sprintf(
            'SELECT DISTINCT %s FROM %s',
            $this->connection->quote($field),
            $this->connection->quote($collection)
        );
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
        }

        $rows = $this->connection->select($sql, $params);
        $results = [];
        foreach ($rows as $r) {
            $val = $r[$field] ?? null;
            if ($val !== null) {
                if (is_string($val) && (str_starts_with($val, '{') || str_starts_with($val, '['))) {
                    $decoded = json_decode($val, true);
                    $results[] = $decoded !== null ? $decoded : $val;
                } else {
                    $results[] = $val;
                }
            }
        }
        return array_values(array_unique($results, SORT_REGULAR));
    }

    private function sqlAggregate(string $collection, array $pipeline): array
    {
        $docs = $this->find($collection);
        foreach ($pipeline as $stage) {
            if (isset($stage['$match'])) {
                $docs = array_values(array_filter($docs, function ($doc) use ($stage) {
                    foreach ($stage['$match'] as $k => $v) {
                        if (($doc[$k] ?? null) !== $v) {
                            return false;
                        }
                    }
                    return true;
                }));
            }
            if (isset($stage['$sort'])) {
                usort($docs, function ($a, $b) use ($stage) {
                    foreach ($stage['$sort'] as $k => $dir) {
                        $valA = $a[$k] ?? '';
                        $valB = $b[$k] ?? '';
                        if ($valA == $valB) continue;
                        $cmp = $valA <=> $valB;
                        return ($dir === -1) ? -$cmp : $cmp;
                    }
                    return 0;
                });
            }
            if (isset($stage['$skip'])) {
                $docs = array_slice($docs, (int)$stage['$skip']);
            }
            if (isset($stage['$limit'])) {
                $docs = array_slice($docs, 0, (int)$stage['$limit']);
            }
        }
        return $docs;
    }

    private function buildWhere(array $filter, array $cols): array
    {
        if (empty($filter)) {
            return ['', []];
        }

        $whereParts = [];
        $params = [];
        $i = 0;

        foreach ($filter as $k => $v) {
            if ($k === '$or' && is_array($v)) {
                $orParts = [];
                foreach ($v as $subFilter) {
                    [$subSql, $subParams] = $this->buildWhere($subFilter, $cols);
                    if ($subSql !== '') {
                        $orParts[] = '(' . $subSql . ')';
                        $params = array_merge($params, $subParams);
                    }
                }
                if (!empty($orParts)) {
                    $whereParts[] = '(' . implode(' OR ', $orParts) . ')';
                }
                continue;
            }

            if (!isset($cols[$k])) {
                continue;
            }

            $quotedCol = $this->connection->quote($k);

            if (is_array($v)) {
                if (isset($v['$in']) && is_array($v['$in'])) {
                    if (empty($v['$in'])) {
                        $whereParts[] = '1 = 0';
                    } else {
                        $inParams = [];
                        foreach ($v['$in'] as $inVal) {
                            $pName = 'in' . $i++;
                            $inParams[] = ':' . $pName;
                            $params[$pName] = (string)$inVal;
                        }
                        $whereParts[] = sprintf('%s IN (%s)', $quotedCol, implode(', ', $inParams));
                    }
                } elseif (isset($v['$all']) && is_array($v['$all'])) {
                    $allParts = [];
                    foreach ($v['$all'] as $allVal) {
                        $pName = 'w' . $i++;
                        $allParts[] = sprintf('%s LIKE :%s', $quotedCol, $pName);
                        $params[$pName] = '%' . (string)$allVal . '%';
                    }
                    if (!empty($allParts)) {
                        $whereParts[] = '(' . implode(' AND ', $allParts) . ')';
                    }
                } elseif (isset($v['$ne'])) {
                    $pName = 'w' . $i++;
                    $whereParts[] = sprintf('%s != :%s', $quotedCol, $pName);
                    $params[$pName] = (string)$v['$ne'];
                } elseif (isset($v['$gte'])) {
                    $pName = 'w' . $i++;
                    $whereParts[] = sprintf('%s >= :%s', $quotedCol, $pName);
                    $params[$pName] = (string)$v['$gte'];
                } elseif (isset($v['$lte'])) {
                    $pName = 'w' . $i++;
                    $whereParts[] = sprintf('%s <= :%s', $quotedCol, $pName);
                    $params[$pName] = (string)$v['$lte'];
                }
            } else {
                $pName = 'w' . $i++;
                $whereParts[] = sprintf('%s = :%s', $quotedCol, $pName);
                if (is_bool($v)) {
                    $params[$pName] = $v ? 1 : 0;
                } else {
                    $params[$pName] = (string)$v;
                }
            }
        }

        return [implode(' AND ', $whereParts), $params];
    }

    private function decodeRow(array $row, array $cols): array
    {
        $out = [];
        foreach ($row as $k => $v) {
            if ($v === null) {
                $out[$k] = null;
                continue;
            }

            $type = $cols[$k] ?? '';
            if (is_string($v) && (str_contains($type, 'json') || str_contains($type, 'text') || str_starts_with($v, '{') || str_starts_with($v, '['))) {
                $decoded = json_decode($v, true);
                if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                    $out[$k] = $decoded;
                    continue;
                }
            }

            if (is_numeric($v) && str_contains($type, 'int')) {
                $out[$k] = (int)$v;
            } elseif (is_numeric($v) && (str_contains($type, 'float') || str_contains($type, 'double'))) {
                $out[$k] = (float)$v;
            } elseif (str_contains($type, 'bool')) {
                $out[$k] = (bool)$v;
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    /* ------------------------- Internals ------------------------- */

    private function queryOptions(array $options): array
    {
        $q = [];
        if (isset($options['limit'])) {
            $q['limit'] = (int)$options['limit'];
        }
        if (isset($options['skip'])) {
            $q['skip'] = (int)$options['skip'];
        }
        if (isset($options['sort'])) {
            $q['sort'] = $options['sort'];
        }
        if (isset($options['projection'])) {
            $q['projection'] = $options['projection'];
        }
        return $q;
    }

    private function executeMongo(string $collection, BulkWrite $bulk): int
    {
        try {
            $result = $this->manager->executeBulkWrite($this->ns($collection), $bulk);
            return (int)$result->getModifiedCount() + (int)$result->getInsertedCount();
        } catch (BulkWriteException $e) {
            throw $e;
        }
    }

    private function cursorToArray($cursor): array
    {
        $out = [];
        foreach ($cursor as $doc) {
            $out[] = normalize($doc);
        }
        return $out;
    }

    public static function newId(): string
    {
        return bin2hex(random_bytes(12));
    }

    public static function isObjectId(string $id): bool
    {
        return strlen($id) === 24 && ctype_xdigit($id);
    }

    public static function objectId(string $id): ObjectId
    {
        return new ObjectId($id);
    }

    public static function now(): UTCDateTime
    {
        return new UTCDateTime();
    }

    public static function toDate(mixed $value): UTCDateTime
    {
        if ($value instanceof UTCDateTime) {
            return $value;
        }
        if ($value instanceof \DateTimeInterface) {
            return new UTCDateTime($value);
        }
        return new UTCDateTime((int)$value * 1000);
    }
}
