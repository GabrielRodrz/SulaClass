<?php
/**
 * Endpoint: Lançar Nota e Feedback na Entrega da Atividade
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$usuario = $_SESSION['usuario'] ?? null;
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);

if (!$usuario) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$atividadeId = (int)($_POST['atividade_id'] ?? 0);
$alunoId = (int)($_POST['aluno_id'] ?? 0);
$entregaId = (int)($_POST['entrega_id'] ?? 0);
$notaStr = str_replace(',', '.', trim($_POST['nota'] ?? ''));
$nota = is_numeric($notaStr) ? (float)$notaStr : null;
$feedback = trim($_POST['feedback'] ?? '');

if ($turmaId <= 0 || $atividadeId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Parâmetros inválidos.']);
        exit;
    }
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$turma = Turma::buscarPorId($turmaId);
$isProfessor = ($turma && Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo']));

if (!$isProfessor) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Acesso negado. Apenas o docente responsável pode lançar notas.']);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode('Acesso negado.'));
    exit;
}

// 1. Validar a atividade e obter o limite máximo de pontuação
$db = Database::getConnection();
$stmtAtiv = $db->prepare("SELECT id, pontos, titulo FROM `atividades` WHERE id = ? AND turma_id = ? LIMIT 1");
$stmtAtiv->execute([$atividadeId, $turmaId]);
$ativRow = $stmtAtiv->fetch(PDO::FETCH_ASSOC);

if (!$ativRow) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Atividade não encontrada nesta turma.']);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode('Atividade não encontrada.'));
    exit;
}

$pontosMaximos = (float)$ativRow['pontos'];

// 2. Validação rigorosa dos limites da nota (não pode ser negativa nem maior que os pontos da atividade)
if ($nota !== null) {
    if ($nota < 0) {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['sucesso' => false, 'mensagem' => 'A nota não pode ser menor que zero.']);
            exit;
        }
        header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode('A nota não pode ser menor que zero.'));
        exit;
    }

    if ($nota > $pontosMaximos) {
        $msgLimite = "A nota informada (" . number_format($nota, 1) . ") não pode ser maior que o limite da atividade (" . number_format($pontosMaximos, 1) . " pts).";
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['sucesso' => false, 'mensagem' => $msgLimite]);
            exit;
        }
        header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode($msgLimite));
        exit;
    }
}

try {
    if ($entregaId > 0) {
        AtividadeEntrega::lancarNotaEFeedback($entregaId, $nota, $feedback);
    } else {
        AtividadeEntrega::lancarNotaPorAlunoEAtividade($atividadeId, $alunoId, $nota, $feedback);
    }

    // Notificar o aluno sobre a nota e o feedback atribuído pelo professor
    if ($alunoId > 0 && ($nota !== null || !empty($feedback))) {
        require_once dirname(__DIR__) . '/models/NotificacaoService.php';
        try {
            NotificacaoService::notificarFeedbackDocente($turmaId, $atividadeId, $alunoId, $nota, $feedback);
        } catch (\Throwable $eNotif) {
            error_log("[lancar_nota_atividade] Erro ao notificar feedback: " . $eNotif->getMessage());
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode([
            'sucesso'    => true,
            'mensagem'   => 'Nota e feedback salvos com sucesso!',
            'nota'       => $nota !== null ? number_format($nota, 1) : null,
            'nota_float' => $nota,
            'feedback'   => $feedback
        ]);
        exit;
    }

    $abaOrigem = in_array($_POST['aba_origem'] ?? '', ['notas', 'atividades', 'mural'], true) ? $_POST['aba_origem'] : 'notas';
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba={$abaOrigem}&sucesso=" . urlencode('Nota e avaliação salvas com sucesso!'));
    exit;

} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao salvar nota: ' . $e->getMessage()]);
        exit;
    }
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=atividades&erro=" . urlencode($e->getMessage()));
    exit;
}

