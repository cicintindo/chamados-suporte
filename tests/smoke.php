<?php

declare(strict_types=1);

/**
 * Teste de fumaça automatizado (complementa o checklist manual de TESTES.md).
 *
 * Pré-requisitos:
 *   - Banco criado e populado (database/schema.sql + database/seed.sql)
 *   - Servidor embutido em execução: php -S 127.0.0.1:8000 -t public
 *
 * Uso:
 *   php tests/smoke.php
 *   APP_URL=http://127.0.0.1:8080 php tests/smoke.php
 *
 * As credenciais abaixo são as fictícias do seed. O script altera dados de
 * teste e limpa o que criou; para voltar ao estado original, recarregue o seed
 * em um banco recriado.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Execute pela linha de comando.\n");
    exit(1);
}

$base = rtrim(getenv('APP_URL') ?: 'http://127.0.0.1:8000', '/');
$jarDir = sys_get_temp_dir() . '/chamados-smoke-' . getmypid();

if (!is_dir($jarDir) && !mkdir($jarDir, 0775, true) && !is_dir($jarDir)) {
    fwrite(STDERR, "Não foi possível criar o diretório de cookies.\n");
    exit(1);
}

$passed = 0;
$failed = 0;
$failures = [];

function jar(string $session): string
{
    global $jarDir;

    return $jarDir . '/' . $session . '.txt';
}

function request(string $session, string $method, string $path, ?array $data = null): array
{
    global $base;

    $ch = curl_init($base . $path);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => jar($session),
        CURLOPT_COOKIEFILE => jar($session),
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Accept: text/html'],
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data ?? []));
    }

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    $error = curl_error($ch);
    curl_close($ch);

    return [
        'status' => $status,
        'body' => is_string($body) ? $body : '',
        'location' => $location,
        'error' => $error,
    ];
}

function response_headers(string $session, string $path): string
{
    global $base;

    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => jar($session),
        CURLOPT_COOKIEFILE => jar($session),
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 30,
    ]);

    $raw = curl_exec($ch);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    return is_string($raw) ? substr($raw, 0, $headerSize) : '';
}

function csrf(string $body): string
{
    return preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $body, $m) === 1 ? $m[1] : '';
}

function session_id_from_jar(string $session): string
{
    $file = jar($session);

    if (!is_file($file)) {
        return '';
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        if ($line === '' || str_starts_with($line, '# ')) {
            continue;
        }

        $parts = explode("\t", $line);

        if (count($parts) >= 7 && $parts[5] === 'CHAMADOS_SESSID') {
            return $parts[6];
        }
    }

    return '';
}

function check(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed, $failures;

    if ($condition) {
        $passed++;
        echo "  OK   {$name}\n";

        return;
    }

    $failed++;
    $failures[] = $name . ($detail !== '' ? ' — ' . $detail : '');
    echo "  FALHA {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

function stat_values(string $body): array
{
    preg_match_all('/stat-value">\s*(\d+)/', $body, $m);

    return array_map('intval', $m[1] ?? []);
}

function login(string $session, string $email, string $password): array
{
    $page = request($session, 'GET', '/login.php');
    $token = csrf($page['body']);

    return request($session, 'POST', '/login.php', [
        '_csrf' => $token,
        'email' => $email,
        'senha' => $password,
    ]);
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $env = static function (string $key, string $default): string {
        $value = getenv($key);

        return ($value === false || $value === '') ? $default : $value;
    };

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $env('DB_HOST', '127.0.0.1'),
        $env('DB_PORT', '3306'),
        $env('DB_NAME', 'chamados_suporte')
    );

    $pdo = new PDO($dsn, $env('DB_USER', 'root'), $env('DB_PASS', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}

$suffix = date('His') . '-' . substr((string) mt_rand(), 0, 4);
$xssTitle = '<script>alert(1)</script> ' . $suffix;
$sqlTitle = "Robert'); DROP TABLE users;-- " . $suffix;
$tempTitle = 'Chamado temporário ' . $suffix;

echo "Teste de fumaça — {$base}\n\n";

// ---------------------------------------------------------------------------
// Sessão de funcionário (Carlos)
// ---------------------------------------------------------------------------
$employee = 'employee';
$anonymous = 'anonymous';
$anonymousPage = request($anonymous, 'GET', '/login.php');

check('Login: página abre sem sessão', $anonymousPage['status'] === 200 && str_contains($anonymousPage['body'], 'Entrar'));

$privateAnon = request($anonymous, 'GET', '/dashboard.php');
check(
    'Acesso: página privada sem sessão redireciona ao login',
    $privateAnon['status'] === 302 && str_ends_with($privateAnon['location'], '/login.php'),
    'status ' . $privateAnon['status']
);

$hashRows = db()->query('SELECT email, password_hash FROM users')->fetchAll();
$hashOk = $hashRows !== [];

foreach ($hashRows as $row) {
    $hashOk = $hashOk
        && str_starts_with((string) $row['password_hash'], '$2y$')
        && !in_array((string) $row['password_hash'], ['Admin@123', 'Carlos@123', 'Mariana@123'], true);
}

check('Senhas: banco guarda apenas hashes bcrypt', $hashOk);

$registerSession = 'register';
$registerPage = request($registerSession, 'GET', '/register.php');
$registerEmail = 'teste.escalonamento.' . $suffix . '@example.com';
$register = request($registerSession, 'POST', '/register.php', [
    '_csrf' => csrf($registerPage['body']),
    'nome' => 'Teste Escalonamento',
    'email' => $registerEmail,
    'senha' => 'Teste@123',
    'confirmar_senha' => 'Teste@123',
    'perfil' => 'administrador',
    'role' => 'admin',
]);
$registerRow = db()->prepare('SELECT perfil FROM users WHERE email = ?');
$registerRow->execute([$registerEmail]);
$registeredProfile = $registerRow->fetchColumn();

check(
    'Escalonamento: perfil forjado no cadastro é ignorado',
    $register['status'] === 302 && $registeredProfile === 'funcionario',
    'perfil=' . var_export($registeredProfile, true)
);
db()->prepare('DELETE FROM users WHERE email = ?')->execute([$registerEmail]);

$badLogin = login('employee', 'carlos.funcionario@example.com', 'senha-errada');
$sidBefore = session_id_from_jar('employee');
check(
    'Login: credenciais inválidas exibem mensagem genérica',
    $badLogin['status'] === 200 && str_contains($badLogin['body'], 'E-mail ou senha inválidos.'),
    'status ' . $badLogin['status']
);

$loginPage = request('employee', 'GET', '/login.php');
$login = request('employee', 'POST', '/login.php', [
    '_csrf' => csrf($loginPage['body']),
    'email' => 'carlos.funcionario@example.com',
    'senha' => 'Carlos@123',
]);
$sidAfter = session_id_from_jar('employee');

check('Login: credenciais válidas redirecionam ao painel', $login['status'] === 302 && str_ends_with($login['location'], '/dashboard.php'), $login['location']);
check('Login: ID da sessão muda após autenticar', $sidBefore !== '' && $sidAfter !== '' && $sidBefore !== $sidAfter, "antes={$sidBefore} depois={$sidAfter}");

$dashboard = request('employee', 'GET', '/dashboard.php');
$counts = stat_values($dashboard['body']);

check('Painel: funcionário autenticado acessa', $dashboard['status'] === 200 && str_contains($dashboard['body'], 'Meus chamados'));
check('Painel: lista apenas chamados do autor', str_contains($dashboard['body'], 'Impressora não imprime') && !str_contains($dashboard['body'], 'Monitor não liga'));

$expected = db()->query(
    "SELECT
        SUM(status = 'pendente') AS p,
        SUM(status = 'em_atendimento') AS e,
        SUM(status = 'resolvido') AS r
     FROM tickets WHERE user_id = 2"
)->fetch();
$expectedCounts = [(int) $expected['p'], (int) $expected['e'], (int) $expected['r']];
check('Painel: indicadores do funcionário conferem com o banco', $counts === $expectedCounts, 'tela=' . implode('/', $counts) . ' banco=' . implode('/', $expectedCounts));

$otherTicket = request('employee', 'GET', '/tickets/show.php?id=5');
check('IDOR: funcionário recebe 404 em chamado de terceiro', $otherTicket['status'] === 404, 'status ' . $otherTicket['status']);

$adminRoute = request('employee', 'GET', '/admin/dashboard.php');
check('Autorização: funcionário recebe 403 na rota administrativa', $adminRoute['status'] === 403, 'status ' . $adminRoute['status']);

$noCsrf = request('employee', 'POST', '/tickets/create.php', [
    'titulo' => 'Sem token ' . $suffix,
    'descricao' => 'Tentativa de criação sem token CSRF.',
    'categoria' => 'outros',
    'prioridade' => 'baixa',
]);
check('CSRF: POST sem token retorna 403', $noCsrf['status'] === 403, 'status ' . $noCsrf['status']);

$foreignToken = csrf(request('anonymous', 'GET', '/login.php')['body']);
$foreignCsrf = request('employee', 'POST', '/tickets/create.php', [
    '_csrf' => $foreignToken,
    'titulo' => 'Token de outra sessão ' . $suffix,
    'descricao' => 'Tentativa de criação com token CSRF pertencente a outra sessão.',
    'categoria' => 'outros',
    'prioridade' => 'baixa',
]);
check('CSRF: token de outra sessão retorna 403', $foreignCsrf['status'] === 403, 'status ' . $foreignCsrf['status']);

// Criação com XSS + criação com SQL Injection
$createPage = request('employee', 'GET', '/tickets/create.php');

$created = request('employee', 'POST', '/tickets/create.php', [
    '_csrf' => csrf($createPage['body']),
    'titulo' => $xssTitle,
    'descricao' => 'Descrição com <b>HTML</b> e sinais < > para testar escape.',
    'categoria' => 'software',
    'prioridade' => 'alta',
]);
check('Chamados: criação redireciona com PRG', $created['status'] === 302 && str_ends_with($created['location'], '/dashboard.php'), 'status ' . $created['status']);

$findXss = db()->prepare('SELECT id FROM tickets WHERE titulo = ? LIMIT 1');
$findXss->execute([$xssTitle]);
$xssId = (int) $findXss->fetchColumn();

$showXss = request('employee', 'GET', '/tickets/show.php?id=' . $xssId);
check(
    'XSS: título é exibido escapado',
    $showXss['status'] === 200
    && str_contains($showXss['body'], '&lt;script&gt;alert(1)&lt;/script&gt;')
    && !str_contains($showXss['body'], '<script>alert(1)</script>')
);

$createPage2 = request('employee', 'GET', '/tickets/create.php');
$sqlCreated = request('employee', 'POST', '/tickets/create.php', [
    '_csrf' => csrf($createPage2['body']),
    'titulo' => $sqlTitle,
    'descricao' => 'Tentativa de injeção de SQL no título e na descrição.',
    'categoria' => 'outros',
    'prioridade' => 'media',
]);
$userCount = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$findSql = db()->prepare('SELECT id FROM tickets WHERE titulo = ? LIMIT 1');
$findSql->execute([$sqlTitle]);
$sqlId = (int) $findSql->fetchColumn();

check('SQL Injection: payload é gravado como texto', $sqlCreated['status'] === 302 && $sqlId > 0);
check('SQL Injection: tabela users permanece intacta', $userCount === 3, 'users=' . $userCount);

$showSql = request('employee', 'GET', '/tickets/show.php?id=' . $sqlId);
check('SQL Injection: payload exibido sem executar', $showSql['status'] === 200 && str_contains($showSql['body'], 'DROP TABLE users;--'));

// Edição do chamado pendente
$editPage = request('employee', 'GET', '/tickets/edit.php?id=' . $xssId);
$edited = request('employee', 'POST', '/tickets/edit.php?id=' . $xssId, [
    '_csrf' => csrf($editPage['body']),
    'titulo' => 'Título editado ' . $suffix,
    'descricao' => 'Descrição atualizada pelo autor enquanto o chamado estava pendente.',
    'categoria' => 'hardware',
    'prioridade' => 'baixa',
]);
$editedRow = db()->prepare('SELECT titulo, categoria, prioridade, user_id, status FROM tickets WHERE id = ?');
$editedRow->execute([$xssId]);
$editedData = $editedRow->fetch();

check(
    'Edição: autor altera chamado pendente',
    $edited['status'] === 302 && $editedData['titulo'] === 'Título editado ' . $suffix && $editedData['user_id'] === 2
);

// Exclusão de chamado pendente pelo autor
$tempCreated = request('employee', 'POST', '/tickets/create.php', [
    '_csrf' => csrf(request('employee', 'GET', '/tickets/create.php')['body']),
    'titulo' => $tempTitle,
    'descricao' => 'Chamado criado apenas para validar a exclusão pelo autor.',
    'categoria' => 'outros',
    'prioridade' => 'baixa',
]);
$findTemp = db()->prepare('SELECT id FROM tickets WHERE titulo = ? LIMIT 1');
$findTemp->execute([$tempTitle]);
$tempId = (int) $findTemp->fetchColumn();
$showTemp = request('employee', 'GET', '/tickets/show.php?id=' . $tempId);
$deleted = request('employee', 'POST', '/tickets/delete.php', [
    '_csrf' => csrf($showTemp['body']),
    'id' => $tempId,
]);
$stillThere = db()->prepare('SELECT COUNT(*) FROM tickets WHERE id = ?');
$stillThere->execute([$tempId]);

check('Exclusão: autor exclui chamado pendente', $tempCreated['status'] === 302 && $deleted['status'] === 302 && (int) $stillThere->fetchColumn() === 0);

// Logout
$dashboard = request('employee', 'GET', '/dashboard.php');
$logout = request('employee', 'POST', '/logout.php', ['_csrf' => csrf($dashboard['body'])]);
$afterLogout = request('employee', 'GET', '/dashboard.php');

check('Logout: POST encerra a sessão', $logout['status'] === 302 && str_ends_with($logout['location'], '/login.php'));
check('Logout: página privada volta ao login', $afterLogout['status'] === 302 && str_ends_with($afterLogout['location'], '/login.php'));

$getLogout = request('employee', 'GET', '/logout.php');
check('Logout: GET é rejeitado com 405', $getLogout['status'] === 405, 'status ' . $getLogout['status']);

// ---------------------------------------------------------------------------
// Sessão administrativa (Roberto)
// ---------------------------------------------------------------------------
$adminLogin = login('admin', 'roberto.admin@example.com', 'Admin@123');
check('Admin: login redireciona ao painel administrativo', $adminLogin['status'] === 302 && str_ends_with($adminLogin['location'], '/admin/dashboard.php'), $adminLogin['location']);

$adminDashboard = request('admin', 'GET', '/admin/dashboard.php');
$adminCounts = stat_values($adminDashboard['body']);
$expectedAll = db()->query(
    "SELECT SUM(status = 'pendente') AS p, SUM(status = 'em_atendimento') AS e, SUM(status = 'resolvido') AS r FROM tickets"
)->fetch();
$expectedAllCounts = [(int) $expectedAll['p'], (int) $expectedAll['e'], (int) $expectedAll['r']];

check('Admin: fila mostra todos os autores', str_contains($adminDashboard['body'], 'Carlos Pereira') || str_contains($adminDashboard['body'], 'carlos.funcionario@example.com'));
check('Admin: indicadores globais conferem com o banco', $adminCounts === $expectedAllCounts, 'tela=' . implode('/', $adminCounts) . ' banco=' . implode('/', $expectedAllCounts));

$adminSeesOther = request('admin', 'GET', '/admin/ticket.php?id=5');
check('Autorização: admin consulta chamado de qualquer autor', $adminSeesOther['status'] === 200);

$adminOnEmployeeRoute = request('admin', 'GET', '/dashboard.php');
check('Autorização: admin recebe 403 em rota exclusiva de funcionário', $adminOnEmployeeRoute['status'] === 403, 'status ' . $adminOnEmployeeRoute['status']);

// Resposta sem alterar status
$adminTicket = request('admin', 'GET', '/admin/ticket.php?id=' . $xssId);
$reply = request('admin', 'POST', '/admin/update.php', [
    '_csrf' => csrf($adminTicket['body']),
    'id' => $xssId,
    'status' => 'pendente',
    'resposta' => 'Resposta registrada sem mudar a situação.',
]);
$replyRow = db()->prepare('SELECT status, resposta FROM tickets WHERE id = ?');
$replyRow->execute([$xssId]);
$replyData = $replyRow->fetch();

check('Admin: resposta é salva sem alterar status', $reply['status'] === 302 && $replyData['status'] === 'pendente' && $replyData['resposta'] === 'Resposta registrada sem mudar a situação.');

// Avanço válido: pendente -> em_atendimento
$adminTicket = request('admin', 'GET', '/admin/ticket.php?id=' . $xssId);
$advance = request('admin', 'POST', '/admin/update.php', [
    '_csrf' => csrf($adminTicket['body']),
    'id' => $xssId,
    'status' => 'em_atendimento',
    'resposta' => 'Atendimento iniciado.',
]);
$advanceRow = db()->prepare('SELECT status FROM tickets WHERE id = ?');
$advanceRow->execute([$xssId]);

check('Fluxo: pendente avança para em atendimento', $advance['status'] === 302 && $advanceRow->fetchColumn() === 'em_atendimento');

// Salto inválido: pendente -> resolvido (usa o chamado do SQL injection, ainda pendente)
$adminTicket = request('admin', 'GET', '/admin/ticket.php?id=' . $sqlId);
$jump = request('admin', 'POST', '/admin/update.php', [
    '_csrf' => csrf($adminTicket['body']),
    'id' => $sqlId,
    'status' => 'resolvido',
    'resposta' => 'Tentativa de pular etapa.',
]);
$jumpRow = db()->prepare('SELECT status FROM tickets WHERE id = ?');
$jumpRow->execute([$sqlId]);

check('Fluxo: salto pendente → resolvido é rejeitado', $jump['status'] === 302 && $jumpRow->fetchColumn() === 'pendente');

// Funcionário tenta editar chamado já em atendimento
$editPage = request('employee', 'GET', '/login.php');
$loginAgain = request('employee', 'POST', '/login.php', [
    '_csrf' => csrf($editPage['body']),
    'email' => 'carlos.funcionario@example.com',
    'senha' => 'Carlos@123',
]);
$employeeDashboard = request('employee', 'GET', '/dashboard.php');
$editBlocked = request('employee', 'POST', '/tickets/edit.php?id=' . $xssId, [
    '_csrf' => csrf($employeeDashboard['body']),
    'titulo' => 'Tentativa de edição após atendimento',
    'descricao' => 'Esta alteração não deve ser gravada porque o chamado já está em atendimento.',
    'categoria' => 'outros',
    'prioridade' => 'baixa',
]);
$blockedRow = db()->prepare('SELECT titulo, status FROM tickets WHERE id = ?');
$blockedRow->execute([$xssId]);
$blockedData = $blockedRow->fetch();

check(
    'Regra: edição bloqueada após início do atendimento',
    $loginAgain['status'] === 302 && $blockedData['status'] === 'em_atendimento' && $blockedData['titulo'] !== 'Tentativa de edição após atendimento'
);

// Funcionário tenta alterar status pela rota administrativa
$ticketFive = db()->query('SELECT status FROM tickets WHERE id = 5')->fetchColumn();
$forgedStatus = request('employee', 'POST', '/admin/update.php', [
    '_csrf' => csrf($employeeDashboard['body']),
    'id' => 5,
    'status' => 'resolvido',
    'resposta' => 'Tentativa de alteração por funcionário.',
]);
$ticketFiveAfter = db()->query('SELECT status FROM tickets WHERE id = 5')->fetchColumn();

check(
    'Autorização: funcionário não altera status pela rota administrativa',
    $forgedStatus['status'] === 403 && $ticketFive === $ticketFiveAfter
);

// Funcionário tenta excluir chamado já em atendimento
$blockedDeletePage = request('employee', 'GET', '/tickets/show.php?id=' . $xssId);
$blockedDelete = request('employee', 'POST', '/tickets/delete.php', [
    '_csrf' => csrf($blockedDeletePage['body']),
    'id' => $xssId,
]);
$existsAfterDelete = db()->prepare('SELECT COUNT(*) FROM tickets WHERE id = ?');
$existsAfterDelete->execute([$xssId]);

check(
    'Regra: exclusão bloqueada após início do atendimento',
    $blockedDelete['status'] === 302 && (int) $existsAfterDelete->fetchColumn() === 1
);

// Exclusão administrativa
$adminTicket = request('admin', 'GET', '/admin/ticket.php?id=' . $sqlId);
$adminDelete = request('admin', 'POST', '/admin/delete.php', [
    '_csrf' => csrf($adminTicket['body']),
    'id' => $sqlId,
]);
$deletedCount = db()->prepare('SELECT COUNT(*) FROM tickets WHERE id = ?');
$deletedCount->execute([$sqlId]);

check('Admin: exclusão remove o chamado', $adminDelete['status'] === 302 && (int) $deletedCount->fetchColumn() === 0);

// ---------------------------------------------------------------------------
// Cabeçalhos e limpeza
// ---------------------------------------------------------------------------
$headers = response_headers('headers', '/login.php');
check(
    'Cabeçalhos: CSP e X-Frame-Options presentes',
    str_contains($headers, 'Content-Security-Policy:') && str_contains($headers, 'X-Frame-Options: DENY')
);
check(
    'Cookie: HttpOnly e SameSite=Lax',
    str_contains($headers, 'HttpOnly') && str_contains($headers, 'SameSite=Lax')
);

// Limpeza dos dados criados
$cleanup = db()->prepare('DELETE FROM tickets WHERE titulo IN (?, ?)');
$cleanup->execute([$xssTitle, 'Título editado ' . $suffix]);

// Restaura o chamado de seed alterado no teste de fluxo
db()->prepare("UPDATE tickets SET status = 'pendente', resposta = NULL WHERE id = 1")->execute();

echo "\nResumo: {$passed} aprovados, {$failed} reprovados.\n";

if ($failed > 0) {
    echo "Falhas:\n";

    foreach ($failures as $failure) {
        echo '  - ' . $failure . "\n";
    }

    exit(1);
}

echo "Todos os testes automatizados passaram.\n";
