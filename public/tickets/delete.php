<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_employee();

if (!is_post()) {
    abort(405, 'A exclusão só é permitida pelo formulário do chamado.');
}

csrf_verify();

$id = ticket_id_from($_POST);

if ($id === null) {
    abort(404, 'Chamado não encontrado.');
}

$pdo = db();
$userId = (int) current_user()['id'];
$ticket = find_ticket_for_user($pdo, $id, $userId);

if ($ticket === null) {
    abort(404, 'Chamado não encontrado.');
}

if (!ticket_is_editable($ticket)) {
    flash('error', 'Este chamado já está em atendimento ou foi resolvido e não pode ser excluído.');
    redirect('/tickets/show.php?id=' . $id);
}

if (delete_ticket_for_user($pdo, $id, $userId)) {
    flash('success', 'Chamado excluído.');
} else {
    flash('error', 'Não foi possível excluir: o chamado mudou de situação.');
}

redirect('/dashboard.php');
