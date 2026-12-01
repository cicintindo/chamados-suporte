<?php

declare(strict_types=1);

/**
 * Acesso e regras dos chamados.
 *
 * Toda consulta usa prepared statements. As mutações do funcionário incluem
 * `user_id` e `status` no WHERE (proteção contra IDOR e corrida); as do
 * administrador usam transação com SELECT ... FOR UPDATE para conferir o
 * status antes de gravar.
 */

const TICKET_SELECT = 'SELECT t.id, t.user_id, t.titulo, t.descricao, t.categoria, t.prioridade,
        t.status, t.resposta, t.created_at, t.updated_at,
        u.nome AS autor_nome, u.email AS autor_email
     FROM tickets t
     INNER JOIN users u ON u.id = t.user_id';

function ticket_status_labels(): array
{
    return [
        'pendente' => 'Pendente',
        'em_atendimento' => 'Em atendimento',
        'resolvido' => 'Resolvido',
    ];
}

function ticket_category_labels(): array
{
    return [
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede' => 'Rede',
        'outros' => 'Outros',
    ];
}

function ticket_priority_labels(): array
{
    return [
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
    ];
}

function ticket_status_values(): array
{
    return array_keys(ticket_status_labels());
}

function ticket_status_label(string $status): string
{
    return ticket_status_labels()[$status] ?? $status;
}

function ticket_category_label(string $category): string
{
    return ticket_category_labels()[$category] ?? $category;
}

function ticket_priority_label(string $priority): string
{
    return ticket_priority_labels()[$priority] ?? $priority;
}

function ticket_status_class(string $status): string
{
    return 'status-' . str_replace('_', '-', $status);
}

function ticket_priority_class(string $priority): string
{
    return 'priority-' . $priority;
}

/**
 * Próximo status permitido. `null` para o estado final.
 */
function ticket_next_status(string $status): ?string
{
    return match ($status) {
        'pendente' => 'em_atendimento',
        'em_atendimento' => 'resolvido',
        default => null,
    };
}

/**
 * Chamado editável/excluível pelo autor.
 */
function ticket_is_editable(array $ticket): bool
{
    return ($ticket['status'] ?? '') === 'pendente';
}

/**
 * Lê um id positivo de GET/POST sem confiar no tipo.
 */
function ticket_id_from(array $source): ?int
{
    $id = $source['id'] ?? null;

    if (is_string($id) && ctype_digit($id)) {
        $id = (int) $id;
    }

    return is_int($id) && $id > 0 ? $id : null;
}

function find_ticket_for_user(PDO $pdo, int $id, int $userId): ?array
{
    $stmt = $pdo->prepare(TICKET_SELECT . ' WHERE t.id = ? AND t.user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);

    $ticket = $stmt->fetch();

    return is_array($ticket) ? $ticket : null;
}

function find_ticket_for_admin(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(TICKET_SELECT . ' WHERE t.id = ? LIMIT 1');
    $stmt->execute([$id]);

    $ticket = $stmt->fetch();

    return is_array($ticket) ? $ticket : null;
}

function list_tickets_for_user(PDO $pdo, int $userId, ?string $status = null): array
{
    $sql = TICKET_SELECT . ' WHERE t.user_id = ?';
    $params = [$userId];

    if ($status !== null && in_array($status, ticket_status_values(), true)) {
        $sql .= ' AND t.status = ?';
        $params[] = $status;
    }

    $sql .= " ORDER BY FIELD(t.status, 'pendente', 'em_atendimento', 'resolvido'), t.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function list_all_tickets(PDO $pdo, ?string $status = null): array
{
    $sql = TICKET_SELECT;
    $params = [];

    if ($status !== null && in_array($status, ticket_status_values(), true)) {
        $sql .= ' WHERE t.status = ?';
        $params[] = $status;
    }

    $sql .= " ORDER BY FIELD(t.status, 'pendente', 'em_atendimento', 'resolvido'), t.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * @param array<int, array{status: string, total: int|string}> $rows
 * @return array{pendente: int, em_atendimento: int, resolvido: int}
 */
function normalize_ticket_counts(array $rows): array
{
    $counts = ['pendente' => 0, 'em_atendimento' => 0, 'resolvido' => 0];

    foreach ($rows as $row) {
        $status = (string) ($row['status'] ?? '');

        if (array_key_exists($status, $counts)) {
            $counts[$status] = (int) ($row['total'] ?? 0);
        }
    }

    return $counts;
}

function ticket_counts_for_user(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = ? GROUP BY status'
    );
    $stmt->execute([$userId]);

    return normalize_ticket_counts($stmt->fetchAll());
}

function ticket_counts_all(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status');

    return normalize_ticket_counts($stmt->fetchAll());
}

/**
 * Cria sempre em nome do usuário da sessão, pendente e sem resposta.
 */
function create_ticket(PDO $pdo, int $userId, array $data): int
{
    $stmt = $pdo->prepare(
        "INSERT INTO tickets (user_id, titulo, descricao, categoria, prioridade, status, resposta)
         VALUES (?, ?, ?, ?, ?, 'pendente', NULL)"
    );
    $stmt->execute([
        $userId,
        $data['titulo'],
        $data['descricao'],
        $data['categoria'],
        $data['prioridade'],
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Atualiza apenas chamado do próprio autor e ainda pendente.
 *
 * `rowCount()` pode ser 0 quando os valores enviados são idênticos aos
 * gravados; nesse caso o chamado continua editável e a operação é sucesso.
 */
function update_ticket_for_user(PDO $pdo, int $id, int $userId, array $data): bool
{
    $stmt = $pdo->prepare(
        "UPDATE tickets
         SET titulo = ?, descricao = ?, categoria = ?, prioridade = ?
         WHERE id = ? AND user_id = ? AND status = 'pendente'"
    );
    $stmt->execute([
        $data['titulo'],
        $data['descricao'],
        $data['categoria'],
        $data['prioridade'],
        $id,
        $userId,
    ]);

    if ($stmt->rowCount() > 0) {
        return true;
    }

    $check = $pdo->prepare('SELECT status FROM tickets WHERE id = ? AND user_id = ? LIMIT 1');
    $check->execute([$id, $userId]);
    $status = $check->fetchColumn();

    return $status === 'pendente';
}

function delete_ticket_for_user(PDO $pdo, int $id, int $userId): bool
{
    $stmt = $pdo->prepare(
        "DELETE FROM tickets WHERE id = ? AND user_id = ? AND status = 'pendente'"
    );
    $stmt->execute([$id, $userId]);

    return $stmt->rowCount() > 0;
}

/**
 * Atualização administrativa atômica de status e resposta.
 *
 * O status só pode permanecer igual ou avançar uma etapa do fluxo
 * `pendente → em_atendimento → resolvido`.
 *
 * @return array{ok: bool, conflict: bool, missing: bool}
 */
function admin_update_ticket(PDO $pdo, int $id, string $newStatus, ?string $response): array
{
    if (!in_array($newStatus, ticket_status_values(), true)) {
        return ['ok' => false, 'conflict' => true, 'missing' => false];
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT status FROM tickets WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            $pdo->rollBack();

            return ['ok' => false, 'conflict' => false, 'missing' => true];
        }

        $current = (string) $current;

        if ($newStatus !== $current && ticket_next_status($current) !== $newStatus) {
            $pdo->rollBack();

            return ['ok' => false, 'conflict' => true, 'missing' => false];
        }

        $update = $pdo->prepare('UPDATE tickets SET status = ?, resposta = ? WHERE id = ?');
        $update->execute([$newStatus, $response, $id]);

        $pdo->commit();

        return ['ok' => true, 'conflict' => false, 'missing' => false];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

function delete_ticket_for_admin(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM tickets WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}
