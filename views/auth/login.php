<?php

declare(strict_types=1);

/** @var array{email: string} $form */
/** @var array<string, string> $errors */
?>
<section class="auth-card" aria-labelledby="titulo-login">
    <p class="eyebrow">Acesso</p>
    <h1 id="titulo-login">Entrar</h1>
    <p class="muted">
        Informe o e-mail e a senha da sua conta para abrir e acompanhar chamados.
    </p>

    <?php if (isset($errors['geral'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['geral']) ?></div>
    <?php endif; ?>

    <form method="post" action="/login.php" class="form">
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">E-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                value="<?= e($form['email']) ?>"
                required
                maxlength="190"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-erro"' : '' ?>
            >
            <?php if (isset($errors['email'])): ?>
                <p class="field-error" id="email-erro"><?= e($errors['email']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="senha">Senha</label>
            <input
                id="senha"
                name="senha"
                type="password"
                required
                autocomplete="current-password"
                <?= isset($errors['senha']) ? 'aria-invalid="true" aria-describedby="senha-erro"' : '' ?>
            >
            <?php if (isset($errors['senha'])): ?>
                <p class="field-error" id="senha-erro"><?= e($errors['senha']) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Entrar</button>
    </form>

    <p class="form-footer">
        Ainda não tem conta? <a href="/register.php">Criar conta de funcionário</a>
    </p>

    <details class="demo-box">
        <summary>Contas de demonstração</summary>
        <ul>
            <li><strong>Administrador:</strong> roberto.admin@example.com · Admin@123</li>
            <li><strong>Funcionário:</strong> carlos.funcionario@example.com · Carlos@123</li>
            <li><strong>Funcionária:</strong> mariana.funcionaria@example.com · Mariana@123</li>
        </ul>
        <p class="muted">Dados fictícios criados pelo seed. Use apenas no ambiente local.</p>
    </details>
</section>
