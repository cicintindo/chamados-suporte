<?php

declare(strict_types=1);

/** @var array{nome: string, email: string} $form */
/** @var array<string, string> $errors */

$nomeError = $errors['nome'] ?? null;
$emailError = $errors['email'] ?? null;
$senhaError = $errors['senha'] ?? null;
$confirmarError = $errors['confirmar_senha'] ?? null;
?>
<section class="auth-card" aria-labelledby="titulo-cadastro">
    <p class="eyebrow">Cadastro</p>
    <h1 id="titulo-cadastro">Criar conta de funcionário</h1>
    <p class="muted">
        A conta permite abrir e acompanhar chamados de suporte. O perfil de funcionário é
        definido pelo sistema.
    </p>

    <?php if (isset($errors['geral'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['geral']) ?></div>
    <?php endif; ?>

    <form method="post" action="/register.php" class="form">
        <?= csrf_field() ?>

        <div class="field">
            <label for="nome">Nome completo</label>
            <input
                id="nome"
                name="nome"
                type="text"
                value="<?= e($form['nome']) ?>"
                required
                minlength="3"
                maxlength="120"
                autocomplete="name"
                <?= $nomeError !== null ? 'aria-invalid="true" aria-describedby="nome-erro"' : '' ?>
            >
            <?php if ($nomeError !== null): ?>
                <p class="field-error" id="nome-erro"><?= e($nomeError) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                value="<?= e($form['email']) ?>"
                required
                maxlength="190"
                autocomplete="email"
                autocapitalize="none"
                spellcheck="false"
                <?= $emailError !== null ? 'aria-invalid="true" aria-describedby="email-erro"' : '' ?>
            >
            <?php if ($emailError !== null): ?>
                <p class="field-error" id="email-erro"><?= e($emailError) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="senha">Senha</label>
            <input
                id="senha"
                name="senha"
                type="password"
                required
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                aria-describedby="senha-ajuda<?= $senhaError !== null ? ' senha-erro' : '' ?>"
                <?= $senhaError !== null ? 'aria-invalid="true"' : '' ?>
            >
            <p class="field-hint" id="senha-ajuda">Entre 8 e 72 caracteres.</p>
            <?php if ($senhaError !== null): ?>
                <p class="field-error" id="senha-erro"><?= e($senhaError) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="confirmar_senha">Confirmar senha</label>
            <input
                id="confirmar_senha"
                name="confirmar_senha"
                type="password"
                required
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                <?= $confirmarError !== null ? 'aria-invalid="true" aria-describedby="confirmar-erro"' : '' ?>
            >
            <?php if ($confirmarError !== null): ?>
                <p class="field-error" id="confirmar-erro"><?= e($confirmarError) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Criar conta</button>
    </form>

    <p class="form-footer">
        Já tem uma conta? <a href="/login.php">Entrar</a>
    </p>
</section>
