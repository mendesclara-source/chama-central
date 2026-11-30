-- ============================================================================
-- CHAMA CENTRAL — Dados iniciais fictícios (Etapa 2 — Inicialização)
-- APENAS dados de demonstração. Nenhuma credencial real neste arquivo.
-- Senha fictícia de todos os usuários de demonstração: senha123
-- (gravada exclusivamente como hash — RS01; nenhuma senha em texto puro)
--
-- Perfis exigidos pelo enunciado:
--   Roberto  → Administrador (criado SOMENTE por este script — RF01)
--   Carlos   → Funcionário   (chamados distintos)
--   Mariana  → Funcionário   (chamados distintos)
-- ============================================================================
USE `chama_central`;

-- Reexecução segura (idempotente): zera apenas os dados de demonstração
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `tickets`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Usuários (hashes bcrypt de "senha123" gerados com password_hash() — RS01)
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `nome`, `email`, `password_hash`, `perfil`) VALUES
  (1, 'Roberto', 'roberto@martech.local', '$2y$10$K7DrOs30ZJHN1YyBg/LzdOUIXpesEcHGj78VEgA1CG2VaJB/.yHgq', 'administrador'),
  (2, 'Carlos',  'carlos@martech.local',  '$2y$10$w9Ruthx4rDmDwhVJE991O.ph7cMl5h8MvHLoxINLpbF636Dc4lKuC', 'funcionario'),
  (3, 'Mariana', 'mariana@martech.local', '$2y$10$jCHlD476mGLDnHi5TWR08eTqk4cbUUxYKWxecaPMdDgoUFh8b3K4K', 'funcionario');

-- ----------------------------------------------------------------------------
-- Chamados de demonstração — Carlos e Mariana possuem chamados DISTINTOS
-- Composto dos exemplos ilustrativos do enunciado + casos extras
-- (pendentes, em atendimento e resolvidos para exercitar o painel — RF05)
-- ----------------------------------------------------------------------------
INSERT INTO `tickets`
  (`id`, `user_id`, `titulo`, `descricao`, `categoria`, `prioridade`, `status`, `resposta`, `created_at`, `updated_at`)
VALUES
  -- ---------------- Chamados do Carlos ----------------
  (1, 2, 'Impressora indisponível',
       'A impressora multifuncional do 2º andar não responde às filas de impressão desde a manhã.',
       'hardware', 'alta', 'pendente', NULL, '2026-11-24 08:40:00', '2026-11-24 08:40:00'),

  (2, 2, 'Falha de conexão com a rede',
       'O computador perde a conexão com a rede a cada poucos minutos, derrubando o acesso à internet.',
       'rede', 'media', 'em_atendimento',
       'Equipe de TI verificando o switch do andar. Troca de cabo programada para hoje à tarde.',
       '2026-11-25 09:15:00', '2026-11-26 10:05:00'),

  (3, 2, 'Instalação de software',
       'Solicito a instalação do pacote de design licenciado na estação de trabalho 12.',
       'software', 'baixa', 'resolvido',
       'Software instalado, licenciado e validado com o usuário.',
       '2026-11-20 14:30:00', '2026-11-21 16:10:00'),

  (4, 2, 'Computador lento',
       'O desktop demora cerca de 10 minutos para iniciar e trava ao abrir planilhas grandes.',
       'hardware', 'media', 'pendente', NULL, '2026-11-27 11:20:00', '2026-11-27 11:20:00'),

  -- ---------------- Chamados da Mariana ----------------
  (5, 3, 'Monitor apresenta ruído',
       'A tela pisca intermitentemente ao ligar o monitor da estação 07.',
       'hardware', 'baixa', 'pendente', NULL, '2026-11-26 13:05:00', '2026-11-26 13:05:00'),

  (6, 3, 'E-mail não sincroniza',
       'O cliente de e-mail para de sincronizar com a conta corporativa após a atualização.',
       'software', 'alta', 'em_atendimento',
       'Perfil de conta recriado; acompanhando estabilidade por 24 horas.',
       '2026-11-25 08:50:00', '2026-11-26 09:30:00'),

  (7, 3, 'Compartilhamento de pasta bloqueado',
       'Não consigo acessar a pasta compartilhada do departamento de marketing.',
       'rede', 'media', 'resolvido',
       'Permissões de grupo corrigidas no servidor de arquivos.',
       '2026-11-19 10:00:00', '2026-11-19 15:45:00'),

  (8, 3, 'Solicitação de acesso ao sistema',
       'Preciso de acesso de leitura ao painel interno de indicadores.',
       'outros', 'baixa', 'pendente', NULL, '2026-11-28 09:00:00', '2026-11-28 09:00:00');
