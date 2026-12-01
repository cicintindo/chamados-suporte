<?php

declare(strict_types=1);

/**
 * Bootstrap único da aplicação.
 *
 * Ordem: configuração de erros e headers, configuração, fuso horário, sessão,
 * conexão e bibliotecas de domínio.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/app/helpers.php';

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

$logDir = BASE_PATH . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logDir . '/app.log');

if (PHP_SAPI !== 'cli') {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header(
        "Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; "
        . "frame-ancestors 'none'; object-src 'none'; frame-src 'none'; worker-src 'none'; "
        . "manifest-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'"
    );
    header('Cache-Control: no-store, private');
}

$configFile = BASE_PATH . '/app/config.php';

if (!is_file($configFile)) {
    abort(
        500,
        'Arquivo de configuração ausente. Copie app/config.example.php para app/config.php e ajuste a conexão.'
    );
}

try {
    $config = require $configFile;
} catch (Throwable $exception) {
    error_log('[config] ' . $exception->getMessage());
    abort(500, 'Não foi possível carregar a configuração da aplicação.');
}

if (!is_array($config)) {
    abort(500, 'A configuração da aplicação é inválida.');
}

$GLOBALS['app_config'] = $config;

date_default_timezone_set((string) app_config('app.timezone', 'America/Sao_Paulo'));

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('CHAMADOS_SESSID');
    session_start();
}

require_once BASE_PATH . '/app/db.php';
require_once BASE_PATH . '/app/csrf.php';
require_once BASE_PATH . '/app/security.php';
require_once BASE_PATH . '/app/validation.php';
require_once BASE_PATH . '/app/users.php';
require_once BASE_PATH . '/app/tickets.php';
require_once BASE_PATH . '/app/auth.php';

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        '[uncaught] %s in %s:%d',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    abort(500, 'Não foi possível concluir a operação. Tente novamente mais tarde.');
});
