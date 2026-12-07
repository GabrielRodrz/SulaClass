<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Topico.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$topicoId = (int)($_POST['topico_id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? 0);
$novoNome = trim($_POST['nome'] ?? '');

if (!$topicoId || !$turmaId || empty($novoNome)) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Dados incompletos para renomear tópico.'));
    exit;
}

if (!Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Acesso negado. Apenas docentes da turma podem gerenciar tópicos.'));
    exit;
}

try {
    Topico::renomear($topicoId, $novoNome);
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&sucesso=' . urlencode('Tópico renomeado com sucesso!'));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Erro ao renomear tópico: ' . $e->getMessage()));
    exit;
}

