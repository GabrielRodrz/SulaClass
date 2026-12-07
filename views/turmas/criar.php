<?php
$tituloPagina = "Criar turma - SulaClass";
require VIEWS_PATH . '/layout/header.php';

$sigaaOnline = $sigaaOnline ?? false;
$periodoVigente = $periodoVigente ?? ['ano' => (int)date('Y'), 'periodo' => 2, 'rotulo' => date('Y') . '.2'];
$turmasSigaaDocente = $turmasSigaaDocente ?? [];
$temTurmasDocente = !empty($turmasSigaaDocente);
$ehAdmin = (!empty($usuarioAtual) && $usuarioAtual['tipo'] === 'ADMIN');
$rotuloAba = $ehAdmin ? 'Turmas Acadêmicas' : 'Minhas Turmas';
$tituloPadrao = $ehAdmin 
    ? 'Disciplinas disponíveis no Sistema Acadêmico (Período ' . htmlspecialchars($periodoVigente['rotulo']) . ')' 
    : 'Suas turmas no Sistema Acadêmico (Período ' . htmlspecialchars($periodoVigente['rotulo']) . ')';
?>

<div class="min-h-[calc(100vh-120px)] flex flex-col justify-center items-center px-3 sm:px-6 py-4 sm:py-6">

    <div class="w-full max-w-4xl xl:max-w-5xl transition-all">
        <!-- Card de Criação de Turma UEMASUL -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        
        <!-- Cabeçalho Principal -->
        <div class="px-4 sm:px-6 py-3.5 sm:py-5 border-b border-gray-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-base">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-medium text-gray-800 font-google leading-tight">
                        Criar turma
                    </h1>
                    <p class="text-[11px] text-gray-500 font-google">
                        SulaClass • Ambiente Virtual de Aprendizagem & RNP
                    </p>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/index.php" class="w-9 h-9 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors" title="Fechar">
                <i class="fa-solid fa-xmark text-lg"></i>
            </a>
        </div>

        <?php if (!empty($_GET['erro'])): ?>
            <div class="mx-4 sm:mx-6 mt-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-sm flex-shrink-0"></i>
                <span><?= htmlspecialchars($_GET['erro']) ?></span>
            </div>
        <?php endif; ?>

        <!-- Abas de Modo de Criação -->
        <div class="px-4 sm:px-6 pt-3 border-b border-gray-100 bg-gray-50/60 flex items-center gap-2 overflow-x-auto no-scrollbar touch-pan-x whitespace-nowrap">
            <button type="button" id="tab-btn-sigaa" onclick="alternarModoCriacao('sigaa')"
                class="px-4 py-2.5 text-xs font-semibold rounded-t-xl transition-all border-b-2 flex items-center gap-2 font-google text-emerald-800 border-emerald-700 bg-white shadow-2xs">
                <i class="fa-solid fa-chalkboard-user text-emerald-600"></i>
                <span><?= $rotuloAba ?> (Período <?= htmlspecialchars($periodoVigente['rotulo']) ?>)</span>
                <?php if ($temTurmasDocente): ?>
                    <span id="badge-contador-turmas-tab" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <?= count($turmasSigaaDocente) ?>
                    </span>
                <?php endif; ?>
            </button>

            <button type="button" id="tab-btn-livre" onclick="alternarModoCriacao('livre')"
                class="px-4 py-2.5 text-xs font-semibold rounded-t-xl transition-all border-b-2 flex items-center gap-2 font-google text-gray-500 border-transparent hover:text-gray-700 hover:bg-gray-100/60">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>Turma Livre (Personalizada)</span>
            </button>
        </div>

        <!-- ========================================================================= -->
        <!-- PAINEL 1: TURMAS ACADÊMICAS (AUTOMAÇÃO COMPLETA COM ALUNOS E TITULAR) -->
        <!-- ========================================================================= -->
        <div id="painel-sigaa" class="p-4 sm:p-6 space-y-4">
            <?php if (!$sigaaOnline): ?>
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                    <div class="flex items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 text-sm flex-shrink-0"></i>
                        <div>
                            <p class="font-semibold mb-1">Acesso ao Sistema Acadêmico indisponível no momento</p>
                            <p class="text-amber-700 leading-relaxed">
                                A sincronização automática com a base acadêmica não pôde ser estabelecida neste instante. Você pode prosseguir criando sua turma manualmente pela aba <strong>Turma Livre</strong> ao lado ou tentar sincronizar novamente.
                            </p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <button type="button" onclick="sincronizarTurmasSigaa()" class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg font-medium text-[11px] transition-colors flex items-center gap-1.5">
                                    <i class="fa-solid fa-arrows-rotate"></i>
                                    <span>Tentar Reconectar</span>
                                </button>
                                <button type="button" onclick="alternarModoCriacao('livre')" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-medium text-[11px] transition-colors">
                                    Ir para Turma Livre
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- ============================================================= -->
                <!-- PASSO 1: SELEÇÃO DA TURMA ACADÊMICA                           -->
                <!-- ============================================================= -->
                <div id="sigaa-passo-selecao" class="space-y-4">
                    <!-- Barra de Status e Botão de Sincronização em Tempo Real -->
                    <div class="p-3 rounded-xl bg-teal-50/70 border border-teal-200 text-teal-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-teal-600 text-white flex items-center justify-center font-bold flex-shrink-0 shadow-2xs text-xs">
                                <i class="fa-solid fa-sync"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-semibold text-gray-800">Período Letivo Vigente:</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-bold text-white bg-teal-700 text-[11px]">
                                        <?= htmlspecialchars($periodoVigente['rotulo']) ?>
                                    </span>
                                    <?php if ($ehAdmin): ?>
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded font-bold text-amber-800 bg-amber-100 text-[10px] border border-amber-200">
                                            Modo Administrador Geral
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-teal-700 text-[11px] block mt-0.5 truncate">
                                    O docente oficial torna-se titular da turma e todos os alunos matriculados entram automaticamente.
                                </span>
                            </div>
                        </div>

                        <!-- Botão de Sincronização em Tempo Real -->
                        <div class="flex-shrink-0">
                            <button type="button" id="btn-sincronizar-sigaa" onclick="sincronizarTurmasSigaa()"
                                class="w-full sm:w-auto px-3.5 py-2 bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-semibold shadow-2xs transition-all flex items-center justify-center gap-1.5 font-google active:scale-95"
                                title="Recarregar turmas cadastradas recentemente">
                                <i class="fa-solid fa-arrows-rotate" id="icone-btn-sincronizar"></i>
                                <span id="texto-btn-sincronizar">Sincronizar Turmas</span>
                            </button>
                        </div>
                    </div>

                    <!-- Toast de Feedback da Sincronização -->
                    <div id="toast-sincronizacao" class="hidden p-3 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-900 text-xs flex items-center justify-between transition-all">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                            <span id="mensagem-toast-sincronizacao">Turmas sincronizadas com sucesso!</span>
                        </div>
                        <button type="button" onclick="fecharToastSync()" class="text-emerald-700 hover:text-emerald-900 p-0.5">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <!-- Filtros e Barra de Pesquisa Lado a Lado (Aproveitamento Total da Tela) -->
                    <div class="grid grid-cols-1 <?= ($ehAdmin && !empty($docentesDisponiveis)) ? 'md:grid-cols-12' : '' ?> gap-3 items-end">
                        <?php if ($ehAdmin && !empty($docentesDisponiveis)): ?>
                            <!-- Filtro de Docente para o Administrador Geral (5 colunas) -->
                            <div class="md:col-span-5">
                                <label for="filtro-docente-admin" class="block text-xs font-medium text-gray-700 font-google mb-1">
                                    Filtrar turmas por docente:
                                </label>
                                <select id="filtro-docente-admin" onchange="aoTrocarDocenteFiltro(this.value)"
                                    class="w-full px-3 py-2 text-xs sm:text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all bg-white font-google">
                                    <option value="">-- Todas as turmas ofertadas (<?= htmlspecialchars($periodoVigente['rotulo']) ?>) --</option>
                                    <?php foreach ($docentesDisponiveis as $doc): ?>
                                        <option value="<?= htmlspecialchars($doc['email']) ?>">
                                            <?= htmlspecialchars($doc['nome']) ?> (<?= htmlspecialchars($doc['email']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <!-- Campo de Pesquisa em Tempo Real (7 colunas) -->
                        <div class="<?= ($ehAdmin && !empty($docentesDisponiveis)) ? 'md:col-span-7' : 'w-full' ?>">
                            <label for="campo-busca-sigaa" class="block text-xs font-medium text-gray-700 font-google mb-1">
                                Pesquisar disciplina, código ou professor (Período <?= htmlspecialchars($periodoVigente['rotulo']) ?>):
                            </label>
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                                <input type="text" id="campo-busca-sigaa" placeholder="Digite o nome da disciplina, código ou professor..."
                                    class="w-full pl-8 pr-16 py-2 text-xs sm:text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all placeholder:text-gray-400 font-google"
                                    onkeyup="aoDigitarBuscaSigaa(event)">
                                <button type="button" id="btn-limpar-busca-sigaa" onclick="limparBuscaSigaa()"
                                    class="hidden absolute right-2 top-1/2 -translate-y-1/2 px-2 py-0.5 text-[11px] text-gray-400 hover:text-gray-600 rounded">
                                    <i class="fa-solid fa-circle-xmark"></i> Limpar
                                </button>
                            </div>
                            <div id="status-busca-sigaa" class="hidden text-[11px] text-gray-500 mt-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-spinner fa-spin text-emerald-600"></i>
                                <span>Consultando turmas no sistema acadêmico...</span>
                            </div>
                        </div>
                    </div>

                    <!-- Lista ÚNICA de Turmas do SIGAA (Geral ou Resultado de Busca) -->
                    <div id="container-minhas-turmas" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-semibold text-gray-700 uppercase tracking-wider font-google flex items-center gap-1.5">
                                <i class="fa-solid fa-chalkboard-user text-emerald-700"></i>
                                <span id="titulo-secao-turmas"><?= $tituloPadrao ?></span>
                            </h4>
                            <div class="flex items-center gap-2">
                                <span id="contador-turmas-texto" class="text-[11px] font-medium text-gray-500">
                                    <?= count($turmasSigaaDocente) ?> turma(s)
                                </span>
                                <button type="button" id="btn-voltar-todas" onclick="limparBuscaSigaa()" class="hidden text-[11px] font-semibold text-emerald-700 hover:underline">
                                    Ver todas
                                </button>
                            </div>
                        </div>

                        <div id="lista-turmas-docente">
                            <?php if (empty($turmasSigaaDocente)): ?>
                                <div id="card-sem-turmas" class="p-6 rounded-xl border border-dashed border-gray-200 bg-gray-50/50 text-center space-y-2">
                                    <i class="fa-solid fa-folder-open text-gray-300 text-2xl"></i>
                                    <p class="text-xs text-gray-600 font-medium">
                                        Nenhuma turma encontrada no momento. Clique no botão <strong>Sincronizar Turmas</strong> acima para carregar turmas.
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="grid grid-cols-1 gap-2.5 max-h-[380px] lg:max-h-[440px] overflow-y-auto pr-1" id="grid-cards-turmas">
                                    <?php foreach ($turmasSigaaDocente as $t): ?>
                                        <?php
                                            $jaImportada = !empty($t['ja_importada']);
                                            $jsonDadosTurma = htmlspecialchars(json_encode($t, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <div class="p-3.5 rounded-xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3 <?= $jaImportada ? 'bg-gray-50/80 border-gray-200' : 'bg-white border-gray-200 hover:border-emerald-500 hover:shadow-xs' ?>">
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex items-center flex-wrap gap-1.5">
                                                    <span class="text-xs sm:text-sm font-bold text-gray-800 font-google">
                                                        <?= htmlspecialchars($t['nome_disciplina']) ?>
                                                    </span>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        Turma <?= htmlspecialchars($t['codigo_turma']) ?>
                                                    </span>
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-600">
                                                        <?= htmlspecialchars($t['codigo_disciplina']) ?>
                                                    </span>
                                                    <?php if (!empty($t['ch_total'])): ?>
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700">
                                                            <?= htmlspecialchars($t['ch_total']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="text-[11px] text-gray-500 flex flex-wrap items-center gap-x-3 gap-y-1">
                                                    <?php if (!empty($t['docente_nome'])): ?>
                                                        <span class="font-medium text-gray-700">
                                                            <i class="fa-solid fa-user-tie text-emerald-700 mr-1"></i><?= htmlspecialchars($t['docente_nome']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($t['descricao_horario'])): ?>
                                                        <span><i class="fa-regular fa-clock text-gray-400 mr-1"></i><?= htmlspecialchars($t['descricao_horario']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($t['local'])): ?>
                                                        <span><i class="fa-solid fa-location-dot text-gray-400 mr-1"></i><?= htmlspecialchars($t['local']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($t['unidade_academica'])): ?>
                                                        <span><i class="fa-regular fa-building text-gray-400 mr-1"></i><?= htmlspecialchars($t['unidade_academica']) ?></span>
                                                    <?php endif; ?>
                                                    <span class="text-emerald-800 font-semibold">
                                                        <i class="fa-solid fa-users text-emerald-600 mr-1"></i><strong><?= (int)$t['total_alunos'] ?></strong> discentes matriculados
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="flex-shrink-0">
                                                <?php if ($jaImportada): ?>
                                                    <div class="flex items-center gap-2">
                                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                                            <i class="fa-solid fa-check-circle"></i> Já criada
                                                        </span>
                                                        <a href="<?= BASE_URL ?>/turma.php?id=<?= (int)$t['sulaclass_turma_id'] ?>"
                                                            class="px-3 py-1.5 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                                            Acessar
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <button type="button" onclick='selecionarTurmaSigaa(<?= $jsonDadosTurma ?>)'
                                                        class="w-full sm:w-auto px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-2xs transition-all font-google flex items-center justify-center gap-1.5 active:scale-95">
                                                        <i class="fa-solid fa-check"></i>
                                                        <span>Selecionar Turma</span>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ============================================================= -->
                <!-- PASSO 2: CONFIRMAÇÃO DA TURMA (SUBSTITUI A LISTAGEM SEM ROLAGEM) -->
                <!-- ============================================================= -->
                <div id="sigaa-passo-confirmacao" class="hidden space-y-4">
                    <!-- Barra Superior com Ação de Voltar -->
                    <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-gray-100">
                        <button type="button" onclick="cancelarSelecaoSigaa()"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold font-google transition-all active:scale-95"
                            title="Voltar para a lista e escolher outra turma">
                            <i class="fa-solid fa-arrow-left"></i>
                            <span>Voltar para a lista de turmas</span>
                        </button>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase bg-emerald-700 text-white tracking-wider shadow-2xs">
                            <i class="fa-solid fa-circle-check"></i> Turma Selecionada para Criação
                        </span>
                    </div>

                    <!-- Card Verde Elegante com Resumo Completo -->
                    <div class="p-5 sm:p-6 rounded-2xl bg-emerald-50/60 border-2 border-emerald-500/40 space-y-4 shadow-xs">
                        <div>
                            <h3 id="confirma-nome-disciplina" class="text-base sm:text-xl font-bold text-gray-900 font-google leading-tight"></h3>
                            <p id="confirma-detalhes-codigo" class="text-xs text-gray-600 font-google mt-1"></p>
                        </div>

                        <!-- 4 Blocos em Grid Responsivo (Lado a Lado no Desktop) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-white p-4 rounded-xl border border-emerald-200 text-xs">
                            <div class="space-y-1">
                                <span class="text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Docente Titular (Oficial):</span>
                                <span id="confirma-docente" class="font-semibold text-gray-900 block leading-snug"></span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Alunos Matriculados:</span>
                                <span id="confirma-total-alunos" class="font-bold text-emerald-800 block text-sm"></span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Horário / Local:</span>
                                <span id="confirma-horario-local" class="text-gray-700 block leading-snug"></span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-gray-400 block text-[10px] uppercase font-bold tracking-wider">Curso / Unidade:</span>
                                <span id="confirma-curso" class="text-gray-700 block leading-snug"></span>
                            </div>
                        </div>

                        <!-- Prévia dos Alunos (Sanfonada) -->
                        <div>
                            <button type="button" onclick="togglePreviaAlunos()" class="text-xs font-semibold text-emerald-800 hover:text-emerald-950 inline-flex items-center gap-1.5 font-google bg-emerald-100/60 hover:bg-emerald-100 px-3 py-1.5 rounded-lg border border-emerald-200 transition-colors">
                                <i class="fa-solid fa-users"></i>
                                <span id="btn-previa-alunos-label">Ver lista completa de discentes</span>
                                <i class="fa-solid fa-chevron-down text-[10px] ml-1" id="icone-chevron-previa"></i>
                            </button>

                            <div id="previa-alunos-container" class="hidden mt-3 p-3 bg-white rounded-xl border border-emerald-200/80">
                                <div id="previa-alunos-carregando" class="text-xs text-gray-500 py-2 flex items-center gap-2">
                                    <i class="fa-solid fa-spinner fa-spin text-emerald-700"></i>
                                    <span>Carregando discentes da turma...</span>
                                </div>
                                <div id="previa-alunos-lista" class="max-h-56 overflow-y-auto space-y-1.5 pr-1 divide-y divide-gray-100 text-xs"></div>
                            </div>
                        </div>

                        <!-- Formulário de Envio com Botão de Ação Destacado -->
                        <form action="<?= BASE_URL ?>/criar_turma.php" method="POST" id="form-sigaa" class="pt-2">
                            <input type="hidden" name="origem" value="sigaa">
                            <input type="hidden" name="sigaa_id_turma" id="input-sigaa-id-turma" value="">
                            <input type="hidden" name="nome" id="input-sigaa-nome" value="">
                            <input type="hidden" name="descricao" id="input-sigaa-descricao" value="">
                            <input type="hidden" name="sala_fisica" id="input-sigaa-sala-fisica" value="">
                            <input type="hidden" name="cor_tema" id="input-sigaa-cor-tema" value="institucional">
                            <input type="hidden" name="tipo_provisionamento" value="AUTOMATICO_FILA">
                            <?php if ($ehAdmin): ?>
                                <input type="hidden" name="professor_id" id="input-sigaa-professor-id" value="<?= (int)$usuarioAtual['id'] ?>">
                            <?php endif; ?>

                            <div class="flex items-center justify-between gap-3 pt-3 border-t border-emerald-200/70">
                                <button type="button" onclick="cancelarSelecaoSigaa()"
                                    class="px-4 py-2 text-xs font-semibold text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-xl transition-colors font-google flex items-center gap-1.5">
                                    <i class="fa-solid fa-arrow-left text-[11px]"></i>
                                    <span>Voltar e escolher outra</span>
                                </button>
                                <button type="submit" id="btn-submit-sigaa"
                                    class="px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md transition-all font-google flex items-center gap-2 active:scale-95">
                                    <i class="fa-solid fa-bolt"></i>
                                    <span>Criar Turma com Alunos Matriculados</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- ========================================================================= -->
        <!-- PAINEL 2: TURMA LIVRE (PERSONALIZADA / MANUAL) -->
        <!-- ========================================================================= -->
        <div id="painel-livre" class="hidden p-4 sm:p-6 space-y-5">
            <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-200 text-blue-900 text-xs flex items-center gap-2.5">
                <i class="fa-solid fa-circle-info text-blue-600 text-sm flex-shrink-0"></i>
                <span>Crie uma turma livre totalmente personalizada para projetos de extensão, cursos de curta duração ou disciplinas não vinculadas à grade acadêmica oficial.</span>
            </div>

            <form action="<?= BASE_URL ?>/criar_turma.php" method="POST" id="form-criar-turma-livre" class="space-y-5">
                <input type="hidden" name="origem" value="livre">
                <input type="hidden" name="sigaa_id_turma" value="">

                <!-- 1. Nome da Turma (Obrigatório) -->
                <div>
                    <label for="nome" class="block text-xs font-medium text-gray-700 font-google mb-1.5">
                        Nome da turma (obrigatório)
                    </label>
                    <input type="text" id="nome" name="nome" required placeholder="Ex: Sistemas Distribuídos e Redes"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all placeholder:text-gray-400 font-google"
                        oninput="validarFormularioLivre()" onkeyup="validarFormularioLivre()" onchange="validarFormularioLivre()" onpaste="setTimeout(validarFormularioLivre, 50)">
                </div>

                <!-- 1.1 Docente Responsável (Seleção para Administrador) -->
                <?php if ($ehAdmin && !empty($docentesDisponiveis)): ?>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="professor_id" class="block text-xs font-medium text-gray-700 font-google">
                                Docente responsável (Professor da Turma) <span class="text-emerald-700">*</span>
                            </label>
                            <a href="<?= BASE_URL ?>/gerenciar_docentes.php" target="_blank" class="text-[11px] font-medium text-emerald-700 hover:underline inline-flex items-center gap-1 font-google">
                                <i class="fa-solid fa-users-gear text-[10px]"></i>
                                <span>Gerenciar docentes</span>
                            </a>
                        </div>
                        <select id="professor_id" name="professor_id" class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all bg-white font-google">
                            <?php foreach ($docentesDisponiveis as $doc): ?>
                                <option value="<?= $doc['id'] ?>" <?= ($doc['id'] == $usuarioAtual['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($doc['nome']) ?> (<?= htmlspecialchars($doc['email']) ?>) <?= ($doc['tipo'] === 'ADMIN' ? '— Você (Admin)' : '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[11px] text-gray-500 mt-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-emerald-600 text-xs"></i>
                            <span>O docente selecionado gerenciará a turma e será vinculado automaticamente como moderador/gerente na sala do ConferênciaWeb RNP para iniciar as reuniões.</span>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- 2. Seção / Semestre -->
                <div>
                    <label for="descricao" class="block text-xs font-medium text-gray-700 font-google mb-1.5">
                        Seção / Semestre
                    </label>
                    <input type="text" id="descricao" name="descricao" placeholder="Ex: Semestre 2026.2 - Turma Noturno"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all placeholder:text-gray-400">
                </div>

                <!-- 3. Sala Física / Local -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="sala_fisica" class="block text-xs font-medium text-gray-700 font-google mb-1.5">
                            Sala física (opcional)
                        </label>
                        <input type="text" id="sala_fisica" name="sala_fisica" placeholder="Ex: Lab de Informática 02"
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all placeholder:text-gray-400">
                    </div>

                    <!-- 4. Cor do Tema -->
                    <div>
                        <label for="cor_tema" class="block text-xs font-medium text-gray-700 font-google mb-1.5">
                            Tema da turma
                        </label>
                        <select id="cor_tema" name="cor_tema" class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-gray-300 focus:ring-2 focus:ring-[#26247B] focus:border-[#26247B] outline-none transition-all bg-white font-google">
                            <option value="institucional" selected>Institucional UEMASUL (Brasão: Azul, Verde e Ouro)</option>
                            <option value="blue">Azul UEMASUL</option>
                            <option value="green">Verde UEMASUL</option>
                            <option value="gold">Dourado / Ouro UEMASUL</option>
                            <option value="red">Vermelho UEMASUL</option>
                        </select>
                    </div>
                </div>

                <!-- 5. Card de Videoconferência RNP -->
                <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/50">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center flex-shrink-0 mt-0.5 p-1.5 shadow-2xs">
                            <img src="<?= BASE_URL ?>/assets/img/conferenciaweb.png" class="w-full h-full object-contain" alt="ConferênciaWeb RNP">
                        </div>
                        <div class="flex-grow">
                            <h4 class="text-xs font-medium text-gray-800 font-google">
                                Videoconferência ConferênciaWeb RNP
                            </h4>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Uma sala privada exclusiva será criada e vinculada a esta turma automaticamente.
                            </p>

                            <!-- Botão sutil para personalizar link se desejar -->
                            <div class="mt-2">
                                <button type="button" onclick="toggleLinkPersonalizado()" class="text-xs font-medium text-emerald-800 hover:underline inline-flex items-center gap-1 font-google">
                                    <i class="fa-solid fa-sliders text-[10px]"></i>
                                    <span id="link-personalizado-label">Personalizar link da sala</span>
                                </button>
                            </div>

                            <!-- Campo discreto de link personalizado (inicialmente oculto) -->
                            <div id="campo-link-personalizado" class="hidden mt-3 pt-3 border-t border-gray-200">
                                <label for="url_manual" class="block text-[11px] font-medium text-gray-600 mb-1">
                                    Link próprio do ConferênciaWeb (opcional):
                                </label>
                                <input type="url" id="url_manual" name="url_manual" placeholder="https://conferenciaweb.rnp.br/uemasul/minha-sala"
                                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none placeholder:text-gray-400">
                                <p class="text-[10px] text-gray-400 mt-1">
                                    Deixe em branco para que a sala exclusiva da turma seja gerada automaticamente.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Input oculto para o tipo de provisionamento padrão -->
                    <input type="hidden" name="tipo_provisionamento" id="tipo_provisionamento" value="AUTOMATICO_FILA">
                </div>

                <!-- Botões de Ação do Rodapé Livre -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="<?= BASE_URL ?>/index.php" class="px-5 py-2 text-xs font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-colors font-google">
                        Cancelar
                    </a>
                    <button type="submit" id="btn-submit-livre" disabled class="px-6 py-2 bg-emerald-700 hover:bg-emerald-800 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-xs font-medium rounded-lg shadow-sm transition-all font-google">
                        Criar Turma
                    </button>
                </div>
            </form>
        </div>

    </div>

    </div>

</div>

<script>
const EH_ADMIN = <?= $ehAdmin ? 'true' : 'false' ?>;
const TITULO_PADRAO = "<?= addslashes($tituloPadrao) ?>";

// Guarda as turmas iniciais carregadas pelo servidor
let turmasPadrao = <?= json_encode($turmasSigaaDocente, JSON_UNESCAPED_UNICODE) ?> || [];

// Alternância entre as abas SIGAA e Turma Livre
function alternarModoCriacao(modo) {
    const tabSigaa = document.getElementById('tab-btn-sigaa');
    const tabLivre = document.getElementById('tab-btn-livre');
    const painelSigaa = document.getElementById('painel-sigaa');
    const painelLivre = document.getElementById('painel-livre');

    if (modo === 'sigaa') {
        painelSigaa.classList.remove('hidden');
        painelLivre.classList.add('hidden');

        tabSigaa.className = "px-4 py-2.5 text-xs font-semibold rounded-t-xl transition-all border-b-2 flex items-center gap-2 font-google text-emerald-800 border-emerald-700 bg-white shadow-2xs";
        tabLivre.className = "px-4 py-2.5 text-xs font-semibold rounded-t-xl transition-all border-b-2 flex items-center gap-2 font-google text-gray-500 border-transparent hover:text-gray-700 hover:bg-gray-100/60";
    } else {
        painelSigaa.classList.add('hidden');
        painelLivre.classList.remove('hidden');

        tabLivre.className = "px-4 py-2.5 text-xs font-semibold rounded-t-xl transition-all border-b-2 flex items-center gap-2 font-google text-emerald-800 border-emerald-700 bg-white shadow-2xs";
        tabSigaa.className = "px-4 py-2.5 text-xs font-semibold rounded-t-xl transition-all border-b-2 flex items-center gap-2 font-google text-gray-500 border-transparent hover:text-gray-700 hover:bg-gray-100/60";
        validarFormularioLivre();
    }
}

// Sincronização em tempo real das turmas com o SIGAA
async function sincronizarTurmasSigaa() {
    const icone = document.getElementById('icone-btn-sincronizar');
    const texto = document.getElementById('texto-btn-sincronizar');
    const btn = document.getElementById('btn-sincronizar-sigaa');
    
    if (icone) icone.classList.add('fa-spin');
    if (texto) texto.innerText = 'Sincronizando...';
    if (btn) btn.setAttribute('disabled', 'disabled');

    let url = `<?= BASE_URL ?>/sigaa_api.php?acao=minhas_turmas&_t=${Date.now()}`;
    const filtroDocente = document.getElementById('filtro-docente-admin');
    if (filtroDocente && filtroDocente.value) {
        url += `&docente_email=${encodeURIComponent(filtroDocente.value)}`;
    }

    try {
        const resp = await fetch(url);
        const data = await resp.json();

        if (icone) icone.classList.remove('fa-spin');
        if (texto) texto.innerText = 'Sincronizar Turmas';
        if (btn) btn.removeAttribute('disabled');

        if (!data.sucesso) {
            mostrarToastSync(data.mensagem || 'Falha ao sincronizar turmas.', true);
            return;
        }

        // Atualiza cache das turmas padrão e renderiza a lista
        turmasPadrao = data.turmas || [];
        renderizarGradeTurmas(turmasPadrao, TITULO_PADRAO);

        const total = turmasPadrao.length;
        mostrarToastSync(`✅ Sincronizado com sucesso! ${total} turma(s) encontrada(s) no período vigente (${data.periodo?.rotulo || '2026.2'}).`);

    } catch (err) {
        if (icone) icone.classList.remove('fa-spin');
        if (texto) texto.innerText = 'Sincronizar Turmas';
        if (btn) btn.removeAttribute('disabled');
        mostrarToastSync('Erro de conexão ao sincronizar com o sistema acadêmico.', true);
    }
}

// Filtro de docente para o administrador
function aoTrocarDocenteFiltro(emailDocente) {
    limparBuscaSigaa(false);
    sincronizarTurmasSigaa();
}

function mostrarToastSync(msg, ehErro = false) {
    const toast = document.getElementById('toast-sincronizacao');
    const txt = document.getElementById('mensagem-toast-sincronizacao');
    if (!toast || !txt) return;

    txt.innerText = msg;
    if (ehErro) {
        toast.className = "p-3 rounded-xl bg-red-100 border border-red-300 text-red-900 text-xs flex items-center justify-between transition-all";
    } else {
        toast.className = "p-3 rounded-xl bg-emerald-100 border border-emerald-300 text-emerald-900 text-xs flex items-center justify-between transition-all";
    }
    toast.classList.remove('hidden');

    setTimeout(() => {
        fecharToastSync();
    }, 6000);
}

function fecharToastSync() {
    const toast = document.getElementById('toast-sincronizacao');
    if (toast) toast.classList.add('hidden');
}

// Renderiza a lista de cards de turmas dinamicamente (ÚNICA LISTA)
function renderizarGradeTurmas(turmas, titulo) {
    const container = document.getElementById('lista-turmas-docente');
    const contador = document.getElementById('contador-turmas-texto');
    const badgeTab = document.getElementById('badge-contador-turmas-tab');
    const elTitulo = document.getElementById('titulo-secao-turmas');
    const btnVoltarTodas = document.getElementById('btn-voltar-todas');

    if (elTitulo && titulo) elTitulo.innerText = titulo;
    if (contador) contador.innerText = `${turmas.length} turma(s)`;
    if (badgeTab && !titulo.includes('pesquisa')) badgeTab.innerText = turmas.length;

    // Se estiver exibindo resultado de busca, exibe o link "Ver todas"
    if (btnVoltarTodas) {
        if (titulo && titulo.includes('pesquisa')) {
            btnVoltarTodas.classList.remove('hidden');
        } else {
            btnVoltarTodas.classList.add('hidden');
        }
    }

    if (!container) return;

    if (turmas.length === 0) {
        container.innerHTML = `
            <div class="p-6 rounded-xl border border-dashed border-gray-200 bg-gray-50/50 text-center space-y-2">
                <i class="fa-solid fa-folder-open text-gray-300 text-2xl"></i>
                <p class="text-xs text-gray-600 font-medium">Nenhuma turma encontrada para o critério informado.</p>
                <button type="button" onclick="limparBuscaSigaa()" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Ver todas as disciplinas do período
                </button>
            </div>
        `;
        return;
    }

    container.innerHTML = `
        <div class="grid grid-cols-1 gap-2.5 max-h-[380px] lg:max-h-[440px] overflow-y-auto pr-1" id="grid-cards-turmas">
            ${turmas.map(t => {
                const jaImportada = Boolean(t.ja_importada);
                const jsonStr = escapeHtml(JSON.stringify(t));
                return `
                    <div class="p-3.5 rounded-xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3 ${jaImportada ? 'bg-gray-50/80 border-gray-200' : 'bg-white border-gray-200 hover:border-emerald-500 hover:shadow-xs'}">
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center flex-wrap gap-1.5">
                                <span class="text-xs sm:text-sm font-bold text-gray-800 font-google">${escapeHtml(t.nome_disciplina)}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Turma ${escapeHtml(t.codigo_turma)}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-600">${escapeHtml(t.codigo_disciplina)}</span>
                                ${t.ch_total ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-50 text-blue-700">${escapeHtml(t.ch_total)}</span>` : ''}
                            </div>
                            <div class="text-[11px] text-gray-500 flex flex-wrap items-center gap-x-3 gap-y-1">
                                ${t.docente_nome ? `<span class="font-medium text-gray-700"><i class="fa-solid fa-user-tie text-emerald-700 mr-1"></i>${escapeHtml(t.docente_nome)}</span>` : ''}
                                ${t.descricao_horario ? `<span><i class="fa-regular fa-clock text-gray-400 mr-1"></i>${escapeHtml(t.descricao_horario)}</span>` : ''}
                                ${t.local ? `<span><i class="fa-solid fa-location-dot text-gray-400 mr-1"></i>${escapeHtml(t.local)}</span>` : ''}
                                ${t.unidade_academica ? `<span><i class="fa-regular fa-building text-gray-400 mr-1"></i>${escapeHtml(t.unidade_academica)}</span>` : ''}
                                <span class="text-emerald-800 font-semibold"><i class="fa-solid fa-users text-emerald-600 mr-1"></i><strong>${t.total_alunos}</strong> discentes matriculados</span>
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            ${jaImportada 
                                ? `<div class="flex items-center gap-2">
                                     <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200"><i class="fa-solid fa-check-circle"></i> Já criada</span>
                                     <a href="<?= BASE_URL ?>/turma.php?id=${t.sulaclass_turma_id}" class="px-3 py-1.5 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Acessar</a>
                                   </div>`
                                : `<button type="button" onclick='selecionarTurmaSigaa(${jsonStr})' class="w-full sm:w-auto px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-2xs transition-all font-google flex items-center justify-center gap-1.5 active:scale-95">
                                     <i class="fa-solid fa-check"></i>
                                     <span>Selecionar Turma</span>
                                   </button>`
                            }
                        </div>
                    </div>
                `;
            }).join('')}
        </div>
    `;
}

// Validação do formulário livre
function validarFormularioLivre() {
    const nome = document.getElementById('nome').value.trim();
    const btn = document.getElementById('btn-submit-livre');
    if (nome.length > 0) {
        btn.removeAttribute('disabled');
    } else {
        btn.setAttribute('disabled', 'disabled');
    }
}

// Personalização de link RNP manual
function toggleLinkPersonalizado() {
    const campo = document.getElementById('campo-link-personalizado');
    const input = document.getElementById('url_manual');
    const tipo = document.getElementById('tipo_provisionamento');
    const label = document.getElementById('link-personalizado-label');

    if (campo.classList.contains('hidden')) {
        campo.classList.remove('hidden');
        tipo.value = 'MANUAL';
        label.innerText = 'Usar criação automática padrão';
        input.focus();
    } else {
        campo.classList.add('hidden');
        input.value = '';
        tipo.value = 'AUTOMATICO_FILA';
        label.innerText = 'Personalizar link da sala';
    }
}

// Seleção de uma turma do SIGAA para criação (TRANSIÇÃO ENTRE PASSO 1 E PASSO 2 SEM ROLAGEM)
let turmaSigaaSelecionada = null;
let discentesTurmaCarregados = false;

function selecionarTurmaSigaa(turma) {
    turmaSigaaSelecionada = turma;
    discentesTurmaCarregados = false;

    // Preenche dados visuais no card de confirmação
    document.getElementById('confirma-nome-disciplina').innerText = turma.nome_disciplina;
    document.getElementById('confirma-detalhes-codigo').innerText = `Código: ${turma.codigo_disciplina} • Turma ${turma.codigo_turma} • Semestre ${turma.ano_periodo}`;
    
    // Docente titular oficial do SIGAA
    const nomeDocenteOficial = turma.docente_nome || (EH_ADMIN ? 'Docente oficial a definir pelo sistema acadêmico' : 'Você (Docente Titular)');
    document.getElementById('confirma-docente').innerText = nomeDocenteOficial;
    document.getElementById('confirma-total-alunos').innerText = `${turma.total_alunos} discentes cadastrados`;
    
    let horLocal = [];
    if (turma.descricao_horario) horLocal.push(turma.descricao_horario);
    if (turma.local) horLocal.push(turma.local);
    document.getElementById('confirma-horario-local').innerText = horLocal.join(' • ') || 'Não informado';

    document.getElementById('confirma-curso').innerText = turma.curso_disciplina || turma.unidade_academica || 'UEMASUL';

    // Preenche campos ocultos do form
    document.getElementById('input-sigaa-id-turma').value = turma.id_turma;
    document.getElementById('input-sigaa-nome').value = turma.nome_disciplina;
    document.getElementById('input-sigaa-descricao').value = `Semestre ${turma.ano_periodo} - Turma ${turma.codigo_turma} (${turma.curso_disciplina || turma.unidade_academica || 'UEMASUL'})`;
    document.getElementById('input-sigaa-sala-fisica').value = turma.local || '';

    // Troca de passo: ESCONDE A LISTA E EXIBE A CONFIRMAÇÃO (ZERO ROLAGEM NECESSÁRIA)
    const passoSelecao = document.getElementById('sigaa-passo-selecao');
    const passoConfirma = document.getElementById('sigaa-passo-confirmacao');
    if (passoSelecao) passoSelecao.classList.add('hidden');
    if (passoConfirma) {
        passoConfirma.classList.remove('hidden');
        passoConfirma.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Reseta prévia de alunos
    const previaContainer = document.getElementById('previa-alunos-container');
    if (previaContainer) previaContainer.classList.add('hidden');
    const previaLista = document.getElementById('previa-alunos-lista');
    if (previaLista) previaLista.innerHTML = '';
    const previaLabel = document.getElementById('btn-previa-alunos-label');
    if (previaLabel) previaLabel.innerText = `Ver lista completa de discentes (${turma.total_alunos})`;
    const iconeChevron = document.getElementById('icone-chevron-previa');
    if (iconeChevron) iconeChevron.className = "fa-solid fa-chevron-down text-[10px] ml-1";
}

function cancelarSelecaoSigaa() {
    turmaSigaaSelecionada = null;
    const inputId = document.getElementById('input-sigaa-id-turma');
    if (inputId) inputId.value = '';

    // Troca de passo: ESCONDE CONFIRMAÇÃO E RETORNA À LISTA EXATAMENTE COMO ESTAVA
    const passoSelecao = document.getElementById('sigaa-passo-selecao');
    const passoConfirma = document.getElementById('sigaa-passo-confirmacao');
    if (passoConfirma) passoConfirma.classList.add('hidden');
    if (passoSelecao) {
        passoSelecao.classList.remove('hidden');
        passoSelecao.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

// Carregar e exibir prévia dos discentes matriculados (com animação do chevron)
async function togglePreviaAlunos() {
    const container = document.getElementById('previa-alunos-container');
    const loading = document.getElementById('previa-alunos-carregando');
    const lista = document.getElementById('previa-alunos-lista');
    const iconeChevron = document.getElementById('icone-chevron-previa');

    if (!container.classList.contains('hidden')) {
        container.classList.add('hidden');
        if (iconeChevron) iconeChevron.className = "fa-solid fa-chevron-down text-[10px] ml-1";
        return;
    }

    container.classList.remove('hidden');
    if (iconeChevron) iconeChevron.className = "fa-solid fa-chevron-up text-[10px] ml-1";

    if (discentesTurmaCarregados) return;

    loading.classList.remove('hidden');
    lista.innerHTML = '';

    try {
        const resp = await fetch(`<?= BASE_URL ?>/sigaa_api.php?acao=detalhes_turma&id=${turmaSigaaSelecionada.id_turma}`);
        const data = await resp.json();

        loading.classList.add('hidden');

        if (!data.sucesso || !data.alunos || data.alunos.length === 0) {
            lista.innerHTML = '<p class="text-gray-500 py-1">Nenhum aluno com matrícula ativa encontrado nesta turma.</p>';
            return;
        }

        discentesTurmaCarregados = true;
        lista.innerHTML = data.alunos.map((a, i) => `
            <div class="py-1.5 flex items-center justify-between text-[11px]">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-[10px] flex-shrink-0">
                        ${i + 1}
                    </span>
                    <div class="min-w-0">
                        <span class="font-semibold text-gray-800">${escapeHtml(a.nome)}</span>
                        <span class="text-gray-400 ml-1">(${escapeHtml(a.matricula || 'Sem matrícula')})</span>
                    </div>
                </div>
                <div class="text-gray-500 font-mono text-[10px] flex-shrink-0">
                    ${escapeHtml(a.email || 'E-mail institucional automático')}
                </div>
            </div>
        `).join('');

    } catch (err) {
        loading.classList.add('hidden');
        lista.innerHTML = '<p class="text-red-500 py-1">Erro ao carregar lista de alunos.</p>';
    }
}

// Busca em tempo real no SIGAA (FILTRA E ATUALIZA A LISTA ÚNICA)
let timerBuscaSigaa = null;

function aoDigitarBuscaSigaa(e) {
    clearTimeout(timerBuscaSigaa);
    const termo = e.target.value.trim();
    const btnLimpar = document.getElementById('btn-limpar-busca-sigaa');

    if (termo.length > 0) {
        btnLimpar.classList.remove('hidden');
    } else {
        btnLimpar.classList.add('hidden');
        limparBuscaSigaa();
        return;
    }

    if (termo.length < 2) return;

    timerBuscaSigaa = setTimeout(() => {
        executarBuscaSigaa(termo);
    }, 350);
}

function limparBuscaSigaa(limparInput = true) {
    if (limparInput) {
        const input = document.getElementById('campo-busca-sigaa');
        if (input) input.value = '';
    }
    const btnLimpar = document.getElementById('btn-limpar-busca-sigaa');
    if (btnLimpar) btnLimpar.classList.add('hidden');
    
    const status = document.getElementById('status-busca-sigaa');
    if (status) status.classList.add('hidden');

    // Restaura a grade para as turmas padrão do período vigente (0ms de espera)
    renderizarGradeTurmas(turmasPadrao, TITULO_PADRAO);
}

async function executarBuscaSigaa(termo) {
    const status = document.getElementById('status-busca-sigaa');
    if (status) status.classList.remove('hidden');

    try {
        const resp = await fetch(`<?= BASE_URL ?>/sigaa_api.php?acao=pesquisar&q=${encodeURIComponent(termo)}`);
        const data = await resp.json();
        if (status) status.classList.add('hidden');

        if (!data.sucesso) {
            mostrarToastSync(data.mensagem || 'Erro ao consultar turmas no sistema acadêmico.', true);
            return;
        }

        // Renderiza DIRETAMENTE na grade de turmas com o título da pesquisa
        renderizarGradeTurmas(data.turmas || [], `Resultados da pesquisa por "${termo}"`);

    } catch (e) {
        if (status) status.classList.add('hidden');
        mostrarToastSync('Falha de conexão com o servidor ao pesquisar turmas.', true);
    }
}

// Previne injeção ao renderizar strings
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Previne duplo envio do formulário do SIGAA
document.getElementById('form-sigaa')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('btn-submit-sigaa');
    if (btn) {
        btn.setAttribute('disabled', 'disabled');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Criando turma e matriculando alunos...';
    }
});

// Inicialização da tela
document.addEventListener('DOMContentLoaded', function() {
    validarFormularioLivre();
});
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
