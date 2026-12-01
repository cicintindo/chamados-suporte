<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_employee();

$id = ticket_id_from($_GET);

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
    flash('error', 'Este chamado já está em atendimento ou foi resolvido e não pode mais ser editado.');
    redirect('/tickets/show.php?id=' . $id);
}

$pageTitle = 'Editar chamado #' . $ticket['id'];
$form = [
    'titulo' => (string) $ticket['titulo'],
    'descricao' => (string) $ticket['descricao'],
    'categoria' => (string) $ticket['categoria'],
    'prioridade' => (string) $ticket['prioridade'],
];
$errors = [];

if (is_post()) {
    csrf_verify();

    [$data, $errors] = validate_ticket_input($_POST);
    $form = array_merge($form, $data);

    if ($errors === []) {
        if (update_ticket_for_user($pdo, $id, $userId, $data)) {
            flash('success', 'Chamado atualizado com sucesso.');
            redirect('/tickets/show.php?id=' . $id);
        }

        flash('error', 'O chamado foi alterado por outro atendimento e não pode mais ser editado.');
        redirect('/tickets/show.php?id=' . $id);
    }
}

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/tickets/form.php';
require BASE_PATH . '/views/layout/footer.php';
