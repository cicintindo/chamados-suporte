# Testes — Sistema de Chamados de Suporte

Resultados dos testes executados no ambiente local em **30/11/2026**, com PHP 8.5.13, MariaDB 10.11 e o servidor embutido do PHP.

## 1. Resumo

| Situação | Quantidade |
|---|---:|
| Aprovados | 12 |
| Reprovados | 0 |
| Não executados | 0 |
| **Total do checklist** | **12** |

Além do checklist manual, o projeto tem um teste de fumaça automatizado com **38 verificações**, todas aprovadas. Ele cobre autenticação, autorização, IDOR, CSRF, XSS, SQL Injection, CRUD, fluxo de situação, logout e cabeçalhos.

## 2. Checklist de auditoria (12 testes)

| # | Teste | Status | Evidência |
|---|---|---|---|
| 1 | Acesso sem autenticação a página privada | **Aprovado** | `GET /dashboard.php` sem sessão responde `302` para `/login.php`; o mesmo ocorre em `/admin/dashboard.php`. |
| 2 | Login com credenciais inválidas | **Aprovado** | Senha incorreta responde `200` com a mensagem genérica “E-mail ou senha inválidos.”, sem indicar se o e-mail existe. |
| 3 | Senhas nunca em texto puro | **Aprovado** | Todos os registros de `users` começam com `$2y$` (bcrypt custo 12); nenhum valor é igual à senha informada. `password_verify()` retorna `true` para a senha correta. |
| 4 | IDOR — Carlos acessa chamado de Mariana | **Aprovado** | Carlos recebe `404` em `/tickets/show.php?id=5` (chamado da Mariana). O administrador recebe `200` no mesmo chamado. |
| 5 | Escalonamento de privilégios no cadastro | **Aprovado** | Cadastro com `perfil=administrador` e `role=admin` foi gravado como `funcionario`; os campos são ignorados pelo servidor. |
| 6 | Funcionário acessa rota administrativa | **Aprovado** | `GET /admin/dashboard.php` como Carlos responde `403`; o administrador em `/dashboard.php` também recebe `403`. |
| 7 | Funcionário altera status | **Aprovado** | `POST /admin/update.php` como Carlos responde `403` e a situação do chamado permanece inalterada. |
| 8 | SQL Injection | **Aprovado** | Payload `Robert'); DROP TABLE users;--` foi gravado como texto; a tabela `users` manteve os 3 registros e as demais tabelas permaneceram intactas. |
| 9 | XSS | **Aprovado** | `<script>alert(1)</script>` foi exibido como `&lt;script&gt;alert(1)&lt;/script&gt;`; nenhum script bruto foi emitido. |
| 10 | CSRF | **Aprovado** | POST sem `_csrf` retorna `403`; token pertencente a outra sessão também retorna `403`; toda escrita exige token. |
| 11 | Restrição de edição/exclusão após início do atendimento | **Aprovado** | Chamado em `em_atendimento` não é alterado pela edição nem excluído pelo autor; a operação redireciona com mensagem de bloqueio. |
| 12 | Encerramento da sessão (logout) | **Aprovado** | `POST /logout.php` com CSRF encerra a sessão e remove o cookie; a página privada volta a redirecionar ao login. `GET /logout.php` responde `405`. |

**Total: 12 aprovados / 0 reprovados / 0 não executados.**

## 3. Como os testes foram executados

### 3.1 Ambiente

```text
PHP 8.5.13 (CLI e servidor embutido)
MariaDB 10.11
Windows + XAMPP
Banco: chamados_suporte
URL: http://127.0.0.1:8000
```

### 3.2 Preparação

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="source database/schema.sql"
& 'C:\xampp\mysql\bin\mysql.exe' --user=root --execute="source database/seed.sql"
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
```

### 3.3 Teste automatizado

Em outro terminal:

```powershell
& 'C:\xampp\php\php.exe' tests/smoke.php
```

Saída resumida da execução:

```text
Teste de fumaça — http://127.0.0.1:8000

  OK   Login: página abre sem sessão
  OK   Acesso: página privada sem sessão redireciona ao login
  OK   Senhas: banco guarda apenas hashes bcrypt
  OK   Escalonamento: perfil forjado no cadastro é ignorado
  OK   Login: credenciais inválidas exibem mensagem genérica
  OK   Login: credenciais válidas redirecionam ao painel
  OK   Login: ID da sessão muda após autenticar
  OK   Painel: funcionário autenticado acessa
  OK   Painel: lista apenas chamados do autor
  OK   Painel: indicadores do funcionário conferem com o banco
  OK   IDOR: funcionário recebe 404 em chamado de terceiro
  OK   Autorização: funcionário recebe 403 na rota administrativa
  OK   CSRF: POST sem token retorna 403
  OK   CSRF: token de outra sessão retorna 403
  OK   Chamados: criação redireciona com PRG
  OK   XSS: título é exibido escapado
  OK   SQL Injection: payload é gravado como texto
  OK   SQL Injection: tabela users permanece intacta
  OK   SQL Injection: payload exibido sem executar
  OK   Edição: autor altera chamado pendente
  OK   Exclusão: autor exclui chamado pendente
  OK   Logout: POST encerra a sessão
  OK   Logout: página privada volta ao login
  OK   Logout: GET é rejeitado com 405
  OK   Admin: login redireciona ao painel administrativo
  OK   Admin: fila mostra todos os autores
  OK   Admin: indicadores globais conferem com o banco
  OK   Autorização: admin consulta chamado de qualquer autor
  OK   Autorização: admin recebe 403 em rota exclusiva de funcionário
  OK   Admin: resposta é salva sem alterar status
  OK   Fluxo: pendente avança para em atendimento
  OK   Fluxo: salto pendente → resolvido é rejeitado
  OK   Regra: edição bloqueada após início do atendimento
  OK   Autorização: funcionário não altera status pela rota administrativa
  OK   Regra: exclusão bloqueada após início do atendimento
  OK   Admin: exclusão remove o chamado
  OK   Cabeçalhos: CSP e X-Frame-Options presentes
  OK   Cookie: HttpOnly e SameSite=Lax

Resumo: 38 aprovados, 0 reprovados.
Todos os testes automatizados passaram.
```

O script cria chamados temporários, valida os fluxos e remove o que criou. Para voltar ao estado original do seed, recrie o banco e rode o seed novamente.

### 3.4 Conferência manual complementar

| Verificação | Resultado |
|---|---|
| Indicadores de Carlos (2 pendentes / 1 em atendimento / 1 resolvido) | Iguais aos do banco |
| Indicadores da Mariana (1 / 1 / 2) | Iguais aos do banco |
| Indicadores globais do administrador (3 / 2 / 3 no seed) | Iguais aos do banco |
| Resposta do administrador visível para o autor | Sim, com escape |
| Edição de chamado alheio | `404` |
| Exclusão de chamado em atendimento pelo autor | Bloqueada |
| Exclusão administrativa | Remove o chamado das listagens |
| PRG após criação/edição/exclusão | `302` + mensagem flash, sem reenvio |
| Estado vazio do painel | Exibido quando o autor não tem chamados |
| Layout responsivo | Testado em 360 px, 768 px e 1280 px |

## 4. Limitações deste relatório

- “Aprovado” significa que o controle funcionou no escopo testado, não uma certificação de segurança.
- Não foram executados testes de carga, fuzzing automatizado ou análise de dependências.
- O teste automatizado depende do servidor e do banco locais; não substitui um pipeline de CI.
- Os dados de teste são fictícios e o ambiente é local, sem HTTPS. As pendências de produção estão em [SEGURANCA.md](SEGURANCA.md).
