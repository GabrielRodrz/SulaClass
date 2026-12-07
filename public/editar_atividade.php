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

$atividadeId = (int)($_POST['atividade_id'] ?? 0);
$turmaId = (int)($_POST['turma_id'] ?? 0);
$tipo = strtoupper(trim($_POST['tipo'] ?? 'ATIVIDADE'));
if (!in_array($tipo, ['ATIVIDADE', 'MATERIAL', 'PERGUNTA'])) {
    $tipo = 'ATIVIDADE';
}
$topicoId = !empty($_POST['topico_id']) ? (int)$_POST['topico_id'] : null;
$titulo = trim($_POST['titulo'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$pontos = ($tipo === 'MATERIAL') ? 0.0 : (isset($_POST['pontos']) ? (float)$_POST['pontos'] : 10.0);
$dataEntrega = ($tipo === 'MATERIAL') ? null : (!empty($_POST['data_entrega']) ? $_POST['data_entrega'] : null);
$bloquearAposPrazo = ($tipo === 'MATERIAL' || empty($dataEntrega)) ? 0 : (!empty($_POST['bloquear_apos_prazo']) ? 1 : 0);
$removerArquivo = !empty($_POST['remover_arquivo']);
$removerAnexos = !empty($_POST['remover_anexos']) ? (array)$_POST['remover_anexos'] : [];
$novosLinks = !empty($_POST['link_externo']) ? [trim($_POST['link_externo'])] : ($_POST['novos_links'] ?? []);
$arquivosUpload = !empty($_FILES['novos_arquivos']['name']) ? $_FILES['novos_arquivos'] : ($_FILES['arquivo'] ?? null);

if (!$atividadeId || empty($titulo)) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('O título da atividade é obrigatório.'));
    exit;
}

$atividade = Postagem::buscarAtividadePorId($atividadeId);
if (!$atividade) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Atividade não encontrada.'));
    exit;
}

$turma = Turma::buscarPorId($atividade['turma_id']);
$ehDocenteTurma = Turma::isDocenteDaTurma((int)$atividade['turma_id'], (int)$usuario['id'], $usuario['tipo']);

if (!$ehDocenteTurma) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Acesso negado. Apenas docentes desta turma podem editar atividades.'));
    exit;
}

try {
    $novosAnexos = Postagem::processarMultiplosUploads($arquivosUpload, $novosLinks);
    $primeiroNovoUrl = !empty($novosAnexos) ? $novosAnexos[0]['url'] : null;
    $primeiroNovoNome = !empty($novosAnexos) ? $novosAnexos[0]['nome'] : null;

    Postagem::atualizarAtividade(
        $atividadeId, 
        $titulo, 
        $descricao, 
        $pontos, 
        $dataEntrega, 
        $primeiroNovoUrl, 
        $primeiroNovoNome, 
        $removerArquivo, 
        $tipo, 
        $topicoId, 
        $bloquearAposPrazo,
        $novosAnexos,
        $removerAnexos
    );

    $tipoNome = ($tipo === 'MATERIAL') ? 'Material atualizado' : (($tipo === 'PERGUNTA') ? 'Pergunta atualizada' : 'Atividade atualizada');
    header('Location: ' . BASE_URL . '/turma.php?id=' . $atividade['turma_id'] . '&aba=atividades&sucesso=' . urlencode("{$tipoNome} com sucesso!"));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&aba=atividades&erro=' . urlencode('Erro ao processar anexo: ' . $e->getMessage()));
    exit;
}
