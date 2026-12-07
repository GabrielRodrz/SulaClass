/**
 * ==============================================================================
 * SulaClass - Motor de Navegação SPA Instantânea (Turbo Engine v4)
 * ==============================================================================
 * Substitui o conteúdo do <main> dinamicamente sem recarregar o cabeçalho,
 * fontes ou Tailwind. Sempre busca HTML fresco do servidor (zero cache estragado).
 */

(function () {
    'use strict';

    let navegando = false;

    // Normaliza URL removendo hash
    function normalizarUrl(url) {
        try {
            const u = new URL(url, window.location.origin);
            u.hash = '';
            return u.href;
        } catch {
            return url;
        }
    }

    // Verifica se a URL é elegível para transição SPA
    function ehUrlElegivel(href) {
        if (!href) return false;
        try {
            const destino = new URL(href, window.location.origin);
            if (destino.origin !== window.location.origin) return false;

            const path = destino.pathname.toLowerCase();
            // Ações e downloads que exigem navegação tradicional
            if (path.includes('logout.php') ||
                path.includes('exportar_') ||
                path.includes('baixar_') ||
                path.includes('status_sala.php') ||
                path.includes('_json.php') ||
                path.endsWith('.csv') ||
                path.endsWith('.pdf') ||
                path.endsWith('.zip') ||
                path.endsWith('.xlsx')) {
                return false;
            }
            return true;
        } catch {
            return false;
        }
    }

    // Executa scripts contidos no novo <main>
    function reexecutarScripts(container) {
        if (!container) return;
        const scripts = container.querySelectorAll('script');
        scripts.forEach(oldScript => {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
            newScript.textContent = oldScript.textContent;
            document.body.appendChild(newScript);
            newScript.remove();
        });
    }

    // Sincroniza apenas a barra inferior móvel (Dock) se ela existir
    function sincronizarDockMobile(urlDestino) {
        const dockMobile = document.getElementById('barra-dock-inferior');
        if (!dockMobile) return;

        try {
            const urlObj = new URL(urlDestino, window.location.origin);
            const path = urlObj.pathname.toLowerCase();
            const search = urlObj.search.toLowerCase();

            // Apenas ativa "Turmas" se estiver na listagem inicial de turmas (index.php ou raiz) e NUNCA dentro de uma turma específica (turma.php)
            const ehTelaInicial = path.endsWith('/index.php') || path.endsWith('/index') || path.endsWith('/') || path.endsWith('/sala%20de%20aula') || path.endsWith('/sala de aula');
            const isTurmas = ehTelaInicial && !path.includes('turma.php') && !search.includes('aba=arquivadas');
            const isParaFazer = path.includes('para_fazer.php');
            const isParaCorrigir = path.includes('para_corrigir.php');

            dockMobile.querySelectorAll('a, button').forEach(el => {
                const href = (el.getAttribute('href') || '').toLowerCase();
                const iconContainer = el.querySelector('div.rounded-full');
                const label = el.querySelector('span');

                if (href.includes('index.php')) {
                    if (iconContainer) {
                        iconContainer.className = `px-4 py-1.5 rounded-full transition-all duration-200 ${isTurmas ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-400 group-hover:text-gray-600'}`;
                    }
                    if (label) {
                        label.className = `text-[11px] mt-1 transition-colors ${isTurmas ? 'font-bold text-[#26247B]' : 'font-medium text-gray-500'}`;
                    }
                } else if (href.includes('para_corrigir.php')) {
                    if (iconContainer) {
                        iconContainer.className = `relative px-4 py-1.5 rounded-full transition-all duration-200 ${isParaCorrigir ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-400 group-hover:text-gray-600'}`;
                    }
                    if (label) {
                        label.className = `text-[11px] mt-1 transition-colors ${isParaCorrigir ? 'font-bold text-[#26247B]' : 'font-medium text-gray-500'}`;
                    }
                } else if (href.includes('para_fazer.php')) {
                    if (iconContainer) {
                        iconContainer.className = `relative px-4 py-1.5 rounded-full transition-all duration-200 ${isParaFazer ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-400 group-hover:text-gray-600'}`;
                    }
                    if (label) {
                        label.className = `text-[11px] mt-1 transition-colors ${isParaFazer ? 'font-bold text-[#26247B]' : 'font-medium text-gray-500'}`;
                    }
                }
            });
        } catch (e) {
            console.warn('Erro ao sincronizar dock:', e);
        }
    }

    // Função Principal de Navegação SPA
    async function navegarSPA(url, pushHistorico = true) {
        if (navegando) return;
        if (!ehUrlElegivel(url)) {
            window.location.href = url;
            return;
        }

        navegando = true;

        if (typeof window.iniciarBarraTopo === 'function') {
            window.iniciarBarraTopo();
        }

        const mainAtual = document.querySelector('main');
        if (mainAtual) {
            mainAtual.style.transition = 'opacity 0.08s ease';
            mainAtual.style.opacity = '0.7';
        }

        try {
            const cleanUrl = normalizarUrl(url);

            // SEMPRE busca o HTML mais recente do servidor (sem cache antigo!)
            const resp = await fetch(cleanUrl, {
                headers: {
                    'X-Requested-With': 'SPA-Turbo',
                    'Cache-Control': 'no-cache, no-store, must-revalidate',
                    'Pragma': 'no-cache'
                },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!resp.ok) {
                window.location.href = url;
                return;
            }

            const htmlResposta = await resp.text();

            // Processar novo HTML retornado pelo servidor
            const parser = new DOMParser();
            const novoDoc = parser.parseFromString(htmlResposta, 'text/html');
            const novoMain = novoDoc.querySelector('main');

            if (!novoMain || !mainAtual) {
                window.location.href = url;
                return;
            }

            // Atualizar título
            if (novoDoc.title) {
                document.title = novoDoc.title;
            }

            // Atualizar histórico
            if (pushHistorico) {
                window.history.pushState({ url: cleanUrl }, '', url);
            }

            // Substituir o conteúdo do <main> exatamente como renderizado pelo PHP
            mainAtual.innerHTML = novoMain.innerHTML;
            Array.from(novoMain.attributes).forEach(attr => {
                mainAtual.setAttribute(attr.name, attr.value);
            });
            mainAtual.style.opacity = '1';

            // Atualizar contadores e badges do drawer lateral e da barra inferior (dock) a partir do HTML fresco
            const novoDrawer = novoDoc.getElementById('drawer-menu');
            const drawerAtual = document.getElementById('drawer-menu');
            if (novoDrawer && drawerAtual) {
                drawerAtual.innerHTML = novoDrawer.innerHTML;
            }
            const novoDock = novoDoc.getElementById('barra-dock-inferior');
            const dockAtual = document.getElementById('barra-dock-inferior');
            if (novoDock && dockAtual) {
                dockAtual.innerHTML = novoDock.innerHTML;
            }

            // Rolar ao topo
            window.scrollTo({ top: 0, behavior: 'instant' });

            // Sincronizar dock móvel se aplicável
            sincronizarDockMobile(url);

            // Fechar menus abertos
            if (typeof window.fecharTodosMenusHeader === 'function') {
                window.fecharTodosMenusHeader();
            }
            const drawer = document.getElementById('drawer-menu');
            if (drawer && !drawer.classList.contains('-translate-x-full')) {
                if (typeof window.toggleSidebar === 'function') {
                    window.toggleSidebar();
                }
            }

            // Reexecutar scripts específicos da nova tela
            reexecutarScripts(mainAtual);

            // Disparar eventos
            window.dispatchEvent(new Event('app:navigated'));
            window.dispatchEvent(new Event('DOMContentLoaded'));

        } catch (err) {
            console.error('[SPA Navigation] Erro, caindo para navegação normal:', err);
            window.location.href = url;
        } finally {
            navegando = false;
            if (typeof window.finalizarBarraTopo === 'function') {
                window.finalizarBarraTopo();
            }
        }
    }

    // Interceptar cliques em links internos e cards
    document.addEventListener('click', function (e) {
        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        // 1. Links <a> internos têm prioridade máxima de navegação SPA
        const link = e.target.closest('a');
        if (link) {
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
            if (link.hasAttribute('download') || link.target === '_blank' || link.hasAttribute('data-no-spa')) return;

            if (ehUrlElegivel(link.href)) {
                e.preventDefault();
                e.stopPropagation();
                navegarSPA(link.href);
            }
            return;
        }

        // 2. Elementos interativos (botões, formulários, inputs) não devem disparar clique do card pai
        if (e.target.closest('button') || e.target.closest('form') || e.target.closest('input') || e.target.closest('select') || e.target.closest('textarea')) {
            return;
        }

        // 3. Caso card de turma com data-spa-url (clique na área livre do card)
        const cardSpa = e.target.closest('[data-spa-url]');
        if (cardSpa) {
            const urlCard = cardSpa.getAttribute('data-spa-url');
            if (urlCard && ehUrlElegivel(urlCard)) {
                e.preventDefault();
                navegarSPA(urlCard);
            }
        }
    });

    // Suporte aos botões Voltar / Avançar
    window.addEventListener('popstate', function () {
        navegarSPA(window.location.href, false);
    });

    window.spaNavegar = navegarSPA;
})();
