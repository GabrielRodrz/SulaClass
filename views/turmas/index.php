<?php
$tituloPagina = "Turmas - SulaClass";
require VIEWS_PATH . '/layout/header.php';

$abaAtiva = $_GET['aba'] ?? 'ativas';
$turmasArquivadas = $turmasArquivadas ?? [];
$totalArquivadas = count($turmasArquivadas);
?>

<div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-6 pb-6 sm:pb-8">

    <!-- Mensagens de Alerta (Sucesso / Erro) -->
    <?php if (!empty($_GET['sucesso'])): ?>
        <div data-alerta-banner class="mb-4 sm:mb-6 p-3 sm:p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between font-google shadow-xs anim-fade-in transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                <span class="font-medium"><?= htmlspecialchars($_GET['sucesso']) ?></span>
            </div>
            <button type="button" onclick="fecharAlertaBanner(this)" class="text-emerald-700 hover:text-emerald-900 p-1" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['erro'])): ?>
        <div data-alerta-banner class="mb-4 sm:mb-6 p-3 sm:p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center justify-between font-google shadow-xs anim-fade-in transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-600 text-sm"></i>
                <span class="font-medium"><?= htmlspecialchars($_GET['erro']) ?></span>
            </div>
            <button type="button" onclick="fecharAlertaBanner(this)" class="text-red-700 hover:text-red-900 p-1" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <!-- NAVEGAÇÃO PRINCIPAL SUPERIOR (TURMAS / PARA FAZER / PARA CORRIGIR) - Estilo Cápsula Moderna UEMASUL -->
    <div class="hidden sm:flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6 sm:mb-8 pb-4 border-b border-gray-100">
        
        <!-- Barra de Abas Principais em Cápsula (Estilo Nativo App / Google Classroom) -->
        <div class="bg-gray-100/90 p-1 sm:p-1.5 rounded-2xl border border-gray-200/80 shadow-2xs w-full sm:w-auto inline-flex overflow-x-auto no-scrollbar">
            <nav class="flex w-full sm:w-auto items-center gap-1 font-google text-center">
                
                <!-- 1. Turmas -->
                <a href="<?= BASE_URL ?>/index.php" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 <?= ($abaAtiva !== 'arquivadas') ? 'font-bold bg-[#26247B] text-white shadow-sm' : 'font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60' ?>">
                    <i class="fa-solid fa-chalkboard-user text-xs sm:text-sm"></i>
                    <span>Turmas</span>
                </a>

                <!-- 2. Para Fazer (Disponível para Alunos, Professores e Admins com Badge) -->
                <a href="<?= BASE_URL ?>/para_fazer.php" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60 relative">
                    <i class="fa-solid fa-list-check text-xs sm:text-sm"></i>
                    <span>Para Fazer</span>
                    <?php if (!empty($totalTarefasPendentes) && $totalTarefasPendentes > 0): ?>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            <?= $totalTarefasPendentes ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- 3. Para Corrigir (Docente / Co-docente / Admin com Badge) -->
                <?php if (!empty($temPermissaoCorrecao)): ?>
                    <a href="<?= BASE_URL ?>/para_corrigir.php" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60 relative">
                        <i class="fa-solid fa-clipboard-check text-xs sm:text-sm"></i>
                        <span>Para Corrigir</span>
                        <?php if (!empty($totalTarefasPendentesDocente) && $totalTarefasPendentesDocente > 0): ?>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                                <?= $totalTarefasPendentesDocente ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

            </nav>
        </div>

        <!-- Ações Auxiliares: Turmas Arquivadas + Participar por Código + Criar Turma -->
        <div class="flex items-center gap-2.5 self-start lg:self-auto flex-wrap">
            <!-- Botão de Turmas Arquivadas com estado ativo e cor âmbar de destaque -->
            <a href="<?= ($abaAtiva === 'arquivadas') ? BASE_URL . '/index.php' : BASE_URL . '/index.php?aba=arquivadas' ?>" 
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-google transition-all shadow-xs active:scale-95 <?= ($abaAtiva === 'arquivadas') ? 'bg-amber-600 hover:bg-amber-700 text-white border-amber-600 shadow-md font-bold ring-2 ring-amber-300/60' : 'border-gray-200 bg-white text-gray-600 hover:text-amber-800 hover:bg-amber-50/80 hover:border-amber-300 font-medium' ?>" 
               title="<?= ($abaAtiva === 'arquivadas') ? 'Voltar para turmas ativas' : 'Ver turmas arquivadas' ?>">
                <i class="fa-solid fa-box-archive <?= ($abaAtiva === 'arquivadas') ? 'text-white' : 'text-amber-600' ?> text-xs sm:text-sm"></i>
                <span class="hidden md:inline">Arquivadas</span>
                <?php if ($totalArquivadas > 0): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= ($abaAtiva === 'arquivadas') ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-800' ?>"><?= $totalArquivadas ?></span>
                <?php endif; ?>
            </a>

            <!-- Botão Participar da Turma por Código (Alunos e Professores) -->
            <button type="button" onclick="abrirModalParticiparTurma()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs sm:text-sm font-medium font-google transition-all shadow-xs active:scale-95 cursor-pointer">
                <i class="fa-solid fa-arrow-right-to-bracket text-emerald-700 text-xs sm:text-sm"></i>
                <span>Participar da turma</span>
            </button>

            <?php if (!empty($podeCriarTurma)): ?>
                <a href="<?= BASE_URL ?>/criar_turma.php" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-medium rounded-xl shadow-xs hover:shadow transition-all font-google active:scale-95">
                    <i class="fa-solid fa-plus text-xs sm:text-sm"></i>
                    <span>Criar turma</span>
                </a>
            <?php endif; ?>
        </div>

    </div>

    <?php if ($abaAtiva === 'arquivadas'): ?>
        <!-- ================================================================= -->
        <!-- ABA: TURMAS ARQUIVADAS (POLÍTICA DE EXPURGAMENTO DE 30 DIAS)       -->
        <!-- ================================================================= -->

        <!-- Barra de Retorno (Perfeita em qualquer largura de tela) -->
        <div class="flex items-center justify-between gap-2 pb-3 mb-4 sm:mb-5 border-b border-gray-200">
            <a href="<?= BASE_URL ?>/index.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 active:scale-95 transition-all font-google flex-shrink-0">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span class="sm:hidden">Voltar às ativas</span>
                <span class="hidden sm:inline">Voltar para Turmas Ativas</span>
            </a>
            <span class="text-xs text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1 rounded-xl font-google font-medium flex items-center gap-1.5 flex-shrink-0 text-right shadow-2xs">
                <i class="fa-solid fa-box-archive text-amber-600"></i>
                <span class="sm:hidden"><?= $totalArquivadas ?> <?= ($totalArquivadas === 1) ? 'arquivada' : 'arquivadas' ?></span>
                <span class="hidden sm:inline"><?= $totalArquivadas ?> <?= ($totalArquivadas === 1) ? 'disciplina arquivada' : 'disciplinas arquivadas' ?></span>
            </span>
        </div>

        <!-- Banner Informativo -->
        <div class="mb-5 sm:mb-6 p-3.5 sm:p-5 rounded-2xl bg-amber-50/90 border border-amber-200/90 text-amber-950 font-google shadow-xs anim-fade-in">
            <div class="flex items-start gap-3 sm:gap-3.5">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center flex-shrink-0 mt-0.5 shadow-xs">
                    <i class="fa-solid fa-clock-rotate-left text-sm sm:text-base"></i>
                </div>
                <div class="text-xs leading-relaxed space-y-1.5 min-w-0">
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                        <span class="font-bold text-amber-950 text-xs sm:text-sm">Política de Expurgamento Automático (30 dias)</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200/80 text-amber-900 uppercase tracking-wider">Liberação de Espaço</span>
                    </div>
                    <p class="text-amber-900 text-[11px] sm:text-xs">
                        Quando uma turma é arquivada, todas as atividades associadas a ela somem instantaneamente dos painéis <strong>"Para Fazer"</strong> dos alunos e <strong>"Para Corrigir"</strong> do professor. A turma fica armazenada aqui por <strong>30 dias</strong> contados a partir da data de arquivamento.
                    </p>
                    <p class="text-amber-800 text-[11px] sm:text-xs">
                        Ao término desse período de 30 dias, a turma, <strong>sua sala no ConferênciaWeb RNP</strong> e <strong>todos os seus arquivos físicos no servidor (anexos de avisos, enunciados de tarefas e entregas de alunos) serão excluídos definitivamente</strong> para liberar espaço em disco e no banco de dados.
                    </p>
                </div>
            </div>
        </div>

        <?php if (empty($turmasArquivadas)): ?>
            <div class="max-w-md mx-auto text-center py-10 sm:py-16 anim-fade-in px-2">
                <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto mb-4 sm:mb-5 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 text-2xl sm:text-3xl shadow-sm">
                    <i class="fa-solid fa-box-archive"></i>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-gray-800 mb-1.5 sm:mb-2 font-google">
                    Nenhuma turma arquivada
                </h2>
                <p class="text-xs text-gray-500 mb-5 sm:mb-6 max-w-sm mx-auto leading-relaxed font-google">
                    Quando o semestre finalizar e você arquivar uma disciplina, ela ficará guardada aqui por até 30 dias antes de ser expurgada definitivamente do servidor.
                </p>
                <a href="<?= BASE_URL ?>/index.php" class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#26247B] hover:bg-[#1f1d63] text-white text-xs font-medium rounded-full shadow-sm hover:shadow transition-all font-google active:scale-95">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Ver turmas ativas</span>
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6 anim-fade-in">
                <?php foreach ($turmasArquivadas as $t): 
                    $diasRestantes = max(0, (int)($t['dias_restantes'] ?? 30));
                    $podeGerenciar = ($usuarioAtual && ($usuarioAtual['tipo'] === 'ADMIN' || ($usuarioAtual['tipo'] === 'PROFESSOR' && $t['professor_id'] == $usuarioAtual['id'])));
                ?>
                    <div class="bg-white rounded-2xl border border-amber-200/90 shadow-xs hover:shadow-md transition-all flex flex-col justify-between overflow-hidden">
                        
                        <!-- Topo do Card Arquivado -->
                        <div class="bg-gradient-to-r from-slate-700 via-slate-800 to-slate-900 text-white p-4 relative">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 uppercase tracking-wider">
                                    <i class="fa-solid fa-box-archive text-[9px]"></i> Arquivada
                                </span>
                                <span class="text-[11px] text-gray-300 font-mono font-medium">
                                    <?= htmlspecialchars($t['codigo']) ?>
                                </span>
                            </div>
                            <h3 class="text-base font-semibold text-white leading-snug truncate font-google" title="<?= htmlspecialchars($t['nome']) ?>">
                                <?= htmlspecialchars($t['nome']) ?>
                            </h3>
                            <p class="text-xs text-gray-300 mt-1 truncate">
                                <i class="fa-solid fa-user-tie mr-1 text-gray-400"></i>
                                <?= htmlspecialchars($t['professor_nome'] ?? 'Docente') ?>
                            </p>
                        </div>

                        <!-- Corpo do Card -->
                        <div class="p-4 flex-grow flex flex-col justify-between space-y-4">
                            <div class="space-y-2.5">
                                <!-- Badge de Contagem Regressiva de Expurgamento -->
                                <div class="p-3 rounded-xl <?= ($diasRestantes <= 5) ? 'bg-red-50 border border-red-200 text-red-900' : 'bg-amber-50 border border-amber-200 text-amber-900' ?> text-xs font-google flex items-center justify-between shadow-xs">
                                    <div class="flex items-center gap-2">
                                        <i class="fa-solid fa-stopwatch <?= ($diasRestantes <= 5) ? 'text-red-600 animate-pulse' : 'text-amber-600' ?>"></i>
                                        <span class="font-medium">Expurgo automático:</span>
                                    </div>
                                    <span class="font-bold px-2 py-0.5 rounded-full <?= ($diasRestantes <= 5) ? 'bg-red-200 text-red-900' : 'bg-amber-200 text-amber-900' ?>">
                                        <?= $diasRestantes ?> <?= ($diasRestantes === 1) ? 'dia restante' : 'dias restantes' ?>
                                    </span>
                                </div>

                                <div class="space-y-1 text-[11px] text-gray-500 font-google">
                                    <p class="flex items-center gap-1.5">
                                        <i class="fa-regular fa-calendar-check text-gray-400 w-4 text-center"></i>
                                        <span>Arquivada em <?= !empty($t['arquivada_em']) ? date('d/m/Y \à\s H:i', strtotime($t['arquivada_em'])) : 'Data recente' ?></span>
                                    </p>
                                    <p class="flex items-center gap-1.5 text-gray-400">
                                        <i class="fa-solid fa-shield-halved text-gray-400 w-4 text-center"></i>
                                        <span>Atividades ocultadas de todos os painéis</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Botões de Ação para o Docente Titular ou Administrador -->
                            <?php if ($podeGerenciar): ?>
                                <div class="space-y-2 pt-3 border-t border-gray-100">
                                    <button type="button" onclick="confirmarRestaurarTurma(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['nome'])) ?>')" class="w-full py-2.5 px-3 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl flex items-center justify-center gap-2 shadow-xs transition-colors font-google active:scale-98">
                                        <i class="fa-solid fa-arrow-rotate-left text-xs"></i>
                                        <span>Restaurar Turma</span>
                                    </button>
                                    <button type="button" onclick="confirmarExcluirTurma(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['nome'])) ?>')" class="w-full py-2 px-3 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-medium rounded-xl flex items-center justify-center gap-2 border border-red-200 transition-colors font-google active:scale-98">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                        <span>Excluir Definitivamente</span>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="pt-2 border-t border-gray-100 text-center">
                                    <span class="text-[11px] text-gray-400 italic font-google">Apenas o docente titular pode restaurar</span>
                                </div>
                            <?php endif; ?>

                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- ================================================================= -->
        <!-- ABA: TURMAS ATIVAS                                                -->
        <!-- ================================================================= -->

        <?php if (empty($turmas)): ?>
            <div class="max-w-md mx-auto text-center py-6 sm:py-16 anim-fade-in">
                <div class="w-14 h-14 sm:w-20 sm:h-20 mx-auto mb-3 sm:mb-5 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-700 text-2xl sm:text-3xl shadow-sm">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <h2 class="text-lg sm:text-xl font-medium text-gray-800 mb-1.5 sm:mb-2 font-google">
                    <?= ($usuarioAtual['tipo'] === 'ALUNO') ? 'Entre em uma turma para começar' : 'Adicione uma turma para começar' ?>
                </h2>
                <p class="text-xs text-gray-500 mb-4 sm:mb-6 max-w-sm mx-auto leading-relaxed">
                    <?= ($usuarioAtual['tipo'] === 'ALUNO') 
                        ? 'Peça o código da disciplina para seu professor e clique em "Participar da turma" para acessar as aulas e atividades.' 
                        : 'Crie uma turma para compartilhar avisos, atividades e iniciar aulas ao vivo pelo ConferênciaWeb RNP, ou participe com um código existente.' ?>
                </p>
                <div class="flex items-center justify-center gap-2 sm:gap-2.5">
                    <button type="button" onclick="abrirModalParticiparTurma()" class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-medium rounded-full shadow-sm hover:shadow transition-all font-google">
                        <i class="fa-solid fa-arrow-right-to-bracket text-emerald-700"></i> Participar da turma
                    </button>
                    <?php if (!empty($podeCriarTurma)): ?>
                        <a href="<?= BASE_URL ?>/criar_turma.php" class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-full shadow-sm hover:shadow transition-all font-google">
                            <i class="fa-solid fa-plus"></i> Criar turma
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6 anim-fade-in">
                <?php foreach ($turmas as $t): 
                    $corTema = $t['cor_tema'] ?? 'institucional';
                    $capas = [
                        'institucional' => 'bg-gradient-to-r from-[#26247B] via-[#008245] to-[#E5A812]',
                        'blue'          => 'bg-gradient-to-r from-[#1C1A5E] to-[#26247B]',
                        'green'         => 'bg-gradient-to-r from-[#006636] to-[#008245]',
                        'gold'          => 'bg-gradient-to-r from-[#C9900E] to-[#E5A812]',
                        'red'           => 'bg-gradient-to-r from-[#A3281D] to-[#C43426]',
                        'emerald'       => 'bg-gradient-to-r from-[#006636] to-[#008245]',
                        'indigo'        => 'bg-gradient-to-r from-[#1C1A5E] to-[#26247B]',
                        'purple'        => 'bg-gradient-to-r from-[#26247B] to-[#3B38A6]',
                        'rose'          => 'bg-gradient-to-r from-[#A3281D] to-[#C43426]',
                    ];
                    $capaGradiente = $capas[$corTema] ?? $capas['institucional'];
                ?>
                    <!-- Card da Turma (Totalmente clicável com Navegação SPA Instantânea e Pré-carregamento) -->
                    <div data-spa-url="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>" onclick="if(!event.target.closest('a') && !event.target.closest('button')){ if(window.spaNavegar){ spaNavegar('<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>'); } else { window.location.href='<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>'; } }" class="bg-white rounded-2xl border border-gray-200 shadow-xs hover:shadow-md transition-all flex flex-col h-[290px] sm:h-[300px] relative group turma-card active:scale-[0.99] cursor-pointer">
                        
                        <!-- CAPA SUPERIOR DO CARD -->
                        <div class="relative flex-shrink-0 min-h-[140px] p-4 pb-5 text-white flex flex-col justify-between">
                            
                            <!-- Fundo Gradiente e Padrão Sutil com bordas arredondadas superiores e overflow-hidden -->
                            <div class="absolute inset-0 <?= $capaGradiente ?> rounded-t-2xl overflow-hidden pointer-events-none">
                                <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
                                <div class="absolute right-4 top-2 text-white/15 text-5xl pointer-events-none">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </div>
                            </div>

                            <!-- Topo da Capa: Título + Botão de Opções ⋮ (Z-INDEX 30 para sobrepor o avatar) -->
                            <div class="relative z-30 flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1 pr-1">
                                    <h3 class="text-lg sm:text-xl font-medium tracking-tight text-white leading-snug truncate font-google" title="<?= htmlspecialchars($t['nome']) ?>">
                                        <a href="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>" onclick="if(window.spaNavegar){ event.preventDefault(); event.stopPropagation(); window.spaNavegar(this.href); }" class="hover:underline truncate block">
                                            <?= htmlspecialchars($t['nome']) ?>
                                        </a>
                                    </h3>
                                    <p class="text-xs text-white/80 font-normal mt-1 flex items-center gap-1.5 truncate" title="<?= htmlspecialchars($t['codigo'] . (!empty($t['sala_fisica']) ? ' • ' . $t['sala_fisica'] : '')) ?>">
                                        <span class="truncate"><?= htmlspecialchars($t['codigo']) ?></span>
                                        <?php if (!empty($t['sala_fisica'])): ?>
                                            <span class="truncate">&bull; <?= htmlspecialchars($t['sala_fisica']) ?></span>
                                        <?php endif; ?>
                                        <?php if (($t['meu_papel_turma'] ?? '') === 'CO_DOCENTE'): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-white/20 text-white backdrop-blur-sm uppercase tracking-wider flex-shrink-0">Co-docente</span>
                                        <?php endif; ?>
                                    </p>
                                </div>

                                <!-- Botão de Opções ⋮ com Menu Dropdown -->
                                <div class="relative flex-shrink-0 -mr-1">
                                    <button type="button" onclick="event.stopPropagation(); toggleMenuCard(event, <?= $t['id'] ?>)" class="w-8 h-8 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10 transition-colors flex-shrink-0" title="Opções da turma">
                                        <i class="fa-solid fa-ellipsis-vertical text-sm"></i>
                                    </button>
                                    
                                    <!-- MENU DROPDOWN (Z-INDEX 50 e sombra nítida sobre o avatar) -->
                                    <div id="menu-card-<?= $t['id'] ?>" onclick="event.stopPropagation()" class="hidden absolute right-0 top-9 w-48 bg-white rounded-xl shadow-2xl border border-gray-200 py-1.5 z-50 text-xs text-gray-700 font-google anim-fade-in">
                                        <a href="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>" onclick="if(window.spaNavegar){ event.preventDefault(); event.stopPropagation(); window.spaNavegar(this.href); fecharTodosMenus(); }" class="flex items-center gap-2.5 px-3.5 py-2 hover:bg-gray-50 transition-colors">
                                            <i class="fa-solid fa-chalkboard text-gray-400"></i>
                                            <span>Abrir mural</span>
                                        </a>
                                        <button type="button" onclick="copiarLinkConvite('<?= BASE_URL ?>/convite.php?codigo=<?= htmlspecialchars($t['codigo']) ?>'); fecharTodosMenus();" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 hover:bg-gray-50 text-emerald-800 font-medium transition-colors">
                                            <i class="fa-solid fa-link text-emerald-700"></i>
                                            <span>Copiar link do convite</span>
                                        </button>
                                        <button type="button" onclick="copiarCodigo('<?= htmlspecialchars($t['codigo']) ?>'); fecharTodosMenus();" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 hover:bg-gray-50 transition-colors">
                                            <i class="fa-regular fa-copy text-gray-400"></i>
                                            <span>Copiar código</span>
                                        </button>
                                        <a href="<?= BASE_URL ?>/entrar_aula.php?turma_id=<?= $t['id'] ?>" target="_blank" class="flex items-center gap-2.5 px-3.5 py-2 hover:bg-gray-50 text-emerald-800 font-medium transition-colors">
                                            <i class="fa-solid fa-video text-emerald-700"></i>
                                            <span>ConferênciaWeb</span>
                                        </a>
                                        <?php 
                                            $podeEditarTurma = ($usuarioAtual && ($usuarioAtual['tipo'] === 'ADMIN' || ($usuarioAtual['tipo'] === 'PROFESSOR' && ($t['professor_id'] == $usuarioAtual['id'] || ($t['meu_papel_turma'] ?? '') === 'CO_DOCENTE'))));
                                            $podeExcluirTurma = ($usuarioAtual && ($usuarioAtual['tipo'] === 'ADMIN' || ($usuarioAtual['tipo'] === 'PROFESSOR' && $t['professor_id'] == $usuarioAtual['id'])));
                                        ?>
                                        <?php if ($podeEditarTurma || $podeExcluirTurma): ?>
                                            <div class="my-1 border-t border-gray-100"></div>
                                            <?php if ($podeEditarTurma): ?>
                                                <button type="button" onclick="abrirModalEditarTurmaCard(<?= htmlspecialchars(json_encode([
                                                    'id' => $t['id'],
                                                    'nome' => $t['nome'],
                                                    'descricao' => $t['descricao'] ?? '',
                                                    'sala_fisica' => $t['sala_fisica'] ?? '',
                                                    'cor_tema' => $t['cor_tema'] ?? 'emerald',
                                                    'professor_id' => (int)$t['professor_id']
                                                ])) ?>); fecharTodosMenus();" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 hover:bg-gray-50 text-gray-700 transition-colors">
                                                    <i class="fa-solid fa-pen text-gray-400"></i>
                                                    <span>Editar turma</span>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($podeExcluirTurma): ?>
                                                <button type="button" onclick="confirmarArquivarTurma(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['nome'])) ?>'); fecharTodosMenus();" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 hover:bg-amber-50 text-amber-700 transition-colors">
                                                    <i class="fa-solid fa-box-archive text-amber-600"></i>
                                                    <span>Arquivar turma</span>
                                                </button>
                                                <button type="button" onclick="confirmarExcluirTurma(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['nome'])) ?>'); fecharTodosMenus();" class="w-full text-left flex items-center gap-2.5 px-3.5 py-2 hover:bg-red-50 text-red-600 transition-colors">
                                                    <i class="fa-solid fa-trash-can text-red-500"></i>
                                                    <span>Excluir agora</span>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Rodapé da Capa: Nome do Docente + Avatar Sobreposto (Z-INDEX 10 para ficar abaixo do menu) -->
                            <div class="relative z-10 flex items-end justify-between mt-3">
                                <span class="text-xs text-white/90 truncate max-w-[200px]">
                                    <?= htmlspecialchars($t['professor_nome'] ?? $usuarioAtual['nome']) ?>
                                </span>

                                <!-- Avatar do Docente -->
                                <?php $nomeAvatarLimpo = trim(preg_replace('/[()]/', '', $t['professor_nome'] ?? 'Docente')); ?>
                                <div class="absolute -right-1 -bottom-9 pointer-events-none">
                                    <img src="<?= htmlspecialchars($t['professor_avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($nomeAvatarLimpo) . '&background=047857&color=fff') ?>" 
                                         alt="Professor" 
                                         referrerpolicy="no-referrer"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($nomeAvatarLimpo) ?>&background=047857&color=fff';"
                                         class="w-16 h-16 rounded-full border-2 border-white shadow-md object-cover bg-white pointer-events-auto">
                                </div>
                            </div>

                        </div>

                        <!-- CORPO CENTRAL DO CARD -->
                        <div class="p-4 flex-grow flex flex-col justify-between">
                            
                            <!-- Conteúdo Central: Atividades da Turma / Descrição -->
                            <div class="pt-2 space-y-1.5" onclick="event.stopPropagation()">
                                <?php if (!empty($t['atividades_card'])): ?>
                                    <?php foreach ($t['atividades_card'] as $atCard): ?>
                                        <a href="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>&aba=atividades&atividade_id=<?= (int)$atCard['id'] ?>"
                                           class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-indigo-50/70 border border-gray-100 hover:border-indigo-200 transition-colors group/ativ">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <i class="fa-solid fa-clipboard-list text-[11px] text-[#26247B] flex-shrink-0"></i>
                                                <span class="text-xs font-medium text-gray-800 group-hover/ativ:text-[#26247B] truncate font-google">
                                                    <?= htmlspecialchars($atCard['titulo']) ?>
                                                </span>
                                            </div>
                                            <span class="text-[10px] text-gray-400 flex-shrink-0 font-google">
                                                <?= !empty($atCard['data_entrega']) ? date('d/m H:i', strtotime($atCard['data_entrega'])) : 'Sem prazo' ?>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php elseif (!empty($t['descricao'])): ?>
                                    <p class="text-xs text-gray-500 line-clamp-2 leading-relaxed">
                                        <?= htmlspecialchars($t['descricao']) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-xs text-gray-400 italic">Sem tarefas com prazo próximo</p>
                                <?php endif; ?>
                            </div>

                            <!-- Rodapé do Card -->
                            <div class="border-t border-gray-100 pt-3 flex items-center justify-between text-gray-500 text-sm">
                                
                                <!-- Ícone ConferênciaWeb RNP (Sempre disponível) -->
                                <?php if (in_array($t['rnp_status'], ['ATIVA', 'MANUAL'])): ?>
                                    <a onclick="event.stopPropagation()" href="<?= BASE_URL ?>/entrar_aula.php?turma_id=<?= $t['id'] ?>" target="_blank"
                                       title="Acessar ConferênciaWeb RNP"
                                       class="w-9 h-9 rounded-full flex items-center justify-center hover:bg-emerald-50 hover:text-emerald-700 text-gray-500 transition-colors relative">
                                        <i class="fa-solid fa-video text-base"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="w-9 h-9 rounded-full flex items-center justify-center text-gray-300 cursor-not-allowed" title="ConferênciaWeb em preparação">
                                        <i class="fa-solid fa-video text-base"></i>
                                    </span>
                                <?php endif; ?>

                                <!-- Ícones à Direita (Atividades da Turma e Boletim / Notas) -->
                                <div class="flex items-center space-x-1" onclick="event.stopPropagation()">
                                    <a href="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>&aba=atividades" 
                                       title="Ver atividades e tarefas da turma"
                                       class="w-9 h-9 rounded-full flex items-center justify-center hover:bg-emerald-50 hover:text-emerald-700 text-gray-500 transition-colors">
                                        <i class="fa-solid fa-list-check text-sm"></i>
                                    </a>
                                    <?php if (in_array($t['meu_papel_turma'] ?? '', ['TITULAR', 'CO_DOCENTE']) || ($usuarioAtual['tipo'] ?? '') === 'ADMIN'): ?>
                                        <a href="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>&aba=notas" 
                                           title="Ver livro de notas da turma"
                                           class="w-9 h-9 rounded-full flex items-center justify-center hover:bg-indigo-50 hover:text-[#26247B] text-gray-500 transition-colors">
                                            <i class="fa-solid fa-chart-simple text-sm"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>/turma.php?id=<?= $t['id'] ?>&aba=pessoas" 
                                           title="Ver colegas e professores da turma"
                                           class="w-9 h-9 rounded-full flex items-center justify-center hover:bg-emerald-50 hover:text-emerald-700 text-gray-500 transition-colors">
                                            <i class="fa-solid fa-user-group text-sm"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>

                            </div>

                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<!-- MODAL: EDITAR TURMA -->
<div id="modal-editar-turma-card" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEditarTurmaCard()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-chalkboard-user text-emerald-700"></i>
                <span>Editar Turma</span>
            </h3>
            <button type="button" onclick="fecharModalEditarTurmaCard()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/editar_turma.php" method="POST" class="space-y-4">
            <input type="hidden" name="turma_id" id="edit-card-turma-id" value="">
            <input type="hidden" name="origem" value="index">

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Nome da disciplina / turma <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nome" id="edit-card-turma-nome" required
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <!-- Docente Responsável (Para Administradores) -->
            <?php if (!empty($usuarioAtual) && $usuarioAtual['tipo'] === 'ADMIN' && !empty($docentesDisponiveis)): ?>
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Docente Responsável (Professor Titular)
                    </label>
                    <select name="professor_id" id="edit-card-turma-professor" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                        <?php foreach ($docentesDisponiveis as $doc): ?>
                            <option value="<?= $doc['id'] ?>">
                                <?= htmlspecialchars($doc['nome']) ?> (<?= htmlspecialchars($doc['email']) ?>) <?= ($doc['tipo'] === 'ADMIN' ? '— Admin' : '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-[10px] text-gray-500 mt-1">
                        O docente selecionado gerenciará a turma e será moderador da sala na RNP.
                    </p>
                </div>
            <?php endif; ?>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Descrição da ementa (opcional)
                </label>
                <textarea name="descricao" id="edit-card-turma-descricao" rows="3" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Sala Física / Bloco
                    </label>
                    <input type="text" name="sala_fisica" id="edit-card-turma-sala" placeholder="Ex: Lab 03 - Campus Imperatriz"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Cor do Tema
                    </label>
                    <select name="cor_tema" id="edit-card-turma-cor" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                        <option value="institucional">Institucional UEMASUL (Azul, Verde e Ouro)</option>
                        <option value="blue">Azul UEMASUL</option>
                        <option value="green">Verde UEMASUL</option>
                        <option value="gold">Dourado / Ouro UEMASUL</option>
                        <option value="red">Vermelho UEMASUL</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalEditarTurmaCard()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                    Salvar alterações
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleMenuCard(event, turmaId) {
    event.stopPropagation();
    event.preventDefault();
    const menu = document.getElementById(`menu-card-${turmaId}`);
    const card = menu ? menu.closest('.turma-card') : null;
    const jaAberto = menu && !menu.classList.contains('hidden');
    
    fecharTodosMenus();
    
    if (!jaAberto && menu) {
        menu.classList.remove('hidden');
        if (card) {
            card.classList.add('z-40');
        }
    }
}

function fecharTodosMenus() {
    document.querySelectorAll('[id^="menu-card-"]').forEach(m => m.classList.add('hidden'));
    document.querySelectorAll('.turma-card').forEach(c => c.classList.remove('z-40'));
}

document.addEventListener('click', fecharTodosMenus);

function copiarLinkConvite(url) {
    if (typeof window.copiarTextoGlobal === 'function') {
        window.copiarTextoGlobal(url, 'Link de convite da turma copiado!');
    } else {
        prompt('Copie o link abaixo:', url);
    }
}

function copiarCodigo(codigo) {
    if (typeof window.copiarTextoGlobal === 'function') {
        window.copiarTextoGlobal(codigo, 'Código da turma copiado: ' + codigo);
    } else {
        prompt('Copie o código abaixo:', codigo);
    }
}

function abrirModalEditarTurmaCard(turma) {
    document.getElementById('edit-card-turma-id').value = turma.id;
    document.getElementById('edit-card-turma-nome').value = turma.nome;
    document.getElementById('edit-card-turma-descricao').value = turma.descricao || '';
    document.getElementById('edit-card-turma-sala').value = turma.sala_fisica || '';
    document.getElementById('edit-card-turma-cor').value = turma.cor_tema || 'emerald';
    const profSel = document.getElementById('edit-card-turma-professor');
    if (profSel && turma.professor_id) {
        profSel.value = turma.professor_id;
    }
    const m = document.getElementById('modal-editar-turma-card');
    if (m) m.style.display = 'flex';
}

function fecharModalEditarTurmaCard() {
    const m = document.getElementById('modal-editar-turma-card');
    if (m) m.style.display = 'none';
}

async function confirmarArquivarTurma(id, nome) {
    const ok = await window.confirmarAcao({
        titulo: `Arquivar a turma "${nome}"?`,
        mensagem: `• Ela e todas as suas atividades sumirão dos painéis de correção do docente e de tarefas dos alunos.\n• A turma ficará guardada na aba "Arquivadas" por 30 dias.\n• Após 30 dias, a turma, a sala dela no ConferênciaWeb RNP e todos os seus arquivos serão excluídos definitivamente de forma automática.`,
        tipo: 'aviso',
        textoConfirmar: 'Arquivar Turma',
        textoCancelar: 'Cancelar'
    });
    if (!ok) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `<?= BASE_URL ?>/arquivar_turma.php`;
    form.innerHTML = `<input type="hidden" name="turma_id" value="${id}">`;
    document.body.appendChild(form);
    form.submit();
}

async function confirmarRestaurarTurma(id, nome) {
    const ok = await window.confirmarAcao({
        titulo: `Restaurar turma "${nome}"?`,
        mensagem: 'Ela voltará a ficar ativa no seu painel e os alunos voltarão a ter acesso normal.',
        tipo: 'info',
        textoConfirmar: 'Restaurar Turma',
        textoCancelar: 'Cancelar'
    });
    if (!ok) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `<?= BASE_URL ?>/restaurar_turma.php`;
    form.innerHTML = `<input type="hidden" name="turma_id" value="${id}">`;
    document.body.appendChild(form);
    form.submit();
}

async function confirmarExcluirTurma(id, nome) {
    const ok = await window.confirmarAcao({
        titulo: `Excluir definitivamente a turma?`,
        mensagem: `ATENÇÃO: Deseja realmente excluir definitivamente a turma "${nome}" agora?\n\nA sala desta turma no ConferênciaWeb RNP também será excluída, e todos os avisos, atividades, entregas e arquivos físicos enviados no servidor serão apagados definitivamente.`,
        tipo: 'perigo',
        textoConfirmar: 'Sim, Excluir Definitivamente',
        textoCancelar: 'Cancelar'
    });
    if (!ok) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `<?= BASE_URL ?>/excluir_turma.php`;
    form.innerHTML = `<input type="hidden" name="turma_id" value="${id}">`;
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
