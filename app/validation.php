<?php

declare(strict_types=1);

/**
 * Validação de entrada no servidor (RS09).
 *
 * O front-end é apenas conveniência: nenhuma regra de negócio depende dele.
 */

/**
 * Normaliza o e-mail para comparação e gravação.
 */
function normalize_email(string $email): string
{
    $email = trim($email);

    return function_exists('mb_strtolower')
        ? mb_strtolower($email, 'UTF-8')
        : strtolower($email);
}

/**
 * Lê um campo de texto de um array de entrada sem aceitar arrays.
 */
function input_string(array $input, string $key): string
{
    $value = $input[$key] ?? '';

    return is_string($value) ? $value : '';
}

/**
 * Valida o cadastro de funcionário.
 *
 * @return array{0: array{nome: string, email: string, senha: string, confirmar_senha: string}, 1: array<string, string>}
 */
function validate_registration(array $input): array
{
    $data = [
        'nome' => trim(input_string($input, 'nome')),
        'email' => normalize_email(input_string($input, 'email')),
        'senha' => input_string($input, 'senha'),
        'confirmar_senha' => input_string($input, 'confirmar_senha'),
    ];

    $errors = [];

    $nomeLength = str_length($data['nome']);
    if ($data['nome'] === '') {
        $errors['nome'] = 'Informe seu nome completo.';
    } elseif ($nomeLength < 3 || $nomeLength > 120) {
        $errors['nome'] = 'O nome deve ter entre 3 e 120 caracteres.';
    } elseif (preg_match('/[\x00-\x1F\x7F]/u', $data['nome']) === 1) {
        $errors['nome'] = 'O nome contém caracteres inválidos.';
    }

    $emailLength = str_length($data['email']);
    if ($data['email'] === '') {
        $errors['email'] = 'Informe seu e-mail.';
    } elseif ($emailLength > 190) {
        $errors['email'] = 'O e-mail deve ter no máximo 190 caracteres.';
    } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Informe um e-mail válido.';
    }

    $passwordBytes = strlen($data['senha']);
    if ($data['senha'] === '') {
        $errors['senha'] = 'Informe uma senha.';
    } elseif ($passwordBytes < 8) {
        $errors['senha'] = 'A senha deve ter pelo menos 8 caracteres.';
    } elseif ($passwordBytes > 72) {
        // O bcrypt considera no máximo 72 bytes; o limite evita truncamento silencioso.
        $errors['senha'] = 'A senha deve ter no máximo 72 caracteres.';
    } elseif (preg_match('/[A-Za-z]/', $data['senha']) !== 1 || preg_match('/[0-9]/', $data['senha']) !== 1) {
        $errors['senha'] = 'A senha deve conter ao menos uma letra e um número.';
    }

    if ($data['senha'] !== '' && $data['confirmar_senha'] === '') {
        $errors['confirmar_senha'] = 'Confirme a senha.';
    } elseif (
        $data['senha'] !== ''
        && $data['confirmar_senha'] !== ''
        && !hash_equals($data['senha'], $data['confirmar_senha'])
    ) {
        $errors['confirmar_senha'] = 'As senhas não conferem.';
    }

    return [$data, $errors];
}

/**
 * Valida o login. Mensagens são propositalmente genéricas.
 *
 * @return array{0: array{email: string, senha: string}, 1: array<string, string>}
 */
function validate_login(array $input): array
{
    $data = [
        'email' => normalize_email(input_string($input, 'email')),
        'senha' => input_string($input, 'senha'),
    ];

    $errors = [];

    if ($data['email'] === '' || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Informe um e-mail válido.';
    }

    if ($data['senha'] === '') {
        $errors['senha'] = 'Informe a senha.';
    }

    return [$data, $errors];
}

/**
 * Valida a abertura/edição de chamado pelo funcionário.
 *
 * @return array{0: array{titulo: string, descricao: string, categoria: string, prioridade: string}, 1: array<string, string>}
 */
function validate_ticket_input(array $input): array
{
    $data = [
        'titulo' => trim(input_string($input, 'titulo')),
        'descricao' => trim(input_string($input, 'descricao')),
        'categoria' => input_string($input, 'categoria'),
        'prioridade' => input_string($input, 'prioridade'),
    ];

    $errors = [];

    $tituloLength = str_length($data['titulo']);
    if ($data['titulo'] === '') {
        $errors['titulo'] = 'Informe um título para o chamado.';
    } elseif ($tituloLength < 5 || $tituloLength > 150) {
        $errors['titulo'] = 'O título deve ter entre 5 e 150 caracteres.';
    }

    $descricaoLength = str_length($data['descricao']);
    if ($data['descricao'] === '') {
        $errors['descricao'] = 'Descreva o problema.';
    } elseif ($descricaoLength < 10 || $descricaoLength > 5000) {
        $errors['descricao'] = 'A descrição deve ter entre 10 e 5000 caracteres.';
    }

    if (!in_array($data['categoria'], ['hardware', 'software', 'rede', 'outros'], true)) {
        $errors['categoria'] = 'Selecione uma categoria válida.';
    }

    if (!in_array($data['prioridade'], ['baixa', 'media', 'alta'], true)) {
        $errors['prioridade'] = 'Selecione uma prioridade válida.';
    }

    return [$data, $errors];
}

/**
 * Valida a atualização feita pelo administrador.
 *
 * @return array{0: array{status: string, resposta: string}, 1: array<string, string>}
 */
function validate_ticket_update(array $input): array
{
    $data = [
        'status' => input_string($input, 'status'),
        'resposta' => trim(input_string($input, 'resposta')),
    ];

    $errors = [];

    if (!in_array($data['status'], ['pendente', 'em_atendimento', 'resolvido'], true)) {
        $errors['status'] = 'Selecione uma situação válida.';
    }

    if ($data['resposta'] !== '' && str_length($data['resposta']) > 5000) {
        $errors['resposta'] = 'A resposta deve ter no máximo 5000 caracteres.';
    }

    return [$data, $errors];
}
