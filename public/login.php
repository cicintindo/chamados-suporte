<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

require_guest();

$pageTitle = 'Entrar';

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/auth/login.php';
require BASE_PATH . '/views/layout/footer.php';
