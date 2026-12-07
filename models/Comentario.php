<?php
/**
 * ==============================================================================
 * Model: Comentario
 * Fórum e Discussão Interativa da Turma (Mural e Atividades)
 * Suporta comentários de alunos e docentes com notificações imediatas por e-mail
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';

class Comentario {

    private static bool $tabelasVerificadas = false;

    /**
     * Garante que as tabelas de comentários existam no banco de dados
     */
    public static function garantirTabelas(): void {
        if (self::$tabelasVerificadas) return;

        try {
            $db = Database::getConnection();

            // 1. Comentários do Mural (Avisos e Comunicados)
            $db->exec("
                CREATE TABLE IF NOT EXISTS `mural_comentarios` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `postagem_id` INT UNSIGNED NOT NULL,
                    `usuario_id` INT UNSIGNED NOT NULL,
                    `conteudo` TEXT NOT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_mural_comentarios_post` (`postagem_id`),
                    INDEX `idx_mural_comentarios_user` (`usuario_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            // 2. Comentários da Turma em Atividades, Materiais e Perguntas
            $db->exec("
                CREATE TABLE IF NOT EXISTS `atividade_comentarios` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `atividade_id` INT UNSIGNED NOT NULL,
                    `usuario_id` INT UNSIGNED NOT NULL,
                    `conteudo` TEXT NOT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_atividade_comentarios_ativ` (`atividade_id`),
                    INDEX `idx_atividade_comentarios_user` (`usuario_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            self::$tabelasVerificadas = true;
        } catch (\Throwable $e) {
            error_log("Erro em Comentario::garantirTabelas: " . $e->getMessage());
        }
    }

    /**
     * Adicionar comentário no Mural ou em uma Atividade
     */
    public static function adicionar(string $origem, int $origemId, int $usuarioId, string $conteudo): int {
        self::garantirTabelas();
        $db = Database::getConnection();
        $conteudo = trim($conteudo);
        if (empty($conteudo)) {
            throw new InvalidArgumentException("O conteúdo do comentário não pode estar vazio.");
        }

        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';
        $coluna = ($origem === 'ATIVIDADE') ? 'atividade_id' : 'postagem_id';

        $stmt = $db->prepare("INSERT INTO `{$tabela}` (`{$coluna}`, `usuario_id`, `conteudo`) VALUES (?, ?, ?)");
        $stmt->execute([$origemId, $usuarioId, $conteudo]);
        return (int)$db->lastInsertId();
    }

    /**
     * Listar comentários de uma publicação com dados dos autores
     */
    public static function listar(string $origem, int $origemId): array {
        self::garantirTabelas();
        $db = Database::getConnection();
        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';
        $coluna = ($origem === 'ATIVIDADE') ? 'atividade_id' : 'postagem_id';

        $stmt = $db->prepare("
            SELECT c.*, u.nome AS autor_nome, u.avatar AS autor_avatar, u.tipo AS autor_tipo, u.email AS autor_email
            FROM `{$tabela}` c
            JOIN `usuarios` u ON u.id = c.usuario_id
            WHERE c.`{$coluna}` = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$origemId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Listar comentários de várias publicações agrupados por ID de origem (otimizado para evitar N+1)
     */
    public static function listarPorOrigens(string $origem, array $ids): array {
        if (empty($ids)) return [];
        self::garantirTabelas();
        $db = Database::getConnection();
        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';
        $coluna = ($origem === 'ATIVIDADE') ? 'atividade_id' : 'postagem_id';

        $inClause = implode(',', array_map('intval', $ids));
        $stmt = $db->query("
            SELECT c.*, u.nome AS autor_nome, u.avatar AS autor_avatar, u.tipo AS autor_tipo, u.email AS autor_email
            FROM `{$tabela}` c
            JOIN `usuarios` u ON u.id = c.usuario_id
            WHERE c.`{$coluna}` IN ({$inClause})
            ORDER BY c.created_at ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $agrupados = [];
        foreach ($ids as $id) {
            $agrupados[(int)$id] = [];
        }
        foreach ($rows as $r) {
            $agrupados[(int)$r[$coluna]][] = $r;
        }
        return $agrupados;
    }

    /**
     * Contar comentários de uma publicação
     */
    public static function contar(string $origem, int $origemId): int {
        self::garantirTabelas();
        $db = Database::getConnection();
        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';
        $coluna = ($origem === 'ATIVIDADE') ? 'atividade_id' : 'postagem_id';

        $stmt = $db->prepare("SELECT COUNT(*) FROM `{$tabela}` WHERE `{$coluna}` = ?");
        $stmt->execute([$origemId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Listar mapa de contagem de comentários por publicação de uma turma
     */
    public static function obterContagens(string $origem, array $ids): array {
        if (empty($ids)) return [];
        self::garantirTabelas();
        $db = Database::getConnection();
        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';
        $coluna = ($origem === 'ATIVIDADE') ? 'atividade_id' : 'postagem_id';

        $inClause = implode(',', array_map('intval', $ids));
        $stmt = $db->query("SELECT `{$coluna}` AS id, COUNT(*) AS total FROM `{$tabela}` WHERE `{$coluna}` IN ({$inClause}) GROUP BY `{$coluna}`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['id']] = (int)$r['total'];
        }
        return $map;
    }

    /**
     * Excluir um comentário com verificação de permissão (independente de haver comentários abaixo)
     */
    public static function excluir(string $origem, int $comentarioId, int $usuarioId, string $usuarioTipo, int $turmaId = 0): bool {
        self::garantirTabelas();
        $db = Database::getConnection();
        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';

        $stmt = $db->prepare("SELECT * FROM `{$tabela}` WHERE id = ? LIMIT 1");
        $stmt->execute([$comentarioId]);
        $c = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$c) return false;

        require_once dirname(__DIR__) . '/models/Turma.php';

        // Auto-detectar turma_id real diretamente da publicação caso não tenha sido enviado
        if ($turmaId <= 0) {
            if ($origem === 'ATIVIDADE') {
                $stT = $db->prepare("SELECT turma_id FROM `atividades` WHERE id = ? LIMIT 1");
                $stT->execute([(int)$c['atividade_id']]);
                $turmaId = (int)$stT->fetchColumn();
            } else {
                $stT = $db->prepare("SELECT turma_id FROM `mural_postagens` WHERE id = ? LIMIT 1");
                $stT->execute([(int)$c['postagem_id']]);
                $turmaId = (int)$stT->fetchColumn();
            }
        }

        $isDocente = ($turmaId > 0) ? Turma::isDocenteDaTurma($turmaId, $usuarioId, $usuarioTipo) : false;
        $ehAutor = ((int)$c['usuario_id'] === $usuarioId);

        if (!$ehAutor && !$isDocente && $usuarioTipo !== 'ADMIN') {
            throw new Exception("Você não tem permissão para excluir este comentário.");
        }

        $stmtDel = $db->prepare("DELETE FROM `{$tabela}` WHERE id = ?");
        return $stmtDel->execute([$comentarioId]);
    }
}
