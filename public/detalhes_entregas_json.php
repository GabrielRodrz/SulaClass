<?php
/**
 * Endpoint JSON: Detalhes das Entregas de uma Atividade (Para o Modal do Docente)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Turma.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada.']);
    exit;
}

$turmaId = (int)($_GET['turma_id'] ?? 0);
$atividadeId = (int)($_GET['atividade_id'] ?? 0);

if ($turmaId <= 0 || $atividadeId <= 0) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Parâmetros inválidos.']);
    exit;
}

$turma = Turma::buscarPorId($turmaId);
$isProfessor = ($turma && Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo']));

if (!$isProfessor) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso restrito ao docente da turma.']);
    exit;
}

$atividade = Postagem::buscarAtividadePorId($atividadeId);
if (!$atividade) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Atividade não encontrada.']);
    exit;
}

$entregas = AtividadeEntrega::listarEntregasPorAtividade($atividadeId, $turmaId);

$total = count($entregas);
$entregues = 0;
$anexadosSemEnvio = 0;
$pendentes = 0;
$avaliados = 0;

foreach ($entregas as &$e) {
    if (!empty($e['id'])) {
        $e['comentarios'] = AtividadeEntrega::listarComentarios((int)$e['id']);
    } else {
        $e['comentarios'] = [];
    }
    if ($e['status'] === 'ENTREGUE') $entregues++;
    elseif ($e['status'] === 'DEVOLVIDO') {
        $entregues++;
        $avaliados++;
    } elseif ($e['status'] === 'ANEXADO_NAO_ENVIADO') {
        $anexadosSemEnvio++;
    } else {
        $pendentes++;
    }
}
unset($e);

echo json_encode([
    'sucesso'   => true,
    'atividade' => [
        'id'           => (int)$atividade['id'],
        'titulo'       => $atividade['titulo'],
        'descricao'    => $atividade['descricao'],
        'pontos'       => (float)$atividade['pontos'],
        'data_entrega' => !empty($atividade['data_entrega']) ? date('d/m/Y H:i', strtotime($atividade['data_entrega'])) : null,
        'arquivo_url'  => $atividade['arquivo_url'] ?? null,
        'arquivo_nome' => $atividade['arquivo_nome'] ?? null,
        'anexos'       => $atividade['anexos'] ?? []
    ],
    'resumo' => [
        'total'                => $total,
        'entregues'            => $entregues,
        'anexados_nao_enviados'=> $anexadosSemEnvio,
        'pendentes'            => $pendentes,
        'avaliados'            => $avaliados
    ],
    'alunos' => $entregas
]);
exit;

