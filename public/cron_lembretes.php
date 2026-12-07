<?php
/**
 * ==============================================================================
 * Cron / Script de Automação: Envio de Lembretes de Prazos Próximos
 * Executável via CLI ou requisição protegida
 * Exemplo CLI: php cron_lembretes.php
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';

$isCli = (php_sapi_name() === 'cli');

// Se acessado via web, exige autenticação de Admin ou chave secreta
if (!$isCli) {
    $usuario = $_SESSION['usuario'] ?? null;
    $chave = $_GET['chave'] ?? '';
    $chaveValida = (defined('CRON_SECRET') && $chave === CRON_SECRET) || ($chave === 'uemasul_cron_2026');

    if ((!$usuario || $usuario['tipo'] !== 'ADMIN') && !$chaveValida) {
        header('HTTP/1.0 403 Forbidden');
        die('Acesso negado.');
    }
}

$inicio = microtime(true);
$relatorio = NotificacaoService::verificarPrazosProximosEEnviarLembretes();
$tempo = round(microtime(true) - $inicio, 3);

if ($isCli) {
    echo "=== SulaClass - Rotina de Notificações de Prazo (1 Dia Antes) ===\n";
    echo "Data/Hora: " . date('Y-m-d H:i:s') . "\n";
    echo "Atividades verificadas (vencendo em até 24h / 1 dia): " . $relatorio['total_atividades_verificadas'] . "\n";
    echo "Atividades que dispararam lembretes: " . $relatorio['atividades_notificadas'] . "\n";
    echo "Total de alunos notificados por e-mail: " . $relatorio['total_alunos_lembrados'] . "\n";
    echo "Tempo de execução: {$tempo}s\n";
    if (!empty($relatorio['detalhes'])) {
        echo "Detalhes:\n";
        foreach ($relatorio['detalhes'] as $d) {
            echo " - [{$d['turma']}] {$d['atividade']} (Entrega: {$d['data_entrega']}) -> {$d['alunos']} aluno(s)\n";
        }
    }
    echo "=================================================\n";
} else {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'sucesso'   => true,
        'tempo_seg' => $tempo,
        'relatorio' => $relatorio
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

