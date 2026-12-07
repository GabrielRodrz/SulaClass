    </main>

    <!-- BARRA DE PROGRESSO DE NAVEGAÇÃO NO TOPO (ESTILO YOUTUBE / CLASSROOM) -->
    <div id="barra-progresso-topo" class="fixed top-0 left-0 right-0 h-1 z-[100] pointer-events-none opacity-0 transition-opacity duration-200">
        <div id="barra-progresso-topo-fill" class="h-full bg-gradient-to-r from-[#26247B] via-[#008245] via-[#E5A812] to-[#C43426] transition-all duration-300 ease-out w-0"></div>
    </div>

    <!-- ESTILOS DO CARREGAMENTO COM ANIMAÇÃO DA LOGO TRANSPARENTE -> TINTA LÍQUIDA -> LOGO -->
    <style>
    .sula-ink-loader-stage {
        position: relative;
        width: 104px;
        height: 104px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 8px;
    }
    .sula-ink-loader-aura {
        position: absolute;
        inset: 2px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(0, 168, 89, 0.12) 0%, rgba(38, 36, 123, 0.08) 50%, transparent 72%);
        animation: sulaLoaderAura 3.2s ease-in-out infinite;
    }
    @keyframes sulaLoaderAura {
        0%, 32%, 88%, 100% { transform: scale(0.92); opacity: 0.55; }
        54%, 72% { transform: scale(1.15); opacity: 0.95; background: radial-gradient(circle, rgba(0, 168, 89, 0.18) 0%, rgba(229, 168, 18, 0.12) 48%, transparent 72%); }
    }

    /* 1. Camada da Logo Oficial Transparente (Sem Fundo Azul) */
    .sula-pure-logo {
        transform-origin: 96px 96px;
        animation: sulaPureLogoCycle 3.2s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }
    @keyframes sulaPureLogoCycle {
        0% {
            opacity: 0;
            transform: scale(0.2) rotate(-35deg);
        }
        12% {
            opacity: 1;
            transform: scale(1.05) rotate(2deg);
        }
        18%, 32% {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }
        44% {
            opacity: 0;
            transform: scale(0.18) rotate(45deg);
        }
        45%, 78% {
            opacity: 0;
            transform: scale(0.15) rotate(-45deg);
        }
        90% {
            opacity: 1;
            transform: scale(1.04) rotate(2deg);
        }
        100% {
            opacity: 1;
            transform: scale(1) rotate(0deg);
        }
    }

    /* Movimento suave do Livro Aberto (Respiração) */
    .sula-pure-book {
        transform-origin: 96px 140px;
        animation: sulaPureBook 3.2s ease-in-out infinite;
    }
    @keyframes sulaPureBook {
        0%, 82% { transform: scaleY(0.7) translateY(6px); }
        12%, 92%, 100% { transform: scaleY(1) translateY(0); }
        22% { transform: scale(1.03, 0.97) translateY(-1px); }
        32% { transform: scale(1) translateY(0); }
        44% { transform: scaleY(0.5) translateY(-4px); }
    }

    /* Movimento suave do Capelo / Mortarboard */
    .sula-pure-cap {
        transform-origin: 96px 68px;
        animation: sulaPureCap 3.2s ease-in-out infinite;
    }
    @keyframes sulaPureCap {
        0%, 82% { transform: translateY(-8px) scale(0.85); }
        12%, 92%, 100% { transform: translateY(0) scale(1); }
        22% { transform: translateY(-3px) scale(1.02); }
        32% { transform: translateY(0) scale(1); }
        44% { transform: translateY(6px) scale(0.65); }
    }

    /* Balanço suave do Pingente Dourado (Tassel) */
    .sula-pure-tassel {
        transform-origin: 96px 68px;
        animation: sulaPureTassel 0.9s ease-in-out infinite alternate;
    }
    @keyframes sulaPureTassel {
        0% { transform: rotate(-10deg); }
        100% { transform: rotate(10deg); }
    }

    /* 2. Camada da Tinta Líquida em Redemoinho (Vórtice Contínuo) */
    .sula-pure-ink-stage {
        transform-origin: 96px 96px;
        animation: sulaPureInkStage 3.2s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }
    @keyframes sulaPureInkStage {
        0%, 32% {
            opacity: 0;
            transform: scale(0.18) rotate(0deg);
        }
        40% {
            opacity: 1;
            transform: scale(1) rotate(60deg);
        }
        56% {
            opacity: 1;
            transform: scale(1.05) rotate(220deg);
        }
        74% {
            opacity: 1;
            transform: scale(0.98) rotate(390deg);
        }
        86%, 100% {
            opacity: 0;
            transform: scale(0.18) rotate(540deg);
        }
    }

    /* 4 Gotas de Tinta nas Cores Institucionais orbitando harmonicamente */
    .sula-drop-green {
        transform-origin: 96px 96px;
        animation: sulaDropGreen 3.2s ease-in-out infinite;
    }
    .sula-drop-blue {
        transform-origin: 96px 96px;
        animation: sulaDropBlue 3.2s ease-in-out infinite;
    }
    .sula-drop-gold {
        transform-origin: 96px 96px;
        animation: sulaDropGold 3.2s ease-in-out infinite;
    }
    .sula-drop-red {
        transform-origin: 96px 96px;
        animation: sulaDropRed 3.2s ease-in-out infinite;
    }

    @keyframes sulaDropGreen {
        0%, 34%, 86%, 100% { transform: translate(0, 0) scale(0.4); }
        46% { transform: translate(0, -42px) scale(1.15, 0.88); }
        60% { transform: translate(14px, -36px) scale(0.95, 1.1); }
        74% { transform: translate(-6px, -40px) scale(1.05); }
    }
    @keyframes sulaDropBlue {
        0%, 34%, 86%, 100% { transform: translate(0, 0) scale(0.4); }
        46% { transform: translate(42px, 0) scale(0.88, 1.15); }
        60% { transform: translate(36px, 14px) scale(1.1, 0.95); }
        74% { transform: translate(40px, -6px) scale(1.05); }
    }
    @keyframes sulaDropGold {
        0%, 34%, 86%, 100% { transform: translate(0, 0) scale(0.4); }
        46% { transform: translate(0, 42px) scale(1.15, 0.88); }
        60% { transform: translate(-14px, 36px) scale(0.95, 1.1); }
        74% { transform: translate(6px, 40px) scale(1.05); }
    }
    @keyframes sulaDropRed {
        0%, 34%, 86%, 100% { transform: translate(0, 0) scale(0.4); }
        46% { transform: translate(-42px, 0) scale(0.88, 1.15); }
        60% { transform: translate(-36px, -14px) scale(1.1, 0.95); }
        74% { transform: translate(-40px, 6px) scale(1.05); }
    }

    /* Rastro Fluido de Pincelada / Tinta em Arco */
    .sula-ink-trail {
        transform-origin: 96px 96px;
        stroke-dasharray: 140 220;
        stroke-dashoffset: 140;
        animation: sulaInkTrail 3.2s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }
    @keyframes sulaInkTrail {
        0%, 33% {
            opacity: 0;
            stroke-dashoffset: 140;
            transform: rotate(0deg) scale(0.6);
        }
        44% {
            opacity: 0.9;
            stroke-dashoffset: 20;
            transform: rotate(70deg) scale(1);
        }
        68% {
            opacity: 1;
            stroke-dashoffset: -80;
            transform: rotate(260deg) scale(1.02);
        }
        84%, 100% {
            opacity: 0;
            stroke-dashoffset: -160;
            transform: rotate(400deg) scale(0.6);
        }
    }

    /* =========================================================================
       EFEITO DE TINTA LÍQUIDA DESENHANDO O NOME SULACLASS
       ========================================================================= */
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
        width: 175px;
        height: 38px;
        overflow: visible;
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

    /* JATOS DE TINTA LÍQUIDA VINDOS DE FORA DA TELA EM LOOP */
    .ink-stream-jet {
        position: absolute;
        top: 50%;
        pointer-events: none;
        z-index: 30;
        will-change: transform, opacity;
    }
    .ink-jet-blue-loop {
        left: 4px;
        margin-top: -12px;
        animation: flyInInkBlueLoop 3.2s cubic-bezier(0.12, 0.85, 0.25, 1) infinite;
    }
    .ink-jet-green-loop {
        right: 4px;
        margin-top: -12px;
        animation: flyInInkGreenLoop 3.2s cubic-bezier(0.12, 0.85, 0.25, 1) infinite;
    }

    @keyframes flyInInkBlueLoop {
        0% {
            transform: translate3d(-70vw, -40px, 0) scale(1.6) rotate(-12deg);
            opacity: 0;
        }
        3% {
            opacity: 1;
        }
        18% {
            transform: translate3d(16px, 0, 0) scale(1) rotate(0deg);
            opacity: 1;
        }
        24% {
            transform: translate3d(45px, 0, 0) scale(0.6);
            opacity: 0.8;
        }
        30%, 100% {
            transform: translate3d(70px, 0, 0) scale(0.2);
            opacity: 0;
        }
    }
    @keyframes flyInInkGreenLoop {
        0% {
            transform: translate3d(70vw, -40px, 0) scale(1.6) rotate(12deg);
            opacity: 0;
        }
        3% {
            opacity: 1;
        }
        18% {
            transform: translate3d(-16px, 0, 0) scale(1) rotate(0deg);
            opacity: 1;
        }
        24% {
            transform: translate3d(-45px, 0, 0) scale(0.6);
            opacity: 0.8;
        }
        30%, 100% {
            transform: translate3d(-70px, 0, 0) scale(0.2);
            opacity: 0;
        }
    }

    /* Respingos de Impacto em Loop */
    .ink-impact-splash-blue-loop {
        position: absolute;
        left: 20px;
        top: 50%;
        margin-top: -12px;
        pointer-events: none;
        animation: splashBurstLoop 3.2s ease-out infinite;
        opacity: 0;
    }
    .ink-impact-splash-green-loop {
        position: absolute;
        right: 20px;
        top: 50%;
        margin-top: -12px;
        pointer-events: none;
        animation: splashBurstLoop 3.2s ease-out infinite;
        opacity: 0;
    }
    @keyframes splashBurstLoop {
        0%, 14% {
            transform: scale(0.2);
            opacity: 0;
        }
        20% {
            transform: scale(1.2);
            opacity: 1;
        }
        26% {
            transform: scale(1.5);
            opacity: 0;
        }
        100% {
            transform: scale(1.5);
            opacity: 0;
        }
    }

    /* Animação Contínua para Carregamento Global (Loop fluido a cada 3.2s sincronizado com a logo) */
    .sula-ink-brand-loop .ink-text-stroke {
        animation: sulaLoopInkStroke 3.2s cubic-bezier(0.2, 0.8, 0.25, 1) infinite;
    }
    .sula-ink-brand-loop .ink-mask-rect {
        animation: sulaLoopInkFill 3.2s cubic-bezier(0.2, 0.8, 0.25, 1) infinite;
    }
    .sula-ink-brand-loop .ink-pen-drop {
        animation: sulaLoopInkDrop 3.2s cubic-bezier(0.2, 0.8, 0.25, 1) infinite;
    }
    .sula-ink-brand-loop .ink-fill-layer {
        animation: sulaLoopInkGlow 3.2s ease-in-out infinite;
    }

    @keyframes sulaLoopInkStroke {
        0%, 12% {
            stroke-dashoffset: 600;
            opacity: 0;
        }
        16% {
            opacity: 1;
        }
        38% {
            stroke-dashoffset: 0;
            opacity: 0.9;
        }
        60% {
            stroke-dashoffset: 0;
            opacity: 0.25;
        }
        88%, 100% {
            stroke-dashoffset: 0;
            opacity: 0;
        }
    }
    @keyframes sulaLoopInkFill {
        0%, 14% {
            width: 0px;
            opacity: 0.1;
        }
        20% {
            width: 45px;
            opacity: 1;
        }
        44% {
            width: 320px;
            opacity: 1;
        }
        84% {
            width: 320px;
            opacity: 1;
        }
        94%, 100% {
            width: 320px;
            opacity: 0;
        }
    }
    @keyframes sulaLoopInkDrop {
        0%, 12% {
            cx: 35px;
            opacity: 0;
            transform: scale(0.3);
            fill: #26247B;
        }
        16% {
            opacity: 1;
            transform: scale(1.3);
        }
        28% {
            cx: 140px;
            fill: #26247B;
            transform: scale(1);
        }
        32% {
            fill: #008245;
        }
        44% {
            cx: 285px;
            opacity: 1;
            transform: scale(1.2);
        }
        52% {
            cx: 288px;
            opacity: 0;
            transform: scale(0.2);
        }
        100% {
            cx: 288px;
            opacity: 0;
        }
    }
    @keyframes sulaLoopInkGlow {
        0%, 38% {
            filter: drop-shadow(0 0 0 rgba(0, 130, 69, 0));
            transform: scale(1);
        }
        46% {
            filter: drop-shadow(0 2px 10px rgba(0, 130, 69, 0.4)) drop-shadow(0 2px 10px rgba(38, 36, 123, 0.3));
            transform: scale(1.02);
        }
        65% {
            filter: drop-shadow(0 1px 3px rgba(0, 0, 0, 0.08));
            transform: scale(1);
        }
        84% {
            opacity: 1;
        }
        94%, 100% {
            opacity: 0;
        }
    }
    </style>

    <!-- TELA / OVERLAY GLOBAL DE CARREGAMENTO (AO REDOR BLUR, CARD BRANCO SÓLIDO) -->
    <div id="tela-carregando-global"
         class="fixed inset-0 z-[9999] bg-black/30 backdrop-blur-md flex items-center justify-center p-4 opacity-0 pointer-events-none transition-all duration-300 overflow-hidden"
         style="backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);"
         role="dialog"
         aria-modal="true"
         aria-labelledby="loading-overlay-titulo">
        <div class="bg-white rounded-3xl p-6 sm:p-7 shadow-2xl border border-gray-100 flex flex-col items-center text-center max-w-[265px] sm:max-w-[280px] w-full transform scale-95 transition-transform duration-300 anim-scale-in"
             style="background-color: #ffffff !important; box-shadow: 0 20px 45px -10px rgba(0, 0, 0, 0.25);">
            
            <!-- Palco da Animação: Logo Oficial Transparente -> Vira Tinta e Roda -> Vira Logo Novamente -->
            <div class="sula-ink-loader-stage">
                <div class="sula-ink-loader-aura"></div>
                <svg viewBox="0 0 192 192" class="w-20 h-20 relative z-10 overflow-visible" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <!-- Gradientes Oficiais da Marca SulaClass -->
                        <linearGradient id="sulaLdGreen" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#00C868"/>
                            <stop offset="100%" stop-color="#006D3A"/>
                        </linearGradient>
                        <linearGradient id="sulaLdBlue" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#3B38A6"/>
                            <stop offset="100%" stop-color="#1C1A5E"/>
                        </linearGradient>
                        <linearGradient id="sulaLdGold" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#F5B82E"/>
                            <stop offset="100%" stop-color="#D99002"/>
                        </linearGradient>
                        <linearGradient id="sulaLdRed" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#E0483A"/>
                            <stop offset="100%" stop-color="#A3281D"/>
                        </linearGradient>
                        <linearGradient id="sulaLdArc" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#00C868"/>
                            <stop offset="33%" stop-color="#3B38A6"/>
                            <stop offset="66%" stop-color="#F5B82E"/>
                            <stop offset="100%" stop-color="#E0483A"/>
                        </linearGradient>
                        <!-- Filtro Orgânico de Tinta Líquida (Gooey Fluid) -->
                        <filter id="sulaInkFluidGoo" x="-30%" y="-30%" width="160%" height="160%">
                            <feGaussianBlur in="SourceGraphic" stdDeviation="6" result="blur"/>
                            <feColorMatrix in="blur" mode="matrix" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -8" result="goo"/>
                            <feComposite in="SourceGraphic" in2="goo" operator="atop"/>
                        </filter>
                    </defs>

                    <!-- CAMADA 1: TINTA LÍQUIDA GIRANDO (Gooey metaball com as 4 cores oficiais) -->
                    <g class="sula-pure-ink-stage">
                        <!-- Rastro de Pincelada Fluida -->
                        <circle cx="96" cy="96" r="44" stroke="url(#sulaLdArc)" stroke-width="9" stroke-linecap="round" fill="none" class="sula-ink-trail"/>

                        <g filter="url(#sulaInkFluidGoo)">
                            <!-- Núcleo de Tinta -->
                            <circle cx="96" cy="96" r="18" fill="#26247B"/>
                            
                            <!-- 4 Gotas de Tinta Institucionais -->
                            <g class="sula-drop-green">
                                <circle cx="96" cy="96" r="14" fill="#00A859"/>
                                <circle cx="92" cy="98" r="8" fill="#00D46A"/>
                            </g>
                            <g class="sula-drop-blue">
                                <circle cx="96" cy="96" r="14" fill="#26247B"/>
                                <circle cx="94" cy="94" r="8" fill="#3B38A6"/>
                            </g>
                            <g class="sula-drop-gold">
                                <circle cx="96" cy="96" r="13" fill="#F5B82E"/>
                                <circle cx="98" cy="94" r="7" fill="#FFE066"/>
                            </g>
                            <g class="sula-drop-red">
                                <circle cx="96" cy="96" r="12" fill="#C43426"/>
                                <circle cx="96" cy="98" r="7" fill="#E0483A"/>
                            </g>
                        </g>
                    </g>

                    <!-- CAMADA 2: LOGO OFICIAL TRANSPARENTE (SEM FUNDO AZUL QUADRADO) -->
                    <g class="sula-pure-logo">
                        <!-- Base: Livro do Saber Aberto (Verde Esmeralda) -->
                        <g class="sula-pure-book">
                            <path d="M96 122 C84 116 54 114 26 126 C23 127 20 130 20 134 L20 156 C20 160 24 163 28 162 C54 152 82 153 96 164 C110 153 138 152 164 162 C168 163 172 160 172 156 L172 134 C172 130 169 127 166 126 C138 114 108 116 96 122 Z" fill="url(#sulaLdGreen)"/>
                            <path d="M96 128 C84 122 56 120 30 131 L30 153 C54 144 80 145 96 156 C112 145 138 144 162 153 L162 131 C136 120 108 122 96 128 Z" fill="#FFFFFF" opacity="0.32"/>
                            <path d="M94 123 L94 163 C95 163.5 96 163.5 96 163.5 C96 163.5 97 163.5 98 163 L98 123 C97 122.5 96 122 96 122 C96 122 95 122.5 94 123 Z" fill="#004D28"/>
                        </g>

                        <!-- Capelo / Mortarboard (Azul Royal) -->
                        <g class="sula-pure-cap">
                            <!-- Base inferior do capelo -->
                            <path d="M62 86 C62 86 60 112 96 112 C132 112 130 86 130 86 L118 86 C118 102 106 102 96 102 C86 102 74 102 74 86 Z" fill="url(#sulaLdBlue)"/>
                            <!-- Losango Superior do Capelo -->
                            <path d="M96 32 L172 68 L96 104 L20 68 Z" fill="url(#sulaLdBlue)"/>
                            <path d="M96 36 L164 68 L96 100 L28 68 Z" stroke="#6864E8" stroke-width="2.5" opacity="0.45"/>
                            <!-- Botão Central -->
                            <ellipse cx="96" cy="68" rx="7" ry="4" fill="url(#sulaLdGold)"/>
                            <!-- Fita e Pingente Dourado Balançando -->
                            <g class="sula-pure-tassel">
                                <path d="M96 70 C108 72 136 78 144 94 C148 102 150 114 149 122" stroke="url(#sulaLdGold)" stroke-width="4.5" stroke-linecap="round" fill="none"/>
                                <path d="M145 120 L153 120 L155 138 L143 138 Z" fill="url(#sulaLdGold)"/>
                                <circle cx="149" cy="120" r="4.2" fill="#F5B82E"/>
                            </g>
                        </g>
                    </g>
                </svg>
            </div>

            <!-- Nome SulaClass Desenhando em Tinta Líquida em Loop -->
            <div class="sula-brand-hero flex flex-col items-center relative mb-2">
                <div class="sula-ink-brand-wrap sula-ink-brand-loop">
                    
                    <!-- Jato de Tinta Azul (Loop) -->
                    <div class="ink-stream-jet ink-jet-blue-loop">
                        <svg width="100" height="32" viewBox="0 0 100 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="jetGradBlueFooter" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#3B38A6" stop-opacity="0"/>
                                    <stop offset="40%" stop-color="#3B38A6" stop-opacity="0.85"/>
                                    <stop offset="100%" stop-color="#26247B"/>
                                </linearGradient>
                            </defs>
                            <path d="M0 16 C25 11 55 9 86 14 C92 15 98 13 99 16 C98 19 92 17 86 18 C55 23 25 21 0 16 Z" fill="url(#jetGradBlueFooter)"/>
                            <circle cx="92" cy="16" r="5.5" fill="#26247B"/>
                            <circle cx="74" cy="12" r="2.5" fill="#3B38A6"/>
                            <circle cx="50" cy="19" r="1.8" fill="#3B38A6" opacity="0.8"/>
                        </svg>
                    </div>

                    <!-- Jato de Tinta Verde (Loop) -->
                    <div class="ink-stream-jet ink-jet-green-loop">
                        <svg width="100" height="32" viewBox="0 0 100 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="jetGradGreenFooter" x1="100%" y1="0%" x2="0%" y2="0%">
                                    <stop offset="0%" stop-color="#00C868" stop-opacity="0"/>
                                    <stop offset="40%" stop-color="#00C868" stop-opacity="0.85"/>
                                    <stop offset="100%" stop-color="#008245"/>
                                </linearGradient>
                            </defs>
                            <path d="M100 16 C75 11 45 9 14 14 C8 15 2 13 1 16 C2 19 8 17 14 18 C45 23 75 21 100 16 Z" fill="url(#jetGradGreenFooter)"/>
                            <circle cx="8" cy="16" r="5.5" fill="#008245"/>
                            <circle cx="26" cy="12" r="2.5" fill="#00C868"/>
                            <circle cx="50" cy="19" r="1.8" fill="#00C868" opacity="0.8"/>
                        </svg>
                    </div>

                    <!-- Respingos de Impacto em Loop -->
                    <div class="ink-impact-splash-blue-loop">
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                            <circle cx="16" cy="16" r="10" stroke="#26247B" stroke-width="2" opacity="0.7"/>
                            <circle cx="8" cy="10" r="2.5" fill="#26247B"/>
                            <circle cx="24" cy="8" r="2" fill="#3B38A6"/>
                            <circle cx="23" cy="22" r="2.4" fill="#26247B"/>
                        </svg>
                    </div>
                    <div class="ink-impact-splash-green-loop">
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                            <circle cx="16" cy="16" r="10" stroke="#008245" stroke-width="2" opacity="0.7"/>
                            <circle cx="24" cy="10" r="2.5" fill="#008245"/>
                            <circle cx="8" cy="8" r="2" fill="#00C868"/>
                            <circle cx="9" cy="22" r="2.4" fill="#008245"/>
                        </svg>
                    </div>

                    <!-- SVG da Marca SulaClass -->
                    <svg viewBox="0 0 320 64" class="sula-ink-brand-svg" xmlns="http://www.w3.org/2000/svg" aria-label="SulaClass">
                        <defs>
                            <linearGradient id="inkGradBlueFooterText" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#3B38A6"/>
                                <stop offset="100%" stop-color="#26247B"/>
                            </linearGradient>
                            <linearGradient id="inkGradGreenFooterText" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#00C868"/>
                                <stop offset="100%" stop-color="#008245"/>
                            </linearGradient>
                            <clipPath id="inkRevealClipFooter">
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
                        <g class="ink-fill-layer" clip-path="url(#inkRevealClipFooter)">
                            <text x="160" y="46" text-anchor="middle" class="ink-text-fill">
                                <tspan fill="url(#inkGradBlueFooterText)">Sula</tspan><tspan fill="url(#inkGradGreenFooterText)">Class</tspan>
                            </text>
                        </g>

                        <!-- Gota de Tinta Guiando o Traço -->
                        <circle class="ink-pen-drop" r="3.5" cx="35" cy="44"/>
                    </svg>
                </div>
            </div>

            <!-- Título e Mensagem -->
            <h4 id="loading-overlay-titulo" class="text-xs sm:text-sm font-bold text-gray-900 font-google">Carregando...</h4>
            <p id="loading-overlay-subtitulo" class="text-[11px] text-gray-500 font-google mt-1 leading-snug">Processando informações, aguarde um momento</p>
        </div>
    </div>

    <!-- BOTÃO FLUTUANTE DE ROLAGEM SUAVE ATÉ O TOPO (SCROLL TO TOP) -->
    <button id="btn-scroll-top"
            type="button"
            onclick="voltarAoTopo()"
            class="fixed bottom-20 right-4 sm:bottom-6 sm:right-6 z-40 w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-[#26247B] text-white shadow-lg hover:shadow-xl hover:bg-[#1C1A5E] hover:-translate-y-1 active:scale-95 flex items-center justify-center opacity-0 pointer-events-none translate-y-4 transition-all duration-300 focus:outline-none border border-white/20 group cursor-pointer"
            title="Voltar ao topo da página"
            aria-label="Voltar ao topo">
        <i class="fa-solid fa-arrow-up text-sm sm:text-base group-hover:-translate-y-0.5 transition-transform duration-200"></i>
    </button>

    <script>
    // Limpeza Silenciosa de Parâmetros de Mensagens na URL (Sucesso/Erro)
    // Garante que ao fechar a notificação ou recarregar a página (F5/Reload), o banner NÃO reapareça!
    window.limparParametrosAlertaUrl = function() {
        try {
            if (!window.location.search) return;
            const url = new URL(window.location.href);
            let alterou = false;
            ['sucesso', 'erro', 'sid', 'instalar'].forEach(param => {
                if (url.searchParams.has(param)) {
                    url.searchParams.delete(param);
                    alterou = true;
                }
            });
            if (alterou) {
                const queryRestante = url.searchParams.toString();
                const novaUrl = url.pathname + (queryRestante ? '?' + queryRestante : '') + url.hash;
                window.history.replaceState(window.history.state || {}, document.title, novaUrl);
            }
        } catch (e) {
            console.warn('Erro ao limpar parâmetros da URL:', e);
        }
    };

    // Fechar Alerta com Animação Suave e Limpeza Imediata
    window.fecharAlertaBanner = function(btn) {
        const banner = btn ? (btn.closest('[data-alerta-banner]') || btn.parentElement) : null;
        if (banner) {
            banner.style.transition = 'opacity 0.25s ease, transform 0.25s ease, max-height 0.25s ease';
            banner.style.opacity = '0';
            banner.style.transform = 'translateY(-6px)';
            setTimeout(() => { if (banner && banner.isConnected) banner.remove(); }, 260);
        }
        window.limparParametrosAlertaUrl();
    };

    // Toast Flutuante Global de Sucesso
    window.mostrarToastSucesso = function(msg) {
        let t = document.getElementById('toast-comentarios-notif');
        if (!t) {
            t = document.createElement('div');
            t.id = 'toast-comentarios-notif';
            t.className = 'fixed bottom-5 right-5 z-[9999] flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-gray-900/95 text-white text-xs shadow-2xl font-google transition-all duration-300 transform translate-y-12 opacity-0 pointer-events-none';
            document.body.appendChild(t);
        }
        t.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-400 text-sm"></i><span>${msg}</span>`;
        t.classList.remove('translate-y-12', 'opacity-0', 'pointer-events-none');
        clearTimeout(window.__toastTimer);
        window.__toastTimer = setTimeout(() => {
            t.classList.add('translate-y-12', 'opacity-0', 'pointer-events-none');
        }, 4000);
    };

    // Inicialização do Gerenciador de Alertas
    function inicializarGerenciadorAlertas() {
        // Limpa a URL na hora (qualquer reload já pede URL sem ?sucesso=...)
        window.limparParametrosAlertaUrl();

        // Auto-dismiss suave de alertas de sucesso após 5 segundos
        document.querySelectorAll('[data-alerta-banner]').forEach(banner => {
            if (banner.dataset.dismissConfigurado) return;
            banner.dataset.dismissConfigurado = 'true';
            setTimeout(() => {
                if (banner && banner.isConnected) {
                    banner.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
                    banner.style.opacity = '0';
                    banner.style.transform = 'translateY(-6px)';
                    setTimeout(() => { if (banner && banner.isConnected) banner.remove(); }, 350);
                }
            }, 5000);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializarGerenciadorAlertas);
    } else {
        inicializarGerenciadorAlertas();
    }
    window.addEventListener('app:navigated', inicializarGerenciadorAlertas);

    // Rolagem Suave até o Topo
    function voltarAoTopo() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }

    (function() {
        const btnScrollTop = document.getElementById('btn-scroll-top');
        if (!btnScrollTop) return;

        let ticking = false;
        function updateScrollTopBtn() {
            if (window.scrollY > 280) {
                btnScrollTop.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-4');
                btnScrollTop.classList.add('opacity-100', 'pointer-events-auto', 'translate-y-0');
            } else {
                btnScrollTop.classList.remove('opacity-100', 'pointer-events-auto', 'translate-y-0');
                btnScrollTop.classList.add('opacity-0', 'pointer-events-none', 'translate-y-4');
            }
            ticking = false;
        }

        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(updateScrollTopBtn);
                ticking = true;
            }
        }, { passive: true });
    })();

    // Sistema Global de Tela de Carregamento
    window.gerarSvgLoaderSulaClass = function(sizeClass = 'w-16 h-16') {
        const palco = document.querySelector('#tela-carregando-global .sula-ink-loader-stage');
        if (palco) {
            return `<div class="sula-ink-loader-stage" style="width:84px;height:84px;margin-bottom:8px;">${palco.innerHTML.replace(/w-\d+\s+h-\d+/, sizeClass)}</div>`;
        }
        return '';
    };

    window.mostrarCarregando = function(titulo = 'Carregando...', subtitulo = 'Aguarde um instante...') {
        const overlay = document.getElementById('tela-carregando-global');
        const tit = document.getElementById('loading-overlay-titulo');
        const sub = document.getElementById('loading-overlay-subtitulo');
        if (tit) tit.textContent = titulo;
        if (sub) sub.textContent = subtitulo;
        if (overlay) {
            overlay.classList.remove('opacity-0', 'pointer-events-none');
            overlay.classList.add('opacity-100', 'pointer-events-auto');
            const card = overlay.firstElementChild;
            if (card) {
                card.classList.remove('scale-95');
                card.classList.add('scale-100');
            }
        }
    };

    window.esconderCarregando = function() {
        const overlay = document.getElementById('tela-carregando-global');
        if (overlay) {
            overlay.classList.remove('opacity-100', 'pointer-events-auto');
            overlay.classList.add('opacity-0', 'pointer-events-none');
            const card = overlay.firstElementChild;
            if (card) {
                card.classList.remove('scale-100');
                card.classList.add('scale-95');
            }
        }
    };

    // Barra de Progresso Superior
    window.iniciarBarraTopo = function() {
        const bar = document.getElementById('barra-progresso-topo');
        const fill = document.getElementById('barra-progresso-topo-fill');
        if (!bar || !fill) return;
        bar.classList.remove('opacity-0');
        fill.style.width = '20%';
        setTimeout(() => { if (fill) fill.style.width = '70%'; }, 180);
    };

    window.finalizarBarraTopo = function() {
        const bar = document.getElementById('barra-progresso-topo');
        const fill = document.getElementById('barra-progresso-topo-fill');
        if (!bar || !fill) return;
        fill.style.width = '100%';
        setTimeout(() => {
            bar.classList.add('opacity-0');
            setTimeout(() => { if (fill) fill.style.width = '0%'; }, 250);
        }, 300);
    };

    // Ativação Automática ao Submeter Formulários de Upload ou Ações do Servidor
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form || form.hasAttribute('data-no-loading') || e.defaultPrevented) return;

        const hasFileInput = form.querySelector('input[type="file"]');
        const hasFilesSelected = hasFileInput && hasFileInput.files && hasFileInput.files.length > 0;

        if (hasFilesSelected || form.getAttribute('enctype') === 'multipart/form-data') {
            window.mostrarCarregando('Enviando arquivos...', 'Fazendo upload seguro para o sistema. Aguarde um instante.');
        } else if (form.method && form.method.toUpperCase() === 'POST') {
            window.mostrarCarregando('Processando...', 'Salvando alterações no servidor...');
        }
    });

    // Restaurar estado ao navegar pelo histórico (bfcache)
    window.addEventListener('pageshow', function() {
        window.esconderCarregando();
        window.finalizarBarraTopo();
    });

    <?php $isHttps = !empty($isHttps) ? $isHttps : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)); ?>
    window.SULACLASS_CONFIG = window.SULACLASS_CONFIG || {
        isHttps: <?= !empty($isHttps) ? 'true' : 'false' ?>,
        tunnelUrl: <?= json_encode(defined('TUNNEL_URL') ? TUNNEL_URL : '') ?>,
        currentHttpsUrl: <?= json_encode(defined('TUNNEL_CURRENT_URL') ? TUNNEL_CURRENT_URL : '') ?>,
        baseUrl: <?= json_encode(defined('BASE_URL') ? BASE_URL : '') ?>
    };

    // Registro imediato do Service Worker (PWA) para ativar o beforeinstallprompt sem atraso
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js?v=<?= @filemtime(ROOT_PATH . '/sw.js') ?: '16.0.0' ?>')
            .then(() => console.log('SulaClass PWA pronto'))
            .catch(err => console.log('SulaClass PWA erro:', err));
    }

    function isAppInstalada() {
        return window.matchMedia('(display-mode: standalone)').matches 
            || window.matchMedia('(display-mode: window-controls-overlay)').matches
            || window.navigator.standalone === true 
            || document.referrer.includes('android-app://');
    }

    // Prompt de Instalação do PWA
    let deferredPromptPwa = null;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPromptPwa = e;
        verificarExibicaoBannerPwa();
    });

    function verificarExibicaoBannerPwa() {
        const banner = document.getElementById('banner-instalar-pwa');
        if (!banner) return;
        if (isAppInstalada()) {
            banner.style.display = 'none';
        } else {
            banner.classList.remove('hidden');
            banner.style.display = 'block';
        }
    }
    document.addEventListener('DOMContentLoaded', verificarExibicaoBannerPwa);

    window.addEventListener('appinstalled', () => {
        console.log('SulaClass instalado com sucesso!');
        const banner = document.getElementById('banner-instalar-pwa');
        if (banner) banner.style.display = 'none';
    });

    window.acionarInstalacaoPwa = async function() {
        // 1. Se o navegador já capturou o evento nativo de instalação
        if (deferredPromptPwa) {
            deferredPromptPwa.prompt();
            const { outcome } = await deferredPromptPwa.userChoice;
            if (outcome === 'accepted') {
                console.log('Usuário aceitou instalar o PWA');
                const banner = document.getElementById('banner-instalar-pwa');
                if (banner) banner.style.display = 'none';
            }
            deferredPromptPwa = null;
            return;
        }

        // 2. Se estiver em HTTP inseguro (ex: IP de rede local) onde o Chrome bloqueia PWA:
        // Redireciona diretamente para a URL HTTPS exata da página atual no túnel!
        if (!window.SULACLASS_CONFIG.isHttps && window.SULACLASS_CONFIG.currentHttpsUrl) {
            window.location.href = window.SULACLASS_CONFIG.currentHttpsUrl;
            return;
        }

        // 3. Se for HTTPS mas o evento beforeinstallprompt ainda estiver inicializando, aguarda até 3s
        if (window.SULACLASS_CONFIG.isHttps) {
            const btn = document.getElementById('btn-banner-instalar-geral');
            const originalText = btn ? btn.textContent : '';
            if (btn) btn.textContent = 'Instalando...';

            let attempts = 0;
            const checkPrompt = setInterval(() => {
                attempts++;
                if (deferredPromptPwa) {
                    clearInterval(checkPrompt);
                    if (btn) btn.textContent = originalText;
                    deferredPromptPwa.prompt();
                    deferredPromptPwa = null;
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
    };

    window.fecharBannerPwa = function() {
        const banner = document.getElementById('banner-instalar-pwa');
        if (banner) banner.style.display = 'none';
    };

    window.abrirModalInstrucoesPwa = function() {
        const modal = document.getElementById('modal-instrucoes-pwa-geral');
        if (modal) {
            modal.style.display = 'flex';
            // Guia visível para todos os aparelhos
        }
    };

    window.fecharModalInstrucoesPwa = function(e) {
        if (e && e.target !== e.currentTarget && !e.target.closest('button')) return;
        const modal = document.getElementById('modal-instrucoes-pwa-geral');
        if (modal) modal.style.display = 'none';
    };
    </script>

    <!-- MODAL DE ORIENTAÇÕES DE INSTALAÇÃO DO APP (UNIVERSAL PARA TODOS OS APARELHOS) -->
    <div id="modal-instrucoes-pwa-geral" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm font-google" style="display: none;" onclick="fecharModalInstrucoesPwa(event)">
        <div class="bg-white rounded-3xl border border-gray-200 shadow-2xl max-w-sm w-full p-5 sm:p-6 text-center relative overflow-hidden" onclick="event.stopPropagation()">
            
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
                <!-- 1. Android -->
                <div class="p-2.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                    <div class="flex items-center gap-2 font-bold text-gray-800">
                        <i class="fa-brands fa-android text-emerald-600 text-sm"></i>
                        <span>No Android (Chrome / Samsung):</span>
                    </div>
                    <ol class="list-decimal list-inside space-y-0.5 text-gray-600 text-[11px] leading-relaxed">
                        <li>Toque nos <strong>3 pontinhos (⋮)</strong> no topo do navegador;</li>
                        <li>Toque em <strong>"Adicionar à tela inicial"</strong> ou <strong>"Instalar aplicativo"</strong>.</li>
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

    <!-- BANNER DE INSTALAÇÃO DO APP (Visível até que o PWA seja instalado) -->
    <div id="banner-instalar-pwa" onclick="acionarInstalacaoPwa()" class="hidden fixed bottom-20 sm:bottom-6 left-4 right-4 sm:left-auto sm:right-6 sm:max-w-sm z-40 bg-white/95 backdrop-blur-md rounded-2xl border border-gray-200 p-3 shadow-xl font-google anim-fade-in cursor-pointer active:scale-[0.99] transition-transform">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-white p-1 border border-gray-100 shadow-2xs flex-shrink-0">
                    <img src="<?= BASE_URL ?>/assets/img/icon-192.png" class="w-full h-full object-contain" alt="SulaClass">
                </div>
                <div class="min-w-0">
                    <h5 class="text-xs font-bold text-gray-900 leading-tight">Instalar o SulaClass</h5>
                    <p class="text-[10px] text-emerald-700 font-semibold truncate">Clique para instalar agora</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <button type="button" id="btn-banner-instalar-geral" onclick="event.stopPropagation(); acionarInstalacaoPwa();" class="px-3 py-1.5 bg-[#26247B] hover:bg-[#1C1A5E] text-white text-[11px] font-bold rounded-xl transition-all shadow-xs active:scale-95 flex-shrink-0">
                    Instalar Agora
                </button>
            </div>
        </div>
    </div>

    <!-- Rodapé (Apenas Desktop / Tablets para não poluir tela do celular) -->
    <footer class="hidden sm:block bg-white border-t border-gray-200 mt-16 py-6 text-gray-500 text-xs">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 font-google">
            
            <!-- Esquerda: SulaClass + Logo UEMASUL com Nome Institucional em Letras Finas -->
            <div class="flex items-center space-x-4 sm:space-x-5">
                <!-- Marca SulaClass -->
                <div class="flex items-center space-x-2">
                    <img src="<?= BASE_URL ?>/assets/img/logo.svg" class="w-5 h-5 object-contain" alt="SulaClass">
                    <span class="font-bold text-sm text-[#26247B]">Sula<span class="text-[#008245]">Class</span></span>
                </div>

                <!-- Divisor Vertical Sutil -->
                <div class="h-4 w-px bg-gray-200"></div>

                <!-- Logo UEMASUL + Universidade Estadual da Região Tocantina do Maranhão em Letras Finas -->
                <a href="https://www.uemasul.edu.br" target="_blank" rel="noopener noreferrer" class="flex items-center space-x-2 text-gray-500 hover:text-gray-700 transition-colors group" title="UEMASUL - Universidade Estadual da Região Tocantina do Maranhão">
                    <img src="<?= BASE_URL ?>/assets/img/brasao_uemasul.png" class="w-5 h-5 object-contain group-hover:scale-105 transition-transform" alt="UEMASUL">
                    <span class="text-xs font-light text-gray-500 font-google">Universidade Estadual da Região Tocantina do Maranhão</span>
                </a>
            </div>

            <!-- Direita: ConferênciaWeb RNP Integrado -->
            <div class="flex items-center space-x-2 text-gray-500 font-google text-xs">
                <img src="<?= BASE_URL ?>/assets/img/conferenciaweb.png" class="w-4 h-4 sm:w-5 sm:h-5 object-contain" alt="ConferênciaWeb RNP">
                <span>ConferênciaWeb RNP Integrado</span>
            </div>
        </div>
    </footer>

    <!-- MOTOR DE NAVEGAÇÃO SPA TURBO (TRANSIÇÃO INSTANTÂNEA ESTILO APP NATIVO) -->
    <script src="<?= BASE_URL ?>/assets/js/spa-navigation.js?v=<?= file_exists(dirname(__DIR__, 2) . '/assets/js/spa-navigation.js') ? filemtime(dirname(__DIR__, 2) . '/assets/js/spa-navigation.js') : (defined('APP_VERSION') ? APP_VERSION : '4.2.0') ?>"></script>

    <!-- MODAL DE DIÁLOGO GLOBAL PERSONALIZADO (CONFIRMAÇÕES E ALERTAS SULACLASS) -->
    <?php require_once __DIR__ . '/modal_dialog.php'; ?>

</body>
</html>

