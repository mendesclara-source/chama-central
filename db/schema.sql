-- ============================================================================
-- CHAMA CENTRAL — Script de criação do banco de dados (Etapa 2 — Modelagem)
-- Empresa: MarTech | Atividade Final — Desenvolvimento Full Stack 2026-2
-- Relação: 1 usuário (users) : N chamados (tickets)
-- Cada tipo/restrição está justificado em comentário (exigência da seção 5).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `chama_central`
  DEFAULT CHARACTER SET utf8mb4        -- 4 bytes por caractere: acentuação e "ç" corretos (ção, médico)
  DEFAULT COLLATE utf8mb4_unicode_ci; -- comparação correta e sensível a acentos em português
USE `chama_central`;

-- ----------------------------------------------------------------------------
-- TABELA users — usuários do sistema
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,           -- Chave primária numérica autoincremental (não expõe sequência real de cadastro)
  `nome`          VARCHAR(100) NOT NULL,                          -- Nome do funcionário: texto curto de pessoa; 100 é folgado e limita o tamanho no formulário
  `email`         VARCHAR(150) NOT NULL,                          -- Identificador de login (RF01): 150 cobre endereços reais (limite RFC 5321 é 254)
  `password_hash` VARCHAR(255) NOT NULL,                          -- RS01: armazena APENAS o hash de password_hash(); 255 comporta bcrypt/argon2 sem truncar
  `perfil`        ENUM('funcionario','administrador')
                  NOT NULL DEFAULT 'funcionario',                 -- Lista fechada de perfis (RF01/RS10); DEFAULT 'funcionario' ⇒ todo cadastro público nasce funcionário
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,   -- Data de cadastro, preenchida automaticamente pelo banco
  PRIMARY KEY (`id`),                                            -- Integridade de entidade: cada usuário tem identificador único
  UNIQUE KEY `uq_users_email` (`email`)                           -- RF01: e-mail único — garantido também no nível do banco, não só no PHP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;                          -- InnoDB: exige motor com chaves estrangeiras e transações

-- ----------------------------------------------------------------------------
-- TABELA tickets — chamados de suporte
-- ----------------------------------------------------------------------------
CREATE TABLE `tickets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,              -- Chave primária do chamado (usada nas URLs — ver RS06/IDOR)
  `user_id`    INT UNSIGNED NOT NULL,                             -- RF03: identificação do usuário responsável pela abertura
  `titulo`     VARCHAR(150) NOT NULL,                             -- RF03: título curto do problema; 150 casa com o limite do formulário
  `descricao`  TEXT NOT NULL,                                     -- RF03: descrição pode ser longa (TEXT guarda até 65.535 bytes)
  `categoria`  ENUM('hardware','software','rede','outros')
               NOT NULL,                                          -- RF03: lista fechada de categorias — valor fora da lista é rejeitado pelo banco
  `prioridade` ENUM('baixa','media','alta')
               NOT NULL,                                          -- RF03: lista fechada de prioridades
  `status`     ENUM('pendente','em_atendimento','resolvido')
               NOT NULL DEFAULT 'pendente',                       -- RF04: todo chamado NASCE 'pendente'; fluxo é: pendente → em_atendimento → resolvido
  `resposta`   TEXT NULL DEFAULT NULL,                            -- RF03: resposta do administrador; permanece NULL até o atendimento
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,      -- RF03: data de abertura, automática
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,                       -- Registra a última alteração (status/resposta) automaticamente
  PRIMARY KEY (`id`),
  KEY `idx_tickets_user_id` (`user_id`),                          -- Índice na coluna da FK: acelera a listagem "chamados do usuário" (mais consultada)
  CONSTRAINT `fk_tickets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT                                            -- Regra aprovada pelo aluno: impede excluir usuário que possui chamados (preserva histórico/auditoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
