<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_employee();

$pageTitle = 'Abrir chamado';
$form = [
    'titulo' => '',
    'descricao' => '',
    'categoria' => 'hardware',
    'prioridade' => 'media',
];
$errors = [];

if (is_post()) {
    csrf_verify();

    [$data, $errors] = validate_ticket_input($_POST);
    $form = array_merge($form, $data);

    if ($errors === []) {
        create_ticket(db(), (int) current_user()['id'], $data);

        flash('success', 'Chamado aberto com sucesso.');
        redirect('/dashboard.php');
    }
}

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/tickets/form.php';
require BASE_PATH . '/views/layout/footer.php';
