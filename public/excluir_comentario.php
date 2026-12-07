<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Comentario.php';

$usuario = $_SESSION['usuario'] ?? null;
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
          (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

if (!$usuario) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? 0);
$origem = strtoupper(trim($_POST['origem'] ?? 'MURAL'));
if (!in_array($origem, ['MURAL', 'ATIVIDADE'])) {
    $origem = 'MURAL';
}

if (!$id) {
    if ($isAjax) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'ID do comentário não informado.']);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}");
    exit;
}

try {
    $ok = Comentario::excluir($origem, $id, (int)$usuario['id'], $usuario['tipo'], $turmaId);
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => $ok, 'mensagem' => $ok ? 'Comentário excluído.' : 'Comentário não encontrado.']);
        exit;
    }
    $aba = ($origem === 'ATIVIDADE') ? 'atividades' : 'mural';
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba={$aba}&sucesso=" . urlencode('Comentário excluído com sucesso.'));
    exit;
} catch (\Throwable $e) {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=" . urlencode($e->getMessage()));
    exit;
}

