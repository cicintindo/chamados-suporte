<?php

declare(strict_types=1);

/** @var array{pendente: int, em_atendimento: int, resolvido: int} $counts */
/** @var array<int, array<string, mixed>> $tickets */
?>
<section class="page-head">
    <div>
        <p class="eyebrow">Painel administrativo</p>
        <h1>Fila de atendimento</h1>
        <p class="muted">Todos os chamados, com autor e situação atualizada em tempo real.</p>
    </div>
</section>

<?php require BASE_PATH . '/views/partials/ticket_stats.php'; ?>

<section class="panel" aria-labelledby="titulo-fila">
    <h2 id="titulo-fila">Chamados</h2>

    <?php if ($tickets === []): ?>
        <div class="empty-state">
            <p>Nenhum chamado na fila.</p>
            <p class="muted">Quando um funcionário abrir uma solicitação, ela aparece aqui.</p>
        </div>
    <?php else: ?>
        <?php
        $showAuthor = true;
        $detailBase = '/admin/ticket.php';
        require BASE_PATH . '/views/partials/tickets_table.php';
        ?>
    <?php endif; ?>
</section>
