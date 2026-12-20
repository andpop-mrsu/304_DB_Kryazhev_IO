<?php

declare(strict_types=1);

function getDbConnection(): PDO
{
    $dataDir = dirname(__DIR__) . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    $dbPath = $dataDir . '/sto.db';
    $initSqlPath = $dataDir . '/db_init.sql';

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $tableExists = (int)$pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='masters'"
    )->fetchColumn();

    if ($tableExists === 0 && file_exists($initSqlPath)) {
        $sql = file_get_contents($initSqlPath);
        if ($sql !== false) {
            $pdo->exec($sql);
        }
    }

    return $pdo;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
