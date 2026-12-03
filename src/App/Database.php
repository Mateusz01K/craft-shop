<?php

declare(strict_types=1);

namespace CraftShop\App;

use PDO;
use PDOStatement;

/**
 * Thin layer over PDO: parameterised queries only, plus a query log for the developer bar.
 */
final class Database
{
    private PDO $pdo;

    /** @var list<array{sql: string, ms: float}> */
    private array $log = [];

    public function __construct(string $dsn)
    {
        $this->pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
    }

    public static function sqlite(string $path): self
    {
        if ($path !== ':memory:' && !is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        return new self('sqlite:' . $path);
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $start = hrtime(true);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $this->log[] = [
            'sql' => trim((string) preg_replace('/\s+/', ' ', $sql)),
            'ms' => (hrtime(true) - $start) / 1e6,
        ];
        return $stmt;
    }

    /** @return list<array<string, mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public function insert(string $sql, array $params = []): int
    {
        $this->query($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    public function exec(string $sql): void
    {
        $this->pdo->exec($sql);
    }

    /**
     * @template T
     * @param callable(self): T $fn
     * @return T
     */
    public function transaction(callable $fn): mixed
    {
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

    /** @return list<array{sql: string, ms: float}> */
    public function log(): array
    {
        return $this->log;
    }
}
