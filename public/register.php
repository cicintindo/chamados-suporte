<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

require_guest();

$pageTitle = 'Criar conta';
$form = [
    'nome' => '',
    'email' => '',
];
$errors = [];

if (is_post()) {
    csrf_verify();

    [$data, $errors] = validate_registration($_POST);

    $form['nome'] = $data['nome'];
    $form['email'] = $data['email'];

    if ($errors === []) {
        $pdo = db();

        if (email_exists($pdo, $data['email'])) {
            $errors['email'] = 'Este e-mail já está cadastrado.';
        } else {
            try {
                create_employee($pdo, $data['nome'], $data['email'], $data['senha']);

                flash('success', 'Conta criada com sucesso.');
                redirect('/login.php');
            } catch (PDOException $exception) {
                if (is_duplicate_email_error($exception)) {
                    $errors['email'] = 'Este e-mail já está cadastrado.';
                } else {
                    error_log('[register] ' . $exception->getMessage());
                    $errors['geral'] = 'Não foi possível concluir o cadastro. Tente novamente mais tarde.';
                }
            } catch (Throwable $exception) {
                error_log('[register] ' . $exception->getMessage());
                $errors['geral'] = 'Não foi possível concluir o cadastro. Tente novamente mais tarde.';
            }
        }
    }
}

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/auth/register.php';
require BASE_PATH . '/views/layout/footer.php';
