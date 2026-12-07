<?php
/**
 * ==============================================================================
 * SulaClass - Diálogo Global Personalizado (Confirmações e Alertas)
 * ==============================================================================
 * Substitui os popups nativos do navegador (confirm e alert) por um modal
 * moderno, elegante e responsivo, alinhado com o design system do SulaClass.
 */
?>
<!-- MODAL DE DIÁLOGO GLOBAL PERSONALIZADO -->
<div id="sula-modal-dialog-global" 
     class="fixed inset-0 z-[9999] items-center justify-center p-3 sm:p-4 bg-black/50 backdrop-blur-sm transition-all duration-200" 
     style="display: none; opacity: 0; -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px);" 
     role="dialog" 
     aria-modal="true" 
     onclick="if(event.target === this) window._sulaDialogCancelar()">
    
    <div id="sula-dialog-card" 
         class="bg-white rounded-2xl sm:rounded-3xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-gray-100 flex flex-col items-center text-center transform scale-95 transition-all duration-200 max-h-[92vh] overflow-y-auto" 
         onclick="event.stopPropagation()">
        
        <!-- Ícone Temático com Halo Colorido -->
        <div id="sula-dialog-icone-box" class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl mb-4 transition-all">
            <i id="sula-dialog-icone" class="fa-solid fa-triangle-exclamation"></i>
        </div>

        <!-- Título -->
        <h3 id="sula-dialog-titulo" class="text-base sm:text-lg font-bold text-gray-900 font-google leading-snug">
            Confirmar Ação
        </h3>

        <!-- Mensagem Descritiva -->
        <p id="sula-dialog-mensagem" class="text-xs sm:text-sm text-gray-500 font-google mt-2 leading-relaxed whitespace-pre-line break-words max-h-60 overflow-y-auto px-1">
            Deseja realmente prosseguir com esta operação?
        </p>

        <!-- Botões de Ação -->
        <div class="flex items-center justify-center gap-2.5 w-full mt-6 font-google">
            <button type="button" 
                    id="sula-dialog-btn-cancelar" 
                    onclick="window._sulaDialogCancelar()" 
                    class="flex-1 py-2.5 px-4 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-semibold transition-all shadow-2xs active:scale-95">
                Cancelar
            </button>
            <button type="button" 
                    id="sula-dialog-btn-confirmar" 
                    onclick="window._sulaDialogConfirmar()" 
                    class="flex-1 py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-all shadow-xs active:scale-95">
                Confirmar
            </button>
        </div>

    </div>
</div>

<script>
(function() {
    'use strict';

    let dialogResolveAtual = null;

    /**
     * Exibe o modal de confirmação personalizado do SulaClass.
     * Retorna uma Promise que resolve com `true` (Confirmar) ou `false` (Cancelar).
     *
     * @param {Object|string} opcoes { titulo, mensagem, tipo, textoConfirmar, textoCancelar, icone }
     * Tipos suportados: 'perigo' (padrão p/ exclusões), 'aviso', 'sucesso', 'info'
     */
    window.confirmarAcao = function(opcoes) {
        return new Promise((resolve) => {
            if (typeof opcoes === 'string') {
                opcoes = { mensagem: opcoes };
            }
            opcoes = opcoes || {};

            const modal = document.getElementById('sula-modal-dialog-global');
            const card = document.getElementById('sula-dialog-card');
            const titEl = document.getElementById('sula-dialog-titulo');
            const msgEl = document.getElementById('sula-dialog-mensagem');
            const iconeBox = document.getElementById('sula-dialog-icone-box');
            const icone = document.getElementById('sula-dialog-icone');
            const btnCanc = document.getElementById('sula-dialog-btn-cancelar');
            const btnConf = document.getElementById('sula-dialog-btn-confirmar');

            if (!modal || !card) {
                // Fallback seguro caso o DOM não tenha sido carregado
                resolve(window.confirm(opcoes.mensagem || 'Deseja confirmar esta ação?'));
                return;
            }

            // Detectar automaticamente o tipo de ação pela mensagem se não especificado
            const msg = (opcoes.mensagem || '').trim();
            const ehExclusao = /excluir|remover|deletar|apagar/i.test(msg);
            const ehAviso = /bloquear|restringir|arquivar|cancelar|atenção/i.test(msg);

            const tipo = opcoes.tipo || (ehExclusao ? 'perigo' : (ehAviso ? 'aviso' : 'info'));

            // Título padrão inteligente
            let titulo = opcoes.titulo;
            if (!titulo) {
                if (tipo === 'perigo') {
                    if (/comentário/i.test(msg)) titulo = 'Excluir comentário?';
                    else if (/aluno/i.test(msg)) titulo = 'Remover aluno da turma?';
                    else if (/docente/i.test(msg)) titulo = 'Remover docente?';
                    else if (/tópico/i.test(msg)) titulo = 'Excluir tópico?';
                    else if (/atividade/i.test(msg)) titulo = 'Excluir atividade?';
                    else if (/turma/i.test(msg)) titulo = 'Excluir turma?';
                    else titulo = 'Confirmar Exclusão';
                } else if (tipo === 'aviso') {
                    titulo = /arquivar/i.test(msg) ? 'Arquivar Turma?' : 'Atenção';
                } else if (tipo === 'sucesso') {
                    titulo = 'Sucesso!';
                } else {
                    titulo = 'Confirmar Ação';
                }
            }

            titEl.textContent = titulo;
            msgEl.textContent = msg || 'Deseja confirmar esta operação?';

            // Configurar botões
            const apenasAlerta = !!opcoes.apenasAlerta;
            btnCanc.style.display = apenasAlerta ? 'none' : 'block';
            btnCanc.textContent = opcoes.textoCancelar || 'Cancelar';

            let txtConf = opcoes.textoConfirmar;
            if (!txtConf) {
                if (apenasAlerta) {
                    txtConf = 'Entendi';
                } else if (tipo === 'perigo') {
                    txtConf = /aluno|docente/i.test(msg) ? 'Remover' : 'Excluir';
                } else if (tipo === 'aviso') {
                    txtConf = /arquivar/i.test(msg) ? 'Arquivar' : 'Continuar';
                } else {
                    txtConf = 'Confirmar';
                }
            }
            btnConf.textContent = txtConf;

            // Configurar estilização visual pelo tipo
            iconeBox.className = 'w-14 h-14 rounded-2xl flex items-center justify-center text-2xl mb-4 transition-all ring-4 ';
            btnConf.className = 'flex-1 py-2.5 px-4 rounded-xl text-white text-xs font-bold transition-all shadow-xs active:scale-95 ';

            if (tipo === 'perigo') {
                iconeBox.classList.add('bg-red-50', 'text-red-600', 'border', 'border-red-200/80', 'ring-red-100/70');
                icone.className = 'fa-solid ' + (opcoes.icone || (ehExclusao ? 'fa-trash-can' : 'fa-triangle-exclamation'));
                btnConf.classList.add('bg-red-600', 'hover:bg-red-700');
            } else if (tipo === 'aviso') {
                iconeBox.classList.add('bg-amber-50', 'text-amber-600', 'border', 'border-amber-200/80', 'ring-amber-100/70');
                icone.className = 'fa-solid ' + (opcoes.icone || 'fa-circle-exclamation');
                btnConf.classList.add('bg-amber-600', 'hover:bg-amber-700');
            } else if (tipo === 'sucesso') {
                iconeBox.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200/80', 'ring-emerald-100/70');
                icone.className = 'fa-solid ' + (opcoes.icone || 'fa-circle-check');
                btnConf.classList.add('bg-emerald-700', 'hover:bg-emerald-800');
            } else {
                iconeBox.classList.add('bg-indigo-50', 'text-[#26247B]', 'border', 'border-indigo-200/80', 'ring-indigo-100/70');
                icone.className = 'fa-solid ' + (opcoes.icone || 'fa-circle-question');
                btnConf.classList.add('bg-[#26247B]', 'hover:bg-[#1C1A5E]');
            }

            // Armazena a Promise
            dialogResolveAtual = resolve;

            // Animação de entrada
            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                card.classList.remove('scale-95');
                card.classList.add('scale-100');
                btnConf.focus();
            });
        });
    };

    /**
     * Fecha o modal com resolução
     */
    function fecharModal(resultado) {
        const modal = document.getElementById('sula-modal-dialog-global');
        const card = document.getElementById('sula-dialog-card');
        if (!modal || !card) return;

        modal.style.opacity = '0';
        card.classList.remove('scale-100');
        card.classList.add('scale-95');

        setTimeout(() => {
            modal.style.display = 'none';
            if (typeof dialogResolveAtual === 'function') {
                const cb = dialogResolveAtual;
                dialogResolveAtual = null;
                cb(resultado);
            }
        }, 180);
    }

    window._sulaDialogConfirmar = function() {
        fecharModal(true);
    };

    window._sulaDialogCancelar = function() {
        fecharModal(false);
    };

    /**
     * Exibe um alerta personalizado no lugar do alert() padrão.
     */
    window.alertaAcao = function(mensagem, titulo = 'Aviso do Sistema', tipo = 'aviso') {
        return window.confirmarAcao({
            titulo: titulo,
            mensagem: mensagem,
            tipo: tipo,
            apenasAlerta: true,
            textoConfirmar: 'Entendi'
        });
    };

    // Substituir o window.alert nativo para que qualquer chamada em todo o sistema use o modal bonito
    window.alert = function(msg) {
        return window.alertaAcao(msg, 'Aviso do Sistema', 'aviso');
    };

    // Suporte ao teclado (Escape para Cancelar, Enter para Confirmar)
    window.addEventListener('keydown', function(e) {
        const modal = document.getElementById('sula-modal-dialog-global');
        if (modal && modal.style.display === 'flex') {
            if (e.key === 'Escape') {
                e.preventDefault();
                window._sulaDialogCancelar();
            } else if (e.key === 'Enter') {
                const btnConf = document.getElementById('sula-dialog-btn-confirmar');
                if (btnConf && document.activeElement !== document.getElementById('sula-dialog-btn-cancelar')) {
                    e.preventDefault();
                    window._sulaDialogConfirmar();
                }
            }
        }
    });

    /**
     * Interceptador Global em Fase de Captura para Formulários HTML que usam onsubmit="return confirm(...)"
     * Transforma automaticamente qualquer tela existente em diálogo personalizado sem quebrar nada.
     */
    document.addEventListener('submit', function(e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;

        // Se o formulário já foi aprovado pelo diálogo do SulaClass, libera a submissão
        if (form.dataset.sulaConfirmado === '1') {
            form.dataset.sulaConfirmado = '';
            return;
        }

        const onsubmitAttr = form.getAttribute('onsubmit');
        const dataConfirm = form.getAttribute('data-confirm');

        if (onsubmitAttr && onsubmitAttr.includes('confirm(')) {
            e.preventDefault();
            e.stopImmediatePropagation();

            // Extrai a mensagem de dentro do confirm('...')
            let msg = 'Deseja realmente confirmar esta ação?';
            const match = onsubmitAttr.match(/confirm\(\s*(?:'([^']*)'|"([^"]*)"|`([^`]*)`)\s*\)/);
            if (match) {
                msg = match[1] || match[2] || match[3] || msg;
            }

            const ehExclusao = /excluir|remover|deletar|apagar/i.test(msg);
            const ehAviso = /bloquear|restringir|arquivar|cancelar|atenção/i.test(msg);
            const tipo = ehExclusao ? 'perigo' : (ehAviso ? 'aviso' : 'info');

            let titulo = 'Confirmar Ação';
            if (ehExclusao) {
                if (/comentário/i.test(msg)) titulo = 'Excluir comentário?';
                else if (/aluno/i.test(msg)) titulo = 'Remover aluno da turma?';
                else if (/docente/i.test(msg)) titulo = 'Remover docente?';
                else if (/tópico/i.test(msg)) titulo = 'Excluir tópico?';
                else if (/turma/i.test(msg)) titulo = 'Excluir turma?';
                else titulo = 'Confirmar Exclusão';
            } else if (/lembrete/i.test(msg)) {
                titulo = 'Enviar Lembrete por E-mail?';
            }

            window.confirmarAcao({
                titulo: titulo,
                mensagem: msg.replace(/\\'/g, "'").replace(/\\"/g, '"'),
                tipo: tipo,
                textoConfirmar: ehExclusao ? 'Sim, Excluir' : (/lembrete/i.test(msg) ? 'Enviar' : 'Confirmar')
            }).then(confirmado => {
                if (confirmado) {
                    form.dataset.sulaConfirmado = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }
            });
            return false;
        } else if (dataConfirm) {
            e.preventDefault();
            e.stopImmediatePropagation();

            const ehExclusao = /excluir|remover|deletar|apagar/i.test(dataConfirm);
            window.confirmarAcao({
                titulo: ehExclusao ? 'Confirmar Exclusão' : 'Confirmar Ação',
                mensagem: dataConfirm,
                tipo: ehExclusao ? 'perigo' : 'info'
            }).then(confirmado => {
                if (confirmado) {
                    form.dataset.sulaConfirmado = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }
            });
            return false;
        }
    }, true);

})();
</script>

