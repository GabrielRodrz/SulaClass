<?php
/**
 * Endpoint: Excluir Gravação
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/TurmaGravacao.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido']);
    exit;
}

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'erro' => 'Não autenticado']);
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$gravacaoId = (int)($_POST['gravacao_id'] ?? 0);

if (!$turmaId || !$gravacaoId) {
    echo json_encode(['sucesso' => false, 'erro' => 'Parâmetros incompletos']);
    exit;
}

$isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuarioAtual['id'], $usuarioAtual['tipo']);
if (!$isProfessor) {
    echo json_encode(['sucesso' => false, 'erro' => 'Permissão negada']);
    exit;
}

try {
    $ok = TurmaGravacao::excluir($gravacaoId, $turmaId);
    echo json_encode([
        'sucesso' => $ok,
        'mensagem' => $ok ? 'Gravação removida com sucesso!' : 'Gravação não encontrada'
    ]);
} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}

