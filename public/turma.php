<?php
require_once dirname(__DIR__) . '/config/config.php';
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Frequencia.php';
require_once dirname(__DIR__) . '/models/Docente.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';
require_once dirname(__DIR__) . '/models/Topico.php';
require_once dirname(__DIR__) . '/models/Comentario.php';
require_once dirname(__DIR__) . '/models/TurmaGravacao.php';

$turmaId = (int)($_GET['id'] ?? 0);
if (!$turmaId) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Reprocessar se solicitado (caso de erro anterior ou re-sincronização do professor)
if (!empty($_GET['reprocessar'])) {
    Turma::enfileirarRobo($turmaId, "Turma {$turmaId}");
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&sucesso=' . urlencode('Sincronização RNP iniciada! O robô vinculará o docente como moderador na sala.'));
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    die('Turma não encontrada.');
}

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuarioAtual['id'], $usuarioAtual['tipo']);
$isTitular = Turma::isTitular($turmaId, (int)$usuarioAtual['id']) || ($usuarioAtual['tipo'] === 'ADMIN');
$isMatriculado = Turma::isAlunoMatriculado($turmaId, (int)$usuarioAtual['id']);

// Restrição: se não for docente desta turma nem aluno matriculado, direciona para o convite
if (!$isProfessor && !$isMatriculado) {
    header('Location: ' . BASE_URL . '/convite.php?codigo=' . urlencode($turma['codigo']));
    exit;
}

$docentesDisponiveis = ($usuarioAtual['tipo'] === 'ADMIN') ? Docente::listarDocentesParaSelecao() : [];
$isAdmin = ($usuarioAtual['tipo'] === 'ADMIN');
$historicoNotificacoes = ($isAdmin) ? NotificacaoService::listarHistoricoPorTurma($turmaId, 25) : [];
$resumoEntregas = ($isProfessor) ? AtividadeEntrega::obterResumoEntregasTurma($turmaId) : [];
$entregasAluno = ($usuarioAtual) ? AtividadeEntrega::listarEntregasDoAlunoNaTurma($turmaId, (int)$usuarioAtual['id']) : [];

$docentesTurma = Turma::listarDocentes($turmaId);
$docentesDisponiveisParaCoDocencia = ($isTitular) ? Turma::listarDocentesParaCoDocencia($turmaId) : [];

$postagens = Postagem::listarPorTurma($turmaId);
$atividades = Postagem::listarAtividades($turmaId);
$topicos = Topico::listarPorTurma($turmaId);

$postagensIds = array_map('intval', array_column($postagens, 'id'));
$comentariosMural = !empty($postagensIds) ? Comentario::listarPorOrigens('MURAL', $postagensIds) : [];

$atividadesIds = array_map('intval', array_column($atividades, 'id'));
$comentariosAtividades = !empty($atividadesIds) ? Comentario::listarPorOrigens('ATIVIDADE', $atividadesIds) : [];
$quadroNotas = ($isProfessor) ? AtividadeEntrega::obterQuadroNotasTurma($turmaId) : null;
$alunos = Turma::listarAlunos($turmaId);
$gravacoes = TurmaGravacao::listarPorTurma($turmaId, !$isProfessor);

require VIEWS_PATH . '/turmas/ver.php';

