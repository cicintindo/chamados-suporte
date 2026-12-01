# Segurança — Sistema de Chamados de Suporte

Documento das medidas de segurança implementadas, das decisões que as justificam, dos achados da auditoria e das pendências antes de qualquer uso real.

> **Escopo deste documento:** reflete o código efetivamente presente no repositório. A auditoria foi diagnóstica: os achados estão registrados, mas as correções ainda não foram aplicadas.

## 1. Matriz de requisitos RS01–RS10

| ID | Requisito | Onde está no código | Situação |
|---|---|---|---|
| RS01 | Proteção de senhas | `public/register.php`, `app/users.php`, `database/seed.php` | **Parcial** — `password_hash()` com bcrypt custo 12 implementado; `password_verify()` depende do login (B3) |
| RS02 | Proteção de páginas privadas | `app/auth.php` (`require_login`) | **Parcial** — guarda pronta, ainda não usada por nenhuma página |
| RS03 | Controle de permissões | `app/auth.php` (`is_admin`, `require_employee`, `require_admin`) | **Parcial** — funções prontas; painel administrativo ainda não existe |
| RS04 | SQL Injection | `app/db.php`, `app/users.php` | **Implementado** — PDO com prepared statements e `EMULATE_PREPARES=false` |
| RS05 | XSS | `app/helpers.php` (`e()`), `views/` | **Implementado** nas telas atuais — todo dado dinâmico é escapado |
| RS06 | IDOR | — | **Pendente** — depende do CRUD de chamados (B5/B7) |
| RS07 | CSRF | `app/csrf.php`, `public/register.php` | **Implementado no cadastro** — a aplicar em todo POST futuro |
| RS08 | Segurança da sessão | `app/bootstrap.php` | **Parcial** — modo estrito, `HttpOnly`, `SameSite=Lax`; faltam regeneração, logout e expiração |
| RS09 | Validação de dados | `app/validation.php`, `public/register.php` | **Implementado no cadastro** — a estender aos chamados |
| RS10 | Escalonamento de privilégios | `public/register.php`, `app/users.php` | **Implementado no cadastro** — perfil forçado no servidor e no banco |

## 2. Controles implementados e justificativas

### 2.1 Senhas (RS01)

- `password_hash($senha, PASSWORD_DEFAULT)` no cadastro e no seed; bcrypt com custo 12.
- `password_hash` é uma função de mão única: o banco guarda apenas o hash, nunca a senha.
- A senha é limitada a 72 bytes, coerente com o limite do bcrypt.
- Verificação em teste: os registros começam com `$2y$12$` e `password_verify()` retorna `true` para a senha correta.
- **Pendente:** `password_verify()` no login e `password_needs_rehash()` após a autenticação.

### 2.2 SQL Injection (RS04)

- Todas as consultas usam PDO com parâmetros vinculados (`prepare`/`execute`).
- `PDO::ATTR_EMULATE_PREPARES => false` garante prepared statements reais no servidor.
- Não há interpolação de entrada do usuário em SQL.
- Teste: o payload `Robert'); DROP TABLE users;--` foi gravado como texto literal e as tabelas permaneceram intactas.

### 2.3 XSS (RS05)

- A função `e()` aplica `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- Toda saída dinâmica nas views passa por `e()`.
- Teste: `<script>alert(1)</script>` foi exibido como `&lt;script&gt;...`, sem execução.
- **Pendente:** manter a regra ao criar as telas de chamados e do painel administrativo.

### 2.4 CSRF (RS07)

- Token aleatório de 32 bytes por sessão, comparado com `hash_equals()`.
- POST sem token retorna HTTP `403`.
- Token de outra sessão também retorna `403`.
- **Pendente:** rotação do token após login/logout e uso em todos os formulários de escrita.

### 2.5 Sessão (RS08)

Configuração atual em `app/bootstrap.php`:

- `session.use_strict_mode = 1` — o servidor rejeita IDs de sessão que ele não emitiu.
- `session.use_only_cookies = 1` e `session.use_trans_sid = 0`.
- Cookie `HttpOnly` e `SameSite=Lax`.
- `Secure` automático quando a requisição é HTTPS.
- **Pendente:** `session_regenerate_id(true)` no login, logout com `session_destroy()`, timeout por inatividade e expiração absoluta.

### 2.6 Validação no servidor (RS09)

Regras do cadastro em `app/validation.php`:

- Nome entre 3 e 120 caracteres.
- E-mail válido, normalizado para minúsculas e único no banco.
- Senha entre 8 e 72 bytes, com confirmação obrigatória.
- Campos enviados como array são rejeitados com mensagem de erro, sem erro fatal.
- Erros são exibidos por campo, sem revelar detalhes internos.

### 2.7 Escalonamento de privilégios (RS10)

- `public/register.php` ignora qualquer campo de perfil enviado pelo cliente.
- `app/users.php` grava o perfil `funcionario` fixo na consulta.
- O `ENUM` e o `DEFAULT 'funcionario'` no banco reforçam a regra.
- Teste: campos `perfil=administrador` e `role=admin` foram ignorados; a conta foi criada como funcionário.

### 2.8 Cabeçalhos e erros

- `Content-Security-Policy` com `default-src 'self'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'none'`, `img-src 'self' data:`, `style-src 'self'` e `script-src 'self'`.
- `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` e `Permissions-Policy`.
- `X-Powered-By` removido.
- `display_errors` desligado; erros vão para `storage/logs/app.log` e o usuário recebe mensagem genérica.

## 3. O que ainda não está implementado

Estes itens fazem parte do backlog e são necessários para completar os requisitos RS:

| Item | Etapa | Impacto enquanto não existe |
|---|---|---|
| Login com `password_verify` e erro genérico | B3 | RS01 permanece parcial; não há autenticação real |
| Regeneração de sessão e rotação de CSRF no login | B3 | Risco de fixação de sessão |
| Logout com destruição da sessão | B3 | RS08 incompleto |
| Expiração por inatividade e absoluta | B3 | Sessão roubada pode durar indefinidamente |
| Uso de `require_login`/`require_employee`/`require_admin` | B4/B6 | RS02/RS03 não aplicados em páginas |
| CRUD de chamados com escopo por `user_id` | B5 | RS06 não aplicado; não há como testar IDOR |
| Restrição de edição/exclusão por status | B5 | Regra de fluxo inexistente |
| Painel e fila do administrador | B6 | Não há como testar acesso administrativo |
| Indicadores por perfil | B7 | RF05 não implementado |
| Rate limiting e proteção contra abuso | B7 | Cadastro pode ser automatizado |
| Trilha de auditoria | B7 | Sem registro de ações de segurança |

## 4. Auditoria independente — 30/11/2026

Método: revisão estática de todos os arquivos, busca por funções perigosas e includes dinâmicos, testes locais com PHP 8.5.13, MariaDB 10.11 e servidor embutido. Nenhum arquivo foi alterado durante a auditoria.

### 4.1 Achados

| ID | Severidade | Achado | Situação |
|---|---|---|---|
| C1 | Crítico (condicional) | Exposição de `app/`, `database/`, `views/` e `storage/` quando o docroot é a raiz; não há `.htaccess`/`web.config` | **Não corrigido** — mitigado usando `public/` como docroot |
| C2 | Crítico (latente) | Credenciais administrativas padrão no seed e no README do banco | **Não corrigido** — aceitável apenas em ambiente local |
| A1 | Alto | Conexão com MySQL como `root` e senha vazia por padrão | **Não corrigido** — usar usuário dedicado em produção |
| A2 | Alto | Cadastro sem rate limiting; cada cadastro válido executa bcrypt custo 12 | **Não corrigido** |
| A3 | Alto em produção | HTTP sem HSTS e cookie sem `Secure` quando não há HTTPS | **Não corrigido** — exige HTTPS no servidor |
| A4 | Médio | Política de senha fraca e ausência de verificação de e-mail | **Não corrigido** |
| M1 | Médio | Ciclo de vida de sessão incompleto (regeneração, logout, timeout) | **Pendente na B3** |
| M2 | Médio | Enumeração de contas pela mensagem de e-mail duplicado | **Não corrigido** |
| M3 | Médio | Logs podem conter e-mail, usuário do banco e caminhos internos | **Não corrigido** |
| M4 | Médio | Ausência de trilha de auditoria de eventos de segurança | **Pendente na B7** |
| L1 | Baixo | Token CSRF fixo por sessão, sem rotação | **Pendente na B3** |
| L2 | Baixo | CSP pode ser endurecida (`object-src`, `frame-src`, `worker-src`) | **Pendente** |
| L3 | Baixo | `redirect()` aceita destinos absolutos/protocol-relative | **Latente** — hoje só recebe rotas fixas |
| L4 | Baixo | Nome aceita caracteres de controle e nomes que imitam “Administrador” | **Não corrigido** |
| L5 | Baixo/Médio | Ausência de política de privacidade, consentimento e retenção | **Pendente** |
| L6 | Baixo | `SEGURANCA.md` e `TESTES.md` ausentes | **Corrigido** com este documento e `TESTES.md` |

### 4.2 Controles que resistiram aos testes

- SQL Injection: nenhuma interpolação; payload tratado como dado.
- XSS: saída escapada.
- CSRF: POST sem token e token de outra sessão retornaram `403`.
- Escalonamento no cadastro: perfil forjado ignorado.
- Sessão: `use_strict_mode` rejeitou ID fixado e emitiu um novo.
- Erros: mensagens genéricas, sem stack trace para o usuário.
- Funções perigosas: nenhuma ocorrência de `eval`, `exec`, `system`, `shell_exec`, `popen`, `proc_open`, `unserialize`, `extract` ou `parse_str`.
- Includes dinâmicos: apenas `require` com caminho fixo.

### 4.3 Evidência do achado C1

Com o docroot na raiz do projeto, os arquivos abaixo responderam `200`:

```text
/database/README.md   200 text/markdown  6048 bytes
/database/seed.sql    200 application/x-sql
/PLANEJAMENTO.md      200 text/markdown
/storage/logs/.gitkeep 200
```

Com o docroot em `public/`, esses arquivos não ficam acessíveis. O projeto deve ser sempre publicado assim.

## 5. Decisões e riscos aceitos

- **PHP sem framework:** menor superfície e adequado ao escopo acadêmico; exige disciplina manual de includes e guards.
- **PDO com prepared statements:** decisão central para RS04; não usar consultas interpoladas nem em código novo.
- **Perfil recarregado do banco:** a sessão guarda apenas `user_id`; o perfil nunca vem de dado manipulado pelo cliente.
- **Seed fictício:** os dados de teste existem apenas para demonstração local. Não executar em produção.
- **CSRF por sessão:** simples e suficiente para o MVP; a rotação será adicionada no login.
- **Sem histórico de chamados/soft delete:** limitação registrada; o MVP não mantém trilha de alterações.

## 6. Checklist antes de publicar

1. Docroot fixo em `public/`; bloquear `app/`, `views/`, `database/`, `storage/` e dotfiles no servidor.
2. `display_errors=Off`, `log_errors=On`, `expose_php=Off`.
3. HTTPS obrigatório, redirecionamento de HTTP e `Strict-Transport-Security`.
4. Cookie de sessão com `Secure` e, se possível, prefixo `__Host-`.
5. Usuário de banco dedicado com privilégio mínimo; remover `root` e senha vazia.
6. Remover ou trocar as credenciais de demonstração; forçar troca de senha do administrador.
7. Rate limiting no cadastro e no login.
8. Regeneração de sessão, logout, timeout e trilha de auditoria.
9. Revisar CSP e remover qualquer `unsafe-inline`/`unsafe-eval`.
10. Rodar novamente os 12 testes de [TESTES.md](TESTES.md) no ambiente final.

## 7. Referências de código

| Arquivo | Responsabilidade de segurança |
|---|---|
| `app/bootstrap.php` | Sessão, cookies, cabeçalhos, timezone e tratamento de erros |
| `app/db.php` | Conexão PDO, modo de erro e prepared statements |
| `app/auth.php` | Identidade, perfil e guards de autorização |
| `app/csrf.php` | Geração e verificação do token CSRF |
| `app/validation.php` | Regras de validação do servidor |
| `app/users.php` | Consultas de usuário e criação com perfil fixo |
| `app/helpers.php` | Escape de saída, redirect, flash e abort |
| `public/register.php` | Fluxo de cadastro com validação, hash e PRG |
| `database/schema.sql` | Restrições de integridade e domínios fechados |
