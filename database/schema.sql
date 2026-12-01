-- ============================================================================
-- Sistema de Chamados de Suporte — Estrutura do banco de dados
-- Compatível com MySQL 8.0+ e MariaDB 10.4+
--
-- Execução:
--   mysql -u root -p < database/schema.sql
--
-- Observações:
--   * O script cria o banco e as tabelas caso ainda não existam.
--   * Para recriar do zero, remova o banco antes de executar novamente.
--   * Os dados iniciais ficam em database/seed.sql ou database/seed.php.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';

CREATE DATABASE IF NOT EXISTS `chamados_suporte`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `chamados_suporte`;

-- ----------------------------------------------------------------------------
-- Tabela: users
-- Armazena os usuários e o perfil de acesso.
-- O cadastro público cria sempre 'funcionario'; o administrador é criado
-- pelo script de inicialização.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome`          VARCHAR(120) NOT NULL,
  `email`         VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `perfil`        ENUM('funcionario', 'administrador') NOT NULL DEFAULT 'funcionario',
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),

  CONSTRAINT `chk_users_nome_len`
    CHECK (CHAR_LENGTH(`nome`) BETWEEN 3 AND 120)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuários do sistema de chamados';

-- ----------------------------------------------------------------------------
-- Tabela: tickets
-- Cada chamado pertence a um único usuário (relação 1:N).
-- O status nasce 'pendente' e só o administrador pode avançá-lo.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tickets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `titulo`     VARCHAR(150) NOT NULL,
  `descricao`  TEXT NOT NULL,
  `categoria`  ENUM('hardware', 'software', 'rede', 'outros') NOT NULL,
  `prioridade` ENUM('baixa', 'media', 'alta') NOT NULL DEFAULT 'media',
  `status`     ENUM('pendente', 'em_atendimento', 'resolvido') NOT NULL DEFAULT 'pendente',
  `resposta`   TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  KEY `idx_tickets_user_id` (`user_id`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_user_status` (`user_id`, `status`),

  CONSTRAINT `fk_tickets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE,

  CONSTRAINT `chk_tickets_titulo_len`
    CHECK (CHAR_LENGTH(`titulo`) BETWEEN 5 AND 150),
  CONSTRAINT `chk_tickets_descricao_len`
    CHECK (CHAR_LENGTH(`descricao`) BETWEEN 10 AND 5000),
  CONSTRAINT `chk_tickets_resposta_len`
    CHECK (`resposta` IS NULL OR CHAR_LENGTH(`resposta`) <= 5000)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Chamados de suporte técnico';

-- ----------------------------------------------------------------------------
-- Fim da estrutura
-- ----------------------------------------------------------------------------
