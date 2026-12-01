# Segurança — Sistema de Chamados de Suporte

Documento das medidas de segurança implementadas, das decisões que as justificam, dos achados da auditoria e das pendências antes de qualquer uso real.

> **Escopo:** reflete o código efetivamente presente no repositório e os testes executados em 30/11/2026. Resultados em [TESTES.md](TESTES.md).

## 1. Matriz de requisitos RS01–RS10

| ID | Requisito | Onde está no código | Situação |
|---|---|---|---|
| RS01 | Proteção de senhas | `public/register.php`, `public/login.php`, `app/users.php`, `database/seed.php` | **Implementado** — `password_hash()` bcrypt custo 12, `password_verify()`, rehash automático e política mínima |
| RS02 | Proteção de páginas privadas | `app/auth.php` (`require_login`), páginas de painel e chamados | **Implementado** — guarda executada antes de qualquer consulta |
| RS03 | Controle de permissões | `app/auth.php` (`require_employee`, `require_admin`), `public/admin/` | **Implementado** — rotas separadas por perfil; funcionário recebe `403` no admin |
| RS04 | SQL Injection | `app/db.php`, `app/users.php`, `app/tickets.php` | **Implementado** — prepared statements com `EMULATE_PREPARES=false` |
| RS05 | XSS | `app/helpers.php` (`e()`), todas as views | **Implementado** — todo dado dinâmico é escapado |
| RS06 | IDOR | `app/tickets.php` | **Implementado** — consultas e mutações com `id` + `user_id`; terceiro recebe `404` |
| RS07 | CSRF | `app/csrf.php`, todos os formulários POST | **Implementado** — token de 32 bytes, `hash_equals()`, rotação no login |
| RS08 | Segurança da sessão | `app/bootstrap.php`, `app/auth.php`, `public/login.php`, `public/logout.php` | **Implementado** — modo estrito, `HttpOnly`, `SameSite=Lax`, regeneração, logout e timeouts |
| RS09 | Validação de dados | `app/validation.php`, páginas de cadastro, login e chamados | **Implementado** — whitelists, limites, obrigatoriedade e normalização |
| RS10 | Escalonamento de privilégios | `public/register.php`, `app/users.php` | **Implementado** — perfil forçado no servidor e no banco |

## 2. Controles implementados e justificativas

### 2.1 Senhas (RS01)

- `password_hash($senha, PASSWORD_DEFAULT)` no cadastro, no seed e na atualização de hash.
- `password_verify()` no login; `password_needs_rehash()` atualiza o hash quando o custo muda.
- O banco guarda apenas o hash; nenhuma senha em texto puro.
- Limite de 72 bytes, coerente com o bcrypt, e mínimo de 8 bytes.
- A senha deve conter ao menos uma letra e um número.
- Login inválido usa mensagem genérica e executa `password_verify()` contra um hash fixo, reduzindo diferença de tempo entre e-mail existente e inexistente.

### 2.2 SQL Injection (RS04)

- Todas as consultas usam PDO com parâmetros vinculados (`prepare`/`execute`).
- `PDO::ATTR_EMULATE_PREPARES => false` garante prepared statements reais no servidor.
- Não há interpolação de entrada do usuário em SQL.
- Teste: o payload `Robert'); DROP TABLE users;--` foi gravado como texto literal e as tabelas permaneceram intactas.

### 2.3 XSS (RS05)

- A função `e()` aplica `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- Toda saída dinâmica nas views passa por `e()`, inclusive títulos, descrições e respostas.
- A CSP usa `script-src 'self'`; não há script inline. A confirmação de exclusão usa `data-confirm` em `public/assets/app.js`.
- Teste: `<script>alert(1)</script>` foi exibido como `&lt;script&gt;...`, sem execução.

### 2.4 CSRF (RS07)

- Token aleatório de 32 bytes por sessão, comparado com `hash_equals()`.
- `csrf_rotate()` gera novo token após o login.
- POST sem token retorna HTTP `403`; token de outra sessão também retorna `403`.
- Todo formulário de escrita inclui `csrf_field()`: cadastro, login, logout, criação, edição, exclusão e atualização administrativa.

### 2.5 Sessão (RS08)

Configuração em `app/bootstrap.php` e `app/auth.php`:

- `session.use_strict_mode = 1` — o servidor rejeita IDs de sessão que ele não emitiu.
- `session.use_only_cookies = 1` e `session.use_trans_sid = 0`.
- Cookie `HttpOnly` e `SameSite=Lax`; `Secure` automático sob HTTPS.
- `session_regenerate_id(true)` após autenticar, impedindo fixação de sessão.
- Logout via POST + CSRF: limpa `$_SESSION`, expira o cookie e chama `session_destroy()`.
- Timeout de 30 minutos por inatividade e 8 horas absoluto.
- A sessão guarda apenas `user_id`; o perfil é recarregado do banco em cada requisição.

### 2.6 Validação no servidor (RS09)

- **Cadastro:** nome entre 3 e 120 caracteres sem caracteres de controle; e-mail válido, normalizado e único; senha entre 8 e 72 bytes com letra e número; confirmação obrigatória.
- **Chamados:** título entre 5 e 150; descrição entre 10 e 5.000; categoria e prioridade por whitelist.
- **Atendimento:** situação por whitelist; resposta opcional até 5.000 caracteres.
- Campos enviados como array são rejeitados com mensagem de erro, sem erro fatal.
- Erros são exibidos por campo, sem revelar detalhes internos.

### 2.7 Escalonamento de privilégios (RS10)

- `public/register.php` ignora qualquer campo de perfil enviado pelo cliente.
- `app/users.php` grava o perfil `funcionario` fixo na consulta.
- O `ENUM` e o `DEFAULT 'funcionario'` no banco reforçam a regra.
- Não existe endpoint de alteração de perfil.
- Teste: campos `perfil=administrador` e `role=admin` foram ignorados; a conta foi criada como funcionário.

### 2.8 Autorização e IDOR (RS02, RS03, RS06)

- Guards centralizados em `app/auth.php`; toda página privada chama a guarda antes de consultar o banco.
- Rotas de funcionário e administrador ficam em pastas distintas.
- O funcionário só consulta, edita e exclui chamados com `user_id` igual ao da sessão.
- ID de terceiro responde `404` (não revela existência).
- A edição e a exclusão incluem `status = 'pendente'` no `WHERE`; se o atendimento começou, a operação é rejeitada.
- A atualização administrativa usa transação com `SELECT ... FOR UPDATE`, garantindo que a situação lida ainda seja a atual e que o avanço seja atômico.
- O fluxo só permite `pendente → em_atendimento → resolvido`; saltos e retrocessos são rejeitados.

### 2.9 Limite de tentativas

- `app/security.php` mantém contadores em `storage/ratelimit/` (fora de `public/`).
- Login: 5 falhas por e-mail/IP e 20 por IP em 15 minutos.
- Cadastro: 5 tentativas por IP em 10 minutos.
- A mensagem informa apenas o tempo restante, sem revelar se a conta existe.
- Limitação conhecida: é um controle local por arquivo, adequado ao MVP, não um WAF distribuído.

### 2.10 Cabeçalhos e erros

- `Content-Security-Policy` com `default-src 'self'`, `object-src 'none'`, `frame-src 'none'`, `worker-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'`, `img-src 'self' data:`, `style-src 'self'` e `script-src 'self'`.
- `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` e `Permissions-Policy`.
- `X-Powered-By` removido.
- `display_errors` desligado; erros vão para `storage/logs/app.log` e o usuário recebe mensagem genérica.
- `redirect()` aceita apenas caminhos internos; destinos absolutos e `//host` são descartados.

## 3. Auditoria independente — 30/11/2026

Método: revisão estática de todos os arquivos, busca por funções perigosas e includes dinâmicos, testes locais com PHP 8.5.13, MariaDB 10.11 e servidor embutido.

### 3.1 Achados e situação atual

| ID | Severidade | Achado | Situação |
|---|---|---|---|
| C1 | Crítico (condicional) | Exposição de `app/`, `database/`, `views/` e `storage/` quando o docroot é a raiz | **Mitigado** — docroot documentado como `public/` e `.htaccess` com `Require all denied` nas pastas sensíveis |
| C2 | Crítico (latente) | Credenciais administrativas padrão no seed | **Aceito** — dados fictícios, documentados e restritos ao ambiente local; o README proíbe uso em produção |
| A1 | Alto | Conexão com MySQL como `root` e senha vazia por padrão | **Pendente em produção** — o README exige usuário dedicado e privilégio mínimo; o padrão existe para o XAMPP |
| A2 | Alto | Cadastro sem limite de tentativas | **Corrigido** — 5 tentativas por IP em 10 minutos; login também limitado |
| A3 | Alto em produção | HTTP sem HSTS e cookie sem `Secure` quando não há HTTPS | **Condicional** — `Secure` automático sob HTTPS; HSTS depende da configuração do servidor |
| A4 | Médio | Política de senha fraca e ausência de verificação de e-mail | **Melhorado** — exige letra e número; verificação de e-mail permanece fora do escopo acadêmico |
| M1 | Médio | Ciclo de vida de sessão incompleto | **Corrigido** — regeneração, logout, rotação de CSRF e timeouts |
| M2 | Médio | Enumeração de contas pela mensagem de e-mail duplicado | **Aceito** — mensagem específica apenas no cadastro, por usabilidade; o login não enumera |
| M3 | Médio | Logs podem conter e-mail, usuário do banco e caminhos internos | **Parcial** — logs fora do docroot e sem senhas/tokens; revisão de conteúdo permanece recomendada |
| M4 | Médio | Ausência de trilha de auditoria de eventos de segurança | **Pendente** — item S4 do backlog (Should) |
| L1 | Baixo | Token CSRF fixo por sessão, sem rotação | **Corrigido** — rotação no login |
| L2 | Baixo | CSP podia ser endurecida | **Corrigido** — `object-src`, `frame-src`, `worker-src` e `manifest-src` |
| L3 | Baixo | `redirect()` aceitava destinos absolutos/protocol-relative | **Corrigido** — apenas caminhos internos |
| L4 | Baixo | Nome aceitava caracteres de controle | **Corrigido** — rejeitados na validação |
| L5 | Baixo/Médio | Ausência de política de privacidade, consentimento e retenção | **Pendente** — projeto acadêmico sem dados reais |
| L6 | Baixo | `SEGURANCA.md` e `TESTES.md` ausentes | **Corrigido** |

### 3.2 Controles que resistiram aos testes

- SQL Injection: nenhuma interpolação; payload tratado como dado.
- XSS: saída escapada em títulos, descrições e respostas.
- CSRF: POST sem token e token de outra sessão retornaram `403`.
- Escalonamento no cadastro: perfil forjado ignorado.
- IDOR: chamado de terceiro retornou `404`; mutação não alterou o registro.
- Sessão: `use_strict_mode` rejeitou ID fixado e o login regenerou o identificador.
- Autorização: funcionário recebeu `403` em todas as rotas administrativas testadas.
- Erros: mensagens genéricas, sem stack trace para o usuário.
- Funções perigosas: nenhuma ocorrência de `eval`, `exec`, `system`, `shell_exec`, `popen`, `proc_open`, `unserialize`, `extract` ou `parse_str`.
- Includes dinâmicos: apenas `require` com caminho fixo.

### 3.3 Evidência original do achado C1

Com o docroot na raiz do projeto, os arquivos abaixo responderam `200`:

```text
/database/README.md   200 text/markdown  6048 bytes
/database/seed.sql    200 application/x-sql
/PLANEJAMENTO.md      200 text/markdown
/storage/logs/.gitkeep 200
```

Com o docroot em `public/`, esses arquivos não ficam acessíveis. Além disso, `app/`, `database/`, `views/` e `storage/` agora têm `.htaccess` de bloqueio.

## 4. Decisões e riscos aceitos

- **PHP sem framework:** menor superfície e adequado ao escopo acadêmico; exige disciplina manual de includes e guards.
- **PDO com prepared statements:** decisão central para RS04; não usar consultas interpoladas nem em código novo.
- **Perfil recarregado do banco:** a sessão guarda apenas `user_id`; o perfil nunca vem de dado manipulado pelo cliente.
- **Seed fictício:** os dados de teste existem apenas para demonstração local. Não executar em produção.
- **CSRF por sessão com rotação no login:** suficiente para o MVP.
- **Sem histórico de chamados/soft delete:** limitação registrada; a exclusão remove o registro.
- **Sem verificação de e-mail e recuperação de senha:** fora do escopo acadêmico.
- **Limite de tentativas em arquivo:** simples e suficiente para uma instância local; não é compartilhado entre servidores.

## 5. Checklist antes de publicar em produção

1. Docroot fixo em `public/`; bloquear `app/`, `views/`, `database/`, `storage/` e dotfiles no servidor.
2. `display_errors=Off`, `log_errors=On`, `expose_php=Off`.
3. HTTPS obrigatório, redirecionamento de HTTP e `Strict-Transport-Security`.
4. Cookie de sessão com `Secure` e, se possível, prefixo `__Host-`.
5. Usuário de banco dedicado com privilégio mínimo; remover `root` e senha vazia.
6. Remover ou trocar as credenciais de demonstração; forçar troca de senha do administrador.
7. Manter o rate limiting e, em produção, considerar bloqueio por conta com desbloqueio controlado.
8. Trilha de auditoria de login/logout e mutações (item S4).
9. Revisar CSP e remover qualquer `unsafe-inline`/`unsafe-eval`.
10. Rodar novamente os 12 testes de [TESTES.md](TESTES.md) e o teste automatizado `tests/smoke.php` no ambiente final.

## 6. Referências de código

| Arquivo | Responsabilidade de segurança |
|---|---|
| `app/bootstrap.php` | Sessão, cookies, cabeçalhos, timezone e tratamento de erros |
| `app/auth.php` | Identidade, guards, timeouts e destruição de sessão |
| `app/db.php` | Conexão PDO, modo de erro e prepared statements |
| `app/csrf.php` | Geração, rotação e verificação do token CSRF |
| `app/security.php` | Limite de tentativas de login e cadastro |
| `app/validation.php` | Regras de validação do servidor |
| `app/users.php` | Consultas de usuário e criação com perfil fixo |
| `app/tickets.php` | Escopo por autor, mutações condicionais e fluxo de situação |
| `app/helpers.php` | Escape de saída, redirect interno, flash e abort |
| `public/login.php` | Autenticação, throttling, regeneração de sessão e CSRF |
| `public/logout.php` | Encerramento de sessão via POST + CSRF |
| `public/register.php` | Cadastro com validação, hash e PRG |
| `database/schema.sql` | Restrições de integridade e domínios fechados |
| `tests/smoke.php` | Regressão automatizada dos controles |
