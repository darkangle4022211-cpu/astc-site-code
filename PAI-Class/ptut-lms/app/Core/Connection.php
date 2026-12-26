<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * PDO connection and SQL dialect abstraction.
 *
 * Replaces the MongoDB driver. Two backends are supported:
 *
 *   sqlite   Default. A single file, nothing to install or administer, which
 *            is the right shape for an on-premise university server. WAL mode
 *            is enabled because SQLite serialises writes and a quiz deadline
 *            produces a burst of concurrent submissions; WAL lets readers
 *            continue during a write instead of blocking on it.
 *   pgsql    For deployments that outgrow single-writer semantics.
 *
 * Column and table identifiers are quoted everywhere. That is deliberate:
 * PostgreSQL folds unquoted identifiers to lower case, which would turn
 * "createdAt" into "createdat" and silently break every array key the
 * application already reads. Quoting preserves a 1:1 mapping between document
 * keys and column names, so the port does not require renaming fields
 * throughout the codebase.
 */
final class Connection
{
    public const SQLITE = 'sqlite';
    public const PGSQL  = 'pgsql';

    private static ?Connection $instance = null;

    private PDO $pdo;
    private string $driver;

    private function __construct()
    {
        $this->driver = strtolower((string) config('database.driver', self::SQLITE));

        $this->pdo = match ($this->driver) {
            self::SQLITE => $this->connectSqlite(),
            self::PGSQL  => $this->connectPgsql(),
            default      => throw new RuntimeException(
                "Unsupported database driver '{$this->driver}'. Use 'sqlite' or 'pgsql'."
            ),
        };

        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Real prepared statements, so parameters are never interpolated.
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    public static function instance(): Connection
    {
        return self::$instance ??= new self();
    }

    /** Drop the cached connection. Used by tests that switch databases. */
    public static function reset(): void
    {
        self::$instance = null;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function isSqlite(): bool
    {
        return $this->driver === self::SQLITE;
    }

    public function isPgsql(): bool
    {
        return $this->driver === self::PGSQL;
    }

    /* ------------------------------------------------------------------ */

    private function connectSqlite(): PDO
    {
        $path = (string) config('database.sqlite.path', STORAGE_PATH . '/database/ptut.sqlite');

        if ($path !== ':memory:') {
            $dir = dirname($path);
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("Cannot create database directory: {$dir}");
            }
        }

        try {
            $pdo = new PDO('sqlite:' . $path);
        } catch (PDOException $e) {
            throw new RuntimeException("Could not open the SQLite database at {$path}: " . $e->getMessage());
        }

        // WAL keeps reads non-blocking during writes. Without it a single slow
        // write serialises the whole portal.
        if ($path !== ':memory:') {
            $pdo->exec('PRAGMA journal_mode = WAL');
        }
        // Wait rather than fail immediately when another writer holds the lock;
        // this is what turns a burst of quiz submissions from errors into queuing.
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');
        // NORMAL is durable under WAL and markedly faster than FULL.
        $pdo->exec('PRAGMA synchronous = NORMAL');

        return $pdo;
    }

    private function connectPgsql(): PDO
    {
        $cfg  = (array) config('database.pgsql', []);
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (int) ($cfg['port'] ?? 5432);
        $name = (string) ($cfg['database'] ?? 'ptut_lms');

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, $port, $name);

        try {
            return new PDO($dsn, (string) ($cfg['username'] ?? ''), (string) ($cfg['password'] ?? ''));
        } catch (PDOException $e) {
            throw new RuntimeException("Could not connect to PostgreSQL at {$host}:{$port}/{$name}: " . $e->getMessage());
        }
    }

    /* ---------------------- Dialect helpers ---------------------- */

    /** Quote an identifier so camelCase survives PostgreSQL's case folding. */
    public function quote(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    /**
     * Column type for a JSON payload.
     *
     * Nested structures that are genuinely document-shaped (a user's profile,
     * a quiz's question list) stay as JSON rather than being exploded into
     * child tables. PostgreSQL's jsonb is indexable and queryable; SQLite
     * stores JSON as TEXT and reads it through the json1 functions.
     */
    public function jsonType(): string
    {
        return $this->isPgsql() ? 'JSONB' : 'TEXT';
    }

    public function timestampType(): string
    {
        return $this->isPgsql() ? 'TIMESTAMPTZ' : 'TEXT';
    }

    public function booleanType(): string
    {
        return $this->isPgsql() ? 'BOOLEAN' : 'INTEGER';
    }

    /**
     * Literal for a false default in DDL.
     *
     * PostgreSQL rejects `BOOLEAN DEFAULT 0` outright ("column is of type
     * boolean but default expression is of type integer"), while SQLite stores
     * booleans as integers and wants 0. The difference only shows up at table
     * creation, so it is easy to miss until the schema is built on the other
     * backend.
     */
    public function boolDefault(bool $value = false): string
    {
        if ($this->isPgsql()) {
            return $value ? 'TRUE' : 'FALSE';
        }
        return $value ? '1' : '0';
    }

    /**
     * Whether this connection can do real vector similarity search.
     *
     * pgvector is a PostgreSQL extension; SQLite has no equivalent. So vector
     * RAG is available on PostgreSQL and the SQLite deployment falls back to
     * BM25 lexical retrieval — which is why RetrievalProvider is an interface
     * rather than one implementation.
     */
    public function supportsVectors(): bool
    {
        if (!$this->isPgsql()) {
            return false;
        }
        return self::$vectorReady ??= (bool) $this->scalar(
            "SELECT 1 FROM pg_extension WHERE extname = 'vector'"
        );
    }

    private static ?bool $vectorReady = null;

    /**
     * Create the pgvector extension. Requires the extension to be installed on
     * the server and the role to have rights to create it.
     */
    public function enableVectors(): bool
    {
        if (!$this->isPgsql()) {
            return false;
        }
        try {
            $this->pdo->exec('CREATE EXTENSION IF NOT EXISTS vector');
            self::$vectorReady = null;
            return $this->supportsVectors();
        } catch (\Throwable $e) {
            Logger::warning('pgvector unavailable', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Column type for an embedding of the given width.
     *
     * On PostgreSQL with pgvector this is a real `vector(n)` supporting an
     * HNSW index and `<=>` cosine distance. Elsewhere the embedding is stored
     * as JSON so it survives a backend switch, but cannot be searched by the
     * database.
     */
    public function vectorType(int $dimensions): string
    {
        return $this->supportsVectors() ? "vector({$dimensions})" : $this->jsonType();
    }

    /** Cast a PHP bool to the storage representation this driver expects. */
    public function bool(bool $value): bool|int
    {
        return $this->isPgsql() ? $value : (int) $value;
    }

    /* ---------------------- Query execution ---------------------- */

    /**
     * Run a statement with bound parameters.
     *
     * @param array<string|int, mixed> $params
     */
    public function run(string $sql, array $params = []): \PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($this->normalizeParams($params));
            return $stmt;
        } catch (PDOException $e) {
            Logger::error('SQL failed', ['sql' => $sql, 'error' => $e->getMessage()]);
            throw new RuntimeException('Database query failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function select(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function selectOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function scalar(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    public function transaction(callable $fn): mixed
    {
        // Nested calls reuse the outer transaction rather than failing.
        if ($this->pdo->inTransaction()) {
            return $fn($this);
        }

        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * PDO rejects bool and array parameters, and both appear naturally in
     * application code, so normalise them at the boundary instead of making
     * every call site remember.
     *
     * @param array<string|int, mixed> $params
     * @return array<string|int, mixed>
     */
    private function normalizeParams(array $params): array
    {
        $out = [];
        foreach ($params as $key => $value) {
            $out[$key] = match (true) {
                is_bool($value)  => $this->isPgsql() ? ($value ? 'true' : 'false') : (int) $value,
                is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
                $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
                default          => $value,
            };
        }
        return $out;
    }
}
