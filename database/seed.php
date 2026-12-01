<?php

declare(strict_types=1);

/**
 * Seed seguro do Sistema de Chamados.
 *
 * Gera os hashes de senha em tempo de execução com password_hash() e
 * insere/atualiza os usuários e chamados fictícios de teste.
 *
 * Uso:
 *   php database/seed.php
 *
 * Pré-requisito:
 *   Executar database/schema.sql antes.
 *
 * Configuração por variáveis de ambiente (opcionais):
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
 *   SEED_ADMIN_PASSWORD, SEED_CARLOS_PASSWORD, SEED_MARIANA_PASSWORD
 *
 * As senhas padrão são fictícias e destinadas apenas ao ambiente local.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script deve ser executado pela linha de comando.\n");
    exit(1);
}

date_default_timezone_set('America/Sao_Paulo');

function envValue(string $key, string $default): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

$host = envValue('DB_HOST', '127.0.0.1');
$port = envValue('DB_PORT', '3306');
$dbname = envValue('DB_NAME', 'chamados_suporte');
$dbUser = envValue('DB_USER', 'root');
$dbPass = getenv('DB_PASS');
$dbPass = $dbPass === false ? '' : $dbPass;

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $host,
    $port,
    $dbname
);

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '-03:00'");
} catch (PDOException $exception) {
    fwrite(STDERR, "Não foi possível conectar ao banco de dados.\n");
    fwrite(STDERR, "Verifique as variáveis DB_HOST, DB_PORT, DB_NAME, DB_USER e DB_PASS.\n");
    exit(1);
}

$users = [
    [
        'nome' => 'Roberto Almeida',
        'email' => 'roberto.admin@example.com',
        'perfil' => 'administrador',
        'senha' => envValue('SEED_ADMIN_PASSWORD', 'Admin@123'),
    ],
    [
        'nome' => 'Carlos Pereira',
        'email' => 'carlos.funcionario@example.com',
        'perfil' => 'funcionario',
        'senha' => envValue('SEED_CARLOS_PASSWORD', 'Carlos@123'),
    ],
    [
        'nome' => 'Mariana Souza',
        'email' => 'mariana.funcionaria@example.com',
        'perfil' => 'funcionario',
        'senha' => envValue('SEED_MARIANA_PASSWORD', 'Mariana@123'),
    ],
];

$tickets = [
    [
        'email' => 'carlos.funcionario@example.com',
        'titulo' => 'Impressora não imprime',
        'descricao' => 'A impressora do setor financeiro não responde aos comandos de impressão desde a manhã.',
        'categoria' => 'hardware',
        'prioridade' => 'alta',
        'status' => 'pendente',
        'resposta' => null,
        'dias_criacao' => 6,
        'dias_atualizacao' => 6,
    ],
    [
        'email' => 'carlos.funcionario@example.com',
        'titulo' => 'Computador lento ao abrir planilhas',
        'descricao' => 'O computador da estação 12 demora vários minutos para abrir planilhas grandes.',
        'categoria' => 'software',
        'prioridade' => 'media',
        'status' => 'pendente',
        'resposta' => null,
        'dias_criacao' => 5,
        'dias_atualizacao' => 5,
    ],
    [
        'email' => 'carlos.funcionario@example.com',
        'titulo' => 'Falha de conexão na sala 2',
        'descricao' => 'A rede da sala 2 apresenta quedas intermitentes e perda de pacotes.',
        'categoria' => 'rede',
        'prioridade' => 'alta',
        'status' => 'em_atendimento',
        'resposta' => 'Chamado em análise pela equipe de infraestrutura. Foi solicitada a verificação do switch da sala.',
        'dias_criacao' => 4,
        'dias_atualizacao' => 2,
    ],
    [
        'email' => 'carlos.funcionario@example.com',
        'titulo' => 'Instalação do pacote Office',
        'descricao' => 'Solicito a instalação do pacote de escritório na estação de trabalho.',
        'categoria' => 'software',
        'prioridade' => 'baixa',
        'status' => 'resolvido',
        'resposta' => 'Pacote instalado e validado com o usuário na estação de trabalho.',
        'dias_criacao' => 3,
        'dias_atualizacao' => 1,
    ],
    [
        'email' => 'mariana.funcionaria@example.com',
        'titulo' => 'Monitor não liga',
        'descricao' => 'O monitor da recepção não liga e o LED de energia permanece apagado.',
        'categoria' => 'hardware',
        'prioridade' => 'alta',
        'status' => 'pendente',
        'resposta' => null,
        'dias_criacao' => 6,
        'dias_atualizacao' => 6,
    ],
    [
        'email' => 'mariana.funcionaria@example.com',
        'titulo' => 'Erro ao acessar o sistema financeiro',
        'descricao' => 'Ao acessar o sistema financeiro, a página exibe erro de autenticação.',
        'categoria' => 'software',
        'prioridade' => 'media',
        'status' => 'em_atendimento',
        'resposta' => 'Reset de acesso solicitado ao setor responsável. Aguardando confirmação.',
        'dias_criacao' => 4,
        'dias_atualizacao' => 2,
    ],
    [
        'email' => 'mariana.funcionaria@example.com',
        'titulo' => 'Wi-Fi instável no terceiro andar',
        'descricao' => 'A conexão Wi-Fi do terceiro andar oscila durante o expediente.',
        'categoria' => 'rede',
        'prioridade' => 'media',
        'status' => 'resolvido',
        'resposta' => 'Roteador substituído e sinal validado em todos os pontos do andar.',
        'dias_criacao' => 5,
        'dias_atualizacao' => 3,
    ],
    [
        'email' => 'mariana.funcionaria@example.com',
        'titulo' => 'Solicitação de teclado novo',
        'descricao' => 'O teclado atual apresenta teclas com defeito e precisa ser substituído.',
        'categoria' => 'outros',
        'prioridade' => 'baixa',
        'status' => 'resolvido',
        'resposta' => 'Teclado novo entregue e testado na estação da usuária.',
        'dias_criacao' => 2,
        'dias_atualizacao' => 1,
    ],
];

try {
    $pdo->beginTransaction();

    $upsertUser = $pdo->prepare(
        'INSERT INTO users (nome, email, password_hash, perfil)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           nome = ?,
           password_hash = ?,
           perfil = ?'
    );

    $findUser = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');

    $processedUsers = 0;
    $userIds = [];

    foreach ($users as $user) {
        $hash = password_hash($user['senha'], PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === '') {
            throw new RuntimeException('Falha ao gerar o hash de senha do usuário de teste.');
        }

        $upsertUser->execute([
            $user['nome'],
            $user['email'],
            $hash,
            $user['perfil'],
            $user['nome'],
            $hash,
            $user['perfil'],
        ]);

        $findUser->execute([$user['email']]);
        $userId = $findUser->fetchColumn();

        if ($userId === false) {
            throw new RuntimeException('Usuário de teste não encontrado após a inserção.');
        }

        $userIds[$user['email']] = (int) $userId;
        $processedUsers++;
    }

    $findTicket = $pdo->prepare(
        'SELECT id FROM tickets WHERE user_id = ? AND titulo = ? LIMIT 1'
    );

    $insertTicket = $pdo->prepare(
        'INSERT INTO tickets
           (user_id, titulo, descricao, categoria, prioridade, status, resposta, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $createdTickets = 0;
    $skippedTickets = 0;

    foreach ($tickets as $ticket) {
        $email = $ticket['email'];

        if (!isset($userIds[$email])) {
            throw new RuntimeException('Autor do chamado de teste não encontrado: ' . $email);
        }

        $userId = $userIds[$email];

        $findTicket->execute([$userId, $ticket['titulo']]);
        if ($findTicket->fetchColumn() !== false) {
            $skippedTickets++;
            continue;
        }

        $createdAt = date('Y-m-d H:i:s', strtotime('-' . (int) $ticket['dias_criacao'] . ' days'));
        $updatedAt = date('Y-m-d H:i:s', strtotime('-' . (int) $ticket['dias_atualizacao'] . ' days'));

        $insertTicket->execute([
            $userId,
            $ticket['titulo'],
            $ticket['descricao'],
            $ticket['categoria'],
            $ticket['prioridade'],
            $ticket['status'],
            $ticket['resposta'],
            $createdAt,
            $updatedAt,
        ]);

        $createdTickets++;
    }

    $pdo->commit();

    echo "Seed concluído com sucesso.\n";
    echo "Usuários processados: {$processedUsers}\n";
    echo "Chamados criados: {$createdTickets}\n";
    echo "Chamados já existentes (ignorados): {$skippedTickets}\n";
    echo "Consulte database/README.md para as credenciais fictícias de teste.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "Falha ao executar o seed. Nenhuma alteração foi confirmada.\n");
    fwrite(STDERR, "Verifique se database/schema.sql foi executado e se o banco está acessível.\n");
    exit(1);
}
