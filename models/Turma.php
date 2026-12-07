<?php
/**
 * ==============================================================================
 * Model: Turma
 * Responsável pela persistência e ciclo de vida da Turma e da Sala RNP
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';

class Turma {

    private static bool $tabelaVerificada = false;

    /**
     * Garante a existência da tabela de múltiplos docentes (co-docência) e colunas de status de arquivamento
     */
    public static function garantirTabela(): void {
        if (self::$tabelaVerificada) return;
        try {
            $db = Database::getConnection();
            $db->exec("
                CREATE TABLE IF NOT EXISTS `turmas_professores` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `turma_id` INT UNSIGNED NOT NULL,
                    `professor_id` INT UNSIGNED NOT NULL,
                    `papel` ENUM('TITULAR','CO_DOCENTE') NOT NULL DEFAULT 'CO_DOCENTE',
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `unique_turma_prof` (`turma_id`, `professor_id`),
                    INDEX `idx_tp_prof` (`professor_id`),
                    INDEX `idx_tp_turma` (`turma_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            self::garantirColunasStatus();
            self::$tabelaVerificada = true;
        } catch (Exception $e) {
            // Continua
        }
    }

    /**
     * Garante a presença das colunas 'status' e 'arquivada_em' na tabela turmas
     */
    public static function garantirColunasStatus(): void {
        try {
            $db = Database::getConnection();
            $colunas = [];
            $stmt = $db->query("DESCRIBE `turmas`");
            while ($c = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $colunas[] = $c['Field'];
            }
            if (!in_array('status', $colunas)) {
                $db->exec("ALTER TABLE `turmas` ADD COLUMN `status` ENUM('ATIVA', 'ARQUIVADA') NOT NULL DEFAULT 'ATIVA' AFTER `professor_id`, ADD INDEX `idx_turmas_status` (`status`)");
            }
            if (!in_array('arquivada_em', $colunas)) {
                $db->exec("ALTER TABLE `turmas` ADD COLUMN `arquivada_em` DATETIME NULL AFTER `status`, ADD INDEX `idx_turmas_arquivada_em` (`arquivada_em`)");
            }
            // Substituir códigos legados com prefixo "uema" ou hífens por códigos aleatórios limpos (sem hífen)
            $stmtUema = $db->query("SELECT id, codigo FROM `turmas` WHERE UPPER(`codigo`) LIKE 'UEMA%' OR `codigo` LIKE '%-%'");
            if ($stmtUema) {
                while ($row = $stmtUema->fetch(PDO::FETCH_ASSOC)) {
                    $novoCod = self::gerarCodigoAleatorio(6);
                    $db->prepare("UPDATE `turmas` SET `codigo` = ? WHERE `id` = ?")->execute([$novoCod, $row['id']]);
                }
            }
            // Atualizar PIN do moderador antigo (UEMA-123456 -> uemas12345)
            $stmtPin = $db->query("SELECT id, rnp_moderator_pin FROM `turmas` WHERE `rnp_moderator_pin` LIKE 'UEMA-%' OR `rnp_moderator_pin` LIKE 'MOD-%'");
            if ($stmtPin) {
                while ($row = $stmtPin->fetch(PDO::FETCH_ASSOC)) {
                    $novoPin = 'uemas' . random_int(10000, 99999);
                    $db->prepare("UPDATE `turmas` SET `rnp_moderator_pin` = ? WHERE `id` = ?")->execute([$novoPin, $row['id']]);
                }
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Verifica se o usuário é docente desta turma (Titular, Co-docente ou Administrador)
     */
    public static function isDocenteDaTurma(int $turmaId, int $usuarioId, string $tipo = 'PROFESSOR'): bool {
        if ($usuarioId <= 0 || $turmaId <= 0) return false;
        if ($tipo === 'ADMIN') return true;

        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Docente titular
        $stmt = $db->prepare("SELECT professor_id FROM `turmas` WHERE id = ? LIMIT 1");
        $stmt->execute([$turmaId]);
        $titularId = (int)$stmt->fetchColumn();
        if ($titularId === $usuarioId) return true;

        // 2. Co-docente em turmas_professores
        $stmtCo = $db->prepare("SELECT 1 FROM `turmas_professores` WHERE turma_id = ? AND professor_id = ? LIMIT 1");
        $stmtCo->execute([$turmaId, $usuarioId]);
        return (bool)$stmtCo->fetchColumn();
    }

    /**
     * Verifica se o usuário é docente (titular ou co-docente) de ao menos uma turma ativa
     */
    public static function isDocenteDeAlgumaTurma(int $usuarioId): bool {
        if ($usuarioId <= 0) return false;
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT 1 FROM turmas WHERE professor_id = ? AND (status = 'ATIVA' OR status IS NULL)
            UNION
            SELECT 1 FROM turmas_professores tp 
            JOIN turmas t ON t.id = tp.turma_id
            WHERE tp.professor_id = ? AND (t.status = 'ATIVA' OR t.status IS NULL)
            LIMIT 1
        ");
        $stmt->execute([$usuarioId, $usuarioId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Verifica se o usuário é o titular/criador da turma ou ADMIN
     */
    public static function isTitular(int $turmaId, int $usuarioId): bool {
        if ($usuarioId <= 0 || $turmaId <= 0) return false;
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT professor_id FROM `turmas` WHERE id = ? LIMIT 1");
        $stmt->execute([$turmaId]);
        $titularId = (int)$stmt->fetchColumn();
        return ($titularId === $usuarioId);
    }

    /**
     * Verifica se o usuário está matriculado como aluno na turma
     */
    public static function isAlunoMatriculado(int $turmaId, int $usuarioId): bool {
        if ($usuarioId <= 0 || $turmaId <= 0) return false;
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT 1 FROM `matriculas` WHERE turma_id = ? AND aluno_id = ? LIMIT 1");
        $stmt->execute([$turmaId, $usuarioId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Listar todos os docentes da turma (Titular e Co-docentes)
     */
    public static function listarDocentes(int $turmaId): array {
        self::garantirTabela();
        $db = Database::getConnection();

        $turma = self::buscarPorId($turmaId);
        if (!$turma) return [];

        $docentes = [];

        // 1. Docente Titular
        $stmtTit = $db->prepare("
            SELECT u.id, u.nome, u.email, u.matricula, u.avatar, d.departamento,
                   'TITULAR' as papel, 1 as eh_titular
            FROM `usuarios` u
            LEFT JOIN `docentes_autorizados` d ON LOWER(d.email) = LOWER(u.email)
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmtTit->execute([(int)$turma['professor_id']]);
        $tit = $stmtTit->fetch();
        if ($tit) {
            $docentes[] = $tit;
        }

        // 2. Co-docentes adicionais
        $stmtCo = $db->prepare("
            SELECT u.id, u.nome, u.email, u.matricula, u.avatar, d.departamento,
                   tp.papel, 0 as eh_titular, tp.created_at as vinculado_em
            FROM `turmas_professores` tp
            JOIN `usuarios` u ON u.id = tp.professor_id
            LEFT JOIN `docentes_autorizados` d ON LOWER(d.email) = LOWER(u.email)
            WHERE tp.turma_id = ? AND tp.professor_id != ?
            ORDER BY u.nome ASC
        ");
        $stmtCo->execute([$turmaId, (int)$turma['professor_id']]);
        $coDocs = $stmtCo->fetchAll();

        return array_merge($docentes, $coDocs);
    }

    /**
     * Listar docentes disponíveis no sistema para serem convidados como co-docentes
     */
    public static function listarDocentesParaCoDocencia(int $turmaId): array {
        self::garantirTabela();
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT u.id, u.nome, u.email, u.matricula, d.departamento
            FROM `usuarios` u
            LEFT JOIN `docentes_autorizados` d ON LOWER(d.email) = LOWER(u.email)
            WHERE (u.tipo IN ('PROFESSOR', 'ADMIN') OR d.id IS NOT NULL)
              AND u.id NOT IN (
                  SELECT professor_id FROM `turmas` WHERE id = ?
                  UNION
                  SELECT professor_id FROM `turmas_professores` WHERE turma_id = ?
              )
            ORDER BY u.nome ASC
        ");
        $stmt->execute([$turmaId, $turmaId]);
        return $stmt->fetchAll();
    }

    /**
     * Adicionar um docente (co-docente) à turma
     */
    public static function adicionarDocente(int $turmaId, int $professorId, string $papel = 'CO_DOCENTE'): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $turma = self::buscarPorId($turmaId);
        if (!$turma) {
            throw new Exception("Turma não encontrada.");
        }

        if ((int)$turma['professor_id'] === $professorId) {
            throw new Exception("Este professor já é o docente titular da turma.");
        }

        // Buscar usuário convidado para co-docência
        $stmtU = $db->prepare("SELECT id, tipo, email, nome FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtU->execute([$professorId]);
        $user = $stmtU->fetch();
        if (!$user) {
            throw new Exception("Usuário não encontrado.");
        }

        // Mantém o perfil original do usuário (se for ALUNO/Monitor, continua ALUNO no sistema geral,
        // não podendo criar turmas próprias, mas tendo poderes de co-docente exclusivamente nesta disciplina).

        // Se o docente/monitor estava matriculado como aluno na turma, remove da matrícula para não duplicar
        $db->prepare("DELETE FROM `matriculas` WHERE turma_id = ? AND aluno_id = ?")->execute([$turmaId, $professorId]);

        // Inserir na tabela de turmas_professores
        $stmtIns = $db->prepare("
            INSERT INTO `turmas_professores` (turma_id, professor_id, papel)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE papel = VALUES(papel)
        ");
        return $stmtIns->execute([$turmaId, $professorId, $papel]);
    }

    /**
     * Remover um co-docente da turma
     */
    public static function removerDocente(int $turmaId, int $professorId): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $turma = self::buscarPorId($turmaId);
        if ($turma && (int)$turma['professor_id'] === $professorId) {
            throw new Exception("O docente titular não pode ser removido da turma.");
        }

        $stmt = $db->prepare("DELETE FROM `turmas_professores` WHERE turma_id = ? AND professor_id = ?");
        return $stmt->execute([$turmaId, $professorId]);
    }

    /**
     * Buscar turma por ID
     */
    public static function buscarPorId(int $id): ?array {
        self::limparSalasExpiradas();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.*, u.nome AS professor_nome, u.email AS professor_email, u.avatar AS professor_avatar
            FROM turmas t
            JOIN usuarios u ON u.id = t.professor_id
            WHERE t.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Gera um código de turma 100% aleatório, limpo e sem hífen (estilo Google Classroom)
     * Sem nenhum prefixo como "uema", composto por 6 caracteres alfanuméricos fáceis de digitar.
     */
    public static function gerarCodigoAleatorio(int $tamanho = 6): string {
        $chars = '23456789abcdefghjkmnpqrstuvwxyz';
        $codigo = '';
        for ($i = 0; $i < $tamanho; $i++) {
            $codigo .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $codigo;
    }

    /**
     * Buscar turma por código de convite (tolerante a maiúsculas/minúsculas e formatações com ou sem traço)
     */
    public static function buscarPorCodigo(string $codigo): ?array {
        $db = Database::getConnection();
        $codigoLimpo = strtoupper(trim($codigo));

        if (empty($codigoLimpo)) return null;

        // 1. Busca exata
        $stmt = $db->prepare("
            SELECT t.*, u.nome AS professor_nome, u.email AS professor_email, u.avatar AS professor_avatar
            FROM turmas t
            JOIN usuarios u ON u.id = t.professor_id
            WHERE UPPER(t.codigo) = ?
            LIMIT 1
        ");
        $stmt->execute([$codigoLimpo]);
        $turma = $stmt->fetch();
        if ($turma) return $turma;

        // 2. Busca tolerante: remove traços, espaços e caracteres especiais
        $codigoSemEspacos = preg_replace('/[^A-Za-z0-9]/', '', $codigoLimpo);
        if (!empty($codigoSemEspacos)) {
            $stmt2 = $db->prepare("
                SELECT t.*, u.nome AS professor_nome, u.email AS professor_email, u.avatar AS professor_avatar
                FROM turmas t
                JOIN usuarios u ON u.id = t.professor_id
                WHERE REPLACE(REPLACE(UPPER(t.codigo), '-', ''), ' ', '') = ?
                LIMIT 1
            ");
            $stmt2->execute([$codigoSemEspacos]);
            $turma2 = $stmt2->fetch();
            if ($turma2) return $turma2;
        }

        return null;
    }

    /**
     * Processa a entrada de um usuário na turma através do código
     * Alunos são matriculados automaticamente; professores e administradores têm acesso liberado
     */
    public static function entrarComCodigo(string $codigo, int $usuarioId, string $tipo = 'ALUNO'): array {
        $turma = self::buscarPorCodigo($codigo);
        if (!$turma) {
            return [
                'sucesso'  => false,
                'mensagem' => 'Nenhuma turma encontrada com o código informado. Verifique com seu professor e tente novamente.'
            ];
        }

        $turmaId = (int)$turma['id'];

        // Se o usuário for o professor titular desta turma ou administrador geral
        if ($turma['professor_id'] == $usuarioId || $tipo === 'ADMIN') {
            return [
                'sucesso'  => true,
                'turma_id' => $turmaId,
                'mensagem' => 'Você já possui acesso como docente/administrador desta turma.'
            ];
        }

        // Se for aluno (ou professor participando como ouvinte/aluno): matricular na tabela `matriculas`
        $db = Database::getConnection();
        $stmtMat = $db->prepare("
            INSERT INTO matriculas (turma_id, aluno_id, papel)
            VALUES (?, ?, 'ALUNO')
            ON DUPLICATE KEY UPDATE papel = papel
        ");
        $stmtMat->execute([$turmaId, $usuarioId]);

        return [
            'sucesso'  => true,
            'turma_id' => $turmaId,
            'mensagem' => "Você entrou na turma \"{$turma['nome']}\" com sucesso!"
        ];
    }

    /**
     * Listar turmas ATIVAS para um usuário (Professor ou Aluno)
     */
    public static function listarPorUsuario(int $usuarioId, string $tipo = 'PROFESSOR'): array {
        self::limparSalasExpiradas();
        self::expurgarTurmasArquivadas();
        $db = Database::getConnection();

        self::garantirTabela();
        $stmt = $db->prepare("
            SELECT t.*, 
                   u.nome AS professor_nome, 
                   u.email AS professor_email, 
                   u.avatar AS professor_avatar,
                   (CASE 
                       WHEN t.professor_id = ? THEN 'TITULAR'
                       WHEN EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = ?) THEN 'CO_DOCENTE'
                       ELSE 'ALUNO'
                   END) AS meu_papel_turma,
                   (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id) AS total_alunos,
                   (SELECT COUNT(*) FROM frequencia_aulas f WHERE f.turma_id = t.id AND f.data_aula = CURDATE()) AS presencas_hoje
            FROM turmas t
            JOIN usuarios u ON u.id = t.professor_id
            WHERE (t.status = 'ATIVA' OR t.status IS NULL)
              AND (
                t.professor_id = ? 
                OR EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = ?)
                OR EXISTS (SELECT 1 FROM matriculas m WHERE m.turma_id = t.id AND m.aluno_id = ?)
                OR ? = 'ADMIN'
              )
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$usuarioId, $usuarioId, $usuarioId, $usuarioId, $usuarioId, $tipo]);
        $lista = $stmt->fetchAll();

        // Anexar atividades pendentes/recentes para exibição no card da turma (estilo Google Classroom)
        if (!empty($lista)) {
            $stmtAtiv = $db->prepare("
                SELECT a.id, a.titulo, a.tipo, a.data_entrega, a.pontos,
                       e.status AS entrega_status
                FROM atividades a
                LEFT JOIN atividades_entregas e ON e.atividade_id = a.id AND e.aluno_id = ?
                WHERE a.turma_id = ?
                  AND a.tipo IN ('ATIVIDADE', 'PERGUNTA')
                ORDER BY COALESCE(a.data_entrega, '9999-12-31') ASC, a.created_at DESC
                LIMIT 4
            ");
            foreach ($lista as &$itemTurma) {
                try {
                    $stmtAtiv->execute([$usuarioId, (int)$itemTurma['id']]);
                    $ativs = $stmtAtiv->fetchAll(PDO::FETCH_ASSOC);
                    // Se o usuário participa como ALUNO nesta turma, prioriza atividades ainda não entregues
                    if (($itemTurma['meu_papel_turma'] ?? '') === 'ALUNO') {
                        $ativs = array_values(array_filter($ativs, function($at) {
                            return !in_array($at['entrega_status'] ?? '', ['ENTREGUE', 'DEVOLVIDO'], true);
                        }));
                    }
                    $itemTurma['atividades_card'] = array_slice($ativs, 0, 2);
                } catch (\Throwable $e) {
                    $itemTurma['atividades_card'] = [];
                }
            }
            unset($itemTurma);
        }

        return $lista;
    }

    /**
     * Listar turmas ARQUIVADAS para um usuário
     * Calcula quantos dias restam até a exclusão permanente de 30 dias
     */
    public static function listarArquivadasPorUsuario(int $usuarioId, string $tipo = 'PROFESSOR'): array {
        self::garantirColunasStatus();
        self::expurgarTurmasArquivadas();
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT t.*, 
                   u.nome AS professor_nome, 
                   u.email AS professor_email, 
                   u.avatar AS professor_avatar,
                   (CASE 
                       WHEN t.professor_id = ? THEN 'TITULAR'
                       WHEN EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = ?) THEN 'CO_DOCENTE'
                       ELSE 'ALUNO'
                   END) AS meu_papel_turma,
                   (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id) AS total_alunos,
                   GREATEST(0, 30 - DATEDIFF(NOW(), COALESCE(t.arquivada_em, t.updated_at))) AS dias_restantes
            FROM turmas t
            JOIN usuarios u ON u.id = t.professor_id
            WHERE t.status = 'ARQUIVADA'
              AND (
                t.professor_id = ? 
                OR EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = ?)
                OR EXISTS (SELECT 1 FROM matriculas m WHERE m.turma_id = t.id AND m.aluno_id = ?)
                OR ? = 'ADMIN'
              )
            ORDER BY t.arquivada_em DESC
        ");
        $stmt->execute([$usuarioId, $usuarioId, $usuarioId, $usuarioId, $usuarioId, $tipo]);
        return $stmt->fetchAll();
    }

    /**
     * Listar alunos matriculados na turma
     */
    public static function listarAlunos(int $turmaId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT u.id, u.nome, u.email, u.matricula, u.avatar 
            FROM matriculas m
            JOIN usuarios u ON u.id = m.aluno_id
            WHERE m.turma_id = ?
            ORDER BY u.nome ASC
        ");
        $stmt->execute([$turmaId]);
        return $stmt->fetchAll();
    }

    /**
     * Remover aluno de uma turma (desmatricular)
     */
    public static function removerAluno(int $turmaId, int $alunoId): bool {
        $db = Database::getConnection();

        // 1. Remover da tabela de matrículas
        $stmtMat = $db->prepare("DELETE FROM matriculas WHERE turma_id = ? AND aluno_id = ?");
        $stmtMat->execute([$turmaId, $alunoId]);

        // 2. Remover presenças desta turma
        $stmtFreq = $db->prepare("DELETE FROM frequencia_aulas WHERE turma_id = ? AND aluno_id = ?");
        $stmtFreq->execute([$turmaId, $alunoId]);

        // 3. Remover entregas de atividades associadas a esta turma
        $stmtEnt = $db->prepare("
            DELETE FROM atividades_entregas 
            WHERE aluno_id = ? 
              AND atividade_id IN (SELECT id FROM atividades WHERE turma_id = ?)
        ");
        $stmtEnt->execute([$alunoId, $turmaId]);

        return true;
    }

    /**
     * Criar uma nova turma
     */
    public static function criar(array $dados): int {
        $db = Database::getConnection();

        $nome = trim($dados['nome']);
        $descricao = trim($dados['descricao'] ?? '');
        $salaFisica = trim($dados['sala_fisica'] ?? '');
        $corTema = $dados['cor_tema'] ?? 'indigo';
        $professorId = (int)$dados['professor_id'];
        $tipoProvisionamento = $dados['tipo_provisionamento'] ?? 'AUTOMATICO_FILA';
        $urlManual = trim($dados['url_manual'] ?? '');

        // Gerar código único e 100% aleatório sem hífen (estilo Google Classroom, super fácil no celular)
        do {
            $codigo = self::gerarCodigoAleatorio(6);
            $stmtChecar = $db->prepare("SELECT id FROM turmas WHERE UPPER(codigo) = ? LIMIT 1");
            $stmtChecar->execute([strtoupper($codigo)]);
            $existe = (bool)$stmtChecar->fetch();
        } while ($existe);
        $slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nome)));
        $slug = $slugBase . '-' . time();

        // Status inicial
        $rnpStatus = 'PENDENTE';
        $rnpUrl = null;
        $rnpPin = null;

        if ($tipoProvisionamento === 'MANUAL' && !empty($urlManual)) {
            $rnpStatus = 'MANUAL';
            $rnpUrl = $urlManual;
        }

        $stmt = $db->prepare("
            INSERT INTO turmas (
                nome, codigo, slug, descricao, sala_fisica, cor_tema, 
                professor_id, rnp_status, rnp_url, rnp_moderator_pin, 
                tipo_provisionamento, sala_aberta
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
        ");

        $stmt->execute([
            $nome, $codigo, $slug, $descricao, $salaFisica, $corTema,
            $professorId, $rnpStatus, $rnpUrl, $rnpPin,
            $tipoProvisionamento
        ]);

        $turmaId = (int)$db->lastInsertId();

        // Processamento RNP
        if ($tipoProvisionamento === 'ESTOQUE_INSTANTANEO') {
            // Tenta alocar instantaneamente do estoque pré-criado
            $alocou = self::alocarDoEstoque($turmaId);
            if (!$alocou) {
                // Se o estoque estiver vazio, faz fallback para o robô sob demanda
                self::enfileirarRobo($turmaId, $nome);
            }
        } elseif ($tipoProvisionamento === 'AUTOMATICO_FILA') {
            // Dispara robô assíncrono em background
            self::enfileirarRobo($turmaId, $nome);
        }

        return $turmaId;
    }

    /**
     * Alocar sala instantânea do estoque pré-criado (Zero-Touch TI)
     */
    public static function alocarDoEstoque(int $turmaId): bool {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            // Buscar uma sala disponível com bloqueio para evitar concorrência
            $stmt = $db->query("
                SELECT id, comunidade_slug, rnp_url, rnp_moderator_pin 
                FROM rnp_salas_estoque 
                WHERE status = 'DISPONIVEL' 
                ORDER BY id ASC 
                LIMIT 1 
                FOR UPDATE
            ");
            $salaEstoque = $stmt->fetch();

            if (!$salaEstoque) {
                $db->rollBack();
                return false; // Estoque zerado
            }

            // Marcar sala como alocada
            $stmtUpdateEstoque = $db->prepare("
                UPDATE rnp_salas_estoque 
                SET status = 'ALOCADA', turma_id = ?, alocada_em = NOW() 
                WHERE id = ?
            ");
            $stmtUpdateEstoque->execute([$turmaId, $salaEstoque['id']]);

            // Atualizar turma com a sala alocada
            $stmtUpdateTurma = $db->prepare("
                UPDATE turmas 
                SET rnp_status = 'ATIVA',
                    rnp_url = ?,
                    rnp_moderator_pin = ?,
                    rnp_comunidade_id = ?,
                    tipo_provisionamento = 'ESTOQUE_INSTANTANEO',
                    rnp_erro_msg = NULL
                WHERE id = ?
            ");
            $stmtUpdateTurma->execute([
                $salaEstoque['rnp_url'],
                $salaEstoque['rnp_moderator_pin'],
                $salaEstoque['comunidade_slug'],
                $turmaId
            ]);

            // Registrar aviso no mural da turma
            $stmtTurma = $db->prepare("SELECT professor_id, nome FROM turmas WHERE id = ?");
            $stmtTurma->execute([$turmaId]);
            $turma = $stmtTurma->fetch();

            $stmtPost = $db->prepare("
                INSERT INTO mural_postagens (turma_id, usuario_id, titulo, conteudo, tipo)
                VALUES (?, ?, ?, ?, 'AVISO')
            ");
            $stmtPost->execute([
                $turmaId,
                $turma['professor_id'],
                'Sala Virtual RNP Pronta!',
                'A sala exclusiva da turma no ConferênciaWeb da RNP foi ativada instantaneamente com sucesso.'
            ]);

            $db->commit();
            return true;

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Erro ao alocar sala do estoque: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Enfileirar e provisionar a sala no ConferênciaWeb RNP:
     * Tenta primeiro o provisionamento HTTP direto (~1s via sessão ativa, com nome limpo sem T-22 e URL única);
     * caso a sessão precise de renovação via browser, dispara o robô Playwright em background.
     */
    public static function enfileirarRobo(int $turmaId, string $nomeTurma): bool {
        $db = Database::getConnection();

        // 1. Atualizar status da turma para PROVISIONANDO
        $stmtTurma = $db->prepare("
            UPDATE turmas 
            SET rnp_status = 'PROVISIONANDO', rnp_erro_msg = NULL 
            WHERE id = ?
        ");
        $stmtTurma->execute([$turmaId]);

        // 2. Inserir na tabela de fila
        $stmtFila = $db->prepare("
            INSERT INTO fila_provisionamento_rnp (turma_id, status, tentativas, payload_dados)
            VALUES (?, 'AGUARDANDO', 0, ?)
            ON DUPLICATE KEY UPDATE status = 'AGUARDANDO'
        ");
        $stmtFila->execute([$turmaId, json_encode(['turma_id' => $turmaId, 'nome' => $nomeTurma])]);

        // 3. Tentar provisionamento instantâneo via HTTP direto (nome limpo + URL única)
        if (self::provisionarSalaNoConferenciaWebRnpDireto($turmaId, $nomeTurma)) {
            return true;
        }

        // 4. Fallback: Disparar execução em background assíncrona via Playwright
        self::dispararRoboAssincrono($turmaId, $nomeTurma);

        return true;
    }

    /**
     * Gera assinatura invisível (Zero-Width Space / Non-Joiner) determinística a partir do ID da turma.
     * Permite que múltiplas salas tenham exatamente o mesmo nome visível (ex: "Cálculo I")
     * sem que o ConferênciaWeb RNP bloqueie por duplicidade de nome, e mantendo URLs distintas.
     */
    public static function gerarAssinaturaInvisivelRnp(int $turmaId): string {
        $bits = decbin(max(1, $turmaId));
        $zw = '';
        $len = strlen($bits);
        for ($i = 0; $i < $len; $i++) {
            $zw .= ($bits[$i] === '1') ? "\u{200C}" : "\u{200B}";
        }
        return $zw;
    }

    /**
     * Renova automaticamente a sessão do ConferênciaWeb RNP via HTTP (cURL) em produção,
     * sem depender de abertura de navegador gráfico no servidor, usando as credenciais
     * de login direto definidas no rnp-bot/.env.
     */
    public static function renovarSessaoConferenciaWebRnp(): bool {
        $envPath = RNP_BOT_PATH . '/.env';
        $storagePath = RNP_BOT_PATH . '/storageState.json';
        $envVars = [];
        if (file_exists($envPath)) {
            $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $envVars[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
            }
        }

        $cafeUser = $envVars['RNP_CAFE_USER'] ?? $envVars['RNP_ADMIN_USER'] ?? 'saladeaulauemasul';
        $cafePass = $envVars['RNP_CAFE_PASS'] ?? $envVars['RNP_ADMIN_PASS'] ?? '1q2w3e4r5t';

        // 1. Renovação 100% automática via SAML2 CAFe (idpuemasul.uemasul.edu.br) em PHP cURL puro (sem depender de navegador em produção)
        if (!empty($cafeUser) && !empty($cafePass)) {
            $cookieJar = tempnam(sys_get_temp_dir(), 'rnp_cafe_');
            try {
                $ua = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';
                $idpEntityId = 'https://idpuemasul.uemasul.edu.br/idp/shibboleth';

                $curlReq = function(string $url, ?string $postFields = null, ?string $referer = null) use ($cookieJar, $ua): array {
                    $ch = curl_init($url);
                    $headers = ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'];
                    if ($postFields !== null) {
                        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                    }
                    $opts = [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_MAXREDIRS      => 10,
                        CURLOPT_TIMEOUT        => 15,
                        CURLOPT_CONNECTTIMEOUT => 5,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_USERAGENT      => $ua,
                        CURLOPT_COOKIEJAR      => $cookieJar,
                        CURLOPT_COOKIEFILE     => $cookieJar,
                        CURLOPT_HTTPHEADER     => $headers
                    ];
                    if ($postFields !== null) {
                        $opts[CURLOPT_POST] = true;
                        $opts[CURLOPT_POSTFIELDS] = $postFields;
                    }
                    if ($referer !== null) {
                        $opts[CURLOPT_REFERER] = $referer;
                    }
                    curl_setopt_array($ch, $opts);
                    $body = curl_exec($ch);
                    $effUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    return ['body' => is_string($body) ? $body : '', 'url' => $effUrl, 'code' => $code];
                };

                // Passo A: Iniciar fluxo Shibboleth no ConferênciaWeb -> WAYF
                $step1 = $curlReq('https://conferenciaweb.rnp.br/users/shibboleth');
                $wayfUrl = $step1['url'];
                $dsTargetUrl = '';
                if (str_contains($wayfUrl, 'return=')) {
                    $qStr = parse_url($wayfUrl, PHP_URL_QUERY) ?? '';
                    parse_str($qStr, $qParams);
                    if (!empty($qParams['return'])) {
                        $sep = str_contains($qParams['return'], '?') ? '&' : '?';
                        $dsTargetUrl = $qParams['return'] . $sep . 'entityID=' . rawurlencode($idpEntityId);
                    }
                }
                if (empty($dsTargetUrl)) {
                    $dsTargetUrl = 'https://conferenciaweb.rnp.br/Shibboleth.sso/Login?entityID=' . rawurlencode($idpEntityId) . '&target=' . rawurlencode('https://conferenciaweb.rnp.br/users/shibboleth/callback');
                }

                // Passo B: Redirecionar para o IdP da UEMASUL (e1s1)
                $step2 = $curlReq($dsTargetUrl, null, $wayfUrl);
                $idpUrl = $step2['url'];
                $idpHtml = $step2['body'];

                // Se estiver na tela intermediária de localStorage do Shibboleth (e1s1 -> e1s2), avançar:
                if (str_contains($idpHtml, 'shib_idp_ls_supported') || (!str_contains($idpHtml, 'j_username') && str_contains($idpUrl, 'idpuemasul.uemasul.edu.br'))) {
                    $lsFields = [
                        'shib_idp_ls_exception.shib_idp_session_ss' => '',
                        'shib_idp_ls_success.shib_idp_session_ss'   => 'false',
                        'shib_idp_ls_value.shib_idp_session_ss'     => '',
                        'shib_idp_ls_exception.shib_idp_persistent_ss' => '',
                        'shib_idp_ls_success.shib_idp_persistent_ss'   => 'false',
                        'shib_idp_ls_value.shib_idp_persistent_ss'     => '',
                        'shib_idp_ls_supported' => 'true',
                        '_eventId_proceed'      => ''
                    ];
                    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $idpHtml, $mCsrf1)) {
                        $lsFields['csrf_token'] = html_entity_decode($mCsrf1[1], ENT_QUOTES);
                    }
                    $actionUrl1 = $idpUrl;
                    if (preg_match('/<form[^>]+action="([^"]+)"/i', $idpHtml, $mAct1)) {
                        $act = html_entity_decode($mAct1[1], ENT_QUOTES);
                        $actionUrl1 = str_starts_with($act, 'http') ? $act : 'https://idpuemasul.uemasul.edu.br' . $act;
                    }
                    $step2b = $curlReq($actionUrl1, http_build_query($lsFields), $idpUrl);
                    $idpUrl = $step2b['url'];
                    $idpHtml = $step2b['body'];
                }

                // Passo C: Submeter credenciais CAFe (saladeaulauemasul) na tela de login do IdP (e1s2)
                if (str_contains($idpHtml, 'j_username')) {
                    $loginFields = [
                        'j_username'       => $cafeUser,
                        'j_password'       => $cafePass,
                        '_eventId_proceed' => ''
                    ];
                    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $idpHtml, $mCsrf2)) {
                        $loginFields['csrf_token'] = html_entity_decode($mCsrf2[1], ENT_QUOTES);
                    }
                    $actionUrl2 = $idpUrl;
                    if (preg_match('/<form[^>]+action="([^"]+)"/i', $idpHtml, $mAct2)) {
                        $act = html_entity_decode($mAct2[1], ENT_QUOTES);
                        $actionUrl2 = str_starts_with($act, 'http') ? $act : 'https://idpuemasul.uemasul.edu.br' . $act;
                    }
                    $step3 = $curlReq($actionUrl2, http_build_query($loginFields), $idpUrl);
                    $samlHtml = $step3['body'];
                    $samlUrl = $step3['url'];

                    // Se houver tela intermediária de consentimento de atributos antes do SAMLResponse:
                    if (!str_contains($samlHtml, 'SAMLResponse') && str_contains($samlUrl, 'idpuemasul.uemasul.edu.br')) {
                        $consentFields = ['_eventId_proceed' => ''];
                        if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $samlHtml, $mCsrf3)) {
                            $consentFields['csrf_token'] = html_entity_decode($mCsrf3[1], ENT_QUOTES);
                        }
                        $actionUrl3 = $samlUrl;
                        if (preg_match('/<form[^>]+action="([^"]+)"/i', $samlHtml, $mAct3)) {
                            $act = html_entity_decode($mAct3[1], ENT_QUOTES);
                            $actionUrl3 = str_starts_with($act, 'http') ? $act : 'https://idpuemasul.uemasul.edu.br' . $act;
                        }
                        $step3b = $curlReq($actionUrl3, http_build_query($consentFields), $samlUrl);
                        $samlHtml = $step3b['body'];
                        $samlUrl = $step3b['url'];
                    }

                    // Passo D: Postar SAMLResponse de volta para o ConferênciaWeb RNP (/Shibboleth.sso/SAML2/POST)
                    if (preg_match('/name="SAMLResponse"\s+value="([^"]+)"/', $samlHtml, $mSaml)) {
                        $samlPost = [
                            'SAMLResponse' => html_entity_decode($mSaml[1], ENT_QUOTES)
                        ];
                        if (preg_match('/name="RelayState"\s+value="([^"]+)"/', $samlHtml, $mRelay)) {
                            $samlPost['RelayState'] = html_entity_decode($mRelay[1], ENT_QUOTES);
                        }
                        $spAction = 'https://conferenciaweb.rnp.br/Shibboleth.sso/SAML2/POST';
                        if (preg_match('/<form[^>]+action="([^"]+)"/i', $samlHtml, $mSpAct)) {
                            $spAction = html_entity_decode($mSpAct[1], ENT_QUOTES);
                        }
                        $step4 = $curlReq($spAction, http_build_query($samlPost), $samlUrl);
                        if (str_contains($step4['url'], 'conferenciaweb.rnp.br') && !str_contains($step4['url'], '/login')) {
                            // Forçar flush do cookieJar e converter para storageState.json
                            $jarLines = @file($cookieJar, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                            $cookiesList = [];
                            foreach ($jarLines as $jLine) {
                                if (str_starts_with($jLine, '#') && !str_starts_with($jLine, '#HttpOnly_')) continue;
                                $httpOnly = false;
                                if (str_starts_with($jLine, '#HttpOnly_')) {
                                    $httpOnly = true;
                                    $jLine = substr($jLine, 10);
                                }
                                $cols = explode("\t", $jLine);
                                if (count($cols) >= 7) {
                                    $cookiesList[] = [
                                        'name'     => $cols[5],
                                        'value'    => $cols[6],
                                        'domain'   => $cols[0],
                                        'path'     => $cols[2],
                                        'expires'  => ((int)$cols[4] > 0) ? (int)$cols[4] : -1,
                                        'httpOnly' => $httpOnly,
                                        'secure'   => strtoupper($cols[3]) === 'TRUE',
                                        'sameSite' => 'Lax'
                                    ];
                                }
                            }
                            if (!empty($cookiesList)) {
                                @file_put_contents($storagePath, json_encode(['cookies' => $cookiesList, 'origins' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                                @unlink($cookieJar);
                                return true;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Prossegue para fallback
            } finally {
                if (file_exists($cookieJar)) {
                    @unlink($cookieJar);
                }
            }
        }

        // 2. Fallback via Playwright Headless (node login_admin.js --auto) se disponível no servidor
        $loginScript = RNP_BOT_PATH . '/login_admin.js';
        if (file_exists($loginScript) && defined('NODE_BINARY')) {
            $cmd = 'cd ' . escapeshellarg(RNP_BOT_PATH) . ' && ' . escapeshellcmd(NODE_BINARY) . ' ' . escapeshellarg($loginScript) . ' --auto 2>&1';
            @exec($cmd, $out, $ret);
            if ($ret === 0 && file_exists($storagePath)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Provisiona a Sala de Grupo no ConferênciaWeb RNP diretamente via HTTP (cURL) em ~1s:
     * 1) Cria a sala usando "Nome + Código da Turma" para que a RNP gere uma URL (slug) única.
     * 2) Atualiza imediatamente o nome de exibição (group_room[name]) para o nome limpo da turma
     *    (sem "UEMASUL - T22 -" e sem números), mantendo o slug único na URL.
     * 3) Se já existir outra sala com o mesmo nome visível, aplica a assinatura invisível Zero-Width.
     */
    public static function provisionarSalaNoConferenciaWebRnpDireto(int $turmaId, string $nomeTurma): bool {
        $storagePath = RNP_BOT_PATH . '/storageState.json';
        if (!file_exists($storagePath)) {
            self::renovarSessaoConferenciaWebRnp();
        }

        $stateJson = @file_get_contents($storagePath);
        $stateData = $stateJson ? json_decode($stateJson, true) : null;
        if (empty($stateData['cookies']) || !is_array($stateData['cookies'])) {
            return false;
        }

        $cookieMap = [];
        foreach ($stateData['cookies'] as $c) {
            if (!empty($c['domain']) && str_contains($c['domain'], 'rnp.br') && !empty($c['name'])) {
                $cookieMap[$c['name']] = $c['value'] ?? '';
            }
        }
        if (empty($cookieMap)) {
            return false;
        }

        $db = Database::getConnection();
        $stmtT = $db->prepare("SELECT id, nome, codigo, professor_id FROM turmas WHERE id = ? LIMIT 1");
        $stmtT->execute([$turmaId]);
        $turma = $stmtT->fetch(PDO::FETCH_ASSOC);
        if (!$turma) {
            return false;
        }

        $nomeLimpo = trim($nomeTurma ?: $turma['nome']);
        $sufixoUrl = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $turma['codigo'] ?? ''));
        if (empty($sufixoUrl)) {
            $sufixoUrl = self::gerarCodigoAleatorio(6);
        }

        $buildCookieHeader = function(array $map): string {
            $pairs = [];
            foreach ($map as $k => $v) {
                $pairs[] = "{$k}={$v}";
            }
            return implode('; ', $pairs);
        };

        $parseHeadersAndCookies = function(string $rawHeaders) use (&$cookieMap): array {
            $location = null;
            $lines = explode("\r\n", $rawHeaders);
            foreach ($lines as $line) {
                if (stripos($line, 'Set-Cookie:') === 0) {
                    $cookiePart = trim(substr($line, 11));
                    $pair = explode(';', $cookiePart, 2)[0];
                    $eqPos = strpos($pair, '=');
                    if ($eqPos !== false) {
                        $cName = trim(substr($pair, 0, $eqPos));
                        $cVal = trim(substr($pair, $eqPos + 1));
                        $cookieMap[$cName] = $cVal;
                    }
                } elseif (stripos($line, 'Location:') === 0) {
                    $location = trim(substr($line, 9));
                }
            }
            return ['location' => $location];
        };

        // 1. Obter CSRF do formulário de criação (/orgs/uemasul/group_rooms/new)
        $chNew = curl_init("https://conferenciaweb.rnp.br/orgs/uemasul/group_rooms/new");
        curl_setopt_array($chNew, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => [
                'Cookie: ' . $buildCookieHeader($cookieMap),
                'X-Requested-With: XMLHttpRequest',
                'Accept: text/html, */*'
            ]
        ]);
        $respNew = curl_exec($chNew);
        if ($respNew === false) {
            return false;
        }
        $httpNew = (int)curl_getinfo($chNew, CURLINFO_HTTP_CODE);
        $hSizeNew = (int)curl_getinfo($chNew, CURLINFO_HEADER_SIZE);
        $parseHeadersAndCookies(substr($respNew, 0, $hSizeNew));
        $bodyNew = substr($respNew, $hSizeNew);

        if ($httpNew !== 200 || !preg_match('/name="authenticity_token"\s+value="([^"]+)"/', $bodyNew, $mCsrf)) {
            if (self::renovarSessaoConferenciaWebRnp()) {
                $stateJson = @file_get_contents($storagePath);
                $stateData = $stateJson ? json_decode($stateJson, true) : null;
                $cookieMap = [];
                foreach (($stateData['cookies'] ?? []) as $c) {
                    if (!empty($c['domain']) && str_contains($c['domain'], 'rnp.br') && !empty($c['name'])) {
                        $cookieMap[$c['name']] = $c['value'] ?? '';
                    }
                }
                curl_setopt($chNew, CURLOPT_HTTPHEADER, [
                    'Cookie: ' . $buildCookieHeader($cookieMap),
                    'X-Requested-With: XMLHttpRequest',
                    'Accept: text/html, */*'
                ]);
                $respNew = curl_exec($chNew);
                if ($respNew !== false) {
                    $httpNew = (int)curl_getinfo($chNew, CURLINFO_HTTP_CODE);
                    $hSizeNew = (int)curl_getinfo($chNew, CURLINFO_HEADER_SIZE);
                    $parseHeadersAndCookies(substr($respNew, 0, $hSizeNew));
                    $bodyNew = substr($respNew, $hSizeNew);
                }
            }
            if ($httpNew !== 200 || !preg_match('/name="authenticity_token"\s+value="([^"]+)"/', $bodyNew, $mCsrf)) {
                return false;
            }
        }
        $csrfCreate = $mCsrf[1];

        // 2. Criar a sala com sufixo único para gerar slug exclusivo sem colisão de URL
        $nomeCriacao = "{$nomeLimpo} {$sufixoUrl}";
        $descricaoSala = "Sala de aula virtual privada da disciplina {$nomeLimpo} - SulaClass.";
        $postCreate = http_build_query([
            'authenticity_token'      => $csrfCreate,
            'group_room[name]'        => $nomeCriacao,
            'group_room[public]'      => '0',
            'group_room[description]' => $descricaoSala,
            'commit'                  => 'Criar Sala de Grupo'
        ]);

        $chCreate = curl_init("https://conferenciaweb.rnp.br/orgs/uemasul/group_rooms");
        curl_setopt_array($chCreate, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postCreate,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => [
                'Cookie: ' . $buildCookieHeader($cookieMap),
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                'Origin: https://conferenciaweb.rnp.br',
                'Referer: https://conferenciaweb.rnp.br/orgs/uemasul'
            ]
        ]);
        $respCreate = curl_exec($chCreate);
        if ($respCreate === false) {
            return false;
        }
        $httpCreate = (int)curl_getinfo($chCreate, CURLINFO_HTTP_CODE);
        $hSizeCreate = (int)curl_getinfo($chCreate, CURLINFO_HEADER_SIZE);
        $metaCreate = $parseHeadersAndCookies(substr($respCreate, 0, $hSizeCreate));

        if (!in_array($httpCreate, [200, 302, 303], true) || empty($metaCreate['location'])) {
            return false;
        }

        $slugReal = basename(parse_url($metaCreate['location'], PHP_URL_PATH) ?? '');
        if (empty($slugReal) || $slugReal === 'group_rooms' || $slugReal === 'new') {
            return false;
        }

        // 3. Limpar o nome visível da sala (remover o sufixo) mantendo o slug único na URL
        self::aplicarNomeLimpoSalaRnp('uemasul', $slugReal, $nomeLimpo, $descricaoSala, $turmaId, $cookieMap);

        // 4. Persistir os dados da sala ativa no banco
        $rnpUrl = "https://conferenciaweb.rnp.br/uemasul/{$slugReal}";
        $pinModerador = 'uemas' . random_int(10000, 99999);

        $db->prepare("
            UPDATE turmas 
            SET rnp_status = 'ATIVA',
                rnp_url = ?,
                rnp_moderator_pin = ?,
                rnp_comunidade_id = ?,
                rnp_erro_msg = NULL,
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$rnpUrl, $pinModerador, $slugReal, $turmaId]);

        $db->prepare("
            UPDATE fila_provisionamento_rnp 
            SET status = 'CONCLUIDO',
                concluido_em = NOW(),
                log_execucao = ?
            WHERE turma_id = ?
        ")->execute(["Provisionado instantaneamente via HTTP direto. URL: {$rnpUrl}", $turmaId]);

        // Persistir cookies renovados
        $updatedCookies = [];
        foreach ($stateData['cookies'] as $c) {
            $name = $c['name'] ?? '';
            if (isset($cookieMap[$name]) && !empty($c['domain']) && str_contains($c['domain'], 'rnp.br')) {
                $c['value'] = $cookieMap[$name];
            }
            $updatedCookies[] = $c;
        }
        $stateData['cookies'] = $updatedCookies;
        @file_put_contents($storagePath, json_encode($stateData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return true;
    }

    /**
     * Atualiza o nome de exibição (group_room[name]) no ConferênciaWeb RNP para o nome limpo da turma
     * (sem números/códigos), preservando o slug único da URL e usando assinatura Zero-Width se já existir
     * outra sala na organização com exatamente o mesmo nome visível.
     */
    private static function aplicarNomeLimpoSalaRnp(
        string $institution,
        string $slug,
        string $nomeLimpo,
        string $descricao,
        int $turmaId,
        array &$cookieMap
    ): bool {
        $buildCookieHeader = function(array $map): string {
            $pairs = [];
            foreach ($map as $k => $v) {
                $pairs[] = "{$k}={$v}";
            }
            return implode('; ', $pairs);
        };

        $parseHeadersAndCookies = function(string $rawHeaders) use (&$cookieMap): array {
            $location = null;
            $lines = explode("\r\n", $rawHeaders);
            foreach ($lines as $line) {
                if (stripos($line, 'Set-Cookie:') === 0) {
                    $cookiePart = trim(substr($line, 11));
                    $pair = explode(';', $cookiePart, 2)[0];
                    $eqPos = strpos($pair, '=');
                    if ($eqPos !== false) {
                        $cName = trim(substr($pair, 0, $eqPos));
                        $cVal = trim(substr($pair, $eqPos + 1));
                        $cookieMap[$cName] = $cVal;
                    }
                } elseif (stripos($line, 'Location:') === 0) {
                    $location = trim(substr($line, 9));
                }
            }
            return ['location' => $location];
        };

        $instEnc = rawurlencode($institution);
        $slugEnc = rawurlencode($slug);

        $chEdit = curl_init("https://conferenciaweb.rnp.br/orgs/{$instEnc}/group_rooms/{$slugEnc}/edit");
        curl_setopt_array($chEdit, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => [
                'Cookie: ' . $buildCookieHeader($cookieMap),
                'X-Requested-With: XMLHttpRequest',
                'Accept: text/html, */*'
            ]
        ]);
        $respEdit = curl_exec($chEdit);
        if ($respEdit === false) {
            return false;
        }
        $hSizeEdit = (int)curl_getinfo($chEdit, CURLINFO_HEADER_SIZE);
        $parseHeadersAndCookies(substr($respEdit, 0, $hSizeEdit));
        $bodyEdit = substr($respEdit, $hSizeEdit);

        if (!preg_match('/name="authenticity_token"\s+value="([^"]+)"/', $bodyEdit, $mCsrf)) {
            return false;
        }
        $csrf = $mCsrf[1];

        $enviarPatchNome = function(string $nomeTentativa) use ($instEnc, $slugEnc, $slug, $descricao, $csrf, &$cookieMap, $buildCookieHeader, $parseHeadersAndCookies): ?string {
            $postFields = http_build_query([
                '_method'                 => 'patch',
                'authenticity_token'      => $csrf,
                'group_room[name]'        => $nomeTentativa,
                'group_room[public]'      => '0',
                'group_room[slug]'        => $slug,
                'group_room[description]' => $descricao,
                'commit'                  => 'Salvar'
            ]);

            $chPatch = curl_init("https://conferenciaweb.rnp.br/orgs/{$instEnc}/group_rooms/{$slugEnc}");
            curl_setopt_array($chPatch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $postFields,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER         => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT        => 6,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => [
                    'Cookie: ' . $buildCookieHeader($cookieMap),
                    'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                    'Origin: https://conferenciaweb.rnp.br',
                    "Referer: https://conferenciaweb.rnp.br/orgs/{$instEnc}/group_rooms/{$slugEnc}/edit"
                ]
            ]);
            $respPatch = curl_exec($chPatch);
            if ($respPatch === false) {
                return null;
            }
            $hSizePatch = (int)curl_getinfo($chPatch, CURLINFO_HEADER_SIZE);
            $metaPatch = $parseHeadersAndCookies(substr($respPatch, 0, $hSizePatch));
            return $metaPatch['location'] ?? '';
        };

        // Tentativa 1: Nome 100% exato
        $location1 = $enviarPatchNome($nomeLimpo);
        if ($location1 !== null && !str_ends_with($location1, '/edit')) {
            return true;
        }

        // Tentativa 2: Se já houver outra sala com o mesmo nome visível, adiciona assinatura invisível Zero-Width
        $nomeComAssinaturaInvisivel = $nomeLimpo . self::gerarAssinaturaInvisivelRnp($turmaId);
        $location2 = $enviarPatchNome($nomeComAssinaturaInvisivel);
        return ($location2 !== null && !str_ends_with($location2, '/edit'));
    }

    /**
     * Sincroniza o nome da sala no ConferênciaWeb RNP quando o docente edita o nome da turma no SulaClass
     */
    public static function atualizarNomeSalaNoConferenciaWebRnp(int $turmaId, string $novoNomeLimpo): bool {
        $turma = self::buscarPorId($turmaId);
        if (!$turma) {
            return false;
        }

        $rnpUrl = trim($turma['rnp_url'] ?? '');
        $comunidadeId = trim($turma['rnp_comunidade_id'] ?? '');
        if ((empty($rnpUrl) || !str_contains($rnpUrl, 'conferenciaweb.rnp.br')) && empty($comunidadeId)) {
            return false;
        }

        $storagePath = RNP_BOT_PATH . '/storageState.json';
        if (!file_exists($storagePath)) {
            return false;
        }
        $stateJson = @file_get_contents($storagePath);
        $stateData = $stateJson ? json_decode($stateJson, true) : null;
        if (empty($stateData['cookies']) || !is_array($stateData['cookies'])) {
            return false;
        }

        $cookieMap = [];
        foreach ($stateData['cookies'] as $c) {
            if (!empty($c['domain']) && str_contains($c['domain'], 'rnp.br') && !empty($c['name'])) {
                $cookieMap[$c['name']] = $c['value'] ?? '';
            }
        }
        if (empty($cookieMap)) {
            return false;
        }

        $institution = 'uemasul';
        $slug = $comunidadeId;
        if (!empty($rnpUrl) && str_contains($rnpUrl, 'conferenciaweb.rnp.br')) {
            $cleanUrl = preg_replace('/\/invite(\?.*)?$/', '', $rnpUrl);
            $cleanUrl = strtok($cleanUrl, '?');
            $parsed = parse_url($cleanUrl);
            $path = trim($parsed['path'] ?? '', '/');
            $parts = !empty($path) ? explode('/', $path) : [];
            if (!empty($parts) && end($parts) === 'invite') {
                array_pop($parts);
            }
            if (!empty($parts)) {
                $slug = end($parts);
            }
            if (count($parts) >= 2) {
                if ($parts[0] === 'orgs' && isset($parts[1])) {
                    $institution = $parts[1];
                } elseif (!in_array($parts[0], ['webconf', 'sala', 'conference'])) {
                    $institution = $parts[0];
                }
            }
        }

        if (empty($slug)) {
            return false;
        }

        $descricao = "Sala de aula virtual privada da disciplina {$novoNomeLimpo} - SulaClass.";
        return self::aplicarNomeLimpoSalaRnp($institution, $slug, $novoNomeLimpo, $descricao, $turmaId, $cookieMap);
    }

    /**
     * Execução de comando em background multiplataforma (Mac/Linux/Windows)
     */
    private static function dispararRoboAssincrono(int $turmaId, string $nomeTurma): void {
        $botDir = escapeshellarg(RNP_BOT_PATH);
        $nodeBin = escapeshellcmd(NODE_BINARY);
        $script = escapeshellarg(RNP_PROVISION_SCRIPT);
        $argId = '--turma-id=' . (int)$turmaId;
        $argNome = escapeshellarg('--nome=' . $nomeTurma);

        // Garantir pasta de logs
        if (!is_dir(LOGS_PATH)) {
            @mkdir(LOGS_PATH, 0777, true);
        }
        $logFile = escapeshellarg(LOGS_PATH . "/robo_turma_{$turmaId}.log");

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows background
            $cmd = "cd {$botDir} && start /B {$nodeBin} {$script} {$argId} {$argNome} > {$logFile} 2>&1";
            pclose(popen($cmd, "r"));
        } else {
            // Mac / Linux: desacoplamento com stdin de /dev/null (evita falha do BSD nohup em processos sem TTY/console)
            $cmd = "cd {$botDir} && {$nodeBin} {$script} {$argId} {$argNome} < /dev/null > {$logFile} 2>&1 &";
            exec($cmd);
        }
    }

    /**
     * Alternar estado da sala ao vivo (Aberta pelo professor para os alunos)
     */
    public static function alternarSalaAberta(int $turmaId, bool $aberta): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE turmas 
            SET sala_aberta = ?,
                sala_aberta_em = IF(? = 1, NOW(), NULL),
                rnp_em_aula = 0
            WHERE id = ?
        ");
        return $stmt->execute([(int)$aberta, (int)$aberta, $turmaId]);
    }

    /**
     * Consulta diretamente a API do ConferênciaWeb (RNP) para verificar se a videoconferência
     * está realmente em andamento (running: true) ou se o docente encerrou a sessão ("Encerrar a sessão para todos").
     */
    public static function consultarRnpEstaAoVivo(array $turma): ?bool {
        $rnpUrl = trim($turma['rnp_url'] ?? '');
        if (empty($rnpUrl) || !str_contains($rnpUrl, 'conferenciaweb.rnp.br')) {
            // Se for link externo (Google Meet, Zoom, etc.), não há API da RNP para consultar
            return null;
        }

        // Limpa endpoint /invite e eventuais query params para obter o path base
        $cleanUrl = preg_replace('/\/invite(\?.*)?$/', '', $rnpUrl);
        $cleanUrl = strtok($cleanUrl, '?');

        $parsed = parse_url($cleanUrl);
        $path = trim($parsed['path'] ?? '', '/');
        $parts = !empty($path) ? explode('/', $path) : [];

        if (!empty($parts) && end($parts) === 'invite') {
            array_pop($parts);
        }

        $slug = !empty($parts) ? end($parts) : ($turma['rnp_comunidade_id'] ?? '');
        if (empty($slug)) {
            return null;
        }

        // Identifica instituição pelo caminho (ex: uemasul, orgs/xyz, etc.)
        $institution = 'uemasul';
        if (count($parts) >= 2) {
            if ($parts[0] === 'orgs' && isset($parts[1])) {
                $institution = $parts[1];
            } elseif (!in_array($parts[0], ['webconf', 'sala', 'conference'])) {
                $institution = $parts[0];
            }
        }

        $slugEncoded = rawurlencode($slug);

        // Candidatos de rota na API do ConferênciaWeb (Mconf)
        $endpoints = [];
        if (!empty($institution)) {
            $endpoints[] = "https://conferenciaweb.rnp.br/conference/rooms/{$slugEncoded}/running.json?institution_slug={$institution}";
        }
        $endpoints[] = "https://conferenciaweb.rnp.br/conference/rooms/{$slugEncoded}/running.json";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'SulaClass Room Sync 1.0',
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        foreach ($endpoints as $apiUrl) {
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode === 200 && !empty($resp)) {
                $data = json_decode($resp, true);
                if (is_array($data) && isset($data['running'])) {
                    return ($data['running'] === true || $data['running'] === 'true' || $data['running'] === 1 || $data['running'] === '1');
                }
            }
        }

        return null;
    }

    /**
     * Gera a URL criptografada oficial de Moderador do BigBlueButton/Mconf (RNP)
     * para o docente titular, co-docente ou administrador da turma.
     * - Atualiza dinamicamente o nome de exibição para o nome real da conta do docente logado.
     * - Inicia a sala automaticamente na RNP (liberando a entrada para os alunos) e conecta o
     *   docente direto como Moderador/Apresentador sem passar pela tela de espera.
     */
    public static function gerarUrlModeradorDiretaRnp(array $turma, string $nomeDocente, string $emailDocente = ''): ?string {
        $rnpUrl = trim($turma['rnp_url'] ?? '');
        if (empty($rnpUrl) || !str_contains($rnpUrl, 'conferenciaweb.rnp.br')) {
            return null;
        }

        $storagePath = RNP_BOT_PATH . '/storageState.json';
        if (!file_exists($storagePath)) {
            return null;
        }

        $stateJson = @file_get_contents($storagePath);
        $stateData = $stateJson ? json_decode($stateJson, true) : null;
        if (empty($stateData['cookies']) || !is_array($stateData['cookies'])) {
            return null;
        }

        $cookieMap = [];
        foreach ($stateData['cookies'] as $c) {
            if (!empty($c['domain']) && str_contains($c['domain'], 'rnp.br') && !empty($c['name'])) {
                $cookieMap[$c['name']] = $c['value'] ?? '';
            }
        }
        if (empty($cookieMap)) {
            return null;
        }

        // Extrair slug e instituição da URL da sala
        $cleanUrl = preg_replace('/\/invite(\?.*)?$/', '', $rnpUrl);
        $cleanUrl = strtok($cleanUrl, '?');
        $parsed = parse_url($cleanUrl);
        $path = trim($parsed['path'] ?? '', '/');
        $parts = !empty($path) ? explode('/', $path) : [];
        if (!empty($parts) && end($parts) === 'invite') {
            array_pop($parts);
        }

        $slug = !empty($parts) ? end($parts) : ($turma['rnp_comunidade_id'] ?? '');
        if (empty($slug)) {
            return null;
        }

        $institution = 'uemasul';
        if (count($parts) >= 2) {
            if ($parts[0] === 'orgs' && isset($parts[1])) {
                $institution = $parts[1];
            } elseif (!in_array($parts[0], ['webconf', 'sala', 'conference'])) {
                $institution = $parts[0];
            }
        }

        $buildCookieHeader = function(array $map): string {
            $pairs = [];
            foreach ($map as $k => $v) {
                $pairs[] = "{$k}={$v}";
            }
            return implode('; ', $pairs);
        };

        $parseHeadersAndCookies = function(string $rawHeaders) use (&$cookieMap): array {
            $location = null;
            $lines = explode("\r\n", $rawHeaders);
            foreach ($lines as $line) {
                if (stripos($line, 'Set-Cookie:') === 0) {
                    $cookiePart = trim(substr($line, 11));
                    $pair = explode(';', $cookiePart, 2)[0];
                    $eqPos = strpos($pair, '=');
                    if ($eqPos !== false) {
                        $cName = trim(substr($pair, 0, $eqPos));
                        $cVal = trim(substr($pair, $eqPos + 1));
                        $cookieMap[$cName] = $cVal;
                    }
                } elseif (stripos($line, 'Location:') === 0) {
                    $location = trim(substr($line, 9));
                }
            }
            return ['location' => $location];
        };

        $nomeDocenteLimpo = trim($nomeDocente) ?: 'Docente UEMASUL';

        // 1. Descobrir dinamicamente o perfil logado no ConferênciaWeb RNP (ex: /users/sala-de-aula-uemasul)
        //    e atualizar o Nome Completo para que o token BBB use o nome do docente logado
        $rnpUserPath = '/users/sala-de-aula-uemasul';
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => 'https://conferenciaweb.rnp.br/home',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER     => ['Cookie: ' . $buildCookieHeader($cookieMap)]
        ]);
        $respRoot = curl_exec($ch);
        if ($respRoot !== false) {
            $hSizeRoot = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $metaRoot = $parseHeadersAndCookies(substr($respRoot, 0, $hSizeRoot));
            $bodyRoot = substr($respRoot, $hSizeRoot);
            if (preg_match('#href="(/users/[a-zA-Z0-9._-]+)"#', $bodyRoot, $mHref) && !in_array($mHref[1], ['/users/shibboleth', '/users/login', '/users/password'], true)) {
                $rnpUserPath = $mHref[1];
            } elseif (!empty($metaRoot['location']) && preg_match('#/users/[a-zA-Z0-9._-]+#', $metaRoot['location'], $mUPath)) {
                $rnpUserPath = $mUPath[0];
            }
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => 'https://conferenciaweb.rnp.br' . $rnpUserPath,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER     => ['Cookie: ' . $buildCookieHeader($cookieMap)]
        ]);
        $respProfile = curl_exec($ch);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $httpCodeProfile = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($httpCodeProfile === 200 && $respProfile !== false) {
            $rawHeaders = substr($respProfile, 0, $headerSize);
            $htmlBody = substr($respProfile, $headerSize);
            $parseHeadersAndCookies($rawHeaders);

            if (preg_match('/<form[^>]*id="edit_user_[^"]*"[^>]*action="(\/users\/[^"]+)"/i', $htmlBody, $mAction)) {
                $rnpUserPath = $mAction[1];
            }

            // Extrai o nome atual configurado no perfil
            $nomeAtualRnp = '';
            if (preg_match('/id="user_profile_attributes_full_name"[^>]*value="([^"]*)"|value="([^"]*)"[^>]*id="user_profile_attributes_full_name"/i', $htmlBody, $mName)) {
                $nomeAtualRnp = html_entity_decode($mName[1] !== '' ? $mName[1] : ($mName[2] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            // Só envia o PATCH se o nome do docente logado for diferente do que está no perfil
            if (trim($nomeAtualRnp) !== $nomeDocenteLimpo) {
                $csrfToken = '';
                $pathQuot = preg_quote($rnpUserPath, '/');
                if (preg_match('/action="' . $pathQuot . '"[\s\S]*?name="authenticity_token"\s+value="([^"]+)"/i', $htmlBody, $mToken)) {
                    $csrfToken = $mToken[1];
                } elseif (preg_match('/name="csrf-token"\s+content="([^"]+)"/i', $htmlBody, $mMeta)) {
                    $csrfToken = $mMeta[1];
                }

                $profAttrId = '';
                if (preg_match('/id="user_profile_attributes_id"[^>]*value="([^"]+)"|value="([^"]+)"[^>]*id="user_profile_attributes_id"/i', $htmlBody, $mPid)) {
                    $profAttrId = $mPid[1] ?: $mPid[2];
                }

                if (!empty($csrfToken) && !empty($profAttrId)) {
                    $patchFields = http_build_query([
                        '_method'                              => 'patch',
                        'authenticity_token'                   => $csrfToken,
                        'redir_error'                          => 'user_data',
                        'redir_url'                            => $rnpUserPath,
                        'user[profile_attributes][full_name]'  => $nomeDocenteLimpo,
                        'user[profile_attributes][id]'         => $profAttrId,
                        'commit'                               => 'Salvar'
                    ]);

                    curl_setopt_array($ch, [
                        CURLOPT_URL        => 'https://conferenciaweb.rnp.br' . $rnpUserPath,
                        CURLOPT_POST       => true,
                        CURLOPT_POSTFIELDS => $patchFields,
                        CURLOPT_HTTPHEADER => [
                            'Cookie: ' . $buildCookieHeader($cookieMap),
                            'Content-Type: application/x-www-form-urlencoded'
                        ]
                    ]);
                    $respPatch = curl_exec($ch);
                    if ($respPatch !== false) {
                        $hSizePatch = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                        $parseHeadersAndCookies(substr($respPatch, 0, $hSizePatch));
                    }
                }
            }
        }

        // 2. Requisitar a URL assinada de Moderador (/conference/rooms/{slug}/join)
        $slugEncoded = rawurlencode($slug);
        $joinEndpoint = "https://conferenciaweb.rnp.br/conference/rooms/{$slugEncoded}/join?institution_slug=" . rawurlencode($institution);

        curl_setopt_array($ch, [
            CURLOPT_URL        => $joinEndpoint,
            CURLOPT_HTTPGET    => true,
            CURLOPT_POST       => false,
            CURLOPT_HTTPHEADER => ['Cookie: ' . $buildCookieHeader($cookieMap)]
        ]);
        $respJoin = curl_exec($ch);
        $hSizeJoin = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $httpCodeJoin = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($respJoin === false || ($httpCodeJoin !== 302 && $httpCodeJoin !== 301)) {
            return null;
        }

        $parsedJoin = $parseHeadersAndCookies(substr($respJoin, 0, $hSizeJoin));
        $bbbJoinUrl = $parsedJoin['location'] ?? null;

        // Persistir cookies renovados no storageState.json para manter a sessão sempre ativa
        foreach ($stateData['cookies'] as &$cRef) {
            if (!empty($cRef['name']) && isset($cookieMap[$cRef['name']])) {
                $cRef['value'] = $cookieMap[$cRef['name']];
            }
        }
        unset($cRef);
        @file_put_contents($storagePath, json_encode($stateData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if (!empty($bbbJoinUrl) && (str_contains($bbbJoinUrl, 'bigbluebutton/api/join') || str_contains($bbbJoinUrl, 'mconf.rnp.br'))) {
            return $bbbJoinUrl;
        }

        return null;
    }

    /**
     * Sincroniza o estado da sala no AVA.
     * Quando o docente clica em "Encerrar a sessão para todos" no ConferênciaWeb,
     * a sala é automaticamente encerrada no AVA.
     */
    public static function sincronizarStatusAoVivoComRnp(int $turmaId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, rnp_url, rnp_comunidade_id, sala_aberta, sala_aberta_em, rnp_em_aula FROM turmas WHERE id = ? LIMIT 1");
        $stmt->execute([$turmaId]);
        $turma = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$turma || empty($turma['sala_aberta'])) {
            return false;
        }

        $segundosDesdeAbertura = !empty($turma['sala_aberta_em']) 
            ? (time() - strtotime($turma['sala_aberta_em'])) 
            : 9999;

        // 1. Timeout de segurança: 4 horas de aula aberta sem encerramento
        if ($segundosDesdeAbertura > 14400) {
            self::alternarSalaAberta($turmaId, false);
            return false;
        }

        // 2. Tolerância acadêmica de início (15 minutos / 900s):
        // Se o docente clicou em "Iniciar Reunião" no AVA, mas após 15 minutos ainda NÃO iniciou
        // a transmissão no ConferênciaWeb (não clicou em "Começar Reunião"), a sala é encerrada
        // automaticamente por inatividade para não deixar os alunos aguardando indefinidamente.
        if (empty($turma['rnp_em_aula']) && $segundosDesdeAbertura > 900) {
            self::alternarSalaAberta($turmaId, false);
            return false;
        }

        // 2. Consultar o status oficial da reunião no ConferênciaWeb (RNP)
        $estaAoVivo = self::consultarRnpEstaAoVivo($turma);

        // Caso A: O docente iniciou a aula no ConferênciaWeb (clicou em 'Começar Reunião' / BBB rodando)
        if ($estaAoVivo === true) {
            if (empty($turma['rnp_em_aula'])) {
                $db->prepare("UPDATE turmas SET rnp_em_aula = 1 WHERE id = ?")->execute([$turmaId]);
            }
            return true;
        }

        // Caso B: A reunião NÃO está rodando na RNP (running: false)
        if ($estaAoVivo === false) {
            // Se a reunião JÁ ESTAVA em andamento confirmado (rnp_em_aula == 1),
            // significa que o docente deu a aula e agora encerrou ("Encerrar a sessão para todos").
            if (!empty($turma['rnp_em_aula'])) {
                usleep(1500000); // Duplo-check de 1.5s para eliminar oscilação transitória
                $reconfirmado = self::consultarRnpEstaAoVivo($turma);
                if ($reconfirmado === false) {
                    self::alternarSalaAberta($turmaId, false);
                    return false;
                }
            }
            // Se rnp_em_aula == 0, o docente apenas abriu a sala no AVA e está se organizando,
            // logando no CAFe ou esperando alunos, mas AINDA NÃO clicou em "Começar Reunião" na RNP.
            // A sala PERMANECE ABERTA e NUNCA é fechada por tempo de espera!
            return true;
        }

        return true;
    }

    /**
     * Limpa automaticamente salas marcadas como "aberta" que foram abandonadas ou expiradas:
     * - Salas abertas mas que NUNCA foram iniciadas no ConferênciaWeb após 15 minutos.
     * - Salas que ultrapassaram o teto máximo de 4 horas sem encerramento.
     * Não realiza chamadas de rede para manter a navegação no AVA 100% rápida e sem interferências.
     */
    public static function limparSalasExpiradas(): void {
        try {
            $db = Database::getConnection();
            $db->exec("
                UPDATE `turmas`
                SET `sala_aberta` = 0, `sala_aberta_em` = NULL, `rnp_em_aula` = 0
                WHERE `sala_aberta` = 1
                  AND (
                    `sala_aberta_em` IS NULL 
                    OR `sala_aberta_em` < DATE_SUB(NOW(), INTERVAL 4 HOUR)
                    OR (`rnp_em_aula` = 0 AND `sala_aberta_em` < DATE_SUB(NOW(), INTERVAL 15 MINUTE))
                  )
            ");
        } catch (\Throwable $e) {
            // Silenciar para não travar execuções
        }
    }

    /**
     * Atualizar link manual de conferência
     */
    public static function atualizarManual(int $turmaId, string $url): bool {
        $db = Database::getConnection();
        
        // Extrai o slug a partir da URL informada
        $parsed = parse_url($url);
        $path = trim($parsed['path'] ?? '', '/');
        $parts = !empty($path) ? explode('/', $path) : [];
        $slug = !empty($parts) ? end($parts) : null;

        $stmt = $db->prepare("
            UPDATE turmas 
            SET rnp_status = 'MANUAL',
                rnp_url = ?,
                rnp_comunidade_id = COALESCE(?, rnp_comunidade_id),
                rnp_moderator_pin = NULL,
                tipo_provisionamento = 'MANUAL'
            WHERE id = ?
        ");
        return $stmt->execute([$url, $slug, $turmaId]);
    }

    /**
     * Atualizar informações da turma (Nome, Descrição, Sala Física, Tema, Docente Responsável)
     */
    public static function atualizar(int $turmaId, array $dados): bool {
        $db = Database::getConnection();

        $nome = trim($dados['nome'] ?? '');
        $descricao = trim($dados['descricao'] ?? '');
        $salaFisica = trim($dados['sala_fisica'] ?? '');
        $corTema = $dados['cor_tema'] ?? 'emerald';

        $sql = "UPDATE turmas SET nome = ?, descricao = ?, sala_fisica = ?, cor_tema = ?, updated_at = NOW()";
        $params = [$nome, $descricao, $salaFisica, $corTema];

        if (isset($dados['professor_id']) && (int)$dados['professor_id'] > 0) {
            $sql .= ", professor_id = ?";
            $params[] = (int)$dados['professor_id'];
        }

        $sql .= " WHERE id = ?";
        $params[] = $turmaId;

        $stmt = $db->prepare($sql);
        $ok = $stmt->execute($params);

        if ($ok && !empty($nome)) {
            try {
                self::atualizarNomeSalaNoConferenciaWebRnp($turmaId, $nome);
            } catch (\Throwable $e) {}
        }

        return $ok;
    }

    /**
     * Arquivar turma: marca como arquivada, remove do painel ativo e inicia a contagem de 30 dias
     */
    public static function arquivar(int $turmaId): bool {
        self::garantirColunasStatus();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE turmas 
            SET status = 'ARQUIVADA', 
                arquivada_em = NOW(), 
                sala_aberta = 0 
            WHERE id = ?
        ");
        return $stmt->execute([$turmaId]);
    }

    /**
     * Restaurar turma: reativa a turma e cancela a contagem de exclusão
     */
    public static function restaurar(int $turmaId): bool {
        self::garantirColunasStatus();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE turmas 
            SET status = 'ATIVA', 
                arquivada_em = NULL 
            WHERE id = ?
        ");
        return $stmt->execute([$turmaId]);
    }

    /**
     * Excluir turma definitivamente (limpa do banco E deleta arquivos físicos do disco)
     */
    public static function excluir(int $turmaId): bool {
        return self::excluirDefinitivamenteComArquivos($turmaId);
    }

    /**
     * Exclui a Sala de Grupo correspondente diretamente no ConferênciaWeb RNP (Mconf)
     * acionada tanto na exclusão manual quanto no expurgo automático após 30 dias de arquivamento.
     */
    public static function excluirSalaNoConferenciaWebRnp(array $turma): bool {
        $rnpUrl = trim($turma['rnp_url'] ?? '');
        $comunidadeId = trim($turma['rnp_comunidade_id'] ?? '');

        if (empty($rnpUrl) && empty($comunidadeId)) {
            return false;
        }
        if (!empty($rnpUrl) && !str_contains($rnpUrl, 'conferenciaweb.rnp.br')) {
            return false;
        }

        $storagePath = RNP_BOT_PATH . '/storageState.json';
        if (!file_exists($storagePath)) {
            return false;
        }

        $stateJson = @file_get_contents($storagePath);
        $stateData = $stateJson ? json_decode($stateJson, true) : null;
        if (empty($stateData['cookies']) || !is_array($stateData['cookies'])) {
            return false;
        }

        $cookieMap = [];
        foreach ($stateData['cookies'] as $c) {
            if (!empty($c['domain']) && str_contains($c['domain'], 'rnp.br') && !empty($c['name'])) {
                $cookieMap[$c['name']] = $c['value'] ?? '';
            }
        }
        if (empty($cookieMap)) {
            return false;
        }

        $cleanUrl = preg_replace('/\/invite(\?.*)?$/', '', $rnpUrl);
        $cleanUrl = strtok($cleanUrl, '?');
        $parsed = parse_url($cleanUrl);
        $path = trim($parsed['path'] ?? '', '/');
        $parts = !empty($path) ? explode('/', $path) : [];
        if (!empty($parts) && end($parts) === 'invite') {
            array_pop($parts);
        }

        $slug = !empty($parts) ? end($parts) : $comunidadeId;
        if (empty($slug) || in_array($slug, ['uemasul', 'webconf', 'sala', 'conference'], true)) {
            return false;
        }

        $institution = 'uemasul';
        if (count($parts) >= 2) {
            if ($parts[0] === 'orgs' && isset($parts[1])) {
                $institution = $parts[1];
            } elseif (!in_array($parts[0], ['webconf', 'sala', 'conference'])) {
                $institution = $parts[0];
            }
        }

        $buildCookieHeader = function(array $map): string {
            $pairs = [];
            foreach ($map as $k => $v) {
                $pairs[] = "{$k}={$v}";
            }
            return implode('; ', $pairs);
        };

        $updateCookiesFromHeaders = function(string $rawHeaders) use (&$cookieMap): void {
            $lines = explode("\r\n", $rawHeaders);
            foreach ($lines as $line) {
                if (stripos($line, 'Set-Cookie:') === 0) {
                    $cookiePart = trim(substr($line, 11));
                    $pair = explode(';', $cookiePart, 2)[0];
                    $eqPos = strpos($pair, '=');
                    if ($eqPos !== false) {
                        $cName = trim(substr($pair, 0, $eqPos));
                        $cVal = trim(substr($pair, $eqPos + 1));
                        $cookieMap[$cName] = $cVal;
                    }
                }
            }
        };

        $slugEncoded = rawurlencode($slug);
        $instEncoded = rawurlencode($institution);

        // 1. Buscar o token CSRF da exclusão da Sala de Grupo (/orgs/{inst}/group_rooms/{slug}/cancel)
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => "https://conferenciaweb.rnp.br/orgs/{$instEncoded}/group_rooms/{$slugEncoded}/cancel",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER     => [
                'Cookie: ' . $buildCookieHeader($cookieMap),
                'X-Requested-With: XMLHttpRequest'
            ]
        ]);
        $respCancel = curl_exec($ch);
        if ($respCancel === false) {
            return false;
        }

        $hSizeCancel = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $httpCodeCancel = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $updateCookiesFromHeaders(substr($respCancel, 0, $hSizeCancel));
        $bodyCancel = substr($respCancel, $hSizeCancel);

        $csrfToken = '';
        if ($httpCodeCancel === 200 && preg_match('/name="authenticity_token"\s+value="([^"]+)"|value="([^"]+)"\s+name="authenticity_token"/i', $bodyCancel, $mToken)) {
            $csrfToken = $mToken[1] ?: ($mToken[2] ?? '');
        }

        // Fallback: obter token da página de edição se necessário
        if (empty($csrfToken)) {
            curl_setopt_array($ch, [
                CURLOPT_URL        => "https://conferenciaweb.rnp.br/orgs/{$instEncoded}/group_rooms/{$slugEncoded}/edit",
                CURLOPT_HTTPHEADER => ['Cookie: ' . $buildCookieHeader($cookieMap)]
            ]);
            $respEdit = curl_exec($ch);
            if ($respEdit !== false) {
                $hSizeEdit = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
                $updateCookiesFromHeaders(substr($respEdit, 0, $hSizeEdit));
                $bodyEdit = substr($respEdit, $hSizeEdit);
                if (preg_match('/name="csrf-token"\s+content="([^"]+)"/i', $bodyEdit, $mMeta)) {
                    $csrfToken = $mMeta[1];
                } elseif (preg_match('/name="authenticity_token"\s+value="([^"]+)"/i', $bodyEdit, $mForm)) {
                    $csrfToken = $mForm[1];
                }
            }
        }

        if (empty($csrfToken)) {
            return false;
        }

        // 2. Disparar DELETE oficial na Sala de Grupo da RNP
        $deletePayload = http_build_query([
            '_method'            => 'delete',
            'authenticity_token' => $csrfToken,
            'commit'             => 'Excluir'
        ]);

        curl_setopt_array($ch, [
            CURLOPT_URL        => "https://conferenciaweb.rnp.br/orgs/{$instEncoded}/group_rooms/{$slugEncoded}",
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => $deletePayload,
            CURLOPT_HTTPHEADER => [
                'Cookie: ' . $buildCookieHeader($cookieMap),
                'Content-Type: application/x-www-form-urlencoded'
            ]
        ]);
        $respDel = curl_exec($ch);
        $httpCodeDel = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($respDel !== false) {
            $hSizeDel = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $updateCookiesFromHeaders(substr($respDel, 0, $hSizeDel));
        }

        // Salvar cookies atualizados no storageState.json
        foreach ($stateData['cookies'] as &$cRef) {
            if (!empty($cRef['name']) && isset($cookieMap[$cRef['name']])) {
                $cRef['value'] = $cookieMap[$cRef['name']];
            }
        }
        unset($cRef);
        @file_put_contents($storagePath, json_encode($stateData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return in_array($httpCodeDel, [200, 204, 301, 302, 303], true);
    }

    /**
     * Exclui a turma, a respectiva sala no ConferênciaWeb RNP, todos os registros relacionados
     * e apaga fisicamente os arquivos do disco.
     */
    public static function excluirDefinitivamenteComArquivos(int $turmaId): bool {
        $db = Database::getConnection();

        // 0. Buscar dados da turma para excluir também a sala correspondente no ConferênciaWeb RNP
        $turma = self::buscarPorId($turmaId);
        if ($turma) {
            try {
                self::excluirSalaNoConferenciaWebRnp($turma);
            } catch (\Throwable $e) {}
        }

        // 1. Apagar arquivos físicos de anexos de atividades do disco
        try {
            $stmtAtiv = $db->prepare("SELECT arquivo_url FROM atividades WHERE turma_id = ? AND arquivo_url IS NOT NULL");
            $stmtAtiv->execute([$turmaId]);
            while ($row = $stmtAtiv->fetch(PDO::FETCH_ASSOC)) {
                $url = $row['arquivo_url'];
                if ($url && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                    $caminhoFisico = ROOT_PATH . '/' . ltrim($url, '/');
                    if (file_exists($caminhoFisico) && is_file($caminhoFisico)) {
                        @unlink($caminhoFisico);
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 2. Apagar arquivos físicos de entregas dos alunos do disco
        try {
            $stmtEntregas = $db->prepare("
                SELECT e.arquivo_url 
                FROM atividades_entregas e 
                JOIN atividades a ON a.id = e.atividade_id 
                WHERE a.turma_id = ? AND e.arquivo_url IS NOT NULL
            ");
            $stmtEntregas->execute([$turmaId]);
            while ($row = $stmtEntregas->fetch(PDO::FETCH_ASSOC)) {
                $url = $row['arquivo_url'];
                if ($url && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                    $caminhoFisico = ROOT_PATH . '/' . ltrim($url, '/');
                    if (file_exists($caminhoFisico) && is_file($caminhoFisico)) {
                        @unlink($caminhoFisico);
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 3. Apagar arquivos físicos de anexos do mural
        try {
            $stmtMural = $db->prepare("SELECT anexo_url FROM mural_postagens WHERE turma_id = ? AND anexo_url IS NOT NULL");
            $stmtMural->execute([$turmaId]);
            while ($row = $stmtMural->fetch(PDO::FETCH_ASSOC)) {
                $url = $row['anexo_url'];
                if ($url && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                    $caminhoFisico = ROOT_PATH . '/' . ltrim($url, '/');
                    if (file_exists($caminhoFisico) && is_file($caminhoFisico)) {
                        @unlink($caminhoFisico);
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 4. Remover qualquer vínculo no estoque de salas RNP (como a sala foi excluída na RNP, não deve voltar ao estoque)
        try {
            $slugTurma = $turma['rnp_comunidade_id'] ?? '';
            $db->prepare("DELETE FROM rnp_salas_estoque WHERE turma_id = ? OR (comunidade_slug != '' AND comunidade_slug = ?)")->execute([$turmaId, $slugTurma]);
        } catch (\Throwable $e) {}

        // 5. Deletar registros dependentes explicitamente (garante limpeza completa mesmo se ON DELETE CASCADE não estiver ativo)
        try {
            $db->prepare("DELETE FROM atividade_entrega_comentarios WHERE entrega_id IN (SELECT e.id FROM atividades_entregas e JOIN atividades a ON a.id = e.atividade_id WHERE a.turma_id = ?)")->execute([$turmaId]);
            $db->prepare("DELETE FROM atividades_entregas WHERE atividade_id IN (SELECT id FROM atividades WHERE turma_id = ?)")->execute([$turmaId]);
            $db->prepare("DELETE FROM atividade_comentarios WHERE atividade_id IN (SELECT id FROM atividades WHERE turma_id = ?)")->execute([$turmaId]);
            $db->prepare("DELETE FROM mural_comentarios WHERE postagem_id IN (SELECT id FROM mural_postagens WHERE turma_id = ?)")->execute([$turmaId]);
            $db->prepare("DELETE FROM atividades WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM topicos WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM mural_postagens WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM frequencia_aulas WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM matriculas WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM turmas_professores WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM notificacoes_email WHERE turma_id = ?")->execute([$turmaId]);
            $db->prepare("DELETE FROM fila_provisionamento_rnp WHERE turma_id = ?")->execute([$turmaId]);
        } catch (\Throwable $e) {}

        // 6. Excluir a turma do banco
        $stmt = $db->prepare("DELETE FROM turmas WHERE id = ?");
        return $stmt->execute([$turmaId]);
    }

    /**
     * Expurgar automaticamente turmas que foram arquivadas há mais de 30 dias
     * Remove do banco e apaga todos os arquivos do disco para liberar espaço
     */
    public static function expurgarTurmasArquivadas(): int {
        self::garantirColunasStatus();
        $db = Database::getConnection();

        $stmt = $db->query("
            SELECT id 
            FROM turmas 
            WHERE status = 'ARQUIVADA' 
              AND arquivada_em IS NOT NULL 
              AND arquivada_em <= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $turmasParaExpurgar = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $totalExpurgadas = 0;
        foreach ($turmasParaExpurgar as $turmaId) {
            self::excluirDefinitivamenteComArquivos((int)$turmaId);
            $totalExpurgadas++;
        }

        return $totalExpurgadas;
    }

    /**
     * Obter status detalhado da sala para o polling AJAX
     */
    public static function obterStatusSala(int $turmaId): ?array {
        self::sincronizarStatusAoVivoComRnp($turmaId);
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT id, nome, rnp_status, rnp_url, rnp_moderator_pin, sala_aberta, sala_aberta_em, rnp_em_aula, rnp_erro_msg, tipo_provisionamento
            FROM turmas
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$turmaId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}

