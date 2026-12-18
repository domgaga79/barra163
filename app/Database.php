<?php
declare(strict_types=1);

final class Database
{
    private static $pdo;
    private static $savepoint = 0;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $d = config()['db'];
            $dsn = 'mysql:host=' . $d['host'] . ';port=' . ($d['port'] ?? 3306) . ';dbname=' . $d['database'] . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, $d['username'], $d['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo->exec("SET time_zone = '+00:00'");
            // Current reads after a unit lock see reservations committed by another request.
            self::$pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }
        return self::$pdo;
    }

    public static function all(string $sql, array $params = []): array
    {
        $s = self::connection()->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $s = self::connection()->prepare($sql);
        $s->execute($params);
        $r = $s->fetch();
        return $r === false ? null : $r;
    }

    public static function execute(string $sql, array $params = []): int
    {
        $s = self::connection()->prepare($sql);
        $s->execute($params);
        return $s->rowCount();
    }

    public static function transaction(callable $callback)
    {
        $pdo = self::connection();
        if ($pdo->inTransaction()) {
            $name = 'b163_' . (++self::$savepoint);
            $pdo->exec('SAVEPOINT ' . $name);
            try {
                $result = $callback();
                $pdo->exec('RELEASE SAVEPOINT ' . $name);
                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK TO SAVEPOINT ' . $name);
                    $pdo->exec('RELEASE SAVEPOINT ' . $name);
                }
                throw $e;
            }
        }
        $pdo->beginTransaction();
        try {
            $r = $callback();
            $pdo->commit();
            return $r;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
