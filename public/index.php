<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Docente.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$docentesDisponiveis = ($usuarioAtual['tipo'] === 'ADMIN') ? Docente::listarDocentesParaSelecao() : [];

$totalTarefasPendentes = 0;
try {
    $totalTarefasPendentes = AtividadeEntrega::contarTarefasPendentesAluno((int)$usuarioAtual['id']);
} catch (Exception $e) {
    $totalTarefasPendentes = 0;
}

try {
    $turmas = Turma::listarPorUsuario((int)$usuarioAtual['id'], $usuarioAtual['tipo']);
    $turmasArquivadas = Turma::listarArquivadasPorUsuario((int)$usuarioAtual['id'], $usuarioAtual['tipo']);
} catch (Exception $e) {
    $turmas = [];
    $turmasArquivadas = [];
    $erroDb = $e->getMessage();
}

require VIEWS_PATH . '/turmas/index.php';

