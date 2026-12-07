<?php
/**
 * ==============================================================================
 * Model: TurmaGravacao
 * Gerenciamento de Aulas Gravadas (ConferênciaWeb RNP)
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Postagem.php';

class TurmaGravacao {

    /** Base do player de gravações do Mconf/ConferênciaWeb (sem token) */
    private const RNP_PLAYBACK_BASE = 'https://gravacao.mconf.rnp.br/playback/presentation/2.3/';

    private static bool $estruturaVerificada = false;

    /**
     * Garante a coluna `excluida_em` (exclusão lógica) e tipo adequado de `url_download`.
     */
    public static function garantirEstrutura(): void {
        if (self::$estruturaVerificada) return;
        self::$estruturaVerificada = true;
        try {
            $db = Database::getConnection();
            $existe = $db->query("SHOW COLUMNS FROM `turma_gravacoes` LIKE 'excluida_em'")->fetch();
            if (!$existe) {
                $db->exec("ALTER TABLE `turma_gravacoes` ADD COLUMN `excluida_em` DATETIME NULL DEFAULT NULL AFTER `compartilhada_mural`");
            }
            // Garante que url_download suporte endpoints de download longos
            $db->exec("ALTER TABLE `turma_gravacoes` MODIFY COLUMN `url_download` TEXT NULL DEFAULT NULL");
        } catch (\Throwable $e) {
            error_log('[TurmaGravacao] Falha ao garantir estrutura: ' . $e->getMessage());
        }
    }

    /**
     * Lista todas as gravações de uma turma.
     * Se $apenasVisiveis for true (para alunos), retorna apenas onde visivel_alunos = 1
     * e filtra automaticamente gravações expiradas da RNP (> 30 dias da data da aula).
     */
    public static function listarPorTurma(int $turmaId, bool $apenasVisiveis = false): array {
        self::garantirEstrutura();
        $db = Database::getConnection();

        // Colunas extras: data de expiração (30 dias após data_aula) e dias restantes
        $sql = "SELECT *,
                    CASE WHEN `origem` = 'CONFERENCIAWEB'
                         THEN DATE_ADD(`data_aula`, INTERVAL 30 DAY)
                         ELSE NULL END AS expira_em,
                    CASE WHEN `origem` = 'CONFERENCIAWEB'
                         THEN DATEDIFF(DATE_ADD(`data_aula`, INTERVAL 30 DAY), CURDATE())
                         ELSE NULL END AS dias_ate_expirar
                FROM `turma_gravacoes`
                WHERE `turma_id` = :turma_id AND `excluida_em` IS NULL";

        if ($apenasVisiveis) {
            $sql .= " AND `visivel_alunos` = 1 AND `status` = 'DISPONIVEL'";
            // Para alunos: ocultar gravações da RNP expiradas (> 30 dias)
            $sql .= " AND NOT (`origem` = 'CONFERENCIAWEB' AND `data_aula` < CURDATE() - INTERVAL 30 DAY)";
        }

        $sql .= " ORDER BY `data_aula` DESC, `id` DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':turma_id' => $turmaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca uma gravação específica por ID.
     */
    public static function buscarPorId(int $id, int $turmaId = 0): ?array {
        self::garantirEstrutura();
        $db = Database::getConnection();
        $sql = "SELECT * FROM `turma_gravacoes` WHERE `id` = :id AND `excluida_em` IS NULL";
        $params = [':id' => $id];
        if ($turmaId > 0) {
            $sql .= " AND `turma_id` = :turma_id";
            $params[':turma_id'] = $turmaId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Cadastra uma nova gravação manualmente ou via sincronização.
     */
    public static function criar(array $dados): int {
        $db = Database::getConnection();

        $sql = "INSERT INTO `turma_gravacoes` (
            `turma_id`, `titulo`, `descricao`, `data_aula`, 
            `horario_inicio`, `horario_fim`, `duracao_minutos`, 
            `origem`, `url_conferenciaweb`, `url_eduplay`, `url_download`, 
            `rnp_recording_id`, `status`, `visivel_alunos`, `compartilhada_mural`
        ) VALUES (
            :turma_id, :titulo, :descricao, :data_aula, 
            :horario_inicio, :horario_fim, :duracao_minutos, 
            :origem, :url_conferenciaweb, :url_eduplay, :url_download, 
            :rnp_recording_id, :status, :visivel_alunos, :compartilhada_mural
        )";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':turma_id'            => (int)$dados['turma_id'],
            ':titulo'              => trim($dados['titulo']),
            ':descricao'           => !empty($dados['descricao']) ? trim($dados['descricao']) : null,
            ':data_aula'           => !empty($dados['data_aula']) ? $dados['data_aula'] : date('Y-m-d'),
            ':horario_inicio'      => !empty($dados['horario_inicio']) ? $dados['horario_inicio'] : null,
            ':horario_fim'         => !empty($dados['horario_fim']) ? $dados['horario_fim'] : null,
            ':duracao_minutos'     => !empty($dados['duracao_minutos']) ? (int)$dados['duracao_minutos'] : null,
            ':origem'              => !empty($dados['origem']) ? $dados['origem'] : 'CONFERENCIAWEB',
            ':url_conferenciaweb'  => !empty($dados['url_conferenciaweb']) ? trim($dados['url_conferenciaweb']) : null,
            ':url_eduplay'         => !empty($dados['url_eduplay']) ? trim($dados['url_eduplay']) : null,
            ':url_download'        => !empty($dados['url_download']) ? trim($dados['url_download']) : null,
            ':rnp_recording_id'    => !empty($dados['rnp_recording_id']) ? trim($dados['rnp_recording_id']) : null,
            ':status'              => !empty($dados['status']) ? $dados['status'] : 'DISPONIVEL',
            ':visivel_alunos'      => isset($dados['visivel_alunos']) ? (int)$dados['visivel_alunos'] : 1,
            ':compartilhada_mural' => isset($dados['compartilhada_mural']) ? (int)$dados['compartilhada_mural'] : 0,
        ]);

        return (int)$db->lastInsertId();
    }

    /**
     * Atualiza uma gravação existente.
     */
    public static function atualizar(int $id, int $turmaId, array $dados): bool {
        $db = Database::getConnection();

        $campos = [];
        $params = [':id' => $id, ':turma_id' => $turmaId];

        if (isset($dados['titulo'])) {
            $campos[] = "`titulo` = :titulo";
            $params[':titulo'] = trim($dados['titulo']);
        }
        if (isset($dados['descricao'])) {
            $campos[] = "`descricao` = :descricao";
            $params[':descricao'] = !empty($dados['descricao']) ? trim($dados['descricao']) : null;
        }
        if (isset($dados['data_aula'])) {
            $campos[] = "`data_aula` = :data_aula";
            $params[':data_aula'] = $dados['data_aula'];
        }
        if (isset($dados['duracao_minutos'])) {
            $campos[] = "`duracao_minutos` = :duracao_minutos";
            $params[':duracao_minutos'] = (int)$dados['duracao_minutos'];
        }
        if (isset($dados['url_conferenciaweb'])) {
            $campos[] = "`url_conferenciaweb` = :url_conferenciaweb";
            $params[':url_conferenciaweb'] = !empty($dados['url_conferenciaweb']) ? trim($dados['url_conferenciaweb']) : null;
        }
        if (isset($dados['url_eduplay'])) {
            $campos[] = "`url_eduplay` = :url_eduplay";
            $params[':url_eduplay'] = !empty($dados['url_eduplay']) ? trim($dados['url_eduplay']) : null;
        }
        if (isset($dados['url_download'])) {
            $campos[] = "`url_download` = :url_download";
            $params[':url_download'] = !empty($dados['url_download']) ? trim($dados['url_download']) : null;
        }
        if (isset($dados['visivel_alunos'])) {
            $campos[] = "`visivel_alunos` = :visivel_alunos";
            $params[':visivel_alunos'] = (int)$dados['visivel_alunos'];
        }
        if (isset($dados['status'])) {
            $campos[] = "`status` = :status";
            $params[':status'] = $dados['status'];
        }

        if (empty($campos)) {
            return false;
        }

        $sql = "UPDATE `turma_gravacoes` SET " . implode(', ', $campos) . " WHERE `id` = :id AND `turma_id` = :turma_id";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Alterna a visibilidade para os alunos (1 <-> 0).
     */
    public static function alternarVisibilidade(int $id, int $turmaId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE `turma_gravacoes` SET `visivel_alunos` = NOT `visivel_alunos` WHERE `id` = :id AND `turma_id` = :turma_id");
        return $stmt->execute([':id' => $id, ':turma_id' => $turmaId]);
    }

    /**
     * Exclui uma gravação.
     * Gravações sincronizadas da RNP recebem exclusão lógica (excluida_em), para que a
     * próxima sincronização não as traga de volta. Gravações manuais são apagadas de fato.
     */
    public static function excluir(int $id, int $turmaId): bool {
        self::garantirEstrutura();
        $db = Database::getConnection();

        $gravacao = self::buscarPorId($id, $turmaId);
        if (!$gravacao) {
            return false;
        }

        if (!empty($gravacao['rnp_recording_id'])) {
            $stmt = $db->prepare("UPDATE `turma_gravacoes` SET `excluida_em` = NOW(), `visivel_alunos` = 0 WHERE `id` = :id AND `turma_id` = :turma_id");
        } else {
            $stmt = $db->prepare("DELETE FROM `turma_gravacoes` WHERE `id` = :id AND `turma_id` = :turma_id");
        }
        $stmt->execute([':id' => $id, ':turma_id' => $turmaId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Publica a gravação como aviso destacado no Mural da Turma.
     */
    public static function compartilharNoMural(int $gravacaoId, int $turmaId, int $usuarioId): bool {
        $gravacao = self::buscarPorId($gravacaoId, $turmaId);
        if (!$gravacao) {
            return false;
        }

        $urlPrincipal = self::urlPlayerInterno($gravacao, false);

        $dataFmt = date('d/m/Y', strtotime($gravacao['data_aula']));
        $tituloPostagem = "🎥 Gravação Disponível: {$gravacao['titulo']}";
        
        $conteudoPostagem = "Olá pessoal! A gravação da nossa aula realizada em {$dataFmt} já está disponível para visualização na aba Gravações ou diretamente pelo reprodutor abaixo.";
        if (!empty($gravacao['descricao'])) {
            $conteudoPostagem .= "\n\nResumo da aula: " . trim($gravacao['descricao']);
        }

        try {
            // Cria postagem no Mural
            $db = Database::getConnection();
            $stmt = $db->prepare("INSERT INTO `mural_postagens` (
                `turma_id`, `usuario_id`, `titulo`, `conteudo`, `tipo`, `anexo_url`
            ) VALUES (
                :turma_id, :usuario_id, :titulo, :conteudo, 'AVISO', :anexo_url
            )");
            $stmt->execute([
                ':turma_id'   => $turmaId,
                ':usuario_id' => $usuarioId,
                ':titulo'     => $tituloPostagem,
                ':conteudo'   => $conteudoPostagem,
                ':anexo_url'  => $urlPrincipal
            ]);

            // Marca gravação como compartilhada
            $upd = $db->prepare("UPDATE `turma_gravacoes` SET `compartilhada_mural` = 1, `visivel_alunos` = 1 WHERE `id` = :id");
            $upd->execute([':id' => $gravacaoId]);

            return true;
        } catch (Exception $e) {
            error_log("Erro ao compartilhar gravação no mural: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Salva gravação capturada da RNP / ConferênciaWeb.
     * - Se já existe e foi excluída pelo docente: é ignorada (não volta a aparecer).
     * - Se já existe: preserva as edições do docente (título, descrição, visibilidade)
     *   e só completa campos vazios.
     * Retorna ['id' => int, 'nova' => bool, 'ignorada' => bool].
     */
    public static function salvarOuAtualizarRnp(int $turmaId, array $dadosRnp): array {
        self::garantirEstrutura();
        $db = Database::getConnection();
        
        $recordingId = trim($dadosRnp['rnp_recording_id'] ?? '');
        if (!empty($recordingId)) {
            $check = $db->prepare("SELECT * FROM `turma_gravacoes` WHERE `turma_id` = :turma_id AND `rnp_recording_id` = :rec_id LIMIT 1");
            $check->execute([':turma_id' => $turmaId, ':rec_id' => $recordingId]);
            $existente = $check->fetch(PDO::FETCH_ASSOC);
            if ($existente) {
                if (!empty($existente['excluida_em'])) {
                    return ['id' => (int)$existente['id'], 'nova' => false, 'ignorada' => true];
                }

                $completar = [];
                foreach (['url_conferenciaweb', 'url_download', 'duracao_minutos'] as $campo) {
                    if (empty($existente[$campo]) && !empty($dadosRnp[$campo])) {
                        $completar[$campo] = $dadosRnp[$campo];
                    }
                }
                if (!empty($completar)) {
                    self::atualizar((int)$existente['id'], $turmaId, $completar);
                }
                return ['id' => (int)$existente['id'], 'nova' => false, 'ignorada' => false];
            }
        }

        $dadosRnp['turma_id'] = $turmaId;
        $dadosRnp['origem'] = 'CONFERENCIAWEB';
        return ['id' => self::criar($dadosRnp), 'nova' => true, 'ignorada' => false];
    }

    // ==========================================================================
    // INTEGRAÇÃO COM O CONFERÊNCIAWEB (RNP)
    // O link de reprodução e o de download da RNP trazem tokens JWT válidos por
    // apenas 60 segundos. Por isso o SulaClass busca links novos no momento
    // do clique (assistir_gravacao.php e baixar_gravacao.php).
    // ==========================================================================

    /**
     * URL que o SulaClass usa para reproduzir a gravação.
     * Gravações da RNP passam pelo endpoint interno que renova o token na hora.
     * Com $absoluta = false retorna o caminho relativo (usado ao salvar no Mural,
     * pois o BASE_URL varia entre localhost, túnel e produção).
     */
    public static function urlPlayerInterno(array $gravacao, bool $absoluta = true): ?string {
        if (!empty($gravacao['rnp_recording_id']) || !empty($gravacao['url_conferenciaweb'])) {
            $caminho = 'assistir_gravacao.php?id=' . (int)$gravacao['id'];
            return $absoluta ? BASE_URL . '/' . $caminho : $caminho;
        }
        return !empty($gravacao['url_download']) ? $gravacao['url_download'] : null;
    }

    /**
     * URL para download do vídeo da gravação (arquivo MP4).
     * Passa pelo endpoint que obtém a URL direta do MP4 na RNP com token renovado.
     */
    public static function urlDownloadInterno(array $gravacao, bool $absoluta = true): ?string {
        $caminho = 'baixar_gravacao.php?id=' . (int)$gravacao['id'];
        return $absoluta ? BASE_URL . '/' . $caminho : $caminho;
    }

    /**
     * Resolve a instituição e o slug da Sala de Grupo da turma no ConferênciaWeb.
     * Retorna ['institution' => string, 'slug' => string] ou null.
     */
    public static function resolverSalaRnp(array $turma): ?array {
        $institution = 'uemasul';
        $slug = trim($turma['rnp_comunidade_id'] ?? '');

        if (!empty($turma['rnp_url']) && str_contains($turma['rnp_url'], 'conferenciaweb.rnp.br')) {
            $cleanUrl = preg_replace('/\/invite(\?.*)?$/', '', $turma['rnp_url']);
            $cleanUrl = strtok($cleanUrl, '?');
            $path = trim(parse_url($cleanUrl, PHP_URL_PATH) ?? '', '/');
            $parts = $path !== '' ? explode('/', $path) : [];
            if (!empty($parts) && end($parts) === 'invite') {
                array_pop($parts);
            }
            if (!empty($parts)) {
                if ($parts[0] === 'orgs' && isset($parts[1])) {
                    $institution = $parts[1];
                } elseif (count($parts) >= 2) {
                    $institution = $parts[0];
                }
                if (count($parts) >= 2 || empty($slug)) {
                    $slug = end($parts);
                }
            }
        }

        if (empty($slug) || in_array($slug, ['uemasul', 'webconf', 'sala', 'conference', 'group_rooms'], true)) {
            return null;
        }
        return ['institution' => $institution, 'slug' => $slug];
    }

    /**
     * Monta o header Cookie com a sessão autenticada do robô da RNP (storageState.json).
     */
    private static function cookieSessaoRnp(): ?string {
        $storagePath = (defined('RNP_BOT_PATH') ? RNP_BOT_PATH : dirname(__DIR__) . '/rnp-bot') . '/storageState.json';
        if (!file_exists($storagePath)) {
            return null;
        }
        $stateData = json_decode((string)@file_get_contents($storagePath), true);
        if (empty($stateData['cookies']) || !is_array($stateData['cookies'])) {
            return null;
        }
        $pares = [];
        foreach ($stateData['cookies'] as $c) {
            if (!empty($c['domain']) && str_contains($c['domain'], 'conferenciaweb.rnp.br') && !empty($c['name'])) {
                $pares[] = $c['name'] . '=' . ($c['value'] ?? '');
            }
        }
        return !empty($pares) ? implode('; ', $pares) : null;
    }

    /**
     * Baixa uma página do histórico de gravações da sala no ConferênciaWeb.
     */
    private static function baixarHistoricoRnp(array $sala, string $periodo, int $pagina, string $cookie): ?string {
        $url = sprintf(
            'https://conferenciaweb.rnp.br/orgs/%s/group_rooms/%s/history?page=%d&t=%s&recorded=recorded',
            rawurlencode($sala['institution']), rawurlencode($sala['slug']), $pagina, rawurlencode($periodo)
        );
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                "Cookie: {$cookie}",
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'X-Requested-With: XMLHttpRequest',
                'Accept: text/javascript, text/html, application/xhtml+xml, */*',
            ],
        ]);
        $html = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        return ($httpCode === 200 && is_string($html)) ? $html : null;
    }

    /**
     * Extrai as gravações (cards) do HTML do histórico.
     * Cada item: titulo, data_aula, horario_inicio, horario_fim, duracao_minutos,
     * rnp_recording_id, url_playback_token (com token, válido por ~60s), url_eduplay.
     */
    private static function extrairGravacoesDoHtml(string $html): array {
        $cards = preg_split("/<div class=['\"]card-container/", $html);
        array_shift($cards);

        $itens = [];
        foreach ($cards as $cHtml) {
            $urlPlayback = null;
            $recordingId = null;
            if (preg_match('/href=["\'](https:\/\/gravacao\.mconf\.rnp\.br\/playback\/presentation\/[^"\']+)["\']/i', $cHtml, $mPlay)) {
                $urlPlayback = html_entity_decode($mPlay[1]);
                if (preg_match('/\/presentation\/[^\/]+\/([a-zA-Z0-9-]+)/', $urlPlayback, $mRecId)) {
                    $recordingId = $mRecId[1];
                }
            }
            if (empty($recordingId) && preg_match('/data-recordid=["\']([^"\']+)["\']/i', $cHtml, $mRec)) {
                $recordingId = $mRec[1];
            }
            if (empty($recordingId)) {
                continue; // reunião sem gravação
            }

            $titulo = null;
            if (preg_match("/<div class=['\"]title['\"][^>]*>(.*?)<\/div>/is", $cHtml, $mT)) {
                $titulo = trim(html_entity_decode(strip_tags($mT[1])));
            }

            $dataAula = date('Y-m-d');
            $horaInicio = $horaFim = null;
            $duracao = null;
            if (preg_match("/(?:Reunião|Aula|Gravação)\s+de\s*(?:<b>)?\s*(\d{2})\/(\d{2})\/(\d{4}),?\s*(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/iu", $cHtml, $mD)) {
                $dataAula = "{$mD[3]}-{$mD[2]}-{$mD[1]}";
                $horaInicio = $mD[4] . ':00';
                $horaFim = $mD[5] . ':00';
                $t1 = strtotime("2000-01-01 {$horaInicio}");
                $t2 = strtotime("2000-01-01 {$horaFim}");
                if ($t2 > $t1) {
                    $duracao = (int)round(($t2 - $t1) / 60);
                }
            }

            $downloadEndpoint = null;
            if (preg_match('/data-download-artifacts-endpoint=[\'"]([^\'"]+)[\'"]/i', $cHtml, $mEnd)) {
                $downloadEndpoint = html_entity_decode($mEnd[1]);
            }

            $itens[$recordingId] = [
                'titulo'             => $titulo,
                'data_aula'          => $dataAula,
                'horario_inicio'     => $horaInicio,
                'horario_fim'        => $horaFim,
                'duracao_minutos'    => $duracao ?: 1,
                'rnp_recording_id'   => $recordingId,
                'url_playback_token' => $urlPlayback,
                'url_download'       => $downloadEndpoint,
            ];
        }
        return $itens;
    }

    /**
     * Lista as gravações publicadas da sala da turma no ConferênciaWeb.
     * Retorna null se não for possível consultar a RNP (sala/sessão indisponível).
     */
    public static function buscarGravacoesNaRnp(array $turma, string $periodo = 'last_six_months', int $maxPaginas = 10): ?array {
        $sala = self::resolverSalaRnp($turma);
        $cookie = self::cookieSessaoRnp();
        if (!$sala || !$cookie) {
            return null;
        }

        $todas = [];
        for ($pagina = 1; $pagina <= $maxPaginas; $pagina++) {
            $html = self::baixarHistoricoRnp($sala, $periodo, $pagina, $cookie);
            if ($html === null) {
                if ($pagina === 1) return null;
                break;
            }
            $itens = self::extrairGravacoesDoHtml($html);
            $novos = array_diff_key($itens, $todas);
            if (empty($novos)) {
                break; // fim da paginação
            }
            $todas += $novos;
        }
        return array_values($todas);
    }

    /**
     * Gera, na hora, um link de reprodução válido (token novo) para a gravação.
     */
    public static function obterUrlReproducaoAtualizada(array $turma, string $recordingId): ?string {
        foreach (['current_month', 'last_six_months'] as $periodo) {
            $gravacoes = self::buscarGravacoesNaRnp($turma, $periodo);
            if ($gravacoes === null) {
                return null;
            }
            foreach ($gravacoes as $g) {
                if ($g['rnp_recording_id'] === $recordingId && !empty($g['url_playback_token'])) {
                    return $g['url_playback_token'];
                }
            }
        }
        return null;
    }

    /**
     * Obtém, na hora, a URL direta de download do arquivo de vídeo (.mp4) com token JWT novo.
     */
    public static function obterUrlDownloadAtualizada(array $turma, array $gravacao): ?string {
        // Gravações da RNP com mais de 30 dias expiraram nos servidores da RNP
        if (($gravacao['origem'] ?? '') === 'CONFERENCIAWEB' && !empty($gravacao['data_aula'])) {
            $dias = (int)floor((time() - strtotime($gravacao['data_aula'] . ' 00:00:00')) / 86400);
            if ($dias > 30) {
                return null;
            }
        }

        $downloadUrl = trim($gravacao['url_download'] ?? '');

        // Se já for um link estático externo direto (Google Drive, Dropbox, etc. fora da RNP)
        if (!empty($downloadUrl) && !str_starts_with($downloadUrl, '/meetings/') && !str_contains($downloadUrl, 'mconf.rnp.br') && !str_contains($downloadUrl, 'conferenciaweb.rnp.br')) {
            return $downloadUrl;
        }

        $cookie = self::cookieSessaoRnp();
        if (!$cookie) {
            return null;
        }

        $endpoint = null;
        if (str_starts_with($downloadUrl, '/meetings/')) {
            $endpoint = $downloadUrl;
        }

        $recordingId = self::recordingIdDaGravacao($gravacao);

        // Se ainda não temos o endpoint salvo para esta gravação, busca no histórico da sala na RNP
        if (empty($endpoint) && !empty($recordingId)) {
            $sala = self::resolverSalaRnp($turma);
            if ($sala) {
                foreach (['current_month', 'last_six_months'] as $periodo) {
                    $html = self::baixarHistoricoRnp($sala, $periodo, 1, $cookie);
                    if ($html) {
                        $cards = preg_split("/<div class=['\"]card-container/", $html);
                        array_shift($cards);
                        foreach ($cards as $cHtml) {
                            if (str_contains($cHtml, $recordingId)) {
                                if (preg_match('/data-download-artifacts-endpoint=[\'"]([^\'"]+)[\'"]/i', $cHtml, $mEnd)) {
                                    $endpoint = html_entity_decode($mEnd[1]);
                                    // Salva no banco para downloads futuros serem imediatos
                                    try {
                                        self::atualizar((int)$gravacao['id'], (int)$turma['id'], ['url_download' => $endpoint]);
                                    } catch (\Throwable $t) {
                                        // silencioso
                                    }
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }
        }

        if (empty($endpoint)) {
            return null;
        }

        // Faz a requisição ao endpoint de artefatos da RNP
        $urlCompleta = 'https://conferenciaweb.rnp.br' . $endpoint;
        $ch = curl_init($urlCompleta);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Accept: */*',
                'X-Requested-With: XMLHttpRequest',
                'Cookie: ' . $cookie,
                'Referer: https://conferenciaweb.rnp.br'
            ],
        ]);
        $artHtml = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($http === 200 && is_string($artHtml)) {
            if (preg_match('/<a[^>]+data-document-type=["\']recording["\'][^>]+href=["\']([^"\']+)["\']/i', $artHtml, $m) ||
                preg_match('/<a[^>]+href=["\']([^"\']+)["\'][^>]+data-document-type=["\']recording["\']/i', $artHtml, $m) ||
                preg_match('/href=["\'](https:\/\/gravacao\.mconf\.rnp\.br\/video\/[^"\']+)["\']/i', $artHtml, $m)) {
                return html_entity_decode($m[1]);
            }
        }

        return null;
    }

    /**
     * URL base (sem token) do player da gravação.
     */
    public static function urlPlaybackBase(string $recordingId): string {
        return self::RNP_PLAYBACK_BASE . $recordingId;
    }

    /**
     * Extrai o ID da gravação de um link do player da RNP
     * (ex.: https://gravacao.mconf.rnp.br/playback/presentation/2.3/{id}?token=...).
     */
    public static function extrairRecordingIdDaUrl(?string $url): ?string {
        if (empty($url) || !preg_match('#mconf\.rnp\.br/playback/presentation/[^/]+/([a-zA-Z0-9-]+)#', $url, $m)) {
            return null;
        }
        return $m[1];
    }

    /**
     * ID da gravação na RNP (campo próprio ou extraído do link salvo).
     */
    public static function recordingIdDaGravacao(array $gravacao): ?string {
        if (!empty($gravacao['rnp_recording_id'])) {
            return $gravacao['rnp_recording_id'];
        }
        return self::extrairRecordingIdDaUrl($gravacao['url_conferenciaweb'] ?? null);
    }
}

