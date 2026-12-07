<?php
/**
 * SulaClass - Modelo de Tópicos / Módulos de Aprendizagem
 * Permite organizar as atividades e materiais da turma por unidades, semanas ou módulos.
 */

require_once __DIR__ . '/../config/database.php';

class Topico {

    /**
     * Listar todos os tópicos de uma turma
     */
    public static function listarPorTurma(int $turmaId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.*, 
                   (SELECT COUNT(*) FROM atividades a WHERE a.topico_id = t.id) AS total_atividades
            FROM topicos t
            WHERE t.turma_id = ?
            ORDER BY t.ordem ASC, t.id ASC
        ");
        $stmt->execute([$turmaId]);
        return $stmt->fetchAll();
    }

    /**
     * Buscar tópico por ID
     */
    public static function buscarPorId(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM topicos WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Criar novo tópico para a turma
     */
    public static function criar(int $turmaId, string $nome): int {
        $db = Database::getConnection();
        // Próxima ordem
        $stmtOrdem = $db->prepare("SELECT COALESCE(MAX(ordem), 0) + 1 FROM topicos WHERE turma_id = ?");
        $stmtOrdem->execute([$turmaId]);
        $proximaOrdem = (int)$stmtOrdem->fetchColumn();

        $stmt = $db->prepare("
            INSERT INTO topicos (turma_id, nome, ordem)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$turmaId, trim($nome), $proximaOrdem]);
        return (int)$db->lastInsertId();
    }

    /**
     * Renomear tópico existente
     */
    public static function renomear(int $id, string $novoNome): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE topicos SET nome = ? WHERE id = ?");
        return $stmt->execute([trim($novoNome), $id]);
    }

    /**
     * Excluir tópico (as atividades vinculadas ficam sem tópico - topico_id = NULL)
     */
    public static function excluir(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM topicos WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Reordenar tópicos
     */
    public static function reordenar(array $ordens): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE topicos SET ordem = ? WHERE id = ?");
        foreach ($ordens as $ordem => $id) {
            $stmt->execute([(int)$ordem, (int)$id]);
        }
        return true;
    }
}

