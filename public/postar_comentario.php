<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Comentario.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';

$usuario = $_SESSION['usuario'] ?? null;
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
          (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

if (!$usuario) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$origem = strtoupper(trim($_POST['origem'] ?? 'MURAL'));
if (!in_array($origem, ['MURAL', 'ATIVIDADE'])) {
    $origem = 'MURAL';
}

$origemId = (int)($_POST['origem_id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? 0);
$conteudo = trim($_POST['conteudo'] ?? '');

if (!$turmaId || !$origemId || empty($conteudo)) {
    if ($isAjax) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha o comentário antes de enviar.']);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=" . urlencode('Preencha o comentário antes de enviar.'));
    exit;
}

// Validar se o usuário pertence à turma (aluno matriculado ou professor)
$isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo']);
$isMatriculado = Turma::isAlunoMatriculado($turmaId, (int)$usuario['id']);

if (!$isProfessor && !$isMatriculado && $usuario['tipo'] !== 'ADMIN') {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso negado. Você não participa desta turma.']);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=" . urlencode('Acesso negado. Você não participa desta turma.'));
    exit;
}

try {
    // 1. Gravar comentário no banco (instantâneo)
    $comentarioId = Comentario::adicionar($origem, $origemId, (int)$usuario['id'], $conteudo);

    // 2. Disparar notificação por e-mail de forma assíncrona em segundo plano (sem travar o navegador)
    NotificacaoService::dispararNotificacaoComentarioAssincrono($origem, $origemId, $turmaId, (int)$usuario['id'], $conteudo);

    if ($isAjax) {
        $json = json_encode([
            'sucesso'     => true,
            'mensagem'    => 'Comentário publicado!',
            'comentario'  => [
                'id'           => $comentarioId,
                'conteudo'     => htmlspecialchars($conteudo),
                'autor_nome'   => $usuario['nome'],
                'autor_avatar' => $usuario['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuario['nome']) . '&background=047857&color=fff',
                'autor_tipo'   => $usuario['tipo'],
                'data_format'  => 'Agora mesmo',
                'pode_excluir' => true
            ]
        ]);

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Connection: close');
        header('Content-Length: ' . strlen($json));
        echo $json;
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            flush();
        }
        exit;
    }

    $aba = ($origem === 'ATIVIDADE') ? 'atividades' : 'mural';
    $anchor = ($origem === 'ATIVIDADE') ? "#ativ-{$origemId}" : "#post-{$origemId}";
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba={$aba}{$anchor}&sucesso=" . urlencode('Comentário publicado com sucesso!'));
    exit;

} catch (\Throwable $e) {
    if ($isAjax) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=" . urlencode($e->getMessage()));
    exit;
}

