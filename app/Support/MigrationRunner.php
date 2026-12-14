<?php

declare(strict_types=1);

namespace Liga\Support;

use PDO;
use RuntimeException;

final class MigrationRunner
{
    public static function run(PDO $pdo, string $directory): void
    {
        self::createMigrationsTable($pdo);

        foreach (self::migrationFiles($directory) as $file) {
            $name = basename($file);
            if (self::alreadyRan($pdo, $name)) {
                continue;
            }

            $migration = self::loadMigration($file, $name);
            $migration($pdo);
            self::recordMigration($pdo, $name);
        }
    }

    private static function createMigrationsTable(PDO $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    migration VARCHAR(255) NOT NULL UNIQUE,
                    ran_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB'
            );
        } elseif ($driver === 'sqlite') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    migration TEXT NOT NULL UNIQUE,
                    ran_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                )'
            );
        } else {
            throw new RuntimeException("El controlador PDO {$driver} no está soportado.");
        }
    }

    private static function migrationFiles(string $directory): array
    {
        $files = glob($directory . DIRECTORY_SEPARATOR . '*.php');
        if ($files === false) {
            throw new RuntimeException('No se pudo leer el directorio de migraciones.');
        }

        sort($files, SORT_STRING);

        return $files;
    }

    private static function alreadyRan(PDO $pdo, string $name): bool
    {
        $check = $pdo->prepare('SELECT 1 FROM migrations WHERE migration = :migration LIMIT 1');
        $check->execute(['migration' => $name]);

        return (bool) $check->fetchColumn();
    }

    private static function loadMigration(string $file, string $name): callable
    {
        $migration = require $file;
        if (!is_callable($migration)) {
            throw new RuntimeException("La migración {$name} no devuelve una función ejecutable.");
        }

        return $migration;
    }

    private static function recordMigration(PDO $pdo, string $name): void
    {
        $record = $pdo->prepare('INSERT INTO migrations (migration) VALUES (:migration)');
        $record->execute(['migration' => $name]);
    }
}