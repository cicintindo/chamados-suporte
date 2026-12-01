# Testes — Sistema de Chamados de Suporte

Resultados dos testes executados no ambiente local em **30/11/2026**, com PHP 8.5.13, MariaDB 10.11 e o servidor embutido do PHP.

> **Leia antes:** o sistema ainda não tem login, logout, painel nem CRUD de chamados (B3–B8). Por isso, 7 dos 12 testes do checklist do professor não podem ser executados nesta versão. O documento diferencia claramente o que foi testado do que está bloqueado.

## 1. Resumo

| Situação | Quantidade |
|---|---:|
| Aprovados | 5 |
| Reprovados | 0 |
| Não executados (bloqueados por funcionalidade ausente) | 7 |
| **Total do checklist** | **12** |

Os testes aprovados cobrem os controles já implementados: armazenamento de senhas, escalonamento no cadastro, SQL Injection, XSS e CSRF.

## 2. Checklist de auditoria (12 testes)

| # | Teste | Status | Evidência / observação |
|---|---|---|---|
| 1 | Acesso sem autenticação a página privada | **Não executado** | Não existem páginas privadas ainda. `require_login()` existe em `app/auth.php`, mas nenhuma página a utiliza. |
| 2 | Login com credenciais inválidas | **Não executado** | `/login.php` é apenas uma página informativa; `password_verify()` e o fluxo de login pertencem à B3. |
| 3 | Senhas nunca em texto puro | **Aprovado** | Registros com prefixo `$2y$12$` (bcrypt). `password_verify()` retornou `true` para a senha correta e `false` para a incorreta. |
| 4 | IDOR — Carlos acessa chamado de Mariana | **Não executado** | Não há CRUD nem rota de detalhe. Depende da B5/B7. |
| 5 | Escalonamento de privilégios no cadastro | **Aprovado** | Campos `perfil=administrador` e `role=admin` enviados no POST foram ignorados; a conta foi criada como `funcionario`. |
| 6 | Funcionário acessa rota administrativa | **Não executado** | `/admin/` ainda não existe. `require_admin()` está pronto, mas sem uso. |
| 7 | Funcionário altera status | **Não executado** | Não existe operação de alteração de status. A regra será aplicada na B6. |
| 8 | SQL Injection | **Aprovado** | Payload `Robert'); DROP TABLE users;--` foi gravado como texto literal; as tabelas `users` e `tickets` permaneceram intactas. |
| 9 | XSS | **Aprovado** | `<script>alert(1)</script>` foi exibido como `&lt;script&gt;alert(1)&lt;/script&gt;`; nenhum script bruto foi emitido. |
| 10 | CSRF | **Aprovado** (cadastro) | POST sem `_csrf` retornou HTTP `403`; token de outra sessão também retornou `403`. Ainda não há outros formulários de escrita. |
| 11 | Restrição de edição/exclusão após início do atendimento | **Não executado** | Depende do CRUD e do fluxo de status (B5). |
| 12 | Encerramento da sessão (logout) | **Não executado** | `logout.php` ainda não existe. |

**Total: 5 aprovados / 0 reprovados / 7 não executados.**

## 3. Testes complementares executados

| Teste | Resultado |
|---|---|
| Cadastro válido | Usuário criado, redirecionamento `302` para `/login.php` (PRG), sem auto-login |
| Cadastro com e-mail duplicado | Rejeitado com mensagem de erro; nenhum registro duplicado |
| Campos inválidos (nome curto, e-mail inválido, senha curta, confirmação diferente) | Rejeitados com mensagens por campo; nada gravado |
| Campos enviados como array | Rejeitados com erro de validação, sem erro fatal |
| Normalização de e-mail | `  Bia.Teste@Example.COM  ` foi gravado como `bia.teste@example.com` |
| Perfil forjado no POST | Ignorado; perfil gravado como `funcionario` |
| POST sem token CSRF | HTTP `403`, sem criação de usuário |
| Token CSRF de outra sessão | HTTP `403` |
| Payload de SQL Injection no nome | Armazenado literalmente; integridade das tabelas preservada |
| Payload de XSS no nome | Saída escapada; script não executado |
| Erro interno de banco/rota | Mensagem genérica ao usuário; detalhes apenas no log |
| Cabeçalhos HTTP | CSP, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy` e `Permissions-Policy` presentes; `X-Powered-By` removido |
| Cookie de sessão | `HttpOnly` e `SameSite=Lax`; `Secure` apenas sob HTTPS |
| ID de sessão fixado pelo cliente | Rejeitado pelo `session.use_strict_mode`; servidor emitiu novo ID |
| Funções perigosas no código | Nenhuma ocorrência de `eval`, `exec`, `system`, `shell_exec`, `popen`, `proc_open`, `unserialize`, `extract` ou `parse_str` |
| Includes dinâmicos | Apenas `require` com caminho fixo |
| Exposição com docroot na raiz | **Falhou**: `database/README.md`, `database/seed.sql`, `PLANEJAMENTO.md` e `storage/logs/.gitkeep` responderam `200`. Com docroot em `public/`, ficam inacessíveis. Registrado como C1 em [SEGURANCA.md](SEGURANCA.md). |

## 4. Ambiente e como reproduzir

### Ambiente

```text
PHP 8.5.13 (CLI e servidor embutido)
MariaDB 10.11
Windows + XAMPP
Banco: chamados_suporte
```

### Subir o servidor

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
```

### Conferir os dados do banco

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="USE chamados_suporte; SELECT id, nome, email, perfil FROM users ORDER BY id;"
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="USE chamados_suporte; SELECT COUNT(*) AS total FROM tickets;"
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="USE chamados_suporte; SELECT email, LEFT(password_hash, 7) AS prefixo FROM users;"
```

O último comando deve mostrar prefixos `$2y$12$`, nunca senhas.

### Repetir os testes manuais

1. Abra `/register.php` e envie um cadastro válido.
2. Repita com o mesmo e-mail e confira a mensagem de duplicidade.
3. Envie o formulário sem o campo `_csrf` e confira o HTTP `403`.
4. Cadastre um nome com `<script>alert(1)</script>` e confira o escape na tela.
5. Cadastre um nome com `Robert'); DROP TABLE users;--` e confira que as tabelas continuam existindo.

## 5. Testes pendentes (dependem da B3–B8)

| Teste | Pré-requisito |
|---|---|
| 1 — acesso sem autenticação | Painel privado com `require_login` (B4) |
| 2 — credenciais inválidas | Login com `password_verify` (B3) |
| 4 — IDOR | CRUD com escopo por `user_id` (B5) |
| 6 — acesso administrativo | Painel admin com `require_admin` (B6) |
| 7 — manipulação de status | Operação de status restrita ao admin (B6) |
| 11 — restrição de edição | Regra “pendente → editável; em atendimento/resolvido → só leitura” (B5) |
| 12 — encerramento de sessão | Logout com `session_destroy` (B3) |

## 6. Limitações deste relatório

- “Aprovado” significa que o controle funcionou no escopo testado, não uma certificação de segurança.
- Não foram executados testes de carga, fuzzing automatizado ou análise de dependências.
- A auditoria foi diagnóstica; as correções dos achados ainda não foram aplicadas.
- O teste de exposição de arquivos foi feito com docroot na raiz de propósito, para evidenciar o risco; a configuração correta é `public/`.
