<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';

require_admin();

$user = current_user();
$pdo = db();
$counts = ticket_counts_all($pdo);
$tickets = list_all_tickets($pdo);

$pageTitle = 'Painel administrativo';

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/dashboard/admin.php';
require BASE_PATH . '/views/layout/footer.php';
