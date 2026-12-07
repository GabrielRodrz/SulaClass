<?php
/**
 * ==============================================================================
 * Endpoint: Assistir Gravação (redirecionamento com token renovado)
 * ==============================================================================
 * O player da RNP (gravacao.mconf.rnp.br) exige um token JWT que expira 60 segundos
 * após ser gerado. Por isso o link não pode ser salvo no banco: este endpoint busca
 * um link novo no ConferênciaWeb no momento do clique e redireciona para ele.
 * Usado pelo player embutido (iframe), pelo botão "abrir em nova aba" e pelo Mural.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/TurmaGravacao.php';

/**
 * Exibe uma página simples de aviso (renderizada dentro do player/iframe).
 */
function exibirAvisoGravacao(int $httpCode, string $titulo, string $mensagem, ?string $linkFallback = null): void {
    http_response_code($httpCode);
    header('Content-Type: text/html; charset=utf-8');
    $tituloEsc = htmlspecialchars($titulo);
    $mensagemEsc = htmlspecialchars($mensagem);
    $botao = $linkFallback
        ? '<a href="' . htmlspecialchars($linkFallback) . '" style="display:inline-block;margin-top:18px;padding:9px 18px;border-radius:12px;background:#26247B;color:#fff;font-weight:700;font-size:13px;text-decoration:none">Tentar novamente</a>'
        : '';
    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{$tituloEsc}</title></head>
<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;font-family:'Google Sans',Roboto,Arial,sans-serif;color:#e2e8f0;text-align:center;padding:24px;box-sizing:border-box">
<div style="max-width:420px">
<div style="width:56px;height:56px;margin:0 auto 14px;border-radius:16px;background:#1e293b;display:flex;align-items:center;justify-content:center;font-size:26px">🎬</div>
<h1 style="font-size:17px;margin:0 0 8px;color:#fff">{$tituloEsc}</h1>
<p style="font-size:13px;line-height:1.6;margin:0;color:#94a3b8">{$mensagemEsc}</p>
{$botao}
</div></body></html>
HTML;
    exit;
}

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    exibirAvisoGravacao(401, 'Sessão expirada', 'Faça login novamente no SulaClass para assistir à gravação.');
}

$gravacaoId = (int)($_GET['id'] ?? 0);
$gravacao = $gravacaoId ? TurmaGravacao::buscarPorId($gravacaoId) : null;
if (!$gravacao) {
    exibirAvisoGravacao(404, 'Gravação não encontrada', 'Esta gravação foi removida da turma ou não existe mais.');
}

// Bloqueio rigoroso se a gravação da RNP já passou do prazo limite de 30 dias
if (($gravacao['origem'] ?? '') === 'CONFERENCIAWEB' && !empty($gravacao['data_aula'])) {
    $diasPassados = (int)floor((time() - strtotime($gravacao['data_aula'] . ' 00:00:00')) / 86400);
    if ($diasPassados > 30) {
        exibirAvisoGravacao(410, 'Gravação Expirada', 'Esta gravação expirou nos servidores da RNP após o prazo limite de 30 dias e não pode mais ser reproduzida.');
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
        exibirAvisoGravacao(403, 'Acesso não permitido', 'Esta gravação não está disponível para você.');
    }
}

// Gravações com link próprio externo (MP4 direto ou link fixo) não precisam de token da RNP
$recordingId = TurmaGravacao::recordingIdDaGravacao($gravacao);
if (empty($recordingId)) {
    $destino = $gravacao['url_conferenciaweb'] ?: $gravacao['url_download'];
    if (empty($destino)) {
        exibirAvisoGravacao(404, 'Vídeo indisponível', 'Nenhum link de vídeo foi cadastrado para esta gravação.');
    }
    header('Location: ' . $destino, true, 302);
    exit;
}

$turma = Turma::buscarPorId($turmaId);
$urlComToken = $turma ? TurmaGravacao::obterUrlReproducaoAtualizada($turma, $recordingId) : null;

if (empty($urlComToken)) {
    exibirAvisoGravacao(
        502,
        'Não foi possível abrir a gravação',
        'O ConferênciaWeb não retornou o link desta gravação agora. Ela pode ter sido despublicada na RNP ou o serviço está instável. Tente novamente em instantes.',
        BASE_URL . '/assistir_gravacao.php?id=' . $gravacaoId
    );
}

// Impede cache do redirecionamento (o token expira em 60s)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: ' . $urlComToken, true, 302);
exit;
