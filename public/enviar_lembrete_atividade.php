<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? $_GET['turma_id'] ?? 0);
$atividadeId = (int)($_POST['atividade_id'] ?? $_GET['atividade_id'] ?? 0);

if (!$turmaId || !$atividadeId) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma || !Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode('Acesso negado. Apenas docentes desta turma podem enviar lembretes.'));
    exit;
}

$atividade = Postagem::buscarAtividadePorId($atividadeId);
$infoPrazo = NotificacaoService::calcularDescricaoPrazoRestante($atividade['data_entrega'] ?? null);
$notificados = NotificacaoService::notificarLembretePrazo($turmaId, $atividadeId);

$msg = ($notificados > 0) 
    ? "Aviso de prazo ({$infoPrazo['resumo_curto']}) enviado por e-mail para {$notificados} aluno(s) com entrega pendente!" 
    : "Todos os alunos já entregaram esta atividade ou não há alunos pendentes.";

header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&sucesso=" . urlencode($msg));
exit;

