<?php

declare(strict_types=1);

/** @var array{pendente: int, em_atendimento: int, resolvido: int} $counts */
?>
<div class="stat-grid" aria-label="Totais por situação">
    <?php foreach (ticket_status_labels() as $statusKey => $statusLabel): ?>
        <div class="stat-card stat-<?= e(str_replace('_', '-', $statusKey)) ?>">
            <span class="stat-label"><?= e($statusLabel) ?></span>
            <span class="stat-value"><?= (int) ($counts[$statusKey] ?? 0) ?></span>
        </div>
    <?php endforeach; ?>
</div>
