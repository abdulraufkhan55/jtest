<?php

declare(strict_types=1);

function talentflow_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('TALENTFLOW_DB_HOST') ?: '127.0.0.1';
    $port = getenv('TALENTFLOW_DB_PORT') ?: '3306';
    $dbName = getenv('TALENTFLOW_DB_NAME') ?: 'talentflow_db';
    $username = getenv('TALENTFLOW_DB_USER') ?: 'root';
    $password = getenv('TALENTFLOW_DB_PASSWORD') ?: '';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}
