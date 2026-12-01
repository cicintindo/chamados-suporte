<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $tickets */
/** @var bool $showAuthor */
/** @var string $detailBase */
$showAuthor = $showAuthor ?? false;
$detailBase = $detailBase ?? '/tickets/show.php';
?>
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th scope="col">Chamado</th>
                <?php if ($showAuthor): ?>
                    <th scope="col">Autor</th>
                <?php endif; ?>
                <th scope="col">Categoria</th>
                <th scope="col">Prioridade</th>
                <th scope="col">Situação</th>
                <th scope="col">Aberto em</th>
                <th scope="col"><span class="visually-hidden">Ações</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tickets as $ticket): ?>
                <?php $detailUrl = $detailBase . '?id=' . (int) $ticket['id']; ?>
                <tr>
                    <td data-label="Chamado">
                        <a href="<?= e($detailUrl) ?>"><?= e($ticket['titulo']) ?></a>
                        <span class="ticket-id">#<?= (int) $ticket['id'] ?></span>
                    </td>
                    <?php if ($showAuthor): ?>
                        <td data-label="Autor">
                            <?= e($ticket['autor_nome']) ?>
                            <span class="ticket-id"><?= e($ticket['autor_email']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td data-label="Categoria"><?= e(ticket_category_label((string) $ticket['categoria'])) ?></td>
                    <td data-label="Prioridade">
                        <span class="badge <?= e(ticket_priority_class((string) $ticket['prioridade'])) ?>">
                            <?= e(ticket_priority_label((string) $ticket['prioridade'])) ?>
                        </span>
                    </td>
                    <td data-label="Situação">
                        <span class="badge <?= e(ticket_status_class((string) $ticket['status'])) ?>">
                            <?= e(ticket_status_label((string) $ticket['status'])) ?>
                        </span>
                    </td>
                    <td data-label="Aberto em"><?= e(format_datetime((string) $ticket['created_at'])) ?></td>
                    <td data-label="Ações" class="cell-actions">
                        <a class="btn btn-small btn-secondary" href="<?= e($detailUrl) ?>">
                            <?= $showAuthor ? 'Atender' : 'Ver' ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
