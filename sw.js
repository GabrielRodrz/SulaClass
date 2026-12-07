// Service Worker - SulaClass (PWA Turbo v18)
const CACHE_NAME = 'sulaclass-pwa-v18';
const STATIC_ASSETS = [
    'assets/img/logo.svg',
    'assets/img/logo.png',
    'assets/img/brasao_uemasul.png',
    'assets/img/icon-192.png',
    'assets/img/icon-512.png',
    'assets/img/icon-maskable-192.png',
    'assets/img/icon-maskable-512.png',
    'assets/img/shortcut-turmas.png',
    'assets/img/shortcut-tarefas.png',
    'assets/img/shortcut-participar.png',
    'assets/img/shortcut-turmas.svg',
    'assets/img/shortcut-tarefas.svg',
    'assets/img/shortcut-participar.svg',
    'manifest.json'
];

// Instalação do Service Worker com ativação imediata
self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return Promise.allSettled(
                STATIC_ASSETS.map((url) => cache.add(url).catch(() => {}))
            );
        })
    );
});

// Ativação e limpeza forçada de TODAS as versões antigas de cache
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

// Estratégia de requisições compatível com o padrão WHATWG Fetch e critérios de PWA do Chrome
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);

    // 1. Navegação de páginas HTML/PHP: sempre da rede (sem RequestInit para não violar mode: navigate)
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => {
                return new Response(
                    `<!DOCTYPE html>
                    <html lang="pt-BR" style="height: 100%; margin: 0; padding: 0;">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
                        <title>Sem Conexão - SulaClass</title>
                        <style>
                            * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
                            html, body { height: 100%; margin: 0; padding: 0; }
                            body {
                                min-height: 100vh;
                                min-height: 100dvh;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                background: #F8FAFC;
                                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
                                padding: 16px;
                                text-align: center;
                                color: #1E293B;
                            }
                            .offline-card {
                                background: #FFFFFF;
                                width: 100%;
                                max-width: 330px;
                                padding: 28px 22px 24px;
                                border-radius: 24px;
                                box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(226, 232, 240, 0.8);
                                position: relative;
                                overflow: hidden;
                            }
                            .offline-top-bar {
                                position: absolute;
                                top: 0;
                                left: 0;
                                right: 0;
                                height: 4px;
                                background: linear-gradient(90deg, #26247B 0%, #C43426 33%, #008245 66%, #E5A812 100%);
                            }
                            .icon-badge {
                                width: 64px;
                                height: 64px;
                                border-radius: 20px;
                                background: #FEF2F2;
                                border: 1px solid #FEE2E2;
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                margin: 0 auto 16px;
                                position: relative;
                            }
                            .icon-badge::after {
                                content: '';
                                position: absolute;
                                inset: -4px;
                                border-radius: 24px;
                                background: rgba(220, 38, 38, 0.05);
                            }
                            .icon-badge svg { position: relative; z-index: 1; }
                            h2 {
                                margin: 0 0 8px;
                                font-size: 19px;
                                font-weight: 700;
                                color: #0F172A;
                                letter-spacing: -0.02em;
                            }
                            p {
                                margin: 0 0 22px;
                                font-size: 13px;
                                line-height: 1.55;
                                color: #64748B;
                            }
                            .btn-retry {
                                background: #26247B;
                                color: #FFFFFF;
                                border: none;
                                width: 100%;
                                padding: 12px 18px;
                                border-radius: 12px;
                                font-size: 14px;
                                font-weight: 600;
                                cursor: pointer;
                                box-shadow: 0 4px 12px rgba(38, 36, 123, 0.22);
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                gap: 8px;
                                transition: background 0.15s, opacity 0.15s;
                            }
                            .btn-retry:hover { background: #1C1A5E; }
                            .btn-retry:active { opacity: 0.92; }
                            .btn-retry:disabled { opacity: 0.75; cursor: not-allowed; }
                            .status-feedback {
                                margin-top: 12px;
                                font-size: 11.5px;
                                font-weight: 500;
                                color: #DC2626;
                                background: #FEF2F2;
                                border: 1px solid #FEE2E2;
                                padding: 7px 10px;
                                border-radius: 9px;
                                display: none;
                                align-items: center;
                                justify-content: center;
                                gap: 5px;
                                animation: fadeIn 0.2s ease-out forwards;
                            }
                            @keyframes fadeIn {
                                from { opacity: 0; transform: translateY(-3px); }
                                to { opacity: 1; transform: translateY(0); }
                            }
                            @keyframes spin { to { transform: rotate(360deg); } }
                            .spinner { animation: spin 0.8s linear infinite; }
                        </style>
                    </head>
                    <body>
                        <div class="offline-card">
                            <div class="offline-top-bar"></div>

                            <!-- Símbolo de Internet Caída (Wi-Fi Off com corte diagonal) -->
                            <div class="icon-badge">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                    <path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55"></path>
                                    <path d="M5 12.55a10.94 10.94 0 0 1 5.17-2.39"></path>
                                    <path d="M10.71 5.05A16 16 0 0 1 22.58 9"></path>
                                    <path d="M1.42 9a15.91 15.91 0 0 1 4.7-2.88"></path>
                                    <path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path>
                                    <line x1="12" y1="20" x2="12.01" y2="20" stroke-width="3"></line>
                                </svg>
                            </div>

                            <h2>Sem conexão</h2>
                            <p>Não foi possível carregar a página. Verifique seu Wi-Fi ou dados móveis para acessar o SulaClass.</p>

                            <button id="btn-reconectar" class="btn-retry" onclick="tentarReconectar(this)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
                                </svg>
                                <span>Tentar novamente</span>
                            </button>

                            <div id="feedback-offline" class="status-feedback">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg>
                                <span>Ainda sem internet. Verifique sua rede.</span>
                            </div>
                        </div>

                        <script>
                            function tentarReconectar(btn) {
                                if (btn.disabled) return;
                                btn.disabled = true;
                                var feedback = document.getElementById('feedback-offline');
                                if (feedback) feedback.style.display = 'none';

                                var conteudoOriginal = btn.innerHTML;
                                btn.innerHTML = '<svg class="spinner" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg><span>Verificando conexão...</span>';

                                fetch(window.location.href, { method: 'HEAD', cache: 'no-store' })
                                    .then(function() {
                                        window.location.reload();
                                    })
                                    .catch(function() {
                                        setTimeout(function() {
                                            btn.disabled = false;
                                            btn.innerHTML = conteudoOriginal;
                                            if (feedback) {
                                                feedback.style.display = 'inline-flex';
                                            }
                                        }, 500);
                                    });
                            }
                        </script>
                    </body>
                    </html>`,
                    { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                );
            })
        );
        return;
    }

    // 2. CDNs imutáveis (Tailwind, FontAwesome, Google Fonts): Cache-First
    const isCdn = 
        url.hostname.includes('cdn.tailwindcss.com') ||
        url.hostname.includes('cdnjs.cloudflare.com') ||
        url.hostname.includes('fonts.googleapis.com') ||
        url.hostname.includes('fonts.gstatic.com');

    if (isCdn) {
        event.respondWith(
            caches.match(event.request).then((cachedResponse) => {
                if (cachedResponse) return cachedResponse;
                return fetch(event.request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
                    }
                    return networkResponse;
                }).catch(() => cachedResponse || Response.error());
            })
        );
        return;
    }

    // 3. Endpoints PHP / JSON dinâmicos (entregas, notas, páginas SPA): NUNCA armazenar em cache
    if (url.pathname.endsWith('.php') || url.pathname.endsWith('/') || url.search.length > 0) {
        event.respondWith(
            fetch(event.request, { cache: 'no-store' }).catch(() => caches.match(event.request) || Response.error())
        );
        return;
    }

    // 4. Demais recursos estáticos e ícones: Network-First com fallback válido para Cache
    event.respondWith(
        fetch(event.request)
            .catch(() => {
                return caches.match(event.request).then((cachedResponse) => {
                    return cachedResponse || Response.error();
                });
            })
    );
});
