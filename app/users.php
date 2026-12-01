<?php

declare(strict_types=1);

/**
 * Acesso à tabela users.
 *
 * As consultas usam prepared statements e nunca interpelam valores na SQL.
 */

function find_user_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, nome, email, password_hash, perfil, created_at
         FROM users
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->execute([normalize_email($email)]);

    $user = $stmt->fetch();

    return is_array($user) ? $user : null;
}

function find_user_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, nome, email, perfil, created_at
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);

    $user = $stmt->fetch();

    return is_array($user) ? $user : null;
}

function email_exists(PDO $pdo, string $email): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([normalize_email($email)]);

    return $stmt->fetchColumn() !== false;
}

/**
 * Cria sempre um funcionário. O perfil não vem da requisição (RS10).
 *
 * @throws RuntimeException quando o hash de senha não pode ser gerado.
 */
function create_employee(PDO $pdo, string $nome, string $email, string $password): int
{
    $hash = password_hash($password, PASSWORD_DEFAULT);

    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('Não foi possível gerar o hash da senha.');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO users (nome, email, password_hash, perfil)
         VALUES (?, ?, ?, 'funcionario')"
    );
    $stmt->execute([trim($nome), normalize_email($email), $hash]);

    return (int) $pdo->lastInsertId();
}

/**
 * Identifica violação da UNIQUE de e-mail sem expor detalhes do driver.
 */
function is_duplicate_email_error(PDOException $exception): bool
{
    $driverCode = $exception->errorInfo[1] ?? null;

    return (int) $driverCode === 1062
        || str_contains($exception->getMessage(), 'Duplicate entry');
}

/**
 * Atualiza o hash quando o algoritmo/custo padrão muda.
 */
function update_user_password_hash(PDO $pdo, int $userId, string $password): void
{
    $hash = password_hash($password, PASSWORD_DEFAULT);

    if (!is_string($hash) || $hash === '') {
        return;
    }

    $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->execute([$hash, $userId]);
}
