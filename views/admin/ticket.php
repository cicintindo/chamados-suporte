<?php

declare(strict_types=1);

/** @var array<string, mixed> $ticket */
/** @var string|null $nextStatus */
$statusLabels = ticket_status_labels();
?>
<p class="breadcrumb"><a href="/admin/dashboard.php">← Voltar à fila</a></p>

<article class="ticket-detail">
    <header class="page-head">
        <div>
            <p class="eyebrow">Chamado #<?= (int) $ticket['id'] ?></p>
            <h1><?= e($ticket['titulo']) ?></h1>
            <p class="badge-row">
                <span class="badge <?= e(ticket_status_class((string) $ticket['status'])) ?>">
                    <?= e(ticket_status_label((string) $ticket['status'])) ?>
                </span>
                <span class="badge <?= e(ticket_priority_class((string) $ticket['prioridade'])) ?>">
                    Prioridade <?= e(ticket_priority_label((string) $ticket['prioridade'])) ?>
                </span>
                <span class="badge badge-neutral"><?= e(ticket_category_label((string) $ticket['categoria'])) ?></span>
            </p>
        </div>
    </header>

    <dl class="detail-grid">
        <div>
            <dt>Autor</dt>
            <dd><?= e($ticket['autor_nome']) ?><br><span class="muted"><?= e($ticket['autor_email']) ?></span></dd>
        </div>
        <div>
            <dt>Aberto em</dt>
            <dd><?= e(format_datetime((string) $ticket['created_at'])) ?></dd>
        </div>
        <div>
            <dt>Última atualização</dt>
            <dd><?= e(format_datetime((string) $ticket['updated_at'])) ?></dd>
        </div>
    </dl>

    <section class="detail-section" aria-labelledby="titulo-descricao">
        <h2 id="titulo-descricao">Descrição</h2>
        <p class="pre-wrap"><?= e($ticket['descricao']) ?></p>
    </section>

    <section class="detail-section" aria-labelledby="titulo-atendimento">
        <h2 id="titulo-atendimento">Atendimento</h2>

        <form method="post" action="/admin/update.php" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">

            <div class="field">
                <label for="status">Situação</label>
                <select id="status" name="status" required aria-describedby="status-ajuda">
                    <option value="<?= e((string) $ticket['status']) ?>" selected>
                        Manter: <?= e($statusLabels[(string) $ticket['status']] ?? (string) $ticket['status']) ?>
                    </option>
                    <?php if ($nextStatus !== null): ?>
                        <option value="<?= e($nextStatus) ?>">
                            Avançar para: <?= e($statusLabels[$nextStatus] ?? $nextStatus) ?>
                        </option>
                    <?php endif; ?>
                </select>
                <p class="field-hint" id="status-ajuda">
                    O fluxo é sequencial: pendente → em atendimento → resolvido. Não é possível
                    retroceder ou pular etapas.
                </p>
            </div>

            <div class="field">
                <label for="resposta">Resposta ao autor</label>
                <textarea
                    id="resposta"
                    name="resposta"
                    rows="6"
                    maxlength="5000"
                    aria-describedby="resposta-ajuda"
                ><?= e((string) ($ticket['resposta'] ?? '')) ?></textarea>
                <p class="field-hint" id="resposta-ajuda">
                    Opcional, até 5.000 caracteres. Você pode responder sem alterar a situação.
                </p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Salvar atendimento</button>
            </div>
        </form>
    </section>

    <section class="detail-section" aria-labelledby="titulo-excluir">
        <h2 id="titulo-excluir">Excluir chamado</h2>
        <p class="muted">A exclusão administrativa remove o chamado de todas as listagens.</p>

        <form
            method="post"
            action="/admin/delete.php"
            class="inline-form"
            data-confirm="Excluir definitivamente este chamado?"
        >
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
            <button type="submit" class="btn btn-danger">Excluir chamado</button>
        </form>
    </section>
</article>
