<?php
/**
 * Endpoint: Remover Co-docente da Turma
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$professorId = (int)($_POST['professor_id'] ?? 0);

if ($turmaId <= 0 || $professorId <= 0) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Parâmetros inválidos.'));
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Turma não encontrada.'));
    exit;
}

// Apenas o Titular ou Administrador Geral podem remover co-docentes
$isTitular = Turma::isTitular($turmaId, (int)$usuarioAtual['id']) || ($usuarioAtual['tipo'] === 'ADMIN');
if (!$isTitular) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Acesso negado. Apenas o titular da turma ou administrador pode remover professores.'));
    exit;
}

try {
    Turma::removerDocente($turmaId, $professorId);
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&sucesso=" . urlencode('Co-docente removido da turma com sucesso.'));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Erro ao remover co-docente: ' . $e->getMessage()));
    exit;
}

