<?php
/**
 * ==============================================================================
 * Endpoint: Baixar Gravação (Arquivo MP4 direto da RNP com token renovado)
 * ==============================================================================
 * O ConferênciaWeb / Mconf disponibiliza o arquivo MP4 da gravação protegido por
 * um token JWT que expira em 60 segundos. Este endpoint obtém a URL direta do MP4
 * na RNP em tempo de requisição e redireciona o usuário para iniciar o download.
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/TurmaGravacao.php';

function exibirAvisoDownload(int $httpCode, string $titulo, string $mensagem, ?string $linkFallback = null): void {
    http_response_code($httpCode);
    header('Content-Type: text/html; charset=utf-8');
    $tituloEsc = htmlspecialchars($titulo);
    $mensagemEsc = htmlspecialchars($mensagem);
    $botao = $linkFallback
        ? '<a href="' . htmlspecialchars($linkFallback) . '" style="display:inline-block;margin-top:18px;padding:9px 18px;border-radius:12px;background:#26247B;color:#fff;font-weight:700;font-size:13px;text-decoration:none">Assistir Online</a>'
        : '';
    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{$tituloEsc}</title></head>
<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;font-family:'Google Sans',Roboto,Arial,sans-serif;color:#e2e8f0;text-align:center;padding:24px;box-sizing:border-box">
<div style="max-width:440px">
<div style="width:56px;height:56px;margin:0 auto 14px;border-radius:16px;background:#1e293b;display:flex;align-items:center;justify-content:center;font-size:26px">📥</div>
<h1 style="font-size:17px;margin:0 0 8px;color:#fff">{$tituloEsc}</h1>
<p style="font-size:13px;line-height:1.6;margin:0;color:#94a3b8">{$mensagemEsc}</p>
{$botao}
</div></body></html>
HTML;
    exit;
}

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    exibirAvisoDownload(401, 'Sessão expirada', 'Faça login novamente no SulaClass para baixar o vídeo da gravação.');
}

$gravacaoId = (int)($_GET['id'] ?? 0);
$gravacao = $gravacaoId ? TurmaGravacao::buscarPorId($gravacaoId) : null;
if (!$gravacao) {
    exibirAvisoDownload(404, 'Gravação não encontrada', 'Esta gravação foi removida da turma ou não existe mais.');
}

// Bloqueio rigoroso se a gravação da RNP já passou do prazo limite de 30 dias
if (($gravacao['origem'] ?? '') === 'CONFERENCIAWEB' && !empty($gravacao['data_aula'])) {
    $diasPassados = (int)floor((time() - strtotime($gravacao['data_aula'] . ' 00:00:00')) / 86400);
    if ($diasPassados > 30) {
        exibirAvisoDownload(410, 'Gravação Expirada', 'Esta aula gravada expirou nos servidores da RNP (limite de 30 dias) e não pode mais ser baixada.');
    }
}

$turmaId = (int)$gravacao['turma_id'];
$usuarioId = (int)$usuarioAtual['id'];
$isDocente = Turma::isDocenteDaTurma($turmaId, $usuarioId, $usuarioAtual['tipo'] ?? '');

if (!$isDocente) {
    $alunoPodeVer = Turma::isAlunoMatriculado($turmaId, $usuarioId)
        && !empty($gravacao['visivel_alunos'])
        && ($gravacao['status'] ?? '') === 'DISPONIVEL';
    if (!$alunoPodeVer) {
        exibirAvisoDownload(403, 'Acesso não permitido', 'Você não tem permissão para baixar o vídeo desta aula.');
    }
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    exibirAvisoDownload(404, 'Turma não encontrada', 'A turma associada a esta gravação não foi localizada.');
}

$urlMp4 = TurmaGravacao::obterUrlDownloadAtualizada($turma, $gravacao);

if (empty($urlMp4)) {
    // Se não encontrou o download em MP4, oferece assistir online
    $linkOnline = BASE_URL . '/assistir_gravacao.php?id=' . $gravacaoId;
    exibirAvisoDownload(
        502,
        'Download MP4 indisponível',
        'O arquivo de vídeo (.mp4) ainda está sendo processado na RNP ou expirou após 30 dias. Você ainda pode tentar assistir à aula pelo player online.',
        $linkOnline
    );
}

// Impede cache do redirecionamento
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: ' . $urlMp4, true, 302);
exit;

