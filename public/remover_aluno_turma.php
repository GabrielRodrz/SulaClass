<?php
/**
 * Endpoint: Remover Aluno da Turma (Desmatricular)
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
$alunoId = (int)($_POST['aluno_id'] ?? 0);

if ($turmaId <= 0 || $alunoId <= 0) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Parâmetros inválidos.'));
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Turma não encontrada.'));
    exit;
}

// Permissão: docente responsável (titular ou co-docente) ou administrador
$isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuarioAtual['id'], $usuarioAtual['tipo']);
if (!$isProfessor) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Acesso negado. Apenas docentes desta turma ou administrador podem remover alunos da turma.'));
    exit;
}

try {
    Turma::removerAluno($turmaId, $alunoId);
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&sucesso=" . urlencode('Pessoa removida da turma com sucesso.'));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Erro ao remover aluno: ' . $e->getMessage()));
    exit;
}

