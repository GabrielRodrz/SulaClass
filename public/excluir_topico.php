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

if (!$topicoId || !$turmaId) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Dados inválidos para exclusão.'));
    exit;
}

if (!Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Acesso negado. Apenas docentes da turma podem gerenciar tópicos.'));
    exit;
}

try {
    Topico::excluir($topicoId);
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&sucesso=' . urlencode('Tópico excluído! As atividades deste tópico foram mantidas sem categoria.'));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Erro ao excluir tópico: ' . $e->getMessage()));
    exit;
}

