<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

require_guest();

$pageTitle = 'Entrar';
$form = ['email' => ''];
$errors = [];

if (is_post()) {
    csrf_verify();

    [$data, $errors] = validate_login($_POST);
    $form['email'] = $data['email'];

    if ($errors === []) {
        $ip = request_ip();
        $emailKey = 'login:' . $ip . ':' . hash('sha256', $data['email']);
        $ipKey = 'login-ip:' . $ip;

        $emailLimit = throttle_check($emailKey, 5, 900);
        $ipLimit = throttle_check($ipKey, 20, 900);

        if (!$emailLimit['allowed'] || !$ipLimit['allowed']) {
            $retry = max($emailLimit['retry'], $ipLimit['retry']);
            $errors['geral'] = throttle_message($retry);
        } else {
            $pdo = db();
            $user = find_user_by_email($pdo, $data['email']);

            // Hash fixo para manter o custo do bcrypt mesmo quando o e-mail não existe.
            $hash = $user['password_hash'] ?? '$2y$12$R8ihykoQ1qKRkHmcfffxwOql.ZTWQkw4Oi1LiNPOrtcH/IST6MZJe';
            $valid = password_verify($data['senha'], (string) $hash) && $user !== null;

            if (!$valid) {
                throttle_hit($emailKey, 900);
                throttle_hit($ipKey, 900);
                $errors['geral'] = 'E-mail ou senha inválidos.';
            } else {
                throttle_clear($emailKey);

                if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
                    update_user_password_hash($pdo, (int) $user['id'], $data['senha']);
                }

                // Novo identificador após autenticar: impede fixação de sessão.
                session_regenerate_id(true);
                csrf_rotate();

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['_session_started'] = time();
                $_SESSION['_last_activity'] = time();

                reset_current_user();

                flash('success', 'Bem-vindo(a), ' . $user['nome'] . '.');
                redirect(dashboard_path());
            }
        }
    }
}

require BASE_PATH . '/views/layout/header.php';
require BASE_PATH . '/views/auth/login.php';
require BASE_PATH . '/views/layout/footer.php';
