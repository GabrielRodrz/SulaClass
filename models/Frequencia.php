<?php
/**
 * ==============================================================================
 * Model: Frequencia
 * Gerencia o registro automático de presença efetuado pelo Porteiro Inteligente
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';

class Frequencia {

    /**
     * Registra ou confirma a presença do aluno na aula daquele dia
     * Evita duplicidade usando chave única (turma_id, aluno_id, data_aula)
     */
    public static function registrarPresenca(int $turmaId, int $alunoId, ?string $ip = null, ?string $userAgent = null): bool {
        $db = Database::getConnection();

        // Só registra se for aluno devidamente matriculado na turma
        $stmtChecagem = $db->prepare("
            SELECT 1 FROM matriculas m
            JOIN usuarios u ON u.id = m.aluno_id
            WHERE m.turma_id = ? AND m.aluno_id = ? AND u.tipo = 'ALUNO'
            LIMIT 1
        ");
        $stmtChecagem->execute([$turmaId, $alunoId]);
        if (!$stmtChecagem->fetch()) {
            return false;
        }

        $ip = $ip ?: ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $userAgent = $userAgent ?: substr($_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido', 0, 250);

        $stmt = $db->prepare("
            INSERT INTO frequencia_aulas (
                turma_id, aluno_id, data_aula, hora_entrada, ip_origem, user_agent
            ) VALUES (
                ?, ?, CURDATE(), NOW(), ?, ?
            )
            ON DUPLICATE KEY UPDATE 
                ip_origem = VALUES(ip_origem)
        ");

        return $stmt->execute([$turmaId, $alunoId, $ip, $userAgent]);
    }

    /**
     * Verifica se o aluno já registrou presença hoje
     */
    public static function alunoPresenteHoje(int $turmaId, int $alunoId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT id FROM frequencia_aulas 
            WHERE turma_id = ? AND aluno_id = ? AND data_aula = CURDATE() 
            LIMIT 1
        ");
        $stmt->execute([$turmaId, $alunoId]);
        return (bool)$stmt->fetch();
    }

    /**
     * Listar presenças de uma turma (para visualização do professor)
     */
    public static function listarPresencas(int $turmaId, ?string $data = null): array {
        $db = Database::getConnection();

        $sql = "
            SELECT f.*, u.nome AS aluno_nome, u.email AS aluno_email, u.matricula AS aluno_matricula, u.avatar AS aluno_avatar
            FROM frequencia_aulas f
            JOIN usuarios u ON u.id = f.aluno_id
            JOIN matriculas m ON m.turma_id = f.turma_id AND m.aluno_id = f.aluno_id
            WHERE f.turma_id = ? AND u.tipo = 'ALUNO'
        ";

        $params = [$turmaId];

        if ($data) {
            $sql .= " AND f.data_aula = ? ";
            $params[] = $data;
        }

        $sql .= " ORDER BY f.data_aula DESC, f.hora_entrada DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Total de alunos presentes na data atual
     */
    public static function totalPresentesHoje(int $turmaId): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*) AS total 
            FROM frequencia_aulas f
            JOIN usuarios u ON u.id = f.aluno_id
            JOIN matriculas m ON m.turma_id = f.turma_id AND m.aluno_id = f.aluno_id
            WHERE f.turma_id = ? AND f.data_aula = CURDATE() AND u.tipo = 'ALUNO'
        ");
        $stmt->execute([$turmaId]);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    }
}

