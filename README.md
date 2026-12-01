# Sistema de Chamados de Suporte

MVP de um sistema interno de chamados técnicos, desenvolvido como atividade final de Desenvolvimento Full Stack. Funcionários abrem e acompanham chamados; administradores atendem a fila, alteram o status e registram a resposta.

O projeto usa PHP 8 com MySQL/MariaDB, sem framework, com PDO e prepared statements.

> **Estado atual:** a fundação (B0–B2) está implementada — configuração, conexão PDO, banco, cadastro de funcionário, validação, CSRF e sessão. **Login, logout, painéis e CRUD de chamados (B3–B8) ainda não estão implementados.** Veja [Estado do desenvolvimento](#estado-do-desenvolvimento).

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
app/            bootstrap, configuração, PDO, helpers, sessão, CSRF e validação
public/         document root: index.php, register.php e login.php
views/          layout e telas (auth, partials)
database/       schema.sql, seed.sql, seed.php e README do banco
storage/logs/   logs da aplicação (fora do controle de versão)
```

## Requisitos

- PHP 8.1+ com a extensão `pdo_mysql`.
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

### 3. Execução

O document root **deve** ser a pasta `public/`:

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
```

Acesse `http://127.0.0.1:8000`.

> **Importante:** não aponte o servidor para a raiz do projeto. Isso expõe `app/config.php`, `database/`, `views/` e `storage/logs/`. Veja o achado C1 em [SEGURANCA.md](SEGURANCA.md).

## Contas de teste

Dados fictícios criados pelo seed:

| Nome | E-mail | Perfil | Senha |
|---|---|---|---|
| Roberto Almeida | `roberto.admin@example.com` | Administrador | `Admin@123` |
| Carlos Pereira | `carlos.funcionario@example.com` | Funcionário | `Carlos@123` |
| Mariana Souza | `mariana.funcionaria@example.com` | Funcionária | `Mariana@123` |

> Senhas apenas para demonstração local. Não reutilize em produção e não execute o seed em ambiente real.

## Rotas atuais

| Método | Rota | Situação |
|---|---|---|
| GET | `/` | Redireciona para `/login.php` (ou para o painel, se houver sessão) |
| GET/POST | `/register.php` | Cadastro público de funcionário (implementado) |
| GET | `/login.php` | Página informativa; a autenticação ainda não foi implementada |

As rotas de painel, chamados e administração estão planejadas em [PLANEJAMENTO.md](PLANEJAMENTO.md).

## Segurança

Controles já implementados:

- Senhas com `password_hash()` (bcrypt, custo 12); nenhuma senha em texto puro.
- PDO com prepared statements e `EMULATE_PREPARES=false`.
- Escape de saída centralizado com `e()`.
- CSRF com token de 32 bytes e `hash_equals()` no cadastro.
- Validação obrigatória no servidor para nome, e-mail, senha e confirmação.
- Perfil sempre definido como `funcionario` no cadastro público; campos forjados são ignorados.
- Sessão com `use_strict_mode`, `use_only_cookies`, `HttpOnly` e `SameSite=Lax`.
- Cabeçalhos CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy` e `Permissions-Policy`.
- Erros internos genéricos para o usuário; detalhes somente no log.

Pendências e achados da auditoria estão em [SEGURANCA.md](SEGURANCA.md). Resultados dos testes estão em [TESTES.md](TESTES.md).

## Estado do desenvolvimento

| Etapa | Escopo | Status |
|---|---|---|
| B0 | Bootstrap, configuração, PDO, helpers, CSRF, sessão, layout e CSS | Concluído |
| B1 | Esquema do banco, seed SQL/PHP e documentação | Concluído |
| B2 | Cadastro de funcionário com validação e hash | Concluído |
| B3 | Login, logout, regeneração de sessão e expiração | Pendente |
| B4 | Painel do funcionário e proteção das páginas privadas | Pendente |
| B5 | CRUD de chamados com autoria e status | Pendente |
| B6 | Painel e fila do administrador | Pendente |
| B7 | Indicadores, auditoria de ações e hardening | Pendente |
| B8 | Testes finais, documentação e entrega | Pendente |

Enquanto a B3–B8 não for concluída, os testes 1, 2, 4, 6, 7, 11 e 12 do checklist do professor não podem ser executados. Veja [TESTES.md](TESTES.md).

## Documentação

- [PLANEJAMENTO.md](PLANEJAMENTO.md) — visão, requisitos, arquitetura, modelagem e backlog.
- [SEGURANCA.md](SEGURANCA.md) — controles, justificativas, auditoria e pendências.
- [TESTES.md](TESTES.md) — resultados dos testes executados e testes pendentes.
- [PROMPTS.md](PROMPTS.md) — principais prompts utilizados no desenvolvimento.
- [database/README.md](database/README.md) — execução do banco, contas de teste e verificação.

## Uso acadêmico

Projeto acadêmico com dados fictícios. Antes de qualquer uso real, aplique as correções e o checklist de implantação descritos em [SEGURANCA.md](SEGURANCA.md).
