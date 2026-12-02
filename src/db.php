<?php
function conectar(): PDO {
    $url = getenv('DATABASE_URL');
    if (!$url) { die('Falta la variable DATABASE_URL'); }
    $p = parse_url($url);
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $p['host'], $p['port'] ?? 5432, ltrim($p['path'], '/'));
    $pdo = new PDO($dsn, urldecode($p['user']), urldecode($p['pass']), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS participantes (
        id SERIAL PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        correo VARCHAR(150) NOT NULL,
        institucion VARCHAR(150) NOT NULL,
        creado TIMESTAMP DEFAULT NOW()
    )");
    return $pdo;
}
