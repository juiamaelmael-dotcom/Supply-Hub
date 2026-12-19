<?php
/**
 * SupplyHub - Database Connection
 * PDO / SQLite
 */

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dbDir = __DIR__ . '/../database';
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0775, true);
    }
    $dbPath = $dbDir . '/supplyhub.sqlite';
    $needsSetup = !file_exists($dbPath);

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($needsSetup) {
        require_once __DIR__ . '/../database/setup.php';
        setup_database($pdo);
    }

    return $pdo;
}
