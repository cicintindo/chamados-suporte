<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

if (!is_post()) {
    abort(405, 'Use o botão “Sair” para encerrar a sessão.');
}

csrf_verify();
destroy_session();

redirect('/login.php');
