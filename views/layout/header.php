<?php

declare(strict_types=1);

$appName = (string) app_config('app.name', 'Sistema de Chamados');
$pageTitle = $pageTitle ?? 'Início';
$currentUser = current_user();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle) ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/">
            <span class="brand-mark" aria-hidden="true">CS</span>
            <span><?= e($appName) ?></span>
        </a>

        <nav class="site-nav" aria-label="Navegação principal">
            <?php if ($currentUser !== null): ?>
                <a href="<?= e(dashboard_path()) ?>">Painel</a>
                <?php if (is_employee()): ?>
                    <a href="/tickets/create.php">Novo chamado</a>
                <?php endif; ?>
                <span class="nav-user"><?= e($currentUser['nome']) ?></span>
                <form method="post" action="/logout.php" class="nav-logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-small btn-secondary">Sair</button>
                </form>
            <?php else: ?>
                <a href="/login.php">Entrar</a>
                <a class="btn btn-small btn-primary" href="/register.php">Criar conta</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="conteudo" class="container main-content">
    <?php require BASE_PATH . '/views/partials/alerts.php'; ?>
