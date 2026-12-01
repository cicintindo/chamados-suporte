-- ============================================================================
-- Sistema de Chamados de Suporte — Dados iniciais fictícios
--
-- Pré-requisito: executar database/schema.sql antes.
-- Execução:
--   mysql -u root -p chamados_suporte < database/seed.sql
--
-- Segurança:
--   * Os valores de password_hash foram gerados previamente com
--     password_hash('...', PASSWORD_DEFAULT) do PHP (bcrypt, custo 12).
--   * Nenhuma senha em texto puro é armazenada no banco.
--   * As contas e senhas são fictícias e servem apenas para testes locais.
--   * Consulte database/README.md para as credenciais de teste.
--
-- O script é idempotente:
--   * usuários existentes são atualizados pelo e-mail único;
--   * chamados existentes são identificados por (user_id, titulo) e não
--     são duplicados.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';

USE `chamados_suporte`;

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- Usuários
-- Hashes gerados previamente com PHP password_hash(PASSWORD_DEFAULT).
-- As credenciais fictícias de teste estão documentadas em database/README.md.
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`nome`, `email`, `password_hash`, `perfil`)
VALUES (
  'Roberto Almeida',
  'roberto.admin@example.com',
  '$2y$12$CIXUQg7JH2NKMrvfBJGyUOt3UBuiLqAm0EqnhVE6k2h/SNXn7hoDq',
  'administrador'
)
ON DUPLICATE KEY UPDATE
  `nome` = 'Roberto Almeida',
  `password_hash` = '$2y$12$CIXUQg7JH2NKMrvfBJGyUOt3UBuiLqAm0EqnhVE6k2h/SNXn7hoDq',
  `perfil` = 'administrador';

INSERT INTO `users` (`nome`, `email`, `password_hash`, `perfil`)
VALUES (
  'Carlos Pereira',
  'carlos.funcionario@example.com',
  '$2y$12$hrM6BOKDy2WV6syjEBmkK.Rn0aafzrzY6J2Hp/IJYLJtMzkr7olDG',
  'funcionario'
)
ON DUPLICATE KEY UPDATE
  `nome` = 'Carlos Pereira',
  `password_hash` = '$2y$12$hrM6BOKDy2WV6syjEBmkK.Rn0aafzrzY6J2Hp/IJYLJtMzkr7olDG',
  `perfil` = 'funcionario';

INSERT INTO `users` (`nome`, `email`, `password_hash`, `perfil`)
VALUES (
  'Mariana Souza',
  'mariana.funcionaria@example.com',
  '$2y$12$N3eHNSlMa5Woz3Cp5JgQ0.YR01VAwo6oJQ9frRAqoHsK8WYe.yaqC',
  'funcionario'
)
ON DUPLICATE KEY UPDATE
  `nome` = 'Mariana Souza',
  `password_hash` = '$2y$12$N3eHNSlMa5Woz3Cp5JgQ0.YR01VAwo6oJQ9frRAqoHsK8WYe.yaqC',
  `perfil` = 'funcionario';

-- ----------------------------------------------------------------------------
-- Chamados de Carlos
-- Distribuição: 2 pendentes, 1 em atendimento, 1 resolvido.
-- ----------------------------------------------------------------------------
INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Impressora não imprime',
  'A impressora do setor financeiro não responde aos comandos de impressão desde a manhã.',
  'hardware', 'alta', 'pendente', NULL,
  CURRENT_TIMESTAMP - INTERVAL 6 DAY,
  CURRENT_TIMESTAMP - INTERVAL 6 DAY
FROM `users` `u`
WHERE `u`.`email` = 'carlos.funcionario@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Impressora não imprime'
  );

INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Computador lento ao abrir planilhas',
  'O computador da estação 12 demora vários minutos para abrir planilhas grandes.',
  'software', 'media', 'pendente', NULL,
  CURRENT_TIMESTAMP - INTERVAL 5 DAY,
  CURRENT_TIMESTAMP - INTERVAL 5 DAY
FROM `users` `u`
WHERE `u`.`email` = 'carlos.funcionario@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Computador lento ao abrir planilhas'
  );

INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Falha de conexão na sala 2',
  'A rede da sala 2 apresenta quedas intermitentes e perda de pacotes.',
  'rede', 'alta', 'em_atendimento',
  'Chamado em análise pela equipe de infraestrutura. Foi solicitada a verificação do switch da sala.',
  CURRENT_TIMESTAMP - INTERVAL 4 DAY,
  CURRENT_TIMESTAMP - INTERVAL 2 DAY
FROM `users` `u`
WHERE `u`.`email` = 'carlos.funcionario@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Falha de conexão na sala 2'
  );

INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Instalação do pacote Office',
  'Solicito a instalação do pacote de escritório na estação de trabalho.',
  'software', 'baixa', 'resolvido',
  'Pacote instalado e validado com o usuário na estação de trabalho.',
  CURRENT_TIMESTAMP - INTERVAL 3 DAY,
  CURRENT_TIMESTAMP - INTERVAL 1 DAY
FROM `users` `u`
WHERE `u`.`email` = 'carlos.funcionario@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Instalação do pacote Office'
  );

-- ----------------------------------------------------------------------------
-- Chamados de Mariana
-- Distribuição: 1 pendente, 1 em atendimento, 2 resolvidos.
-- ----------------------------------------------------------------------------
INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Monitor não liga',
  'O monitor da recepção não liga e o LED de energia permanece apagado.',
  'hardware', 'alta', 'pendente', NULL,
  CURRENT_TIMESTAMP - INTERVAL 6 DAY,
  CURRENT_TIMESTAMP - INTERVAL 6 DAY
FROM `users` `u`
WHERE `u`.`email` = 'mariana.funcionaria@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Monitor não liga'
  );

INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Erro ao acessar o sistema financeiro',
  'Ao acessar o sistema financeiro, a página exibe erro de autenticação.',
  'software', 'media', 'em_atendimento',
  'Reset de acesso solicitado ao setor responsável. Aguardando confirmação.',
  CURRENT_TIMESTAMP - INTERVAL 4 DAY,
  CURRENT_TIMESTAMP - INTERVAL 2 DAY
FROM `users` `u`
WHERE `u`.`email` = 'mariana.funcionaria@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Erro ao acessar o sistema financeiro'
  );

INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Wi-Fi instável no terceiro andar',
  'A conexão Wi-Fi do terceiro andar oscila durante o expediente.',
  'rede', 'media', 'resolvido',
  'Roteador substituído e sinal validado em todos os pontos do andar.',
  CURRENT_TIMESTAMP - INTERVAL 5 DAY,
  CURRENT_TIMESTAMP - INTERVAL 3 DAY
FROM `users` `u`
WHERE `u`.`email` = 'mariana.funcionaria@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Wi-Fi instável no terceiro andar'
  );

INSERT INTO `tickets`
  (`user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
SELECT
  `u`.`id`,
  'Solicitação de teclado novo',
  'O teclado atual apresenta teclas com defeito e precisa ser substituído.',
  'outros', 'baixa', 'resolvido',
  'Teclado novo entregue e testado na estação da usuária.',
  CURRENT_TIMESTAMP - INTERVAL 2 DAY,
  CURRENT_TIMESTAMP - INTERVAL 1 DAY
FROM `users` `u`
WHERE `u`.`email` = 'mariana.funcionaria@example.com'
  AND NOT EXISTS (
    SELECT 1 FROM `tickets` `t`
    WHERE `t`.`user_id` = `u`.`id`
      AND `t`.`titulo` = 'Solicitação de teclado novo'
  );

COMMIT;

-- ----------------------------------------------------------------------------
-- Conferência rápida (opcional)
-- Execute manualmente no cliente MySQL:
--
-- SELECT u.nome, u.email, u.perfil, COUNT(t.id) AS total
-- FROM users u
-- LEFT JOIN tickets t ON t.user_id = u.id
-- GROUP BY u.id, u.nome, u.email, u.perfil
-- ORDER BY u.id;
--
-- SELECT u.nome, t.status, COUNT(*) AS total
-- FROM tickets t
-- JOIN users u ON u.id = t.user_id
-- GROUP BY u.nome, t.status
-- ORDER BY u.nome, t.status;
-- ----------------------------------------------------------------------------
