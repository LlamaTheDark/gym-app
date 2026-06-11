<?php

declare(strict_types=1);

namespace App\Shared\Database;

use PDO;

final class Database {
    private static ?PDO $pdo = null;

    public static function pdo(): PDO {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $pdo = new PDO(
            config('database.dsn'),
            config('database.user'),
            config('database.password'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        );

        self::$pdo = $pdo;
        return $pdo;
    }
}
