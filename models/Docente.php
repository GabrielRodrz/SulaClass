<?php
/**
 * ==============================================================================
 * Model: Docente
 * Gerenciamento de Docentes Autorizados & Importação de CSV para Google Login
 * Unificação de E-mail Google, CPF e Matrícula
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';

class Docente {

    private static bool $tabelaVerificada = false;

    /**
     * Garante que a tabela docentes_autorizados e as colunas do Google/CPF existam
     */
    public static function garantirTabela(): void {
        if (self::$tabelaVerificada) return;

        try {
            $db = Database::getConnection();

            // 1. Criar tabela de docentes autorizados (se não existir)
            $db->exec("
                CREATE TABLE IF NOT EXISTS `docentes_autorizados` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `nome` VARCHAR(150) NOT NULL,
                    `email` VARCHAR(191) NOT NULL UNIQUE,
                    `cpf` VARCHAR(20) NULL,
                    `matricula` VARCHAR(50) NULL,
                    `departamento` VARCHAR(100) NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_docentes_email` (`email`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // 2. Garantir coluna CPF em docentes_autorizados se a tabela já existia sem ela
            $colsCpfDoc = $db->query("SHOW COLUMNS FROM `docentes_autorizados` LIKE 'cpf'")->fetchAll();
            if (empty($colsCpfDoc)) {
                $db->exec("ALTER TABLE `docentes_autorizados` ADD COLUMN `cpf` VARCHAR(20) NULL AFTER `email`");
                $db->exec("ALTER TABLE `docentes_autorizados` ADD INDEX `idx_docentes_cpf` (`cpf`)");
            }

            // 3. Garantir colunas google_id e cpf em usuarios
            $colsG = $db->query("SHOW COLUMNS FROM `usuarios` LIKE 'google_id'")->fetchAll();
            if (empty($colsG)) {
                $db->exec("ALTER TABLE `usuarios` ADD COLUMN `google_id` VARCHAR(100) NULL AFTER `email`");
                $db->exec("ALTER TABLE `usuarios` ADD INDEX `idx_usuarios_google_id` (`google_id`)");
            }

            $colsCpfUser = $db->query("SHOW COLUMNS FROM `usuarios` LIKE 'cpf'")->fetchAll();
            if (empty($colsCpfUser)) {
                $db->exec("ALTER TABLE `usuarios` ADD COLUMN `cpf` VARCHAR(20) NULL AFTER `matricula`");
                $db->exec("ALTER TABLE `usuarios` ADD INDEX `idx_usuarios_cpf` (`cpf`)");
            }

            // 4. Tornar senha nula para usuários que entram via Google
            $db->exec("ALTER TABLE `usuarios` MODIFY COLUMN `senha` VARCHAR(255) NULL");

            // 5. Garantir que a conta Super Admin institucional padrão exista no banco (sem matrícula e sem centro)
            $db->exec("
                INSERT INTO `usuarios` (`nome`, `email`, `senha`, `tipo`, `matricula`, `cpf`, `avatar`)
                VALUES ('Administrador (SulaClass)', 'noreplay.sda@uemasul.edu.br', NULL, 'ADMIN', NULL, NULL, 'https://ui-avatars.com/api/?name=Admin&background=047857&color=fff')
                ON DUPLICATE KEY UPDATE tipo = 'ADMIN';

                UPDATE `docentes_autorizados`
                SET matricula = NULL, departamento = NULL
                WHERE LOWER(email) IN ('noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br');

                UPDATE `usuarios`
                SET matricula = NULL
                WHERE LOWER(email) IN ('noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br');
            ");

            // 6. Criar tabela de configurações do sistema (trava de acesso externo, etc.)
            $db->exec("
                CREATE TABLE IF NOT EXISTS `configuracoes_sistema` (
                    `chave` VARCHAR(64) PRIMARY KEY,
                    `valor` TEXT NOT NULL,
                    `descricao` VARCHAR(255) NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                INSERT INTO `configuracoes_sistema` (`chave`, `valor`, `descricao`)
                VALUES ('permitir_novos_externos', '0', 'Permitir novos logins com e-mails fora do domínio @uemasul.edu.br')
                ON DUPLICATE KEY UPDATE chave = chave;

                INSERT INTO `configuracoes_sistema` (`chave`, `valor`, `descricao`)
                VALUES ('permitir_todos_criar_turmas', '0', 'Permitir que todos os usuários (incluindo alunos) criem turmas')
                ON DUPLICATE KEY UPDATE chave = chave;
            ");

            self::$tabelaVerificada = true;
        } catch (Exception $e) {
            error_log("Erro em Docente::garantirTabela: " . $e->getMessage());
        }
    }

    /**
     * Remove pontuação do CPF deixando apenas dígitos
     */
    public static function sanitizarCpf(?string $cpf): ?string {
        if (!$cpf) return null;
        $limpo = preg_replace('/[^0-9]/', '', $cpf);
        return !empty($limpo) ? $limpo : null;
    }

    /**
     * Formata CPF com máscara (000.000.000-00)
     */
    public static function formatarCpf(?string $cpf): string {
        $limpo = self::sanitizarCpf($cpf);
        if (!$limpo || strlen($limpo) !== 11) return $cpf ?: '---';
        return substr($limpo, 0, 3) . '.' . substr($limpo, 3, 3) . '.' . substr($limpo, 6, 3) . '-' . substr($limpo, 9, 2);
    }

    /**
     * Verifica se um e-mail pertence a um docente autorizado
     */
    public static function isDocenteAutorizado(string $email): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $emailLimpo = strtolower(trim($email));

        // Checar na tabela de docentes autorizados
        $stmt = $db->prepare("SELECT id FROM `docentes_autorizados` WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([$emailLimpo]);
        if ($stmt->fetch()) {
            return true;
        }

        // Checar também se o usuário já é professor/admin na tabela de usuários
        $stmtUser = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? AND tipo IN ('PROFESSOR', 'ADMIN') LIMIT 1");
        $stmtUser->execute([$emailLimpo]);
        if ($stmtUser->fetch()) {
            return true;
        }

        // NOVO: Consulta automática no SIGAA para verificar se tem turmas no período vigente
        try {
            require_once __DIR__ . '/SigaaIntegracao.php';
            $docenteSigaa = SigaaIntegracao::verificarDocenteComTurmaVigente($emailLimpo);
            if ($docenteSigaa && $docenteSigaa['qtd_turmas'] > 0) {
                self::adicionar(
                    $docenteSigaa['nome'] ?: explode('@', $emailLimpo)[0],
                    $emailLimpo,
                    $docenteSigaa['siape'],
                    'SIGAA ' . $docenteSigaa['rotulo_periodo'],
                    $docenteSigaa['cpf'],
                    'PROFESSOR'
                );
                return true;
            }
        } catch (\Throwable $e) {
            error_log("[SulaClass Docente] Erro ao consultar SIGAA em isDocenteAutorizado: " . $e->getMessage());
        }

        return false;
    }

    /**
     * Verifica se novos logins com e-mails externos (fora de @uemasul.edu.br) estão liberados
     */
    public static function isPermitidoNovosExternos(): bool {
        self::garantirTabela();
        $db = Database::getConnection();
        try {
            $stmt = $db->query("SELECT valor FROM `configuracoes_sistema` WHERE chave = 'permitir_novos_externos' LIMIT 1");
            $v = $stmt ? $stmt->fetchColumn() : null;
            return ($v === '1' || $v === 1 || $v === 'true');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Alterna ou define a trava de login para novos usuários externos
     */
    public static function alternarPermissaoNovosExternos(?bool $permitir = null): bool {
        self::garantirTabela();
        $db = Database::getConnection();
        $atual = self::isPermitidoNovosExternos();
        $novoValor = ($permitir !== null) ? ($permitir ? '1' : '0') : ($atual ? '0' : '1');
        
        $stmt = $db->prepare("
            INSERT INTO `configuracoes_sistema` (chave, valor, descricao, updated_at)
            VALUES ('permitir_novos_externos', ?, 'Permitir novos logins com e-mails fora do domínio @uemasul.edu.br', NOW())
            ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = NOW()
        ");
        $stmt->execute([$novoValor]);
        return ($novoValor === '1');
    }

    /**
     * Verifica se qualquer usuário (inclusive alunos) tem permissão geral para criar turmas
     */
    public static function isPermitidoTodosCriarTurmas(): bool {
        self::garantirTabela();
        $db = Database::getConnection();
        try {
            $stmt = $db->query("SELECT valor FROM `configuracoes_sistema` WHERE chave = 'permitir_todos_criar_turmas' LIMIT 1");
            $v = $stmt ? $stmt->fetchColumn() : null;
            return ($v === '1' || $v === 1 || $v === 'true');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Alterna ou define a trava geral de criação de turmas para todos os usuários
     */
    public static function alternarPermissaoTodosCriarTurmas(?bool $permitir = null): bool {
        self::garantirTabela();
        $db = Database::getConnection();
        $atual = self::isPermitidoTodosCriarTurmas();
        $novoValor = ($permitir !== null) ? ($permitir ? '1' : '0') : ($atual ? '0' : '1');
        
        $stmt = $db->prepare("
            INSERT INTO `configuracoes_sistema` (chave, valor, descricao, updated_at)
            VALUES ('permitir_todos_criar_turmas', ?, 'Permitir que todos os usuários (incluindo alunos) criem turmas', NOW())
            ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = NOW()
        ");
        $stmt->execute([$novoValor]);
        return ($novoValor === '1');
    }

    /**
     * Verifica se o usuário atual tem permissão para criar turmas
     * (Docentes e Admins sempre podem; Alunos dependem da trava geral do sistema)
     */
    public static function podeCriarTurmas(?array $usuario): bool {
        if (!$usuario) return false;
        if (in_array($usuario['tipo'] ?? '', ['PROFESSOR', 'ADMIN'])) {
            return true;
        }
        return self::isPermitidoTodosCriarTurmas();
    }

    /**
     * Busca docente autorizado por e-mail
     */
    public static function buscarPorEmail(string $email): ?array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM `docentes_autorizados` WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca unificada: encontra a conta vinculada por E-mail, CPF ou Matrícula
     */
    public static function buscarPorQualquerIdentificador(string $identificador): ?array {
        self::garantirTabela();
        $db = Database::getConnection();

        $termo = trim($identificador);
        $termoLower = strtolower($termo);
        $cpfLimpo = preg_replace('/[^0-9]/', '', $termo);

        // 1. Tentar buscar em docentes_autorizados
        $sqlDoc = "
            SELECT * FROM `docentes_autorizados`
            WHERE LOWER(email) = ?
               OR LOWER(matricula) = ?
               OR (? != '' AND (REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? OR cpf = ?))
            LIMIT 1
        ";
        $stmt = $db->prepare($sqlDoc);
        $stmt->execute([$termoLower, $termoLower, $cpfLimpo, $cpfLimpo, $termo]);
        $doc = $stmt->fetch();
        if ($doc) {
            $doc['origem'] = 'docente';
            return $doc;
        }

        // 2. Tentar buscar em usuarios
        $sqlUser = "
            SELECT * FROM `usuarios`
            WHERE LOWER(email) = ?
               OR LOWER(matricula) = ?
               OR (? != '' AND (REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? OR cpf = ?))
            LIMIT 1
        ";
        $stmtUser = $db->prepare($sqlUser);
        $stmtUser->execute([$termoLower, $termoLower, $cpfLimpo, $cpfLimpo, $termo]);
        $user = $stmtUser->fetch();
        if ($user) {
            $user['origem'] = 'usuario';
            return $user;
        }

        return null;
    }

    /**
     * Garante que um docente tenha registro na tabela `usuarios` e retorna seu ID de usuário
     */
    public static function sincronizarUsuarioDocente(string $nome, string $email, ?string $matricula = null, ?string $cpf = null): int {
        self::garantirTabela();
        $db = Database::getConnection();
        $emailLimpo = strtolower(trim($email));

        $stmt = $db->prepare("SELECT id, tipo FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
        $stmt->execute([$emailLimpo]);
        $u = $stmt->fetch();

        if ($u) {
            if ($u['tipo'] === 'ALUNO') {
                $db->prepare("UPDATE `usuarios` SET tipo = 'PROFESSOR' WHERE id = ?")->execute([$u['id']]);
            }
            return (int)$u['id'];
        }

        $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($nome) . '&background=047857&color=fff';
        $stmtIns = $db->prepare("
            INSERT INTO `usuarios` (nome, email, tipo, matricula, cpf, avatar)
            VALUES (?, ?, 'PROFESSOR', ?, ?, ?)
        ");
        $stmtIns->execute([$nome, $emailLimpo, $matricula, self::sanitizarCpf($cpf), $avatar]);
        return (int)$db->lastInsertId();
    }

    /**
     * Lista todos os docentes disponíveis para atribuir como responsável de turma.
     * Sincroniza os docentes autorizados com a tabela usuarios e retorna ordenado por nome.
     */
    public static function listarDocentesParaSelecao(): array {
        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Sincronizar todos os docentes de docentes_autorizados com usuarios
        $autorizados = $db->query("SELECT nome, email, matricula, cpf FROM `docentes_autorizados`")->fetchAll();
        foreach ($autorizados as $aut) {
            self::sincronizarUsuarioDocente($aut['nome'], $aut['email'], $aut['matricula'] ?? null, $aut['cpf'] ?? null);
        }

        // 2. Retornar todos os usuários que são PROFESSOR ou ADMIN
        $stmt = $db->query("
            SELECT id, nome, email, tipo, matricula, avatar 
            FROM `usuarios` 
            WHERE tipo IN ('PROFESSOR', 'ADMIN')
            ORDER BY CASE WHEN tipo = 'ADMIN' THEN 0 ELSE 1 END, nome ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Listar todos os docentes e administradores autorizados com dados de acesso Google
     */
    /**
     * Listar todos os usuários autorizados (Docentes, Alunos e Administradores)
     */
    public static function listarTodos(): array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT 
                COALESCE(d.id, 0) AS id,
                COALESCE(d.id, 0) AS docente_id,
                u.id AS usuario_id,
                COALESCE(u.nome, d.nome) AS nome,
                COALESCE(u.email, d.email) AS email,
                COALESCE(u.cpf, d.cpf) AS cpf,
                COALESCE(u.matricula, d.matricula) AS matricula,
                d.departamento,
                u.tipo AS tipo,
                u.avatar AS usuario_avatar,
                u.google_id AS usuario_google_id,
                COALESCE(u.created_at, d.created_at) AS created_at,
                u.updated_at AS usuario_ultimo_acesso
            FROM usuarios u
            LEFT JOIN docentes_autorizados d ON LOWER(d.email) = LOWER(u.email)
            UNION
            SELECT 
                d.id AS id,
                d.id AS docente_id,
                0 AS usuario_id,
                d.nome,
                d.email,
                d.cpf,
                d.matricula,
                d.departamento,
                'PROFESSOR' AS tipo,
                NULL AS usuario_avatar,
                NULL AS usuario_google_id,
                d.created_at,
                NULL AS usuario_ultimo_acesso
            FROM docentes_autorizados d
            WHERE LOWER(d.email) NOT IN (SELECT LOWER(email) FROM usuarios)
            ORDER BY 
                CASE 
                    WHEN tipo = 'ADMIN' THEN 1 
                    WHEN tipo = 'PROFESSOR' THEN 2 
                    ELSE 3 
                END ASC, 
                nome ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Adicionar ou atualizar um usuário (Docente, Aluno ou Administrador) individualmente
     */
    public static function adicionar(
        string $nome, 
        string $email, 
        ?string $matricula = null, 
        ?string $departamento = null, 
        ?string $cpf = null,
        string $tipo = 'PROFESSOR'
    ): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $nome = trim($nome);
        $email = strtolower(trim($email));
        $matricula = $matricula ? trim($matricula) : null;
        $departamento = $departamento ? trim($departamento) : null;
        $cpfSanitizado = self::sanitizarCpf($cpf);
        $tipo = in_array(strtoupper($tipo), ['ADMIN', 'PROFESSOR', 'ALUNO']) ? strtoupper($tipo) : 'PROFESSOR';

        if (empty($nome) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Nome e e-mail válido são obrigatórios.");
        }

        // Se for DOCENTE ou ADMIN, insere/atualiza em docentes_autorizados
        if ($tipo === 'PROFESSOR' || $tipo === 'ADMIN') {
            $stmt = $db->prepare("
                INSERT INTO `docentes_autorizados` (nome, email, cpf, matricula, departamento)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    nome = VALUES(nome),
                    cpf = COALESCE(VALUES(cpf), cpf),
                    matricula = COALESCE(VALUES(matricula), matricula),
                    departamento = COALESCE(VALUES(departamento), departamento)
            ");
            $stmt->execute([$nome, $email, $cpfSanitizado, $matricula, $departamento]);
        } else {
            // Se for ALUNO, remove de docentes_autorizados caso existisse
            $db->prepare("DELETE FROM `docentes_autorizados` WHERE LOWER(email) = ?")->execute([$email]);
        }

        // Inserir ou atualizar na tabela `usuarios`
        $stmtBuscaUser = $db->prepare("SELECT id, tipo FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
        $stmtBuscaUser->execute([$email]);
        $usuarioExistente = $stmtBuscaUser->fetch();

        if ($usuarioExistente) {
            // Preservar ADMIN para que importações em lote nunca rebaixem administradores
            $novoTipo = ($usuarioExistente['tipo'] === 'ADMIN') ? 'ADMIN' : $tipo;
            $stmtUp = $db->prepare("
                UPDATE `usuarios` 
                SET tipo = ?, 
                    nome = IF(nome IS NULL OR nome = '', ?, nome),
                    matricula = COALESCE(?, matricula),
                    cpf = COALESCE(?, cpf)
                WHERE id = ?
            ");
            return $stmtUp->execute([$novoTipo, $nome, $matricula, $cpfSanitizado, $usuarioExistente['id']]);
        } else {
            $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($nome) . '&background=' . ($tipo === 'ADMIN' ? '6B21A8' : ($tipo === 'PROFESSOR' ? '047857' : '26247B')) . '&color=fff';
            $stmtIns = $db->prepare("
                INSERT INTO `usuarios` (nome, email, tipo, matricula, cpf, avatar, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            return $stmtIns->execute([$nome, $email, $tipo, $matricula, $cpfSanitizado, $avatar]);
        }
    }

    /**
     * Buscar docente autorizado por ID
     */
    public static function buscarPorId(int $id): ?array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM `docentes_autorizados` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Atualizar dados de um docente ou administrador
     */
    public static function atualizar(
        int $id, 
        string $nome, 
        string $email, 
        ?string $matricula = null, 
        ?string $departamento = null, 
        ?string $cpf = null,
        ?string $tipo = null
    ): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $nome = trim($nome);
        $email = strtolower(trim($email));
        $matricula = !empty($matricula) ? trim($matricula) : null;
        $departamento = !empty($departamento) ? trim($departamento) : null;
        $cpfSanitizado = !empty($cpf) ? self::sanitizarCpf($cpf) : null;

        if (empty($nome) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Nome e e-mail válido são obrigatórios.");
        }

        // Buscar dados antigos para sincronizar com usuarios caso o e-mail tenha sido alterado
        $emailAntigo = $email;
        if ($id > 0) {
            $stmtAntigo = $db->prepare("SELECT email FROM `docentes_autorizados` WHERE id = ?");
            $stmtAntigo->execute([$id]);
            $antigo = $stmtAntigo->fetchColumn();
            if ($antigo) $emailAntigo = strtolower(trim((string)$antigo));
        }

        // Proteção do Super Admin padrão
        $isSuperAdmin = in_array($emailAntigo, ['noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br']);
        if ($isSuperAdmin && $tipo !== null && $tipo !== 'ADMIN') {
            throw new Exception("A conta institucional padrão (noreplay.sda@uemasul.edu.br) é protegida e deve permanecer como Administrador.");
        }

        if ($id > 0) {
            $stmt = $db->prepare("
                UPDATE `docentes_autorizados`
                SET nome = ?,
                    email = ?,
                    cpf = ?,
                    matricula = ?,
                    departamento = ?
                WHERE id = ?
            ");
            $sucesso = $stmt->execute([$nome, $email, $cpfSanitizado, $matricula, $departamento, $id]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO `docentes_autorizados` (nome, email, cpf, matricula, departamento)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE nome = VALUES(nome), cpf = VALUES(cpf), matricula = VALUES(matricula), departamento = VALUES(departamento)
            ");
            $sucesso = $stmt->execute([$nome, $email, $cpfSanitizado, $matricula, $departamento]);
        }

        // Sincronizar com tabela `usuarios`
        $tipoClause = ($tipo && in_array($tipo, ['ADMIN', 'PROFESSOR', 'ALUNO']) && !$isSuperAdmin) ? ", tipo = '{$tipo}'" : "";
        $db->prepare("
            UPDATE `usuarios`
            SET nome = ?,
                email = ?,
                cpf = ?,
                matricula = ?
                {$tipoClause}
            WHERE LOWER(email) IN (?, ?)
        ")->execute([$nome, $email, $cpfSanitizado, $matricula, $emailAntigo, $email]);

        // Se o tipo foi definido como ALUNO, remove da lista de docentes_autorizados
        if ($tipo === 'ALUNO') {
            $db->prepare("DELETE FROM `docentes_autorizados` WHERE LOWER(email) IN (?, ?)")
               ->execute([$emailAntigo, $email]);
        }

        return $sucesso;
    }

    /**
     * Alternar papel entre Administrador, Docente e Aluno
     */
    public static function alternarPapel(int $usuarioId, string $email, string $novoPapel, string $emailExecutor): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $email = strtolower(trim($email));
        $emailExecutor = strtolower(trim($emailExecutor));
        $novoPapel = strtoupper(trim($novoPapel));

        if (!in_array($novoPapel, ['ADMIN', 'PROFESSOR', 'ALUNO'])) {
            throw new Exception("Papel inválido. Escolha ADMIN, PROFESSOR ou ALUNO.");
        }

        // Proteções Críticas de Segurança
        if (in_array($email, ['noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br'])) {
            throw new Exception("A conta institucional padrão (noreplay.sda@uemasul.edu.br) é o Super Admin de produção e não pode ser alterada.");
        }

        if ($email === $emailExecutor) {
            throw new Exception("Você não pode alterar os privilégios da sua própria conta logada.");
        }

        // Atualizar em usuarios
        if ($usuarioId > 0) {
            $stmt = $db->prepare("UPDATE `usuarios` SET tipo = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$novoPapel, $usuarioId]);
        } else {
            $stmt = $db->prepare("UPDATE `usuarios` SET tipo = ?, updated_at = NOW() WHERE LOWER(email) = ?");
            $stmt->execute([$novoPapel, $email]);
        }

        // Se o novo papel for ALUNO, remove de docentes_autorizados
        if ($novoPapel === 'ALUNO') {
            $db->prepare("DELETE FROM `docentes_autorizados` WHERE LOWER(email) = ?")->execute([$email]);
        } else {
            // Se for PROFESSOR ou ADMIN, adiciona a docentes_autorizados se ainda não estiver ou atualiza departamento
            $stmtCheck = $db->prepare("SELECT id FROM `docentes_autorizados` WHERE LOWER(email) = ?");
            $stmtCheck->execute([$email]);
            $existenteDoc = $stmtCheck->fetch();
            $depto = ($novoPapel === 'ADMIN') ? 'Administração / TI' : 'Docência / Colegiado';
            if (!$existenteDoc) {
                $stmtNome = $db->prepare("SELECT nome, matricula, cpf FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
                $stmtNome->execute([$email]);
                $uData = $stmtNome->fetch();
                $nome = $uData['nome'] ?? 'Usuário';
                $db->prepare("INSERT INTO `docentes_autorizados` (nome, email, matricula, cpf, departamento) VALUES (?, ?, ?, ?, ?)")
                   ->execute([$nome, $email, $uData['matricula'] ?? null, $uData['cpf'] ?? null, $depto]);
            } else {
                $db->prepare("UPDATE `docentes_autorizados` SET departamento = ? WHERE id = ?")
                   ->execute([$depto, $existenteDoc['id']]);
            }
        }

        return true;
    }

    /**
     * Excluir docente ou administrador do sistema com segurança
     */
    public static function excluirUsuario(int $usuarioId, int $docenteId, string $email, string $emailExecutor): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $email = strtolower(trim($email));
        $emailExecutor = strtolower(trim($emailExecutor));

        // 1. Proteção do Super Admin padrão
        if (in_array($email, ['noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br'])) {
            throw new Exception("A conta institucional padrão (noreplay.sda@uemasul.edu.br) é o Administrador Geral padrão e está protegida contra exclusão.");
        }

        // 2. Proteção contra auto-exclusão
        if (!empty($email) && $email === $emailExecutor) {
            throw new Exception("Você não pode excluir a sua própria conta enquanto estiver conectado ao sistema.");
        }

        // 3. Buscar ID do Super Admin padrão para reatribuir turmas e dados com segurança (excluindo a conta a ser removida)
        $stmtSuper = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = 'noreplay.sda@uemasul.edu.br' AND LOWER(email) != ? LIMIT 1");
        $stmtSuper->execute([$email]);
        $superAdminId = (int)$stmtSuper->fetchColumn();
        if ($superAdminId <= 0) {
            $stmtFallback = $db->prepare("SELECT id FROM `usuarios` WHERE tipo = 'ADMIN' AND LOWER(email) != ? LIMIT 1");
            $stmtFallback->execute([$email]);
            $superAdminId = (int)$stmtFallback->fetchColumn();
            if ($superAdminId <= 0) {
                $superAdminId = 1;
            }
        }

        // Se usuarioId não foi informado, busca pelo email
        if ($usuarioId <= 0 && !empty($email)) {
            $stmtU = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
            $stmtU->execute([$email]);
            $usuarioId = (int)$stmtU->fetchColumn();
        }

        // Se docenteId não foi informado, busca pelo email
        if ($docenteId <= 0 && !empty($email)) {
            $stmtD = $db->prepare("SELECT id FROM `docentes_autorizados` WHERE LOWER(email) = ? LIMIT 1");
            $stmtD->execute([$email]);
            $docenteId = (int)$stmtD->fetchColumn();
        }

        // 4. Se tiver turmas onde ele é o titular, transfere a titularidade para o Super Admin padrão
        if ($usuarioId > 0) {
            $db->prepare("UPDATE `turmas` SET professor_id = ? WHERE professor_id = ?")
               ->execute([$superAdminId, $usuarioId]);

            // Desvincular matrículas e frequências
            $db->prepare("DELETE FROM `matriculas` WHERE aluno_id = ?")->execute([$usuarioId]);
            $db->prepare("DELETE FROM `frequencia_aulas` WHERE aluno_id = ?")->execute([$usuarioId]);
            $db->prepare("UPDATE `mural_postagens` SET usuario_id = ? WHERE usuario_id = ?")->execute([$superAdminId, $usuarioId]);

            // Excluir de usuarios
            $db->prepare("DELETE FROM `usuarios` WHERE id = ?")->execute([$usuarioId]);
        }
        if (!empty($email)) {
            $db->prepare("DELETE FROM `usuarios` WHERE LOWER(email) = ?")->execute([$email]);
        }

        // 5. Excluir de docentes_autorizados
        if ($docenteId > 0) {
            $db->prepare("DELETE FROM `docentes_autorizados` WHERE id = ?")->execute([$docenteId]);
        }
        if (!empty($email)) {
            $db->prepare("DELETE FROM `docentes_autorizados` WHERE LOWER(email) = ?")->execute([$email]);
        }

        return true;
    }

    /**
     * Remover docente (mantido para compatibilidade de rotas antigas)
     */
    public static function remover(int $id, string $emailExecutor = ''): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $stmtBusca = $db->prepare("SELECT email FROM `docentes_autorizados` WHERE id = ?");
        $stmtBusca->execute([$id]);
        $email = $stmtBusca->fetchColumn();

        $usuarioId = 0;
        if ($email) {
            $stmtU = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
            $stmtU->execute([strtolower($email)]);
            $usuarioId = (int)$stmtU->fetchColumn();
        }

        return self::excluirUsuario($usuarioId, $id, (string)$email, $emailExecutor);
    }

    /**
     * Limpar lista de usuários (preserva os Super Admins institucionais)
     */
    public static function limparTodos(string $tipoLimpeza = 'todos'): bool {
        self::garantirTabela();
        $db = Database::getConnection();

        $emailsProtegidos = "'noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br'";

        if ($tipoLimpeza === 'externos') {
            return self::removerUsuariosExternos() > 0;
        } elseif ($tipoLimpeza === 'alunos') {
            return (bool)$db->exec("DELETE FROM `usuarios` WHERE tipo = 'ALUNO'");
        } elseif ($tipoLimpeza === 'docentes') {
            $db->exec("DELETE FROM `docentes_autorizados` WHERE LOWER(email) NOT IN ({$emailsProtegidos})");
            return (bool)$db->exec("DELETE FROM `usuarios` WHERE tipo = 'PROFESSOR' AND LOWER(email) NOT IN ({$emailsProtegidos})");
        } else {
            $db->exec("DELETE FROM `docentes_autorizados` WHERE LOWER(email) NOT IN ({$emailsProtegidos})");
            return (bool)$db->exec("DELETE FROM `usuarios` WHERE tipo != 'ADMIN' AND LOWER(email) NOT IN ({$emailsProtegidos})");
        }
    }

    /**
     * Remove em lote todos os usuários que não pertencem ao domínio institucional @uemasul.edu.br
     * (Contas temporárias, visitantes, Gmail, Hotmail, etc.)
     */
    public static function removerUsuariosExternos(): int {
        self::garantirTabela();
        $db = Database::getConnection();

        // 1. Buscar todos os usuários externos na tabela `usuarios`
        $stmt = $db->query("
            SELECT id, email, tipo 
            FROM `usuarios` 
            WHERE LOWER(email) NOT LIKE '%@uemasul.edu.br' 
              AND LOWER(email) NOT IN ('noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br')
        ");
        $externos = $stmt->fetchAll();

        // 2. Buscar também em `docentes_autorizados`
        $stmtDoc = $db->query("
            SELECT id, email 
            FROM `docentes_autorizados` 
            WHERE LOWER(email) NOT LIKE '%@uemasul.edu.br' 
              AND LOWER(email) NOT IN ('noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br')
        ");
        $externosDoc = $stmtDoc->fetchAll();

        $removidos = 0;
        foreach ($externos as $u) {
            try {
                self::excluirUsuario((int)$u['id'], 0, (string)$u['email'], 'SISTEMA_ADMIN');
                $removidos++;
            } catch (Exception $e) {
                error_log("Erro ao remover usuário externo {$u['email']}: " . $e->getMessage());
            }
        }

        foreach ($externosDoc as $d) {
            $db->prepare("DELETE FROM `docentes_autorizados` WHERE id = ?")->execute([$d['id']]);
        }

        return $removidos;
    }

    /**
     * Importação em lote a partir de arquivo CSV flexível
     * Suporta nativamente:
     * 1. Exportação do Google Workspace Admin (admin.google.com) com First Name, Last Name, Email Address, Org Unit Path
     * 2. Arquivos CSV personalizados com Nome, E-mail, CPF, Matrícula, Departamento, Papel (Aluno/Docente)
     * Suporta delimitadores vírgula (,) e ponto-e-vírgula (;)
     */
    public static function importarCsv(string $caminhoArquivo, string $regraPapel = 'auto'): array {
        self::garantirTabela();
        $db = Database::getConnection();

        if (!file_exists($caminhoArquivo) || !is_readable($caminhoArquivo)) {
            throw new Exception("Arquivo CSV não encontrado ou ilegível.");
        }

        $conteudo = file_get_contents($caminhoArquivo);
        // Remover UTF-8 BOM se presente
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);

        $linhas = explode("\n", str_replace(["\r\n", "\r"], "\n", $conteudo));
        $linhas = array_filter(array_map('trim', $linhas));

        if (empty($linhas)) {
            throw new Exception("O arquivo CSV está vazio.");
        }

        // Detectar delimitador na primeira linha (; ou ,)
        $primeiraLinha = reset($linhas);
        $qtdPontoEVirgula = substr_count($primeiraLinha, ';');
        $qtdVirgula = substr_count($primeiraLinha, ',');
        $delimitador = ($qtdPontoEVirgula >= $qtdVirgula && $qtdPontoEVirgula > 0) ? ';' : ',';

        $total = 0;
        $inseridos = 0;
        $atualizados = 0;
        $erros = [];

        $ehCabecalho = true;
        $colNome = null;
        $colPrimeiroNome = null;
        $colSobrenome = null;
        $colEmail = null;
        $colCpf = null;
        $colMatricula = null;
        $colDepto = null;
        $colOrgUnit = null;
        $colCargo = null;
        $colVinculo = null;
        $colPapel = null;
        $colStatus = null;

        foreach ($linhas as $numLinha => $linhaTexto) {
            $campos = str_getcsv($linhaTexto, $delimitador, '"', "\\");
            $campos = array_map('trim', $campos);

            // Mapeamento dinâmico de cabeçalho
            if ($ehCabecalho) {
                $ehCabecalho = false;
                $temIdentificador = false;

                foreach ($campos as $idx => $campoTexto) {
                    // Remove anotações entre colchetes como [Required] ou [Obrigatório] do Google Admin
                    $campoSemTags = preg_replace('/\[.*?\]/', '', (string)$campoTexto);
                    $cLimpo = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $campoSemTags)));

                    if (in_array($cLimpo, ['firstname', 'primeironome', 'first'])) {
                        $colPrimeiroNome = $idx;
                        $temIdentificador = true;
                    } elseif (in_array($cLimpo, ['lastname', 'sobrenome', 'ultimonome', 'last'])) {
                        $colSobrenome = $idx;
                        $temIdentificador = true;
                    } elseif (in_array($cLimpo, ['nome', 'nomecompleto', 'nomedoprofessor', 'nomedocente', 'fullname', 'name', 'docente', 'professor', 'servidor', 'aluno', 'usuario'])) {
                        $colNome = $idx;
                        $temIdentificador = true;
                    } elseif (in_array($cLimpo, ['emailaddress', 'enderecodeemail', 'email', 'correioeletronico', 'mail', 'emailgoogle', 'emailinstitucional', 'emaildocente'])) {
                        $colEmail = $idx;
                        $temIdentificador = true;
                    } elseif (in_array($cLimpo, ['orgunitpath', 'caminhodaunidadeorganizacional', 'unidadeorganizacional', 'orgunit', 'uo'])) {
                        $colOrgUnit = $idx;
                    } elseif (in_array($cLimpo, ['employeeid', 'iddofuncionario', 'matricula', 'siape', 'registro', 'ra', 'coddocente', 'codigo'])) {
                        $colMatricula = $idx;
                    } elseif (in_array($cLimpo, ['centro', 'centros', 'centrodeensino', 'unidade', 'unidadeacademica', 'department', 'departamento', 'curso', 'area', 'lotacao', 'setor'])) {
                        $colDepto = $idx;
                    } elseif (in_array($cLimpo, ['vinculo', 'tipodevinculo', 'tipovinculo', 'categoria', 'situacao', 'regime', 'contrato', 'classe'])) {
                        $colVinculo = $idx;
                    } elseif (in_array($cLimpo, ['employeetitle', 'cargo', 'titulo', 'funcao', 'title'])) {
                        $colCargo = $idx;
                    } elseif (in_array($cLimpo, ['cpf', 'numcpf', 'documento', 'doc'])) {
                        $colCpf = $idx;
                    } elseif (in_array($cLimpo, ['tipo', 'papel', 'role', 'perfil'])) {
                        $colPapel = $idx;
                    } elseif (in_array($cLimpo, ['status', 'estado'])) {
                        $colStatus = $idx;
                    }
                }

                if ($temIdentificador) {
                    continue; // Pula linha de cabeçalho
                }
            }

            // Fallback de ordem se não identificou e-mail no cabeçalho
            if ($colEmail === null) {
                foreach ($campos as $idx => $val) {
                    if (str_contains($val, '@')) {
                        $colEmail = $idx;
                        break;
                    }
                }
                if ($colEmail === null) $colEmail = 1;
                if ($colNome === null && $colPrimeiroNome === null) $colNome = ($colEmail === 0) ? 1 : 0;
            }

            // Ignorar usuários suspensos no Google Admin se status presente
            if ($colStatus !== null && !empty($campos[$colStatus])) {
                $statusGoogle = strtolower($campos[$colStatus]);
                if (in_array($statusGoogle, ['suspended', 'suspenso', 'inativo', 'disabled'])) {
                    continue;
                }
            }

            $email = strtolower($campos[$colEmail] ?? '');

            // Se o e-mail não estiver na coluna indicada, procurar em outras colunas da linha
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                foreach ($campos as $val) {
                    if (filter_var(trim($val), FILTER_VALIDATE_EMAIL)) {
                        $email = strtolower(trim($val));
                        break;
                    }
                }
            }

            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            // Montar nome completo (Google Admin divide em First Name e Last Name)
            $nome = '';
            if ($colPrimeiroNome !== null && $colSobrenome !== null) {
                $nome = trim(($campos[$colPrimeiroNome] ?? '') . ' ' . ($campos[$colSobrenome] ?? ''));
            } elseif ($colNome !== null && !empty($campos[$colNome])) {
                $nome = trim($campos[$colNome]);
            }

            if (empty($nome)) {
                $nome = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0]));
            }

            $matricula = ($colMatricula !== null) ? ($campos[$colMatricula] ?? null) : null;
            $departamento = ($colDepto !== null) ? ($campos[$colDepto] ?? null) : null;
            $orgUnit = ($colOrgUnit !== null) ? ($campos[$colOrgUnit] ?? null) : null;
            $cargo = ($colCargo !== null) ? ($campos[$colCargo] ?? null) : null;
            $vinculo = ($colVinculo !== null) ? trim($campos[$colVinculo] ?? '') : null;

            if (empty($departamento) && !empty($orgUnit)) {
                $departamento = ltrim($orgUnit, '/');
            }

            // Se vínculo estiver presente (ex: Substituto, Efetivo, Temporário), anexa ao Centro se apropriado
            if (!empty($vinculo)) {
                if (empty($departamento)) {
                    $departamento = $vinculo;
                } elseif (!str_contains(strtolower($departamento), strtolower($vinculo))) {
                    $departamento = "{$departamento} ({$vinculo})";
                }
                if (empty($cargo)) {
                    $cargo = "Professor " . ucfirst(strtolower($vinculo));
                }
            }

            $cpf = ($colCpf !== null) ? self::sanitizarCpf($campos[$colCpf] ?? '') : null;
            if ($cpf === null) {
                foreach ($campos as $val) {
                    $digitos = preg_replace('/[^0-9]/', '', $val);
                    if (strlen($digitos) === 11) {
                        $cpf = $digitos;
                        break;
                    }
                }
            }

            // Determinação de Papel (ALUNO, PROFESSOR ou ADMIN)
            $papel = 'ALUNO';

            if ($regraPapel === 'todos_docentes') {
                $papel = 'PROFESSOR';
            } elseif ($regraPapel === 'todos_alunos') {
                $papel = 'ALUNO';
            } else {
                // Modo Inteligente 'auto':
                if ($colPapel !== null && !empty($campos[$colPapel])) {
                    $pInput = strtoupper(trim($campos[$colPapel]));
                    if (in_array($pInput, ['PROFESSOR', 'DOCENTE', 'EFETIVO', 'SUBSTITUTO', 'CONTRATADO', 'TEMPORARIO'])) $papel = 'PROFESSOR';
                    elseif (in_array($pInput, ['ADMIN', 'ADMINISTRADOR'])) $papel = 'ADMIN';
                    elseif (in_array($pInput, ['ALUNO', 'ESTUDANTE', 'DISCENTE'])) $papel = 'ALUNO';
                } else {
                    $textoIdentificacao = strtolower("{$orgUnit} {$departamento} {$cargo} {$vinculo}");
                    $termosDocente = ['prof', 'docent', 'colegiado', 'magister', 'docencia', 'mestre', 'doutor', 'substituto', 'efetivo', 'contratad'];
                    $termosAluno = ['alun', 'discent', 'estudant'];
                    $termosAdmin = ['superadmin', 'admin_geral', 'administrador geral', 'ti_admin'];

                    if (array_filter($termosAdmin, fn($t) => str_contains($textoIdentificacao, $t))) {
                        $papel = 'ADMIN';
                    } elseif (array_filter($termosDocente, fn($t) => str_contains($textoIdentificacao, $t))) {
                        $papel = 'PROFESSOR';
                    } elseif (array_filter($termosAluno, fn($t) => str_contains($textoIdentificacao, $t))) {
                        $papel = 'ALUNO';
                    } else {
                        // Servidores de setores administrativos, técnicos e demais usuários entram como ALUNO por padrão:
                        // Podem acessar o sistema e participar de turmas via código, mas somente docentes e admins criam turmas.
                        $papel = 'ALUNO';
                    }
                }
            }

            $total++;

            try {
                // Checar se já existia na tabela usuarios
                $stmtJa = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
                $stmtJa->execute([$email]);
                $jaExiste = (bool)$stmtJa->fetch();

                self::adicionar($nome, $email, $matricula, $departamento, $cpf, $papel);

                if ($jaExiste) {
                    $atualizados++;
                } else {
                    $inseridos++;
                }
            } catch (Exception $e) {
                $erros[] = "Linha " . ($numLinha + 1) . " ({$email}): " . $e->getMessage();
            }
        }

        return [
            'total'       => $total,
            'inseridos'   => $inseridos,
            'atualizados' => $atualizados,
            'erros'       => $erros
        ];
    }

    /**
     * Modelo CSV para download compatível com Google Workspace Admin e Padrão UEMASUL
     */
    public static function gerarCsvExemplo(): string {
        return "First Name [Required],Last Name [Required],Email Address [Required],Org Unit Path [Required],Employee ID [OPTIONAL],Department [OPTIONAL],Employee Title [OPTIONAL]\n" .
               "Carlos,Silva,carlos.silva@uemasul.edu.br,/Docentes/CCET,DOC-202401,CCET - Centro de Ciências Exatas Naturais e Tecnológicas,Professor Adjunto\n" .
               "Maria,Fernanda,maria.fernanda@uemasul.edu.br,/Docentes/CCHSL,DOC-202402,CCHSL - Centro de Ciências Humanas Sociais e Letras,Professora Titular\n" .
               "Joao,Pedro,joao.pedro@uemasul.edu.br,/Alunos/Graduacao,20261001,CCA - Centro de Ciências Agrárias,Aluno\n" .
               "Ana,Beatriz,ana.beatriz@uemasul.edu.br,/Alunos/Graduacao,20261002,CCET - Centro de Ciências Exatas Naturais e Tecnológicas,Aluna\n" .
               "Roberto,Almeida,roberto.almeida@uemasul.edu.br,/Setor/TI,TI-202403,Setor de Tecnologia da Informação (TI),Técnico de TI\n";
    }
}
