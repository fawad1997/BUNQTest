<?php

declare(strict_types=1);

/**
 * Database migration script.
 *
 * Creates (or re-creates) the SQLite database from schema.sql.
 * Usage: php database/migrate.php [--fresh]
 *
 *   --fresh   Drop & recreate the database file before applying the schema.
 */

$baseDir = dirname(__DIR__);
$dbPath  = getenv('DB_PATH') ?: $baseDir . '/database/database.sqlite';
$schema  = $baseDir . '/database/schema.sql';

if (!file_exists($schema)) {
    fwrite(STDERR, "Schema file not found: {$schema}\n");
    exit(1);
}

$fresh = in_array('--fresh', $argv, true);

if ($fresh && file_exists($dbPath)) {
    unlink($dbPath);
    echo "Removed existing database.\n";
}

// Ensure the directory exists
$dir = dirname($dbPath);
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

try {
    $pdo = new PDO("sqlite:{$dbPath}");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');

    $sql = file_get_contents($schema);
    $pdo->exec($sql);

    echo "Database migrated successfully: {$dbPath}\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Migration failed: {$e->getMessage()}\n");
    exit(1);
}
