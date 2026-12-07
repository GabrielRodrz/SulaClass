<?php
/**
 * ==============================================================================
 * Endpoint AJAX: /public/sigaa_api.php
 * Roteamento para ações da integração com o SIGAA
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/controllers/SigaaController.php';

$controller = new SigaaController();

$acao = $_GET['acao'] ?? 'minhas_turmas';

switch ($acao) {
    case 'status':
        $controller->status();
        break;

    case 'minhas_turmas':
        $controller->minhasTurmas();
        break;

    case 'pesquisar':
        $controller->pesquisar();
        break;

    case 'detalhes_turma':
        $controller->detalhesTurma();
        break;

    case 'sincronizar_turma_alunos':
        $controller->sincronizarTurmaAlunos();
        break;

    default:
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Ação não reconhecida.']);
        exit;
}

