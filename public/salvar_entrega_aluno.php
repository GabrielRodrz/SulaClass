<?php
/**
 * Endpoint: Salvar Entrega do Aluno (Rascunho ou Envio Definitivo)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';
require_once dirname(__DIR__) . '/models/Postagem.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$atividadeId = (int)($_POST['atividade_id'] ?? 0);
$acao = trim($_POST['acao'] ?? 'rascunho'); // 'rascunho', 'entregar', 'cancelar', 'remover_anexo'
$anexoId = (int)($_POST['anexo_id'] ?? 0);
$linkExterno = trim($_POST['link_externo'] ?? '');
$comentario = trim($_POST['comentario_aluno'] ?? '');
$arquivoUpload = !empty($_FILES['arquivos_entrega']['name']) ? $_FILES['arquivos_entrega'] : ($_FILES['arquivo_entrega'] ?? null);
$removerAnexos = !empty($_POST['remover_anexos']) ? (array)$_POST['remover_anexos'] : [];

if ($turmaId <= 0 || $atividadeId <= 0) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

try {
    // Validar bloqueio de envios após a data limite configurado pelo professor
    $ativ = Postagem::buscarAtividadePorId($atividadeId);
    if ($ativ && !empty($ativ['bloquear_apos_prazo']) && !empty($ativ['data_entrega'])) {
        $prazoTimestamp = strtotime($ativ['data_entrega']);
        if ($prazoTimestamp && time() > $prazoTimestamp) {
            $dataFmt = date('d/m/Y \à\s H:i', $prazoTimestamp);
            throw new Exception("Os envios para esta atividade foram encerrados em {$dataFmt}. O professor não permite envios após o prazo.");
        }
    }

    if ($acao === 'cancelar') {
        AtividadeEntrega::cancelarEntrega($atividadeId, (int)$usuario['id']);
        $msg = "Envio da atividade cancelado. Você pode alterar seu trabalho e entregar novamente.";
    } elseif ($acao === 'remover_anexo') {
        AtividadeEntrega::removerAnexo($atividadeId, (int)$usuario['id'], $anexoId ?: null);
        $msg = "Anexo removido com sucesso.";
    } else {
        $resultado = AtividadeEntrega::salvarEntrega(
            $atividadeId,
            (int)$usuario['id'],
            $acao,
            $arquivoUpload,
            $linkExterno,
            $comentario,
            $removerAnexos
        );

        if ($acao === 'entregar') {
            $msg = "Atividade enviada com sucesso! Seu professor foi notificado da entrega.";
            // Disparar notificação ao professor titular e co-docentes da turma
            require_once dirname(__DIR__) . '/models/NotificacaoService.php';
            NotificacaoService::notificarNovaEntregaOuChat($turmaId, $atividadeId, (int)$usuario['id'], $comentario, false);
        } else {
            $msg = "Arquivo anexado salvo como rascunho com sucesso! Lembre-se de clicar em 'Entregar atividade' para concluir o envio.";
            // Se houver comentário/mensagem particular mesmo no rascunho, notificar o professor
            if (!empty($comentario)) {
                require_once dirname(__DIR__) . '/models/NotificacaoService.php';
                NotificacaoService::notificarNovaEntregaOuChat($turmaId, $atividadeId, (int)$usuario['id'], $comentario, true);
            }
        }
    }

    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&sucesso=" . urlencode($msg));
    exit;

} catch (Exception $e) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode($e->getMessage()));
    exit;
}

