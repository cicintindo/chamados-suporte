<?php

declare(strict_types=1);

/** @var array<string, mixed> $ticket */
$editable = ticket_is_editable($ticket);
?>
<p class="breadcrumb"><a href="/dashboard.php">← Voltar ao painel</a></p>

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

    <section class="detail-section" aria-labelledby="titulo-resposta">
        <h2 id="titulo-resposta">Resposta do suporte</h2>
        <?php if ($ticket['resposta'] === null || $ticket['resposta'] === ''): ?>
            <p class="muted">Ainda não há resposta. Você será informado quando o suporte atualizar o chamado.</p>
        <?php else: ?>
            <p class="pre-wrap"><?= e($ticket['resposta']) ?></p>
        <?php endif; ?>
    </section>

    <?php if ($editable): ?>
        <section class="detail-section" aria-labelledby="titulo-acoes">
            <h2 id="titulo-acoes">Ações</h2>
            <p class="muted">
                Enquanto o chamado está pendente, você pode corrigir a descrição ou excluí-lo.
                Depois que o atendimento começar, o chamado fica somente para consulta.
            </p>
            <div class="form-actions">
                <a class="btn btn-secondary" href="/tickets/edit.php?id=<?= (int) $ticket['id'] ?>">
                    Editar chamado
                </a>

                <form
                    method="post"
                    action="/tickets/delete.php"
                    class="inline-form"
                    data-confirm="Excluir este chamado? Esta ação não pode ser desfeita."
                >
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                    <button type="submit" class="btn btn-danger">Excluir</button>
                </form>
            </div>
        </section>
    <?php else: ?>
        <div class="alert alert-info" role="status">
            Este chamado já está em atendimento ou foi resolvido. A edição e a exclusão ficam
            bloqueadas para preservar o histórico do atendimento.
        </div>
    <?php endif; ?>
</article>
