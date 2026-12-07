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

$atividadeId = (int)($_POST['atividade_id'] ?? $_GET['id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? $_GET['turma_id'] ?? 0);

if (!$atividadeId) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Atividade não informada.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$atividade = Postagem::buscarAtividadePorId($atividadeId);
if (!$atividade) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Atividade não encontrada.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades');
    exit;
}

$turma = Turma::buscarPorId($atividade['turma_id']);
$ehDocenteTurma = Turma::isDocenteDaTurma((int)$atividade['turma_id'], (int)$usuario['id'], $usuario['tipo']);

if (!$ehDocenteTurma) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso negado. Apenas docentes desta turma podem excluir atividades.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/turma.php?id=' . $atividade['turma_id'] . '&aba=atividades&erro=' . urlencode('Acesso negado. Apenas docentes desta turma podem excluir atividades.'));
    exit;
}

Postagem::excluirAtividade($atividadeId);

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['sucesso' => true, 'mensagem' => 'Atividade excluída com sucesso!']);
    exit;
}

header('Location: ' . BASE_URL . '/turma.php?id=' . $atividade['turma_id'] . '&aba=atividades&sucesso=' . urlencode('Atividade excluída com sucesso!'));
exit;

