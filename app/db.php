<?php

declare(strict_types=1);

/**
 * Conexão PDO única com MySQL/MariaDB.
 *
 * Todas as consultas da aplicação usam prepared statements nativos
 * (PDO::ATTR_EMULATE_PREPARES = false).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = (string) app_config('db.host', '127.0.0.1');
    $port = (int) app_config('db.port', 3306);
    $name = (string) app_config('db.name', 'chamados_suporte');
    $user = (string) app_config('db.user', 'root');
    $pass = (string) app_config('db.pass', '');
    $charset = (string) app_config('db.charset', 'utf8mb4');

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $host,
        $port,
        $name,
        $charset
    );

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        $pdo->exec("SET time_zone = '-03:00'");
    } catch (PDOException $exception) {
        // O detalhe técnico vai apenas para o log; o usuário recebe uma mensagem genérica.
        error_log('[db] ' . $exception->getMessage());
        abort(500, 'Não foi possível concluir a operação. Tente novamente mais tarde.');
    }

    return $pdo;
}
