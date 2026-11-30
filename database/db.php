<?php

function db(): PDO
{
    static $pdo = null; 

    if($pdo == null) {
        $url = parse_url(getenv('DATABASE_URL'));

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s',
            $url['host'],
            $url['port'] ?? 5432,
            ltrim($url['path'], '/'));

        $pdo = new PDO(
            $dsn,
            urldecode($url['user']),
            urldecode($url['pass']),
            [
                PDO::ATTR_ERRMODE => PDO ::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
            );
    }

    return $pdo;
}