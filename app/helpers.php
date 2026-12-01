<?php

declare(strict_types=1);

/**
 * Helpers genéricos: configuração, escape, redirecionamento, flash e erros.
 */

/**
 * Lê uma chave da configuração usando notação de ponto (ex.: "db.host").
 */
function app_config(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['app_config'] ?? [];

    if (!is_array($config)) {
        return $default;
    }

    $value = $config;

    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

/**
 * Escapa qualquer valor para saída em HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Conta caracteres com suporte a UTF-8 quando mbstring está disponível.
 */
function str_length(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

/**
 * Redireciona para uma rota interna e encerra a requisição.
 *
 * Aceita apenas caminhos locais: destinos absolutos e protocol-relative
 * (`//host`) são descartados para evitar open redirect.
 */
function redirect(string $location): never
{
    $isInternal = $location !== ''
        && $location[0] === '/'
        && !str_starts_with($location, '//')
        && preg_match('/[\r\n]/', $location) !== 1;

    if (!$isInternal) {
        $location = '/';
    }

    header('Location: ' . $location, true, 302);
    exit;
}

/**
 * Formata uma data do banco (Y-m-d H:i:s) para exibição.
 */
function format_datetime(?string $value, string $format = 'd/m/Y H:i'): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($value))->format($format);
    } catch (Throwable) {
        return '—';
    }
}

/**
 * Mantém o valor selecionado em <option>/<input> de formulários.
 */
function selected(string $current, string $expected): string
{
    return $current === $expected ? ' selected' : '';
}

/**
 * Define ou consome uma mensagem flash da sessão.
 */
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);

    return is_string($value) ? $value : null;
}

/**
 * Encerra a requisição com um status HTTP e uma página genérica.
 *
 * Não exibe stack trace, SQL, caminhos internos ou detalhes de configuração.
 */
function abort(int $status, string $message = ''): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $titles = [
        400 => 'Requisição inválida',
        403 => 'Acesso negado',
        404 => 'Página não encontrada',
        405 => 'Método não permitido',
        419 => 'Sessão expirada',
        500 => 'Erro interno',
    ];

    $title = $titles[$status] ?? 'Erro';
    $message = $message !== '' ? $message : 'Não foi possível concluir a solicitação.';

    echo '<!doctype html>';
    echo '<html lang="pt-BR">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · ' . e(app_config('app.name', 'Sistema de Chamados')) . '</title>';
    echo '<link rel="stylesheet" href="/assets/app.css">';
    echo '</head>';
    echo '<body class="error-page">';
    echo '<main class="container error-card">';
    echo '<p class="error-code">' . e((string) $status) . '</p>';
    echo '<h1>' . e($title) . '</h1>';
    echo '<p>' . e($message) . '</p>';
    echo '<p><a class="btn btn-primary" href="/">Voltar ao início</a></p>';
    echo '</main>';
    echo '</body>';
    echo '</html>';

    exit;
}

/**
 * Indica se a requisição atual é POST.
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}
