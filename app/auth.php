<?php

declare(strict_types=1);

/**
 * Identidade e autorização centralizadas.
 *
 * A sessão guarda apenas o user_id. O perfil é sempre recarregado do banco,
 * evitando que um dado antigo ou manipulado na sessão conceda privilégio.
 */

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }

    $loaded = true;

    $userId = $_SESSION['user_id'] ?? null;

    if (is_string($userId) && ctype_digit($userId)) {
        $userId = (int) $userId;
    }

    if (!is_int($userId) || $userId <= 0) {
        return null;
    }

    $user = find_user_by_id(db(), $userId);

    if ($user === null) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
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
