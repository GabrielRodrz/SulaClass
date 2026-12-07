<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$postagemId = (int)($_POST['postagem_id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? 0);
$titulo = trim($_POST['titulo'] ?? '');
$conteudo = trim($_POST['conteudo'] ?? '');
$anexoUrl = trim($_POST['anexo_url'] ?? '');

if (empty($titulo)) {
    $titulo = null;
}
if (empty($anexoUrl)) {
    $anexoUrl = null;
}

if (!$postagemId || empty($conteudo)) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&erro=' . urlencode('O conteúdo do aviso é obrigatório.'));
    exit;
}

$post = Postagem::buscarPorId($postagemId);
if (!$post) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&erro=' . urlencode('Aviso não encontrado.'));
    exit;
}

$turma = Turma::buscarPorId($post['turma_id']);
$ehDocenteTurma = Turma::isDocenteDaTurma((int)$post['turma_id'], (int)$usuario['id'], $usuario['tipo']);
$ehAutor = ((int)$post['usuario_id'] === (int)$usuario['id']);

if (!$ehDocenteTurma && !$ehAutor) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&erro=' . urlencode('Você não tem permissão para editar este aviso.'));
    exit;
}

Postagem::atualizar($postagemId, $conteudo, $titulo, $anexoUrl);

header('Location: ' . BASE_URL . '/turma.php?id=' . $post['turma_id'] . '&sucesso=' . urlencode('Aviso atualizado com sucesso!'));
exit;

