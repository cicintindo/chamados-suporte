<?php

declare(strict_types=1);

/** @var array{pendente: int, em_atendimento: int, resolvido: int} $counts */
/** @var array<int, array<string, mixed>> $tickets */
?>
<section class="page-head">
    <div>
        <p class="eyebrow">Painel do funcionário</p>
        <h1>Meus chamados</h1>
        <p class="muted">Acompanhe as solicitações que você abriu e o retorno do suporte.</p>
    </div>
    <a class="btn btn-primary" href="/tickets/create.php">Abrir chamado</a>
</section>

<?php require BASE_PATH . '/views/partials/ticket_stats.php'; ?>

<section class="panel" aria-labelledby="titulo-lista">
    <h2 id="titulo-lista">Solicitações</h2>

    <?php if ($tickets === []): ?>
        <div class="empty-state">
            <p>Você ainda não abriu nenhum chamado.</p>
            <p class="muted">Descreva o problema e acompanhe o atendimento por aqui.</p>
            <a class="btn btn-primary" href="/tickets/create.php">Abrir meu primeiro chamado</a>
        </div>
    <?php else: ?>
        <?php require BASE_PATH . '/views/partials/tickets_table.php'; ?>
    <?php endif; ?>
</section>
