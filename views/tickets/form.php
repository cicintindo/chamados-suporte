<?php

declare(strict_types=1);

/** @var array{titulo: string, descricao: string, categoria: string, prioridade: string} $form */
/** @var array<string, string> $errors */
/** @var array<string, mixed>|null $ticket */
$ticket = $ticket ?? null;
$isEdit = is_array($ticket);
$action = $isEdit ? '/tickets/edit.php?id=' . (int) $ticket['id'] : '/tickets/create.php';
$cancelUrl = $isEdit ? '/tickets/show.php?id=' . (int) $ticket['id'] : '/dashboard.php';
?>
<section class="form-card" aria-labelledby="titulo-formulario">
    <p class="eyebrow"><?= $isEdit ? 'Edição' : 'Novo chamado' ?></p>
    <h1 id="titulo-formulario">
        <?= $isEdit ? 'Editar chamado #' . (int) $ticket['id'] : 'Abrir chamado' ?>
    </h1>
    <p class="muted">
        Descreva o problema com o máximo de contexto possível. O autor e a situação inicial
        (pendente) são definidos pelo sistema.
    </p>

    <form method="post" action="<?= e($action) ?>" class="form">
        <?= csrf_field() ?>

        <div class="field">
            <label for="titulo">Título</label>
            <input
                id="titulo"
                name="titulo"
                type="text"
                value="<?= e($form['titulo']) ?>"
                required
                minlength="5"
                maxlength="150"
                <?= isset($errors['titulo']) ? 'aria-invalid="true" aria-describedby="titulo-erro"' : '' ?>
            >
            <?php if (isset($errors['titulo'])): ?>
                <p class="field-error" id="titulo-erro"><?= e($errors['titulo']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field-grid">
            <div class="field">
                <label for="categoria">Categoria</label>
                <select
                    id="categoria"
                    name="categoria"
                    required
                    <?= isset($errors['categoria']) ? 'aria-invalid="true" aria-describedby="categoria-erro"' : '' ?>
                >
                    <?php foreach (ticket_category_labels() as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= selected($form['categoria'], $value) ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['categoria'])): ?>
                    <p class="field-error" id="categoria-erro"><?= e($errors['categoria']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="prioridade">Prioridade</label>
                <select
                    id="prioridade"
                    name="prioridade"
                    required
                    <?= isset($errors['prioridade']) ? 'aria-invalid="true" aria-describedby="prioridade-erro"' : '' ?>
                >
                    <?php foreach (ticket_priority_labels() as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= selected($form['prioridade'], $value) ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['prioridade'])): ?>
                    <p class="field-error" id="prioridade-erro"><?= e($errors['prioridade']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="descricao">Descrição</label>
            <textarea
                id="descricao"
                name="descricao"
                rows="8"
                required
                minlength="10"
                maxlength="5000"
                aria-describedby="descricao-ajuda<?= isset($errors['descricao']) ? ' descricao-erro' : '' ?>"
                <?= isset($errors['descricao']) ? 'aria-invalid="true"' : '' ?>
            ><?= e($form['descricao']) ?></textarea>
            <p class="field-hint" id="descricao-ajuda">Entre 10 e 5.000 caracteres.</p>
            <?php if (isset($errors['descricao'])): ?>
                <p class="field-error" id="descricao-erro"><?= e($errors['descricao']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Salvar alterações' : 'Abrir chamado' ?>
            </button>
            <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Cancelar</a>
        </div>
    </form>
</section>
