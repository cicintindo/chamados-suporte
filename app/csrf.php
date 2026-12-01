<?php

declare(strict_types=1);

/**
 * Proteção CSRF baseada em token sincronizado por sessão.
 *
 * Todo formulário que altera dados deve incluir csrf_field() e toda rota POST
 * deve chamar csrf_verify() antes de validar ou gravar qualquer informação.
 */

function csrf_token(): string
{
    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Gera um novo token após mudança de privilégio (login/logout).
 */
function csrf_rotate(): void
{
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_verify(): void
{
    $token = $_POST['_csrf'] ?? '';

    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        abort(403, 'A sessão expirou ou a requisição é inválida. Recarregue a página e tente novamente.');
    }
}
