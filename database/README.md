# Banco de dados — Sistema de Chamados de Suporte

Estrutura relacional e dados iniciais fictícios do MVP de chamados.

## Arquivos

| Arquivo | Finalidade |
|---|---|
| `schema.sql` | Cria o banco `chamados_suporte`, as tabelas `users` e `tickets`, chaves, índices, restrições e comentários. |
| `seed.sql` | Insere os usuários e chamados de teste usando hashes bcrypt pré-calculados. Idempotente. |
| `seed.php` | Alternativa recomendada para desenvolvimento: gera os hashes em tempo de execução com `password_hash()` e executa o mesmo seed de forma transacional. |
| `README.md` | Este documento. |

## Requisitos

- MySQL 8.0+ ou MariaDB 10.4+.
- Cliente `mysql`, MySQL Workbench ou phpMyAdmin.
- Para `seed.php`: PHP 8.1+ com a extensão `pdo_mysql`.
- O usuário do banco precisa de permissão para criar o banco e as tabelas. Em produção, use um usuário dedicado com o mínimo de privilégios.

## Ordem de execução

### Opção A — SQL puro

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p chamados_suporte < database/seed.sql
```

No MySQL Workbench ou phpMyAdmin, abra e execute primeiro `schema.sql` e depois `seed.sql`.

### Opção B — Schema SQL + seed PHP (recomendada)

```bash
mysql -u root -p < database/schema.sql
php database/seed.php
```

O `seed.php` lê as seguintes variáveis de ambiente, todas opcionais:

| Variável | Padrão |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `chamados_suporte` |
| `DB_USER` | `root` |
| `DB_PASS` | vazio |
| `SEED_ADMIN_PASSWORD` | `Admin@123` |
| `SEED_CARLOS_PASSWORD` | `Carlos@123` |
| `SEED_MARIANA_PASSWORD` | `Mariana@123` |

Exemplo no PowerShell:

```powershell
$env:DB_PORT = "3306"
$env:DB_PASS = "sua_senha_local"
php database/seed.php
```

Exemplo no Linux/macOS:

```bash
DB_USER=root DB_PASS=senha_local php database/seed.php
```

## Contas de teste

| Nome | E-mail | Perfil | Senha fictícia |
|---|---|---|---|
| Roberto Almeida | `roberto.admin@example.com` | Administrador | `Admin@123` |
| Carlos Pereira | `carlos.funcionario@example.com` | Funcionário | `Carlos@123` |
| Mariana Souza | `mariana.funcionaria@example.com` | Funcionária | `Mariana@123` |

> **Atenção:** essas credenciais são fictícias e existem apenas para demonstração local. Não reutilize essas senhas em produção. O seed não deve ser executado em ambiente real.

## O que o seed cria

- **3 usuários:** 1 administrador e 2 funcionários.
- **8 chamados:** 4 de Carlos e 4 de Mariana, com categorias, prioridades e status variados.
- **Distribuição planejada:**

| Usuário | Pendentes | Em atendimento | Resolvidos | Total |
|---|---:|---:|---:|---:|
| Carlos | 2 | 1 | 1 | 4 |
| Mariana | 1 | 1 | 2 | 4 |
| **Total (visão admin)** | **3** | **2** | **3** | **8** |

Essa diferença de contagens permite validar, já na primeira execução, se o painel está respeitando o escopo de cada perfil.

## Decisões de segurança da inicialização

- **Senhas somente como hash:** o `seed.sql` contém hashes bcrypt gerados previamente com `password_hash(..., PASSWORD_DEFAULT)` (custo 12). O `seed.php` gera um novo hash a cada execução. Nenhuma senha em texto puro é gravada no banco.
- **Nenhuma credencial real:** os e-mails usam o domínio reservado `example.com` e as senhas são de teste.
- **Idempotência:** os usuários são atualizados pelo e-mail único; os chamados são identificados por `(user_id, titulo)` e não são duplicados. O `seed.php` também é transacional.
- **Integridade no banco:** `NOT NULL`, `UNIQUE`, `FOREIGN KEY`, `ENUM`, `DEFAULT` e `CHECK` de comprimento reforçam as regras da aplicação.
- **Compatibilidade:** os `CHECK` constraints são aplicados no MySQL 8.0.16+ e no MariaDB 10.2+. Em versões antigas, podem ser ignorados; a validação obrigatória continua no servidor PHP.
- **Configuração fora do código:** o seed PHP usa variáveis de ambiente. O projeto da aplicação deve manter `config.php` fora do Git (ver `PLANEJAMENTO.md`).

### Por que existe `seed.sql` e `seed.php`?

O MySQL não possui a função `password_hash()` do PHP. Para oferecer um seed executável apenas com SQL, os hashes foram gerados antecipadamente com PHP e embutidos no `seed.sql`. O `seed.php` é a opção preferida no desenvolvimento porque gera os hashes em tempo de execução e permite trocar as senhas por variáveis de ambiente sem editar o arquivo. Os dois caminhos produzem o mesmo conjunto de dados.

## Verificação após a execução

```sql
USE chamados_suporte;

SELECT id, nome, email, perfil FROM users ORDER BY id;

SELECT u.nome, t.status, COUNT(*) AS total
FROM tickets t
JOIN users u ON u.id = t.user_id
GROUP BY u.nome, t.status
ORDER BY u.nome, t.status;

SELECT COUNT(*) AS total_chamados FROM tickets;

-- Deve exibir apenas hashes, nunca senhas em texto puro.
SELECT email, LEFT(password_hash, 7) AS prefixo_hash FROM users;
```

Resultado esperado para o último comando: prefixos `$2y$12$` (bcrypt). O prefixo pode variar se o `seed.php` for executado com outro algoritmo padrão do PHP; o importante é que seja um hash.

## Recriar o banco do zero

> **Cuidado:** os comandos abaixo apagam todos os dados do banco de desenvolvimento.

```sql
DROP DATABASE IF EXISTS chamados_suporte;
```

Depois execute novamente `schema.sql` e o seed escolhido.

## Solução de problemas

| Sintoma | Verificação |
|---|---|
| `Access denied` | Confira `DB_USER`/`DB_PASS` ou as credenciais do cliente MySQL. |
| `Unknown database` | Execute `schema.sql` antes do seed ou confira `DB_NAME`. |
| `Table doesn't exist` | O `schema.sql` não foi executado no banco correto. |
| Acentos corrompidos | Garanta `utf8mb4` no banco, no DSN e no cliente; os scripts já executam `SET NAMES utf8mb4`. |
| `CHECK constraint failed` | Os dados não respeitam os limites de 3–120 (nome), 5–150 (título), 10–5.000 (descrição) ou 5.000 (resposta). |
| Login não funciona com as senhas de teste | Execute novamente `seed.php` (ou `seed.sql`) e confirme o e-mail exato. |
