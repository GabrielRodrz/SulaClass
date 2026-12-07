<?php
/**
 * Cron Job: Expurgamento de Turmas Arquivadas (30 dias)
 * Executado periodicamente via CLI / Cron do Servidor
 * Exemplo de Crontab:
 * 0 3 * * * /usr/bin/php /var/www/saladeaula/cron_expurgo.php >> /var/log/saladeaula_expurgo.log 2>&1
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/Turma.php';

echo "[" . date('Y-m-d H:i:s') . "] Iniciando rotina de expurgo de turmas arquivadas há mais de 30 dias...\n";

try {
    $expurgadas = Turma::expurgarTurmasArquivadas();
    echo "[" . date('Y-m-d H:i:s') . "] Concluído com sucesso. {$expurgadas} turmas expurgadas e arquivos liberados do disco.\n";
} catch (\Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] Erro durante o expurgo: " . $e->getMessage() . "\n";
    exit(1);
}

