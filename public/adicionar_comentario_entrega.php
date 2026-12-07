<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    echo json_encode(['sucesso' => false, 'erro' => 'Não autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'erro' => 'Método inválido']);
    exit;
}

$entregaId = (int)($_POST['entrega_id'] ?? 0);
$mensagem = trim($_POST['mensagem'] ?? '');

if (!$entregaId || empty($mensagem)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Mensagem não pode ser vazia']);
    exit;
}

$entrega = AtividadeEntrega::buscarPorId($entregaId);
if (!$entrega) {
    echo json_encode(['sucesso' => false, 'erro' => 'Entrega não encontrada']);
    exit;
}

$alunoDono = ((int)$entrega['aluno_id'] === (int)$usuario['id']);
$docenteTurma = Turma::isDocenteDaTurma((int)$entrega['turma_id'], (int)$usuario['id'], $usuario['tipo']);

if (!$alunoDono && !$docenteTurma) {
    echo json_encode(['sucesso' => false, 'erro' => 'Permissão negada']);
    exit;
}

try {
    $comentId = AtividadeEntrega::adicionarComentario($entregaId, (int)$usuario['id'], $mensagem);

    // Disparar notificação por e-mail em segundo plano sem travar a resposta
    register_shutdown_function(function() use ($entregaId, $usuario, $mensagem) {
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        try {
            require_once dirname(__DIR__) . '/models/NotificacaoService.php';
            NotificacaoService::notificarMensagemChatEntrega($entregaId, (int)$usuario['id'], $mensagem);
        } catch (\Throwable $e) {
            error_log("[adicionar_comentario_entrega] Erro ao notificar chat: " . $e->getMessage());
        }
    });

    $json = json_encode([
        'sucesso' => true,
        'comentario' => [
            'id' => $comentId,
            'usuario_nome' => $usuario['nome'],
            'usuario_avatar' => $usuario['avatar'] ?? null,
            'mensagem' => htmlspecialchars($mensagem),
            'data' => date('d/m/Y H:i')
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
} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
    exit;
}

