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

$turmaId = (int)($_POST['turma_id'] ?? 0);
$nome = trim($_POST['nome'] ?? '');

if (!$turmaId || empty($nome)) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('O nome do tópico é obrigatório.'));
    exit;
}

if (!Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Acesso negado. Apenas docentes da turma podem gerenciar tópicos.'));
    exit;
}

try {
    Topico::criar($turmaId, $nome);
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&sucesso=' . urlencode("Tópico '{$nome}' criado com sucesso!"));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Erro ao criar tópico: ' . $e->getMessage()));
    exit;
}

