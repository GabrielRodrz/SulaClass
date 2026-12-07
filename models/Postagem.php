<?php
/**
 * ==============================================================================
 * Model: Postagem & Mural & Atividades
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';

class Postagem {

    private static bool $tabelaAtividadesVerificada = false;

    /**
     * Garante colunas de arquivo na tabela de atividades
     */
    public static function garantirTabelaAtividades(): void {
        if (self::$tabelaAtividadesVerificada) {
            return;
        }

        try {
            $db = Database::getConnection();
            $colsUrl = $db->query("SHOW COLUMNS FROM `atividades` LIKE 'arquivo_url'")->fetchAll();
            if (empty($colsUrl)) {
                $db->exec("ALTER TABLE `atividades` ADD COLUMN `arquivo_url` VARCHAR(500) NULL AFTER `data_entrega`");
            }

            $colsNome = $db->query("SHOW COLUMNS FROM `atividades` LIKE 'arquivo_nome'")->fetchAll();
            if (empty($colsNome)) {
                $db->exec("ALTER TABLE `atividades` ADD COLUMN `arquivo_nome` VARCHAR(255) NULL AFTER `arquivo_url`");
            }

            $colsBloqueio = $db->query("SHOW COLUMNS FROM `atividades` LIKE 'bloquear_apos_prazo'")->fetchAll();
            if (empty($colsBloqueio)) {
                $db->exec("ALTER TABLE `atividades` ADD COLUMN `bloquear_apos_prazo` TINYINT(1) NOT NULL DEFAULT 0 AFTER `data_entrega`");
            }

            // Garante tabela de múltiplos anexos da atividade / material / pergunta
            $db->exec("
                CREATE TABLE IF NOT EXISTS `atividade_anexos` (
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
            ");

            // Sincroniza anexos legados da tabela atividades para atividade_anexos
            $db->exec("
                INSERT INTO `atividade_anexos` (`atividade_id`, `arquivo_url`, `arquivo_nome`, `tipo`)
                SELECT a.id, a.arquivo_url, COALESCE(NULLIF(a.arquivo_nome, ''), 'Anexo'),
                       IF(a.arquivo_url LIKE 'http://%' OR a.arquivo_url LIKE 'https://%', 'LINK', 'ARQUIVO')
                FROM `atividades` a
                LEFT JOIN `atividade_anexos` aa ON aa.atividade_id = a.id
                WHERE a.arquivo_url IS NOT NULL AND a.arquivo_url != '' AND aa.id IS NULL
            ");

            self::$tabelaAtividadesVerificada = true;
        } catch (Exception $e) {
            error_log("Erro em Postagem::garantirTabelaAtividades: " . $e->getMessage());
        }
    }

    /**
     * Listar mensagens do mural da turma.
     * Traz dados de expiração de gravações vinculadas via LEFT JOIN,
     * para que a view possa exibir o badge de countdown e ocultar posts expirados para alunos.
     */
    public static function listarPorTurma(int $turmaId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT m.*,
                   u.nome AS autor_nome, u.avatar AS autor_avatar, u.tipo AS autor_tipo,
                   g.id AS gravacao_id,
                   g.origem AS gravacao_origem,
                   g.data_aula AS gravacao_data_aula,
                   CASE WHEN g.id IS NOT NULL AND g.origem = 'CONFERENCIAWEB'
                        THEN DATEDIFF(DATE_ADD(g.data_aula, INTERVAL 30 DAY), CURDATE())
                        ELSE NULL END AS gravacao_dias_ate_expirar
            FROM mural_postagens m
            JOIN usuarios u ON u.id = m.usuario_id
            LEFT JOIN turma_gravacoes g
                   ON g.excluida_em IS NULL
                  AND m.anexo_url REGEXP CONCAT('assistir_gravacao\\.php\\\\?id=', g.id, '($|&)')
            WHERE m.turma_id = ?
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([$turmaId]);
        return $stmt->fetchAll();
    }

    /**
     * Buscar uma postagem por ID
     */
    public static function buscarPorId(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM mural_postagens WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Inserir nova mensagem no mural (retorna o ID da postagem criada)
     */
    public static function criar(int $turmaId, int $usuarioId, string $conteudo, ?string $titulo = null, string $tipo = 'AVISO', ?string $anexoUrl = null): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO mural_postagens (turma_id, usuario_id, titulo, conteudo, tipo, anexo_url)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$turmaId, $usuarioId, $titulo, $conteudo, $tipo, $anexoUrl]);
        return (int)$db->lastInsertId();
    }

    /**
     * Atualizar mensagem/aviso do mural
     */
    public static function atualizar(int $id, string $conteudo, ?string $titulo = null, ?string $anexoUrl = null): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE mural_postagens 
            SET conteudo = ?,
                titulo = ?,
                anexo_url = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$conteudo, $titulo, $anexoUrl, $id]);
    }

    /**
     * Excluir mensagem do mural e seus comentários associados
     */
    public static function excluir(int $id): bool {
        $db = Database::getConnection();
        // Limpar comentários da postagem antes de excluir o aviso
        try {
            $db->prepare("DELETE FROM `mural_comentarios` WHERE `postagem_id` = ?")->execute([$id]);
        } catch (\Throwable $e) {}

        $stmt = $db->prepare("DELETE FROM mural_postagens WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Listar atividades da turma com todos os seus múltiplos anexos
     */
    public static function listarAtividades(int $turmaId): array {
        self::garantirTabelaAtividades();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT a.*, tp.nome AS topico_nome, tp.ordem AS topico_ordem
            FROM atividades a
            LEFT JOIN topicos tp ON tp.id = a.topico_id
            WHERE a.turma_id = ? 
            ORDER BY COALESCE(tp.ordem, 9999) ASC, a.created_at DESC
        ");
        $stmt->execute([$turmaId]);
        $atividades = $stmt->fetchAll();

        if (empty($atividades)) {
            return [];
        }

        $ativIds = array_column($atividades, 'id');
        $inQuery = implode(',', array_fill(0, count($ativIds), '?'));
        $stmtAnexos = $db->prepare("
            SELECT * FROM `atividade_anexos`
            WHERE `atividade_id` IN ($inQuery)
            ORDER BY id ASC
        ");
        $stmtAnexos->execute($ativIds);
        $todosAnexos = $stmtAnexos->fetchAll();

        $anexosPorAtiv = [];
        foreach ($todosAnexos as $ax) {
            $anexosPorAtiv[(int)$ax['atividade_id']][] = $ax;
        }

        foreach ($atividades as &$ativ) {
            $idAtiv = (int)$ativ['id'];
            $anexos = $anexosPorAtiv[$idAtiv] ?? [];
            // Fallback para arquivo_url legado caso ainda não esteja em atividade_anexos
            if (empty($anexos) && !empty($ativ['arquivo_url'])) {
                $anexos[] = [
                    'id'           => 0,
                    'atividade_id' => $idAtiv,
                    'arquivo_url'  => $ativ['arquivo_url'],
                    'arquivo_nome' => $ativ['arquivo_nome'] ?: 'Material Anexo',
                    'tipo'         => (str_starts_with($ativ['arquivo_url'], 'http://') || str_starts_with($ativ['arquivo_url'], 'https://')) ? 'LINK' : 'ARQUIVO',
                    'tamanho_bytes'=> 0
                ];
            }
            $ativ['anexos'] = $anexos;
        }
        unset($ativ);

        return $atividades;
    }

    /**
     * Buscar uma atividade por ID com todos os anexos
     */
    public static function buscarAtividadePorId(int $id): ?array {
        self::garantirTabelaAtividades();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT a.*, tp.nome AS topico_nome
            FROM atividades a
            LEFT JOIN topicos tp ON tp.id = a.topico_id
            WHERE a.id = ? 
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $stmtAnexos = $db->prepare("SELECT * FROM `atividade_anexos` WHERE `atividade_id` = ? ORDER BY id ASC");
        $stmtAnexos->execute([$id]);
        $anexos = $stmtAnexos->fetchAll();

        if (empty($anexos) && !empty($row['arquivo_url'])) {
            $anexos[] = [
                'id'           => 0,
                'atividade_id' => (int)$id,
                'arquivo_url'  => $row['arquivo_url'],
                'arquivo_nome' => $row['arquivo_nome'] ?: 'Material Anexo',
                'tipo'         => (str_starts_with($row['arquivo_url'], 'http://') || str_starts_with($row['arquivo_url'], 'https://')) ? 'LINK' : 'ARQUIVO',
                'tamanho_bytes'=> 0
            ];
        }

        $row['anexos'] = $anexos;
        return $row;
    }

    /**
     * Listar apenas os anexos de uma atividade
     */
    public static function listarAnexosPorAtividade(int $atividadeId): array {
        self::garantirTabelaAtividades();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM `atividade_anexos` WHERE `atividade_id` = ? ORDER BY id ASC");
        $stmt->execute([$atividadeId]);
        return $stmt->fetchAll();
    }

    /**
     * Criar atividade com suporte a múltiplos arquivos anexos e links
     */
    public static function criarAtividade(
        int $turmaId, 
        string $titulo, 
        ?string $descricao, 
        float $pontos, 
        ?string $dataEntrega, 
        ?string $arquivoUrl = null, 
        ?string $arquivoNome = null,
        string $tipo = 'ATIVIDADE',
        ?int $topicoId = null,
        int $bloquearAposPrazo = 0,
        array $multiplosAnexos = []
    ): int {
        self::garantirTabelaAtividades();
        $db = Database::getConnection();

        // Se foram passados múltiplos anexos, pega o primeiro como primário para compatibilidade
        if (!empty($multiplosAnexos)) {
            $primeiro = $multiplosAnexos[0];
            $arquivoUrl = $primeiro['url'] ?? $arquivoUrl;
            $arquivoNome = $primeiro['nome'] ?? $arquivoNome;
        }

        $stmt = $db->prepare("
            INSERT INTO `atividades` (`turma_id`, `tipo`, `topico_id`, `titulo`, `descricao`, `pontos`, `data_entrega`, `bloquear_apos_prazo`, `arquivo_url`, `arquivo_nome`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $topicoVal = ($topicoId && $topicoId > 0) ? $topicoId : null;
        $stmt->execute([$turmaId, $tipo, $topicoVal, $titulo, $descricao, $pontos, $dataEntrega, $bloquearAposPrazo, $arquivoUrl, $arquivoNome]);
        $atividadeId = (int)$db->lastInsertId();

        // Inserir todos os anexos na tabela atividade_anexos
        if (!empty($multiplosAnexos)) {
            self::salvarAnexosNaTabela($atividadeId, $multiplosAnexos);
        } elseif (!empty($arquivoUrl)) {
            self::salvarAnexosNaTabela($atividadeId, [[
                'url'     => $arquivoUrl,
                'nome'    => $arquivoNome ?: 'Material Anexo',
                'tipo'    => (str_starts_with($arquivoUrl, 'http://') || str_starts_with($arquivoUrl, 'https://')) ? 'LINK' : 'ARQUIVO',
                'tamanho' => 0
            ]]);
        }

        return $atividadeId;
    }

    /**
     * Salvar lista de anexos no banco para uma atividade
     */
    public static function salvarAnexosNaTabela(int $atividadeId, array $anexos): void {
        if (empty($anexos)) return;
        self::garantirTabelaAtividades();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO `atividade_anexos` (`atividade_id`, `arquivo_url`, `arquivo_nome`, `tipo`, `tamanho_bytes`)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach ($anexos as $anexo) {
            $url = $anexo['url'] ?? '';
            if (empty($url)) continue;
            $nome = $anexo['nome'] ?? basename($url);
            $tipo = $anexo['tipo'] ?? ((str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) ? 'LINK' : 'ARQUIVO');
            $tamanho = (int)($anexo['tamanho'] ?? 0);
            $stmt->execute([$atividadeId, $url, $nome, $tipo, $tamanho]);
        }
    }

    /**
     * Atualizar atividade com suporte a novos anexos e remoção de anexos específicos
     */
    public static function atualizarAtividade(
        int $id, 
        string $titulo, 
        ?string $descricao, 
        float $pontos, 
        ?string $dataEntrega, 
        ?string $arquivoUrl = null, 
        ?string $arquivoNome = null, 
        bool $removerArquivo = false,
        string $tipo = 'ATIVIDADE',
        ?int $topicoId = null,
        int $bloquearAposPrazo = 0,
        array $novosAnexos = [],
        array $removerAnexoIds = []
    ): bool {
        self::garantirTabelaAtividades();
        $db = Database::getConnection();
        $topicoVal = ($topicoId && $topicoId > 0) ? $topicoId : null;

        // 1. Remover anexos selecionados
        if ($removerArquivo) {
            // Remover todos os anexos
            $stmtAll = $db->prepare("SELECT arquivo_url FROM `atividade_anexos` WHERE `atividade_id` = ?");
            $stmtAll->execute([$id]);
            foreach ($stmtAll->fetchAll(PDO::FETCH_COLUMN) as $u) {
                self::removerArquivoFisico($u);
            }
            $db->prepare("DELETE FROM `atividade_anexos` WHERE `atividade_id` = ?")->execute([$id]);
        } elseif (!empty($removerAnexoIds)) {
            $inQ = implode(',', array_fill(0, count($removerAnexoIds), '?'));
            $params = array_merge([$id], array_map('intval', $removerAnexoIds));
            $stmtSel = $db->prepare("SELECT arquivo_url FROM `atividade_anexos` WHERE `atividade_id` = ? AND `id` IN ($inQ)");
            $stmtSel->execute($params);
            foreach ($stmtSel->fetchAll(PDO::FETCH_COLUMN) as $u) {
                self::removerArquivoFisico($u);
            }
            $stmtDel = $db->prepare("DELETE FROM `atividade_anexos` WHERE `atividade_id` = ? AND `id` IN ($inQ)");
            $stmtDel->execute($params);
        }

        // 2. Inserir novos anexos se houver
        if (!empty($novosAnexos)) {
            self::salvarAnexosNaTabela($id, $novosAnexos);
        }

        // 3. Obter anexo remanescente primário para atualizar campos legados de atividades
        $stmtPrim = $db->prepare("SELECT arquivo_url, arquivo_nome FROM `atividade_anexos` WHERE `atividade_id` = ? ORDER BY id ASC LIMIT 1");
        $stmtPrim->execute([$id]);
        $primAnexo = $stmtPrim->fetch(PDO::FETCH_ASSOC);

        $novoPrimUrl = $primAnexo['arquivo_url'] ?? null;
        $novoPrimNome = $primAnexo['arquivo_nome'] ?? null;

        $stmt = $db->prepare("
            UPDATE `atividades`
            SET titulo = ?,
                tipo = ?,
                topico_id = ?,
                descricao = ?,
                pontos = ?,
                data_entrega = ?,
                bloquear_apos_prazo = ?,
                arquivo_url = ?,
                arquivo_nome = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$titulo, $tipo, $topicoVal, $descricao, $pontos, $dataEntrega, $bloquearAposPrazo, $novoPrimUrl, $novoPrimNome, $id]);
    }

    /**
     * Remove um arquivo físico local com segurança
     */
    public static function removerArquivoFisico(?string $arquivoUrl): void {
        if (!empty($arquivoUrl) && !str_starts_with($arquivoUrl, 'http://') && !str_starts_with($arquivoUrl, 'https://')) {
            $caminhoFisico = dirname(__DIR__) . '/' . ltrim($arquivoUrl, '/');
            if (file_exists($caminhoFisico) && is_file($caminhoFisico)) {
                @unlink($caminhoFisico);
            }
        }
    }

    /**
     * Excluir atividade e todos os seus arquivos físicos
     */
    public static function excluirAtividade(int $id): bool {
        $db = Database::getConnection();

        // Buscar todos os arquivos desta atividade para remover do disco
        try {
            $stmtBusca = $db->prepare("SELECT arquivo_url FROM `atividade_anexos` WHERE atividade_id = ?");
            $stmtBusca->execute([$id]);
            foreach ($stmtBusca->fetchAll(PDO::FETCH_COLUMN) as $u) {
                self::removerArquivoFisico($u);
            }
        } catch (\Throwable $e) {}

        // Fallback legado
        try {
            $stmtLeg = $db->prepare("SELECT arquivo_url FROM `atividades` WHERE id = ?");
            $stmtLeg->execute([$id]);
            $uLeg = $stmtLeg->fetchColumn();
            self::removerArquivoFisico($uLeg);
        } catch (\Throwable $e) {}

        // Limpar comentários da atividade antes de excluir
        try {
            $db->prepare("DELETE FROM `atividade_comentarios` WHERE `atividade_id` = ?")->execute([$id]);
        } catch (\Throwable $e) {}

        $stmt = $db->prepare("DELETE FROM atividades WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Processa múltiplos uploads de arquivos físicos e/ou links externos
     * @return array Lista de anexos [['url' => ..., 'nome' => ..., 'tipo' => 'ARQUIVO'|'LINK', 'tamanho' => ...], ...]
     */
    public static function processarMultiplosUploads($arquivosUpload, $linksExternos = null): array {
        $resultado = [];
        $extensoesProibidas = ['php', 'phtml', 'php3', 'php4', 'php5', 'phps', 'cgi', 'pl', 'py', 'sh', 'bash', 'exe', 'bat', 'com', 'cmd'];
        $diretorioUpload = dirname(__DIR__) . '/uploads/atividades';
        if (!is_dir($diretorioUpload)) {
            @mkdir($diretorioUpload, 0777, true);
        }

        // 1. Múltiplos Arquivos Físicos ($_FILES['arquivos'])
        if (!empty($arquivosUpload) && is_array($arquivosUpload)) {
            // Se for array de arquivos (name é array)
            if (isset($arquivosUpload['name']) && is_array($arquivosUpload['name'])) {
                $totalArquivos = count($arquivosUpload['name']);
                for ($i = 0; $i < $totalArquivos; $i++) {
                    if (empty($arquivosUpload['tmp_name'][$i]) || !is_uploaded_file($arquivosUpload['tmp_name'][$i])) {
                        continue;
                    }
                    $nomeOriginal = basename($arquivosUpload['name'][$i]);
                    $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
                    if (in_array($ext, $extensoesProibidas)) {
                        continue;
                    }
                    $tamanho = (int)($arquivosUpload['size'][$i] ?? 0);
                    $nomeSanitizado = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $nomeOriginal);
                    $novoNome = time() . '_' . substr(md5(uniqid((string)$i, true)), 0, 8) . '_' . $nomeSanitizado;
                    $destino = $diretorioUpload . '/' . $novoNome;

                    if (move_uploaded_file($arquivosUpload['tmp_name'][$i], $destino)) {
                        $resultado[] = [
                            'url'     => 'uploads/atividades/' . $novoNome,
                            'nome'    => $nomeOriginal,
                            'tipo'    => 'ARQUIVO',
                            'tamanho' => $tamanho
                        ];
                    }
                }
            } elseif (!empty($arquivosUpload['tmp_name']) && is_uploaded_file($arquivosUpload['tmp_name'])) {
                // Arquivo único legado ($_FILES['arquivo'])
                $nomeOriginal = basename($arquivosUpload['name']);
                $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
                if (!in_array($ext, $extensoesProibidas)) {
                    $tamanho = (int)($arquivosUpload['size'] ?? 0);
                    $nomeSanitizado = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $nomeOriginal);
                    $novoNome = time() . '_' . substr(md5(uniqid()), 0, 8) . '_' . $nomeSanitizado;
                    $destino = $diretorioUpload . '/' . $novoNome;
                    if (move_uploaded_file($arquivosUpload['tmp_name'], $destino)) {
                        $resultado[] = [
                            'url'     => 'uploads/atividades/' . $novoNome,
                            'nome'    => $nomeOriginal,
                            'tipo'    => 'ARQUIVO',
                            'tamanho' => $tamanho
                        ];
                    }
                }
            }
        }

        // 2. Links Externos (string separada por vírgula/linha ou array de links)
        if (!empty($linksExternos)) {
            $listaLinks = is_array($linksExternos) ? $linksExternos : preg_split('/[\r\n,]+/', (string)$linksExternos);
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
     * Processa upload de arquivo físico ou link externo
     * @return array [arquivo_url, arquivo_nome]
     */
    public static function processarUploadArquivo(?array $arquivoUpload, ?string $linkExterno = null): array {
        $arquivoUrl = null;
        $arquivoNome = null;

        // 1. Arquivo Físico enviado
        if (!empty($arquivoUpload['tmp_name']) && is_uploaded_file($arquivoUpload['tmp_name'])) {
            $nomeOriginal = basename($arquivoUpload['name']);
            $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));

            $extensoesProibidas = ['php', 'phtml', 'php3', 'php4', 'php5', 'phps', 'cgi', 'pl', 'py', 'sh', 'bash', 'exe', 'bat', 'com', 'cmd'];
            if (in_array($ext, $extensoesProibidas)) {
                throw new InvalidArgumentException("Tipo de arquivo não permitido por motivos de segurança.");
            }

            $diretorioUpload = dirname(__DIR__) . '/uploads/atividades';
            if (!is_dir($diretorioUpload)) {
                @mkdir($diretorioUpload, 0777, true);
            }

            $nomeSanitizado = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $nomeOriginal);
            $novoNome = time() . '_' . substr(md5(uniqid()), 0, 8) . '_' . $nomeSanitizado;
            $destino = $diretorioUpload . '/' . $novoNome;

            if (move_uploaded_file($arquivoUpload['tmp_name'], $destino)) {
                $arquivoUrl = 'uploads/atividades/' . $novoNome;
                $arquivoNome = $nomeOriginal;
            }
        } elseif (!empty($linkExterno)) {
            // 2. Link Externo (Google Drive, FileSender RNP, etc.)
            $url = trim($linkExterno);
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                $arquivoUrl = $url;
                $arquivoNome = parse_url($url, PHP_URL_HOST) ?: 'Material Anexo';
            }
        }

        return [$arquivoUrl, $arquivoNome];
    }
}
