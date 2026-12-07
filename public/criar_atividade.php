<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$tipo = strtoupper(trim($_POST['tipo'] ?? 'ATIVIDADE'));
if (!in_array($tipo, ['ATIVIDADE', 'MATERIAL', 'PERGUNTA'])) {
    $tipo = 'ATIVIDADE';
}
$topicoId = !empty($_POST['topico_id']) ? (int)$_POST['topico_id'] : null;
$titulo = trim($_POST['titulo'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$pontos = ($tipo === 'MATERIAL') ? 0.0 : (!empty($_POST['pontos']) ? (float)$_POST['pontos'] : 10.0);
$dataEntrega = ($tipo === 'MATERIAL') ? null : (!empty($_POST['data_entrega']) ? $_POST['data_entrega'] : null);
$bloquearAposPrazo = ($tipo === 'MATERIAL' || empty($dataEntrega)) ? 0 : (!empty($_POST['bloquear_apos_prazo']) ? 1 : 0);
$linksExternos = !empty($_POST['link_externo']) ? [trim($_POST['link_externo'])] : ($_POST['links_externos'] ?? []);
$arquivosUpload = !empty($_FILES['arquivos']['name']) ? $_FILES['arquivos'] : ($_FILES['arquivo'] ?? null);

if (!$turmaId || empty($titulo)) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('O título é obrigatório.'));
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma || !Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Acesso negado. Apenas docentes desta turma podem criar publicações.'));
    exit;
}

try {
    $anexosProcessados = Postagem::processarMultiplosUploads($arquivosUpload, $linksExternos);
    $primeiroAnexoUrl = !empty($anexosProcessados) ? $anexosProcessados[0]['url'] : null;
    $primeiroAnexoNome = !empty($anexosProcessados) ? $anexosProcessados[0]['nome'] : null;

    $atividadeId = Postagem::criarAtividade(
        $turmaId, 
        $titulo, 
        $descricao, 
        $pontos, 
        $dataEntrega, 
        $primeiroAnexoUrl, 
        $primeiroAnexoNome, 
        $tipo, 
        $topicoId, 
        $bloquearAposPrazo,
        $anexosProcessados
    );

    // Notificar alunos por e-mail sobre a nova publicação (Atividade, Material ou Pergunta)
    $resumoAnexo = !empty($anexosProcessados) 
        ? (count($anexosProcessados) === 1 ? $anexosProcessados[0]['nome'] : count($anexosProcessados) . ' arquivos anexados')
        : null;

    $notificados = NotificacaoService::notificarNovaAtividade(
        $turmaId, 
        $atividadeId, 
        $titulo, 
        $descricao, 
        $pontos, 
        $dataEntrega, 
        $resumoAnexo,
        $tipo
    );

    $tipoNome = ($tipo === 'MATERIAL') ? 'Material de estudo postado' : (($tipo === 'PERGUNTA') ? 'Pergunta postada' : 'Atividade criada');
    $msg = "{$tipoNome} com sucesso!";
    if ($notificados > 0) {
        $msg .= " Notificação por e-mail enviada para {$notificados} aluno(s).";
    }
    if (!empty($anexosProcessados)) {
        $totalAx = count($anexosProcessados);
        $msg .= " ({$totalAx} arquivo(s)/link(s) anexado(s)).";
    }

    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&sucesso=' . urlencode($msg));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Erro ao anexar arquivo: ' . $e->getMessage()));
    exit;
}
