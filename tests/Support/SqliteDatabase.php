<?php
declare(strict_types=1);

namespace App\Tests\Support;

// A new, empty in-memory database with the ledger tables.
final class SqliteDatabase
{
    public static function create(): \PDO
    {
        $pdo = new \PDO('sqlite::memory:', options: [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA foreign_keys = ON');   // off by default in SQLite
        $pdo->exec(file_get_contents(__DIR__ . '/sqlite-schema.sql'));

        // stand-in for Oracle's TO_CHAR: SQLite already stores the date as 'YYYY-MM-DD HH:MM:SS'
        $pdo->sqliteCreateFunction('TO_CHAR', fn (string $value, string $format): string => $value, 2);

        return $pdo;
    }
}
