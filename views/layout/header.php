<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/models/NotificacaoService.php';
require_once dirname(__DIR__, 2) . '/models/Docente.php';
$usuarioAtual = $_SESSION['usuario'] ?? null;

// Sincronização em tempo real do papel/tipo (ADMIN / PROFESSOR / ALUNO) diretamente do banco
if ($usuarioAtual && !empty($usuarioAtual['id'])) {
    try {
        $dbPerm = Database::getConnection();
        $stmtPerm = $dbPerm->prepare("SELECT tipo FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtPerm->execute([(int)$usuarioAtual['id']]);
        $tipoReal = $stmtPerm->fetchColumn();
        if ($tipoReal && $tipoReal !== ($usuarioAtual['tipo'] ?? '')) {
            $usuarioAtual['tipo'] = $tipoReal;
            $_SESSION['usuario']['tipo'] = $tipoReal;
        }

        // Se o usuário estiver como ALUNO, consulta automaticamente o SIGAA para verificar se possui turmas no período atual.
        // Se tiver turmas como docente, a tag vira PROFESSOR automaticamente, concedendo todas as permissões de docente!
        if (($usuarioAtual['tipo'] ?? '') === 'ALUNO') {
            $agora = time();
            $ultimaChecagem = $_SESSION['sigaa_docente_checado_em'] ?? 0;
            if (($agora - $ultimaChecagem) > 300) {
                $_SESSION['sigaa_docente_checado_em'] = $agora;
                require_once dirname(__DIR__, 2) . '/models/SigaaIntegracao.php';
                if (SigaaIntegracao::promoverDocenteSeTiverTurmasVigentes($usuarioAtual)) {
                    $usuarioAtual['tipo'] = 'PROFESSOR';
                    $_SESSION['usuario']['tipo'] = 'PROFESSOR';
                }
            }
        }
    } catch (\Throwable $e) {}
}

// Permissão dinâmica para criação de turmas (Docentes/Admin ou Liberação Geral)
$podeCriarTurma = Docente::podeCriarTurmas($usuarioAtual);
$isAbaArquivadas = (($_GET['aba'] ?? '') === 'arquivadas');

// Sincronização e resolução local do avatar do usuário autenticado
if ($usuarioAtual && !empty($usuarioAtual['id'])) {
    $userId = (int)$usuarioAtual['id'];
    $usuarioAtual['avatar'] = BASE_URL . '/avatar.php?uid=' . $userId;
    $_SESSION['usuario']['avatar'] = $usuarioAtual['avatar'];
}

// Execução automática em background da verificação de prazos (1 dia antes) sem travar navegação
NotificacaoService::executarRotinaAutomaticaSeNecessario();

// Contagem rápida de pendências para todos os usuários (como aluno matriculado) e para docentes (para corrigir)
if ($usuarioAtual) {
    require_once dirname(__DIR__, 2) . '/models/AtividadeEntrega.php';
    if (!isset($totalTarefasPendentes)) {
        try {
            $totalTarefasPendentes = AtividadeEntrega::contarTarefasPendentesAluno((int)$usuarioAtual['id']);
        } catch (Exception $e) {
            $totalTarefasPendentes = 0;
        }
    }
    $temPermissaoCorrecao = in_array($usuarioAtual['tipo'] ?? '', ['PROFESSOR', 'ADMIN']) || (isset($usuarioAtual['id']) && Turma::isDocenteDeAlgumaTurma((int)$usuarioAtual['id']));
    if ($temPermissaoCorrecao && !isset($totalTarefasPendentesDocente)) {
        try {
            $totalTarefasPendentesDocente = AtividadeEntrega::contarTarefasPendentesDocente((int)$usuarioAtual['id'], $usuarioAtual['tipo']);
        } catch (Exception $e) {
            $totalTarefasPendentesDocente = 0;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="referrer" content="no-referrer">
    <title><?= htmlspecialchars($tituloPagina ?? 'SulaClass') ?></title>
    
    <!-- Conexão Segura para Fotos de Contas Google -->
    <link rel="preconnect" href="https://lh3.googleusercontent.com">
    <link rel="dns-prefetch" href="https://lh3.googleusercontent.com">
    
    <!-- Configurações PWA (Instalação como Aplicativo no Android / iOS) -->
    <link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
    <meta name="theme-color" content="#26247B">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SulaClass">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/img/icon-192.png?v=18">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/icon-192.png?v=18">
    <meta name="application-name" content="SulaClass">
    <!-- Conexões Prévias Ultra-rápidas para Fontes e CDNs (Preconnect / DNS Prefetch) -->
    <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">

    <!-- Invalidação Automática de Caches Antigos & Atualização de Service Worker -->
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(regs) {
                regs.forEach(function(reg) {
                    reg.update();
                });
            });
        }
        if ('caches' in window) {
            caches.keys().then(function(keys) {
                keys.forEach(function(k) {
                    if (k !== 'sulaclass-pwa-v13') {
                        caches.delete(k);
                    }
                });
            });
        }
    </script>

    <!-- TailwindCSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        uemasul: {
                            DEFAULT: '#26247B',
                            blue: '#26247B',
                            'blue-dark': '#1C1A5E',
                            'blue-light': '#3B38A6',
                            green: '#008245',
                            'green-dark': '#006636',
                            'green-light': '#059669',
                            gold: '#E5A812',
                            'gold-dark': '#C9900E',
                            'gold-light': '#F5B92B',
                            red: '#C43426',
                            'red-dark': '#A3281D',
                            'red-light': '#E0483A',
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            500: '#008245',
                            600: '#00703c',
                            700: '#006636',
                            800: '#00522c',
                            900: '#003d21',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap">
    <style>
        :root {
            --uemasul-blue: #26247B;
            --uemasul-green: #008245;
            --uemasul-gold: #E5A812;
            --uemasul-red: #C43426;
        }
        body {
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #ffffff;
            color: #3c4043;
        }
        h1, h2, h3, h4, .font-google {
            font-family: 'Google Sans', 'Roboto', sans-serif;
        }

        /* Rolagem suave nativa em todo o documento */
        html {
            scroll-behavior: smooth;
        }

        /* Otimizações Responsivas e Mobile Touch */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }
        button, a, input, select, textarea {
            touch-action: manipulation;
        }
        * {
            -webkit-tap-highlight-color: transparent;
        }

        /* Animações e Transições Suaves Globais */
        @keyframes fadeInUpSmooth {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.97) translateY(4px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @keyframes modalBackdropFade {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .anim-fade-in {
            animation: fadeInUpSmooth 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .anim-scale-in {
            animation: fadeInScale 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Transição Suave nos Modais */
        .fixed.inset-0.z-50[style*="display: flex"] {
            animation: modalBackdropFade 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .fixed.inset-0.z-50[style*="display: flex"] > div {
            animation: fadeInScale 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Transição Suave em Menus e Dropdowns */
        div[id^="menu-"][style*="display: block"],
        div[id^="dropdown-"]:not(.hidden) {
            animation: fadeInScale 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Transições em Botões e Interações de Toque */
        button, a[role="button"], .btn-touch {
            transition: background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, transform 0.14s ease;
        }
        button:active, a[role="button"]:active, .btn-touch:active {
            transform: scale(0.97);
        }

        /* Transições Suaves em Cartões */
        .post-card, .card-hover-smooth {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.2s ease;
        }
        .post-card:hover, .card-hover-smooth:hover {
            box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.07);
        }

        /* Efeitos de Shimmer e Loader Bonitinho */
        @keyframes shimmerGradient {
            0% { background-position: 100% 0; }
            100% { background-position: -100% 0; }
        }
        .anim-shimmer {
            background-size: 200% 100%;
            animation: shimmerGradient 1.5s infinite linear;
        }

        @keyframes reverseSpin {
            from { transform: rotate(360deg); }
            to { transform: rotate(0deg); }
        }
        .animate-spin-reverse {
            animation: reverseSpin 1.6s linear infinite;
        }

        @keyframes pageSlideFade {
            0% { opacity: 0; transform: translateY(5px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        main {
            animation: pageSlideFade 0.16s cubic-bezier(0.16, 1, 0.3, 1);
        }
    </style>
    <script>
        // Sistema Universal de Toast e Cópia para a Área de Transferência (100% Mobile & Desktop)
        window.mostrarToastSucesso = function(msg) {
            let t = document.getElementById('toast-comentarios-notif');
            if (!t) {
                t = document.createElement('div');
                t.id = 'toast-comentarios-notif';
                t.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[999999] flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-gray-900/95 text-white text-xs shadow-2xl font-google transition-all duration-300 transform -translate-y-16 opacity-0 pointer-events-none max-w-sm w-[90%] sm:w-auto text-center justify-center';
                document.body.appendChild(t);
            }
            t.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-400 text-sm flex-shrink-0"></i><span class="truncate">${msg}</span>`;
            t.classList.remove('-translate-y-16', 'opacity-0', 'pointer-events-none');
            clearTimeout(window.__toastTimer);
            window.__toastTimer = setTimeout(() => {
                t.classList.add('-translate-y-16', 'opacity-0', 'pointer-events-none');
            }, 3500);
        };

        window.copiarTextoGlobal = function(texto, mensagemSucesso) {
            mensagemSucesso = mensagemSucesso || 'Copiado para a área de transferência!';
            
            function sucesso() {
                window.mostrarToastSucesso(mensagemSucesso);
            }

            // 1. Tentar Clipboard API nativa se disponível e em contexto seguro
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(texto).then(sucesso).catch(() => {
                    executarCopiaFallback(texto, sucesso);
                });
            } else {
                executarCopiaFallback(texto, sucesso);
            }
        };

        function executarCopiaFallback(texto, callback) {
            try {
                const textArea = document.createElement("textarea");
                textArea.value = texto;
                textArea.style.position = "fixed";
                textArea.style.left = "-9999px";
                textArea.style.top = "0";
                textArea.style.opacity = "0";
                textArea.setAttribute("readonly", "");
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                textArea.setSelectionRange(0, 99999);
                const copiado = document.execCommand('copy');
                document.body.removeChild(textArea);
                if (copiado) {
                    callback();
                    return;
                }
            } catch (err) {}

            prompt('Copie o texto abaixo:', texto);
        }

        window.copiarLinkConvite = function(url) {
            window.copiarTextoGlobal(url, 'Link de convite copiado!');
        };

        window.copiarCodigo = function(codigo) {
            window.copiarTextoGlobal(codigo, 'Código da turma copiado: ' + codigo);
        };
    </script>
    <style>
        #sulaclass-splash-app {
            position: fixed;
            inset: 0;
            z-index: 999999;
            background: #ffffff;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            transition: opacity 0.48s cubic-bezier(0.22, 1, 0.36, 1), transform 0.48s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        #sulaclass-splash-app.splash-hide {
            opacity: 0;
            transform: scale(1.06);
            pointer-events: none;
        }
        .sp-app-emblem {
            position: relative;
            width: 196px;
            height: 196px;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: spAppPop 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
        .sp-app-aura {
            position: absolute;
            inset: -14px;
            border-radius: 54px;
            background: radial-gradient(circle, rgba(38, 36, 123, 0.14) 0%, rgba(0, 130, 69, 0.06) 55%, transparent 75%);
            animation: spAppAura 1.8s ease-in-out infinite;
        }
        .sp-app-book {
            transform-origin: 256px 320px;
            animation: spAppBookOpen 0.85s cubic-bezier(0.34, 1.56, 0.64, 1) forwards, spAppBookBreathe 2.4s ease-in-out 0.85s infinite;
        }
        .sp-app-line {
            stroke-dasharray: 120;
            stroke-dashoffset: 120;
            animation: spAppDrawLine 0.7s ease-out 0.35s forwards;
        }
        .sp-app-cap {
            transform-origin: 256px 206px;
            animation: spAppCapDrop 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.08s backwards, spAppCapFloat 2.2s ease-in-out 0.88s infinite;
        }
        .sp-app-tassel {
            transform-origin: 256px 206px;
            animation: spAppTasselSwing 1.8s ease-in-out 0.15s infinite;
        }
        .sp-app-star1 {
            transform-origin: 360px 160px;
            animation: spAppStar 1.6s ease-in-out 0.25s infinite;
        }
        .sp-app-star2 {
            transform-origin: 158px 172px;
            animation: spAppStar 1.9s ease-in-out 0.55s infinite;
        }
        @keyframes spAppPop {
            0% { opacity: 0; transform: scale(0.78); }
            100% { opacity: 1; transform: scale(1); }
        }
        @keyframes spAppAura {
            0%, 100% { transform: scale(0.96); opacity: 0.65; }
            50% { transform: scale(1.08); opacity: 1; }
        }
        @keyframes spAppBookOpen {
            0% { opacity: 0; transform: translateY(22px) scaleX(0.35) scaleY(0.75); }
            70% { opacity: 1; transform: translateY(-3px) scaleX(1.05) scaleY(1.02); }
            100% { opacity: 1; transform: translateY(0) scaleX(1) scaleY(1); }
        }
        @keyframes spAppBookBreathe {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(3px) scale(1.025, 0.985); }
        }
        @keyframes spAppDrawLine {
            to { stroke-dashoffset: 0; }
        }
        @keyframes spAppCapDrop {
            0% { opacity: 0; transform: translateY(-42px) scale(0.75) rotate(-8deg); }
            65% { opacity: 1; transform: translateY(5px) scale(1.04) rotate(2deg); }
            100% { opacity: 1; transform: translateY(0) scale(1) rotate(0deg); }
        }
        @keyframes spAppCapFloat {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(-1.5deg); }
        }
        @keyframes spAppTasselSwing {
            0% { transform: rotate(-14deg); }
            35% { transform: rotate(12deg); }
            70% { transform: rotate(-7deg); }
            100% { transform: rotate(-14deg); }
        }
        @keyframes spAppStar {
            0%, 100% { transform: scale(0.65) rotate(0deg); opacity: 0.55; }
            50% { transform: scale(1.28) rotate(28deg); opacity: 1; }
        }

        /* =====================================================================
           EFEITO DE TINTA LÍQUIDA DESENHANDO O NOME SULACLASS
           ===================================================================== */
        .sula-brand-hero {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            user-select: none;
        }
        .sula-ink-brand-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .sula-ink-brand-svg {
            width: 280px;
            height: 58px;
            overflow: visible;
        }
        @media (min-width: 640px) {
            .sula-ink-brand-svg {
                width: 330px;
                height: 68px;
            }
        }
        .ink-text-stroke,
        .ink-text-fill {
            font-family: 'Google Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 46px;
            font-weight: 800;
            letter-spacing: -0.8px;
        }
        .ink-text-stroke {
            fill: transparent;
            stroke-width: 2.8;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-dasharray: 600;
            stroke-dashoffset: 600;
        }
        .ink-stroke-sula {
            stroke: #26247B;
        }
        .ink-stroke-class {
            stroke: #008245;
        }

        /* JATOS DE TINTA LÍQUIDA VINDOS DE FORA DA TELA */
        .ink-stream-jet {
            position: absolute;
            top: 50%;
            pointer-events: none;
            z-index: 30;
            will-change: transform, opacity;
        }
        .ink-jet-blue {
            left: 8px;
            margin-top: -16px;
            animation: flyInInkBlue 0.85s cubic-bezier(0.12, 0.85, 0.25, 1) forwards;
        }
        .ink-jet-green {
            right: 8px;
            margin-top: -16px;
            animation: flyInInkGreen 0.85s cubic-bezier(0.12, 0.85, 0.25, 1) 0.05s forwards;
        }

        @keyframes flyInInkBlue {
            0% {
                transform: translate3d(-105vw, -55px, 0) scale(1.8) rotate(-12deg);
                opacity: 0;
            }
            15% {
                opacity: 1;
            }
            58% {
                transform: translate3d(24px, 0, 0) scale(1.1) rotate(0deg);
                opacity: 1;
            }
            76% {
                transform: translate3d(65px, 0, 0) scale(0.85);
                opacity: 0.85;
            }
            100% {
                transform: translate3d(105px, 0, 0) scale(0.2);
                opacity: 0;
            }
        }
        @keyframes flyInInkGreen {
            0% {
                transform: translate3d(105vw, -55px, 0) scale(1.8) rotate(12deg);
                opacity: 0;
            }
            15% {
                opacity: 1;
            }
            58% {
                transform: translate3d(-24px, 0, 0) scale(1.1) rotate(0deg);
                opacity: 1;
            }
            76% {
                transform: translate3d(-65px, 0, 0) scale(0.85);
                opacity: 0.85;
            }
            100% {
                transform: translate3d(-105px, 0, 0) scale(0.2);
                opacity: 0;
            }
        }

        /* Respingos de Impacto */
        .ink-impact-splash-blue {
            position: absolute;
            left: 36px;
            top: 50%;
            margin-top: -16px;
            pointer-events: none;
            animation: splashBurst 0.65s ease-out 0.42s forwards;
            opacity: 0;
        }
        .ink-impact-splash-green {
            position: absolute;
            right: 36px;
            top: 50%;
            margin-top: -16px;
            pointer-events: none;
            animation: splashBurst 0.65s ease-out 0.47s forwards;
            opacity: 0;
        }
        @keyframes splashBurst {
            0% {
                transform: scale(0.2);
                opacity: 0;
            }
            40% {
                transform: scale(1.3);
                opacity: 1;
            }
            100% {
                transform: scale(1.6);
                opacity: 0;
            }
        }

        /* Animação para Splash (Executa suavemente e preenche com tinta e brilho) */
        .sula-ink-brand-splash .ink-text-stroke {
            animation: sulaSplashInkStroke 1.25s cubic-bezier(0.2, 0.8, 0.25, 1) 0.38s forwards;
        }
        .sula-ink-brand-splash .ink-mask-rect {
            animation: sulaSplashInkFill 1.25s cubic-bezier(0.2, 0.8, 0.25, 1) 0.45s forwards;
        }
        .sula-ink-brand-splash .ink-pen-drop {
            animation: sulaSplashInkDrop 1.25s cubic-bezier(0.2, 0.8, 0.25, 1) 0.38s forwards;
        }
        .sula-ink-brand-splash .ink-fill-layer {
            animation: sulaSplashInkGlow 1.4s ease-out 0.45s forwards;
        }

        @keyframes sulaSplashInkStroke {
            0% {
                stroke-dashoffset: 600;
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            65% {
                stroke-dashoffset: 0;
                opacity: 0.85;
            }
            100% {
                stroke-dashoffset: 0;
                opacity: 0.22;
            }
        }
        @keyframes sulaSplashInkFill {
            0% {
                width: 0px;
            }
            18% {
                width: 45px;
            }
            68% {
                width: 320px;
            }
            100% {
                width: 320px;
            }
        }
        @keyframes sulaSplashInkDrop {
            0% {
                cx: 35px;
                opacity: 0;
                transform: scale(0.3);
                fill: #26247B;
            }
            10% {
                opacity: 1;
                transform: scale(1.4);
            }
            34% {
                cx: 140px;
                fill: #26247B;
                transform: scale(1);
            }
            42% {
                fill: #008245;
            }
            70% {
                cx: 285px;
                opacity: 1;
                transform: scale(1.2);
            }
            85% {
                cx: 288px;
                opacity: 0;
                transform: scale(0.2);
            }
            100% {
                cx: 288px;
                opacity: 0;
            }
        }
        @keyframes sulaSplashInkGlow {
            0%, 50% {
                filter: drop-shadow(0 0 0 rgba(0, 130, 69, 0));
                transform: scale(1);
            }
            72% {
                filter: drop-shadow(0 3px 14px rgba(0, 130, 69, 0.35)) drop-shadow(0 3px 14px rgba(38, 36, 123, 0.3));
                transform: scale(1.02);
            }
            92%, 100% {
                filter: drop-shadow(0 1px 3px rgba(0, 0, 0, 0.08));
                transform: scale(1);
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-white pb-24 sm:pb-0 overflow-x-hidden">

    <!-- SPLASH SCREEN ANIMADA DE ENTRADA NO APP (Exibida ao abrir o app no celular/PWA) -->
    <div id="sulaclass-splash-app" onclick="encerrarSplashAppSulaClass()">
        <div class="h-1.5 w-full bg-gradient-to-r from-[#26247B] via-[#C43426] via-[#008245] to-[#E5A812] fixed top-0 left-0"></div>

        <div class="flex flex-col items-center justify-center relative z-10 px-4">
            <!-- Emblema Animado da Logo -->
            <div class="sp-app-emblem mb-4 sm:mb-5">
                <div class="sp-app-aura"></div>
                <svg viewBox="0 0 512 512" class="w-40 h-40 sm:w-44 sm:h-44 drop-shadow-xl relative z-10" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <radialGradient id="spAppBg" cx="50%" cy="32%" r="72%">
                            <stop offset="0%" stop-color="#2D3282"/>
                            <stop offset="55%" stop-color="#1E1C68"/>
                            <stop offset="100%" stop-color="#14124D"/>
                        </radialGradient>
                        <linearGradient id="spAppTop" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#26247B"/>
                            <stop offset="33%" stop-color="#008245"/>
                            <stop offset="66%" stop-color="#E5A812"/>
                            <stop offset="100%" stop-color="#C43426"/>
                        </linearGradient>
                        <linearGradient id="spAppBL" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#00D46A"/>
                            <stop offset="100%" stop-color="#009E4F"/>
                        </linearGradient>
                        <linearGradient id="spAppBR" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#00A855"/>
                            <stop offset="100%" stop-color="#006E37"/>
                        </linearGradient>
                        <linearGradient id="spAppCap" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FFFFFF"/>
                            <stop offset="60%" stop-color="#E6F4F1"/>
                            <stop offset="100%" stop-color="#DCE6F2"/>
                        </linearGradient>
                        <linearGradient id="spAppGold" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FFE066"/>
                            <stop offset="100%" stop-color="#E5A812"/>
                        </linearGradient>
                        <clipPath id="spAppClip">
                            <rect x="16" y="16" width="480" height="480" rx="118" ry="118"/>
                        </clipPath>
                    </defs>
                    <g clip-path="url(#spAppClip)">
                        <rect x="16" y="16" width="480" height="480" fill="url(#spAppBg)"/>
                        <rect x="16" y="16" width="480" height="10" fill="url(#spAppTop)"/>
                    </g>
                    <g class="sp-app-book">
                        <path d="M256 286 C220 264 166 266 132 280 L132 346 C168 332 220 332 256 352 C292 332 344 332 380 346 L380 280 C346 266 292 264 256 286 Z" fill="#090829" opacity="0.35" transform="translate(0, 8)"/>
                        <path d="M256 282 C220 260 166 262 136 276 C131 278 128 283 128 289 L128 338 C128 344 134 348 140 346 C172 333 220 334 256 352 Z" fill="url(#spAppBL)"/>
                        <path d="M256 282 C292 260 346 262 376 276 C381 278 384 283 384 289 L384 338 C384 344 378 348 372 346 C340 333 292 334 256 352 Z" fill="url(#spAppBR)"/>
                        <path class="sp-app-line" d="M158 294 C186 285 218 288 242 301" stroke="#99F6CA" stroke-width="5" stroke-linecap="round" opacity="0.75"/>
                        <path class="sp-app-line" d="M158 313 C186 304 218 307 242 320" stroke="#99F6CA" stroke-width="5" stroke-linecap="round" opacity="0.65"/>
                        <path class="sp-app-line" d="M354 294 C326 285 294 288 270 301" stroke="#6EE7B7" stroke-width="5" stroke-linecap="round" opacity="0.55"/>
                        <path class="sp-app-line" d="M354 313 C326 304 294 307 270 320" stroke="#6EE7B7" stroke-width="5" stroke-linecap="round" opacity="0.45"/>
                        <line x1="256" y1="281" x2="256" y2="352" stroke="#6EE7B7" stroke-width="4" stroke-linecap="round"/>
                    </g>
                    <g class="sp-app-cap">
                        <path d="M204 228 C204 252 226 264 256 264 C286 264 308 252 308 228 L308 214 L204 214 Z" fill="#94A3B8"/>
                        <path d="M256 158 L380 210 L256 258 L132 210 Z" fill="url(#spAppCap)"/>
                        <path d="M256 210 L380 210 L256 258 L132 210 Z" fill="#CBD5E1" opacity="0.35"/>
                        <ellipse cx="256" cy="208" rx="8" ry="5" fill="url(#spAppGold)"/>
                        <g class="sp-app-tassel">
                            <path d="M256 208 C286 213 324 224 341 246" stroke="url(#spAppGold)" stroke-width="6.5" stroke-linecap="round" fill="none"/>
                            <path d="M336 248 L346 248 L350 288 L332 288 Z" fill="url(#spAppGold)"/>
                            <circle cx="341" cy="246" r="6" fill="#C43426"/>
                        </g>
                    </g>
                    <g class="sp-app-star1">
                        <path d="M360 146 L363.2 156.8 L374 160 L363.2 163.2 L360 174 L356.8 163.2 L346 160 L356.8 156.8 Z" fill="url(#spAppGold)"/>
                    </g>
                    <g class="sp-app-star2">
                        <path d="M158 162 L160.2 169.8 L168 172 L160.2 174.2 L158 182 L155.8 174.2 L148 172 L155.8 169.8 Z" fill="#6EE7B7" opacity="0.85"/>
                    </g>
                </svg>
            </div>

            <!-- SulaClass Grande Desenhando com Tintas Líquidas Vindas de Fora da Tela -->
            <div class="sula-brand-hero flex flex-col items-center relative">
                <div class="sula-ink-brand-wrap sula-ink-brand-splash">
                    
                    <!-- Jato de Tinta Líquida Azul (Disparado de fora da tela na esquerda) -->
                    <div class="ink-stream-jet ink-jet-blue">
                        <svg width="150" height="46" viewBox="0 0 150 46" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="jetGradBlueHeader" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#3B38A6" stop-opacity="0"/>
                                    <stop offset="35%" stop-color="#3B38A6" stop-opacity="0.85"/>
                                    <stop offset="100%" stop-color="#26247B"/>
                                </linearGradient>
                            </defs>
                            <path d="M0 23 C40 16 80 14 130 20 C138 21 146 19 148 23 C146 27 138 25 130 26 C80 32 40 30 0 23 Z" fill="url(#jetGradBlueHeader)"/>
                            <circle cx="138" cy="23" r="8" fill="#26247B"/>
                            <circle cx="112" cy="18" r="3.8" fill="#3B38A6"/>
                            <circle cx="78" cy="27" r="2.8" fill="#3B38A6" opacity="0.85"/>
                            <circle cx="44" cy="21" r="2" fill="#3B38A6" opacity="0.6"/>
                        </svg>
                    </div>

                    <!-- Jato de Tinta Líquida Verde (Disparado de fora da tela na direita) -->
                    <div class="ink-stream-jet ink-jet-green">
                        <svg width="150" height="46" viewBox="0 0 150 46" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="jetGradGreenHeader" x1="100%" y1="0%" x2="0%" y2="0%">
                                    <stop offset="0%" stop-color="#00C868" stop-opacity="0"/>
                                    <stop offset="35%" stop-color="#00C868" stop-opacity="0.85"/>
                                    <stop offset="100%" stop-color="#008245"/>
                                </linearGradient>
                            </defs>
                            <path d="M150 23 C110 16 70 14 20 20 C12 21 4 19 2 23 C4 27 12 25 20 26 C70 32 110 30 150 23 Z" fill="url(#jetGradGreenHeader)"/>
                            <circle cx="12" cy="23" r="8" fill="#008245"/>
                            <circle cx="38" cy="18" r="3.8" fill="#00C868"/>
                            <circle cx="72" cy="27" r="2.8" fill="#00C868" opacity="0.85"/>
                            <circle cx="106" cy="21" r="2" fill="#00C868" opacity="0.6"/>
                        </svg>
                    </div>

                    <!-- Impactos / Respingos da Tinta Fluida ao Colidir -->
                    <div class="ink-impact-splash-blue">
                        <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                            <circle cx="24" cy="24" r="16" stroke="#26247B" stroke-width="2.5" opacity="0.7"/>
                            <circle cx="12" cy="14" r="3.5" fill="#26247B"/>
                            <circle cx="35" cy="12" r="3" fill="#3B38A6"/>
                            <circle cx="36" cy="34" r="3.8" fill="#26247B"/>
                            <circle cx="14" cy="32" r="2.4" fill="#3B38A6"/>
                        </svg>
                    </div>
                    <div class="ink-impact-splash-green">
                        <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                            <circle cx="24" cy="24" r="16" stroke="#008245" stroke-width="2.5" opacity="0.7"/>
                            <circle cx="36" cy="14" r="3.5" fill="#008245"/>
                            <circle cx="13" cy="12" r="3" fill="#00C868"/>
                            <circle cx="12" cy="34" r="3.8" fill="#008245"/>
                            <circle cx="34" cy="32" r="2.4" fill="#00C868"/>
                        </svg>
                    </div>

                    <!-- SVG da Marca SulaClass Grande -->
                    <svg viewBox="0 0 320 64" class="sula-ink-brand-svg" xmlns="http://www.w3.org/2000/svg" aria-label="SulaClass">
                        <defs>
                            <linearGradient id="inkGradBlueHeader" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#3B38A6"/>
                                <stop offset="100%" stop-color="#26247B"/>
                            </linearGradient>
                            <linearGradient id="inkGradGreenHeader" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#00C868"/>
                                <stop offset="100%" stop-color="#008245"/>
                            </linearGradient>
                            <clipPath id="inkRevealClipHeader">
                                <rect class="ink-mask-rect" x="0" y="0" width="0" height="64"/>
                            </clipPath>
                        </defs>

                        <!-- Traço Caligráfico Desenhando -->
                        <g class="ink-stroke-layer">
                            <text x="160" y="46" text-anchor="middle" class="ink-text-stroke">
                                <tspan class="ink-stroke-sula">Sula</tspan><tspan class="ink-stroke-class">Class</tspan>
                            </text>
                        </g>

                        <!-- Preenchimento de Tinta Fluida Encorpando -->
                        <g class="ink-fill-layer" clip-path="url(#inkRevealClipHeader)">
                            <text x="160" y="46" text-anchor="middle" class="ink-text-fill">
                                <tspan fill="url(#inkGradBlueHeader)">Sula</tspan><tspan fill="url(#inkGradGreenHeader)">Class</tspan>
                            </text>
                        </g>

                        <!-- Gota de Tinta Guiando o Traço -->
                        <circle class="ink-pen-drop" r="3.5" cx="35" cy="44"/>
                    </svg>
                </div>

                <!-- Subtítulo sem UEMASUL -->
                <span class="text-xs sm:text-sm text-gray-400 font-google tracking-widest uppercase mt-2 font-medium opacity-90">
                    Ambiente Virtual de Aprendizagem
                </span>
            </div>
        </div>
    </div>
    <script>
        (function() {
            var sp = document.getElementById('sulaclass-splash-app');
            if (!sp) return;
            var jaMostrou = false;
            try { jaMostrou = sessionStorage.getItem('sulaclass_splash_shown') === '1'; } catch (e) {}
            if (!jaMostrou) {
                sp.style.display = 'flex';
                try { sessionStorage.setItem('sulaclass_splash_shown', '1'); } catch (e) {}
                setTimeout(function() { window.encerrarSplashAppSulaClass(); }, 1500);
            }
            window.encerrarSplashAppSulaClass = function() {
                if (!sp || sp.dataset.closing === '1') return;
                sp.dataset.closing = '1';
                sp.classList.add('splash-hide');
                setTimeout(function() {
                    if (sp && sp.parentNode) sp.parentNode.removeChild(sp);
                }, 500);
            };
        })();
    </script>

    <!-- FAIXA INSTITUCIONAL 4 CORES DO BRASÃO UEMASUL (AZUL, VERMELHO, VERDE, OURO) -->
    <div class="h-1 w-full bg-gradient-to-r from-[#26247B] via-[#C43426] via-[#008245] to-[#E5A812] sticky top-0 z-50"></div>

    <!-- BARRA SUPERIOR SULACLASS -->
    <header class="bg-white/95 backdrop-blur-md border-b border-gray-200/80 sticky top-1 z-50 h-16 shadow-xs">
        <div class="h-full px-4 sm:px-6 flex items-center justify-between">
            
            <!-- Esquerda: Menu Hambúrguer (Desktop) + Logotipo SulaClass -->
            <div class="flex items-center space-x-2 sm:space-x-3.5">
                <button type="button" onclick="toggleSidebar()" class="w-10 h-10 rounded-full hidden sm:flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors" title="Menu principal">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>

                <a href="<?= BASE_URL ?>/index.php" class="flex items-center space-x-2 sm:space-x-2.5 group">
                    <img src="<?= BASE_URL ?>/assets/img/logo.svg" class="w-8 h-8 sm:w-9 sm:h-9 object-contain group-hover:scale-105 transition-transform" alt="SulaClass">
                    <div class="flex items-baseline space-x-1">
                        <span class="text-xl font-bold tracking-tight text-[#26247B] font-google">Sula<span class="text-[#008245]">Class</span></span>
                    </div>
                </a>
            </div>

            <!-- Direita: Botão "+" (Participar / Criar Turma) + Gestão Docentes + Google Apps + Perfil -->
            <div class="flex items-center space-x-1.5 sm:space-x-2.5">
                
                <?php if ($usuarioAtual): ?>
                    <!-- Botão "+" (Participar / Criar Turma) -->
                    <div class="relative">
                        <button type="button" onclick="toggleMenuCriar(event)" class="w-10 h-10 rounded-full flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors" title="Criar ou participar de uma turma">
                            <i class="fa-solid fa-plus text-lg"></i>
                        </button>

                        <div id="menu-criar-participar" class="fixed inset-x-4 top-[70px] max-w-xs mx-auto sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-56 sm:mx-0 bg-white rounded-2xl shadow-2xl border border-gray-200 py-1.5 z-50 pointer-events-auto text-left font-google text-xs text-gray-700" style="display: none;" onclick="event.stopPropagation()">
                            <!-- Opção 1: Participar da turma (Para todos: Alunos, Professores, Admins) -->
                            <button type="button" onclick="fecharTodosMenusHeader(); abrirModalParticiparTurma();" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2.5 hover:bg-gray-50 transition-colors">
                                <i class="fa-solid fa-arrow-right-to-bracket text-emerald-700 text-sm w-4 text-center"></i>
                                <span>Participar da turma</span>
                            </button>

                            <?php if ($podeCriarTurma): ?>
                                <!-- Opção 2: Criar turma (Professores, Admin ou Geral) -->
                                <a href="<?= BASE_URL ?>/criar_turma.php" class="flex items-center gap-2.5 px-3.5 py-2.5 hover:bg-gray-50 transition-colors">
                                    <i class="fa-solid fa-chalkboard-user text-emerald-700 text-sm w-4 text-center"></i>
                                    <span>Criar turma</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($usuarioAtual['tipo'] === 'ADMIN'): ?>
                        <a href="<?= BASE_URL ?>/gerenciar_docentes.php" title="Gestão de Docentes e Importação CSV (Administrador)" class="w-10 h-10 rounded-full hidden sm:flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors">
                            <i class="fa-solid fa-users-gear text-base"></i>
                        </a>
                        <a href="<?= BASE_URL ?>/configuracoes_email.php" title="Configurações de E-mail SMTP (Administrador)" class="w-10 h-10 rounded-full hidden sm:flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors">
                            <i class="fa-solid fa-envelope-open-text text-base"></i>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Ícone Apps (Ferramentas RNP e Acadêmicas) -->
                <div class="relative">
                    <button type="button" onclick="toggleMenuApps(event)" class="w-10 h-10 rounded-full flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors" title="Ferramentas e Serviços Institucionais">
                        <i class="fa-solid fa-grip text-lg"></i>
                    </button>

                    <!-- Dropdown Ferramentas Institucionais (Responsivo: centralizado no mobile e alinhado no desktop) -->
                    <div id="menu-apps" class="fixed inset-x-3 top-[70px] max-w-sm mx-auto sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80 sm:mx-0 bg-white rounded-2xl shadow-2xl border border-gray-200 p-4 z-50 pointer-events-auto text-left" style="display: none;" onclick="event.stopPropagation()">
                        <div class="px-1 pb-2.5 mb-2.5 border-b border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider font-google">Ferramentas & Serviços</span>
                                <span class="text-[10px] text-[#26247B] font-semibold font-google bg-[#26247B]/10 border border-[#26247B]/20 px-2 py-0.5 rounded-full">UEMASUL & RNP</span>
                            </div>
                            <button type="button" onclick="fecharTodosMenusHeader()" class="sm:hidden text-gray-400 hover:text-gray-600 p-1 -mr-1 text-sm" title="Fechar">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 text-center">
                            
                            <!-- 1. ConferênciaWeb RNP -->
                            <a href="https://conferenciaweb.rnp.br" target="_blank" class="p-2.5 rounded-xl hover:bg-gray-50 flex flex-col items-center gap-1.5 text-xs text-gray-700 transition-all group">
                                <div class="w-11 h-11 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center text-lg group-hover:scale-105 transition-transform shadow-sm">
                                    <i class="fa-solid fa-video"></i>
                                </div>
                                <span class="font-google font-medium text-[11px] leading-tight text-gray-800">Conferência Web</span>
                            </a>

                            <!-- 2. FileSender RNP -->
                            <a href="https://filesender.rnp.br" target="_blank" class="p-2.5 rounded-xl hover:bg-gray-50 flex flex-col items-center gap-1.5 text-xs text-gray-700 transition-all group">
                                <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg group-hover:scale-105 transition-transform shadow-sm">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <span class="font-google font-medium text-[11px] leading-tight text-gray-800">FileSender</span>
                            </a>

                            <!-- 3. Eduplay RNP -->
                            <a href="https://eduplay.rnp.br" target="_blank" class="p-2.5 rounded-xl hover:bg-gray-50 flex flex-col items-center gap-1.5 text-xs text-gray-700 transition-all group">
                                <div class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-700 flex items-center justify-center text-lg group-hover:scale-105 transition-transform shadow-sm">
                                    <i class="fa-solid fa-circle-play"></i>
                                </div>
                                <span class="font-google font-medium text-[11px] leading-tight text-gray-800">Eduplay</span>
                            </a>

                            <!-- 4. Portal de Periódicos CAPES -->
                            <a href="https://www.periodicos.capes.gov.br" target="_blank" class="p-2.5 rounded-xl hover:bg-gray-50 flex flex-col items-center gap-1.5 text-xs text-gray-700 transition-all group">
                                <div class="w-11 h-11 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-lg group-hover:scale-105 transition-transform shadow-sm">
                                    <i class="fa-solid fa-book-bookmark"></i>
                                </div>
                                <span class="font-google font-medium text-[11px] leading-tight text-gray-800">Periódicos CAPES</span>
                            </a>

                            <!-- 5. SulaClass -->
                            <a href="<?= BASE_URL ?>/index.php" class="p-2.5 rounded-xl hover:bg-gray-50 flex flex-col items-center gap-1.5 text-xs text-gray-700 transition-all group">
                                <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-lg group-hover:scale-105 transition-transform shadow-sm">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </div>
                                <span class="font-google font-medium text-[11px] leading-tight text-gray-800">SulaClass</span>
                            </a>

                            <!-- 6. SIGAA UEMASUL -->
                            <a href="https://sigaa.uemasul.edu.br/sigaa/" target="_blank" class="p-2.5 rounded-xl hover:bg-[#26247B]/5 flex flex-col items-center gap-1.5 text-xs text-gray-700 transition-all group">
                                <div class="w-11 h-11 rounded-2xl bg-[#26247B]/10 text-[#26247B] border border-[#26247B]/20 flex items-center justify-center text-lg group-hover:scale-105 transition-transform shadow-sm">
                                    <i class="fa-solid fa-building-columns"></i>
                                </div>
                                <span class="font-google font-bold text-[11px] leading-tight text-[#26247B]">SIGAA UEMASUL</span>
                            </a>

                        </div>
                    </div>
                </div>

                <?php if ($usuarioAtual): ?>
                    <!-- Avatar do Usuário com Menu de Perfil por CLIQUE -->
                    <div class="relative">
                        <button type="button" onclick="toggleMenuPerfil(event)" class="flex items-center p-1 rounded-full hover:ring-4 hover:ring-gray-100 transition-all focus:outline-none" title="Conta UEMASUL: <?= htmlspecialchars($usuarioAtual['nome'] ?? '') ?>">
                            <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                 alt="Foto do Perfil" 
                                 referrerpolicy="no-referrer"
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';"
                                 class="w-8 h-8 rounded-full border border-gray-200 object-cover">
                        </button>

                        <!-- Menu Dropdown de Perfil (Aberto por clique, nunca por hover) -->
                        <div id="menu-perfil" class="fixed inset-x-3 top-[70px] max-w-sm mx-auto sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-72 sm:mx-0 bg-white rounded-2xl shadow-2xl border border-gray-200 py-3 z-50 pointer-events-auto text-left" style="display: none;" onclick="event.stopPropagation()">
                            <div class="px-5 py-3 border-b border-gray-100 text-center relative">
                                <button type="button" onclick="fecharTodosMenusHeader()" class="sm:hidden absolute top-2 right-2 text-gray-400 hover:text-gray-600 p-1 text-sm" title="Fechar">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                                <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                     referrerpolicy="no-referrer"
                                     onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';"
                                     class="w-14 h-14 rounded-full mx-auto mb-2 border border-gray-200 object-cover">
                                <p class="font-bold text-gray-900 text-sm font-google"><?= htmlspecialchars($usuarioAtual['nome'] ?? 'Usuário') ?></p>
                                <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($usuarioAtual['email'] ?? '') ?></p>
                                <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 font-google">
                                    <?= htmlspecialchars($usuarioAtual['tipo'] ?? 'ALUNO') ?>
                                </span>
                            </div>

                            <!-- Links Rápidos -->
                            <!-- Links do Usuário -->
                            <div class="px-3 py-2 space-y-1">
                                <?php if ($usuarioAtual['tipo'] === 'ADMIN'): ?>
                                    <a href="<?= BASE_URL ?>/gerenciar_docentes.php" class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl text-gray-700 hover:bg-gray-50 transition-colors font-google font-medium">
                                        <i class="fa-solid fa-users-gear text-emerald-700 text-sm"></i>
                                        <span>Gestão de Usuários (CSV)</span>
                                    </a>
                                    <a href="<?= BASE_URL ?>/configuracoes_email.php" class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl text-gray-700 hover:bg-gray-50 transition-colors font-google font-medium">
                                        <i class="fa-solid fa-envelope-open-text text-purple-700 text-sm"></i>
                                        <span>Configurações de E-mail (SMTP)</span>
                                    </a>
                                <?php endif; ?>
                                <?php $isAbaArquivadas = (($_GET['aba'] ?? '') === 'arquivadas'); ?>
                                <a href="<?= BASE_URL ?>/index.php?aba=arquivadas" class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl transition-colors font-google <?= $isAbaArquivadas ? 'bg-amber-50 text-amber-900 font-bold border border-amber-200' : 'text-gray-700 hover:bg-gray-50' ?>">
                                    <i class="fa-solid fa-box-archive <?= $isAbaArquivadas ? 'text-amber-700' : 'text-amber-600' ?> text-xs"></i>
                                    <span>Turmas Arquivadas</span>
                                </a>
                                <button type="button" onclick="fecharTodosMenusHeader(); acionarInstalacaoPwa();" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl text-gray-700 hover:bg-emerald-50 hover:text-emerald-800 transition-colors font-google text-left">
                                    <i class="fa-solid fa-mobile-screen-button text-emerald-600 text-xs"></i>
                                    <span>Instalar App</span>
                                </button>
                                <a href="<?= BASE_URL ?>/login.php?trocar_conta=1" class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl text-gray-700 hover:bg-gray-50 transition-colors font-google">
                                    <i class="fa-solid fa-arrows-rotate text-gray-500 text-xs"></i>
                                    <span>Trocar de Conta</span>
                                </a>
                                <a href="<?= BASE_URL ?>/logout.php" class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl text-red-600 hover:bg-red-50 transition-colors font-google">
                                    <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                                    <span>Sair da conta</span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                        Fazer login
                    </a>
                <?php endif; ?>

            </div>

        </div>
    </header>

    <!-- BARRA DE NAVEGAÇÃO INFERIOR MÓVEL (ESPAÇOSA E OTIMIZADA PARA O TOQUE) -->
    <?php if ($usuarioAtual): ?>
        <?php
            $paginaAtual = basename($_SERVER['PHP_SELF'] ?? '');
            $isInicioAtivo = ($paginaAtual === 'index.php') && empty($_GET['aba']);
            $isParaFazerAtivo = ($paginaAtual === 'para_fazer.php');
            $isParaCorrigirAtivo = ($paginaAtual === 'para_corrigir.php');
            $isCriarTurmaAtivo = ($paginaAtual === 'criar_turma.php');
            $isAbaArquivadas = (($_GET['aba'] ?? '') === 'arquivadas');
            $podeCriarTurma = Docente::podeCriarTurmas($usuarioAtual);
            $temPermissaoCorrecao = (in_array($usuarioAtual['tipo'] ?? '', ['PROFESSOR', 'ADMIN']) || (isset($usuarioAtual['id']) && Turma::isDocenteDeAlgumaTurma((int)$usuarioAtual['id'])));
        ?>
        <nav id="barra-dock-inferior" class="sm:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-gray-200 py-2 px-2.5 flex items-center justify-around shadow-[0_-4px_25px_rgba(0,0,0,0.08)] font-google">
            
            <!-- 1. Turmas (Início) -->
            <a href="<?= BASE_URL ?>/index.php" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform">
                <div class="px-4 py-1.5 rounded-full transition-all duration-200 <?= $isInicioAtivo ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-400 group-hover:text-gray-600' ?>">
                    <i class="fa-solid fa-chalkboard-user text-base"></i>
                </div>
                <span class="text-[11px] mt-1 transition-colors <?= $isInicioAtivo ? 'font-bold text-[#26247B]' : 'font-medium text-gray-500' ?>">Turmas</span>
            </a>

            <!-- 2. Para Fazer (Atividades como Aluno - disponível para Discentes e Docentes) -->
            <a href="<?= BASE_URL ?>/para_fazer.php" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform relative">
                <div class="relative px-3.5 py-1.5 rounded-full transition-all duration-200 <?= $isParaFazerAtivo ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-400 group-hover:text-gray-600' ?>">
                    <i class="fa-solid fa-list-check text-base"></i>
                    <?php if (!empty($totalTarefasPendentes) && $totalTarefasPendentes > 0): ?>
                        <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-amber-500 text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                            <?= $totalTarefasPendentes > 9 ? '9+' : $totalTarefasPendentes ?>
                        </span>
                    <?php endif; ?>
                </div>
                <span class="text-[11px] mt-1 transition-colors <?= $isParaFazerAtivo ? 'font-bold text-[#26247B]' : 'font-medium text-gray-500' ?>">Para Fazer</span>
            </a>

            <?php if ($podeCriarTurma): ?>
                <!-- 3. Adicionar / Criar / Participar da Turma (Apenas Professores e Admin) -->
                <button type="button" onclick="abrirModalAcoesDocenteMobile()" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform" title="Adicionar ou criar turma">
                    <div class="px-4 py-1.5 rounded-full bg-emerald-700 text-white shadow-xs transition-all duration-200 group-hover:bg-emerald-800">
                        <i class="fa-solid fa-circle-plus text-lg"></i>
                    </div>
                    <span class="text-[11px] mt-1 font-bold text-emerald-800 transition-colors">Adicionar</span>
                </button>
            <?php else: ?>
                <!-- 3. Participar de Turma com Código -->
                <button type="button" onclick="abrirModalParticiparTurma()" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform" title="Adicionar turma com código">
                    <div class="px-4 py-1.5 rounded-full bg-emerald-700 text-white shadow-xs transition-all duration-200 group-hover:bg-emerald-800">
                        <i class="fa-solid fa-circle-plus text-lg"></i>
                    </div>
                    <span class="text-[11px] mt-1 font-bold text-emerald-800 transition-colors">Adicionar</span>
                </button>
            <?php endif; ?>

            <?php if ($temPermissaoCorrecao): ?>
                <!-- 4. Para Corrigir (Docente / Co-docente com Badge) -->
                <a href="<?= BASE_URL ?>/para_corrigir.php" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform relative">
                    <div class="relative px-3.5 py-1.5 rounded-full transition-all duration-200 <?= $isParaCorrigirAtivo ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-400 group-hover:text-gray-600' ?>">
                        <i class="fa-solid fa-clipboard-check text-base"></i>
                        <?php if (!empty($totalTarefasPendentesDocente) && $totalTarefasPendentesDocente > 0): ?>
                            <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-amber-500 text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                                <?= $totalTarefasPendentesDocente > 9 ? '9+' : $totalTarefasPendentesDocente ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <span class="text-[11px] mt-1 transition-colors <?= $isParaCorrigirAtivo ? 'font-bold text-[#26247B]' : 'font-medium text-gray-500' ?>">Corrigir</span>
                </a>
            <?php else: ?>
                <!-- 4. SIGAA UEMASUL -->
                <a href="https://sigaa.uemasul.edu.br/sigaa/" target="_blank" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform">
                    <div class="px-4 py-1.5 rounded-full text-gray-400 group-hover:text-[#26247B] transition-all">
                        <i class="fa-solid fa-building-columns text-base"></i>
                    </div>
                    <span class="text-[11px] mt-1 font-medium text-gray-500">SIGAA</span>
                </a>
            <?php endif; ?>

            <!-- 5. Menu Lateral Gaveta -->
            <button type="button" onclick="toggleSidebar()" class="flex flex-col items-center justify-center flex-1 py-1 group active:scale-95 transition-transform">
                <div class="px-4 py-1.5 rounded-full text-gray-400 group-hover:text-gray-700 transition-all">
                    <i class="fa-solid fa-bars text-base"></i>
                </div>
                <span class="text-[11px] mt-1 font-medium text-gray-500">Menu</span>
            </button>
        </nav>
    <?php endif; ?>

    <!-- DRAWER / MENU LATERAL -->
    <div id="drawer-overlay" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 transition-opacity" style="display: none;" onclick="toggleSidebar()"></div>
    <aside id="drawer-menu" class="fixed top-0 left-0 bottom-0 w-72 bg-white z-50 shadow-2xl transform -translate-x-full transition-transform duration-300 flex flex-col">
        <div class="h-16 px-5 border-b border-gray-100 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <button type="button" onclick="toggleSidebar()" class="w-10 h-10 -ml-2 rounded-full flex items-center justify-center text-gray-600 hover:bg-gray-100 transition-colors">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div class="flex items-center space-x-2">
                    <img src="<?= BASE_URL ?>/assets/img/logo.svg" class="w-6 h-6 object-contain" alt="SulaClass">
                    <span class="text-base font-bold text-[#26247B] font-google">Sula<span class="text-[#008245]">Class</span></span>
                </div>
            </div>
        </div>

        <nav class="flex-grow p-3 space-y-1 overflow-y-auto font-google text-sm">
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                <i class="fa-solid fa-house text-[#26247B] w-5 text-center"></i>
                <span>Início (Turmas)</span>
            </a>

            <!-- Central 'Para Fazer' (Minhas Atividades - disponível para Alunos, Professores e Admins) -->
            <?php if ($usuarioAtual): ?>
                <a href="<?= BASE_URL ?>/para_fazer.php" class="flex items-center justify-between px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <div class="flex items-center gap-4">
                        <i class="fa-solid fa-list-check text-emerald-700 w-5 text-center"></i>
                        <span>Para Fazer (Atividades)</span>
                    </div>
                    <?php if (!empty($totalTarefasPendentes) && $totalTarefasPendentes > 0): ?>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            <?= $totalTarefasPendentes ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php 
                $temPermissaoCorrecao = $usuarioAtual && (in_array($usuarioAtual['tipo'], ['PROFESSOR', 'ADMIN']) || Turma::isDocenteDeAlgumaTurma((int)$usuarioAtual['id']));
                $podeCriarTurma = Docente::podeCriarTurmas($usuarioAtual);
            ?>

            <?php if ($temPermissaoCorrecao): ?>
                <!-- Central 'Para Corrigir' (Painel do Professor / Co-Docente) -->
                <a href="<?= BASE_URL ?>/para_corrigir.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <i class="fa-solid fa-clipboard-check text-[#26247B] w-5 text-center"></i>
                    <span>Para Corrigir</span>
                </a>
            <?php endif; ?>

            <?php if ($podeCriarTurma): ?>
                <a href="<?= BASE_URL ?>/criar_turma.php" class="flex items-center gap-4 px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <i class="fa-solid fa-plus text-[#E5A812] w-5 text-center"></i>
                    <span>Criar nova turma</span>
                </a>
            <?php endif; ?>

            <!-- Opção Participar da Turma na Sidebar (Para Alunos e Professores) -->
            <button type="button" onclick="toggleSidebar(); abrirModalParticiparTurma();" class="w-full flex items-center gap-4 px-4 py-3 rounded-xl text-gray-700 hover:bg-gray-100 transition-colors font-medium text-left">
                <i class="fa-solid fa-arrow-right-to-bracket text-[#008245] w-5 text-center"></i>
                <span>Participar da turma</span>
            </button>

            <!-- Turmas Arquivadas e Aplicativo -->
            <div class="pt-2 mt-2 border-t border-gray-100 space-y-1">
                <a href="<?= BASE_URL ?>/index.php?aba=arquivadas" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm transition-colors font-medium <?= $isAbaArquivadas ? 'bg-amber-100 text-amber-900 font-bold border border-amber-300 shadow-2xs' : 'text-gray-700 hover:bg-amber-50 hover:text-amber-800' ?>">
                    <i class="fa-solid fa-box-archive <?= $isAbaArquivadas ? 'text-amber-700' : 'text-amber-600' ?> w-5 text-center text-base"></i>
                    <span>Turmas arquivadas</span>
                </a>
                <button type="button" onclick="toggleSidebar(); acionarInstalacaoPwa();" class="w-full flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-800 transition-colors font-medium text-left">
                    <i class="fa-solid fa-mobile-screen-button text-emerald-600 w-5 text-center text-base"></i>
                    <span>Instalar App</span>
                </button>
            </div>

            <?php if ($usuarioAtual && $usuarioAtual['tipo'] === 'ADMIN'): ?>
                <div class="pt-2 mt-2 border-t border-gray-100">
                    <p class="px-4 py-1.5 text-xs font-bold text-gray-400 uppercase tracking-wider font-google">Administração Geral</p>
                    <a href="<?= BASE_URL ?>/gerenciar_docentes.php" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                        <i class="fa-solid fa-users-gear text-[#26247B] w-5 text-center text-base"></i>
                        <span>Docentes e Usuários</span>
                    </a>
                    <a href="<?= BASE_URL ?>/configuracoes_email.php" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                        <i class="fa-solid fa-envelope-open-text text-purple-700 w-5 text-center text-base"></i>
                        <span>Configurações de E-mail</span>
                    </a>
                </div>
            <?php endif; ?>

            <!-- Seção Ferramentas RNP e Acadêmicas -->
            <div class="pt-2 mt-2 border-t border-gray-100">
                <p class="px-4 py-1.5 text-xs font-bold text-gray-400 uppercase tracking-wider font-google">Serviços Acadêmicos & RNP</p>
                <a href="https://sigaa.uemasul.edu.br/sigaa/" target="_blank" class="flex items-center justify-between px-4 py-2.5 rounded-xl text-sm text-[#26247B] hover:bg-[#26247B]/5 transition-colors font-semibold group">
                    <div class="flex items-center gap-4">
                        <i class="fa-solid fa-building-columns text-[#26247B] w-5 text-center text-base"></i>
                        <span>Portal SIGAA</span>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs text-[#26247B]"></i>
                </a>
                <a href="https://conferenciaweb.rnp.br" target="_blank" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <img src="<?= BASE_URL ?>/assets/img/conferenciaweb.png" class="w-5 h-5 object-contain" alt="ConferênciaWeb">
                    <span>ConferênciaWeb</span>
                </a>
                <a href="https://filesender.rnp.br" target="_blank" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <i class="fa-solid fa-cloud-arrow-up text-amber-600 w-5 text-center text-base"></i>
                    <span>FileSender</span>
                </a>
                <a href="https://eduplay.rnp.br" target="_blank" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <i class="fa-solid fa-circle-play text-rose-600 w-5 text-center text-base"></i>
                    <span>Eduplay</span>
                </a>
                <a href="https://www.periodicos.capes.gov.br" target="_blank" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-700 hover:bg-gray-100 transition-colors font-medium">
                    <i class="fa-solid fa-book-bookmark text-indigo-600 w-5 text-center text-base"></i>
                    <span>Periódicos CAPES</span>
                </a>
            </div>

            <div class="pt-4 mt-4 border-t border-gray-100">
                <a href="<?= BASE_URL ?>/login.php" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-gray-600 hover:bg-gray-50 transition-colors font-medium">
                    <i class="fa-solid fa-arrows-rotate text-gray-400 w-5 text-center text-base"></i>
                    <span>Trocar de Conta</span>
                </a>
                <a href="<?= BASE_URL ?>/logout.php" class="flex items-center gap-4 px-4 py-2.5 rounded-xl text-sm text-red-600 hover:bg-red-50 transition-colors font-medium">
                    <i class="fa-solid fa-arrow-right-from-bracket text-red-400 w-5 text-center text-base"></i>
                    <span>Sair</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- ========================================================================= -->
    <!-- MODAL: PARTICIPAR DA TURMA COM CÓDIGO                                     -->
    <!-- ========================================================================= -->
    <div id="modal-participar-turma" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-4" style="display: none;" onclick="if(event.target === this) fecharModalParticiparTurma()">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden flex flex-col" onclick="event.stopPropagation()">
            
            <!-- Cabeçalho do Modal -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center">
                        <i class="fa-solid fa-arrow-right-to-bracket text-sm"></i>
                    </div>
                    <h3 class="text-base font-medium text-gray-800 font-google">
                        Participar da turma
                    </h3>
                </div>
                <button type="button" onclick="fecharModalParticiparTurma()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form id="form-participar-turma" onsubmit="enviarParticiparTurma(event)" class="p-6 space-y-5">
                
                <!-- 1. Conta Atual do Usuário -->
                <div class="p-3.5 rounded-xl border border-gray-200 bg-gray-50/70">
                    <p class="text-[11px] font-medium text-gray-500 font-google mb-2">
                        Você está conectado no momento como:
                    </p>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                 referrerpolicy="no-referrer"
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';"
                                 class="w-10 h-10 rounded-full object-cover border border-white shadow-sm">
                            <div class="overflow-hidden">
                                <div class="text-xs font-semibold text-gray-800 font-google truncate">
                                    <?= htmlspecialchars($usuarioAtual['nome'] ?? 'Usuário') ?>
                                </div>
                                <div class="text-[11px] text-gray-500 truncate font-mono">
                                    <?= htmlspecialchars($usuarioAtual['email'] ?? '') ?>
                                </div>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>/login.php" class="px-3 py-1.5 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100/60 rounded-lg transition-colors font-google flex-shrink-0">
                            Alternar conta
                        </a>
                    </div>
                </div>

                <!-- 2. Campo do Código da Turma -->
                <div class="p-4 rounded-xl border border-gray-200 bg-white">
                    <label for="input-codigo-turma" class="block text-xs font-semibold text-gray-800 font-google mb-1">
                        Código da turma
                    </label>
                    <p class="text-xs text-gray-500 mb-3">
                        Peça o código da turma para seu professor e digite-o aqui.
                    </p>

                    <div class="relative">
                        <input type="text" 
                               id="input-codigo-turma" 
                               name="codigo" 
                               required 
                               autocomplete="off" 
                               placeholder="Ex: k7m2p9 ou 8x3n7p"
                               class="w-full px-3.5 py-3 text-sm font-mono uppercase tracking-wider rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all placeholder:text-gray-400 placeholder:font-sans placeholder:normal-case placeholder:tracking-normal"
                               oninput="validarCodigoParticipar(this.value)">
                        <div id="participar-loading" class="hidden absolute right-3 top-3.5 text-emerald-700">
                            <i class="fa-solid fa-spinner fa-spin text-sm"></i>
                        </div>
                    </div>

                    <!-- Mensagem de Erro Dinâmica -->
                    <div id="modal-participar-erro" class="hidden mt-2 p-2.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2 font-google">
                        <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                        <span id="modal-participar-erro-msg">Código inválido.</span>
                    </div>

                    <!-- Mensagem de Sucesso Dinâmica -->
                    <div id="modal-participar-sucesso" class="hidden mt-2 p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2 font-google">
                        <i class="fa-solid fa-circle-check flex-shrink-0"></i>
                        <span id="modal-participar-sucesso-msg">Turma localizada! Entrando...</span>
                    </div>
                </div>

                <!-- 3. Instruções e Dicas -->
                <div class="text-xs text-gray-500 space-y-1.5 px-1 font-google">
                    <p class="font-medium text-gray-700">Para entrar com um código da turma:</p>
                    <ul class="list-disc list-inside space-y-1 text-[11px] text-gray-500 pl-1">
                        <li>Use uma conta institucional da UEMASUL autorizada.</li>
                        <li>O código possui letras e números fornecidos pelo docente titular.</li>
                    </ul>
                </div>

                <!-- Rodapé com Botões -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" onclick="fecharModalParticiparTurma()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-colors font-google">
                        Cancelar
                    </button>
                    <button type="submit" id="btn-participar-submit" disabled class="px-6 py-2 bg-emerald-700 hover:bg-emerald-800 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-xs font-medium rounded-lg shadow-sm transition-all font-google flex items-center gap-2">
                        <span id="btn-participar-label">Participar</span>
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- MODAL INFERIOR MOBILE PARA CRIAÇÃO OU PARTICIPAÇÃO DE TURMA -->
    <?php if ($usuarioAtual && $podeCriarTurma): ?>
        <div id="modal-acoes-docente-mobile" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-end sm:items-center justify-center p-0 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalAcoesDocenteMobile()">
            <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-gray-200" onclick="event.stopPropagation()">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-3">
                    <h3 class="text-sm font-bold text-gray-900 font-google">Adicionar Turma</h3>
                    <button type="button" onclick="fecharModalAcoesDocenteMobile()" class="w-7 h-7 rounded-full flex items-center justify-center text-gray-400 hover:bg-gray-100">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <div class="space-y-2">
                    <a href="<?= BASE_URL ?>/criar_turma.php" class="w-full flex items-center gap-3 p-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 transition-colors font-google">
                        <span class="w-9 h-9 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-sm shadow-xs flex-shrink-0">
                            <i class="fa-solid fa-plus"></i>
                        </span>
                        <div class="text-left">
                            <p class="text-xs font-bold text-emerald-900">Criar nova turma</p>
                            <p class="text-[10px] text-emerald-700">Adicionar disciplina, sala e horários</p>
                        </div>
                    </a>
                    <button type="button" onclick="fecharModalAcoesDocenteMobile(); abrirModalParticiparTurma();" class="w-full flex items-center gap-3 p-3 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-800 transition-colors font-google">
                        <span class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-sm shadow-xs flex-shrink-0">
                            <i class="fa-solid fa-arrow-right-to-bracket"></i>
                        </span>
                        <div class="text-left">
                            <p class="text-xs font-bold text-gray-900">Participar de turma</p>
                            <p class="text-[10px] text-gray-500">Entrar com código como co-docente ou aluno</p>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- BACKDROP TRANSLÚCIDO COM DESFOQUE PARA MENUS NO MOBILE -->
    <div id="header-menus-backdrop" class="fixed inset-0 bg-black/40 backdrop-blur-md z-40 sm:hidden transition-all duration-200" style="display: none;" onclick="fecharTodosMenusHeader()"></div>

    <script>
    function abrirModalAcoesDocenteMobile() {
        fecharTodosMenusHeader();
        const m = document.getElementById('modal-acoes-docente-mobile');
        if (m) m.style.display = 'flex';
    }

    function fecharModalAcoesDocenteMobile() {
        const m = document.getElementById('modal-acoes-docente-mobile');
        if (m) m.style.display = 'none';
    }

    function fecharTodosMenusHeader() {
        const criar = document.getElementById('menu-criar-participar');
        const apps = document.getElementById('menu-apps');
        const perfil = document.getElementById('menu-perfil');
        const backdrop = document.getElementById('header-menus-backdrop');
        if (criar) criar.style.display = 'none';
        if (apps) apps.style.display = 'none';
        if (perfil) perfil.style.display = 'none';
        if (backdrop) backdrop.style.display = 'none';
    }

    function toggleMenuCriar(e) {
        if (e) {
            e.stopPropagation();
            e.preventDefault();
        }
        const m = document.getElementById('menu-criar-participar');
        const apps = document.getElementById('menu-apps');
        const perfil = document.getElementById('menu-perfil');
        const backdrop = document.getElementById('header-menus-backdrop');
        if (apps) apps.style.display = 'none';
        if (perfil) perfil.style.display = 'none';

        if (m) {
            const abrindo = (m.style.display === 'none' || m.style.display === '');
            m.style.display = abrindo ? 'block' : 'none';
            if (backdrop) backdrop.style.display = abrindo ? 'block' : 'none';
        }
    }

    function toggleMenuPerfil(e) {
        if (e) {
            e.stopPropagation();
            e.preventDefault();
        }
        const m = document.getElementById('menu-perfil');
        const apps = document.getElementById('menu-apps');
        const criar = document.getElementById('menu-criar-participar');
        const backdrop = document.getElementById('header-menus-backdrop');
        if (apps) apps.style.display = 'none';
        if (criar) criar.style.display = 'none';

        if (m) {
            const abrindo = (m.style.display === 'none' || m.style.display === '');
            m.style.display = abrindo ? 'block' : 'none';
            if (backdrop) backdrop.style.display = abrindo ? 'block' : 'none';
        }
    }

    function toggleMenuApps(e) {
        if (e) {
            e.stopPropagation();
            e.preventDefault();
        }
        const apps = document.getElementById('menu-apps');
        const m = document.getElementById('menu-perfil');
        const criar = document.getElementById('menu-criar-participar');
        const backdrop = document.getElementById('header-menus-backdrop');
        if (m) m.style.display = 'none';
        if (criar) criar.style.display = 'none';

        if (apps) {
            const abrindo = (apps.style.display === 'none' || apps.style.display === '');
            apps.style.display = abrindo ? 'block' : 'none';
            if (backdrop) backdrop.style.display = abrindo ? 'block' : 'none';
        }
    }

    function toggleSidebar() {
        const overlay = document.getElementById('drawer-overlay');
        const drawer = document.getElementById('drawer-menu');
        if (!drawer || !overlay) return;

        const estaAberto = !drawer.classList.contains('-translate-x-full');
        if (estaAberto) {
            drawer.classList.add('-translate-x-full');
            overlay.style.display = 'none';
        } else {
            drawer.classList.remove('-translate-x-full');
            overlay.style.display = 'block';
        }
    }

    function abrirModalParticiparTurma() {
        fecharTodosMenusHeader();
        const modal = document.getElementById('modal-participar-turma');
        const input = document.getElementById('input-codigo-turma');
        const erro = document.getElementById('modal-participar-erro');
        const sucesso = document.getElementById('modal-participar-sucesso');
        const btn = document.getElementById('btn-participar-submit');
        const label = document.getElementById('btn-participar-label');
        const spinner = document.getElementById('participar-loading');

        if (erro) erro.classList.add('hidden');
        if (sucesso) sucesso.classList.add('hidden');
        if (spinner) spinner.classList.add('hidden');
        if (label) label.textContent = 'Participar';
        if (btn) btn.setAttribute('disabled', 'disabled');

        if (input) {
            input.value = '';
        }
        if (modal) {
            modal.style.display = 'flex';
            setTimeout(() => input && input.focus(), 150);
        }
    }

    function fecharModalParticiparTurma() {
        const modal = document.getElementById('modal-participar-turma');
        if (modal) modal.style.display = 'none';
    }

    function validarCodigoParticipar(valor) {
        const btn = document.getElementById('btn-participar-submit');
        if (!btn) return;
        if (valor.trim().length >= 3) {
            btn.removeAttribute('disabled');
        } else {
            btn.setAttribute('disabled', 'disabled');
        }
    }

    async function enviarParticiparTurma(event) {
        event.preventDefault();
        const input = document.getElementById('input-codigo-turma');
        const btn = document.getElementById('btn-participar-submit');
        const label = document.getElementById('btn-participar-label');
        const spinner = document.getElementById('participar-loading');
        const erroBox = document.getElementById('modal-participar-erro');
        const erroMsg = document.getElementById('modal-participar-erro-msg');
        const sucBox = document.getElementById('modal-participar-sucesso');
        const sucMsg = document.getElementById('modal-participar-sucesso-msg');

        if (!input || !input.value.trim()) return;

        if (erroBox) erroBox.classList.add('hidden');
        if (sucBox) sucBox.classList.add('hidden');
        if (btn) btn.setAttribute('disabled', 'disabled');
        if (label) label.textContent = 'Verificando...';
        if (spinner) spinner.classList.remove('hidden');

        try {
            const formData = new FormData();
            formData.append('codigo', input.value.trim());
            formData.append('ajax', '1');

            const response = await fetch('<?= BASE_URL ?>/participar_turma.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const data = await response.json();

            if (data.sucesso) {
                if (sucBox && sucMsg) {
                    sucMsg.textContent = data.mensagem || 'Turma localizada! Entrando...';
                    sucBox.classList.remove('hidden');
                }
                if (label) label.textContent = 'Sucesso!';
                setTimeout(() => {
                    window.location.href = data.redirect_url;
                }, 500);
            } else {
                if (erroBox && erroMsg) {
                    erroMsg.textContent = data.mensagem || 'Código de turma não encontrado.';
                    erroBox.classList.remove('hidden');
                }
                if (btn) btn.removeAttribute('disabled');
                if (label) label.textContent = 'Participar';
                if (spinner) spinner.classList.add('hidden');
                input.focus();
            }
        } catch (err) {
            // Se falhar a requisição assíncrona, faz submissão tradicional
            const form = document.getElementById('form-participar-turma');
            form.action = '<?= BASE_URL ?>/participar_turma.php';
            form.method = 'POST';
            form.submit();
        }
    }

    // Fechar menus ao clicar fora
    document.addEventListener('click', function(e) {
        fecharTodosMenusHeader();
    });
    </script>

    <!-- Conteúdo Principal -->
    <main class="flex-grow <?= $usuarioAtual ? 'pb-16 sm:pb-0' : '' ?>">
