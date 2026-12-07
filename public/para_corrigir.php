<?php
/**
 * SulaClass - Central 'Para Corrigir' do Docente
 * Exibe todas as atividades de todas as turmas do professor com quantidade
 * de entregas pendentes de avaliação e link direto para correção.
 * Totalmente alinhada visual e estruturalmente com o 'Para Fazer' para máxima consistência.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual || (!in_array($usuarioAtual['tipo'], ['PROFESSOR', 'ADMIN']) && !Turma::isDocenteDeAlgumaTurma((int)$usuarioAtual['id']))) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$filtroTurmaId = !empty($_GET['turma_id']) ? (int)$_GET['turma_id'] : null;
$abaAtiva = $_GET['aba'] ?? 'pendentes'; // pendentes | concluidas | todas
if (!in_array($abaAtiva, ['pendentes', 'concluidas', 'todas'])) {
    $abaAtiva = 'pendentes';
}

$dadosCorrecao = AtividadeEntrega::obterTarefasParaCorrigirDoDocente((int)$usuarioAtual['id'], $usuarioAtual['tipo'], $filtroTurmaId);

$tituloPagina = "Para Corrigir (Painel Docente) - SulaClass";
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

                <!-- 2. Para Fazer (Atividades como Aluno) -->
                <a href="<?= BASE_URL ?>/para_fazer.php<?= $filtroTurmaId ? '?turma_id=' . $filtroTurmaId : '' ?>" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60 relative">
                    <i class="fa-solid fa-list-check text-xs sm:text-sm"></i>
                    <span>Para Fazer</span>
                    <?php if (!empty($totalTarefasPendentes) && $totalTarefasPendentes > 0): ?>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            <?= $totalTarefasPendentes ?>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- 3. Para Corrigir (Ativa com Badge) -->
                <a href="<?= BASE_URL ?>/para_corrigir.php<?= $filtroTurmaId ? '?turma_id=' . $filtroTurmaId : '' ?>" class="aba-principal-capsula flex-1 sm:flex-initial px-3 sm:px-5 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-google transition-all flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap active:scale-95 font-bold bg-[#26247B] text-white shadow-sm relative">
                    <i class="fa-solid fa-clipboard-check text-xs sm:text-sm"></i>
                    <span>Para Corrigir</span>
                    <?php if (count($dadosCorrecao['precisa_corrigir']) > 0): ?>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            <?= count($dadosCorrecao['precisa_corrigir']) ?>
                        </span>
                    <?php endif; ?>
                </a>

            </nav>
        </div>

        <!-- Filtro por Turma Dropdown (Desktop) -->
        <div class="w-full sm:w-auto">
            <div class="relative w-full sm:w-72">
                <i class="fa-solid fa-filter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                <select id="filtro-turma-select-desktop" onchange="trocarTurmaFiltro(this.value)" class="w-full pl-9 pr-8 py-2.5 bg-white border border-gray-300 hover:border-gray-400 rounded-xl text-xs font-google font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#26247B] shadow-2xs appearance-none cursor-pointer transition-colors">
                    <option value="0" <?= empty($filtroTurmaId) ? 'selected' : '' ?>>Todas as turmas</option>
                    <?php if (!empty($dadosCorrecao['turmas_filtro'])): ?>
                        <?php foreach ($dadosCorrecao['turmas_filtro'] as $turmaItem): ?>
                            <option value="<?= $turmaItem['id'] ?>" <?= $filtroTurmaId === (int)$turmaItem['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($turmaItem['nome']) ?> (<?= htmlspecialchars($turmaItem['codigo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-[10px] pointer-events-none"></i>
            </div>
        </div>

    </div>

    <!-- Filtro por Turma no Celular -->
    <div class="sm:hidden mb-4">
        <div class="relative w-full">
            <i class="fa-solid fa-filter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            <select id="filtro-turma-select" onchange="trocarTurmaFiltro(this.value)" class="w-full pl-9 pr-8 py-2.5 bg-white border border-gray-300 rounded-xl text-xs font-google font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#26247B] shadow-2xs appearance-none cursor-pointer">
                <option value="0" <?= empty($filtroTurmaId) ? 'selected' : '' ?>>Todas as turmas</option>
                <?php if (!empty($dadosCorrecao['turmas_filtro'])): ?>
                    <?php foreach ($dadosCorrecao['turmas_filtro'] as $turmaItem): ?>
                        <option value="<?= $turmaItem['id'] ?>" <?= $filtroTurmaId === (int)$turmaItem['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($turmaItem['nome']) ?> (<?= htmlspecialchars($turmaItem['codigo']) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-[10px] pointer-events-none"></i>
        </div>
    </div>

    <!-- CABEÇALHO DA SEÇÃO COM SUBABAS (ESTILO CONSISTENTE COM PARA FAZER) -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4 pb-4 border-b border-gray-100">
        <div>
            <h1 class="text-lg sm:text-xl font-bold text-gray-900 font-google flex items-center gap-2 flex-wrap">
                <i class="fa-solid fa-clipboard-check text-emerald-700"></i>
                <span>Central de Correção</span>
                <?php if ($filtroTurmaId): ?>
                    <?php 
                        $turmaAtualNome = '';
                        if (!empty($dadosCorrecao['turmas_filtro'])) {
                            foreach ($dadosCorrecao['turmas_filtro'] as $tf) {
                                if ((int)$tf['id'] === $filtroTurmaId) {
                                    $turmaAtualNome = $tf['nome'];
                                    break;
                                }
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
                Acompanhe e lance notas de atividades em todas as suas turmas em um único painel.
            </p>
        </div>

        <!-- SUBABAS SEGMENTADAS (ESTILO NATIVE APP NO CELULAR E TELAS MÉDIAS) -->
        <div class="grid grid-cols-3 md:inline-flex items-center gap-1 p-1 bg-gray-100/90 rounded-2xl w-full md:w-auto font-google text-center">
            
            <!-- Pendentes de Correção -->
            <a href="?aba=pendentes<?= $filtroTurmaId ? '&turma_id=' . $filtroTurmaId : '' ?>" class="px-2 sm:px-4 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all <?= $abaAtiva === 'pendentes' ? 'bg-white text-[#26247B] shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <span class="sm:hidden">Pendentes</span>
                <span class="hidden sm:inline">Aguardando Correção</span>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold <?= $abaAtiva === 'pendentes' ? (count($dadosCorrecao['precisa_corrigir']) > 0 ? 'bg-amber-500 text-white' : 'bg-[#26247B] text-white') : 'bg-gray-200 text-gray-700' ?>">
                    <?= count($dadosCorrecao['precisa_corrigir']) ?>
                </span>
            </a>

            <!-- Já Avaliadas -->
            <a href="?aba=concluidas<?= $filtroTurmaId ? '&turma_id=' . $filtroTurmaId : '' ?>" class="px-2 sm:px-4 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all <?= $abaAtiva === 'concluidas' ? 'bg-white text-emerald-700 shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <span class="sm:hidden">Avaliadas</span>
                <span class="hidden sm:inline">Totalmente Avaliadas</span>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold <?= $abaAtiva === 'concluidas' ? 'bg-emerald-700 text-white' : 'bg-gray-200 text-gray-700' ?>">
                    <?= count($dadosCorrecao['corrigidas']) ?>
                </span>
            </a>

            <!-- Todas as Atividades -->
            <a href="?aba=todas<?= $filtroTurmaId ? '&turma_id=' . $filtroTurmaId : '' ?>" class="px-2 sm:px-4 py-2 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition-all <?= $abaAtiva === 'todas' ? 'bg-white text-purple-700 shadow-xs' : 'text-gray-600 hover:text-gray-900' ?>">
                <span>Todas</span>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-bold <?= $abaAtiva === 'todas' ? 'bg-purple-700 text-white' : 'bg-gray-200 text-gray-700' ?>">
                    <?= count($dadosCorrecao['todas']) ?>
                </span>
            </a>

        </div>
    </div>

    <!-- LISTA DE ATIVIDADES -->
    <div class="mt-4 sm:mt-6">
        <?php 
            $listaExibir = ($abaAtiva === 'pendentes') 
                ? $dadosCorrecao['precisa_corrigir'] 
                : (($abaAtiva === 'concluidas') ? $dadosCorrecao['corrigidas'] : $dadosCorrecao['todas']);
        ?>

        <?php if (empty($listaExibir)): ?>
            <!-- Estado Vazio Amigável Idêntico ao Para Fazer -->
            <div class="bg-white rounded-3xl border border-gray-200 p-8 sm:p-12 text-center shadow-xs">
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 sm:mb-4 text-xl sm:text-2xl">
                    <i class="fa-solid fa-mug-hot"></i>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-gray-800 font-google">
                    <?php if ($abaAtiva === 'pendentes'): ?>
                        Tudo corrigido por aqui!
                    <?php elseif ($abaAtiva === 'concluidas'): ?>
                        Nenhuma atividade avaliada ainda.
                    <?php else: ?>
                        Nenhuma atividade encontrada nesta turma.
                    <?php endif; ?>
                </h3>
                <p class="text-[11px] sm:text-xs text-gray-500 mt-1 max-w-sm mx-auto font-google leading-relaxed">
                    <?php if ($abaAtiva === 'pendentes'): ?>
                        Todos os envios entregues pelos seus alunos foram avaliados ou não há novas entregas no momento.
                    <?php elseif ($abaAtiva === 'concluidas'): ?>
                        Assim que você atribuir notas e devolver atividades aos alunos, elas aparecerão aqui.
                    <?php else: ?>
                        Crie atividades nas suas turmas para acompanhar e gerenciar as correções.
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
            <div class="space-y-3">
                <?php foreach ($listaExibir as $item): 
                    $temPrazo = !empty($item['data_entrega']);
                    $prazoFormatado = $temPrazo ? date('d/m/Y \à\s H:i', strtotime($item['data_entrega'])) : 'Sem prazo limite';
                    $aguardando = (int)$item['entregues_aguardando'];
                    $avaliados = (int)$item['avaliados'];
                    $totalAlunos = (int)$item['total_alunos'];
                ?>
                    <div class="bg-white rounded-2xl border border-gray-200 hover:border-emerald-300 p-5 shadow-xs hover:shadow transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        
                        <div class="flex items-start gap-4 min-w-0">
                            <!-- Ícone -->
                            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-lg flex-shrink-0 <?= $aguardando > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700' ?>">
                                <i class="fa-solid <?= $aguardando > 0 ? 'fa-hourglass-half' : 'fa-check-double' ?>"></i>
                            </div>

                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 font-google">
                                        <?= htmlspecialchars($item['turma_nome']) ?>
                                    </span>
                                    <span class="text-[10px] text-gray-400 font-mono">
                                        <?= htmlspecialchars($item['turma_codigo']) ?>
                                    </span>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800">
                                        <?= number_format((float)$item['pontos'], 1) ?> pts
                                    </span>
                                </div>

                                <h2 class="text-sm font-bold text-gray-900 font-google truncate">
                                    <?= htmlspecialchars($item['titulo']) ?>
                                </h2>

                                <div class="flex items-center gap-3 text-xs text-gray-500 mt-1.5 font-google flex-wrap">
                                    <span>
                                        <i class="fa-regular fa-clock mr-1 text-[11px]"></i>
                                        <span><?= $prazoFormatado ?></span>
                                    </span>
                                    
                                    <!-- Badges de Status das Entregas -->
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] <?= $aguardando > 0 ? 'bg-amber-100 text-amber-900 font-bold' : 'bg-gray-100 text-gray-600' ?>">
                                        <i class="fa-solid fa-inbox text-[10px]"></i>
                                        <span><strong><?= $aguardando ?></strong> aguardando nota</span>
                                    </span>

                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] bg-emerald-50 text-emerald-800 font-medium">
                                        <i class="fa-solid fa-award text-[10px]"></i>
                                        <span><strong><?= $avaliados ?></strong> avaliado(s)</span>
                                    </span>

                                    <span class="text-[11px] text-gray-400">
                                        &bull; Total de alunos: <?= $totalAlunos ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Botões de Ação (100% tocáveis no celular) -->
                        <div class="w-full sm:w-auto flex items-center gap-2 pt-2 sm:pt-0 flex-shrink-0">
                            <a href="<?= BASE_URL ?>/turma.php?id=<?= $item['turma_id'] ?>&aba=notas" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 sm:py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors font-google active:scale-95">
                                <i class="fa-solid fa-table text-xs"></i>
                                <span>Notas</span>
                            </a>

                            <a href="<?= BASE_URL ?>/turma.php?id=<?= $item['turma_id'] ?>&aba=atividades" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white shadow-xs transition-colors font-google active:scale-95">
                                <i class="fa-solid fa-users-viewfinder text-xs"></i>
                                <span>Corrigir</span>
                            </a>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function trocarTurmaFiltro(turmaId) {
    const url = new URL(window.location.href);
    if (parseInt(turmaId, 10) > 0) {
        url.searchParams.set('turma_id', turmaId);
    } else {
        url.searchParams.delete('turma_id');
    }
    window.location.href = url.toString();
}
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>

