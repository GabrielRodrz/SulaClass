<?php
/**
 * Dispatcher Assíncrono em Segundo Plano para Notificações de Comentários
 * Executado em subprocesso desanexado (< /dev/null > /dev/null 2>&1 &)
 * para não reter o tempo de resposta do HTTP do aluno/usuário.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';

$origem = $argv[1] ?? 'MURAL';
$origemId = (int)($argv[2] ?? 0);
$turmaId = (int)($argv[3] ?? 0);
$autorId = (int)($argv[4] ?? 0);
$conteudoB64 = $argv[5] ?? '';
$conteudo = base64_decode($conteudoB64);

if ($origemId > 0 && $turmaId > 0 && $autorId > 0 && !empty($conteudo)) {
    NotificacaoService::notificarNovoComentario($origem, $origemId, $turmaId, $autorId, $conteudo);
}

