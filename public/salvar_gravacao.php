<?php
/**
 * Endpoint: Salvar Gravação (Adicionar ou Editar)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/TurmaGravacao.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido']);
    exit;
}

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'erro' => 'Não autenticado']);
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
if (!$turmaId) {
    echo json_encode(['sucesso' => false, 'erro' => 'Turma não informada']);
    exit;
}

$isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuarioAtual['id'], $usuarioAtual['tipo']);
if (!$isProfessor) {
    echo json_encode(['sucesso' => false, 'erro' => 'Permissão negada. Apenas docentes da turma podem gerenciar gravações.']);
    exit;
}

$gravacaoId = (int)($_POST['gravacao_id'] ?? 0);
$titulo = trim($_POST['titulo'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$dataAula = trim($_POST['data_aula'] ?? date('Y-m-d'));
$duracaoMinutos = (int)($_POST['duracao_minutos'] ?? 0);
$urlConferenciaWeb = trim($_POST['url_conferenciaweb'] ?? '');
$urlDownload = trim($_POST['url_download'] ?? '');
$visivelAlunos = isset($_POST['visivel_alunos']) ? (int)$_POST['visivel_alunos'] : 1;
$compartilharMural = !empty($_POST['compartilhar_mural']);

if (empty($titulo)) {
    echo json_encode(['sucesso' => false, 'erro' => 'O título da aula é obrigatório.']);
    exit;
}

if (empty($urlConferenciaWeb) && empty($urlDownload)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Informe pelo menos um link de gravação (ConferênciaWeb ou link de download).']);
    exit;
}

// Determina origem predominante
$origem = !empty($urlConferenciaWeb) ? 'CONFERENCIAWEB' : 'MANUAL';

// Links do player da RNP (gravacao.mconf.rnp.br) trazem token que expira em 60s:
// guardamos só a URL base + ID da gravação, e o token é renovado ao assistir.
$rnpRecordingId = TurmaGravacao::extrairRecordingIdDaUrl($urlConferenciaWeb);
if ($rnpRecordingId) {
    $urlConferenciaWeb = TurmaGravacao::urlPlaybackBase($rnpRecordingId);
}

$dados = [
    'turma_id'           => $turmaId,
    'titulo'             => $titulo,
    'descricao'          => $descricao,
    'data_aula'          => $dataAula,
    'duracao_minutos'    => $duracaoMinutos > 0 ? $duracaoMinutos : null,
    'origem'             => $origem,
    'url_eduplay'        => null,
    'url_conferenciaweb' => !empty($urlConferenciaWeb) ? $urlConferenciaWeb : null,
    'url_download'       => !empty($urlDownload) ? $urlDownload : null,
    'rnp_recording_id'   => $rnpRecordingId,
    'visivel_alunos'     => $visivelAlunos,
    'status'             => 'DISPONIVEL'
];

try {
    if ($gravacaoId > 0) {
        TurmaGravacao::atualizar($gravacaoId, $turmaId, $dados);
        $novoId = $gravacaoId;
    } else {
        $novoId = TurmaGravacao::criar($dados);
    }

    if ($compartilharMural && $novoId > 0) {
        TurmaGravacao::compartilharNoMural($novoId, $turmaId, (int)$usuarioAtual['id']);
    }

    echo json_encode([
        'sucesso' => true,
        'mensagem' => $gravacaoId > 0 ? 'Gravação atualizada com sucesso!' : 'Gravação adicionada com sucesso!',
        'gravacao_id' => $novoId
    ]);
} catch (Exception $e) {
    error_log("Erro ao salvar gravação: " . $e->getMessage());
    echo json_encode(['sucesso' => false, 'erro' => 'Erro interno ao salvar gravação: ' . $e->getMessage()]);
}

