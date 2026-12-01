<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

require_employee();

$user = current_user();
$pdo = db();
$counts = ticket_counts_for_user($pdo, (int) $user['id']);
$tickets = list_tickets_for_user($pdo, (int) $user['id']);

$pageTitle = 'Meus chamados';

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/dashboard/employee.php';
require BASE_PATH . '/views/layout/footer.php';
