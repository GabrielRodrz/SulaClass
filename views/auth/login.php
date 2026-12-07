<?php
$tituloPagina = "Fazer login - SulaClass";
$isHttps = !empty($isHttps) ? $isHttps : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443));
$temClientIdConfigurado = !empty(GOOGLE_CLIENT_ID);
$mostrarAvisoConfig = (!empty($_GET['aviso_google']) && $_GET['aviso_google'] === 'config');
$permitirNovosExternos = false;
try {
    $permitirNovosExternos = Docente::isPermitidoNovosExternos();
} catch (\Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($tituloPagina) ?></title>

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

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Roboto:wght@400;500;700&display=swap');
        body {
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fafc;
            color: #3c4043;
        }
        h1, h2, h3, h4, .font-google {
            font-family: 'Google Sans', 'Roboto', sans-serif;
        }
        html, body {
            height: 100% !important;
            height: 100dvh !important;
            max-height: 100dvh !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden !important;
            overscroll-behavior: none !important;
            touch-action: pan-x pan-y;
            position: fixed !important;
            width: 100% !important;
            inset: 0 !important;
        }
        @media (max-height: 480px) {
            html, body {
                position: static !important;
                overflow-y: auto !important;
                max-height: none !important;
            }
        }

        /* =====================================================================
           SPLASH SCREEN ANIMADA DE ENTRADA (ELEMENTOS VIVOS DA LOGO SULACLASS)
           ===================================================================== */
        #sulaclass-splash-screen {
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            transition: opacity 0.48s cubic-bezier(0.22, 1, 0.36, 1), transform 0.48s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        #sulaclass-splash-screen.splash-hide {
            opacity: 0;
            transform: scale(1.06);
            pointer-events: none;
        }
        .splash-emblem-wrap {
            position: relative;
            width: 196px;
            height: 196px;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: splashBadgePop 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
        .splash-aura {
            position: absolute;
            inset: -14px;
            border-radius: 54px;
            background: radial-gradient(circle, rgba(38, 36, 123, 0.14) 0%, rgba(0, 130, 69, 0.06) 55%, transparent 75%);
            animation: splashAuraPulse 1.8s ease-in-out infinite;
        }
        .splash-book-group {
            transform-origin: 256px 320px;
            animation: splashBookOpen 0.85s cubic-bezier(0.34, 1.56, 0.64, 1) forwards, splashBookBreathe 2.4s ease-in-out 0.85s infinite;
        }
        .splash-page-line {
            stroke-dasharray: 120;
            stroke-dashoffset: 120;
            animation: splashDrawLine 0.7s ease-out 0.35s forwards;
        }
        .splash-cap-group {
            transform-origin: 256px 206px;
            animation: splashCapDrop 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.08s backwards, splashCapFloat 2.2s ease-in-out 0.88s infinite;
        }
        .splash-tassel-group {
            transform-origin: 256px 206px;
            animation: splashTasselSwing 1.8s ease-in-out 0.15s infinite;
        }
        .splash-star-main {
            transform-origin: 360px 160px;
            animation: splashStarPop 1.6s ease-in-out 0.25s infinite;
        }
        .splash-star-sub {
            transform-origin: 158px 172px;
            animation: splashStarPop 1.9s ease-in-out 0.55s infinite;
        }
        @keyframes splashBadgePop {
            0% { opacity: 0; transform: scale(0.78); }
            100% { opacity: 1; transform: scale(1); }
        }
        @keyframes splashAuraPulse {
            0%, 100% { transform: scale(0.96); opacity: 0.65; }
            50% { transform: scale(1.08); opacity: 1; }
        }
        @keyframes splashBookOpen {
            0% { opacity: 0; transform: translateY(22px) scaleX(0.35) scaleY(0.75); }
            70% { opacity: 1; transform: translateY(-3px) scaleX(1.05) scaleY(1.02); }
            100% { opacity: 1; transform: translateY(0) scaleX(1) scaleY(1); }
        }
        @keyframes splashBookBreathe {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(3px) scale(1.025, 0.985); }
        }
        @keyframes splashDrawLine {
            to { stroke-dashoffset: 0; }
        }
        @keyframes splashCapDrop {
            0% { opacity: 0; transform: translateY(-42px) scale(0.75) rotate(-8deg); }
            65% { opacity: 1; transform: translateY(5px) scale(1.04) rotate(2deg); }
            100% { opacity: 1; transform: translateY(0) scale(1) rotate(0deg); }
        }
        @keyframes splashCapFloat {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(-1.5deg); }
        }
        @keyframes splashTasselSwing {
            0% { transform: rotate(-14deg); }
            35% { transform: rotate(12deg); }
            70% { transform: rotate(-7deg); }
            100% { transform: rotate(-14deg); }
        }
        @keyframes splashStarPop {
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
<body class="h-[100dvh] max-h-[100dvh] overflow-hidden flex flex-col justify-between bg-slate-50 selection:bg-[#26247B] selection:text-white">

    <?php if (empty($_GET['erro']) && empty($_GET['sucesso']) && empty($_GET['logout'])): ?>
    <!-- TELA DE ABERTURA ANIMADA (SPLASH SCREEN COM ELEMENTOS DA LOGO SE MEXENDO) -->
    <div id="sulaclass-splash-screen" onclick="encerrarSplashSulaClass()">
        <div class="h-1.5 w-full bg-gradient-to-r from-[#26247B] via-[#C43426] via-[#008245] to-[#E5A812] fixed top-0 left-0"></div>

        <div class="flex flex-col items-center justify-center relative z-10 px-4">
            <!-- Emblema Animado da Logo -->
            <div class="splash-emblem-wrap mb-4 sm:mb-5">
                <div class="splash-aura"></div>
                <svg viewBox="0 0 512 512" class="w-40 h-40 sm:w-44 sm:h-44 drop-shadow-xl relative z-10" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <radialGradient id="spBgGrad" cx="50%" cy="32%" r="72%">
                            <stop offset="0%" stop-color="#2D3282"/>
                            <stop offset="55%" stop-color="#1E1C68"/>
                            <stop offset="100%" stop-color="#14124D"/>
                        </radialGradient>
                        <linearGradient id="spTopBar" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#26247B"/>
                            <stop offset="33%" stop-color="#008245"/>
                            <stop offset="66%" stop-color="#E5A812"/>
                            <stop offset="100%" stop-color="#C43426"/>
                        </linearGradient>
                        <linearGradient id="spBookLeft" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#00D46A"/>
                            <stop offset="100%" stop-color="#009E4F"/>
                        </linearGradient>
                        <linearGradient id="spBookRight" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#00A855"/>
                            <stop offset="100%" stop-color="#006E37"/>
                        </linearGradient>
                        <linearGradient id="spCapTop" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FFFFFF"/>
                            <stop offset="60%" stop-color="#E6F4F1"/>
                            <stop offset="100%" stop-color="#DCE6F2"/>
                        </linearGradient>
                        <linearGradient id="spGold" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FFE066"/>
                            <stop offset="100%" stop-color="#E5A812"/>
                        </linearGradient>
                        <clipPath id="spSquircle">
                            <rect x="16" y="16" width="480" height="480" rx="118" ry="118"/>
                        </clipPath>
                    </defs>

                    <!-- Base Squircle Azul Institucional UEMASUL -->
                    <g clip-path="url(#spSquircle)">
                        <rect x="16" y="16" width="480" height="480" fill="url(#spBgGrad)"/>
                        <rect x="16" y="16" width="480" height="10" fill="url(#spTopBar)"/>
                    </g>

                    <!-- 1. Livro Verde Aberto (Se abre e respira com páginas desenhando) -->
                    <g class="splash-book-group">
                        <!-- Sombra do livro -->
                        <path d="M256 286 C220 264 166 266 132 280 L132 346 C168 332 220 332 256 352 C292 332 344 332 380 346 L380 280 C346 266 292 264 256 286 Z" fill="#090829" opacity="0.35" transform="translate(0, 8)"/>
                        <!-- Página Esquerda -->
                        <path d="M256 282 C220 260 166 262 136 276 C131 278 128 283 128 289 L128 338 C128 344 134 348 140 346 C172 333 220 334 256 352 Z" fill="url(#spBookLeft)"/>
                        <!-- Página Direita -->
                        <path d="M256 282 C292 260 346 262 376 276 C381 278 384 283 384 289 L384 338 C384 344 378 348 372 346 C340 333 292 334 256 352 Z" fill="url(#spBookRight)"/>
                        <!-- Linhas das páginas animadas -->
                        <path class="splash-page-line" d="M158 294 C186 285 218 288 242 301" stroke="#99F6CA" stroke-width="5" stroke-linecap="round" opacity="0.75"/>
                        <path class="splash-page-line" d="M158 313 C186 304 218 307 242 320" stroke="#99F6CA" stroke-width="5" stroke-linecap="round" opacity="0.65"/>
                        <path class="splash-page-line" d="M354 294 C326 285 294 288 270 301" stroke="#6EE7B7" stroke-width="5" stroke-linecap="round" opacity="0.55"/>
                        <path class="splash-page-line" d="M354 313 C326 304 294 307 270 320" stroke="#6EE7B7" stroke-width="5" stroke-linecap="round" opacity="0.45"/>
                        <!-- Lombada central -->
                        <line x1="256" y1="281" x2="256" y2="352" stroke="#6EE7B7" stroke-width="4" stroke-linecap="round"/>
                    </g>

                    <!-- 2. Capelo Branco Flutuante + Pingente Dourado Balançando -->
                    <g class="splash-cap-group">
                        <!-- Base craniana do capelo -->
                        <path d="M204 228 C204 252 226 264 256 264 C286 264 308 252 308 228 L308 214 L204 214 Z" fill="#94A3B8"/>
                        <!-- Aba do capelo (Losango Branco) -->
                        <path d="M256 158 L380 210 L256 258 L132 210 Z" fill="url(#spCapTop)"/>
                        <path d="M256 210 L380 210 L256 258 L132 210 Z" fill="#CBD5E1" opacity="0.35"/>

                        <!-- Botão Central Dourado -->
                        <ellipse cx="256" cy="208" rx="8" ry="5" fill="url(#spGold)"/>

                        <!-- Pingente Dourado com Pêndulo (Tassel) -->
                        <g class="splash-tassel-group">
                            <path d="M256 208 C286 213 324 224 341 246" stroke="url(#spGold)" stroke-width="6.5" stroke-linecap="round" fill="none"/>
                            <path d="M336 248 L346 248 L350 288 L332 288 Z" fill="url(#spGold)"/>
                            <circle cx="341" cy="246" r="6" fill="#C43426"/>
                        </g>
                    </g>

                    <!-- 3. Estrelas Cintilantes Douradas -->
                    <g class="splash-star-main">
                        <path d="M360 146 L363.2 156.8 L374 160 L363.2 163.2 L360 174 L356.8 163.2 L346 160 L356.8 156.8 Z" fill="url(#spGold)"/>
                    </g>
                    <g class="splash-star-sub">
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
                                <linearGradient id="jetGradBlueLogin" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#3B38A6" stop-opacity="0"/>
                                    <stop offset="35%" stop-color="#3B38A6" stop-opacity="0.85"/>
                                    <stop offset="100%" stop-color="#26247B"/>
                                </linearGradient>
                            </defs>
                            <path d="M0 23 C40 16 80 14 130 20 C138 21 146 19 148 23 C146 27 138 25 130 26 C80 32 40 30 0 23 Z" fill="url(#jetGradBlueLogin)"/>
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
                                <linearGradient id="jetGradGreenLogin" x1="100%" y1="0%" x2="0%" y2="0%">
                                    <stop offset="0%" stop-color="#00C868" stop-opacity="0"/>
                                    <stop offset="35%" stop-color="#00C868" stop-opacity="0.85"/>
                                    <stop offset="100%" stop-color="#008245"/>
                                </linearGradient>
                            </defs>
                            <path d="M150 23 C110 16 70 14 20 20 C12 21 4 19 2 23 C4 27 12 25 20 26 C70 32 110 30 150 23 Z" fill="url(#jetGradGreenLogin)"/>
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
                            <linearGradient id="inkGradBlueLogin" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#3B38A6"/>
                                <stop offset="100%" stop-color="#26247B"/>
                            </linearGradient>
                            <linearGradient id="inkGradGreenLogin" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#00C868"/>
                                <stop offset="100%" stop-color="#008245"/>
                            </linearGradient>
                            <clipPath id="inkRevealClipLogin">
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
                        <g class="ink-fill-layer" clip-path="url(#inkRevealClipLogin)">
                            <text x="160" y="46" text-anchor="middle" class="ink-text-fill">
                                <tspan fill="url(#inkGradBlueLogin)">Sula</tspan><tspan fill="url(#inkGradGreenLogin)">Class</tspan>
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
        function encerrarSplashSulaClass() {
            var sp = document.getElementById('sulaclass-splash-screen');
            if (!sp || sp.dataset.closing === '1') return;
            sp.dataset.closing = '1';
            try { sessionStorage.setItem('sulaclass_splash_shown', '1'); } catch (e) {}
            sp.classList.add('splash-hide');
            setTimeout(function() {
                if (sp && sp.parentNode) sp.parentNode.removeChild(sp);
            }, 500);
        }
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(encerrarSplashSulaClass, 1550);
        });
    </script>
    <?php endif; ?>

    <!-- FAIXA INSTITUCIONAL 4 CORES DO BRASÃO UEMASUL -->
    <div class="h-1 sm:h-1.5 w-full bg-gradient-to-r from-[#26247B] via-[#C43426] via-[#008245] to-[#E5A812] fixed top-0 left-0 z-50"></div>

    <!-- Centro: Card de Login Google com Marca SulaClass Integrada para Todos os Aparelhos -->
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-3 sm:py-6 overflow-hidden">
        <div class="bg-white rounded-3xl border border-gray-200/90 shadow-sm max-w-sm sm:max-w-md w-full p-5 sm:p-7 text-center relative overflow-hidden">
            
            <!-- Logotipo + Nome Oficial SulaClass (Visível em TODOS os Aparelhos: Mobile, Fold 6, Tablet e PC) -->
            <div class="flex items-center justify-center gap-2.5 sm:gap-3.5 mb-2 sm:mb-2.5">
                <img src="<?= BASE_URL ?>/assets/img/logo.svg" class="w-9 h-9 sm:w-11 sm:h-11 object-contain" alt="SulaClass">
                <span class="text-2xl sm:text-3xl font-bold tracking-tight text-[#26247B] font-google">Sula<span class="text-[#008245]">Class</span></span>
            </div>

            <h1 class="text-xs sm:text-sm font-semibold text-gray-700 font-google mb-0.5">
                Fazer login
            </h1>
            <p class="text-[11px] sm:text-xs text-gray-500 mb-3 sm:mb-4.5 font-normal font-google">
                Acesse o ambiente virtual com sua conta Google institucional ou autorizada.
            </p>

            <?php if (!empty($_GET['erro'])): ?>
                <div data-alerta-banner class="mb-3 sm:mb-4 p-2.5 sm:p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs text-left flex items-start gap-2.5 transition-all duration-300">
                    <i class="fa-solid fa-circle-exclamation text-sm mt-0.5 flex-shrink-0"></i>
                    <span class="flex-1 leading-snug"><?= htmlspecialchars($_GET['erro']) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700 p-0.5" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($_GET['sucesso'])): ?>
                <div data-alerta-banner class="mb-3 sm:mb-4 p-2.5 sm:p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs text-left flex items-start gap-2.5 transition-all duration-300">
                    <i class="fa-solid fa-circle-check text-sm mt-0.5 flex-shrink-0"></i>
                    <span class="flex-1"><?= htmlspecialchars($_GET['sucesso']) ?></span>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 p-0.5" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($_GET['logout'])): ?>
                <div data-alerta-banner class="mb-3 sm:mb-4 p-2 sm:p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 text-xs text-left flex items-center justify-between gap-2 transition-all duration-300">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-info text-slate-500 flex-shrink-0"></i>
                        <span>Você encerrou sua sessão com segurança.</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 p-0.5" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>

            <?php if ($mostrarAvisoConfig): ?>
                <div class="mb-3 sm:mb-4 p-3 sm:p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-left">
                    <div class="flex items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs font-bold text-amber-900 font-google">Configuração Google OAuth Necessária</p>
                            <p class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                                Para abrir a tela oficial da Google, preencha <code class="bg-amber-100 px-1 rounded font-mono">GOOGLE_CLIENT_ID</code> e <code class="bg-amber-100 px-1 rounded font-mono">GOOGLE_CLIENT_SECRET</code> no arquivo <code class="bg-amber-100 px-1 rounded font-mono">.env</code>.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- BOTÃO DE LOGIN COM O GOOGLE -->
            <div class="space-y-2 sm:space-y-2.5">
                <a href="<?= BASE_URL ?>/auth_google.php" class="w-full inline-flex items-center justify-center gap-2.5 sm:gap-3 px-4 sm:px-6 py-2.5 sm:py-3.5 rounded-xl border border-gray-300 hover:border-gray-400 bg-white hover:bg-gray-50 shadow-xs hover:shadow-sm transition-all text-xs sm:text-sm font-medium text-gray-700 font-google group active:scale-[0.99]">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 flex-shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Fazer login com o Google</span>
                </a>
            </div>

            <!-- INFORMAÇÕES SOBRE RECONHECIMENTO AUTOMÁTICO -->
            <div class="mt-3 sm:mt-5 pt-2.5 sm:pt-3.5 border-t border-gray-100 text-left">
                <div class="flex items-start gap-2 text-[10px] sm:text-xs text-gray-500 leading-relaxed font-google">
                    <i class="fa-solid fa-circle-info text-emerald-700 text-xs sm:text-sm mt-0.5 flex-shrink-0"></i>
                    <div>
                        <?php if ($permitirNovosExternos): ?>
                            <strong class="text-gray-700 font-medium">Acesso Liberado:</strong>
                            Você pode entrar com seu e-mail institucional (@uemasul.edu.br) ou qualquer conta Google. Suas turmas e atividades serão carregadas automaticamente.
                        <?php else: ?>
                            <strong class="text-gray-700 font-medium">Acesso Integrado:</strong>
                            Entre com seu e-mail institucional da UEMASUL (@uemasul.edu.br) ou conta Google autorizada. Suas turmas e materiais serão carregados automaticamente.
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- NOTIFICAÇÃO FLUTUANTE DE INSTALAÇÃO (Aparece automaticamente até o PWA ser instalado) -->
    <div id="banner-pwa-login" onclick="acionarInstalacaoPwaLogin()" class="hidden fixed bottom-3 sm:bottom-5 left-4 right-4 sm:left-auto sm:right-6 sm:max-w-sm z-40 bg-white/95 backdrop-blur-md rounded-2xl border border-gray-200 p-2.5 sm:p-3 shadow-xl font-google anim-fade-in cursor-pointer active:scale-[0.99] transition-transform">
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-white p-0.5 border border-gray-100 shadow-2xs flex-shrink-0">
                    <img src="<?= BASE_URL ?>/assets/img/icon-192.png" class="w-full h-full object-contain" alt="SulaClass">
                </div>
                <div class="min-w-0">
                    <h5 class="text-xs font-bold text-gray-900 leading-tight">Instalar o SulaClass</h5>
                    <p class="text-[10px] text-emerald-700 font-semibold truncate">Clique para instalar agora</p>
                </div>
            </div>
            <button type="button" id="btn-banner-instalar" onclick="event.stopPropagation(); acionarInstalacaoPwaLogin();" class="px-3 py-1.5 bg-[#26247B] hover:bg-[#1C1A5E] text-white text-[11px] font-bold rounded-xl transition-all shadow-xs flex-shrink-0 active:scale-95">
                Instalar Agora
            </button>
        </div>
    </div>

    <!-- MODAL DE ORIENTAÇÕES DE INSTALAÇÃO DO APP (UNIVERSAL PARA TODOS OS APARELHOS) -->
    <div id="modal-instrucoes-pwa" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-sm font-google" style="display: none;" onclick="fecharModalInstrucoesPwa(event)">
        <div class="bg-white rounded-3xl border border-gray-200 shadow-2xl max-w-sm w-full p-4 sm:p-6 text-center relative max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
            
            <button type="button" onclick="fecharModalInstrucoesPwa()" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center text-sm transition-colors" title="Fechar">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="w-12 h-12 mx-auto mb-2.5 rounded-2xl bg-indigo-50 text-[#26247B] border border-indigo-100 flex items-center justify-center text-xl shadow-xs">
                <i class="fa-solid fa-mobile-screen-button"></i>
            </div>

            <h3 class="text-base font-bold text-gray-900 font-google">Instalar o SulaClass</h3>
            <p class="text-[11px] text-gray-500 mt-0.5 mb-3 leading-relaxed font-google">
                Adicione à tela inicial de qualquer aparelho para abrir em tela cheia instantaneamente:
            </p>

            <!-- Orientações para TODOS os Aparelhos (Android, iOS, PC) -->
            <div class="space-y-2 text-left max-h-[55vh] overflow-y-auto pr-1">
                <!-- 1. Android (Chrome / Samsung Internet) -->
                <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-gray-800">
                        <i class="fa-brands fa-android text-emerald-600 text-sm"></i>
                        <span>No Android (Chrome / Samsung):</span>
                    </div>
                    <ol class="list-decimal list-inside space-y-0.5 text-gray-600 text-[11px] leading-relaxed">
                        <li>Toque nos <strong>3 pontinhos (⋮)</strong> no topo do navegador;</li>
                        <li>Toque em <strong>"Instalar aplicativo"</strong> ou <strong>"Adicionar à tela inicial"</strong>.</li>
                    </ol>
                </div>

                <!-- 2. iPhone / iPad -->
                <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-gray-800">
                        <i class="fa-brands fa-apple text-gray-800 text-sm"></i>
                        <span>No iPhone / iPad (Safari):</span>
                    </div>
                    <ol class="list-decimal list-inside space-y-0.5 text-gray-600 text-[11px] leading-relaxed">
                        <li>Toque no botão de <strong>Compartilhar</strong> (ícone ⎋);</li>
                        <li>Role a lista e toque em <strong>"Adicionar à Tela de Início"</strong>.</li>
                    </ol>
                </div>

                <!-- 3. Computador / Notebook -->
                <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-gray-800">
                        <i class="fa-solid fa-laptop text-[#26247B] text-sm"></i>
                        <span>No Computador (Chrome / Edge):</span>
                    </div>
                    <ol class="list-decimal list-inside space-y-0.5 text-gray-600 text-[11px] leading-relaxed">
                        <li>Clique no ícone de <strong>Instalar</strong> na barra de endereços (ao lado dos favoritos);</li>
                        <li>Ou abra o menu do navegador e clique em <strong>"Instalar SulaClass"</strong>.</li>
                    </ol>
                </div>
            </div>

            <button type="button" onclick="fecharModalInstrucoesPwa()" class="mt-4 w-full py-2.5 bg-[#26247B] hover:bg-[#1C1A5E] text-white text-xs font-bold rounded-xl transition-all shadow-xs font-google">
                Entendi
            </button>
        </div>
    </div>

    <!-- Rodapé Limpo -->
    <footer class="py-1.5 sm:py-5 px-4 text-center text-[10px] sm:text-xs text-gray-400 font-google flex-shrink-0">
        SulaClass
    </footer>

    <script>
        window.SULACLASS_CONFIG = {
            isHttps: <?= !empty($isHttps) ? 'true' : 'false' ?>,
            tunnelUrl: <?= json_encode(TUNNEL_URL) ?>,
            currentHttpsUrl: <?= json_encode(TUNNEL_CURRENT_URL) ?>,
            baseUrl: <?= json_encode(BASE_URL) ?>
        };

        // Travar qualquer tentativa de rolagem / rubber-band em celulares, Fold 6 e tablets
        document.addEventListener('touchmove', function(e) {
            if (!e.target.closest('#modal-instrucoes-pwa') && window.innerHeight >= 480) {
                e.preventDefault();
            }
        }, { passive: false });

        // Registro imediato do Service Worker (PWA) para ativar o beforeinstallprompt sem atraso
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js?v=<?= file_exists(dirname(__DIR__, 2) . "/sw.js") ? filemtime(dirname(__DIR__, 2) . "/sw.js") : "16.0.0" ?>')
                .then(() => console.log('SulaClass PWA pronto'))
                .catch(err => console.log('SulaClass PWA erro:', err));
        }

        // PWA Install Prompt e Detecção do Aparelho
        let deferredPromptLogin = null;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPromptLogin = e;
            detectarAparelho();
        });

        function isAppInstalada() {
            return window.matchMedia('(display-mode: standalone)').matches 
                || window.matchMedia('(display-mode: window-controls-overlay)').matches
                || window.navigator.standalone === true 
                || document.referrer.includes('android-app://');
        }

        function detectarAparelho() {
            const banner = document.getElementById('banner-pwa-login');

            // SE JÁ ESTIVER INSTALADO: SOME DEFINITIVAMENTE!
            if (isAppInstalada()) {
                if (banner) banner.style.display = 'none';
                return;
            }

            // SE NÃO ESTIVER INSTALADO: MOSTRA A NOTIFICAÇÃO ATÉ INSTALAR!
            if (banner) {
                banner.classList.remove('hidden');
                banner.style.display = 'block';
            }
        }
        document.addEventListener('DOMContentLoaded', detectarAparelho);

        window.addEventListener('appinstalled', () => {
            console.log('SulaClass instalado com sucesso!');
            const banner = document.getElementById('banner-pwa-login');
            if (banner) banner.style.display = 'none';
        });

        async function acionarInstalacaoPwaLogin() {
            // 1. Se já capturou o evento nativo de instalação do navegador
            if (deferredPromptLogin) {
                deferredPromptLogin.prompt();
                const choice = await deferredPromptLogin.userChoice;
                if (choice && choice.outcome === 'accepted') {
                    document.getElementById('banner-pwa-login')?.remove();
                }
                deferredPromptLogin = null;
                return;
            }

            // 2. Se estiver em HTTP inseguro (ex: IP 10.0.0.161) onde o Chrome bloqueia o PWA:
            // Redireciona diretamente para a URL HTTPS exata da página atual no túnel!
            if (!window.SULACLASS_CONFIG.isHttps && window.SULACLASS_CONFIG.currentHttpsUrl) {
                window.location.href = window.SULACLASS_CONFIG.currentHttpsUrl;
                return;
            }

            // 3. Se for HTTPS mas o evento beforeinstallprompt ainda estiver carregando, espera até 3s
            if (window.SULACLASS_CONFIG.isHttps) {
                const btn = document.getElementById('btn-banner-instalar');
                const originalText = btn ? btn.textContent : '';
                if (btn) btn.textContent = 'Instalando...';
                
                let attempts = 0;
                const checkPrompt = setInterval(() => {
                    attempts++;
                    if (deferredPromptLogin) {
                        clearInterval(checkPrompt);
                        if (btn) btn.textContent = originalText;
                        deferredPromptLogin.prompt();
                        deferredPromptLogin = null;
                    } else if (attempts >= 15) {
                        clearInterval(checkPrompt);
                        if (btn) btn.textContent = originalText;
                        abrirModalInstrucoesPwa();
                    }
                }, 200);
                return;
            }

            // 4. Dispositivos sem suporte a prompt programático (ex: iOS Safari)
            abrirModalInstrucoesPwa();
        }

        function abrirModalInstrucoesPwa() {
            const modal = document.getElementById('modal-instrucoes-pwa');
            if (modal) modal.style.display = 'flex';
        }

        function fecharModalInstrucoesPwa(e) {
            if (e && e.target !== e.currentTarget && !e.target.closest('button')) return;
            const modal = document.getElementById('modal-instrucoes-pwa');
            if (modal) modal.style.display = 'none';
        }

        // Limpeza Silenciosa de Parâmetros de Notificação na URL
        (function() {
            try {
                if (window.location.search) {
                    const u = new URL(window.location.href);
                    let alt = false;
                    ['sucesso', 'erro', 'logout', 'sid', 'instalar'].forEach(k => {
                        if (u.searchParams.has(k)) { u.searchParams.delete(k); alt = true; }
                    });
                    if (alt) {
                        const nova = u.pathname + (u.searchParams.toString() ? '?' + u.searchParams.toString() : '') + u.hash;
                        window.history.replaceState({}, document.title, nova);
                    }
                }
            } catch(e) {}
        })();
    </script>
</body>
</html>
