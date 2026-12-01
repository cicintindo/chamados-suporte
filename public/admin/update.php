<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_admin();

if (!is_post()) {
    abort(405, 'A atualização só é permitida pelo formulário do chamado.');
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

[$data, $errors] = validate_ticket_update($_POST);

if ($errors !== []) {
    flash('error', (string) reset($errors));
    redirect('/admin/ticket.php?id=' . $id);
}

$response = $data['resposta'] === '' ? null : $data['resposta'];
$result = admin_update_ticket($pdo, $id, $data['status'], $response);

if ($result['missing']) {
    abort(404, 'Chamado não encontrado.');
}

if ($result['conflict']) {
    flash('error', 'A situação foi alterada por outro atendimento. Recarregue a página e confira o estado atual.');
    redirect('/admin/ticket.php?id=' . $id);
}

flash('success', 'Chamado atualizado com sucesso.');
redirect('/admin/ticket.php?id=' . $id);
