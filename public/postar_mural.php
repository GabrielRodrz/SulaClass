<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';

$usuario = $_SESSION['usuario'] ?? null;
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
          (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));

if (!$usuario) {
    if ($isAjax) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$conteudo = trim($_POST['conteudo'] ?? '');

if (!$turmaId || !Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    if ($isAjax) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso negado. Apenas docentes desta turma podem postar avisos no mural.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&erro=' . urlencode('Acesso negado. Apenas docentes desta turma podem postar avisos no mural.'));
    exit;
}

if (!empty($conteudo)) {
    // 1. Gravar imediatamente no banco de dados (instantâneo - 1ms)
    $postagemId = Postagem::criar($turmaId, (int)$usuario['id'], $conteudo, null, 'AVISO', null);
    
    // 2. Notificação por e-mail despachada em segundo plano sem travar a resposta do usuário
    register_shutdown_function(function() use ($turmaId, $postagemId, $conteudo, $usuario) {
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        try {
            NotificacaoService::notificarNovoAviso($turmaId, $postagemId, $conteudo, (int)$usuario['id']);
        } catch (\Throwable $e) {
            error_log("[postar_mural] Erro ao notificar alunos: " . $e->getMessage());
        }
    });

    if ($isAjax) {
        $json = json_encode([
            'sucesso'   => true,
            'mensagem'  => 'Aviso publicado no mural com sucesso!',
            'postagem'  => [
                'id'           => $postagemId,
                'conteudo'     => htmlspecialchars($conteudo),
                'autor_nome'   => $usuario['nome'],
                'autor_avatar' => $usuario['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuario['nome']) . '&background=047857&color=fff',
                'data_format'  => 'Agora mesmo',
                'turma_id'     => $turmaId,
                'pode_editar'  => true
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

    $msg = 'Aviso publicado no mural com sucesso!';
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&sucesso=' . urlencode($msg));
    exit;
}

if ($isAjax) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['sucesso' => false, 'mensagem' => 'Conteúdo do aviso não pode ser vazio.']);
    exit;
}

header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId);
exit;

