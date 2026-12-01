<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_admin();

$id = ticket_id_from($_GET);

if ($id === null) {
    abort(404, 'Chamado não encontrado.');
}

$ticket = find_ticket_for_admin(db(), $id);

if ($ticket === null) {
    abort(404, 'Chamado não encontrado.');
}

$nextStatus = ticket_next_status((string) $ticket['status']);
$pageTitle = 'Atender chamado #' . $ticket['id'];

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/admin/ticket.php';
require BASE_PATH . '/views/layout/footer.php';
