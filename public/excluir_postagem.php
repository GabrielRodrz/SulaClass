<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$postagemId = (int)($_POST['postagem_id'] ?? $_GET['id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? $_GET['turma_id'] ?? 0);

if (!$postagemId) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Aviso não informado.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$post = Postagem::buscarPorId($postagemId);
if (!$post) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Aviso não encontrado.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId);
    exit;
}

$turma = Turma::buscarPorId($post['turma_id']);
$ehDocenteTurma = Turma::isDocenteDaTurma((int)$post['turma_id'], (int)$usuario['id'], $usuario['tipo']);
$ehAutor = ((int)$post['usuario_id'] === (int)$usuario['id']);

if (!$ehDocenteTurma && !$ehAutor) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Você não tem permissão para excluir este aviso.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/turma.php?id=' . $post['turma_id'] . '&erro=' . urlencode('Você não tem permissão para excluir este aviso.'));
    exit;
}

Postagem::excluir($postagemId);

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['sucesso' => true, 'mensagem' => 'Aviso excluído com sucesso!']);
    exit;
}

header('Location: ' . BASE_URL . '/turma.php?id=' . $post['turma_id'] . '&sucesso=' . urlencode('Aviso excluído com sucesso!'));
exit;

