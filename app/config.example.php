<?php

declare(strict_types=1);

/**
 * Configuração de exemplo.
 *
 * Copie este arquivo para app/config.php e ajuste os valores do ambiente local.
 * O arquivo app/config.php é ignorado pelo Git e não deve ser versionado.
 *
 * Todas as chaves podem ser sobrescritas por variáveis de ambiente, o que
 * facilita a execução em outro host/porta sem editar o arquivo.
 */

$env = static function (string $key, string $default): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

return [
    'app' => [
        'name' => $env('APP_NAME', 'Sistema de Chamados'),
        'debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'timezone' => $env('APP_TIMEZONE', 'America/Sao_Paulo'),
    ],
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'chamados_suporte'),
        'user' => $env('DB_USER', 'root'),
        'pass' => $env('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
];
