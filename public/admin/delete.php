<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_admin();

if (!is_post()) {
    abort(405, 'A exclusão só é permitida pelo formulário do chamado.');
}

csrf_verify();

$id = ticket_id_from($_POST);

if ($id === null) {
    abort(404, 'Chamado não encontrado.');
}

$pdo = db();
$ticket = find_ticket_for_admin($pdo, $id);

if ($ticket === null) {
    abort(404, 'Chamado não encontrado.');
}

if (delete_ticket_for_admin($pdo, $id)) {
    flash('success', 'Chamado #' . $id . ' excluído.');
} else {
    flash('error', 'Não foi possível excluir o chamado.');
}

redirect('/admin/dashboard.php');
