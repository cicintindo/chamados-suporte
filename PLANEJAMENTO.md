# Planejamento Técnico — Sistema de Chamados de Suporte (PHP + MySQL)

**Atividade:** Atividade Final — Desenvolvimento Full Stack 2026/2  
**Prazo:** 120 minutos  
**Escopo deste documento:** Etapa 1 (planejamento). Nenhum código de aplicação foi escrito.

---

## 1. Leitura do problema e estratégia

O desafio não é apenas construir um CRUD. A avaliação prioriza **segurança e validação**:

| Critério | Peso |
|---|---:|
| Planejamento e organização | 1,0 |
| Modelagem do banco | 1,0 |
| Implementação funcional e CRUD | 2,0 |
| Autenticação e autorização | 2,0 |
| Demais requisitos de segurança | 2,0 |
| Testes e validação | 1,0 |
| Uso consciente da IA e justificativas | 1,0 |
| **Total** | **10,0** |

Portanto, a estratégia é **security-first**:

1. **Segurança desde a primeira fatia funcional**, nunca como retrofit no final.
2. **Fatias verticais**: banco → autenticação → CRUD → painel → administração → auditoria.
3. **Interface mínima e funcional**: formulários, tabelas e mensagens. O peso visual é baixo; o tempo é escasso.
4. **Uma única fonte de verdade para autorização**: funções centralizadas + consultas já escopadas por usuário.
5. **Nenhuma permissão baseada em interface**. Todo controle é repetido no back-end.
6. **Congelamento de escopo**: nenhum item “Should” antes de 105 min; desafios adicionais apenas se todos os Must estiverem validados.

> Regra de ouro: uma funcionalidade só é considerada pronta quando a proteção correspondente funciona mesmo com requisição forjada fora da interface.

---

## 2. Escopo do MVP

### 2.1 Perfis

- **Funcionário:** autentica-se, abre chamados, vê apenas os próprios, edita/exclui apenas os próprios chamados **pendentes** e acompanha o status.
- **Administrador:** autentica-se, vê todos os chamados, identifica o autor, altera status, registra resposta e exclui qualquer chamado.

O administrador é criado por script de inicialização. O cadastro público cria **sempre** funcionário.

### 2.2 Matriz de autorização

| Ação | Visitante | Funcionário | Administrador |
|---|---|---|---|
| Cadastrar-se | Sim | — | — |
| Login / logout | Sim (login) | Sim | Sim |
| Ver painel | Não | Próprios chamados | Todos os chamados |
| Abrir chamado | Não | Sim | Não exigido pelo enunciado |
| Ver chamado | Não | Apenas o próprio | Qualquer um |
| Editar chamado | Não | Próprio e pendente | Não exigido (admin altera status/resposta) |
| Excluir chamado | Não | Próprio e pendente | Qualquer um |
| Alterar status | Não | Não | Sim, respeitando o fluxo |
| Registrar resposta | Não | Não | Sim |
| Ver autor | Não | Apenas a si mesmo | Sim |

**Decisão de escopo:** o administrador não abre nem edita o conteúdo de chamados. O enunciado lista apenas as ações administrativas de consulta, status, resposta e exclusão. Implementar criação/edição pelo admin adicionaria casos de teste e tempo sem pontuação correspondente.

### 2.3 Funcionalidades essenciais (Must)

- Cadastro de funcionário com validação e e-mail único.
- Login, logout e sessão segura.
- Controle de acesso por perfil no back-end.
- CRUD de chamados pelo funcionário, com restrição de propriedade e status.
- Painel com indicadores e listagem escopada por perfil.
- Ações administrativas: listar todos, identificar autor, alterar status, responder e excluir.
- Requisitos RS01–RS10 implementados e testados.
- Script de banco + seed com administrador, dois funcionários e chamados fictícios.
- Documentação e evidências de teste.

### 2.4 Fora do escopo imediato (Should/Could)

- Busca/filtros, paginação, bloqueio por tentativas de login, log de auditoria, expiração por inatividade, testes automatizados.
- Polimento visual, gestão de usuários pelo admin, soft delete/histórico de status.

Só entram se todos os Must estiverem funcionando e os 12 testes de segurança estiverem aprovados.

### 2.5 Explicitamente fora (Won't)

- Recuperação de senha, verificação de e-mail, 2FA.
- Anexos, comentários encadeados, notificações.
- API REST, SPA, aplicativo mobile.
- Docker, framework PHP, ORM, CMS.
- Criação de chamados pelo administrador.
- Exclusão/gestão de usuários.

### 2.6 Premissas

- PHP 8.1+ com extensão PDO MySQL; MySQL 8 ou MariaDB 10.4+.
- Execução local via `php -S` ou XAMPP/Apache.
- Apenas dados fictícios; nenhuma credencial real no repositório.
- Aplicação monolítica de instância única, sem integrações externas.
- HTTPS não é exigido no ambiente local, mas os cookies são configurados para `Secure` quando disponível.

---

## 3. Decisões técnicas e justificativas

| # | Decisão | Justificativa | Contrapartida / mitigação |
|---|---|---|---|
| D1 | **PHP estruturado modular, sem framework** | Elimina instalação, Composer, configuração de rotas e curva de aprendizado. Em 120 min, cada minuto gasto em infraestrutura é retirado de segurança. | Menos estrutura imposta; mitigado por pastas, helpers e guardas centralizadas. |
| D2 | **Aplicação multipágina renderizada no servidor, sem SPA/API** | Formulários HTML + POST são o caminho mais curto e seguro. Não há token de API, CORS, estado no cliente nem duplicação de regras de autorização. | Menos fluidez visual; irrelevante para a rubrica. |
| D3 | **PDO com prepared statements nativos** | Atende diretamente RS04, deixa o SQL explícito e auditável, sem mágica de ORM. | SQL manual; consultas são poucas e simples. |
| D4 | **Sessões nativas do PHP** | `session_regenerate_id`, cookies `HttpOnly`/`SameSite` e destruição no logout são recursos prontos e bem compreendidos. JWT adicionaria complexidade de revogação. | Sessão presa ao servidor; adequado ao escopo. |
| D5 | **Identidade na sessão, perfil recarregado do banco a cada requisição** | A sessão guarda apenas `user_id`. O perfil é lido da tabela `users`, impedindo que dado antigo ou manipulado na sessão conceda admin. Também permite revogar privilégio sem esperar novo login. | Uma consulta indexada por requisição; custo desprezível. |
| D6 | **Autorização centralizada + consultas escopadas** | `require_login`, `require_employee`, `require_admin` e funções de chamados já filtram por `user_id`. Reduz o risco de esquecer uma verificação em uma página. | Exige disciplina para usar sempre as funções corretas; verificado na auditoria. |
| D7 | **Perfil como `ENUM('funcionario','administrador')`** | Duas funções fixas; o banco impõe o domínio e evita tabela `roles` desnecessária. | Novo perfil exige migração; aceitável no MVP. |
| D8 | **Categorias, prioridades e status como `ENUM`** | Valores fechados pelo enunciado, integridade no banco e validação simples no servidor. | Alteração futura exige migração; documentado. |
| D9 | **Validação obrigatória no servidor, com whitelists** | Atende RS09. O front-end é apenas conveniência; nenhuma regra depende dele. | Mensagens precisam ser repetidas na tela; helper de validação reduz duplicação. |
| D10 | **Token CSRF sincronizado por sessão em todos os POST** | Atende RS07 com uma função de geração e uma de verificação. Cobre cadastro, login, logout, criação, edição, exclusão, status e resposta. | Exige incluir o campo em todo formulário; checklist de auditoria cobre. |
| D11 | **`password_hash` / `password_verify` com `PASSWORD_DEFAULT`** | Atende RS01 sem criptografia caseira. O algoritmo padrão do PHP é atualizado com a linguagem. | Limite de 72 bytes do bcrypt; validar senha até 72 e documentar. |
| D12 | **Seed seguro: PHP em runtime; SQL portátil com hashes pré-calculados** | O `seed.php` gera hashes com `password_hash` em tempo de execução, mantém o repositório sem senhas em texto puro e é transacional. O `seed.sql` atende ambientes em que só há cliente SQL, usando hashes bcrypt pré-calculados. | Dois artefatos de seed precisam permanecer alinhados; o README documenta que o PHP é a opção recomendada. |
| D13 | **Configuração em `config.php` ignorado, com `config.example.php` versionado** | Nenhuma credencial local ou segredo vai para o Git. | Um passo extra de cópia na instalação; documentado. |
| D14 | **Exclusão física (hard delete)** | É o comportamento pedido, mais simples e sem consultas com `deleted_at`. | Perde histórico; registrado como limitação e endereçado por log de auditoria apenas se houver tempo. |
| D15 | **Interface mínima com CSS próprio, sem CDN/JS framework** | Reduz tempo, dependências e falhas de carregamento. A segurança não depende de JavaScript. | Visual simples; coerente com a rubrica. |
| D16 | **Padrão PRG (Post/Redirect/Get)** | Evita reenvio de formulário ao atualizar a página e melhora a experiência. | Pequeno custo de implementação; compensa em todos os formulários. |

### Por que não as alternativas mais “completas”?

- **Laravel/Symfony:** trariam autenticação e ORM prontos, mas exigiriam Composer, configuração, migrations e tempo de adaptação. Além disso, o aluno precisa explicar as decisões; uma solução explícita em PHP puro é mais fácil de demonstrar.
- **Front controller com roteador:** centraliza guardas, porém exige reescrita de URL ou configuração de servidor. Com poucas páginas, o ganho não compensa o risco de erro de configuração.
- **API + SPA:** duplicaria autenticação, CORS e tratamento de erros, aumentando a superfície de ataque e o tempo.
- **Tabelas auxiliares para categoria/prioridade/status:** joins e CRUDs extras sem requisito correspondente.

---

## 4. Arquitetura proposta

### 4.1 Visão geral

```text
Navegador
   │  HTML + formulários POST (sem SPA)
   ▼
public/*.php  ← único diretório exposto; guarda de sessão/perfil no topo
   │
   ├── app/bootstrap.php   → sessão, timezone, headers, erros, PDO
   ├── app/auth.php        → login, logout, usuário atual, require_login/admin/employee
   ├── app/csrf.php        → geração e verificação de token
   ├── app/validation.php  → regras de entrada e whitelists
   ├── app/users.php       → cadastro e busca de usuários
   ├── app/tickets.php     → consultas escopadas, criação, atualização, exclusão, estatísticas
   ├── app/labels.php      → rótulos humanos para enums
   └── app/helpers.php     → e(), redirect(), flash(), abort()
   │
   ▼
PDO (prepared statements) → MySQL (users, tickets)
   │
   ▼
views/  → HTML com escape; partials reutilizáveis
```

### 4.2 Estrutura de pastas

```text
Cintia/
├─ public/                      # DocumentRoot
│  ├─ index.php                 # redireciona para login ou painel
│  ├─ login.php
│  ├─ register.php
│  ├─ logout.php                # somente POST
│  ├─ dashboard.php             # painel do funcionário
│  ├─ tickets/
│  │  ├─ create.php
│  │  ├─ show.php
│  │  ├─ edit.php
│  │  └─ delete.php             # somente POST
│  ├─ admin/
│  │  ├─ dashboard.php          # painel administrativo
│  │  ├─ ticket.php             # detalhe + formulário de status/resposta
│  │  ├─ update.php             # somente POST
│  │  └─ delete.php             # somente POST
│  └─ assets/app.css
├─ app/
│  ├─ bootstrap.php
│  ├─ config.example.php
│  ├─ config.php                # ignorado pelo Git
│  ├─ db.php
│  ├─ auth.php
│  ├─ csrf.php
│  ├─ validation.php
│  ├─ users.php
│  ├─ tickets.php
│  ├─ labels.php
│  └─ helpers.php
├─ views/
│  ├─ layout/header.php
│  ├─ layout/footer.php
│  ├─ auth/login.php
│  ├─ auth/register.php
│  ├─ dashboard.php             # compartilhado, adaptado por perfil
│  ├─ tickets/form.php          # criação/edição do funcionário
│  ├─ tickets/show.php          # detalhe, com controles se admin
│  └─ partials/
│     ├─ alerts.php
│     ├─ ticket_table.php
│     └─ status_badge.php
├─ database/
│  ├─ schema.sql
│  ├─ seed.sql                  # seed portátil com hashes pré-calculados
│  ├─ seed.php                  # seed recomendado: hash em tempo de execução
│  ├─ README.md                 # execução, credenciais de teste e verificação
│  └─ reset.php                 # opcional: recria e popula
├─ storage/logs/                # ignorado pelo Git
├─ tests/                       # scripts/evidências opcionais
├─ README.md
├─ PLANEJAMENTO.md
├─ SEGURANCA.md
├─ TESTES.md
├─ PROMPTS.md
└─ .gitignore
```

### 4.3 Rotas e permissões

| Método | Rota | Acesso | Responsabilidade |
|---|---|---|---|
| GET | `/` | Público | Redirecionar para login ou painel conforme sessão/perfil |
| GET/POST | `/register.php` | Visitante | Cadastro público; perfil sempre funcionário |
| GET/POST | `/login.php` | Visitante | Autenticação e redirecionamento por perfil |
| POST | `/logout.php` | Autenticado | Encerrar sessão (com CSRF) |
| GET | `/dashboard.php` | Funcionário | Indicadores e chamados do próprio usuário |
| GET/POST | `/tickets/create.php` | Funcionário | Abrir chamado |
| GET | `/tickets/show.php?id=` | Funcionário (dono) | Detalhe do próprio chamado |
| GET/POST | `/tickets/edit.php?id=` | Funcionário (dono, pendente) | Editar chamado |
| POST | `/tickets/delete.php` | Funcionário (dono, pendente) | Excluir chamado |
| GET | `/admin/dashboard.php` | Administrador | Todos os chamados + indicadores globais |
| GET | `/admin/ticket.php?id=` | Administrador | Detalhe, status e resposta |
| POST | `/admin/update.php` | Administrador | Alterar status e/ou resposta |
| POST | `/admin/delete.php` | Administrador | Excluir qualquer chamado |

**Separação deliberada:** rotas de funcionário e de administrador ficam em pastas distintas. Isso torna o teste de “acesso administrativo indevido” direto e evita condicionais de perfil espalhadas.

### 4.4 Fluxo de uma requisição

1. A página inclui `app/bootstrap.php` antes de qualquer saída.
2. O bootstrap configura sessão, timezone, headers de segurança, tratamento de erros e conexão PDO.
3. A página chama a guarda adequada (`require_login`, `require_employee` ou `require_admin`) antes de ler ou gravar dados.
4. Em POST, valida o token CSRF e os campos no servidor.
5. A função de domínio executa a consulta com prepared statement e escopo de usuário.
6. Em sucesso, redireciona (PRG) com mensagem flash; em erro, reexibe o formulário com mensagens.
7. A view apenas apresenta dados, sempre com escape.

### 4.5 Onde cada controle de segurança vive

| Controle | Arquivo principal | Como é aplicado |
|---|---|---|
| Autenticação e sessão | `app/auth.php` + `app/bootstrap.php` | Login, logout, cookie, regeneração de ID, usuário atual |
| Autorização por perfil | `app/auth.php` | `require_employee()` / `require_admin()` no topo das páginas |
| Propriedade do chamado (IDOR) | `app/tickets.php` | Consultas com `id` + `user_id`; mutações condicionais |
| CSRF | `app/csrf.php` | Token em todo formulário POST; verificação antes da ação |
| SQL Injection | `app/db.php` + `app/tickets.php` + `app/users.php` | PDO com prepared statements; sem interpolação de valores |
| XSS | `app/helpers.php` + `views/` | `e()` em toda saída dinâmica; texto puro, sem HTML do usuário |
| Senhas | `app/users.php` + `app/auth.php` | `password_hash` no cadastro/seed; `password_verify` no login |
| Escalonamento de privilégio | `public/register.php` | Perfil ignorado da requisição; `funcionario` fixo no servidor/banco |
| Validação | `app/validation.php` | Whitelists, limites, obrigatoriedade, e-mail e confirmação |
| Erros e headers | `app/bootstrap.php` | `display_errors` desligado, log fora do docroot, headers básicos |

---

## 5. Modelagem do banco de dados

### 5.1 Tabela `users`

| Coluna | Tipo | Restrições | Justificativa |
|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Identificador compacto e suficiente; mesmo tipo da FK. |
| `nome` | `VARCHAR(120)` | NOT NULL | Nome de exibição; limite generoso e validado no servidor. |
| `email` | `VARCHAR(190)` | NOT NULL, UNIQUE | Login e unicidade. 190 caracteres cabem no índice `utf8mb4` de instalações mais antigas. |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Comporta bcrypt (60) e argon2id (~97) com folga. |
| `perfil` | `ENUM('funcionario','administrador')` | NOT NULL, DEFAULT `'funcionario'` | Duas funções fixas; o banco impede valor inválido e o default reforça RS10. |
| `created_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Data de cadastro automática. |

**Regras:** e-mail normalizado para minúsculas antes de gravar; collation `utf8mb4_unicode_ci` torna a unicidade case-insensitive; nenhuma senha em texto puro.

### 5.2 Tabela `tickets`

| Coluna | Tipo | Restrições | Justificativa |
|---|---|---|---|
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Identificador do chamado. |
| `user_id` | `INT UNSIGNED` | NOT NULL, FK → `users(id)` | Autor; relação 1:N exigida. |
| `titulo` | `VARCHAR(150)` | NOT NULL | Resumo curto; validado entre 5 e 150. |
| `descricao` | `TEXT` | NOT NULL | Texto longo; validado entre 10 e 5.000 caracteres. |
| `categoria` | `ENUM('hardware','software','rede','outros')` | NOT NULL | Domínio fechado do enunciado. |
| `prioridade` | `ENUM('baixa','media','alta')` | NOT NULL, DEFAULT `'media'` | Domínio fechado; default razoável, mas o formulário envia valor explícito. |
| `status` | `ENUM('pendente','em_atendimento','resolvido')` | NOT NULL, DEFAULT `'pendente'` | Todo chamado nasce pendente; default reforça a regra. |
| `resposta` | `TEXT` | NULL | Ausente até o administrador responder. |
| `created_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Data de abertura automática. |
| `updated_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP, ON UPDATE CURRENT_TIMESTAMP | Registra a última alteração de status/resposta/edição. |

**Chave estrangeira:** `user_id` referencia `users(id)` com `ON DELETE CASCADE`. O chamado não existe sem autor; como não há exclusão de usuários no MVP, o comportamento é sobretudo uma garantia de integridade. A alternativa `RESTRICT` preservaria histórico, mas exigiria tratamento explícito caso a gestão de usuários seja adicionada.

### 5.3 Índices

| Índice | Motivo |
|---|---|
| `users.email` UNIQUE | Login e unicidade (RS01/RF01). |
| `tickets.user_id` | FK e listagem “meus chamados”. |
| `tickets.status` | Indicadores globais do administrador. |
| `tickets(user_id, status)` | Indicadores do funcionário e listagem escopada. |

Índices são baratos neste volume e evitam que a correção de escopo dependa de filtragem em PHP.

### 5.4 Convenções de domínio

- Valores canônicos no banco em ASCII: `em_atendimento`, `media`, `funcionario`.
- Rótulos com acentuação apenas na interface: “Em atendimento”, “Média”, “Funcionário”.
- `resposta` é texto puro; quebras de linha preservadas na exibição com escape.
- Datas exibidas em `d/m/Y H:i`, timezone `America/Sao_Paulo`.
- Sem soft delete e sem tabela de histórico no MVP; a limitação é registrada em `SEGURANCA.md`.

### 5.5 Dados de inicialização (seed)

| Usuário | Perfil | Chamados |
|---|---|---|
| Roberto | Administrador | Nenhum (não abre chamados) |
| Carlos | Funcionário | 4: 2 pendentes, 1 em atendimento, 1 resolvido |
| Mariana | Funcionária | 4: 1 pendente, 1 em atendimento, 2 resolvidos |

- Total: 8 chamados, com categorias e prioridades variadas.
- Contagens diferentes entre Carlos e Mariana tornam vazamentos de escopo visíveis nos testes: Carlos deve ver 2/1/1; Mariana, 1/1/2; o admin, 3/2/3.
- O seed roda em transação e é idempotente (verifica e-mail/título antes de inserir).
- O `seed.php` gera hashes com `password_hash` em tempo de execução; o `seed.sql` usa hashes bcrypt pré-calculados para ambientes onde só há cliente SQL.
- Senhas de teste são fictícias e documentadas em `database/README.md`; nenhuma credencial real é versionada.

---

## 6. Backlog priorizado

### 6.1 Método

- **MoSCoW** para prioridade.
- **Risco primeiro** dentro do Must: autenticação/autorização antes de telas.
- **Fatias verticais** entregáveis e testáveis, não camadas incompletas.
- Estimativas em minutos, calibradas para uma pessoa assistida por IA.

### 6.2 Backlog Must

| ID | Item | Pri. | Est. | Depende de | Requisitos |
|---|---|---|---:|---|---|
| B0 | Fundação: pastas, bootstrap, config, PDO, helpers, layout, CSS | Must | 5 | — | RS04, RS05, RS09 |
| B1 | Schema SQL, índices, seed com 3 usuários e 8 chamados | Must | 10 | B0 | RF01, RF03, RS01, RS10 |
| B2 | Cadastro de funcionário | Must | 8 | B1 | RF01, RS01, RS07, RS09, RS10 |
| B3 | Login, logout, sessão e regeneração de ID | Must | 12 | B2 | RF02, RS01, RS07, RS08 |
| B4 | Guardas de autenticação/perfil e navegação | Must | 5 | B3 | RS02, RS03, RS10 |
| B5 | CRUD de chamados do funcionário | Must | 15 | B1, B4 | RF03, RF04, RS04–RS07, RS09 |
| B6 | Painel com indicadores e listagem escopada | Must | 7 | B5 | RF05, RS03, RS06 |
| B7 | Ações administrativas: listar, status, resposta, excluir | Must | 8 | B4, B5 | RF03, RF04, RS03, RS06, RS07 |
| B8 | Auditoria de segurança e correções | Must | 20 | B0–B7 | RS01–RS10 |
| B9 | Regressão e evidências dos 12 testes | Must | 5 | B8 | RS01–RS10, testes |
| B10 | README, documentação final, limpeza e commits | Must | 15 | B8, B9 | Entregáveis |

**Total Must:** 110 min + 10 min de planejamento = **120 min**.

### 6.3 Critérios de aceitação — B0 (Fundação)

- [ ] A aplicação inicia com PHP 8.1+ e MySQL sem erro fatal; `php -S localhost:8000 -t public` serve o login.
- [ ] O PDO conecta com `utf8mb4`, `ERRMODE_EXCEPTION` e prepares nativos; falha de conexão gera mensagem genérica e log, não stack trace.
- [ ] `config.php` está no `.gitignore`; `config.example.php` está versionado; nenhum segredo no repositório.
- [ ] Existem `e()`, `redirect()`, `flash()`, `abort()` e um layout comum funcionando.
- [ ] Em configuração final, `display_errors` está desligado e os logs ficam fora de `public/`.

### 6.4 Critérios de aceitação — B1 (Banco e seed)

- [ ] Execução limpa do schema cria `users` e `tickets` com PK, FK, UNIQUE, índices e defaults; InnoDB e `utf8mb4`.
- [ ] `users.email` é único e case-insensitive; e-mails são normalizados antes da gravação.
- [ ] `tickets.status` nasce `pendente`; `resposta` nasce `NULL`; timestamps são automáticos.
- [ ] O seed cria Roberto (admin), Carlos e Mariana (funcionários) e 8 chamados distintos, com os status planejados.
- [ ] O seed é reexecutável sem duplicar registros; o `seed.php` usa `password_hash` e o `seed.sql` usa hashes bcrypt pré-calculados. Não há senha em texto puro no banco nem no SQL.
- [ ] As credenciais de teste documentadas autenticam corretamente.

### 6.5 Critérios de aceitação — B2 (Cadastro)

- [ ] O formulário exige nome (3–120), e-mail (até 190, formato válido), senha (8–72) e confirmação idêntica.
- [ ] Erros são exibidos por campo, preservam os valores não sensíveis e não criam usuário.
- [ ] E-mail duplicado é rejeitado com mensagem amigável; a UNIQUE do banco é a última barreira, sem vazar erro SQL.
- [ ] Mesmo enviando `perfil=administrador` ou `role=admin`, o usuário é criado como `funcionario` (RS10).
- [ ] A senha é armazenada somente como hash; inspeção da tabela não revela texto puro.
- [ ] Sucesso redireciona para o login com mensagem; não há auto-login.
- [ ] POST sem token CSRF válido é rejeitado sem criação.

### 6.6 Critérios de aceitação — B3 (Login/logout/sessão)

- [ ] Credenciais válidas regeneram o ID da sessão e redirecionam admin para `/admin/dashboard.php` e funcionário para `/dashboard.php`.
- [ ] Credenciais inválidas exibem mensagem genérica (“E-mail ou senha inválidos”), sem indicar se o e-mail existe.
- [ ] Logout é POST com CSRF, limpa a sessão e o cookie; página privada depois do logout volta ao login.
- [ ] Cookie usa `HttpOnly`, `SameSite=Lax`, `Secure` quando HTTPS, modo estrito e apenas cookies.
- [ ] O usuário atual é carregado do banco pelo `user_id` da sessão; o perfil vem do banco, não da sessão.
- [ ] O ID da sessão antes do login é diferente do ID depois do login (session fixation).
- [ ] Usuário autenticado que acessa login/cadastro é redirecionado ao painel.

### 6.7 Critérios de aceitação — B4 (Guardas de acesso)

- [ ] Toda página privada chama a guarda antes de qualquer saída ou consulta; sem sessão, redireciona ao login.
- [ ] Funcionário em rota administrativa recebe 403 sem efeito colateral; admin em rota exclusiva de funcionário também é bloqueado.
- [ ] Nenhuma decisão de perfil usa `GET`, `POST`, cookie ou campo oculto; somente o registro do banco.
- [ ] As guardas são centralizadas em `app/auth.php` e usadas em todas as páginas.
- [ ] Páginas 403/404 não exibem stack trace, SQL ou caminhos internos.

### 6.8 Critérios de aceitação — B5 (CRUD do funcionário)

- [ ] Criação valida título (5–150), descrição (10–5.000), categoria e prioridade por whitelist.
- [ ] Na criação, o servidor força `user_id` da sessão, `status=pendente` e `resposta=NULL`; na edição, `user_id`, `status` e `resposta` não podem ser alterados pelo funcionário. Campos forjados são ignorados.
- [ ] Após criar, o chamado aparece no painel do autor e não no de outro funcionário.
- [ ] Listagem e detalhe só retornam chamados do próprio usuário; ID de terceiro resulta em 404.
- [ ] Edição só ocorre para chamado próprio e pendente; outro status/ID é rejeitado sem alteração.
- [ ] Exclusão só ocorre para chamado próprio e pendente, via POST + CSRF, com verificação condicional.
- [ ] O detalhe exibe título, descrição, categoria, prioridade, status, resposta, datas e autor.
- [ ] Payload `<script>alert(1)</script>` é exibido como texto, sem execução.
- [ ] Existe estado vazio e mensagem de sucesso; PRG evita reenvio ao atualizar.
- [ ] A mutação inclui `user_id` e `status` no `WHERE` e verifica o número de linhas afetadas (proteção contra corrida e IDOR).

### 6.9 Critérios de aceitação — B6 (Painel)

- [ ] Contagens são calculadas no banco em tempo real: funcionário vê apenas as próprias; admin vê todas.
- [ ] Os três indicadores (pendentes, em atendimento, resolvidos) exibem zero corretamente.
- [ ] A listagem do funcionário contém apenas seus chamados; a do admin contém todos e o autor.
- [ ] Colunas: título, prioridade, status e data; admin também vê autor.
- [ ] Alterações de status/exclusão aparecem imediatamente, sem cache.
- [ ] Funcionário não consegue inferir títulos ou contagens de terceiros pelo painel ou URL.
- [ ] As consultas são agregadas/escopadas; não há busca de todos os registros seguida de filtro em PHP.

### 6.10 Critérios de aceitação — B7 (Administração)

- [ ] Admin vê todos os chamados, com nome/e-mail do autor; o detalhe mostra todos os campos.
- [ ] Status só avança no fluxo `pendente → em_atendimento → resolvido`; pular, retroceder ou repetir transição inválida é rejeitado.
- [ ] POST forjado de funcionário para `/admin/update.php` ou `/admin/delete.php` recebe 403 e não altera nada.
- [ ] Resposta é opcional, tem até 5.000 caracteres, é salva e exibida com escape para autor e admin.
- [ ] É possível registrar resposta sem alterar status; status e resposta são atualizados de forma atômica.
- [ ] Admin exclui qualquer chamado via POST + CSRF; o registro some das listagens.
- [ ] Funcionário não consegue usar a rota administrativa de exclusão.
- [ ] Todas as ações usam PRG e mensagem de feedback.

### 6.11 Critérios de aceitação — B8 (Auditoria de segurança)

- [ ] Os 12 testes do checklist da atividade foram executados e aprovados.
- [ ] Nenhuma consulta interpola valores; todas usam prepared statements e `EMULATE_PREPARES=false`.
- [ ] Toda saída dinâmica usa `e()`; nenhuma view imprime dado bruto.
- [ ] Toda operação que altera dados é POST e exige token CSRF.
- [ ] Matriz IDOR testada: Carlos × Mariana × admin em visualizar, editar e excluir.
- [ ] Cadastro com campo de perfil forjado permanece funcionário; não existe endpoint de alteração de perfil.
- [ ] Session fixation, logout e flags de cookie validados.
- [ ] Headers de segurança presentes; erros não vazam detalhes.
- [ ] Nenhum segredo, config local ou log no Git.
- [ ] Achados registrados com gravidade, arquivo afetado, correção e reteste.

### 6.12 Critérios de aceitação — B9 (Testes e evidências)

- [ ] `TESTES.md` contém os 12 testes com procedimento, resultado esperado, resultado obtido, status e evidência.
- [ ] Há ao menos um teste funcional por requisito RF01–RF05.
- [ ] Há payloads concretos de XSS, SQL Injection, requisição sem CSRF e tentativa de IDOR.
- [ ] Toda correção é seguida de regressão dos testes relacionados.
- [ ] Falhas são registradas com causa e correção; nenhum teste é marcado como aprovado sem execução real.
- [ ] Limitações conhecidas são declaradas.

### 6.13 Critérios de aceitação — B10 (Documentação e entrega)

- [ ] `README.md` permite instalação limpa: requisitos, criação do banco, cópia da config, seed, execução e contas de teste.
- [ ] `PLANEJAMENTO.md`, `SEGURANCA.md`, `TESTES.md` e `PROMPTS.md` refletem o que foi implementado e testado.
- [ ] Histórico Git com commits pequenos e significativos por fatia/segurança/documentação.
- [ ] `.gitignore` cobre config local, logs e artefatos; nenhuma credencial real versionada.
- [ ] Clonagem limpa + README reproduz a aplicação (ou o ambiente é documentado com precisão).
- [ ] Smoke final: cadastro, login dos três perfis, criação/edição/exclusão pendente, fluxo de status, resposta, exclusão admin e logout.

### 6.14 Backlog Should (somente após os Must)

| ID | Item | Est. | Depende de | Critério de aceitação resumido |
|---|---|---:|---|---|
| S1 | Busca/filtros por título, status, prioridade e categoria | 8 | B6/B7 | Filtros combináveis, escopados por perfil, via prepared statements, com estado vazio. |
| S2 | Paginação | 6 | B6/B7 | 10 por página, página validada, total correto, links preservam filtros. |
| S3 | Bloqueio temporário por tentativas de login | 6 | B3 | 5 falhas em 15 min bloqueiam temporariamente; mensagem genérica; sucesso reseta. |
| S4 | Log de auditoria | 8 | B7 | Registra ator, ação, entidade, IP e data em login/logout/CRUD; consulta restrita ao admin; sem dados sensíveis. |
| S5 | Expiração de sessão por inatividade | 4 | B3 | 30 min sem atividade encerram a sessão e exigem novo login. |
| S6 | Testes automatizados de auth/autorização | 10 | B8 | Scripts reproduzíveis contra banco de teste, cobrindo login, perfil e IDOR. |

### 6.15 Backlog Could / Won't

**Could:** polimento visual responsivo, badges coloridos, gestão de usuários pelo admin, soft delete/histórico de status.

**Won't:** recuperação de senha, verificação de e-mail, 2FA, anexos, comentários, notificações, API REST, SPA, Docker, framework/ORM, criação de chamados pelo admin.

---

## 7. Dependências e caminho crítico

### 7.1 Cadeia principal

```text
B0 Fundação
  └─ B1 Banco + seed
       └─ B2 Cadastro
            └─ B3 Login/logout/sessão
                 └─ B4 Guardas/perfis
                      └─ B5 CRUD funcionário
                           ├─ B6 Painel
                           └─ B7 Administração
                                └─ B8 Auditoria
                                     └─ B9 Regressão/evidências
                                          └─ B10 Documentação/entrega
```

### 7.2 Dependências detalhadas

| Item | Depende de | Por quê |
|---|---|---|
| B1 | B0 | Precisa de PDO, config e helpers para o seed. |
| B2 | B1 | Usa `users`, UNIQUE de e-mail e hash. |
| B3 | B2 | Precisa de usuário cadastrado/seed para autenticar. |
| B4 | B3 | Guardas usam a identidade da sessão. |
| B5 | B1, B4 | CRUD usa schema e exige funcionário autenticado. |
| B6 | B5 | Indicadores dependem dos chamados e das consultas escopadas. |
| B7 | B4, B5 | Admin precisa de guarda e das entidades de chamado. |
| B8 | B0–B7 | Auditar o sistema completo, não partes. |
| B9 | B8 | Testar depois das correções. |
| B10 | B8, B9 | Documentar o que foi efetivamente validado. |
| S1/S2 | B6/B7 | Dependem das listagens. |
| S3/S5 | B3 | Dependem da autenticação/sessão. |
| S4 | B7 | Depende de todas as mutações. |
| S6 | B8 | Depende dos fluxos estabilizados. |

### 7.3 Observações de sequenciamento

- **B2 e B3 são acoplados:** o cadastro precisa existir para testar login, mas o admin do seed permite testar login antes do cadastro. O seed vem antes de ambos.
- **B5 e B6 podem ser desenvolvidos em sequência imediata**, mas B6 não deve começar antes das consultas escopadas de B5, para não duplicar lógica.
- **B7 não deve reutilizar a consulta do funcionário sem escopo:** o admin precisa de consulta própria (`find_ticket_any`), e o funcionário nunca deve acessar a rota admin.
- **Documentação começa cedo:** esqueleto de README/PROMPTS/SEGURANCA pode ser criado durante B0, mas a consolidação depende de B8/B9.
- **Nada de Should antes de B9.** O caminho crítico não tem folga suficiente para funcionalidades extras.

---

## 8. Distribuição dos 120 minutos

### 8.1 Visão macro

| Bloco | Tempo | Percentual |
|---|---:|---:|
| Planejamento | 10 min | 8% |
| Desenvolvimento | 70 min | 58% |
| Testes e auditoria de segurança | 25 min | 21% |
| Ajustes finais, documentação e entrega | 15 min | 13% |
| **Total** | **120 min** | **100%** |

### 8.2 Cronograma operacional

| Janela | Etapa | Atividade | Saída verificável |
|---|---|---|---|
| 00–10 | Planejamento | Interpretar requisitos, congelar escopo, definir backlog, modelagem e critérios | Este documento |
| 10–15 | B0 | Pastas, bootstrap, config, PDO, helpers, layout | Login vazio abre sem erro |
| 15–25 | B1 | Schema, índices, seed | 3 usuários e 8 chamados no banco |
| 25–33 | B2 | Cadastro | Funcionário criado; duplicidade e perfil forjado bloqueados |
| 33–45 | B3 | Login/logout/sessão | Redirecionamento por perfil; logout invalida |
| 45–50 | B4 | Guardas e navegação | Acesso direto sem login bloqueado |
| 50–65 | B5 | CRUD do funcionário | Criar/ver/editar/excluir pendente; IDOR bloqueado |
| 65–72 | B6 | Painel | Contagens e listas escopadas |
| 72–78 | B7 | Administração | Status, resposta e exclusão admin |
| 78–80 | Buffer | Smoke dos Must | Fluxo principal completo |
| 80–100 | B8 | Auditoria e correções | 12 testes executados; falhas corrigidas |
| 100–105 | B9 | Regressão e evidências | `TESTES.md` preenchido |
| 105–117 | B10 | README, SEGURANCA, PROMPTS, limpeza | Documentação e repositório prontos |
| 117–120 | Entrega | Smoke final e commit/tag | Aplicação demonstrável |

### 8.3 Pontos de controle e regras de corte

- **Aos 25 min:** banco e seed prontos. Se atrasar, reduzir o seed ao mínimo (3 usuários + 4 chamados) e seguir; nunca iniciar auth sem schema.
- **Aos 50 min:** cadastro, login, logout e guardas funcionando. Se não estiver, cortar todo polimento visual e concentrar em auth/autorização. **Não iniciar CRUD sem guardas.**
- **Aos 80 min:** todos os Must funcionais. Se não estiver, cortar Should e finalizar o fluxo principal; a auditoria continua obrigatória.
- **Aos 105 min:** correções críticas concluídas e documentação iniciada. Se restarem falhas, priorizar IDOR, autorização, SQL Injection, XSS, CSRF e sessão; documentar o que não foi corrigido.
- **Nunca cortar:** RS01–RS10, os 12 testes, README/PLANEJAMENTO/SEGURANCA/TESTES/PROMPTS e o histórico Git.
- **Cortar primeiro:** filtros, paginação, auditoria de ações, timeout de sessão, testes automatizados, badges e qualquer refinamento visual.

---

## 9. Estratégia de testes e validação

### 9.1 Níveis

1. **Smoke por fatia:** após cada item B, executar o caminho feliz e um caminho de erro.
2. **Testes funcionais:** cadastro, login, CRUD, painel, status, resposta, exclusão e logout.
3. **Auditoria de segurança:** os 12 testes do enunciado, com requisições reais.
4. **Regressão:** após cada correção, repetir os testes afetados e os 12 obrigatórios.

### 9.2 Contas e ambiente de teste

- Roberto (admin), Carlos e Mariana (funcionários), com chamados distintos.
- Três contextos de navegador (normal, anônimo e outro perfil) para evitar confusão de sessão.
- Ferramentas: DevTools (cookies/headers), `curl` ou cliente HTTP para POST forjado, cliente MySQL para inspecionar hashes.
- Banco de teste local, sem dados reais.

### 9.3 Checklist de segurança (12 testes)

| # | Teste | Resultado esperado |
|---|---|---|
| 1 | Acessar página privada sem login | Redirecionar ao login; nenhum dado exibido |
| 2 | Login com senha incorreta | Falha genérica; sem sessão |
| 3 | Inspecionar `users.password_hash` | Nenhuma senha em texto puro |
| 4 | Carlos tenta acessar chamado de Mariana por ID | 404/403; nenhum dado |
| 5 | Cadastro com `perfil=administrador` forjado | Usuário permanece funcionário |
| 6 | Funcionário acessa rota administrativa | 403; nenhuma ação |
| 7 | Funcionário tenta alterar status | Rejeitado pelo servidor |
| 8 | Payload de SQL Injection em campos | Tratado como dado; consulta intacta |
| 9 | Payload de XSS na descrição | Exibido como texto; sem execução |
| 10 | POST de alteração sem token CSRF | Rejeitado; sem alteração |
| 11 | Funcionário edita/exclui chamado em atendimento | Rejeitado |
| 12 | Logout e nova tentativa em página privada | Exige novo login |

### 9.4 Evidências

`TESTES.md` deve registrar, para cada teste: data/hora, conta usada, procedimento, resultado esperado, resultado obtido, status e evidência (captura, resposta HTTP, trecho de log ou consulta). A aprovação exige execução real, não inferência.

### 9.5 Critério de liberação

- 12/12 testes de segurança aprovados.
- Nenhuma falha crítica/alta em aberto.
- Smoke funcional completo.
- Documentação compatível com o comportamento observado.

---

## 10. Riscos e mitigação

| Risco | Prob. | Impacto | Mitigação / plano B |
|---|---|---|---|
| Ambiente PHP/MySQL não configurado | Média | Alto | Validar PHP, PDO MySQL e conexão nos primeiros 5 min; usar `php -S` para evitar Apache. |
| Auth consome mais que 25 min | Média | Alto | Seed antes do cadastro; formulários mínimos; uma fatia por prompt; não adicionar “lembrar-me”. |
| Esquecer CSRF em um endpoint | Média | Alto | Helper único + checklist; grep por formulários POST na auditoria. |
| IDOR em consulta administrativa | Média | Alto | Consultas separadas por perfil; nunca confiar no ID; testar matriz Carlos/Mariana. |
| XSS em descrição/resposta | Média | Alto | `e()` obrigatório; teste com payload; proibir HTML do usuário. |
| Session fixation/cookie mal configurado | Baixa | Alto | Configurar cookie antes de `session_start`; regenerar no login; testar em anônima. |
| Perder tempo com visual | Alta | Médio | CSS mínimo; tabelas e formulários; sem framework de UI. |
| Código de IA inconsistente | Média | Médio | Uma funcionalidade por prompt; pedir arquivos alterados, decisões e passos de teste; revisar diff. |
| Escopo inflado | Alta | Alto | Backlog congelado; Should só depois de B9. |
| Seed com hash inválido | Baixa | Médio | Seed em PHP com `password_hash`; testar login dos 3 usuários. |
| Erro de encoding/acentuação | Média | Baixo | `utf8mb4` no banco e no DSN; collation única. |
| Vazamento de config/log no Git | Baixa | Alto | `.gitignore`, revisão antes do commit, `config.example.php`. |
| Erros exibidos ao usuário | Média | Médio | `display_errors=0`, log fora de `public/`, página genérica. |
| Estouro de tempo na auditoria | Média | Alto | Buffer em B8; corrigir primeiro críticas/altas; evidências em paralelo. |

---

## 11. Definição de pronto (DoD)

- [ ] Todos os critérios B0–B10 atendidos.
- [ ] RF01–RF05 cobertos e testados.
- [ ] RS01–RS10 implementados e comprovados.
- [ ] 12/12 testes de segurança aprovados.
- [ ] Funcionário não acessa dados de terceiros nem rotas administrativas.
- [ ] Admin executa o fluxo completo de atendimento.
- [ ] Nenhuma senha em texto puro; nenhum segredo no Git.
- [ ] Instalação limpa reproduzível pelo README.
- [ ] `README.md`, `PLANEJAMENTO.md`, `SEGURANCA.md`, `TESTES.md` e `PROMPTS.md` atualizados.
- [ ] Histórico Git evidencia a evolução.
- [ ] Smoke final com os três perfis concluído.

### Roteiro de demonstração (3–5 min)

1. Login como Carlos: painel mostra apenas 4 chamados e contagens 2/1/1; criar um chamado e abrir o detalhe.
2. Alterar a URL para um chamado de Mariana: 404; tentar rota `/admin/dashboard.php`: 403.
3. Login como Roberto: painel mostra 8 chamados com autores; alterar status de um pendente e registrar resposta.
4. Carlos vê o status/resposta atualizados e não consegue editar o chamado em atendimento.
5. Logout; acessar `/dashboard.php` diretamente: redireciona ao login.
6. Inspecionar a tabela `users`: apenas hashes.

---

## 12. Rastreabilidade requisitos → backlog

| Requisito | Itens do backlog | Evidência de aceitação |
|---|---|---|
| RF01 Cadastro | B1, B2 | Usuário criado como funcionário; e-mail único; hash |
| RF02 Autenticação | B3, B4 | Login/logout; redirecionamento por perfil; sessão invalidada |
| RF03 Chamados | B1, B5, B7 | CRUD, campos completos, resposta e autor |
| RF04 Fluxo | B5, B7 | Pendente → em atendimento → resolvido; edição/exclusão restritas |
| RF05 Painel | B6 | Contagens dinâmicas e listas escopadas |
| RS01 Senhas | B1, B2, B3 | `password_hash`/`password_verify`; inspeção do banco |
| RS02 Páginas privadas | B4 | Acesso direto sem sessão bloqueado |
| RS03 Permissões | B4, B7 | 403 em rotas indevidas; matriz de perfis |
| RS04 SQL Injection | B0, B5, B6, B7 | PDO + prepared statements; teste com payload |
| RS05 XSS | B5, B6, B7 | Escape na saída; teste com `<script>` |
| RS06 IDOR | B5, B7 | Consultas escopadas; Carlos × Mariana |
| RS07 CSRF | B2, B3, B5, B7 | Token em todo POST; teste sem token |
| RS08 Sessão | B3 | Regeneração no login; destruição no logout |
| RS09 Validação | B2, B5, B7 | Whitelists e limites no servidor |
| RS10 Escalonamento | B1, B2 | Perfil forçado como funcionário; default do banco |

---

## 13. Próximo passo

Com este planejamento aprovado, a Etapa 2 consiste em:

1. Gerar o script SQL de criação das tabelas com tipos, chaves, índices e restrições justificados.
2. Gerar o seed seguro em PHP com Roberto (admin), Carlos e Mariana (funcionários) e 8 chamados fictícios.
3. Validar a conexão e o login dos três usuários antes de avançar para o cadastro.

Nenhum código de aplicação deve ser escrito antes da aprovação deste escopo.
