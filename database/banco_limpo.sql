-- ==============================================================================
-- SulaClass - Ambiente Virtual de Aprendizagem
-- Script SQL Limpo para Produção (Schema Completo + Conta Administradora)
-- Codificação: UTF-8 (utf8mb4_unicode_ci)
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-03:00";

-- ------------------------------------------------------------------------------
-- 1. TABELA DE USUÁRIOS
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(150) NOT NULL,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `google_id` VARCHAR(100) NULL,
    `senha` VARCHAR(255) NULL,
    `tipo` ENUM('PROFESSOR', 'ALUNO', 'ADMIN') NOT NULL DEFAULT 'ALUNO',
    `matricula` VARCHAR(50) NULL,
    `cpf` VARCHAR(20) NULL,
    `avatar` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_usuarios_tipo` (`tipo`),
    INDEX `idx_usuarios_email` (`email`),
    INDEX `idx_usuarios_cpf` (`cpf`),
    INDEX `idx_usuarios_matricula` (`matricula`),
    INDEX `idx_usuarios_google_id` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. TABELA DE DOCENTES AUTORIZADOS (Identificação automática via Google Sign-In / CSV)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `docentes_autorizados`;
CREATE TABLE `docentes_autorizados` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(150) NOT NULL,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `cpf` VARCHAR(20) NULL,
    `matricula` VARCHAR(50) NULL,
    `departamento` VARCHAR(100) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_docentes_email` (`email`),
    INDEX `idx_docentes_cpf` (`cpf`),
    INDEX `idx_docentes_matricula` (`matricula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. TABELA DE TURMAS (Com campos para integração RNP ConferênciaWeb e SIGAA)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `turmas`;
CREATE TABLE `turmas` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nome` VARCHAR(200) NOT NULL,
    `codigo` VARCHAR(32) NOT NULL UNIQUE,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `descricao` TEXT NULL,
    `sala_fisica` VARCHAR(100) NULL,
    `cor_tema` VARCHAR(30) NOT NULL DEFAULT 'indigo',
    `professor_id` INT UNSIGNED NOT NULL,
    
    -- Integração SIGAA (Importação oficial de turmas e discentes do SIGAA)
    `sigaa_id_turma` INT UNSIGNED NULL COMMENT 'ID oficial da turma no SIGAA PostgreSQL',
    `sigaa_codigo_disciplina` VARCHAR(50) NULL COMMENT 'Código do componente curricular no SIGAA',
    
    -- Automação Robô RNP
    `rnp_status` ENUM('PENDENTE', 'PROVISIONANDO', 'ATIVA', 'ERRO', 'MANUAL') NOT NULL DEFAULT 'PENDENTE',
    `rnp_url` VARCHAR(500) NULL COMMENT 'URL exclusiva da sala no ConferenciaWeb RNP',
    `rnp_moderator_pin` VARCHAR(60) NULL COMMENT 'PIN de moderador capturado pelo robô',
    `rnp_comunidade_id` VARCHAR(150) NULL COMMENT 'Nome/Slug da Comunidade na RNP',
    `rnp_erro_msg` TEXT NULL COMMENT 'Mensagem de erro em caso de falha no robô',
    `tipo_provisionamento` ENUM('AUTOMATICO_FILA', 'ESTOQUE_INSTANTANEO', 'MANUAL') NOT NULL DEFAULT 'AUTOMATICO_FILA',
    
    -- Porteiro Inteligente
    `sala_aberta` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: Fechada para alunos | 1: Aberta pelo docente',
    `sala_aberta_em` DATETIME NULL COMMENT 'Momento em que o docente abriu a sala',
    `rnp_em_aula` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: Aguardando professor iniciar no ConferenciaWeb | 1: Em aula confirmada',
    
    -- Status e Arquivamento (Expurgamento automático em 30 dias para liberação de espaço)
    `status` ENUM('ATIVA', 'ARQUIVADA') NOT NULL DEFAULT 'ATIVA' COMMENT 'Status da turma no AVA',
    `arquivada_em` DATETIME NULL COMMENT 'Data de arquivamento para cálculo dos 30 dias de expurgo',

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`professor_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_turmas_professor` (`professor_id`),
    INDEX `idx_turmas_sigaa_id` (`sigaa_id_turma`),
    INDEX `idx_turmas_rnp_status` (`rnp_status`),
    INDEX `idx_turmas_sala_aberta` (`sala_aberta`),
    INDEX `idx_turmas_status` (`status`),
    INDEX `idx_turmas_arquivada_em` (`arquivada_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. TABELA DE CO-DOCÊNCIA (Múltiplos Professores por Turma)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `turmas_professores`;
CREATE TABLE `turmas_professores` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `professor_id` INT UNSIGNED NOT NULL,
    `papel` ENUM('TITULAR','CO_DOCENTE') NOT NULL DEFAULT 'CO_DOCENTE',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_turma_prof` (`turma_id`, `professor_id`),
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`professor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_tp_prof` (`professor_id`),
    INDEX `idx_tp_turma` (`turma_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. ESTOQUE DE SALAS PRÉ-CRIADAS RNP (Alocação Instantânea em 0s)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `rnp_salas_estoque`;
CREATE TABLE `rnp_salas_estoque` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `comunidade_nome` VARCHAR(200) NOT NULL,
    `comunidade_slug` VARCHAR(150) NOT NULL UNIQUE,
    `rnp_url` VARCHAR(500) NOT NULL,
    `rnp_moderator_pin` VARCHAR(60) NOT NULL,
    `status` ENUM('DISPONIVEL', 'ALOCADA', 'DESCARTADA') NOT NULL DEFAULT 'DISPONIVEL',
    `turma_id` INT UNSIGNED NULL,
    `alocada_em` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_estoque_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. FILA DE PROVISIONAMENTO ASSÍNCRONO DA RNP (Orquestração do Robô)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `fila_provisionamento_rnp`;
CREATE TABLE `fila_provisionamento_rnp` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `status` ENUM('AGUARDANDO', 'PROCESSANDO', 'CONCLUIDO', 'FALHA') NOT NULL DEFAULT 'AGUARDANDO',
    `tentativas` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_tentativas` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `payload_dados` JSON NULL,
    `log_execucao` MEDIUMTEXT NULL,
    `iniciado_em` DATETIME NULL,
    `concluido_em` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_fila_status` (`status`),
    INDEX `idx_fila_turma` (`turma_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. MATRÍCULAS DOS DISCENTES NAS TURMAS
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `matriculas`;
CREATE TABLE `matriculas` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `aluno_id` INT UNSIGNED NOT NULL,
    `papel` ENUM('ALUNO', 'MONITOR') NOT NULL DEFAULT 'ALUNO',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_turma_aluno` (`turma_id`, `aluno_id`),
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`aluno_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_matriculas_aluno` (`aluno_id`),
    INDEX `idx_matriculas_turma` (`turma_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. TÓPICOS / MÓDULOS DE APRENDIZAGEM DA TURMA
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `topicos`;
CREATE TABLE `topicos` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `nome` VARCHAR(255) NOT NULL,
    `ordem` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_topicos_turma` (`turma_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. ATIVIDADES, MATERIAIS E PERGUNTAS DA TURMA
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `atividades`;
CREATE TABLE `atividades` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `tipo` ENUM('ATIVIDADE', 'MATERIAL', 'PERGUNTA') NOT NULL DEFAULT 'ATIVIDADE',
    `topico_id` INT UNSIGNED NULL,
    `titulo` VARCHAR(255) NOT NULL,
    `descricao` TEXT NULL,
    `pontos` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    `data_entrega` DATETIME NULL,
    `bloquear_apos_prazo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: Permite envio com atraso | 1: Bloqueia envio apos a data limite',
    `arquivo_url` VARCHAR(500) NULL,
    `arquivo_nome` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`topico_id`) REFERENCES `topicos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_atividades_turma` (`turma_id`),
    INDEX `idx_atividades_tipo` (`tipo`),
    INDEX `idx_atividades_topico` (`topico_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 10. ANEXOS MÚLTIPLOS E LINKS DE ATIVIDADES E MATERIAIS
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `atividade_anexos`;
CREATE TABLE `atividade_anexos` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `atividade_id` INT UNSIGNED NOT NULL,
    `arquivo_url` VARCHAR(500) NOT NULL,
    `arquivo_nome` VARCHAR(255) NOT NULL,
    `tipo` VARCHAR(50) NOT NULL DEFAULT 'ARQUIVO',
    `tamanho_bytes` INT UNSIGNED NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`atividade_id`) REFERENCES `atividades` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_ativ_anexos` (`atividade_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 11. ENTREGAS DE ATIVIDADES PELOS DISCENTES
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `atividades_entregas`;
CREATE TABLE `atividades_entregas` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `atividade_id` INT UNSIGNED NOT NULL,
    `aluno_id` INT UNSIGNED NOT NULL,
    `status` ENUM('PENDENTE', 'ANEXADO_NAO_ENVIADO', 'ENTREGUE', 'DEVOLVIDO') NOT NULL DEFAULT 'PENDENTE',
    `arquivo_url` VARCHAR(500) NULL,
    `arquivo_nome` VARCHAR(255) NULL,
    `comentario_aluno` TEXT NULL,
    `nota` DECIMAL(5,2) NULL,
    `feedback_professor` TEXT NULL,
    `data_anexo` DATETIME NULL,
    `data_envio` DATETIME NULL,
    `data_avaliacao` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_atividade_aluno` (`atividade_id`, `aluno_id`),
    FOREIGN KEY (`atividade_id`) REFERENCES `atividades` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`aluno_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_entrega_status` (`status`),
    INDEX `idx_entrega_atividade` (`atividade_id`),
    INDEX `idx_entrega_aluno` (`aluno_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 12. ANEXOS MÚLTIPLOS E LINKS DE ENTREGAS DOS DISCENTES
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `atividade_entrega_anexos`;
CREATE TABLE `atividade_entrega_anexos` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `entrega_id` INT UNSIGNED NOT NULL,
    `arquivo_url` VARCHAR(500) NOT NULL,
    `arquivo_nome` VARCHAR(255) NOT NULL,
    `tipo` VARCHAR(50) NOT NULL DEFAULT 'ARQUIVO',
    `tamanho_bytes` INT UNSIGNED NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`entrega_id`) REFERENCES `atividades_entregas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_entrega_anexos` (`entrega_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 13. CHAT / COMENTÁRIOS PARTICULARES NA ENTREGA (Aluno <-> Professor)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `atividade_entrega_comentarios`;
CREATE TABLE `atividade_entrega_comentarios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `entrega_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `mensagem` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`entrega_id`) REFERENCES `atividades_entregas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_coment_entrega` (`entrega_id`),
    INDEX `idx_coment_user` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 14. MURAL DE POSTAGENS DA TURMA (Avisos e Comunicados)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `mural_postagens`;
CREATE TABLE `mural_postagens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `titulo` VARCHAR(255) NULL,
    `conteudo` TEXT NOT NULL,
    `tipo` ENUM('AVISO', 'MATERIAL', 'LINK_AULA', 'DISCUSSAO') NOT NULL DEFAULT 'AVISO',
    `anexo_url` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_mural_turma` (`turma_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 15. COMENTÁRIOS PÚBLICOS NO MURAL DA TURMA
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `mural_comentarios`;
CREATE TABLE `mural_comentarios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `postagem_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `conteudo` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`postagem_id`) REFERENCES `mural_postagens` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_mural_comentarios_post` (`postagem_id`),
    INDEX `idx_mural_comentarios_user` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 16. COMENTÁRIOS PÚBLICOS DA TURMA EM ATIVIDADES
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `atividade_comentarios`;
CREATE TABLE `atividade_comentarios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `atividade_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `conteudo` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`atividade_id`) REFERENCES `atividades` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_atividade_comentarios_ativ` (`atividade_id`),
    INDEX `idx_atividade_comentarios_user` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 17. FREQUÊNCIA AUTOMÁTICA DE AULAS (Alimentada pelo Porteiro Inteligente)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `frequencia_aulas`;
CREATE TABLE `frequencia_aulas` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `aluno_id` INT UNSIGNED NOT NULL,
    `data_aula` DATE NOT NULL COMMENT 'Data do dia da aula',
    `hora_entrada` DATETIME NOT NULL COMMENT 'Hora do primeiro clique no Porteiro',
    `ip_origem` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_frequencia_dia` (`turma_id`, `aluno_id`, `data_aula`),
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`aluno_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_frequencia_turma_data` (`turma_id`, `data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 18. HISTÓRICO DE NOTIFICAÇÕES POR E-MAIL (SMTP UEMASUL)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `notificacoes_email`;
CREATE TABLE `notificacoes_email` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `usuario_id` INT UNSIGNED NULL COMMENT 'ID do discente destinatário',
    `destinatario_nome` VARCHAR(150) NOT NULL,
    `destinatario_email` VARCHAR(191) NOT NULL,
    `tipo` VARCHAR(50) NOT NULL,
    `titulo` VARCHAR(255) NOT NULL,
    `conteudo_resumo` TEXT NULL,
    `status` VARCHAR(30) NOT NULL DEFAULT 'ENVIADO',
    `erro_msg` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_notif_turma` (`turma_id`),
    INDEX `idx_notif_email` (`destinatario_email`),
    INDEX `idx_notif_tipo` (`tipo`),
    INDEX `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 19. TABELA DE GRAVAÇÕES DE AULAS (ConferênciaWeb RNP e Eduplay)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `turma_gravacoes`;
CREATE TABLE `turma_gravacoes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `turma_id` INT UNSIGNED NOT NULL,
    `titulo` VARCHAR(255) NOT NULL,
    `descricao` TEXT NULL,
    `data_aula` DATE NOT NULL,
    `horario_inicio` TIME NULL,
    `horario_fim` TIME NULL,
    `duracao_minutos` INT UNSIGNED NULL,
    `origem` ENUM('CONFERENCIAWEB', 'EDUPLAY', 'MANUAL') NOT NULL DEFAULT 'CONFERENCIAWEB',
    `url_conferenciaweb` VARCHAR(500) NULL COMMENT 'Link do player no ConferênciaWeb RNP',
    `url_eduplay` VARCHAR(500) NULL COMMENT 'Link ou código do vídeo no Eduplay RNP',
    `url_download` TEXT NULL COMMENT 'Link direto do arquivo MP4 para download (endpoint JWT da RNP pode exceder 500 chars)',
    `rnp_recording_id` VARCHAR(150) NULL COMMENT 'ID único da gravação no ConferênciaWeb / BBB',
    `status` ENUM('PROCESSANDO', 'DISPONIVEL', 'ERRO') NOT NULL DEFAULT 'DISPONIVEL',
    `visivel_alunos` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = visível para alunos | 0 = apenas docentes',
    `compartilhada_mural` TINYINT(1) NOT NULL DEFAULT 0,
    `excluida_em` DATETIME NULL DEFAULT NULL COMMENT 'Exclusão lógica: gravação da RNP removida pelo docente (não é recriada na sincronização)',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_gravacoes_turma_data` (`turma_id`, `data_aula`),
    INDEX `idx_gravacoes_rnp_id` (`rnp_recording_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 20. TABELA DE CONFIGURAÇÕES DO SISTEMA (Trava de acesso externo, flags)
-- ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `configuracoes_sistema`;
CREATE TABLE `configuracoes_sistema` (
    `chave` VARCHAR(64) PRIMARY KEY,
    `valor` TEXT NOT NULL,
    `descricao` VARCHAR(255) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insere o estado padrão das travas do sistema (0 = Bloqueado/Restrito)
INSERT INTO `configuracoes_sistema` (`chave`, `valor`, `descricao`) VALUES
('permitir_novos_externos', '0', 'Permitir novos logins com e-mails fora do domínio @uemasul.edu.br'),
('permitir_todos_criar_turmas', '0', 'Permitir que todos os usuários (incluindo alunos) criem turmas')
ON DUPLICATE KEY UPDATE `chave` = `chave`;

-- ------------------------------------------------------------------------------
-- DADOS INICIAIS OFICIAIS (CONTA DO ADMINISTRADOR INSTITUCIONAL)
-- ------------------------------------------------------------------------------
-- Cria o perfil de Administrador Global oficial e vincula a conta noreplay.sda@uemasul.edu.br (sem matrícula e sem centro)
INSERT INTO `usuarios` (`id`, `nome`, `email`, `senha`, `tipo`, `matricula`, `avatar`) VALUES
(1, 'Administrador (SulaClass)', 'noreplay.sda@uemasul.edu.br', NULL, 'ADMIN', NULL, 'https://ui-avatars.com/api/?name=Administrador+SulaClass&background=047857&color=fff')
ON DUPLICATE KEY UPDATE `tipo` = 'ADMIN', `matricula` = NULL;

-- Insere também em docentes_autorizados para que, ao fazer o login com Google, receba acesso total imediato
INSERT INTO `docentes_autorizados` (`id`, `nome`, `email`, `matricula`, `departamento`) VALUES
(1, 'Administrador (SulaClass)', 'noreplay.sda@uemasul.edu.br', NULL, NULL)
ON DUPLICATE KEY UPDATE `matricula` = NULL, `departamento` = NULL;

SET FOREIGN_KEY_CHECKS = 1;

