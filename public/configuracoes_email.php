<?php
/**
 * SulaClass - Painel de Configuração e Diagnóstico de E-mail (SMTP)
 * Permite ao Administrador configurar o servidor de e-mail, salvar no .env
 * e realizar testes de envio em tempo real com diagnóstico completo.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/NotificacaoService.php';
require_once dirname(__DIR__) . '/models/Docente.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso restrito ao Administrador Geral.'));
    exit;
}

$resultadoTeste = null;
$mensagemSucesso = null;
$mensagemErro = null;

// PROCESSAMENTO DO FORMULÁRIO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar';

    $host = trim($_POST['mail_smtp_host'] ?? 'smtp.gmail.com');
    $port = (int)($_POST['mail_smtp_port'] ?? 587);
    $secure = strtolower(trim($_POST['mail_smtp_secure'] ?? 'tls'));
    $user = strtolower(trim($_POST['mail_smtp_user'] ?? ''));
    $pass = trim($_POST['mail_smtp_pass'] ?? '');
    $fromEmail = strtolower(trim($_POST['mail_from_email'] ?? $user));
    $fromName = trim($_POST['mail_from_name'] ?? 'SulaClass - UEMASUL');
    $driver = trim($_POST['mail_driver'] ?? 'smtp');

    // Remove espaços se for senha de app do Google
    if (str_contains($host, 'gmail.com') || str_contains($host, 'google.com')) {
        $pass = str_replace(' ', '', $pass);
    }

    $dadosParaSalvar = [
        'MAIL_DRIVER'      => $driver,
        'MAIL_SMTP_HOST'   => $host,
        'MAIL_SMTP_PORT'   => $port,
        'MAIL_SMTP_SECURE' => $secure,
        'MAIL_SMTP_USER'   => $user,
        'MAIL_FROM_EMAIL'  => $fromEmail,
        'MAIL_FROM_NAME'   => $fromName
    ];

    // Se informou nova senha, atualiza no .env
    if (!empty($pass)) {
        $dadosParaSalvar['MAIL_SMTP_PASS'] = $pass;
    }

    if ($acao === 'salvar' || $acao === 'salvar_e_testar') {
        $salvou = NotificacaoService::salvarConfiguracoesEnv($dadosParaSalvar);
        if ($salvou) {
            $mensagemSucesso = "Configurações salvas no arquivo .env com sucesso!";
        } else {
            $mensagemErro = "Aviso: Não foi possível gravar diretamente no arquivo .env (verifique permissões de escrita).";
        }
    }

    if ($acao === 'testar' || $acao === 'salvar_e_testar') {
        $destinatarioTeste = strtolower(trim($_POST['destinatario_teste'] ?? ''));
        if (empty($destinatarioTeste) || !filter_var($destinatarioTeste, FILTER_VALIDATE_EMAIL)) {
            $destinatarioTeste = $usuarioAtual['email'] ?? $user;
        }

        $configTeste = [
            'host'       => $host,
            'port'       => $port,
            'secure'     => $secure,
            'user'       => $user,
            'pass'       => !empty($pass) ? $pass : (defined('MAIL_SMTP_PASS') ? MAIL_SMTP_PASS : ''),
            'from_email' => $fromEmail,
            'from_name'  => $fromName
        ];

        $resultadoTeste = NotificacaoService::testarConexaoSmtp($destinatarioTeste, $configTeste);
        if ($resultadoTeste['sucesso']) {
            $mensagemSucesso = $resultadoTeste['mensagem'];
        } else {
            $mensagemErro = $resultadoTeste['mensagem'];
        }
    }

    if ($acao === 'executar_lembretes') {
        $inicioL = microtime(true);
        $relatorio = NotificacaoService::verificarPrazosProximosEEnviarLembretes();
        $tempoL = round(microtime(true) - $inicioL, 2);
        
        $mensagemSucesso = "Notificador de prazos executado com sucesso ({$tempoL}s): {$relatorio['total_atividades_verificadas']} atividade(s) verificada(s) nas próximas 24h, {$relatorio['atividades_notificadas']} atividade(s) dispararam avisos para {$relatorio['total_alunos_lembrados']} aluno(s) com entrega pendente.";
    }
}

// Ler valores atuais das constantes/ambiente
$cfgAtual = [
    'driver'     => defined('MAIL_DRIVER') ? MAIL_DRIVER : 'smtp',
    'host'       => defined('MAIL_SMTP_HOST') ? MAIL_SMTP_HOST : 'smtp.gmail.com',
    'port'       => defined('MAIL_SMTP_PORT') ? MAIL_SMTP_PORT : 587,
    'secure'     => defined('MAIL_SMTP_SECURE') ? MAIL_SMTP_SECURE : 'tls',
    'user'       => defined('MAIL_SMTP_USER') ? MAIL_SMTP_USER : 'noreplay.sda@uemasul.edu.br',
    'pass'       => defined('MAIL_SMTP_PASS') ? MAIL_SMTP_PASS : '',
    'from_email' => defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : 'noreplay.sda@uemasul.edu.br',
    'from_name'  => defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'SulaClass - UEMASUL'
];

// Ler histórico recente de logs
$historicoLogs = [];
$logFile = defined('LOGS_PATH') ? (LOGS_PATH . '/notificacoes_email.log') : (dirname(__DIR__) . '/logs/notificacoes_email.log');
if (file_exists($logFile) && is_readable($logFile)) {
    $linhas = array_filter(array_map('trim', explode("\n", file_get_contents($logFile))));
    $historicoLogs = array_slice(array_reverse($linhas), 0, 15);
}

$tituloPagina = "Configurações de E-mail (SMTP) - SulaClass";
require VIEWS_PATH . '/layout/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">

    <!-- CABEÇALHO DA PÁGINA -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="<?= BASE_URL ?>/gerenciar_docentes.php" class="text-xs text-gray-500 hover:text-emerald-700 font-google">
                    &larr; Voltar para Usuários
                </a>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 font-google flex items-center gap-2.5">
                <i class="fa-solid fa-envelope-circle-check text-emerald-700"></i>
                <span>Configurações de E-mail (SMTP)</span>
            </h1>
            <p class="text-xs text-gray-500 mt-1 font-google">
                Configure o envio automático de avisos, novas atividades e lembretes de prazo aos alunos utilizando o Google Workspace institucional da UEMASUL.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium <?= !empty($cfgAtual['pass']) ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' ?> font-google">
                <span class="w-2 h-2 rounded-full <?= !empty($cfgAtual['pass']) ? 'bg-emerald-600 animate-pulse' : 'bg-amber-500' ?>"></span>
                <span><?= !empty($cfgAtual['pass']) ? 'SMTP Configurado' : 'Pendente de Senha' ?></span>
            </span>
        </div>
    </div>

    <!-- MENSAGENS DE ALERTA -->
    <?php if ($mensagemSucesso): ?>
        <div class="mt-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-start gap-3 font-google shadow-xs">
            <i class="fa-solid fa-circle-check text-base text-emerald-700 flex-shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold text-emerald-800"><?= htmlspecialchars($mensagemSucesso) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($mensagemErro): ?>
        <div class="mt-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-xs flex items-start gap-3 font-google shadow-xs">
            <i class="fa-solid fa-circle-exclamation text-base text-red-700 flex-shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold text-red-800">Falha na Conexão / Envio</p>
                <p class="text-red-700 mt-0.5 leading-relaxed"><?= htmlspecialchars($mensagemErro) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- GUIA PASSO A PASSO GOOGLE WORKSPACE / SENHA DE APP -->
    <div class="mt-6 bg-gradient-to-r from-blue-50/90 via-indigo-50/50 to-white rounded-3xl border border-blue-200/80 p-6 shadow-sm">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-2xl bg-blue-600 text-white flex items-center justify-center text-lg flex-shrink-0 shadow-md">
                <i class="fa-solid fa-key"></i>
            </div>
            <div class="space-y-3">
                <div>
                    <h2 class="text-sm font-bold text-blue-950 font-google">
                        Como configurar a Senha de App do Google Workspace (@uemasul.edu.br)
                    </h2>
                    <p class="text-xs text-blue-800/90 mt-1 leading-relaxed font-google">
                        Por motivos de segurança, o Google <strong>não permite usar sua senha normal de login</strong> em servidores SMTP externos (Erro 535 BadCredentials). É necessário gerar uma <strong>Senha de App</strong> de 16 caracteres:
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-xl p-3 border border-blue-100 shadow-xs">
                        <div class="text-[11px] font-bold text-blue-900 font-google mb-1 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center text-[10px]">1</span>
                            <span>Verificação em 2 Etapas</span>
                        </div>
                        <p class="text-[11px] text-gray-600 leading-snug">
                            Certifique-se de que a conta <strong><?= htmlspecialchars($cfgAtual['user']) ?></strong> possui a Verificação em duas etapas ativada.
                        </p>
                        <a href="https://myaccount.google.com/signinoptions/two-step-verification" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-700 hover:text-blue-900 mt-2 font-google">
                            <span>Ativar 2FA no Google</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                        </a>
                    </div>

                    <div class="bg-white/80 backdrop-blur-sm rounded-xl p-3 border border-blue-100 shadow-xs">
                        <div class="text-[11px] font-bold text-blue-900 font-google mb-1 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center text-[10px]">2</span>
                            <span>Gerar Senha de App</span>
                        </div>
                        <p class="text-[11px] text-gray-600 leading-snug">
                            Acesse a página de Senhas de App do Google, digite o nome <code>SulaClass</code> e clique em <strong>Criar</strong>.
                        </p>
                        <a href="https://myaccount.google.com/apppasswords" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-700 hover:text-blue-900 mt-2 font-google">
                            <span>Acessar Senhas de App</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                        </a>
                    </div>

                    <div class="bg-white/80 backdrop-blur-sm rounded-xl p-3 border border-blue-100 shadow-xs">
                        <div class="text-[11px] font-bold text-blue-900 font-google mb-1 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center text-[10px]">3</span>
                            <span>Salvar no AVA</span>
                        </div>
                        <p class="text-[11px] text-gray-600 leading-snug">
                            O Google exibirá um código de <strong>16 letras</strong> (ex: <code>abcd efgh ijkl mnop</code>). Cole-o no campo de senha abaixo e clique em <strong>Salvar e Testar</strong>!
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- LOG DETALHADO DO DIAGNÓSTICO (QUANDO HOUVE TESTE) -->
    <?php if ($resultadoTeste): ?>
        <div class="mt-6 bg-slate-900 text-slate-100 rounded-2xl p-5 font-mono text-xs shadow-md border border-slate-800">
            <div class="flex items-center justify-between pb-3 border-b border-slate-800 mb-3">
                <span class="font-bold flex items-center gap-2 text-slate-300">
                    <i class="fa-solid fa-terminal text-emerald-400"></i>
                    <span>Diagnóstico de Comunicação SMTP em Tempo Real</span>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded <?= $resultadoTeste['sucesso'] ? 'bg-emerald-900/60 text-emerald-300 border border-emerald-700' : 'bg-red-900/60 text-red-300 border border-red-700' ?>">
                    <?= $resultadoTeste['sucesso'] ? 'SUCESSO (250 OK)' : 'FALHA NO ENVIO' ?>
                </span>
            </div>
            <div class="space-y-1.5 max-h-60 overflow-y-auto leading-relaxed">
                <?php foreach ($resultadoTeste['log'] as $linhaLog): ?>
                    <div class="<?= str_contains($linhaLog, '❌') ? 'text-red-400 font-bold' : (str_contains($linhaLog, '✔️') ? 'text-emerald-400' : (str_contains($linhaLog, '🎉') ? 'text-emerald-300 font-bold text-sm' : 'text-slate-300')) ?>">
                        <?= htmlspecialchars($linhaLog) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- FORMULÁRIO DE CONFIGURAÇÃO -->
    <div class="mt-6 bg-white rounded-3xl border border-gray-200 shadow-sm p-6 sm:p-8">
        
        <form method="POST" action="" class="space-y-6">
            
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-[#26247B]"></i>
                    <span>Parâmetros do Servidor SMTP</span>
                </h3>
                <span class="text-xs text-gray-400 font-google">Edita automaticamente o arquivo <code>.env</code></span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                
                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Driver de Envio
                    </label>
                    <select name="mail_driver" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                        <option value="smtp" <?= $cfgAtual['driver'] === 'smtp' ? 'selected' : '' ?>>SMTP (Google Workspace / Gmail - Recomendado)</option>
                        <option value="log" <?= $cfgAtual['driver'] === 'log' ? 'selected' : '' ?>>Simulado (Grava apenas em log, não envia e-mails)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Servidor SMTP (Host)
                    </label>
                    <input type="text" name="mail_smtp_host" required value="<?= htmlspecialchars($cfgAtual['host']) ?>" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            Porta
                        </label>
                        <input type="number" name="mail_smtp_port" required value="<?= (int)$cfgAtual['port'] ?>" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            Segurança
                        </label>
                        <select name="mail_smtp_secure" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                            <option value="tls" <?= $cfgAtual['secure'] === 'tls' ? 'selected' : '' ?>>TLS (587)</option>
                            <option value="ssl" <?= $cfgAtual['secure'] === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
                            <option value="none" <?= $cfgAtual['secure'] === 'none' ? 'selected' : '' ?>>Nenhuma</option>
                        </select>
                    </div>
                </div>

            </div>

            <!-- CREDENCIAIS -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                
                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Conta Google Institucional (Usuário / E-mail) <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="mail_smtp_user" required value="<?= htmlspecialchars($cfgAtual['user']) ?>" placeholder="noreplay.sda@uemasul.edu.br" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                    <p class="text-[11px] text-gray-400 mt-1 font-google">A conta oficial de envio de mensagens do sistema.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Senha de App do Google (16 caracteres) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="input-senha-smtp" name="mail_smtp_pass" value="<?= htmlspecialchars($cfgAtual['pass']) ?>" placeholder="Ex: abcd efgh ijkl mnop" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono pr-10">
                        <button type="button" onclick="toggleVisibilidadeSenha()" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600 text-xs">
                            <i id="icone-olho" class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1 font-google">Gerada em <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-blue-600 hover:underline">myaccount.google.com/apppasswords</a>.</p>
                </div>

            </div>

            <!-- REMETENTE -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                
                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        E-mail de Origem (From Address)
                    </label>
                    <input type="email" name="mail_from_email" required value="<?= htmlspecialchars($cfgAtual['from_email']) ?>" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Nome do Remetente (Exibido aos Alunos)
                    </label>
                    <input type="text" name="mail_from_name" required value="<?= htmlspecialchars($cfgAtual['from_name']) ?>" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-google">
                </div>

            </div>

            <!-- ÁREA DE TESTE -->
            <div class="mt-6 pt-5 border-t border-gray-100 bg-slate-50/70 -mx-6 sm:-mx-8 -mb-6 sm:-mb-8 p-6 sm:p-8 rounded-b-3xl">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    
                    <div class="flex-1 max-w-md">
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            E-mail para receber o teste de envio:
                        </label>
                        <input type="email" name="destinatario_teste" value="<?= htmlspecialchars($usuarioAtual['email'] ?? $cfgAtual['user']) ?>" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono bg-white">
                    </div>

                    <div class="flex items-center gap-2.5 pt-4 sm:pt-0">
                        <button type="submit" name="acao" value="salvar" class="px-5 py-2.5 rounded-xl border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-medium font-google transition-colors shadow-xs">
                            <i class="fa-solid fa-floppy-disk mr-1 text-gray-500"></i>
                            <span>Apenas Salvar</span>
                        </button>
                        <button type="submit" name="acao" value="salvar_e_testar" class="px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold font-google transition-all shadow-sm hover:shadow flex items-center gap-2">
                            <i class="fa-solid fa-paper-plane text-xs"></i>
                            <span>Salvar e Testar Envio</span>
                        </button>
                    </div>

                </div>
            </div>

        </form>

    </div>

    <!-- CARD DO NOTIFICADOR AUTOMÁTICO DE PRAZOS (1 DIA ANTES) -->
    <div class="mt-8 bg-white rounded-3xl border border-gray-200 shadow-sm p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100">
            <div>
                <h3 class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                    <i class="fa-solid fa-bell text-[#008245]"></i>
                    <span>Notificador Automático de Prazos (1 Dia Antes)</span>
                </h3>
                <p class="text-xs text-gray-500 font-google mt-1">
                    Verifica continuamente atividades vencendo em até 24 horas e dispara alertas nos e-mails institucionais apenas para alunos que ainda não entregaram.
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 font-google self-start sm:self-auto">
                <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                <span>Automático Ativo</span>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 my-6">
            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                <div class="text-[11px] font-semibold text-gray-400 uppercase font-google">Janela de Disparo</div>
                <div class="text-base font-bold text-gray-900 font-google mt-1">Faltando 1 Dia (24h)</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Atividades com entrega nas próximas 24 horas</div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                <div class="text-[11px] font-semibold text-gray-400 uppercase font-google">Público-Alvo Inteligente</div>
                <div class="text-base font-bold text-amber-700 font-google mt-1">Apenas Alunos Pendentes</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Quem já enviou a entrega não recebe lembretes</div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                <div class="text-[11px] font-semibold text-gray-400 uppercase font-google">Frequência Automática</div>
                <div class="text-base font-bold text-[#26247B] font-google mt-1">Background + CLI</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Execução silenciosa a cada 30 min na navegação</div>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-200 text-xs text-blue-900 font-google flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-terminal text-blue-700"></i>
                    <span>Comando para agendamento no Crontab do servidor (Opcional):</span>
                </div>
                <code class="block font-mono text-[11px] bg-white px-2.5 py-1 rounded-lg border border-blue-200 text-blue-800 select-all">
                    0 * * * * php <?= dirname(__DIR__) ?>/cron_lembretes.php
                </code>
            </div>

            <form method="POST" action="" class="m-0 shrink-0">
                <button type="submit" name="acao" value="executar_lembretes" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#008245] hover:bg-[#006837] text-white text-xs font-semibold shadow-xs transition-colors flex items-center justify-center gap-2">
                    <i class="fa-solid fa-play text-xs"></i>
                    <span>Executar Verificação Agora</span>
                </button>
            </form>
        </div>
    </div>

    <!-- HISTÓRICO DE AUDITORIA DE E-MAILS (ÚLTIMAS NOTIFICAÇÕES) -->
    <div class="mt-8 bg-white rounded-3xl border border-gray-200 shadow-sm p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
            <h3 class="text-sm font-bold text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-gray-500"></i>
                <span>Últimos Registros de Envio (Log de Auditoria)</span>
            </h3>
            <span class="text-[11px] text-gray-400 font-google font-mono">logs/notificacoes_email.log</span>
        </div>

        <?php if (empty($historicoLogs)): ?>
            <p class="text-xs text-gray-400 py-4 text-center font-google">Nenhum envio registrado no log ainda.</p>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($historicoLogs as $logItem): 
                    $ehErro = str_contains($logItem, 'ERRO') || str_contains($logItem, 'BadCredentials');
                    $ehSucesso = str_contains($logItem, 'SUCESSO') || str_contains($logItem, 'ENVIADO');
                ?>
                    <div class="p-3 rounded-xl border text-xs font-mono leading-relaxed <?= $ehErro ? 'bg-red-50/60 border-red-200 text-red-900' : ($ehSucesso ? 'bg-emerald-50/60 border-emerald-200 text-emerald-900' : 'bg-gray-50 border-gray-200 text-gray-700') ?>">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid <?= $ehErro ? 'fa-circle-xmark text-red-600' : ($ehSucesso ? 'fa-circle-check text-emerald-600' : 'fa-circle-info text-blue-500') ?> text-xs flex-shrink-0"></i>
                            <span class="break-all"><?= htmlspecialchars($logItem) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function toggleVisibilidadeSenha() {
    const input = document.getElementById('input-senha-smtp');
    const icone = document.getElementById('icone-olho');
    if (input.type === 'password') {
        input.type = 'text';
        icone.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icone.className = 'fa-solid fa-eye';
    }
}
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
