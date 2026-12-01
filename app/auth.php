<?php

declare(strict_types=1);

/**
 * Identidade, sessão e autorização centralizadas.
 *
 * A sessão guarda apenas o user_id. O perfil é sempre recarregado do banco,
 * evitando que um dado antigo ou manipulado na sessão conceda privilégio.
 */

const SESSION_IDLE_TIMEOUT = 1800;      // 30 minutos sem atividade
const SESSION_ABSOLUTE_TIMEOUT = 28800; // 8 horas desde a autenticação

/**
 * Encerra a sessão atual e remove o cookie.
 */
function destroy_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];

        if (ini_get('session.use_cookies') === '1') {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] !== '' ? $params['path'] : '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => 'Lax',
            ]);
        }

        session_destroy();
    }
}

/**
 * Indica se a sessão autenticada expirou por inatividade ou limite absoluto.
 */
function session_expired(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }

    $now = time();
    $last = $_SESSION['_last_activity'] ?? null;
    $started = $_SESSION['_session_started'] ?? null;

    if (is_int($last) && ($now - $last) > SESSION_IDLE_TIMEOUT) {
        return true;
    }

    return is_int($started) && ($now - $started) > SESSION_ABSOLUTE_TIMEOUT;
}

/**
 * Marca atividade autenticada na sessão.
 */
function session_touch(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION['_last_activity'] = time();

    if (!isset($_SESSION['_session_started']) || !is_int($_SESSION['_session_started'])) {
        $_SESSION['_session_started'] = time();
    }
}

function current_user(): ?array
{
    if (array_key_exists('_current_user', $GLOBALS)) {
        return $GLOBALS['_current_user'];
    }

    $userId = $_SESSION['user_id'] ?? null;

    if (is_string($userId) && ctype_digit($userId)) {
        $userId = (int) $userId;
    }

    if (!is_int($userId) || $userId <= 0) {
        return $GLOBALS['_current_user'] = null;
    }

    if (session_expired()) {
        destroy_session();

        return $GLOBALS['_current_user'] = null;
    }

    $user = find_user_by_id(db(), $userId);

    if ($user === null) {
        unset($_SESSION['user_id']);

        return $GLOBALS['_current_user'] = null;
    }

    session_touch();

    return $GLOBALS['_current_user'] = $user;
}

/**
 * Descarta o cache em memória após login/logout na mesma requisição.
 */
function reset_current_user(): void
{
    unset($GLOBALS['_current_user']);
}

function is_authenticated(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();

    return $user !== null && $user['perfil'] === 'administrador';
}

function is_employee(): bool
{
    $user = current_user();

    return $user !== null && $user['perfil'] === 'funcionario';
}

/**
 * Destino padrão após autenticação, conforme o perfil carregado do banco.
 */
function dashboard_path(): string
{
    return is_admin() ? '/admin/dashboard.php' : '/dashboard.php';
}

function require_guest(): void
{
    if (is_authenticated()) {
        redirect(dashboard_path());
    }
}

function require_login(): void
{
    if (!is_authenticated()) {
        redirect('/login.php');
    }
}

function require_employee(): void
{
    require_login();

    if (!is_employee()) {
        abort(403, 'Seu perfil não tem permissão para acessar esta página.');
    }
}

function require_admin(): void
{
    require_login();

    if (!is_admin()) {
        abort(403, 'Seu perfil não tem permissão para acessar esta página.');
    }
}
