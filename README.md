# Sistema de Chamados de Suporte

MVP de um sistema interno de chamados técnicos, desenvolvido como atividade final de Desenvolvimento Full Stack. Funcionários abrem e acompanham chamados; administradores atendem a fila, avançam a situação e registram a resposta.

O projeto usa PHP 8 com MySQL/MariaDB, sem framework, com PDO e prepared statements.

> **Estado atual:** MVP completo (B0–B8). Cadastro, login, logout, painéis, CRUD de chamados, fila administrativa e indicadores estão implementados. Os 12 testes do checklist do professor foram executados e aprovados — veja [TESTES.md](TESTES.md).

## Stack

| Camada | Tecnologia |
|---|---|
| Linguagem | PHP 8.1+ (testado com PHP 8.5.13) |
| Banco | MySQL 8.0+ / MariaDB 10.4+ (testado com MariaDB 10.11) |
| Acesso a dados | PDO com `EMULATE_PREPARES=false` |
| Front-end | HTML gerado no servidor + CSS próprio, sem build |
| Sessão | Sessões nativas do PHP com cookies `HttpOnly` e `SameSite=Lax` |

## Estrutura

```text
app/            bootstrap, configuração, PDO, helpers, sessão, CSRF, validação e domínio
  auth.php        identidade, guards e ciclo de vida da sessão
  tickets.php     consultas e regras dos chamados
  security.php    limite de tentativas de login/cadastro
public/         document root
  index.php       redireciona conforme a sessão
  register.php    cadastro de funcionário
  login.php       autenticação
  logout.php      encerramento de sessão (POST)
  dashboard.php   painel do funcionário
  tickets/        criar, ver, editar e excluir chamados
  admin/          fila, atendimento, atualização e exclusão administrativa
  assets/         CSS e JS estáticos
views/          layout, autenticação, painéis, chamados e parciais
database/       schema.sql, seed.sql, seed.php e README do banco
storage/logs/   logs da aplicação (fora do controle de versão)
tests/          teste de fumaça automatizado
```

## Requisitos

- PHP 8.1+ com as extensões `pdo_mysql`, `mbstring` e `curl` (esta última apenas para o teste automatizado).
- MySQL 8.0+ ou MariaDB 10.4+.
- XAMPP, Apache/Nginx ou o servidor embutido do PHP.
- Cliente `mysql`, MySQL Workbench ou phpMyAdmin para carregar o banco.

## Instalação

### 1. Banco de dados

Execute primeiro a estrutura e depois os dados iniciais.

Com o cliente MySQL no PowerShell:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="source C:/caminho/para/o/projeto/database/schema.sql"
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="source C:/caminho/para/o/projeto/database/seed.sql"
```

Ou use o seed em PHP, que gera os hashes em tempo de execução:

```powershell
& 'C:\xampp\php\php.exe' database/seed.php
```

No phpMyAdmin/Workbench, abra e execute `database/schema.sql` e depois `database/seed.sql`.

Detalhes, variáveis de ambiente e verificação: [database/README.md](database/README.md).

### 2. Configuração

```powershell
Copy-Item app/config.example.php app/config.php
```

Ajuste `app/config.php` ou defina as variáveis de ambiente:

| Variável | Padrão |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `chamados_suporte` |
| `DB_USER` | `root` |
| `DB_PASS` | vazio |

O `app/config.php` é ignorado pelo Git e não deve ser versionado.

Em produção, use um usuário de banco dedicado com privilégio mínimo; o padrão `root` sem senha existe apenas para o XAMPP local.

### 3. Execução

O document root **deve** ser a pasta `public/`:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
```

Acesse `http://127.0.0.1:8000`.

> **Importante:** não aponte o servidor para a raiz do projeto. Isso expõe `app/config.php`, `database/`, `views/` e `storage/logs/`. As pastas sensíveis têm `.htaccess` de bloqueio como segunda barreira, mas a configuração correta é `public/`. Veja o achado C1 em [SEGURANCA.md](SEGURANCA.md).

## Contas de teste

Dados fictícios criados pelo seed:

| Nome | E-mail | Perfil | Senha |
|---|---|---|---|
| Roberto Almeida | `roberto.admin@example.com` | Administrador | `Admin@123` |
| Carlos Pereira | `carlos.funcionario@example.com` | Funcionário | `Carlos@123` |
| Mariana Souza | `mariana.funcionaria@example.com` | Funcionária | `Mariana@123` |

> Senhas apenas para demonstração local. Não reutilize em produção e não execute o seed em ambiente real.

## Rotas e permissões

| Método | Rota | Acesso | Responsabilidade |
|---|---|---|---|
| GET | `/` | Público | Redireciona para login ou painel conforme a sessão |
| GET/POST | `/register.php` | Visitante | Cadastro público; perfil sempre funcionário |
| GET/POST | `/login.php` | Visitante | Autenticação e redirecionamento por perfil |
| POST | `/logout.php` | Autenticado | Encerra a sessão (com CSRF) |
| GET | `/dashboard.php` | Funcionário | Indicadores e chamados do próprio usuário |
| GET/POST | `/tickets/create.php` | Funcionário | Abrir chamado |
| GET | `/tickets/show.php?id=` | Funcionário (dono) | Detalhe do próprio chamado |
| GET/POST | `/tickets/edit.php?id=` | Funcionário (dono, pendente) | Editar chamado |
| POST | `/tickets/delete.php` | Funcionário (dono, pendente) | Excluir chamado |
| GET | `/admin/dashboard.php` | Administrador | Todos os chamados e indicadores globais |
| GET | `/admin/ticket.php?id=` | Administrador | Detalhe, situação e resposta |
| POST | `/admin/update.php` | Administrador | Alterar situação e/ou resposta |
| POST | `/admin/delete.php` | Administrador | Excluir qualquer chamado |

## Regras de negócio

- Todo chamado nasce `pendente`, sem resposta, com o autor definido pela sessão.
- O funcionário só vê, edita e exclui os próprios chamados, e apenas enquanto estão `pendentes`.
- Depois que o atendimento começa, o chamado fica somente para consulta do autor.
- O administrador vê todos os chamados e responde.
- A situação avança uma etapa por vez: `pendente → em_atendimento → resolvido`. Retroceder ou pular etapa é rejeitado.
- A resposta é opcional e pode ser gravada sem alterar a situação.
- As mutações do funcionário incluem `user_id` e `status` no `WHERE`; a atualização do administrador usa transação com `SELECT ... FOR UPDATE`.

## Segurança

Controles implementados:

- Senhas com `password_hash()` (bcrypt, custo 12) e verificação com `password_verify()`; rehash automático quando necessário.
- Política mínima de senha: 8 a 72 bytes, com ao menos uma letra e um número.
- PDO com prepared statements e `EMULATE_PREPARES=false`; nenhuma interpolação de entrada em SQL.
- Escape de saída centralizado com `e()`.
- CSRF com token de 32 bytes, `hash_equals()`, rotação no login e verificação em todo POST.
- Sessão com `use_strict_mode`, `use_only_cookies`, `HttpOnly`, `SameSite=Lax`, `Secure` sob HTTPS, regeneração de ID no login, timeout de 30 min por inatividade e 8 h absoluto.
- Guards centralizados: `require_login`, `require_employee` e `require_admin`.
- Perfil sempre recarregado do banco; nunca vem de campo, cookie ou sessão.
- Escopo por autor nas consultas; ID de terceiro responde `404`.
- Limite de tentativas de login (5 por e-mail/IP e 20 por IP em 15 min) e de cadastro (5 por IP em 10 min).
- Cabeçalhos CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy` e `Permissions-Policy`.
- Erros internos genéricos para o usuário; detalhes somente no log.

Pendências e riscos aceitos estão em [SEGURANCA.md](SEGURANCA.md). Resultados dos testes estão em [TESTES.md](TESTES.md).

## Testes

### Automatizado

Com o banco populado e o servidor em execução:

```powershell
& 'C:\xampp\php\php.exe' tests/smoke.php
```

O script percorre login, autorização, IDOR, CSRF, XSS, SQL Injection, CRUD, fluxo de situação, logout e cabeçalhos. Ele limpa os dados que cria; para voltar ao estado original, recrie o banco e rode o seed.

### Manual

O checklist completo dos 12 testes do professor está em [TESTES.md](TESTES.md), com pré-condição, operação, resultado esperado e evidência.

## Estado do desenvolvimento

| Etapa | Escopo | Status |
|---|---|---|
| B0 | Bootstrap, configuração, PDO, helpers, CSRF, sessão, layout e CSS | Concluído |
| B1 | Esquema do banco, seed SQL/PHP e documentação | Concluído |
| B2 | Cadastro de funcionário com validação e hash | Concluído |
| B3 | Login, logout, regeneração de sessão e expiração | Concluído |
| B4 | Painel do funcionário e proteção das páginas privadas | Concluído |
| B5 | CRUD de chamados com autoria e status | Concluído |
| B6 | Painel e fila do administrador | Concluído |
| B7 | Indicadores, resposta do suporte e exclusão administrativa | Concluído |
| B8 | Testes finais, documentação e entrega | Concluído |

## Documentação

- [PLANEJAMENTO.md](PLANEJAMENTO.md) — visão, requisitos, arquitetura, modelagem e backlog.
- [SEGURANCA.md](SEGURANCA.md) — controles, justificativas, auditoria e pendências.
- [TESTES.md](TESTES.md) — os 12 testes executados e evidências.
- [PROMPTS.md](PROMPTS.md) — principais prompts utilizados no desenvolvimento.
- [database/README.md](database/README.md) — execução do banco, contas de teste e verificação.

## Uso acadêmico

Projeto acadêmico com dados fictícios. Antes de qualquer uso real, aplique o checklist de implantação descrito em [SEGURANCA.md](SEGURANCA.md).
