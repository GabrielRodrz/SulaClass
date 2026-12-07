<?php
/**
 * ==============================================================================
 * Model: SigaaIntegracao
 * Responsável pela consulta ao SIGAA (PostgreSQL) e importação automatizada
 * de Disciplinas, Turmas, Docentes e Alunos para o SulaClass.
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/sigaa_database.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Docente.php';

class SigaaIntegracao {

    private static bool $colunasVerificadas = false;

    /**
     * Garante que as colunas de integração com o SIGAA existam na tabela turmas do SulaClass
     */
    public static function garantirColunas(): void {
        if (self::$colunasVerificadas) return;

        try {
            $db = Database::getConnection();
            $colunas = [];
            $stmt = $db->query("DESCRIBE `turmas`");
            while ($c = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $colunas[] = $c['Field'];
            }

            if (!in_array('sigaa_id_turma', $colunas)) {
                $db->exec("ALTER TABLE `turmas` ADD COLUMN `sigaa_id_turma` INT UNSIGNED NULL AFTER `professor_id`, ADD INDEX `idx_turmas_sigaa_id` (`sigaa_id_turma`)");
            }

            if (!in_array('sigaa_codigo_disciplina', $colunas)) {
                $db->exec("ALTER TABLE `turmas` ADD COLUMN `sigaa_codigo_disciplina` VARCHAR(50) NULL AFTER `sigaa_id_turma`");
            }

            self::$colunasVerificadas = true;
        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao verificar colunas da turma: " . $e->getMessage());
        }
    }

    /**
     * Retorna o período letivo vigente detectado no SIGAA
     */
    public static function getPeriodoVigente(): array {
        try {
            $pg = SigaaDatabase::getConnection();

            // 1. Tenta pegar pelo calendário acadêmico vigente
            $stmtCal = $pg->query("
                SELECT ano, periodo, vigente 
                FROM comum.calendario_academico 
                WHERE vigente = true 
                ORDER BY ano DESC, periodo DESC 
                LIMIT 1
            ");
            $cal = $stmtCal->fetch();

            if ($cal && !empty($cal['ano']) && !empty($cal['periodo'])) {
                return [
                    'ano' => (int)$cal['ano'],
                    'periodo' => (int)$cal['periodo'],
                    'rotulo' => "{$cal['ano']}.{$cal['periodo']}",
                ];
            }

            // 2. Fallback: período mais recente com turmas cadastradas
            $stmtTurma = $pg->query("
                SELECT ano, periodo 
                FROM ensino.turma 
                WHERE ano IS NOT NULL AND periodo IS NOT NULL 
                ORDER BY ano DESC, periodo DESC 
                LIMIT 1
            ");
            $turma = $stmtTurma->fetch();

            if ($turma) {
                return [
                    'ano' => (int)$turma['ano'],
                    'periodo' => (int)$turma['periodo'],
                    'rotulo' => "{$turma['ano']}.{$turma['periodo']}",
                ];
            }
        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao obter período vigente: " . $e->getMessage());
        }

        // Fallback institucional padrão caso o banco esteja inacessível
        return [
            'ano' => (int)date('Y'),
            'periodo' => ((int)date('n') > 6 ? 2 : 1),
            'rotulo' => date('Y') . '.' . ((int)date('n') > 6 ? 2 : 1),
        ];
    }

    /**
     * Lista turmas do docente logado no SIGAA para o período vigente (ou período especificado)
     */
    public static function buscarTurmasDocente(string $emailDocente, ?int $ano = null, ?int $periodo = null, ?string $cpf = null): array {
        self::garantirColunas();

        if ($ano === null || $periodo === null) {
            $vigente = self::getPeriodoVigente();
            $ano = $vigente['ano'];
            $periodo = $vigente['periodo'];
        }

        try {
            $pg = SigaaDatabase::getConnection();

            $sql = "
                SELECT t.id_turma, t.ano, t.periodo, t.codigo as codigo_turma,
                       cc.codigo as codigo_disciplina, ccd.nome as nome_disciplina,
                       ccd.ch_total, t.descricao_horario, t.local,
                       u.nome as unidade_academica, c.nome as curso_disciplina,
                       st.descricao as situacao_turma,
                       p.nome as docente_nome, p.email as docente_email,
                       s.siape, de.matricula as matricula_externo,
                       (SELECT count(mc.id_discente)
                        FROM ensino.matricula_componente mc
                        WHERE mc.id_turma = t.id_turma 
                          AND mc.id_situacao_matricula NOT IN (3, 5, 10, 11, 12, 23)) as total_alunos
                FROM ensino.turma t
                JOIN ensino.componente_curricular cc ON cc.id_disciplina = t.id_disciplina
                LEFT JOIN ensino.componente_curricular_detalhes ccd ON ccd.id_componente_detalhes = cc.id_detalhe
                LEFT JOIN ensino.situacao_turma st ON st.id_situacao_turma = t.id_situacao_turma
                LEFT JOIN comum.unidade u ON u.id_unidade = cc.id_unidade
                LEFT JOIN public.curso c ON c.id_curso = t.id_curso
                JOIN ensino.docente_turma dt ON dt.id_turma = t.id_turma
                LEFT JOIN rh.servidor s ON s.id_servidor = dt.id_docente
                LEFT JOIN ensino.docente_externo de ON de.id_docente_externo = dt.id_docente_externo
                LEFT JOIN comum.pessoa p ON p.id_pessoa = COALESCE(s.id_pessoa, de.id_pessoa)
                WHERE t.ano = :ano 
                  AND t.periodo = :periodo
                  AND t.id_situacao_turma NOT IN (4) -- Ignora turmas excluídas
                  AND (
                      LOWER(TRIM(p.email)) = LOWER(TRIM(:email))
                      " . (!empty($cpf) ? " OR REGEXP_REPLACE(p.cpf_cnpj::text, '[^0-9]', '', 'g') = :cpf " : "") . "
                  )
                ORDER BY ccd.nome ASC, t.codigo ASC
            ";

            $stmt = $pg->prepare($sql);
            $params = [
                ':ano' => $ano,
                ':periodo' => $periodo,
                ':email' => $emailDocente,
            ];
            if (!empty($cpf)) {
                $params[':cpf'] = preg_replace('/\D/', '', $cpf);
            }
            $stmt->execute($params);
            $turmas = $stmt->fetchAll();

            // Mapeia e verifica quais turmas já foram criadas/importadas no SulaClass
            return self::adicionarStatusImportacaoSulaClass($turmas);

        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao buscar turmas do docente: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Pesquisa turmas no SIGAA por nome da disciplina, código ou docente
     */
    public static function pesquisarTurmas(string $termo, ?int $ano = null, ?int $periodo = null, int $limite = 30): array {
        self::garantirColunas();

        if ($ano === null || $periodo === null) {
            $vigente = self::getPeriodoVigente();
            $ano = $vigente['ano'];
            $periodo = $vigente['periodo'];
        }

        $termo = trim($termo);
        if (empty($termo)) {
            // Se o termo for vazio, lista as primeiras turmas do período
            $whereFiltro = "1=1";
            $paramsBusca = [];
        } else {
            $whereFiltro = "(
                ccd.nome ILIKE :termo 
                OR cc.codigo ILIKE :termo 
                OR t.codigo ILIKE :termo
                OR p.nome ILIKE :termo
                OR p.email ILIKE :termo
            )";
            $paramsBusca = [':termo' => "%{$termo}%"];
        }

        try {
            $pg = SigaaDatabase::getConnection();

            $sql = "
                SELECT t.id_turma, t.ano, t.periodo, t.codigo as codigo_turma,
                       cc.codigo as codigo_disciplina, ccd.nome as nome_disciplina,
                       ccd.ch_total, t.descricao_horario, t.local,
                       u.nome as unidade_academica, c.nome as curso_disciplina,
                       st.descricao as situacao_turma,
                       (SELECT string_agg(p2.nome, ' / ')
                        FROM ensino.docente_turma dt2
                        LEFT JOIN rh.servidor s2 ON s2.id_servidor = dt2.id_docente
                        LEFT JOIN ensino.docente_externo de2 ON de2.id_docente_externo = dt2.id_docente_externo
                        LEFT JOIN comum.pessoa p2 ON p2.id_pessoa = COALESCE(s2.id_pessoa, de2.id_pessoa)
                        WHERE dt2.id_turma = t.id_turma) as docentes_nomes,
                       (SELECT string_agg(DISTINCT p2.email, ' / ')
                        FROM ensino.docente_turma dt2
                        LEFT JOIN rh.servidor s2 ON s2.id_servidor = dt2.id_docente
                        LEFT JOIN ensino.docente_externo de2 ON de2.id_docente_externo = dt2.id_docente_externo
                        LEFT JOIN comum.pessoa p2 ON p2.id_pessoa = COALESCE(s2.id_pessoa, de2.id_pessoa)
                        WHERE dt2.id_turma = t.id_turma AND p2.email IS NOT NULL AND trim(p2.email) != '') as docentes_emails,
                       (SELECT count(mc.id_discente)
                        FROM ensino.matricula_componente mc
                        WHERE mc.id_turma = t.id_turma 
                          AND mc.id_situacao_matricula NOT IN (3, 5, 10, 11, 12, 23)) as total_alunos
                FROM ensino.turma t
                JOIN ensino.componente_curricular cc ON cc.id_disciplina = t.id_disciplina
                LEFT JOIN ensino.componente_curricular_detalhes ccd ON ccd.id_componente_detalhes = cc.id_detalhe
                LEFT JOIN ensino.situacao_turma st ON st.id_situacao_turma = t.id_situacao_turma
                LEFT JOIN comum.unidade u ON u.id_unidade = cc.id_unidade
                LEFT JOIN public.curso c ON c.id_curso = t.id_curso
                LEFT JOIN ensino.docente_turma dt ON dt.id_turma = t.id_turma
                LEFT JOIN rh.servidor s ON s.id_servidor = dt.id_docente
                LEFT JOIN ensino.docente_externo de ON de.id_docente_externo = dt.id_docente_externo
                LEFT JOIN comum.pessoa p ON p.id_pessoa = COALESCE(s.id_pessoa, de.id_pessoa)
                WHERE t.ano = :ano 
                  AND t.periodo = :periodo
                  AND t.id_situacao_turma NOT IN (4)
                  AND {$whereFiltro}
                GROUP BY t.id_turma, cc.codigo, ccd.nome, ccd.ch_total, u.nome, c.nome, st.descricao
                ORDER BY ccd.nome ASC, t.codigo ASC
                LIMIT :limite
            ";

            $stmt = $pg->prepare($sql);
            $stmt->bindValue(':ano', $ano, PDO::PARAM_INT);
            $stmt->bindValue(':periodo', $periodo, PDO::PARAM_INT);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            foreach ($paramsBusca as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();
            $turmas = $stmt->fetchAll();

            return self::adicionarStatusImportacaoSulaClass($turmas);

        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao pesquisar turmas: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Busca os detalhes completos de uma turma no SIGAA, incluindo docentes e lista de alunos matriculados
     */
    public static function buscarDetalhesTurma(int $idTurma): ?array {
        try {
            $pg = SigaaDatabase::getConnection();

            // 1. Dados da Turma
            $stmtTurma = $pg->prepare("
                SELECT t.id_turma, t.ano, t.periodo, t.codigo as codigo_turma,
                       cc.codigo as codigo_disciplina, ccd.nome as nome_disciplina,
                       ccd.ch_total, t.descricao_horario, t.local,
                       u.nome as unidade_academica, c.nome as curso_disciplina,
                       st.descricao as situacao_turma, t.capacidade_aluno
                FROM ensino.turma t
                JOIN ensino.componente_curricular cc ON cc.id_disciplina = t.id_disciplina
                LEFT JOIN ensino.componente_curricular_detalhes ccd ON ccd.id_componente_detalhes = cc.id_detalhe
                LEFT JOIN ensino.situacao_turma st ON st.id_situacao_turma = t.id_situacao_turma
                LEFT JOIN comum.unidade u ON u.id_unidade = cc.id_unidade
                LEFT JOIN public.curso c ON c.id_curso = t.id_curso
                WHERE t.id_turma = ?
                LIMIT 1
            ");
            $stmtTurma->execute([$idTurma]);
            $turma = $stmtTurma->fetch();

            if (!$turma) {
                return null;
            }

            $turma['ano_periodo'] = "{$turma['ano']}.{$turma['periodo']}";

            // 2. Docentes da Turma
            $stmtDocentes = $pg->prepare("
                SELECT p.nome, p.email, s.siape, de.matricula as matricula_externo,
                       p.telefone_celular, p.codigo_area_nacional_telefone_celular as ddd_celular
                FROM ensino.docente_turma dt
                LEFT JOIN rh.servidor s ON s.id_servidor = dt.id_docente
                LEFT JOIN ensino.docente_externo de ON de.id_docente_externo = dt.id_docente_externo
                LEFT JOIN comum.pessoa p ON p.id_pessoa = COALESCE(s.id_pessoa, de.id_pessoa)
                WHERE dt.id_turma = ?
                ORDER BY p.nome ASC
            ");
            $stmtDocentes->execute([$idTurma]);
            $docentes = $stmtDocentes->fetchAll();

            // 3. Discentes Matriculados Ativos
            $stmtAlunos = $pg->prepare("
                SELECT d.matricula, p.nome, p.cpf_cnpj, p.email,
                       p.telefone_celular, p.codigo_area_nacional_telefone_celular as ddd_celular,
                       sm.descricao as situacao_matricula, c.nome as curso
                FROM ensino.matricula_componente mc
                JOIN public.discente d ON d.id_discente = mc.id_discente
                JOIN comum.pessoa p ON p.id_pessoa = d.id_pessoa
                LEFT JOIN ensino.situacao_matricula sm ON sm.id_situacao_matricula = mc.id_situacao_matricula
                LEFT JOIN public.curso c ON c.id_curso = d.id_curso
                WHERE mc.id_turma = ?
                  AND mc.id_situacao_matricula NOT IN (3, 5, 10, 11, 12, 23)
                ORDER BY p.nome ASC
            ");
            $stmtAlunos->execute([$idTurma]);
            $alunos = $stmtAlunos->fetchAll();

            // Formatação dos alunos
            $alunosFormatados = [];
            foreach ($alunos as $a) {
                $email = strtolower(trim((string)($a['email'] ?? '')));
                $alunosFormatados[] = [
                    'matricula' => trim((string)$a['matricula']),
                    'nome' => trim((string)$a['nome']),
                    'cpf' => trim((string)$a['cpf_cnpj']),
                    'email' => $email,
                    'situacao' => $a['situacao_matricula'] ?? 'MATRICULADO',
                    'curso' => $a['curso'] ?? '',
                ];
            }

            return [
                'turma' => $turma,
                'docentes' => $docentes,
                'alunos' => $alunosFormatados,
                'total_alunos' => count($alunosFormatados),
            ];

        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao buscar detalhes da turma {$idTurma}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Importa uma turma cadastrada no SIGAA diretamente para o SulaClass com:
     * - Disciplina e turma criadas
     * - Docente associado como Titular
     * - Alunos inseridos em usuarios e matriculados na turma
     *
     * @return array Resumo da importação
     */
    public static function importarTurmaParaSulaClass(int $idTurmaSigaa, int $docenteCriadorId, array $dadosCustomizados = []): array {
        self::garantirColunas();

        $detalhes = self::buscarDetalhesTurma($idTurmaSigaa);
        if (!$detalhes) {
            throw new Exception("Turma #{$idTurmaSigaa} não encontrada no banco do SIGAA.");
        }

        $turmaSigaa = $detalhes['turma'];
        $docentesSigaa = $detalhes['docentes'];
        $alunosSigaa = $detalhes['alunos'];

        $db = Database::getConnection();

        // 1. Verificar se a turma já foi importada anteriormente para o SulaClass
        $stmtChecar = $db->prepare("SELECT id, nome, codigo FROM `turmas` WHERE sigaa_id_turma = ? LIMIT 1");
        $stmtChecar->execute([$idTurmaSigaa]);
        $turmaExistente = $stmtChecar->fetch();
        if ($turmaExistente) {
            // Se já existir e o usuário quiser reutilizar ou já foi criada:
            // Vamos sincronizar os alunos e redirecionar
            $turmaId = (int)$turmaExistente['id'];
            $resAlunos = self::sincronizarAlunosTurma($turmaId, $alunosSigaa);
            return [
                'turma_id' => $turmaId,
                'ja_existia' => true,
                'nome' => $turmaExistente['nome'],
                'codigo' => $turmaExistente['codigo'],
                'total_alunos_importados' => $resAlunos['total_alunos'],
                'novos_usuarios' => $resAlunos['novos_usuarios'],
            ];
        }

        // 2. Definir dados da turma no SulaClass
        $nomeDisciplina = !empty($dadosCustomizados['nome']) ? trim($dadosCustomizados['nome']) : trim($turmaSigaa['nome_disciplina']);
        $descricao = !empty($dadosCustomizados['descricao']) ? trim($dadosCustomizados['descricao']) : ("Semestre " . $turmaSigaa['ano_periodo'] . " - Turma " . $turmaSigaa['codigo_turma'] . " (" . ($turmaSigaa['curso_disciplina'] ?: 'UEMASUL') . ")");
        $salaFisica = !empty($dadosCustomizados['sala_fisica']) ? trim($dadosCustomizados['sala_fisica']) : trim($turmaSigaa['local'] ?? '');
        $corTema = $dadosCustomizados['cor_tema'] ?? 'institucional';
        $tipoProvisionamento = $dadosCustomizados['tipo_provisionamento'] ?? 'AUTOMATICO_FILA';
        $urlManual = trim($dadosCustomizados['url_manual'] ?? '');

        // 3. Determinar o Docente Titular oficial da turma no SulaClass
        // Se o usuário logado for um professor, o titular é ele.
        // Se a turma do SIGAA possui um docente vinculado com e-mail, sincroniza o docente no SulaClass.
        $titularFinalId = $docenteCriadorId;
        $primeiroDocenteSigaa = !empty($docentesSigaa[0]) ? $docentesSigaa[0] : null;

        if ($primeiroDocenteSigaa && !empty($primeiroDocenteSigaa['email'])) {
            $emailPrimeiroDoc = strtolower(trim($primeiroDocenteSigaa['email']));
            $stmtBuscaDoc = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
            $stmtBuscaDoc->execute([$emailPrimeiroDoc]);
            $docIdEncontrado = $stmtBuscaDoc->fetchColumn();

            if (!$docIdEncontrado) {
                $nomeDoc = trim($primeiroDocenteSigaa['nome']);
                $matriculaDoc = $primeiroDocenteSigaa['siape'] ?: ($primeiroDocenteSigaa['matricula_externo'] ?: ('DOC-' . rand(1000, 9999)));
                $avatarDoc = 'https://ui-avatars.com/api/?name=' . urlencode($nomeDoc) . '&background=047857&color=fff';
                $db->prepare("
                    INSERT INTO `usuarios` (nome, email, tipo, matricula, avatar, created_at, updated_at)
                    VALUES (?, ?, 'PROFESSOR', ?, ?, NOW(), NOW())
                ")->execute([$nomeDoc, $emailPrimeiroDoc, $matriculaDoc, $avatarDoc]);
                $docIdEncontrado = (int)$db->lastInsertId();

                $db->prepare("
                    INSERT INTO `docentes_autorizados` (nome, email, matricula)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE nome = VALUES(nome)
                ")->execute([$nomeDoc, $emailPrimeiroDoc, $matriculaDoc]);
            }

            // Se o criador for o próprio professor (mesmo email) ou se for um ADMIN criando
            // associamos o titular da disciplina diretamente ao docente oficial do SIGAA
            $stmtCriadorTipo = $db->prepare("SELECT tipo, email FROM `usuarios` WHERE id = ? LIMIT 1");
            $stmtCriadorTipo->execute([$docenteCriadorId]);
            $criadorInfo = $stmtCriadorTipo->fetch();

            if ($criadorInfo && ($criadorInfo['tipo'] === 'ADMIN' || strtolower($criadorInfo['email']) === $emailPrimeiroDoc)) {
                $titularFinalId = (int)$docIdEncontrado;
            }
        }

        // 4. Criar a turma no SulaClass vinculada ao docente titular
        $turmaId = Turma::criar([
            'nome' => $nomeDisciplina,
            'descricao' => $descricao,
            'sala_fisica' => $salaFisica,
            'cor_tema' => $corTema,
            'professor_id' => $titularFinalId,
            'tipo_provisionamento' => $tipoProvisionamento,
            'url_manual' => $urlManual,
        ]);

        // 5. Gravar os campos de referência do SIGAA na turma recém-criada
        $stmtUpSigaa = $db->prepare("
            UPDATE `turmas` 
            SET sigaa_id_turma = ?, 
                sigaa_codigo_disciplina = ? 
            WHERE id = ?
        ");
        $stmtUpSigaa->execute([$idTurmaSigaa, $turmaSigaa['codigo_disciplina'], $turmaId]);

        // 6. Garantir que o docente titular seja o TITULAR em turmas_professores
        $stmtTit = $db->prepare("
            INSERT INTO `turmas_professores` (turma_id, professor_id, papel)
            VALUES (?, ?, 'TITULAR')
            ON DUPLICATE KEY UPDATE papel = 'TITULAR'
        ");
        $stmtTit->execute([$turmaId, $titularFinalId]);

        // Se o criador for ADMIN e diferente do docente titular, associa o criador como CO_DOCENTE
        if ($docenteCriadorId !== $titularFinalId) {
            $stmtTitCriador = $db->prepare("
                INSERT INTO `turmas_professores` (turma_id, professor_id, papel)
                VALUES (?, ?, 'CO_DOCENTE')
                ON DUPLICATE KEY UPDATE papel = papel
            ");
            $stmtTitCriador->execute([$turmaId, $docenteCriadorId]);
        }

        // 7. Se houver outros docentes na turma do SIGAA (co-docentes), vinculá-los
        foreach ($docentesSigaa as $docSigaa) {
            $emailDoc = strtolower(trim((string)($docSigaa['email'] ?? '')));
            if (!empty($emailDoc) && filter_var($emailDoc, FILTER_VALIDATE_EMAIL)) {
                // Verificar se o docente já existe em usuarios
                $stmtDocUser = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
                $stmtDocUser->execute([$emailDoc]);
                $docUserId = $stmtDocUser->fetchColumn();

                if (!$docUserId) {
                    $nomeDoc = trim($docSigaa['nome']);
                    $matriculaDoc = $docSigaa['siape'] ?: ($docSigaa['matricula_externo'] ?: ('DOC-' . rand(1000, 9999)));
                    $stmtInsDoc = $db->prepare("
                        INSERT INTO `usuarios` (nome, email, tipo, matricula, avatar, created_at, updated_at)
                        VALUES (?, ?, 'PROFESSOR', ?, ?, NOW(), NOW())
                    ");
                    $avatarDoc = 'https://ui-avatars.com/api/?name=' . urlencode($nomeDoc) . '&background=047857&color=fff';
                    $stmtInsDoc->execute([$nomeDoc, $emailDoc, $matriculaDoc, $avatarDoc]);
                    $docUserId = (int)$db->lastInsertId();

                    $db->prepare("
                        INSERT INTO `docentes_autorizados` (nome, email, matricula)
                        VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE nome = VALUES(nome)
                    ")->execute([$nomeDoc, $emailDoc, $matriculaDoc]);
                }

                $docUserId = (int)$docUserId;
                if ($docUserId !== $titularFinalId) {
                    $stmtCo = $db->prepare("
                        INSERT INTO `turmas_professores` (turma_id, professor_id, papel)
                        VALUES (?, ?, 'CO_DOCENTE')
                        ON DUPLICATE KEY UPDATE papel = papel
                    ");
                    $stmtCo->execute([$turmaId, $docUserId]);
                }
            }
        }

        // 7. Matricular todos os discentes ativos na turma
        $resAlunos = self::sincronizarAlunosTurma($turmaId, $alunosSigaa);

        return [
            'turma_id' => $turmaId,
            'ja_existia' => false,
            'nome' => $nomeDisciplina,
            'total_alunos_importados' => $resAlunos['total_alunos'],
            'novos_usuarios' => $resAlunos['novos_usuarios'],
        ];
    }

    /**
     * Matricula uma lista de alunos do SIGAA na turma do SulaClass
     * Se o discente já existe mas alterou o e-mail no SIGAA, o e-mail no SulaClass é atualizado automaticamente.
     */
    public static function sincronizarAlunosTurma(int $turmaId, array $alunosSigaa): array {
        $db = Database::getConnection();

        $totalMatriculados = 0;
        $novosUsuarios = 0;
        $emailsAtualizados = 0;

        $stmtBuscaMatr = $db->prepare("SELECT * FROM `usuarios` WHERE matricula = ? AND matricula IS NOT NULL AND matricula != '' LIMIT 1");
        $stmtBuscaCpf = $db->prepare("SELECT * FROM `usuarios` WHERE (cpf = ? OR REPLACE(REPLACE(cpf, '.', ''), '-', '') = ?) AND cpf IS NOT NULL AND cpf != '' LIMIT 1");
        $stmtBuscaUser = $db->prepare("SELECT * FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");

        $stmtInsUser = $db->prepare("
            INSERT INTO `usuarios` (nome, email, tipo, matricula, cpf, avatar, created_at, updated_at)
            VALUES (?, ?, 'ALUNO', ?, ?, ?, NOW(), NOW())
        ");

        $stmtMatricular = $db->prepare("
            INSERT INTO `matriculas` (turma_id, aluno_id, papel)
            VALUES (?, ?, 'ALUNO')
            ON DUPLICATE KEY UPDATE papel = 'ALUNO'
        ");

        foreach ($alunosSigaa as $aluno) {
            $nome = trim((string)($aluno['nome'] ?? ''));
            $emailSigaa = strtolower(trim((string)($aluno['email'] ?? '')));
            $matricula = trim((string)($aluno['matricula'] ?? ''));
            $cpf = preg_replace('/\D/', '', (string)($aluno['cpf'] ?? ''));

            if (empty($nome)) {
                continue;
            }

            $emailValidoSigaa = (!empty($emailSigaa) && filter_var($emailSigaa, FILTER_VALIDATE_EMAIL));

            // Se o e-mail do SIGAA estiver em branco ou for inválido, gerar e-mail discente provisório
            $emailFinal = $emailValidoSigaa ? $emailSigaa : '';
            if (empty($emailFinal)) {
                if (!empty($matricula)) {
                    $emailFinal = "discente.{$matricula}@uemasul.edu.br";
                } else {
                    $emailFinal = "aluno." . substr(md5($nome . $cpf), 0, 8) . "@uemasul.edu.br";
                }
            }

            // 1. Localizar usuário no SulaClass (prioridade: Matrícula > CPF > E-mail)
            $usuarioExistente = null;

            if (!empty($matricula)) {
                $stmtBuscaMatr->execute([$matricula]);
                $usuarioExistente = $stmtBuscaMatr->fetch(PDO::FETCH_ASSOC);
            }

            if (!$usuarioExistente && !empty($cpf) && strlen($cpf) >= 11) {
                $stmtBuscaCpf->execute([$cpf, $cpf]);
                $usuarioExistente = $stmtBuscaCpf->fetch(PDO::FETCH_ASSOC);
            }

            if (!$usuarioExistente && !empty($emailFinal)) {
                $stmtBuscaUser->execute([$emailFinal]);
                $usuarioExistente = $stmtBuscaUser->fetch(PDO::FETCH_ASSOC);
            }

            // 2. Se o usuário já existe no SulaClass
            if ($usuarioExistente) {
                $usuarioId = (int)$usuarioExistente['id'];

                // Verificar se o e-mail no SIGAA é válido e mudou em relação ao cadastro no SulaClass
                if ($emailValidoSigaa && strtolower($usuarioExistente['email']) !== $emailSigaa) {
                    // Limpar registro duplicado/órfão se o novo e-mail já estiver cadastrado em outro id
                    $stmtOutro = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? AND id != ? LIMIT 1");
                    $stmtOutro->execute([$emailSigaa, $usuarioId]);
                    $outroId = $stmtOutro->fetchColumn();

                    if ($outroId) {
                        // Se o outro registro não tiver turmas nem entregas, remove para liberar o e-mail
                        $stmtCheckAtiv = $db->prepare("SELECT COUNT(*) FROM `matriculas` WHERE aluno_id = ?");
                        $stmtCheckAtiv->execute([(int)$outroId]);
                        $qtdMatrOutro = (int)$stmtCheckAtiv->fetchColumn();

                        if ($qtdMatrOutro === 0) {
                            $db->prepare("DELETE FROM `usuarios` WHERE id = ?")->execute([(int)$outroId]);
                        }
                    }

                    // Atualiza o e-mail do aluno para o novo e-mail do SIGAA e limpa google_id para re-vincular
                    $stmtUpEmail = $db->prepare("
                        UPDATE `usuarios` 
                        SET email = ?, 
                            google_id = NULL,
                            nome = COALESCE(NULLIF(?, ''), nome), 
                            matricula = COALESCE(matricula, ?), 
                            cpf = COALESCE(cpf, ?),
                            updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $stmtUpEmail->execute([$emailSigaa, $nome, $matricula ?: null, $cpf ?: null, $usuarioId]);
                    $emailsAtualizados++;
                    error_log("[SulaClass SIGAA] E-mail do aluno ID {$usuarioId} atualizado para '{$emailSigaa}' (anterior: '{$usuarioExistente['email']}').");
                } else {
                    // Atualiza apenas matrícula e CPF caso estivessem nulos
                    if (!empty($matricula) || !empty($cpf)) {
                        $db->prepare("
                            UPDATE `usuarios` 
                            SET matricula = COALESCE(matricula, ?), 
                                cpf = COALESCE(cpf, ?),
                                nome = COALESCE(NULLIF(?, ''), nome),
                                updated_at = NOW()
                            WHERE id = ?
                        ")->execute([$matricula ?: null, $cpf ?: null, $nome, $usuarioId]);
                    }
                }
            } else {
                // 3. Cadastrar novo aluno
                $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($nome) . '&background=0d9488&color=fff';
                $stmtInsUser->execute([$nome, $emailFinal, $matricula ?: null, $cpf ?: null, $avatar]);
                $usuarioId = (int)$db->lastInsertId();
                $novosUsuarios++;
            }

            // 4. Inserir na tabela de matrículas da turma
            $stmtMatricular->execute([$turmaId, $usuarioId]);
            $totalMatriculados++;
        }

        return [
            'total_alunos' => $totalMatriculados,
            'novos_usuarios' => $novosUsuarios,
            'emails_atualizados' => $emailsAtualizados,
        ];
    }

    /**
     * Adiciona aos registros do SIGAA a informação se já existe turma criada no SulaClass
     */
    private static function adicionarStatusImportacaoSulaClass(array $turmasSigaa): array {
        if (empty($turmasSigaa)) {
            return [];
        }

        $db = Database::getConnection();
        $sigaaIds = array_column($turmasSigaa, 'id_turma');

        // Mapear turmas já existentes no SulaClass
        $turmasExistentes = [];
        if (!empty($sigaaIds)) {
            $inClause = implode(',', array_map('intval', $sigaaIds));
            $stmtEx = $db->query("
                SELECT id, sigaa_id_turma, nome, codigo 
                FROM `turmas` 
                WHERE sigaa_id_turma IN ({$inClause})
            ");
            while ($row = $stmtEx->fetch(PDO::FETCH_ASSOC)) {
                $turmasExistentes[(int)$row['sigaa_id_turma']] = $row;
            }
        }

        $resultado = [];
        foreach ($turmasSigaa as $t) {
            $idSigaa = (int)$t['id_turma'];
            $jaExiste = isset($turmasExistentes[$idSigaa]);

            $resultado[] = [
                'id_turma' => $idSigaa,
                'ano' => (int)$t['ano'],
                'periodo' => (int)$t['periodo'],
                'ano_periodo' => "{$t['ano']}.{$t['periodo']}",
                'codigo_turma' => $t['codigo_turma'] ?? '',
                'codigo_disciplina' => $t['codigo_disciplina'] ?? '',
                'nome_disciplina' => $t['nome_disciplina'] ?? '',
                'ch_total' => !empty($t['ch_total']) ? "{$t['ch_total']}h" : '',
                'descricao_horario' => $t['descricao_horario'] ?? '',
                'local' => $t['local'] ?? '',
                'unidade_academica' => $t['unidade_academica'] ?? '',
                'curso_disciplina' => $t['curso_disciplina'] ?? '',
                'situacao_turma' => $t['situacao_turma'] ?? '',
                'docente_nome' => $t['docente_nome'] ?? ($t['docentes_nomes'] ?? ''),
                'docente_email' => $t['docente_email'] ?? ($t['docentes_emails'] ?? ''),
                'total_alunos' => (int)($t['total_alunos'] ?? 0),
                'ja_importada' => $jaExiste,
                'sulaclass_turma_id' => $jaExiste ? (int)$turmasExistentes[$idSigaa]['id'] : null,
                'sulaclass_codigo' => $jaExiste ? $turmasExistentes[$idSigaa]['codigo'] : null,
            ];
        }

        return $resultado;
    }

    /**
     * Verifica se um e-mail (ou CPF) pertence a um docente oficial com turmas ofertadas no período vigente do SIGAA.
     * Retorna os dados do docente e total de turmas ativas se confirmado, ou null caso contrário.
     *
     * @param string $email
     * @param string|null $cpf
     * @return array|null [ 'nome', 'email', 'cpf', 'siape', 'qtd_turmas', 'ano', 'periodo', 'rotulo_periodo' ]
     */
    public static function verificarDocenteComTurmaVigente(string $email, ?string $cpf = null): ?array {
        $emailLimpo = strtolower(trim($email));
        if (empty($emailLimpo)) {
            return null;
        }

        if (!SigaaDatabase::isDisponivel()) {
            return null;
        }

        $vigente = self::getPeriodoVigente();
        $ano = $vigente['ano'];
        $periodo = $vigente['periodo'];

        try {
            $pg = SigaaDatabase::getConnection();
            $cpfNumeros = !empty($cpf) ? preg_replace('/\D/', '', $cpf) : '';

            $sql = "
                SELECT p.nome, p.email, p.cpf_cnpj, s.siape, de.matricula as matricula_externo,
                       count(t.id_turma) as qtd_turmas
                FROM ensino.docente_turma dt
                JOIN ensino.turma t ON t.id_turma = dt.id_turma
                LEFT JOIN rh.servidor s ON s.id_servidor = dt.id_docente
                LEFT JOIN ensino.docente_externo de ON de.id_docente_externo = dt.id_docente_externo
                LEFT JOIN comum.pessoa p ON p.id_pessoa = COALESCE(s.id_pessoa, de.id_pessoa)
                WHERE t.ano = :ano 
                  AND t.periodo = :periodo
                  AND t.id_situacao_turma NOT IN (4)
                  AND (
                      LOWER(TRIM(p.email)) = LOWER(TRIM(:email))
                      " . (!empty($cpfNumeros) ? " OR REGEXP_REPLACE(p.cpf_cnpj::text, '[^0-9]', '', 'g') = :cpf " : "") . "
                  )
                GROUP BY p.nome, p.email, p.cpf_cnpj, s.siape, de.matricula
                HAVING count(t.id_turma) > 0
                LIMIT 1
            ";

            $stmt = $pg->prepare($sql);
            $params = [
                ':ano' => $ano,
                ':periodo' => $periodo,
                ':email' => $emailLimpo,
            ];
            if (!empty($cpfNumeros)) {
                $params[':cpf'] = $cpfNumeros;
            }
            $stmt->execute($params);
            $row = $stmt->fetch();

            if (!$row) {
                return null;
            }

            return [
                'nome' => trim($row['nome'] ?? ''),
                'email' => strtolower(trim($row['email'] ?? $emailLimpo)),
                'cpf' => !empty($row['cpf_cnpj']) ? preg_replace('/\D/', '', $row['cpf_cnpj']) : null,
                'siape' => trim($row['siape'] ?? ($row['matricula_externo'] ?? '')),
                'qtd_turmas' => (int)($row['qtd_turmas'] ?? 0),
                'ano' => $ano,
                'periodo' => $periodo,
                'rotulo_periodo' => $vigente['rotulo']
            ];

        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao verificar docente com turma vigente: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Verifica e promove automaticamente um usuário de ALUNO para PROFESSOR caso ele possua turmas
     * no período vigente do SIGAA, atualizando as tabelas usuarios, docentes_autorizados e a sessão.
     *
     * @param array|int $usuarioOuId ID do usuário ou array de dados do usuário
     * @return bool True se o usuário foi promovido a PROFESSOR, False caso contrário
     */
    public static function promoverDocenteSeTiverTurmasVigentes($usuarioOuId): bool {
        $db = Database::getConnection();

        $usuario = null;
        if (is_int($usuarioOuId) || is_numeric($usuarioOuId)) {
            $stmt = $db->prepare("SELECT * FROM `usuarios` WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$usuarioOuId]);
            $usuario = $stmt->fetch();
        } elseif (is_array($usuarioOuId)) {
            $usuario = $usuarioOuId;
            if (empty($usuario['email']) && !empty($usuario['id'])) {
                $stmt = $db->prepare("SELECT * FROM `usuarios` WHERE id = ? LIMIT 1");
                $stmt->execute([(int)$usuario['id']]);
                $usuario = $stmt->fetch() ?: $usuario;
            }
        }

        if (!$usuario || empty($usuario['id'])) {
            return false;
        }

        // Se for ADMIN, não rebaixa nem altera
        if (($usuario['tipo'] ?? '') === 'ADMIN') {
            return false;
        }

        // Se já for PROFESSOR, permissão já concedida
        if (($usuario['tipo'] ?? '') === 'PROFESSOR') {
            return true;
        }

        $email = strtolower(trim($usuario['email'] ?? ''));
        if (empty($email)) {
            return false;
        }

        $cpf = $usuario['cpf'] ?? null;
        $docenteSigaa = self::verificarDocenteComTurmaVigente($email, $cpf);

        if (!$docenteSigaa || $docenteSigaa['qtd_turmas'] <= 0) {
            return false;
        }

        // Promove no MySQL (tabela usuarios)
        $matricula = !empty($docenteSigaa['siape']) ? $docenteSigaa['siape'] : ($usuario['matricula'] ?? null);
        $cpfFinal = !empty($docenteSigaa['cpf']) ? $docenteSigaa['cpf'] : $cpf;

        $stmtUp = $db->prepare("
            UPDATE `usuarios` 
            SET tipo = 'PROFESSOR',
                matricula = COALESCE(matricula, ?),
                cpf = COALESCE(cpf, ?),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmtUp->execute([$matricula, $cpfFinal, (int)$usuario['id']]);

        // Insere/atualiza na tabela `docentes_autorizados`
        try {
            require_once __DIR__ . '/Docente.php';
            Docente::adicionar(
                $docenteSigaa['nome'] ?: ($usuario['nome'] ?? 'Docente'),
                $email,
                $matricula,
                'SIGAA ' . $docenteSigaa['rotulo_periodo'],
                $cpfFinal,
                'PROFESSOR'
            );
        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Falha ao registrar docente_autorizado: " . $e->getMessage());
        }

        // Atualiza a sessão PHP ativa do usuário logado
        if (isset($_SESSION['usuario']['id']) && (int)$_SESSION['usuario']['id'] === (int)$usuario['id']) {
            $_SESSION['usuario']['tipo'] = 'PROFESSOR';
            if (!empty($matricula)) $_SESSION['usuario']['matricula'] = $matricula;
            if (!empty($cpfFinal)) $_SESSION['usuario']['cpf'] = $cpfFinal;
        }

        return true;
    }

    /**
     * Localiza um discente no SIGAA pelo endereço de e-mail.
     * Retorna array com matricula, nome, cpf e email ou null.
     */
    public static function buscarDiscentePorEmail(string $email): ?array {
        $emailLimpo = strtolower(trim($email));
        if (empty($emailLimpo) || !filter_var($emailLimpo, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        try {
            if (!SigaaDatabase::isDisponivel()) {
                return null;
            }

            $pg = SigaaDatabase::getConnection();
            $stmt = $pg->prepare("
                SELECT d.matricula, p.nome, p.cpf_cnpj as cpf, p.email
                FROM public.discente d
                JOIN comum.pessoa p ON p.id_pessoa = d.id_pessoa
                WHERE LOWER(TRIM(p.email)) = LOWER(?)
                ORDER BY d.id_discente DESC
                LIMIT 1
            ");
            $stmt->execute([$emailLimpo]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($res) {
                return [
                    'matricula' => trim((string)$res['matricula']),
                    'nome'      => trim((string)$res['nome']),
                    'cpf'       => preg_replace('/\D/', '', (string)($res['cpf'] ?? '')),
                    'email'     => strtolower(trim((string)$res['email']))
                ];
            }

            return null;
        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao buscar discente por e-mail no SIGAA: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Busca o e-mail oficial atual cadastrado no SIGAA para um discente (por matrícula ou CPF).
     * Retorna o e-mail em minúsculas ou null.
     */
    public static function buscarEmailAtualDiscenteNoSigaa(string $matricula, ?string $cpf = null): ?string {
        $matrLimpa = trim($matricula);
        $cpfLimpo = preg_replace('/\D/', '', (string)($cpf ?? ''));

        if (empty($matrLimpa) && empty($cpfLimpo)) {
            return null;
        }

        try {
            if (!SigaaDatabase::isDisponivel()) {
                return null;
            }

            $pg = SigaaDatabase::getConnection();
            $stmt = $pg->prepare("
                SELECT p.email
                FROM public.discente d
                JOIN comum.pessoa p ON p.id_pessoa = d.id_pessoa
                WHERE (? != '' AND d.matricula = ?)
                   OR (? != '' AND p.cpf_cnpj = ?)
                ORDER BY d.id_discente DESC
                LIMIT 1
            ");
            $stmt->execute([$matrLimpa, $matrLimpa, $cpfLimpo, $cpfLimpo]);
            $email = $stmt->fetchColumn();

            if (!empty($email)) {
                $emailLimpo = strtolower(trim((string)$email));
                if (filter_var($emailLimpo, FILTER_VALIDATE_EMAIL)) {
                    return $emailLimpo;
                }
            }

            return null;
        } catch (\Throwable $e) {
            error_log("[SulaClass SIGAA] Erro ao buscar e-mail atual do discente no SIGAA: " . $e->getMessage());
            return null;
        }
    }
}
