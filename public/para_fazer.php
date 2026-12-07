<?php
/**
 * SulaClass - Central 'Para Fazer' do Aluno
 * Exibe todas as tarefas atribuídas, atrasadas/pendentes e concluídas
 * de todas as turmas que o discente participa, organizadas por períodos
 * (Hoje, Esta semana, Próxima semana, Mais tarde, Sem data limite).
 * Totalmente responsivo para smartphones e telas touch.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$filtroTurmaId = !empty($_GET['turma_id']) ? (int)$_GET['turma_id'] : null;
$abaAtiva = $_GET['aba'] ?? 'atribuidas'; // atribuidas | pendentes | concluidas
if (!in_array($abaAtiva, ['atribuidas', 'pendentes', 'concluidas'])) {
    $abaAtiva = 'atribuidas';
}

$dadosTarefas = AtividadeEntrega::obterTarefasDoAluno((int)$usuarioAtual['id'], $filtroTurmaId);

$totalPendentesBadge = $dadosTarefas['total_atribuidas'] + $dadosTarefas['total_pendentes'];

$tituloPagina = "Para Fazer (Minhas Atividades) - SulaClass";
require VIEWS_PATH . '/layout/header.php';
?>

<div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-6 pb-6 sm:pb-8">

    <!-- NAVEGAÇÃO PRINCIPAL SUPERIOR (TURMAS / PARA FAZER / PARA CORRIGIR) - Estilo Cápsula Moderna UEMASUL -->
    <div class="hidden sm:flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6 sm:mb-8 pb-4 border-b border-gray-100">
        
        <!-- Barra de Abas Principais em Cápsula (Estilo Nativo App / Google Classroom) -->
        <div class="bg-gray-100/90 p-1 sm:p-1.5 rounded-2xl border border-gray-200/80 shadow-2xs w-full sm:w-auto inline-flex overflow-x-auto no-scrollbar">
            <nav class="flex w-full sm:w-auto items-center gap-1 font-google text-center">
                
                <!-- 1. Turmas -->
                <a href="<?= BASE_URL ?>/index.php" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60">
                    <i class="fa-solid fa-chalkboard-user text-xs sm:text-sm"></i>
                    <span>Turmas</span>
                </a>

                <!-- 2. Para Fazer (Ativa com Badge) -->
                <a href="<?= BASE_URL ?>/para_fazer.php<?= $filtroTurmaId ? '?turma_id=' . $filtroTurmaId : '' ?>" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 font-bold bg-[#26247B] text-white shadow-sm relative">
                    <i class="fa-solid fa-list-check text-xs sm:text-sm"></i>
                    <span>Para Fazer</span>
                    <?php if ($totalPendentesBadge > 0): ?>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            <?= $totalPendentesBadge ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- 3. Para Corrigir (Docente / Admin com Badge) -->
                <?php if (in_array($usuarioAtual['tipo'], ['PROFESSOR', 'ADMIN'])): ?>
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

        <!-- Filtro por Turma Dropdown (Desktop) -->
        <div class="w-full sm:w-auto">
            <div class="relative w-full sm:w-72">
                <i class="fa-solid fa-filter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                <select id="filtro-turma-select-desktop" onchange="trocarTurmaFiltro(this.value)" class="w-full pl-9 pr-8 py-2.5 bg-white border border-gray-300 hover:border-gray-400 rounded-xl text-xs font-google font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#26247B] shadow-2xs appearance-none cursor-pointer transition-colors">
                    <option value="0" <?= empty($filtroTurmaId) ? 'selected' : '' ?>>Todas as turmas</option>
                    <?php foreach ($dadosTarefas['turmas_filtro'] as $turmaItem): ?>
                        <option value="<?= $turmaItem['id'] ?>" <?= $filtroTurmaId === (int)$turmaItem['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($turmaItem['nome']) ?> (<?= htmlspecialchars($turmaItem['codigo']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-[10px] pointer-events-none"></i>
            </div>
        </div>
    </div>

    <!-- Filtro por Turma no Celular (Ocupa a largura total sem redundância de abas superiores) -->
    <div class="sm:hidden mb-4">
        <div class="relative w-full">
            <i class="fa-solid fa-filter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            <select id="filtro-turma-select" onchange="trocarTurmaFiltro(this.value)" class="w-full pl-9 pr-8 py-2.5 bg-white border border-gray-300 rounded-xl text-xs font-google font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#26247B] shadow-2xs appearance-none cursor-pointer">
                <option value="0" <?= empty($filtroTurmaId) ? 'selected' : '' ?>>Todas as turmas</option>
                <?php foreach ($dadosTarefas['turmas_filtro'] as $turmaItem): ?>
                    <option value="<?= $turmaItem['id'] ?>" <?= $filtroTurmaId === (int)$turmaItem['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($turmaItem['nome']) ?> (<?= htmlspecialchars($turmaItem['codigo']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-[10px] pointer-events-none"></i>
        </div>
    </div>

    <!-- CABEÇALHO DA SEÇÃO COM SUBABAS (ATRIBUÍDAS / PENDENTES / CONCLUÍDAS) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-4 border-b border-gray-100">
        <div>
            <h1 class="text-lg sm:text-xl font-bold text-gray-900 font-google flex items-center gap-2 flex-wrap">
                <i class="fa-solid fa-list-check text-emerald-700"></i>
                <span>Minhas Atividades</span>
                <?php if ($filtroTurmaId): ?>
                    <?php 
                        $turmaAtualNome = '';
                        foreach ($dadosTarefas['turmas_filtro'] as $tf) {
                            if ((int)$tf['id'] === $filtroTurmaId) {
                                $turmaAtualNome = $tf['nome'];
                                break;
                            }
                        }
                    ?>
                    <span class="text-[11px] sm:text-xs font-normal text-gray-600 font-google bg-gray-100 px-2.5 py-1 rounded-full border border-gray-200 inline-flex items-center gap-1.5">
                        <span class="truncate max-w-[150px] sm:max-w-xs"><?= htmlspecialchars($turmaAtualNome) ?></span>
                        <a href="?aba=<?= $abaAtiva ?>" class="text-gray-400 hover:text-red-500 font-bold" title="Remover filtro">&times;</a>
                    </span>
                <?php endif; ?>
            </h1>
            <p class="text-[11px] sm:text-xs text-gray-500 mt-0.5 font-google">
                Acompanhe todas as suas tarefas, notas e prazos organizados por período de entrega.
            </p>
        </div>

        <!-- SUBABAS SEGMENTADAS (ESTILO NATIVE APP NO CELULAR E TELAS MÉDIAS) -->
        <div class="grid grid-cols-3 md:inline-flex items-center gap-1 p-1 bg-gray-100/90 rounded-2xl w-full md:w-auto font-google text-center">
            
            <!-- Atribuídas -->
            <a href="?aba=atribuidas<?= $filtroTurmaId ? '&turma_id=' . $filtroTurmaId : '' ?>" class="px-2 sm:px-4 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all <?= $abaAtiva === 'atribuidas' ? 'bg-white text-[#26247B] shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <span>Atribuídas</span>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold <?= $abaAtiva === 'atribuidas' ? 'bg-[#26247B] text-white' : 'bg-gray-200 text-gray-700' ?>">
                    <?= $dadosTarefas['total_atribuidas'] ?>
                </span>
            </a>

            <!-- Pendentes (Atrasadas) -->
            <a href="?aba=pendentes<?= $filtroTurmaId ? '&turma_id=' . $filtroTurmaId : '' ?>" class="px-2 sm:px-4 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all <?= $abaAtiva === 'pendentes' ? 'bg-white text-red-600 shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <span>Pendentes</span>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold <?= $dadosTarefas['total_pendentes'] > 0 ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700' ?>">
                    <?= $dadosTarefas['total_pendentes'] ?>
                </span>
            </a>

            <!-- Concluídas -->
            <a href="?aba=concluidas<?= $filtroTurmaId ? '&turma_id=' . $filtroTurmaId : '' ?>" class="px-2 sm:px-4 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all <?= $abaAtiva === 'concluidas' ? 'bg-white text-emerald-700 shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <span>Concluídas</span>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold <?= $abaAtiva === 'concluidas' ? 'bg-emerald-700 text-white' : 'bg-gray-200 text-gray-700' ?>">
                    <?= $dadosTarefas['total_concluidas'] ?>
                </span>
            </a>

        </div>
    </div>

    <!-- CORPO PRINCIPAL COM AGRUPAMENTO POR DATA -->
    <div class="mt-4 sm:mt-6">

        <?php
            // Selecionar os grupos correspondentes à aba ativa
            if ($abaAtiva === 'atribuidas') {
                $gruposExibir = $dadosTarefas['agrupado_atribuidas'];
                $totalItensAba = $dadosTarefas['total_atribuidas'];
            } elseif ($abaAtiva === 'pendentes') {
                $gruposExibir = $dadosTarefas['agrupado_pendentes'];
                $totalItensAba = $dadosTarefas['total_pendentes'];
            } else {
                $gruposExibir = $dadosTarefas['agrupado_concluidas'];
                $totalItensAba = $dadosTarefas['total_concluidas'];
            }

            // Ícones e cores para cada chave de período
            $estilosGrupos = [
                'sem_prazo'      => ['icone' => 'fa-calendar-xmark',      'cor' => 'text-gray-500',   'bg' => 'bg-gray-100'],
                'hoje'           => ['icone' => 'fa-bell',                'cor' => 'text-amber-600',  'bg' => 'bg-amber-50'],
                'esta_semana'    => ['icone' => 'fa-calendar-days',       'cor' => 'text-[#26247B]',  'bg' => 'bg-blue-50'],
                'proxima_semana' => ['icone' => 'fa-calendar-week',       'cor' => 'text-emerald-700','bg' => 'bg-emerald-50'],
                'mais_tarde'     => ['icone' => 'fa-calendar-plus',       'cor' => 'text-slate-600',  'bg' => 'bg-slate-100'],
                'semana_passada' => ['icone' => 'fa-clock-rotate-left',   'cor' => 'text-red-500',    'bg' => 'bg-red-50'],
                'mais_antigas'   => ['icone' => 'fa-box-archive',         'cor' => 'text-gray-400',   'bg' => 'bg-gray-100'],
            ];
        ?>

        <?php if ($totalItensAba === 0): ?>
            <!-- Estado Vazio Amigável -->
            <div class="bg-white rounded-3xl border border-gray-200 p-8 sm:p-12 text-center shadow-xs">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 sm:mb-4 text-xl sm:text-2xl">
                    <i class="fa-solid fa-mug-hot"></i>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-gray-800 font-google">Tudo em dia por aqui!</h3>
                <p class="text-[11px] sm:text-xs text-gray-500 mt-1 max-w-sm mx-auto font-google leading-relaxed">
                    <?php if ($abaAtiva === 'atribuidas'): ?>
                        Você não possui nenhuma atividade com entrega pendente no momento.
                    <?php elseif ($abaAtiva === 'pendentes'): ?>
                        Nenhuma atividade atrasada! Você está em dia com todas as disciplinas.
                    <?php else: ?>
                        Você ainda não concluiu nenhuma atividade neste período.
                    <?php endif; ?>
                </p>
                <?php if ($filtroTurmaId): ?>
                    <div class="mt-4">
                        <a href="?aba=<?= $abaAtiva ?>" class="inline-flex items-center gap-1.5 text-xs text-[#26247B] hover:underline font-semibold font-google">
                            <i class="fa-solid fa-arrows-rotate"></i>
                            <span>Ver todas as turmas</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>

            <div class="space-y-3 sm:space-y-4">
                <?php 
                foreach ($gruposExibir as $chaveGrupo => $grupo): 
                    $qtdItens = count($grupo['itens']);
                    if ($qtdItens === 0) continue; // Omite seções vazias para foco nas pendências reais
                    $estilo = $estilosGrupos[$chaveGrupo] ?? ['icone' => 'fa-calendar', 'cor' => 'text-gray-600', 'bg' => 'bg-gray-100'];
                ?>
                    <!-- Acordeão de Período -->
                    <details open class="group bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-xs transition-all">
                        <summary class="flex items-center justify-between px-4 sm:px-5 py-3 sm:py-3.5 bg-gray-50/80 hover:bg-gray-100/70 cursor-pointer select-none font-google transition-colors border-b border-gray-200">
                            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                                <i class="fa-solid fa-chevron-down text-xs text-gray-400 group-open:rotate-180 transition-transform flex-shrink-0"></i>
                                <div class="w-6 h-6 sm:w-7 sm:h-7 rounded-lg <?= $estilo['bg'] ?> <?= $estilo['cor'] ?> flex items-center justify-center text-xs flex-shrink-0">
                                    <i class="fa-solid <?= $estilo['icone'] ?>"></i>
                                </div>
                                <span class="text-xs sm:text-sm font-bold text-gray-800 truncate"><?= htmlspecialchars($grupo['titulo']) ?></span>
                            </div>

                            <span class="px-2 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-white border border-gray-200 text-gray-700 shadow-xs flex-shrink-0 ml-2">
                                <?= $qtdItens ?> <?= $qtdItens === 1 ? 'atividade' : 'atividades' ?>
                            </span>
                        </summary>

                        <div class="divide-y divide-gray-100 p-2 sm:p-3">
                            <?php foreach ($grupo['itens'] as $item): 
                                $statusItem = $item['entrega_status'] ?? 'PENDENTE';
                                $notaItem = $item['entrega_nota'] ?? null;
                                $isBloqueado = !empty($item['bloqueado_envio']);
                                $isAtrasado = !empty($item['prazo_expirado']) && ($statusItem !== 'ENTREGUE' && $statusItem !== 'DEVOLVIDO');
                                $urlAtividade = BASE_URL . "/turma.php?id=" . $item['turma_id'] . "&aba=atividades#ativ-" . $item['id'];
                            ?>
                                <div class="p-3 sm:p-4 rounded-xl hover:bg-gray-50/80 active:bg-gray-100/70 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 border border-transparent hover:border-gray-200/80">
                                    
                                    <div class="flex items-start gap-3 min-w-0">
                                        <!-- Ícone da Atividade -->
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center text-sm sm:text-base flex-shrink-0 mt-0.5 sm:mt-0 <?= $isAtrasado ? 'bg-red-50 text-red-600' : ($statusItem === 'ENTREGUE' || $statusItem === 'DEVOLVIDO' ? 'bg-emerald-50 text-emerald-700' : 'bg-[#26247B]/10 text-[#26247B]') ?>">
                                            <i class="fa-regular fa-clipboard"></i>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <!-- Turma, Código e Pontos -->
                                            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap mb-1">
                                                <a href="<?= BASE_URL ?>/turma.php?id=<?= $item['turma_id'] ?>" class="text-[10px] sm:text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-google hover:bg-slate-200 transition-colors truncate max-w-[180px] sm:max-w-none" title="<?= htmlspecialchars($item['turma_nome']) ?>">
                                                    <?= htmlspecialchars($item['turma_nome']) ?>
                                                </a>
                                                <span class="text-[10px] text-gray-400 font-mono">
                                                    <?= htmlspecialchars($item['turma_codigo']) ?>
                                                </span>
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800">
                                                    <?= number_format((float)$item['pontos'], 1) ?> pts
                                                </span>
                                            </div>

                                            <!-- Título da Atividade (Multi-linha suave no celular) -->
                                            <h2 class="text-xs sm:text-sm font-bold text-gray-900 font-google line-clamp-2 leading-snug hover:text-[#26247B] transition-colors">
                                                <a href="<?= $urlAtividade ?>">
                                                    <?= htmlspecialchars($item['titulo']) ?>
                                                </a>
                                            </h2>

                                            <!-- Metadados de Prazo / Status -->
                                            <div class="flex items-center gap-1.5 sm:gap-2 text-[11px] sm:text-xs text-gray-500 mt-1.5 font-google flex-wrap">
                                                
                                                <?php if ($item['prazo_badge_tipo'] === 'hoje'): ?>
                                                    <span class="inline-flex items-center gap-1 font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md text-[10px] sm:text-[11px] border border-amber-200">
                                                        <i class="fa-regular fa-clock"></i>
                                                        <span><?= $item['prazo_formatado'] ?></span>
                                                    </span>
                                                <?php elseif ($item['prazo_badge_tipo'] === 'amanha'): ?>
                                                    <span class="inline-flex items-center gap-1 font-medium text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md text-[10px] sm:text-[11px]">
                                                        <i class="fa-regular fa-calendar"></i>
                                                        <span><?= $item['prazo_formatado'] ?></span>
                                                    </span>
                                                <?php elseif ($item['prazo_badge_tipo'] === 'sem_prazo'): ?>
                                                    <span class="inline-flex items-center gap-1 text-gray-400 text-[10px] sm:text-[11px]">
                                                        <i class="fa-regular fa-calendar-xmark"></i>
                                                        <span>Sem data limite</span>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1 <?= $isAtrasado ? 'text-red-600 font-bold bg-red-50 px-2 py-0.5 rounded-md text-[10px] sm:text-[11px]' : 'text-gray-600 text-[10px] sm:text-[11px]' ?>">
                                                        <i class="fa-regular fa-calendar"></i>
                                                        <span>Prazo: <?= $item['prazo_formatado'] ?></span>
                                                    </span>
                                                <?php endif; ?>

                                                <!-- Aviso de Bloqueio pós-prazo -->
                                                <?php if ($isBloqueado): ?>
                                                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-bold text-red-800 bg-red-100/90 px-2 py-0.5 rounded-md border border-red-200" title="O professor configurou para não permitir envios após a data limite">
                                                        <i class="fa-solid fa-lock text-[9px]"></i>
                                                        <span>Envios Encerrados</span>
                                                    </span>
                                                <?php endif; ?>

                                                <!-- Status de Conclusão / Nota -->
                                                <?php if ($notaItem !== null): ?>
                                                    <span class="inline-flex items-center gap-1 text-emerald-800 font-bold bg-emerald-50 px-2 py-0.5 rounded-md text-[10px] sm:text-[11px] border border-emerald-200">
                                                        <i class="fa-solid fa-circle-check"></i>
                                                        <span>Nota: <?= number_format((float)$notaItem, 1) ?> / <?= number_format((float)$item['pontos'], 1) ?></span>
                                                    </span>
                                                <?php elseif ($statusItem === 'ENTREGUE'): ?>
                                                    <span class="inline-flex items-center gap-1 text-emerald-700 font-medium bg-emerald-50 px-2 py-0.5 rounded-md text-[10px] sm:text-[11px]">
                                                        <i class="fa-solid fa-check"></i>
                                                        <span>Entregue <?= !empty($item['data_envio']) ? 'em ' . date('d/m/Y \à\s H:i', strtotime($item['data_envio'])) : '' ?></span>
                                                    </span>
                                                <?php endif; ?>

                                            </div>
                                        </div>
                                    </div>

                                    <!-- Botão de Ação Direta (Totalmente tocável no smartphone) -->
                                    <div class="flex items-center gap-2 w-full sm:w-auto flex-shrink-0 pt-1 sm:pt-0">
                                        <a href="<?= $urlAtividade ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 sm:py-2 rounded-xl text-xs font-semibold font-google transition-all shadow-xs active:scale-[0.98] <?= $abaAtiva === 'concluidas' ? 'bg-gray-100 hover:bg-gray-200 text-gray-700' : ($isBloqueado ? 'bg-gray-200 hover:bg-gray-300 text-gray-700' : 'bg-emerald-700 hover:bg-emerald-800 text-white') ?>">
                                            <span>
                                                <?php if ($abaAtiva === 'concluidas'): ?>
                                                    Ver Entrega
                                                <?php elseif ($isBloqueado): ?>
                                                    Ver Atividade
                                                <?php else: ?>
                                                    Entregar Tarefa
                                                <?php endif; ?>
                                            </span>
                                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                        </a>
                                    </div>

                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

    </div>

</div>

<script>
function trocarTurmaFiltro(turmaId) {
    const url = new URL(window.location.href);
    if (turmaId && turmaId !== '0') {
        url.searchParams.set('turma_id', turmaId);
    } else {
        url.searchParams.delete('turma_id');
    }
    window.location.href = url.toString();
}
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
