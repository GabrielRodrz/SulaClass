<?php
/**
 * ==============================================================================
 * Model: AtividadeEntrega
 * Gerenciamento de Entregas de Atividades, Acompanhamento Docente e Notas
 * Suporta: Rascunho (Anexado mas não enviado), Entregue (Concluído), Pendente e Avaliado
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/Turma.php';

class AtividadeEntrega {

    private static bool $tabelaVerificada = false;

    /**
     * Garante que a tabela de entregas exista no banco de dados
     */
    public static function garantirTabela(): void {
        if (self::$tabelaVerificada) return;

        try {
            $db = Database::getConnection();
            $db->exec("
                CREATE TABLE IF NOT EXISTS `atividades_entregas` (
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
            ");

            // Criar diretório de uploads de entregas se não existir
            $dirEntregas = dirname(__DIR__) . '/uploads/entregas';
            if (!is_dir($dirEntregas)) {
                @mkdir($dirEntregas, 0777, true);
            }

            // Garante tabela de múltiplos anexos de entrega do aluno
            $db->exec("
                CREATE TABLE IF NOT EXISTS `atividade_entrega_anexos` (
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
            ");

            // Sincroniza anexos legados da tabela atividades_entregas para atividade_entrega_anexos
            $db->exec("
                INSERT INTO `atividade_entrega_anexos` (`entrega_id`, `arquivo_url`, `arquivo_nome`, `tipo`)
                SELECT e.id, e.arquivo_url, COALESCE(NULLIF(e.arquivo_nome, ''), 'Arquivo da Entrega'),
                       IF(e.arquivo_url LIKE 'http://%' OR e.arquivo_url LIKE 'https://%', 'LINK', 'ARQUIVO')
                FROM `atividades_entregas` e
                LEFT JOIN `atividade_entrega_anexos` ea ON ea.entrega_id = e.id
                WHERE e.arquivo_url IS NOT NULL AND e.arquivo_url != '' AND ea.id IS NULL
            ");

            self::$tabelaVerificada = true;
        } catch (Exception $e) {
            error_log("Erro em AtividadeEntrega::garantirTabela: " . $e->getMessage());
        }
    }

    /**
     * Buscar entrega por ID com informações da turma e professor e múltiplos anexos
     */
    public static function buscarPorId(int $entregaId): ?array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT e.*, a.turma_id, a.titulo AS atividade_titulo, t.professor_id
            FROM `atividades_entregas` e
            JOIN `atividades` a ON a.id = e.atividade_id
            JOIN `turmas` t ON t.id = a.turma_id
            WHERE e.id = ?
            LIMIT 1
        ");
        $stmt->execute([$entregaId]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $stmtAnexos = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE `entrega_id` = ? ORDER BY id ASC");
        $stmtAnexos->execute([$entregaId]);
        $anexos = $stmtAnexos->fetchAll();
        if (empty($anexos) && !empty($row['arquivo_url'])) {
            $anexos[] = [
                'id'          => 0,
                'entrega_id'  => $entregaId,
                'arquivo_url' => $row['arquivo_url'],
                'arquivo_nome'=> $row['arquivo_nome'] ?: 'Arquivo da Entrega',
                'tipo'        => (str_starts_with($row['arquivo_url'], 'http://') || str_starts_with($row['arquivo_url'], 'https://')) ? 'LINK' : 'ARQUIVO'
            ];
        }
        $row['anexos'] = $anexos;
        return $row;
    }

    /**
     * Listar todas as entregas de um aluno em uma turma específica com seus anexos
     */
    public static function listarEntregasDoAlunoNaTurma(int $turmaId, int $alunoId): array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT e.*, a.titulo AS atividade_titulo, a.pontos AS atividade_pontos, a.data_entrega AS atividade_prazo
            FROM `atividades_entregas` e
            JOIN `atividades` a ON a.id = e.atividade_id
            WHERE a.turma_id = ? AND e.aluno_id = ?
        ");
        $stmt->execute([$turmaId, $alunoId]);
        $rows = $stmt->fetchAll();
        $map = [];
        if (empty($rows)) return $map;

        $entregaIds = array_column($rows, 'id');
        $inQ = implode(',', array_fill(0, count($entregaIds), '?'));
        $stmtAnexos = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE `entrega_id` IN ($inQ) ORDER BY id ASC");
        $stmtAnexos->execute($entregaIds);
        $todosAnexos = $stmtAnexos->fetchAll();

        $anexosPorEntrega = [];
        foreach ($todosAnexos as $ax) {
            $anexosPorEntrega[(int)$ax['entrega_id']][] = $ax;
        }

        foreach ($rows as $row) {
            $eId = (int)$row['id'];
            $anexos = $anexosPorEntrega[$eId] ?? [];
            if (empty($anexos) && !empty($row['arquivo_url'])) {
                $anexos[] = [
                    'id'          => 0,
                    'entrega_id'  => $eId,
                    'arquivo_url' => $row['arquivo_url'],
                    'arquivo_nome'=> $row['arquivo_nome'] ?: 'Arquivo da Entrega',
                    'tipo'        => (str_starts_with($row['arquivo_url'], 'http://') || str_starts_with($row['arquivo_url'], 'https://')) ? 'LINK' : 'ARQUIVO'
                ];
            }
            $row['anexos'] = $anexos;
            $map[(int)$row['atividade_id']] = $row;
        }
        return $map;
    }

    /**
     * Buscar entrega do aluno para uma atividade específica com anexos
     */
    public static function buscarPorAtividadeEAluno(int $atividadeId, int $alunoId): ?array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT e.*, a.titulo AS atividade_titulo, a.pontos AS atividade_pontos, a.data_entrega AS atividade_prazo
            FROM `atividades_entregas` e
            JOIN `atividades` a ON a.id = e.atividade_id
            WHERE e.atividade_id = ? AND e.aluno_id = ?
            LIMIT 1
        ");
        $stmt->execute([$atividadeId, $alunoId]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $stmtAnexos = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE `entrega_id` = ? ORDER BY id ASC");
        $stmtAnexos->execute([(int)$row['id']]);
        $anexos = $stmtAnexos->fetchAll();
        if (empty($anexos) && !empty($row['arquivo_url'])) {
            $anexos[] = [
                'id'          => 0,
                'entrega_id'  => (int)$row['id'],
                'arquivo_url' => $row['arquivo_url'],
                'arquivo_nome'=> $row['arquivo_nome'] ?: 'Arquivo da Entrega',
                'tipo'        => (str_starts_with($row['arquivo_url'], 'http://') || str_starts_with($row['arquivo_url'], 'https://')) ? 'LINK' : 'ARQUIVO'
            ];
        }
        $row['anexos'] = $anexos;
        return $row;
    }

    /**
     * Processar múltiplos uploads de arquivos de entrega do aluno e links
     */
    public static function processarMultiplosUploadsEntrega($arquivoUpload, $linkExterno = null): array {
        $resultado = [];
        $extensoesProibidas = ['php', 'phtml', 'php3', 'php4', 'php5', 'phps', 'cgi', 'pl', 'py', 'sh', 'bash', 'exe', 'bat', 'com', 'cmd'];
        $diretorioUpload = dirname(__DIR__) . '/uploads/entregas';
        if (!is_dir($diretorioUpload)) {
            @mkdir($diretorioUpload, 0777, true);
        }

        if (!empty($arquivoUpload) && is_array($arquivoUpload)) {
            if (isset($arquivoUpload['name']) && is_array($arquivoUpload['name'])) {
                $total = count($arquivoUpload['name']);
                for ($i = 0; $i < $total; $i++) {
                    if (empty($arquivoUpload['tmp_name'][$i]) || !is_uploaded_file($arquivoUpload['tmp_name'][$i])) {
                        continue;
                    }
                    $nomeOriginal = basename($arquivoUpload['name'][$i]);
                    $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
                    if (in_array($ext, $extensoesProibidas)) continue;
                    $tamanho = (int)($arquivoUpload['size'][$i] ?? 0);
                    $nomeSanitizado = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $nomeOriginal);
                    $novoNome = time() . '_' . substr(md5(uniqid((string)$i, true)), 0, 8) . '_' . $nomeSanitizado;
                    $destino = $diretorioUpload . '/' . $novoNome;
                    if (move_uploaded_file($arquivoUpload['tmp_name'][$i], $destino)) {
                        $resultado[] = [
                            'url'     => 'uploads/entregas/' . $novoNome,
                            'nome'    => $nomeOriginal,
                            'tipo'    => 'ARQUIVO',
                            'tamanho' => $tamanho
                        ];
                    }
                }
            } elseif (!empty($arquivoUpload['tmp_name']) && is_uploaded_file($arquivoUpload['tmp_name'])) {
                $nomeOriginal = basename($arquivoUpload['name']);
                $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
                if (!in_array($ext, $extensoesProibidas)) {
                    $tamanho = (int)($arquivoUpload['size'] ?? 0);
                    $nomeSanitizado = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $nomeOriginal);
                    $novoNome = time() . '_' . substr(md5(uniqid()), 0, 8) . '_' . $nomeSanitizado;
                    $destino = $diretorioUpload . '/' . $novoNome;
                    if (move_uploaded_file($arquivoUpload['tmp_name'], $destino)) {
                        $resultado[] = [
                            'url'     => 'uploads/entregas/' . $novoNome,
                            'nome'    => $nomeOriginal,
                            'tipo'    => 'ARQUIVO',
                            'tamanho' => $tamanho
                        ];
                    }
                }
            }
        }

        if (!empty($linkExterno)) {
            $listaLinks = is_array($linkExterno) ? $linkExterno : preg_split('/[\r\n,]+/', (string)$linkExterno);
            foreach ($listaLinks as $lnk) {
                $url = trim($lnk);
                if (!empty($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                    $host = parse_url($url, PHP_URL_HOST) ?: 'Link Externo';
                    $resultado[] = [
                        'url'     => $url,
                        'nome'    => $host,
                        'tipo'    => 'LINK',
                        'tamanho' => 0
                    ];
                }
            }
        }

        return $resultado;
    }

    /**
     * Salvar entrega com suporte a múltiplos arquivos/links e remoção de anexos
     */
    public static function salvarEntrega(
        int $atividadeId, 
        int $alunoId, 
        string $acao, // 'rascunho' ou 'entregar'
        $arquivoUpload = null, 
        $linkExterno = null, 
        ?string $comentario = null,
        array $removerAnexoIds = []
    ): array {
        self::garantirTabela();
        $db = Database::getConnection();

        // Buscar registro anterior se houver
        $entregaAtual = self::buscarPorAtividadeEAluno($atividadeId, $alunoId);
        $entregaId = $entregaAtual ? (int)$entregaAtual['id'] : 0;

        // Se ainda não existia entrega, cria registro inicial
        if (!$entregaAtual) {
            $stmtInit = $db->prepare("
                INSERT INTO `atividades_entregas`
                    (atividade_id, aluno_id, status, comentario_aluno, data_anexo)
                VALUES (?, ?, 'PENDENTE', ?, NOW())
            ");
            $stmtInit->execute([$atividadeId, $alunoId, $comentario]);
            $entregaId = (int)$db->lastInsertId();
            $entregaAtual = self::buscarPorId($entregaId);
        }

        // 1. Remover anexos específicos se solicitado
        if (!empty($removerAnexoIds) && $entregaId > 0) {
            $inQ = implode(',', array_fill(0, count($removerAnexoIds), '?'));
            $params = array_merge([$entregaId], array_map('intval', $removerAnexoIds));
            $stmtSel = $db->prepare("SELECT arquivo_url FROM `atividade_entrega_anexos` WHERE `entrega_id` = ? AND `id` IN ($inQ)");
            $stmtSel->execute($params);
            foreach ($stmtSel->fetchAll(PDO::FETCH_COLUMN) as $u) {
                if ($u && !str_starts_with($u, 'http')) {
                    $p = dirname(__DIR__) . '/' . ltrim($u, '/');
                    if (file_exists($p) && is_file($p)) @unlink($p);
                }
            }
            $stmtDel = $db->prepare("DELETE FROM `atividade_entrega_anexos` WHERE `entrega_id` = ? AND `id` IN ($inQ)");
            $stmtDel->execute($params);
        }

        // 2. Processar novos uploads de arquivos e links
        $novosAnexos = self::processarMultiplosUploadsEntrega($arquivoUpload, $linkExterno);
        if (!empty($novosAnexos)) {
            $stmtIns = $db->prepare("
                INSERT INTO `atividade_entrega_anexos` (`entrega_id`, `arquivo_url`, `arquivo_nome`, `tipo`, `tamanho_bytes`)
                VALUES (?, ?, ?, ?, ?)
            ");
            foreach ($novosAnexos as $na) {
                $stmtIns->execute([$entregaId, $na['url'], $na['nome'], $na['tipo'] ?? 'ARQUIVO', (int)($na['tamanho'] ?? 0)]);
            }
        }

        // 3. Verificar todos os anexos remanescentes desta entrega
        $stmtAnexosRem = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE `entrega_id` = ? ORDER BY id ASC");
        $stmtAnexosRem->execute([$entregaId]);
        $anexosRemanescentes = $stmtAnexosRem->fetchAll();

        $temAnexos = !empty($anexosRemanescentes);
        $primAnexo = $temAnexos ? $anexosRemanescentes[0] : null;
        $primUrl = $primAnexo['arquivo_url'] ?? null;
        $primNome = $primAnexo['arquivo_nome'] ?? null;

        $comentario = ($comentario !== null) ? trim($comentario) : ($entregaAtual['comentario_aluno'] ?? null);

        // Definir status com base na ação e se possui arquivos
        if ($acao === 'entregar') {
            $status = 'ENTREGUE';
            $dataEnvio = date('Y-m-d H:i:s');
            $dataAnexo = $entregaAtual['data_anexo'] ?? date('Y-m-d H:i:s');
        } else {
            // Rascunho
            $status = $temAnexos ? 'ANEXADO_NAO_ENVIADO' : 'PENDENTE';
            $dataEnvio = null;
            $dataAnexo = $temAnexos ? date('Y-m-d H:i:s') : null;
        }

        $stmtUp = $db->prepare("
            UPDATE `atividades_entregas`
            SET status = ?,
                arquivo_url = ?,
                arquivo_nome = ?,
                comentario_aluno = ?,
                data_anexo = COALESCE(?, data_anexo),
                data_envio = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmtUp->execute([
            $status,
            $primUrl,
            $primNome,
            $comentario,
            $dataAnexo,
            $dataEnvio,
            $entregaId
        ]);

        return [
            'id'           => $entregaId,
            'status'       => $status,
            'arquivo_url'  => $primUrl,
            'arquivo_nome' => $primNome,
            'anexos'       => $anexosRemanescentes,
            'data_envio'   => $dataEnvio
        ];
    }

    /**
     * Cancelar envio (permite ao aluno voltar para Rascunho para corrigir antes do prazo)
     */
    public static function cancelarEntrega(int $atividadeId, int $alunoId): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $entrega = self::buscarPorAtividadeEAluno($atividadeId, $alunoId);
        if (!$entrega) return false;

        $novoStatus = !empty($entrega['arquivo_url']) ? 'ANEXADO_NAO_ENVIADO' : 'PENDENTE';

        $stmt = $db->prepare("
            UPDATE `atividades_entregas`
            SET status = ?,
                data_envio = NULL,
                updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$novoStatus, $entrega['id']]);
    }

    /**
     * Remover anexo do aluno (específico ou todos)
     */
    public static function removerAnexo(int $atividadeId, int $alunoId, ?int $anexoId = null): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $entrega = self::buscarPorAtividadeEAluno($atividadeId, $alunoId);
        if (!$entrega) return false;
        $entregaId = (int)$entrega['id'];

        if ($anexoId && $anexoId > 0) {
            $stmtAx = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE id = ? AND entrega_id = ?");
            $stmtAx->execute([$anexoId, $entregaId]);
            $anx = $stmtAx->fetch();
            if ($anx) {
                if (!empty($anx['arquivo_url']) && !str_starts_with($anx['arquivo_url'], 'http')) {
                    $caminho = dirname(__DIR__) . '/' . ltrim($anx['arquivo_url'], '/');
                    if (file_exists($caminho)) @unlink($caminho);
                }
                $delAx = $db->prepare("DELETE FROM `atividade_entrega_anexos` WHERE id = ?");
                $delAx->execute([$anexoId]);
            }

            // Verificar se ainda restam anexos
            $stmtRestantes = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE entrega_id = ? ORDER BY id ASC");
            $stmtRestantes->execute([$entregaId]);
            $restantes = $stmtRestantes->fetchAll();

            if (!empty($restantes)) {
                $primeiro = $restantes[0];
                $stmtUp = $db->prepare("UPDATE `atividades_entregas` SET arquivo_url = ?, arquivo_nome = ?, updated_at = NOW() WHERE id = ?");
                return $stmtUp->execute([$primeiro['arquivo_url'], $primeiro['arquivo_nome'], $entregaId]);
            } else {
                $stmtUp = $db->prepare("
                    UPDATE `atividades_entregas`
                    SET arquivo_url = NULL,
                        arquivo_nome = NULL,
                        status = 'PENDENTE',
                        data_anexo = NULL,
                        data_envio = NULL,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                return $stmtUp->execute([$entregaId]);
            }
        }

        // Remover todos os anexos
        $stmtTodos = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE entrega_id = ?");
        $stmtTodos->execute([$entregaId]);
        foreach ($stmtTodos->fetchAll() as $ax) {
            if (!empty($ax['arquivo_url']) && !str_starts_with($ax['arquivo_url'], 'http')) {
                $caminho = dirname(__DIR__) . '/' . ltrim($ax['arquivo_url'], '/');
                if (file_exists($caminho)) @unlink($caminho);
            }
        }
        $db->prepare("DELETE FROM `atividade_entrega_anexos` WHERE entrega_id = ?")->execute([$entregaId]);

        // Se o arquivo_url da entrega principal não estava na tabela de anexos, apaga também
        if (!empty($entrega['arquivo_url']) && !str_starts_with($entrega['arquivo_url'], 'http')) {
            $caminho = dirname(__DIR__) . '/' . ltrim($entrega['arquivo_url'], '/');
            if (file_exists($caminho)) {
                @unlink($caminho);
            }
        }

        $stmt = $db->prepare("
            UPDATE `atividades_entregas`
            SET arquivo_url = NULL,
                arquivo_nome = NULL,
                status = 'PENDENTE',
                data_anexo = NULL,
                data_envio = NULL,
                updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$entregaId]);
    }

    /**
     * Listar todos os alunos da turma e suas respectivas entregas para uma atividade (Visão do Docente)
     */
    public static function listarEntregasPorAtividade(int $atividadeId, int $turmaId): array {
        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Buscar dados da atividade
        $stmtAtiv = $db->prepare("SELECT id, titulo, pontos, data_entrega FROM `atividades` WHERE id = ? LIMIT 1");
        $stmtAtiv->execute([$atividadeId]);
        $atividade = $stmtAtiv->fetch();
        if (!$atividade) return [];

        $prazoAtividade = !empty($atividade['data_entrega']) ? strtotime($atividade['data_entrega']) : null;

        // 2. Buscar todos os alunos matriculados com LEFT JOIN nas entregas
        $stmt = $db->prepare("
            SELECT 
                u.id AS aluno_id,
                u.nome AS aluno_nome,
                u.email AS aluno_email,
                u.matricula AS aluno_matricula,
                u.avatar AS aluno_avatar,
                e.id AS entrega_id,
                COALESCE(e.status, 'PENDENTE') AS status,
                e.arquivo_url,
                e.arquivo_nome,
                e.comentario_aluno,
                e.nota,
                e.feedback_professor,
                e.data_anexo,
                e.data_envio,
                e.data_avaliacao,
                e.updated_at
            FROM `matriculas` m
            JOIN `usuarios` u ON u.id = m.aluno_id
            LEFT JOIN `atividades_entregas` e ON e.aluno_id = u.id AND e.atividade_id = ?
            WHERE m.turma_id = ?
            ORDER BY 
                CASE 
                    WHEN e.status = 'ENTREGUE' THEN 1
                    WHEN e.status = 'DEVOLVIDO' THEN 2
                    WHEN e.status = 'ANEXADO_NAO_ENVIADO' THEN 3
                    ELSE 4
                END ASC,
                u.nome ASC
        ");
        $stmt->execute([$atividadeId, $turmaId]);
        $alunos = $stmt->fetchAll();

        // Carregar múltiplos anexos de todas as entregas encontradas
        $entregaIds = array_values(array_filter(array_map('intval', array_column($alunos, 'entrega_id'))));
        $anexosPorEntrega = [];
        if (!empty($entregaIds)) {
            $inQ = implode(',', array_fill(0, count($entregaIds), '?'));
            $stmtAx = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE `entrega_id` IN ($inQ) ORDER BY id ASC");
            $stmtAx->execute($entregaIds);
            foreach ($stmtAx->fetchAll() as $ax) {
                $anexosPorEntrega[(int)$ax['entrega_id']][] = $ax;
            }
        }

        // Adicionar cálculo de atraso, anexos e formatação
        foreach ($alunos as &$aluno) {
            $eId = (int)($aluno['entrega_id'] ?? 0);
            $anexos = $anexosPorEntrega[$eId] ?? [];
            if (empty($anexos) && !empty($aluno['arquivo_url'])) {
                $anexos[] = [
                    'id'          => 0,
                    'entrega_id'  => $eId,
                    'arquivo_url' => $aluno['arquivo_url'],
                    'arquivo_nome'=> $aluno['arquivo_nome'] ?: 'Arquivo da Entrega',
                    'tipo'        => (str_starts_with($aluno['arquivo_url'], 'http://') || str_starts_with($aluno['arquivo_url'], 'https://')) ? 'LINK' : 'ARQUIVO'
                ];
            }
            $aluno['anexos'] = $anexos;

            $aluno['entregue_com_atraso'] = false;
            if (!empty($aluno['data_envio']) && $prazoAtividade !== null) {
                if (strtotime($aluno['data_envio']) > $prazoAtividade) {
                    $aluno['entregue_com_atraso'] = true;
                }
            }
        }
        unset($aluno);

        return $alunos;
    }

    /**
     * Resumo das entregas para todas as atividades de uma turma (para exibir contadores nos cards)
     */
    public static function obterResumoEntregasTurma(int $turmaId): array {
        self::garantirTabela();
        $db = Database::getConnection();

        // Total de alunos matriculados na turma
        $stmtTotal = $db->prepare("SELECT COUNT(*) FROM `matriculas` WHERE turma_id = ?");
        $stmtTotal->execute([$turmaId]);
        $totalAlunosTurma = (int)$stmtTotal->fetchColumn();

        // Entregas agrupadas por atividade
        $stmt = $db->prepare("
            SELECT 
                a.id AS atividade_id,
                COUNT(CASE WHEN e.status = 'ENTREGUE' THEN 1 END) AS total_entregues,
                COUNT(CASE WHEN e.status = 'DEVOLVIDO' THEN 1 END) AS total_avaliados,
                COUNT(CASE WHEN e.status = 'ANEXADO_NAO_ENVIADO' THEN 1 END) AS total_anexados_sem_envio,
                COUNT(e.id) AS total_com_registro
            FROM `atividades` a
            LEFT JOIN `atividades_entregas` e ON e.atividade_id = a.id
            WHERE a.turma_id = ?
            GROUP BY a.id
        ");
        $stmt->execute([$turmaId]);
        $rows = $stmt->fetchAll();

        $resumo = [];
        foreach ($rows as $r) {
            $totalConcluidos = (int)$r['total_entregues'] + (int)$r['total_avaliados'];
            $anexadosSemEnvio = (int)$r['total_anexados_sem_envio'];
            $pendentes = max(0, $totalAlunosTurma - $totalConcluidos - $anexadosSemEnvio);

            $resumo[$r['atividade_id']] = [
                'total_alunos'             => $totalAlunosTurma,
                'entregues'                => $totalConcluidos,
                'anexados_nao_enviados'    => $anexadosSemEnvio,
                'pendentes'                => $pendentes,
                'avaliados'                => (int)$r['total_avaliados']
            ];
        }

        return $resumo;
    }

    /**
     * Lançar nota e feedback do docente para o aluno
     */
    public static function lancarNotaEFeedback(int $entregaId, ?float $nota, ?string $feedback): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $stmt = $db->prepare("
            UPDATE `atividades_entregas`
            SET nota = ?,
                feedback_professor = ?,
                status = 'DEVOLVIDO',
                data_avaliacao = NOW(),
                updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$nota, $feedback ? trim($feedback) : null, $entregaId]);
    }

    /**
     * Lançar nota diretamente pelo aluno_id e atividade_id (cria registro se ainda não existia)
     */
    public static function lancarNotaPorAlunoEAtividade(int $atividadeId, int $alunoId, ?float $nota, ?string $feedback): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $stmt = $db->prepare("
            INSERT INTO `atividades_entregas`
                (atividade_id, aluno_id, status, nota, feedback_professor, data_avaliacao)
            VALUES (?, ?, 'DEVOLVIDO', ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                nota = VALUES(nota),
                feedback_professor = VALUES(feedback_professor),
                status = 'DEVOLVIDO',
                data_avaliacao = NOW(),
                updated_at = NOW()
        ");
        return $stmt->execute([$atividadeId, $alunoId, $nota, $feedback ? trim($feedback) : null]);
    }

    /**
     * Adicionar comentário particular na entrega (conversa entre aluno e professor)
     */
    public static function adicionarComentario(int $entregaId, int $usuarioId, string $mensagem): int {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO `atividade_entrega_comentarios` (`entrega_id`, `usuario_id`, `mensagem`, `created_at`)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$entregaId, $usuarioId, trim($mensagem)]);
        return (int)$db->lastInsertId();
    }

    /**
     * Listar comentários particulares de uma entrega
     */
    public static function listarComentarios(int $entregaId): array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT c.*, u.nome AS usuario_nome, u.email AS usuario_email, u.avatar AS usuario_avatar, u.tipo AS usuario_tipo
            FROM `atividade_entrega_comentarios` c
            JOIN `usuarios` u ON u.id = c.usuario_id
            WHERE c.entrega_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$entregaId]);
        return $stmt->fetchAll();
    }

    /**
     * Obter matriz completa do Quadro de Notas (Gradebook) da turma
     * Alunos x Atividades com totais, médias e status
     */
    public static function obterQuadroNotasTurma(int $turmaId): array {
        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Alunos da turma
        $alunos = Turma::listarAlunos($turmaId);

        // 2. Atividades avaliativas da turma
        $stmtAtiv = $db->prepare("
            SELECT id, titulo, pontos, data_entrega, tipo 
            FROM atividades 
            WHERE turma_id = ? AND tipo = 'ATIVIDADE' AND pontos > 0
            ORDER BY created_at ASC
        ");
        $stmtAtiv->execute([$turmaId]);
        $atividades = $stmtAtiv->fetchAll();

        // 3. Entregas e notas registradas
        $stmtEnt = $db->prepare("
            SELECT e.aluno_id, e.atividade_id, e.nota, e.status, e.feedback_professor, e.data_envio, e.data_avaliacao, e.id AS entrega_id
            FROM atividades_entregas e
            JOIN atividades a ON a.id = e.atividade_id
            WHERE a.turma_id = ?
        ");
        $stmtEnt->execute([$turmaId]);
        $linhas = $stmtEnt->fetchAll();

        $matriz = [];
        foreach ($linhas as $l) {
            $matriz[(int)$l['aluno_id']][(int)$l['atividade_id']] = $l;
        }

        $totalPontosPossiveis = 0.0;
        foreach ($atividades as $a) {
            $totalPontosPossiveis += (float)$a['pontos'];
        }

        return [
            'alunos' => $alunos,
            'atividades' => $atividades,
            'matriz' => $matriz,
            'total_pontos_possiveis' => $totalPontosPossiveis
        ];
    }

    /**
     * Obter contagem rápida de pendências do aluno para exibir badge no menu/aba superior
     */
    public static function contarTarefasPendentesAluno(int $alunoId): int {
        if ($alunoId <= 0) return 0;
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM turmas t
            JOIN matriculas m ON m.turma_id = t.id AND m.aluno_id = ?
            JOIN atividades a ON a.turma_id = t.id AND a.tipo = 'ATIVIDADE'
            LEFT JOIN atividades_entregas e ON e.atividade_id = a.id AND e.aluno_id = ?
            WHERE (t.status = 'ATIVA' OR t.status IS NULL)
              AND (e.status IS NULL OR (e.status != 'ENTREGUE' AND e.status != 'DEVOLVIDO'))
        ");
        $stmt->execute([$alunoId, $alunoId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Obter todas as tarefas do aluno em todas as turmas (Central 'Para Fazer')
     * Agrupadas no estilo Google Classroom:
     * - 'atribuidas': Sem data de entrega, Hoje, Esta semana, Próxima semana, Mais tarde
     * - 'pendentes': Esta semana, Semana passada, Mais antigas
     * - 'concluidas': Esta semana, Semana passada, Mais antigas, Sem data de entrega
     */
    public static function obterTarefasDoAluno(int $alunoId, ?int $filtroTurmaId = null): array {
        Turma::expurgarTurmasArquivadas();
        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Obter lista de turmas em que o aluno está matriculado para o filtro (apenas turmas ATIVAS)
        $stmtTurmas = $db->prepare("
            SELECT DISTINCT t.id, t.nome, t.codigo, t.cor_tema
            FROM turmas t
            JOIN matriculas m ON m.turma_id = t.id AND m.aluno_id = ?
            WHERE (t.status = 'ATIVA' OR t.status IS NULL)
            ORDER BY t.nome ASC
        ");
        $stmtTurmas->execute([$alunoId]);
        $turmasFiltro = $stmtTurmas->fetchAll();

        // 2. Query de atividades (apenas de turmas ATIVAS)
        $sql = "
            SELECT a.id, a.turma_id, a.tipo, a.titulo, a.descricao, a.pontos, a.data_entrega,
                   COALESCE(a.bloquear_apos_prazo, 0) AS bloquear_apos_prazo,
                   t.nome AS turma_nome, t.codigo AS turma_codigo, t.cor_tema AS turma_cor,
                   e.id AS entrega_id, e.status AS entrega_status, e.nota AS entrega_nota,
                   e.data_envio, e.data_avaliacao
            FROM turmas t
            JOIN matriculas m ON m.turma_id = t.id AND m.aluno_id = ?
            JOIN atividades a ON a.turma_id = t.id AND a.tipo = 'ATIVIDADE'
            LEFT JOIN atividades_entregas e ON e.atividade_id = a.id AND e.aluno_id = ?
            WHERE (t.status = 'ATIVA' OR t.status IS NULL)
        ";
        $params = [$alunoId, $alunoId];

        if ($filtroTurmaId !== null && $filtroTurmaId > 0) {
            $sql .= " AND t.id = ? ";
            $params[] = $filtroTurmaId;
        }

        $sql .= " ORDER BY COALESCE(a.data_entrega, '9999-12-31') ASC, a.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $todas = $stmt->fetchAll();

        $agora = date('Y-m-d H:i:s');
        $hoje = date('Y-m-d');
        $fimHoje = date('Y-m-d 23:59:59');
        $fimEstaSemana = date('Y-m-d 23:59:59', strtotime('sunday this week'));
        $inicioProxSemana = date('Y-m-d 00:00:00', strtotime('monday next week'));
        $fimProxSemana = date('Y-m-d 23:59:59', strtotime('sunday next week'));

        $inicioEstaSemana = date('Y-m-d 00:00:00', strtotime('monday this week'));
        $inicioSemanaPassada = date('Y-m-d 00:00:00', strtotime('monday last week'));
        $fimSemanaPassada = date('Y-m-d 23:59:59', strtotime('sunday last week'));

        $gruposAtribuidas = [
            'sem_prazo'      => [],
            'hoje'           => [],
            'esta_semana'    => [],
            'proxima_semana' => [],
            'mais_tarde'     => []
        ];

        $gruposPendentes = [
            'esta_semana'    => [],
            'semana_passada' => [],
            'mais_antigas'   => []
        ];

        $gruposConcluidas = [
            'esta_semana'    => [],
            'semana_passada' => [],
            'mais_antigas'   => [],
            'sem_prazo'      => []
        ];

        $flatAtribuidas = [];
        $flatPendentes = [];
        $flatConcluidas = [];

        foreach ($todas as &$ativ) {
            $status = $ativ['entrega_status'] ?? 'PENDENTE';
            $prazo = $ativ['data_entrega'];
            $isExpirado = (!empty($prazo) && $prazo < $agora);
            $isBloqueado = ($isExpirado && !empty($ativ['bloquear_apos_prazo']));
            $ativ['prazo_expirado'] = $isExpirado;
            $ativ['bloqueado_envio'] = $isBloqueado;

            // Formatação amigável de prazo
            if (empty($prazo)) {
                $ativ['prazo_formatado'] = 'Sem data de entrega';
                $ativ['prazo_badge_tipo'] = 'sem_prazo';
            } else {
                $dataPrazoYmd = date('Y-m-d', strtotime($prazo));
                $horaPrazo = date('H:i', strtotime($prazo));
                if ($dataPrazoYmd === $hoje) {
                    $ativ['prazo_formatado'] = "Hoje às {$horaPrazo}";
                    $ativ['prazo_badge_tipo'] = 'hoje';
                } elseif ($dataPrazoYmd === date('Y-m-d', strtotime('+1 day'))) {
                    $ativ['prazo_formatado'] = "Amanhã às {$horaPrazo}";
                    $ativ['prazo_badge_tipo'] = 'amanha';
                } else {
                    $ativ['prazo_formatado'] = date('d/m/Y \à\s H:i', strtotime($prazo));
                    $ativ['prazo_badge_tipo'] = 'padrao';
                }
            }

            if ($status === 'ENTREGUE' || $status === 'DEVOLVIDO') {
                $flatConcluidas[] = $ativ;
                if (empty($prazo)) {
                    $gruposConcluidas['sem_prazo'][] = $ativ;
                } elseif ($prazo >= $inicioEstaSemana) {
                    $gruposConcluidas['esta_semana'][] = $ativ;
                } elseif ($prazo >= $inicioSemanaPassada && $prazo <= $fimSemanaPassada) {
                    $gruposConcluidas['semana_passada'][] = $ativ;
                } else {
                    $gruposConcluidas['mais_antigas'][] = $ativ;
                }
            } else {
                // Não entregue
                if ($isExpirado) {
                    $flatPendentes[] = $ativ;
                    if ($prazo >= $inicioEstaSemana) {
                        $gruposPendentes['esta_semana'][] = $ativ;
                    } elseif ($prazo >= $inicioSemanaPassada && $prazo <= $fimSemanaPassada) {
                        $gruposPendentes['semana_passada'][] = $ativ;
                    } else {
                        $gruposPendentes['mais_antigas'][] = $ativ;
                    }
                } else {
                    $flatAtribuidas[] = $ativ;
                    if (empty($prazo)) {
                        $gruposAtribuidas['sem_prazo'][] = $ativ;
                    } elseif (date('Y-m-d', strtotime($prazo)) === $hoje) {
                        $gruposAtribuidas['hoje'][] = $ativ;
                    } elseif ($prazo <= $fimEstaSemana) {
                        $gruposAtribuidas['esta_semana'][] = $ativ;
                    } elseif ($prazo >= $inicioProxSemana && $prazo <= $fimProxSemana) {
                        $gruposAtribuidas['proxima_semana'][] = $ativ;
                    } else {
                        $gruposAtribuidas['mais_tarde'][] = $ativ;
                    }
                }
            }
        }
        unset($ativ);

        return [
            'turmas_filtro'    => $turmasFiltro,
            'filtro_turma_id'  => $filtroTurmaId,
            'total'            => count($todas),
            'total_atribuidas' => count($flatAtribuidas),
            'total_pendentes'  => count($flatPendentes),
            'total_concluidas' => count($flatConcluidas),
            // Grupos por período (Classroom style)
            'agrupado_atribuidas' => [
                'sem_prazo'      => ['titulo' => 'Sem data de entrega', 'itens' => $gruposAtribuidas['sem_prazo']],
                'hoje'           => ['titulo' => 'Para Hoje',           'itens' => $gruposAtribuidas['hoje']],
                'esta_semana'    => ['titulo' => 'Esta semana',         'itens' => $gruposAtribuidas['esta_semana']],
                'proxima_semana' => ['titulo' => 'Próxima semana',      'itens' => $gruposAtribuidas['proxima_semana']],
                'mais_tarde'     => ['titulo' => 'Mais tarde',          'itens' => $gruposAtribuidas['mais_tarde']],
            ],
            'agrupado_pendentes' => [
                'esta_semana'    => ['titulo' => 'Esta semana',         'itens' => $gruposPendentes['esta_semana']],
                'semana_passada' => ['titulo' => 'Semana passada',      'itens' => $gruposPendentes['semana_passada']],
                'mais_antigas'   => ['titulo' => 'Mais antigas',        'itens' => $gruposPendentes['mais_antigas']],
            ],
            'agrupado_concluidas' => [
                'esta_semana'    => ['titulo' => 'Esta semana',         'itens' => $gruposConcluidas['esta_semana']],
                'semana_passada' => ['titulo' => 'Semana passada',      'itens' => $gruposConcluidas['semana_passada']],
                'mais_antigas'   => ['titulo' => 'Mais antigas',        'itens' => $gruposConcluidas['mais_antigas']],
                'sem_prazo'      => ['titulo' => 'Sem data de entrega', 'itens' => $gruposConcluidas['sem_prazo']],
            ],
            // Listas flat preservadas
            'atribuidas' => $flatAtribuidas,
            'pendentes'  => $flatPendentes,
            'concluidas' => $flatConcluidas
        ];
    }

    /**
     * Obter tarefas de todas as turmas do docente que requerem correção ('Para Corrigir')
     */
    public static function obterTarefasParaCorrigirDoDocente(int $docenteId, string $tipoUsuario = 'PROFESSOR', ?int $filtroTurmaId = null): array {
        Turma::expurgarTurmasArquivadas();
        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Obter lista de turmas para o filtro de turmas do docente / administrador
        if ($tipoUsuario === 'ADMIN') {
            $stmtTurmas = $db->query("
                SELECT DISTINCT t.id, t.nome, t.codigo, t.cor_tema
                FROM turmas t
                WHERE (t.status = 'ATIVA' OR t.status IS NULL)
                ORDER BY t.nome ASC
            ");
            $turmasFiltro = $stmtTurmas->fetchAll();
        } else {
            $stmtTurmas = $db->prepare("
                SELECT DISTINCT t.id, t.nome, t.codigo, t.cor_tema
                FROM turmas t
                WHERE (t.status = 'ATIVA' OR t.status IS NULL)
                  AND (
                      t.professor_id = :docenteId1 
                      OR EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = :docenteId2)
                  )
                ORDER BY t.nome ASC
            ");
            $stmtTurmas->bindValue(':docenteId1', $docenteId, PDO::PARAM_INT);
            $stmtTurmas->bindValue(':docenteId2', $docenteId, PDO::PARAM_INT);
            $stmtTurmas->execute();
            $turmasFiltro = $stmtTurmas->fetchAll();
        }

        // 2. Query de atividades
        $sql = "
            SELECT a.id, a.turma_id, a.tipo, a.titulo, a.pontos, a.data_entrega, a.created_at,
                   t.nome AS turma_nome, t.codigo AS turma_codigo, t.cor_tema AS turma_cor,
                   (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id) AS total_alunos,
                   (SELECT COUNT(*) FROM atividades_entregas e WHERE e.atividade_id = a.id AND e.status = 'ENTREGUE' AND e.nota IS NULL) AS entregues_aguardando,
                   (SELECT COUNT(*) FROM atividades_entregas e WHERE e.atividade_id = a.id AND (e.status = 'DEVOLVIDO' OR e.nota IS NOT NULL)) AS avaliados,
                   (SELECT COUNT(*) FROM atividades_entregas e WHERE e.atividade_id = a.id AND e.status = 'ANEXADO_NAO_ENVIADO') AS anexados_sem_envio
            FROM atividades a
            JOIN turmas t ON t.id = a.turma_id
            WHERE a.tipo = 'ATIVIDADE'
              AND (t.status = 'ATIVA' OR t.status IS NULL)
        ";

        if ($tipoUsuario !== 'ADMIN') {
            $sql .= " AND (
                t.professor_id = :docenteId1 
                OR EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = :docenteId2)
            )";
        }

        if ($filtroTurmaId !== null && $filtroTurmaId > 0) {
            $sql .= " AND t.id = :filtroTurmaId";
        }

        $sql .= " ORDER BY a.created_at DESC";

        $stmt = $db->prepare($sql);
        if ($tipoUsuario !== 'ADMIN') {
            $stmt->bindValue(':docenteId1', $docenteId, PDO::PARAM_INT);
            $stmt->bindValue(':docenteId2', $docenteId, PDO::PARAM_INT);
        }
        if ($filtroTurmaId !== null && $filtroTurmaId > 0) {
            $stmt->bindValue(':filtroTurmaId', $filtroTurmaId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $atividades = $stmt->fetchAll();

        // Categorizar em:
        // 1. 'precisa_corrigir': atividades que têm entregas aguardando nota
        // 2. 'corrigidas': todas as entregas já foram avaliadas
        $precisaCorrigir = [];
        $corrigidas = [];

        foreach ($atividades as $ativ) {
            if ((int)$ativ['entregues_aguardando'] > 0) {
                $precisaCorrigir[] = $ativ;
            } else {
                $corrigidas[] = $ativ;
            }
        }

        return [
            'precisa_corrigir' => $precisaCorrigir,
            'corrigidas'       => $corrigidas,
            'todas'            => $atividades,
            'turmas_filtro'    => $turmasFiltro
        ];
    }

    /**
     * Conta de forma rápida quantas atividades possuem envios pendentes de correção para o docente
     */
    public static function contarTarefasPendentesDocente(int $docenteId, string $tipoUsuario = 'PROFESSOR'): int {
        self::garantirTabela();
        $db = Database::getConnection();

        $sql = "
            SELECT COUNT(DISTINCT a.id)
            FROM atividades a
            JOIN turmas t ON t.id = a.turma_id
            JOIN atividades_entregas e ON e.atividade_id = a.id AND e.status = 'ENTREGUE' AND e.nota IS NULL
            WHERE a.tipo = 'ATIVIDADE'
              AND (t.status = 'ATIVA' OR t.status IS NULL)
        ";

        if ($tipoUsuario !== 'ADMIN') {
            $sql .= " AND (
                t.professor_id = :docenteId1 
                OR EXISTS (SELECT 1 FROM turmas_professores tp WHERE tp.turma_id = t.id AND tp.professor_id = :docenteId2)
            )";
        }

        $stmt = $db->prepare($sql);
        if ($tipoUsuario !== 'ADMIN') {
            $stmt->bindValue(':docenteId1', $docenteId, PDO::PARAM_INT);
            $stmt->bindValue(':docenteId2', $docenteId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }
}
