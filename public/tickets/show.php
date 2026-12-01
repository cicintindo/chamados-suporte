<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_employee();

$id = ticket_id_from($_GET);

if ($id === null) {
    abort(404, 'Chamado não encontrado.');
}

$ticket = find_ticket_for_user(db(), $id, (int) current_user()['id']);

if ($ticket === null) {
    abort(404, 'Chamado não encontrado.');
}

$pageTitle = 'Chamado #' . $ticket['id'];

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/tickets/show.php';
require BASE_PATH . '/views/layout/footer.php';
