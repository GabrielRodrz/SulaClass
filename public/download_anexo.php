<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$anexoId = (int)($_GET['anexo_id'] ?? 0);
$tipo = $_GET['tipo'] ?? 'atividade';

if ($tipo === 'atividade') {
    $db = Database::getConnection();
    $url = null;
    $nomeOriginal = null;

    if ($anexoId > 0) {
        $stmtAx = $db->prepare("SELECT * FROM `atividade_anexos` WHERE id = ?");
        $stmtAx->execute([$anexoId]);
        $ax = $stmtAx->fetch();
        if ($ax) {
            $url = $ax['arquivo_url'];
            $nomeOriginal = $ax['arquivo_nome'] ?: basename($url);
        }
    }

    if (!$url && $id > 0) {
        $atividade = Postagem::buscarAtividadePorId($id);
        if ($atividade && !empty($atividade['arquivo_url'])) {
            $url = $atividade['arquivo_url'];
            $nomeOriginal = $atividade['arquivo_nome'] ?: basename($url);
        }
    }

    if (!$url) {
        die('Arquivo não encontrado.');
    }

    // Se for URL externa (Google Drive, FileSender RNP, etc.)
    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
        header('Location: ' . $url);
        exit;
    }

    // Arquivo local armazenado no servidor
    $caminho = dirname(__DIR__) . '/' . ltrim($url, '/');
    if (!file_exists($caminho) || !is_readable($caminho)) {
        die('O arquivo solicitado não foi encontrado no servidor.');
    }

    $mime = function_exists('mime_content_type') ? mime_content_type($caminho) : 'application/octet-stream';

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $nomeOriginal) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($caminho));

    readfile($caminho);
    exit;
}

if ($tipo === 'entrega') {
    $db = Database::getConnection();
    $url = null;
    $nomeOriginal = null;
    $entrega = null;

    if ($anexoId > 0) {
        $stmtAx = $db->prepare("SELECT * FROM `atividade_entrega_anexos` WHERE id = ?");
        $stmtAx->execute([$anexoId]);
        $ax = $stmtAx->fetch();
        if ($ax) {
            $url = $ax['arquivo_url'];
            $nomeOriginal = $ax['arquivo_nome'] ?: basename($url);
            $entrega = AtividadeEntrega::buscarPorId((int)$ax['entrega_id']);
        }
    }

    if (!$url && $id > 0) {
        $entrega = AtividadeEntrega::buscarPorId($id);
        if ($entrega && !empty($entrega['arquivo_url'])) {
            $url = $entrega['arquivo_url'];
            $nomeOriginal = $entrega['arquivo_nome'] ?: basename($url);
        }
    }

    if (!$entrega || !$url) {
        die('Arquivo de entrega não encontrado.');
    }

    // Verificar autorização: aluno que enviou, professor da turma ou administrador
    $isDono = ((int)$usuario['id'] === (int)$entrega['aluno_id']);
    $isProfessorOuAdmin = ($usuario['tipo'] === 'ADMIN' || ($usuario['tipo'] === 'PROFESSOR' && (int)$usuario['id'] === (int)$entrega['professor_id']));

    if (!$isDono && !$isProfessorOuAdmin) {
        die('Acesso negado. Você não tem permissão para baixar este anexo.');
    }

    $url = $entrega['arquivo_url'];
    $nomeOriginal = $entrega['arquivo_nome'] ?: basename($url);

    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
        header('Location: ' . $url);
        exit;
    }

    $caminho = dirname(__DIR__) . '/' . ltrim($url, '/');
    if (!file_exists($caminho) || !is_readable($caminho)) {
        die('O arquivo de entrega não foi encontrado no servidor.');
    }

    $mime = function_exists('mime_content_type') ? mime_content_type($caminho) : 'application/octet-stream';

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $nomeOriginal) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($caminho));

    readfile($caminho);
    exit;
}

die('Tipo de anexo inválido.');

