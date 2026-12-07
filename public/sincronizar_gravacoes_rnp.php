<?php
/**
 * ==============================================================================
 * Endpoint: Sincronizar Gravações da Turma na RNP (ConferênciaWeb)
 * ==============================================================================
 * Conecta diretamente aos serviços da RNP utilizando a sessão do bot autenticado
 * e sincroniza os vídeos de aulas gravadas da turma no SulaClass.
 * Gravações excluídas pelo docente no SulaClass não são recriadas.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/TurmaGravacao.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido']);
    exit;
}

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Não autenticado']);
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
if (!$turmaId) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Turma não informada']);
    exit;
}

$isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuarioAtual['id'], $usuarioAtual['tipo']);
if (!$isProfessor) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Apenas docentes podem sincronizar gravações']);
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Turma não encontrada']);
    exit;
}

try {
    $encontradasRnp = TurmaGravacao::buscarGravacoesNaRnp($turma, 'last_six_months');

    if ($encontradasRnp === null) {
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Não foi possível consultar o ConferênciaWeb agora (sala não vinculada ou sessão do robô RNP expirada). Tente novamente em instantes.'
        ]);
        exit;
    }

    $novas = 0;
    foreach ($encontradasRnp as $g) {
        $resultado = TurmaGravacao::salvarOuAtualizarRnp($turmaId, [
            'titulo'             => $g['titulo'] ?: ($turma['nome'] ?? 'Aula Gravada'),
            'descricao'          => 'Aula síncrona gravada na sala virtual do ConferênciaWeb.',
            'data_aula'          => $g['data_aula'],
            'horario_inicio'     => $g['horario_inicio'],
            'horario_fim'        => $g['horario_fim'],
            'duracao_minutos'    => $g['duracao_minutos'],
            // Guarda apenas a URL base: o token da RNP expira em 60s e é renovado ao assistir
            'url_conferenciaweb' => TurmaGravacao::urlPlaybackBase($g['rnp_recording_id']),
            'url_download'       => $g['url_download'] ?? null,
            'rnp_recording_id'   => $g['rnp_recording_id'],
            'status'             => 'DISPONIVEL',
            'visivel_alunos'     => 1,
        ]);
        if ($resultado['nova']) {
            $novas++;
        }
    }

    $total = count(TurmaGravacao::listarPorTurma($turmaId));

    if ($novas > 0) {
        $mensagem = "Sincronização concluída! {$novas} nova(s) gravação(ões) adicionada(s).";
    } elseif ($total > 0) {
        $mensagem = "Tudo em dia! Nenhuma gravação nova no ConferênciaWeb.";
    } else {
        $mensagem = "Nenhuma gravação concluída foi encontrada no ConferênciaWeb. Lembre-se que as gravações levam de 30 minutos a 2 horas para serem processadas pela RNP após o término da reunião.";
    }

    echo json_encode([
        'sucesso'           => true,
        'mensagem'          => $mensagem,
        'total_gravacoes'   => $total,
        'novas_encontradas' => $novas
    ]);

} catch (Throwable $e) {
    error_log("Erro ao sincronizar gravações RNP: " . $e->getMessage());
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao consultar a RNP. Tente novamente em instantes.'
    ]);
}
