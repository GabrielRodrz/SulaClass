<?php
/**
 * View: Detalhes da Turma (Mural, Atividades, Pessoas, Notas)
 *
 * @var array $turma
 * @var array $usuarioAtual
 * @var bool $isProfessor
 * @var bool $isTitular
 * @var bool $isAdmin
 * @var array $postagens
 * @var array $atividades
 * @var array $topicos
 * @var array $docentesTurma
 * @var array $alunos
 * @var array $resumoEntregas
 * @var array $entregasAluno
 * @var array $comentariosMural
 * @var array $comentariosAtividades
 * @var array|null $quadroNotas
 */
$turma = $turma ?? [];
$usuarioAtual = $usuarioAtual ?? ($_SESSION['usuario'] ?? []);
$postagens = $postagens ?? [];
$atividades = $atividades ?? [];
$topicos = $topicos ?? [];
$docentesTurma = $docentesTurma ?? [];
$alunos = $alunos ?? [];
$resumoEntregas = $resumoEntregas ?? [];
$entregasAluno = $entregasAluno ?? [];
$comentariosMural = $comentariosMural ?? [];
$comentariosAtividades = $comentariosAtividades ?? [];
$quadroNotas = $quadroNotas ?? null;

$tituloPagina = htmlspecialchars($turma['nome'] ?? 'Turma') . " - SulaClass";
require VIEWS_PATH . '/layout/header.php';

$isProfessor = Turma::isDocenteDaTurma((int)$turma['id'], (int)($usuarioAtual['id'] ?? 0), $usuarioAtual['tipo'] ?? 'ALUNO');
$isTitular = Turma::isTitular((int)$turma['id'], (int)($usuarioAtual['id'] ?? 0)) || (($usuarioAtual['tipo'] ?? '') === 'ADMIN');
$isAdmin = (($usuarioAtual['tipo'] ?? '') === 'ADMIN');

$corTema = $turma['cor_tema'] ?? 'institucional';
$capas = [
    'institucional' => 'from-[#26247B] via-[#008245] to-[#E5A812]',
    'blue'          => 'from-[#1C1A5E] to-[#26247B]',
    'green'         => 'from-[#006636] to-[#008245]',
    'gold'          => 'from-[#C9900E] to-[#E5A812]',
    'red'           => 'from-[#A3281D] to-[#C43426]',
    'emerald'       => 'from-[#006636] to-[#008245]',
    'indigo'        => 'from-[#1C1A5E] to-[#26247B]',
    'purple'        => 'from-[#26247B] to-[#3B38A6]',
    'rose'          => 'from-[#A3281D] to-[#C43426]',
];
$capaGradiente = $capas[$corTema] ?? $capas['institucional'];

$abaInicial = $_GET['aba'] ?? 'mural';
if (!in_array($abaInicial, ['mural', 'atividades', 'pessoas', 'notas', 'gravacoes'])) {
    $abaInicial = 'mural';
}
?>

<div class="max-w-[1400px] mx-auto px-3 sm:px-6 lg:px-8 pt-2 pb-24 sm:pt-6 sm:pb-8">

    <!-- LINHA DE NAVEGAÇÃO COMPACTA / BREADCRUMB (1 LINHA NO CELULAR E DESKTOP) -->
    <div class="flex items-center justify-between gap-3 mb-2 sm:mb-5 font-google">
        <div class="flex items-center gap-2 min-w-0">
            <a href="<?= BASE_URL ?>/index.php" class="text-gray-500 hover:text-[#26247B] inline-flex items-center gap-1.5 transition-colors flex-shrink-0 text-xs sm:text-sm font-medium">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Turmas</span>
            </a>
            <span class="text-gray-300 text-xs">&rsaquo;</span>
            <span class="font-bold text-gray-900 text-xs sm:text-sm truncate"><?= htmlspecialchars($turma['nome']) ?></span>
            <span class="font-mono text-gray-400 text-[11px] sm:text-xs hidden sm:inline">(<?= htmlspecialchars($turma['codigo']) ?>)</span>
        </div>
        <?php if ($isProfessor): ?>
            <button type="button" onclick="abrirModalEditarTurma()" class="w-7 h-7 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-500 hover:text-[#26247B] border border-gray-200 flex items-center justify-center text-xs flex-shrink-0 transition-colors shadow-2xs" title="Configurações da turma">
                <i class="fa-solid fa-gear"></i>
            </button>
        <?php endif; ?>
    </div>

    <!-- NAVEGAÇÃO DE ABAS SUPERIORES (CORES UEMASUL - ESTILO SEGMENTADO: DE LADO A LADO EM TELAS MÉDIAS E CELULAR) -->
    <div class="mb-2 sm:mb-6 flex justify-center w-full overflow-hidden">
        <div class="bg-gray-100/90 p-1 sm:p-1.5 rounded-2xl w-full lg:w-auto lg:inline-flex border border-gray-200/80 shadow-2xs overflow-x-auto no-scrollbar touch-pan-x">
            <nav class="flex w-full lg:w-auto items-center gap-1 font-google min-w-full lg:min-w-0">
                <button type="button" onclick="mudarAba('mural')" id="aba-btn-mural" class="flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer focus:outline-none whitespace-nowrap <?= $abaInicial === 'mural' ? 'font-bold bg-[#26247B] text-white shadow-sm' : 'font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60' ?>">
                    <i class="fa-solid fa-chalkboard text-xs hidden sm:inline-block"></i>
                    <span>Mural</span>
                </button>
                <button type="button" onclick="mudarAba('atividades')" id="aba-btn-atividades" class="flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer focus:outline-none whitespace-nowrap <?= $abaInicial === 'atividades' ? 'font-bold bg-[#26247B] text-white shadow-sm' : 'font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60' ?>">
                    <i class="fa-solid fa-list-check text-xs hidden sm:inline-block"></i>
                    <span>Atividades</span>
                </button>
                <button type="button" onclick="mudarAba('pessoas')" id="aba-btn-pessoas" class="flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer focus:outline-none whitespace-nowrap <?= $abaInicial === 'pessoas' ? 'font-bold bg-[#26247B] text-white shadow-sm' : 'font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60' ?>">
                    <i class="fa-solid fa-user-group text-xs hidden sm:inline-block"></i>
                    <span>Pessoas</span>
                </button>
                <?php if ($isProfessor): ?>
                    <button type="button" onclick="mudarAba('notas')" id="aba-btn-notas" class="flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer focus:outline-none whitespace-nowrap <?= $abaInicial === 'notas' ? 'font-bold bg-[#26247B] text-white shadow-sm' : 'font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60' ?>">
                        <i class="fa-solid fa-award text-xs hidden sm:inline-block"></i>
                        <span>Notas</span>
                    </button>
                <?php endif; ?>
                <button type="button" onclick="mudarAba('gravacoes')" id="aba-btn-gravacoes" class="flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer focus:outline-none whitespace-nowrap <?= $abaInicial === 'gravacoes' ? 'font-bold bg-[#26247B] text-white shadow-sm' : 'font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60' ?>">
                    <i class="fa-solid fa-video text-xs hidden sm:inline-block"></i>
                    <span>Gravações</span>
                    <?php if (!empty($gravacoes)): ?>
                        <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-bold <?= $abaInicial === 'gravacoes' ? 'bg-white/25 text-white' : 'bg-gray-200 text-gray-700' ?>"><?= count($gravacoes) ?></span>
                    <?php endif; ?>
                </button>
            </nav>
        </div>
    </div>

    <!-- MENSAGENS DE SUCESSO / ERRO -->
    <?php if (!empty($_GET['sucesso'])): ?>
        <div data-alerta-banner class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-xs transition-all duration-300">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span><?= htmlspecialchars($_GET['sucesso']) ?></span>
            </div>
            <button type="button" onclick="fecharAlertaBanner(this)" class="text-emerald-700 hover:text-emerald-900 p-1" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['erro'])): ?>
        <div data-alerta-banner class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between shadow-xs transition-all duration-300">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span><?= htmlspecialchars($_GET['erro']) ?></span>
            </div>
            <button type="button" onclick="fecharAlertaBanner(this)" class="text-rose-700 hover:text-rose-900 p-1" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- ABA 1: MURAL DA TURMA                                                     -->
    <!-- ========================================================================= -->
    <div id="aba-conteudo-mural" class="<?= $abaInicial !== 'mural' ? 'hidden' : 'anim-fade-in' ?> space-y-4 sm:space-y-6" style="<?= $abaInicial !== 'mural' ? 'display: none;' : '' ?>">
        
        <!-- BANNER DE CAPA DA TURMA (EXCLUSIVO DO MURAL - ZERO VAZAMENTO PARA OUTRAS ABAS) -->
        <div id="banner-capa-turma" class="bg-gradient-to-r <?= $capaGradiente ?> rounded-2xl p-4 sm:p-7 text-white shadow-sm relative overflow-hidden min-h-[110px] sm:min-h-[160px] flex flex-col justify-end transition-all">
            <!-- Padrão Sutil de Fundo -->
            <div class="absolute -right-8 -bottom-8 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute right-6 top-4 text-white/10 text-5xl sm:text-7xl pointer-events-none">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>

            <?php if ($isProfessor): ?>
                <!-- Botões de Gestão no Topo da Capa -->
                <div class="absolute right-3 sm:right-4 top-3 sm:top-4 z-20 flex items-center gap-1.5 sm:gap-2 flex-wrap justify-end">
                    <?php if ($isAdmin): ?>
                        <button type="button" onclick="abrirModalHistoricoEmails()" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-black/20 hover:bg-black/35 text-white text-[11px] sm:text-xs font-medium backdrop-blur-sm transition-all font-google shadow-xs border border-white/20" title="Ver notificações por e-mail e status do servidor SMTP (Administrador)">
                            <i class="fa-regular fa-envelope text-[10px] sm:text-[11px]"></i>
                            <span>E-mails (<?= count($historicoNotificacoes ?? []) ?>)</span>
                        </button>
                    <?php endif; ?>
                    <button type="button" onclick="abrirModalEditarTurma()" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-black/20 hover:bg-black/35 text-white text-[11px] sm:text-xs font-medium backdrop-blur-sm transition-all font-google shadow-xs border border-white/20">
                        <i class="fa-solid fa-pen text-[9px] sm:text-[10px]"></i>
                        <span>Editar turma</span>
                    </button>
                </div>
            <?php endif; ?>

            <div class="relative z-10 pt-4 sm:pt-0">
                <h1 class="text-base sm:text-2xl lg:text-3xl font-medium tracking-tight text-white mb-0.5 sm:mb-1 font-google leading-snug">
                    <?= htmlspecialchars($turma['nome']) ?>
                </h1>
                <p class="text-xs sm:text-sm text-white/90 font-normal flex items-center gap-1.5 flex-wrap">
                    <span><?= htmlspecialchars($turma['codigo']) ?></span>
                    <?php if (!empty($turma['sala_fisica'])): ?>
                        <span>&bull; <?= htmlspecialchars($turma['sala_fisica']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($turma['sigaa_id_turma'])): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/20 text-white backdrop-blur-xs border border-white/25 ml-1">
                            <i class="fa-solid fa-arrows-rotate text-[9px]"></i> Acadêmica
                        </span>
                    <?php endif; ?>
                </p>
                <?php if (!empty($turma['descricao'])): ?>
                    <p class="text-xs text-white/80 mt-1 max-w-2xl line-clamp-2">
                        <?= htmlspecialchars($turma['descricao']) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- GRID DE 2 COLUNAS DO MURAL -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 sm:gap-6">
        
        <!-- COLUNA ESQUERDA: CÓDIGO DA TURMA, CONFERÊNCIAWEB RNP E ATIVIDADES -->
        <div class="lg:col-span-1 space-y-4">
            
            <!-- CARD DO CÓDIGO DA TURMA (DISCRETO) -->
            <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-medium text-gray-500 font-google">Código da turma</span>
                    <div class="flex items-center gap-1.5">
                        <button onclick="copiarLinkConvite('<?= BASE_URL ?>/convite.php?codigo=<?= htmlspecialchars($turma['codigo']) ?>')" class="text-gray-400 hover:text-emerald-700 transition-colors" title="Copiar link do convite">
                            <i class="fa-solid fa-link text-xs"></i>
                        </button>
                        <button onclick="copiarCodigo('<?= htmlspecialchars($turma['codigo']) ?>')" class="text-gray-400 hover:text-emerald-700 transition-colors" title="Copiar código">
                            <i class="fa-regular fa-copy text-xs"></i>
                        </button>
                    </div>
                </div>
                <div class="font-mono text-base font-bold text-gray-800 tracking-wider mb-2.5">
                    <?= htmlspecialchars($turma['codigo']) ?>
                </div>
                <button type="button" onclick="copiarLinkConvite('<?= BASE_URL ?>/convite.php?codigo=<?= htmlspecialchars($turma['codigo']) ?>')" class="w-full inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[11px] font-medium font-google transition-colors border border-emerald-200 shadow-xs">
                    <i class="fa-solid fa-link text-[10px]"></i>
                    <span>Copiar link do convite</span>
                </button>
            </div>

            <!-- CARD CONFERÊNCIAWEB RNP (LINK SEMPRE DISPONÍVEL) -->
            <div id="card-rnp-compacto" class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
                
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2 text-gray-800 font-google font-medium text-sm">
                        <img src="<?= BASE_URL ?>/assets/img/conferenciaweb.png" class="w-4 h-4 object-contain" alt="ConferênciaWeb">
                        <span>ConferênciaWeb</span>
                    </div>

                    <?php if ($isProfessor): ?>
                        <button type="button" onclick="abrirModalConfigSala()" class="text-gray-400 hover:text-gray-700 text-xs p-1 rounded-lg hover:bg-gray-100 transition-colors" title="Configurar sala de videoconferência">
                            <i class="fa-solid fa-gear"></i>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if ($turma['rnp_status'] === 'PROVISIONANDO'): ?>
                    <!-- Estado de carregamento silencioso -->
                    <div class="py-2 text-center">
                        <div class="inline-flex items-center gap-2 text-xs text-emerald-800">
                            <i class="fa-solid fa-spinner fa-spin text-xs"></i>
                            <span>Preparando sala RNP...</span>
                        </div>
                    </div>
                <?php else: ?>
                    
                    <?php if ($isProfessor): ?>
                        <!-- Ações do Professor / Docente / Admin (Link sempre disponível para iniciar a sessão no RNP) -->
                        <div id="box-docente-sala" class="space-y-2">
                            <a href="<?= BASE_URL ?>/entrar_aula.php?turma_id=<?= $turma['id'] ?>" target="_blank" class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl transition-all font-google shadow-sm hover:shadow-md">
                                <i class="fa-solid fa-video text-[11px]"></i>
                                <span>Iniciar / Entrar na Reunião</span>
                            </a>

                            <?php if (!empty($turma['rnp_moderator_pin'])): ?>
                                <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                                    <span class="flex items-center gap-1">
                                        <i class="fa-solid fa-key text-gray-400 text-[10px]"></i>
                                        <span>PIN Moderador:</span>
                                    </span>
                                    <button type="button" onclick="copiarTextoGlobal('<?= htmlspecialchars($turma['rnp_moderator_pin']) ?>', 'PIN copiado: <?= htmlspecialchars($turma['rnp_moderator_pin']) ?>');" class="font-mono font-bold text-[#26247B] hover:text-emerald-700 bg-gray-100 px-2 py-0.5 rounded cursor-pointer transition-colors" title="Clique para copiar">
                                        <?= htmlspecialchars($turma['rnp_moderator_pin']) ?> <i class="fa-regular fa-copy text-[10px] ml-1"></i>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>
                        <!-- Ações do Aluno (Link sempre disponível; a entrada na conferência aguarda o início pelo professor no RNP) -->
                        <div id="box-aluno-sala">
                            <a href="<?= BASE_URL ?>/entrar_aula.php?turma_id=<?= $turma['id'] ?>" target="_blank" class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl transition-all font-google shadow-sm hover:shadow-md">
                                <i class="fa-solid fa-video text-[11px]"></i>
                                <span>Entrar na ConferênciaWeb</span>
                            </a>
                            <p class="text-[10px] text-gray-400 text-center mt-1.5 truncate" title="<?= htmlspecialchars($usuarioAtual['nome'] . ' (' . $usuarioAtual['email'] . ')') ?>">
                                Entrada identificada: <span class="font-medium text-gray-600"><?= htmlspecialchars($usuarioAtual['nome']) ?></span>
                            </p>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div>

            <!-- CARD PRÓXIMAS ATIVIDADES -->
            <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
                <h3 class="text-xs font-medium text-gray-700 font-google mb-2">Próximas entregas</h3>
                <?php if (empty($atividades)): ?>
                    <p class="text-xs text-gray-400">Nenhuma atividade para esta semana.</p>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach (array_slice($atividades, 0, 3) as $ativ): 
                            $statusAln = (!$isProfessor && isset($entregasAluno[$ativ['id']])) ? $entregasAluno[$ativ['id']]['status'] : null;
                        ?>
                            <div onclick="mudarAba('atividades')" class="cursor-pointer hover:bg-gray-50 transition-colors text-xs border-l-2 <?= ($statusAln === 'ANEXADO_NAO_ENVIADO') ? 'border-amber-500 bg-amber-50/50' : (($statusAln === 'ENTREGUE') ? 'border-emerald-600 bg-emerald-50/40' : 'border-emerald-700') ?> pl-2 py-1 rounded-r">
                                <p class="font-medium text-gray-800 truncate"><?= htmlspecialchars($ativ['titulo']) ?></p>
                                <div class="flex items-center justify-between text-[10px] text-gray-400 mt-0.5">
                                    <span>Prazo: <?= !empty($ativ['data_entrega']) ? date('d/m H:i', strtotime($ativ['data_entrega'])) : 'Sem prazo' ?></span>
                                    <?php if ($statusAln === 'ANEXADO_NAO_ENVIADO'): ?>
                                        <span class="text-amber-800 font-semibold bg-amber-100 px-1.5 py-0.2 rounded text-[9px]">Rascunho não enviado</span>
                                    <?php elseif ($statusAln === 'ENTREGUE'): ?>
                                        <span class="text-emerald-800 font-semibold bg-emerald-100 px-1.5 py-0.2 rounded text-[9px]">Entregue</span>
                                    <?php elseif ($statusAln === 'DEVOLVIDO'): ?>
                                        <span class="text-blue-800 font-semibold bg-blue-100 px-1.5 py-0.2 rounded text-[9px]">Nota: <?= number_format($entregasAluno[$ativ['id']]['nota'], 1) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- COLUNA DIREITA: FEED DO MURAL -->
        <div class="lg:col-span-3 space-y-4">
            
            <!-- CAIXA DE NOVO AVISO / COMUNICADO -->
            <?php if ($isProfessor): ?>
                <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm transition-all hover:shadow" id="caixa-anuncio">
                    <form action="<?= BASE_URL ?>/postar_mural.php" method="POST" id="form-novo-aviso-mural" onsubmit="postarAvisoMuralOtimista(event)">
                        <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                        <div class="flex items-center space-x-3" id="linha-anuncio-fechada">
                            <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                 referrerpolicy="no-referrer" 
                                 loading="lazy" 
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';" 
                                 class="w-9 h-9 rounded-full object-cover">
                            <button type="button" onclick="abrirCaixaAnuncio()" class="flex-grow text-left text-xs text-gray-500 py-2.5 px-4 bg-gray-50 hover:bg-gray-100 rounded-full border border-gray-200 transition-colors font-google">
                                Escreva um aviso para sua turma...
                            </button>
                        </div>

                        <!-- Caixa Expandida (Inicialmente oculta) -->
                        <div id="bloco-anuncio-expandido" class="hidden space-y-3 pt-1">
                            <textarea name="conteudo" id="anuncio-texto" required rows="3" placeholder="Escreva um comunicado ou instruções para os alunos..." class="w-full text-sm p-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none"></textarea>
                            <div class="flex items-center justify-end space-x-2 pt-1">
                                <button type="button" onclick="fecharCaixaAnuncio()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg transition-colors font-google">
                                    Cancelar
                                </button>
                                <button type="submit" id="btn-postar-aviso-submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg transition-colors font-google shadow-sm flex items-center gap-1.5">
                                    <i class="fa-solid fa-paper-plane text-[10px]"></i>
                                    <span>Postar</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- FEED DE POSTAGENS -->
            <div id="feed-postagens-vazio" class="<?= (empty($postagens) && empty($atividades)) ? 'block' : 'hidden' ?> bg-white rounded-xl border border-gray-200 p-12 text-center">
                <div class="w-16 h-16 mx-auto mb-3 rounded-full bg-gray-50 flex items-center justify-center text-gray-400 text-2xl">
                    <i class="fa-regular fa-comment-dots"></i>
                </div>
                <p class="text-sm font-medium text-gray-700 font-google">Este é o mural da sua turma</p>
                <p class="text-xs text-gray-400 mt-1">Os comunicados e novidades da disciplina aparecerão aqui.</p>
            </div>

            <div class="space-y-4" id="feed-postagens-mural">
                <?php if (!empty($atividades)): ?>
                    <?php foreach ($atividades as $ativMural):
                        $tipoAtivMural = strtoupper($ativMural['tipo'] ?? 'ATIVIDADE');
                        $iconeMural = ($tipoAtivMural === 'MATERIAL') ? 'fa-book-bookmark' : (($tipoAtivMural === 'PERGUNTA') ? 'fa-circle-question' : 'fa-clipboard-list');
                        $labelTipoMural = ($tipoAtivMural === 'MATERIAL') ? 'um novo material' : (($tipoAtivMural === 'PERGUNTA') ? 'uma nova pergunta' : 'uma nova atividade');
                    ?>
                        <div onclick="mudarAba('atividades')" class="bg-white hover:bg-slate-50/80 rounded-xl border border-gray-200 hover:border-indigo-200 p-4 shadow-sm transition-all cursor-pointer flex items-center justify-between gap-3 group">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-[#26247B] text-white flex items-center justify-center flex-shrink-0 shadow-xs group-hover:scale-105 transition-transform">
                                    <i class="fa-solid <?= $iconeMural ?> text-sm"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-medium text-gray-800 group-hover:text-[#26247B] truncate font-google">
                                        <?= htmlspecialchars($turma['professor_nome'] ?? 'Docente') ?> postou <?= $labelTipoMural ?>: <span class="font-bold"><?= htmlspecialchars($ativMural['titulo']) ?></span>
                                    </p>
                                    <div class="flex items-center gap-2 text-[11px] text-gray-400 mt-0.5 font-google flex-wrap">
                                        <span><?= !empty($ativMural['created_at']) ? date('d/m/Y \à\s H:i', strtotime($ativMural['created_at'])) : '' ?></span>
                                        <?php if ($tipoAtivMural !== 'MATERIAL'): ?>
                                            <span>&bull;</span>
                                            <span><?= !empty($ativMural['data_entrega']) ? 'Entrega: ' . date('d/m/Y H:i', strtotime($ativMural['data_entrega'])) : 'Sem data limite' ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-xs text-gray-300 group-hover:text-[#26247B] flex-shrink-0"></i>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php
                $turmaId = (int)$turma['id'];
                $renderComentarioItem = function($cmt, $origem, $origemId) use ($isProfessor, $turmaId, $usuarioAtual) {
                    $origemMin = strtolower($origem);
                    $ehDocenteCmt = in_array($cmt['autor_tipo'], ['PROFESSOR', 'ADMIN']) || Turma::isDocenteDaTurma($turmaId, (int)$cmt['usuario_id'], $cmt['autor_tipo']);
                    $podeExcluirCmt = $isProfessor || ($usuarioAtual && in_array($usuarioAtual['tipo'], ['PROFESSOR', 'ADMIN'])) || ((int)($usuarioAtual['id'] ?? 0) === (int)$cmt['usuario_id']);
                    $badgeDocente = $ehDocenteCmt ? '<span class="bg-emerald-100 text-emerald-800 text-[9px] font-bold px-1.5 py-0.5 rounded-full font-google">Docente</span>' : '';
                    $avatar = htmlspecialchars($cmt['autor_avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($cmt['autor_nome']) . '&background=047857&color=fff');
                    $nome = htmlspecialchars($cmt['autor_nome']);
                    $data = date('d/m/Y H:i', strtotime($cmt['created_at']));
                    $conteudo = htmlspecialchars($cmt['conteudo']);
                    $btnExcluir = $podeExcluirCmt ? '
                        <button type="button" onclick="event.stopPropagation(); excluirComentario(\'' . $origem . '\', ' . (int)$cmt['id'] . ', ' . (int)$origemId . ')" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Excluir comentário">
                            <i class="fa-regular fa-trash-can text-[11px]"></i>
                        </button>' : '';

                    return '
                    <div id="comentario-' . $origemMin . '-' . (int)$cmt['id'] . '" class="flex items-start justify-between gap-2.5 p-2.5 rounded-xl bg-gray-50/70 hover:bg-gray-100/70 transition-colors text-xs border border-gray-100/60">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <img src="' . $avatar . '" referrerpolicy="no-referrer" loading="lazy" onerror="this.onerror=null; this.src=\'https://ui-avatars.com/api/?name=' . urlencode($cmt['autor_nome'] ?? 'User') . '&background=047857&color=fff\';" class="w-6 h-6 rounded-full object-cover mt-0.5 flex-shrink-0" alt="Avatar">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-gray-800 font-google text-xs">' . $nome . '</span>
                                    ' . $badgeDocente . '
                                    <span class="text-[10px] text-gray-400 font-google">' . $data . '</span>
                                </div>
                                <p class="text-gray-700 font-google text-xs mt-0.5 whitespace-pre-line leading-relaxed">' . $conteudo . '</p>
                            </div>
                        </div>
                        ' . $btnExcluir . '
                    </div>';
                };
                ?>
                <?php if (!empty($postagens)): ?>
                    <?php foreach ($postagens as $p): 
                        $podeEditarPost = $isProfessor || ($usuarioAtual && (int)$usuarioAtual['id'] === (int)$p['usuario_id']);
                        $foiEditado = !empty($p['updated_at']) && $p['updated_at'] > $p['created_at'];

                        // Expiração da gravação vinculada ao post do Mural
                        $postDiasExpira = isset($p['gravacao_dias_ate_expirar']) && $p['gravacao_dias_ate_expirar'] !== null
                                          ? (int)$p['gravacao_dias_ate_expirar'] : null;
                        $postGravacaoExpirada = ($postDiasExpira !== null && $postDiasExpira < 0);

                        // Detecta se o post aponta para uma gravação que foi excluída manualmente
                        // (o JOIN retorna gravacao_id=NULL quando excluida_em IS NOT NULL)
                        $postLinkGravacaoExcluida = false;
                        if (!empty($p['anexo_url']) && preg_match('/assistir_gravacao\.php\?id=(\d+)/', $p['anexo_url'])) {
                            // Tem link de gravação mas gravacao_id é null → foi excluída
                            $postLinkGravacaoExcluida = (empty($p['gravacao_id']));
                        }

                        // Ninguém vê posts de gravação excluída; alunos também não veem expirada
                        if ($postLinkGravacaoExcluida) continue;
                        if (!$isProfessor && $postGravacaoExpirada) continue;
                    ?>
                        <div class="bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm relative post-card" id="post-<?= $p['id'] ?>">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center space-x-3">
                                    <img src="<?= htmlspecialchars($p['autor_avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($p['autor_nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                         referrerpolicy="no-referrer" 
                                         loading="lazy" 
                                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($p['autor_nome'] ?? 'User') ?>&background=047857&color=fff';" 
                                         class="w-9 h-9 rounded-full object-cover">
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-800 font-google"><?= htmlspecialchars($p['autor_nome']) ?></h4>
                                        <div class="flex items-center gap-1.5 text-[11px] text-gray-400">
                                            <span><?= date('d/m/Y \à\s H:i', strtotime($p['created_at'])) ?></span>
                                            <?php if ($foiEditado): ?>
                                                <span>&bull;</span>
                                                <span class="italic text-gray-400">editado</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($podeEditarPost): ?>
                                    <!-- Menu de Opções ⋮ do Aviso -->
                                    <div class="relative">
                                        <button type="button" onclick="toggleMenuPost(event, <?= $p['id'] ?>)" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors" title="Opções do aviso">
                                            <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                                        </button>
                                        <div id="menu-post-<?= $p['id'] ?>" class="hidden absolute right-0 top-8 w-36 bg-white rounded-xl shadow-xl border border-gray-200 py-1 z-30 text-xs font-google" onclick="event.stopPropagation()">
                                            <button type="button" onclick="abrirModalEditarPost(<?= htmlspecialchars(json_encode([
                                                'id' => $p['id'],
                                                'titulo' => $p['titulo'] ?? '',
                                                'conteudo' => $p['conteudo'] ?? '',
                                                'anexo_url' => $p['anexo_url'] ?? ''
                                            ])) ?>); fecharTodosMenus();" class="w-full text-left px-3.5 py-2 text-gray-700 hover:bg-gray-50 flex items-center gap-2 transition-colors">
                                                <i class="fa-solid fa-pen text-gray-400 text-[11px]"></i>
                                                <span>Editar</span>
                                            </button>
                                            <button type="button" onclick="confirmarExcluirPost(<?= $p['id'] ?>); fecharTodosMenus();" class="w-full text-left px-3.5 py-2 text-red-600 hover:bg-red-50 flex items-center gap-2 transition-colors">
                                                <i class="fa-solid fa-trash-can text-red-500 text-[11px]"></i>
                                                <span>Excluir</span>
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($p['titulo'])): ?>
                                <h4 class="text-sm font-medium text-gray-800 mb-1 font-google"><?= htmlspecialchars($p['titulo']) ?></h4>
                            <?php endif; ?>

                            <div class="text-xs sm:text-sm text-gray-700 whitespace-pre-line leading-relaxed break-words break-all">
                                <?= htmlspecialchars($p['conteudo']) ?>
                            </div>

                            <?php if (!empty($p['anexo_url'])): ?>
                                <?php
                                $isAnexoVideo = false;
                                $tipoAnexoPlayer = 'outro';
                                $urlLower = strtolower($p['anexo_url']);
                                $gravIdMural = null;
                                // Links do player interno são montados com o BASE_URL atual (localhost, túnel ou produção)
                                $anexoHref = $p['anexo_url'];
                                if (preg_match('/assistir_gravacao\.php\?id=(\d+)/', $p['anexo_url'], $mGravId)) {
                                    $gravIdMural = (int)$mGravId[1];
                                    $anexoHref = BASE_URL . '/assistir_gravacao.php?id=' . $gravIdMural;
                                }
                                if (str_contains($urlLower, 'assistir_gravacao.php') || str_contains($urlLower, 'mconf.rnp.br') || str_contains($urlLower, 'conferenciaweb.rnp.br')) {
                                    $isAnexoVideo = true;
                                    $tipoAnexoPlayer = 'conferenciaweb';
                                } elseif (str_ends_with($urlLower, '.mp4') || str_ends_with($urlLower, '.webm')) {
                                    $isAnexoVideo = true;
                                    $tipoAnexoPlayer = 'mp4';
                                }
                                ?>

                                <?php if ($isAnexoVideo): ?>
                                    <div class="mt-3.5 pt-3 border-t border-gray-100">
                                        <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-r from-indigo-50/90 via-purple-50/60 to-slate-50 border border-indigo-100/80 flex items-center justify-between gap-3 flex-wrap">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-10 h-10 rounded-xl bg-[#26247B] text-white flex items-center justify-center flex-shrink-0 shadow-xs">
                                                    <i class="fa-solid fa-film text-sm"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#26247B] text-white uppercase tracking-wider">Gravação de Aula</span>
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white">ConferênciaWeb RNP</span>
                                                        <?php if ($postDiasExpira !== null): ?>
                                                            <?php
                                                            if ($postGravacaoExpirada) {
                                                                $mBadgeClass = 'bg-gray-200 text-gray-600';
                                                                $mBadgeText  = 'Expirada';
                                                            } elseif ($postDiasExpira === 0) {
                                                                $mBadgeClass = 'bg-red-500 text-white';
                                                                $mBadgeText  = 'Expira hoje!';
                                                            } elseif ($postDiasExpira <= 7) {
                                                                $mBadgeClass = 'bg-amber-400 text-white';
                                                                $mBadgeText  = 'Expira em ' . $postDiasExpira . ' dia' . ($postDiasExpira > 1 ? 's' : '');
                                                            } else {
                                                                $mBadgeClass = 'bg-emerald-500 text-white';
                                                                $mBadgeText  = 'Expira em ' . $postDiasExpira . ' dias';
                                                            }
                                                            ?>
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $mBadgeClass ?>"
                                                                  title="Gravações do ConferênciaWeb ficam disponíveis por 30 dias na RNP.">
                                                                <i class="fa-solid <?= $postGravacaoExpirada ? 'fa-calendar-xmark' : 'fa-clock-rotate-left' ?> text-[8px] mr-0.5"></i><?= $mBadgeText ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="text-xs font-semibold text-gray-800 mt-1 truncate"><?= $postLinkGravacaoExcluida ? 'Esta gravação foi excluída pelo docente' : ($postGravacaoExpirada ? 'Esta gravação não está mais disponível na RNP (limite de 30 dias)' : 'Assista à aula online ou baixe o arquivo MP4 para o seu computador') ?></p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2 flex-shrink-0">
                                                <?php if ($postLinkGravacaoExcluida): ?>
                                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 text-red-400 border border-red-100 text-xs font-bold cursor-not-allowed" title="Esta gravação foi excluída pelo docente">
                                                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                                                        <span>Excluída</span>
                                                    </span>
                                                <?php elseif ($postGravacaoExpirada): ?>
                                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gray-200 text-gray-500 text-xs font-bold cursor-not-allowed" title="Esta gravação expirou na RNP após 30 dias">
                                                        <i class="fa-solid fa-calendar-xmark text-[10px]"></i>
                                                        <span>Indisponível</span>
                                                    </span>
                                                <?php else: ?>
                                                    <button type="button" 
                                                            onclick="abrirModalAssistirGravacao('<?= htmlspecialchars(addslashes($anexoHref)) ?>', '<?= htmlspecialchars(addslashes($p['titulo'] ?: 'Gravação da Aula')) ?>', '<?= date('d/m/Y', strtotime($p['created_at'])) ?>', '<?= $tipoAnexoPlayer ?>', <?= (int)($gravIdMural ?: 0) ?>)" 
                                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#26247B] hover:bg-[#1E1B68] text-white text-xs font-bold transition-all shadow-xs active:scale-95">
                                                        <i class="fa-solid fa-play text-[10px]"></i>
                                                        <span>Assistir</span>
                                                    </button>
                                                    <?php if ($gravIdMural): ?>
                                                        <a href="<?= BASE_URL ?>/baixar_gravacao.php?id=<?= $gravIdMural ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-800 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-bold transition-all shadow-2xs" title="Baixar gravação em MP4">
                                                            <i class="fa-solid fa-cloud-arrow-down text-xs"></i>
                                                            <span class="hidden sm:inline">Baixar MP4</span>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="<?= htmlspecialchars($anexoHref) ?>" target="_blank" class="w-8 h-8 rounded-xl bg-white hover:bg-gray-100 border border-gray-200 text-gray-600 hover:text-gray-900 flex items-center justify-center transition-colors shadow-2xs" title="Abrir vídeo em nova aba">
                                                        <i class="fa-solid fa-up-right-from-square text-xs"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-3 pt-3 border-t border-gray-100">
                                        <a href="<?= htmlspecialchars($p['anexo_url']) ?>" target="_blank" class="inline-flex items-center gap-2 text-xs font-medium text-emerald-700 hover:underline font-google break-all">
                                            <i class="fa-solid fa-paperclip"></i>
                                            <span>Material anexo</span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php 
                            $comentsPost = $comentariosMural[(int)$p['id']] ?? []; 
                            $totalComents = count($comentsPost);
                            $comentsAntigos = ($totalComents > 1) ? array_slice($comentsPost, 0, $totalComents - 1) : [];
                            $ultimoComent = ($totalComents > 0) ? $comentsPost[$totalComents - 1] : null;
                            ?>
                            <!-- FÓRUM / COMENTÁRIOS DO AVISO -->
                            <div class="mt-3.5 pt-3 border-t border-gray-100" id="forum-box-mural-<?= $p['id'] ?>">
                                <div class="flex items-center justify-between mb-2">
                                    <button type="button" onclick="toggleFeedComentarios('MURAL', <?= $p['id'] ?>)" class="text-xs font-semibold text-gray-500 hover:text-[#26247B] flex items-center gap-1.5 transition-colors font-google cursor-pointer">
                                        <i class="fa-regular fa-comment-dots text-emerald-700"></i>
                                        <span id="label-contagem-mural-<?= $p['id'] ?>">
                                            <?= $totalComents > 0 ? "{$totalComents} comentário(s) da turma" : "Adicionar comentário para a turma" ?>
                                        </span>
                                    </button>
                                    <?php if ($totalComents > 0): ?>
                                        <span class="text-[10px] text-gray-400 font-google hidden sm:inline">Docente notificado por e-mail</span>
                                    <?php endif; ?>
                                </div>

                                <!-- Lista recolhível de comentários -->
                                <div id="lista-comentarios-mural-<?= $p['id'] ?>" class="<?= ($totalComents > 0) ? 'block' : 'hidden' ?> space-y-2 mb-2.5">
                                    <!-- Botão para Expandir / Recolher Comentários Anteriores -->
                                    <button type="button" id="btn-expandir-antigos-mural-<?= $p['id'] ?>" onclick="expandirComentariosAntigos('MURAL', <?= $p['id'] ?>)" class="<?= ($totalComents > 1) ? 'flex' : 'hidden' ?> items-center gap-1.5 py-1 px-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 transition-colors font-google cursor-pointer group">
                                        <i class="fa-solid fa-chevron-down text-[9px] group-hover:translate-y-0.5 transition-transform" id="icone-expandir-mural-<?= $p['id'] ?>"></i>
                                        <span id="texto-expandir-mural-<?= $p['id'] ?>">Ver <?= count($comentsAntigos) ?> comentário(s) anterior(es)</span>
                                    </button>

                                    <!-- Container de Comentários Anteriores (Oculto até clicar) -->
                                    <div id="comentarios-antigos-mural-<?= $p['id'] ?>" class="hidden space-y-2">
                                        <?php foreach ($comentsAntigos as $cmt): ?>
                                            <?= $renderComentarioItem($cmt, 'MURAL', $p['id']) ?>
                                        <?php endforeach; ?>
                                    </div>

                                    <!-- Container do Comentário Mais Recente e Novos -->
                                    <div id="itens-comentarios-mural-<?= $p['id'] ?>" class="space-y-2">
                                        <?php if ($ultimoComent): ?>
                                            <div onclick="expandirSeRecolhido('MURAL', <?= $p['id'] ?>)" class="<?= ($totalComents > 1) ? 'cursor-pointer' : '' ?>" title="Clique para ver todos os comentários e responder">
                                                <?= $renderComentarioItem($ultimoComent, 'MURAL', $p['id']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Campo de Inserir Comentário -->
                                <form id="form-comentario-mural-<?= $p['id'] ?>" onsubmit="postarComentario(event, 'MURAL', <?= $p['id'] ?>)" class="<?= ($totalComents > 1) ? 'hidden' : 'flex' ?> items-center gap-2 mt-2">
                                    <input type="hidden" name="turma_id" value="<?= $turmaId ?>">
                                    <input type="hidden" name="origem" value="MURAL">
                                    <input type="hidden" name="origem_id" value="<?= $p['id'] ?>">
                                    <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                         referrerpolicy="no-referrer" 
                                         loading="lazy" 
                                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';" 
                                         class="w-7 h-7 rounded-full object-cover flex-shrink-0" alt="Avatar">
                                    <input type="text" name="conteudo" required onkeydown="if(event.key==='Escape'){ this.value=''; this.blur(); }" placeholder="Adicionar comentário para a turma..." class="flex-1 min-w-0 text-xs bg-gray-50/80 hover:bg-gray-100/70 focus:bg-white border border-gray-200 rounded-full px-3.5 py-2 focus:outline-none focus:ring-1 focus:ring-[#26247B] focus:border-[#26247B] transition-all font-google">
                                    <button type="submit" class="flex-shrink-0 w-8 h-8 rounded-full bg-[#26247B] hover:bg-[#1e1c60] active:scale-90 text-white flex items-center justify-center transition-all shadow-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#26247B]/40" title="Publicar comentário e notificar professor" aria-label="Enviar comentário">
                                        <i class="fa-solid fa-paper-plane text-[11px] -ml-0.5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>

    </div>
    </div>

    <!-- ========================================================================= -->
    <!-- ABA 2: ATIVIDADES DA TURMA (ORGANIZADAS POR TÓPICOS E TIPOS)              -->
    <!-- ========================================================================= -->
    <?php
    $topicosMap = [];
    foreach ($topicos as $tp) {
        $topicosMap[(int)$tp['id']] = $tp;
    }

    $atividadesPorTopico = [];
    $atividadesSemTopico = [];

    foreach ($atividades as $ativ) {
        $tid = !empty($ativ['topico_id']) ? (int)$ativ['topico_id'] : 0;
        if ($tid > 0 && isset($topicosMap[$tid])) {
            $atividadesPorTopico[$tid][] = $ativ;
        } else {
            $atividadesSemTopico[] = $ativ;
        }
    }
    ?>
    <div id="aba-conteudo-atividades" class="<?= $abaInicial !== 'atividades' ? 'hidden' : 'anim-fade-in' ?> space-y-6 max-w-4xl mx-auto" style="<?= $abaInicial !== 'atividades' ? 'display: none;' : '' ?>">
        
        <!-- Barra de Ações Superior da Aba Atividades (Compacta e otimizada para smartphone) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-1">
            <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-base sm:text-lg font-bold text-gray-900 font-google">Atividades e Conteúdos</h3>
                <span class="text-xs text-gray-500 bg-gray-100 px-2.5 py-0.5 rounded-full font-google font-medium">
                    <?= count($atividades) ?> publicação(ões)
                </span>
            </div>

            <?php if ($isProfessor): ?>
                <!-- Botão "+ Criar" Dropdown -->
                <div class="relative inline-block text-left w-full sm:w-auto">
                    <button type="button" onclick="toggleMenuCriarAtividade(event)" class="w-full sm:w-auto px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl sm:rounded-full shadow-sm hover:shadow transition-all font-google flex items-center justify-center gap-2 active:scale-98">
                        <i class="fa-solid fa-plus text-sm"></i>
                        <span>Criar Atividade</span>
                        <i class="fa-solid fa-chevron-down text-[10px] ml-1"></i>
                    </button>

                    <div id="dropdown-menu-criar-ativ" class="absolute left-0 right-0 sm:left-auto sm:right-0 mt-2 w-full sm:w-64 bg-white rounded-2xl shadow-xl border border-gray-200 py-2 z-50 text-left font-google text-xs text-gray-700 hidden" onclick="event.stopPropagation()">
                        <!-- Atividade com nota -->
                        <button type="button" onclick="fecharMenuCriarAtiv(); abrirModalCriarAtividade('ATIVIDADE')" class="w-full text-left flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 transition-colors">
                            <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs flex-shrink-0">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </span>
                            <div>
                                <div class="font-bold text-gray-800">Atividade</div>
                                <div class="text-[10px] text-gray-400">Com pontuação, prazo e envio</div>
                            </div>
                        </button>

                        <!-- Material de Estudo -->
                        <button type="button" onclick="fecharMenuCriarAtiv(); abrirModalCriarAtividade('MATERIAL')" class="w-full text-left flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 transition-colors">
                            <span class="w-7 h-7 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center text-xs flex-shrink-0">
                                <i class="fa-solid fa-book-open"></i>
                            </span>
                            <div>
                                <div class="font-bold text-gray-800">Material de estudo</div>
                                <div class="text-[10px] text-gray-400">PDFs, slides e links sem entrega</div>
                            </div>
                        </button>

                        <!-- Pergunta Rápida -->
                        <button type="button" onclick="fecharMenuCriarAtiv(); abrirModalCriarAtividade('PERGUNTA')" class="w-full text-left flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 transition-colors">
                            <span class="w-7 h-7 rounded-full bg-purple-100 text-purple-800 flex items-center justify-center text-xs flex-shrink-0">
                                <i class="fa-solid fa-circle-question"></i>
                            </span>
                            <div>
                                <div class="font-bold text-gray-800">Pergunta / Fórum</div>
                                <div class="text-[10px] text-gray-400">Discussão rápida com a turma</div>
                            </div>
                        </button>

                        <div class="border-t border-gray-100 my-1"></div>

                        <!-- Novo Tópico -->
                        <button type="button" onclick="fecharMenuCriarAtiv(); abrirModalCriarTopico()" class="w-full text-left flex items-center gap-3 px-4 py-2.5 hover:bg-emerald-50 transition-colors text-emerald-800 font-bold">
                            <span class="w-7 h-7 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs flex-shrink-0">
                                <i class="fa-solid fa-folder-plus"></i>
                            </span>
                            <span>Novo Tópico / Módulo</span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Filtro Rápido por Tópicos (Pills com rolagem touch nativa no celular) -->
        <?php if (!empty($topicos)): ?>
            <div class="flex items-center gap-2 overflow-x-auto pb-1.5 no-scrollbar whitespace-nowrap font-google text-xs -mx-1 px-1 touch-pan-x">
                <button type="button" onclick="filtrarTopico('todos')" id="pill-topico-todos" class="pill-topico flex-shrink-0 px-3.5 py-1.5 rounded-full bg-[#26247B] text-white font-semibold transition-all shadow-2xs">
                    Todos os tópicos (<?= count($atividades) ?>)
                </button>
                <?php foreach ($topicos as $tp): 
                    $qtdDoTopico = count($atividadesPorTopico[(int)$tp['id']] ?? []);
                ?>
                    <button type="button" onclick="filtrarTopico(<?= $tp['id'] ?>)" id="pill-topico-<?= $tp['id'] ?>" class="pill-topico flex-shrink-0 px-3.5 py-1.5 rounded-full bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 font-medium transition-all shadow-2xs">
                        <?= htmlspecialchars($tp['nome']) ?> (<?= $qtdDoTopico ?>)
                    </button>
                <?php endforeach; ?>
                <?php if (!empty($atividadesSemTopico)): ?>
                    <button type="button" onclick="filtrarTopico('sem_topico')" id="pill-topico-sem_topico" class="pill-topico flex-shrink-0 px-3.5 py-1.5 rounded-full bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 font-medium transition-all shadow-2xs">
                        Sem Tópico (<?= count($atividadesSemTopico) ?>)
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($atividades)): ?>
            <!-- Estado Vazio -->
            <div class="bg-white rounded-3xl border border-gray-200 p-12 text-center shadow-xs">
                <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center mx-auto mb-4 text-2xl">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 font-google">Nenhuma atividade cadastrada ainda</h3>
                <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto font-google">
                    <?php if ($isProfessor): ?>
                        Clique no botão "+ Criar" acima para adicionar atividades avaliativas, materiais em PDF ou tópicos de aula.
                    <?php else: ?>
                        O professor ainda não publicou tarefas ou materiais para esta turma.
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>

            <!-- RENDERIZAR GRUPOS DE TÓPICOS -->
            <div class="space-y-6" id="lista-topicos-container">
                
                <?php 
                // Função anônima para renderizar card de atividade/material
                $renderCardAtividade = function($ativ) use ($isProfessor, $resumoEntregas, $entregasAluno, $turma, $comentariosAtividades, $usuarioAtual, $renderComentarioItem) {
                    $tipo = $ativ['tipo'] ?? 'ATIVIDADE';
                    $foiEditadaAtiv = !empty($ativ['updated_at']) && $ativ['updated_at'] > $ativ['created_at'];
                    $resAtiv = $resumoEntregas[$ativ['id']] ?? ['entregues' => 0, 'anexados_nao_enviados' => 0, 'pendentes' => 0, 'total_alunos' => 0];
                    $minhaEntrega = (!$isProfessor && isset($entregasAluno[$ativ['id']])) ? $entregasAluno[$ativ['id']] : null;
                    $statusAluno = $minhaEntrega['status'] ?? 'PENDENTE';
                    $bloquearAposPrazo = !empty($ativ['bloquear_apos_prazo']);
                    $prazoExpirado = !empty($ativ['data_entrega']) && (strtotime($ativ['data_entrega']) < time());

                    // Cores e Ícones por tipo
                    $iconeTipo = ($tipo === 'MATERIAL') ? 'fa-book-open' : (($tipo === 'PERGUNTA') ? 'fa-circle-question' : 'fa-clipboard-list');
                    $corIconeBg = ($tipo === 'MATERIAL') ? 'bg-blue-50 text-blue-700 border-blue-200' : (($tipo === 'PERGUNTA') ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                    $tipoLabel = ($tipo === 'MATERIAL') ? 'Material de Estudo' : (($tipo === 'PERGUNTA') ? 'Pergunta' : 'Atividade Avaliativa');
                    ?>
                    <div id="ativ-<?= $ativ['id'] ?>" class="group/card transition-colors">
                        <div class="py-3.5 sm:py-4 px-3.5 sm:px-5 hover:bg-slate-50/80 transition-colors flex flex-col md:flex-row md:items-center justify-between gap-3 group">
                        
                        <div class="flex items-start space-x-3 sm:space-x-3.5 min-w-0 pr-0 sm:pr-2">
                            <!-- Ícone -->
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl sm:rounded-2xl <?= $corIconeBg ?> border flex items-center justify-center text-sm sm:text-base flex-shrink-0 mt-0.5 shadow-2xs">
                                <i class="fa-solid <?= $iconeTipo ?>"></i>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                                    <span class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md <?= $corIconeBg ?> font-google">
                                        <?= $tipoLabel ?>
                                    </span>

                                    <h4 class="text-xs sm:text-sm font-bold text-gray-900 font-google break-words">
                                        <?= htmlspecialchars($ativ['titulo']) ?>
                                    </h4>

                                    <?php if ($tipo === 'ATIVIDADE'): ?>
                                        <span class="text-[10px] sm:text-[11px] font-bold text-emerald-900 bg-emerald-100/70 px-2 py-0.5 rounded-full">
                                            <?= number_format($ativ['pontos'], 1) ?> pts
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($ativ['descricao'])): ?>
                                    <p class="text-xs text-gray-600 line-clamp-2 mt-1 font-google leading-relaxed">
                                        <?= htmlspecialchars($ativ['descricao']) ?>
                                    </p>
                                <?php endif; ?>

                                <?php 
                                $anexosAtiv = !empty($ativ['anexos']) ? $ativ['anexos'] : (!empty($ativ['arquivo_url']) ? [['id' => 0, 'arquivo_url' => $ativ['arquivo_url'], 'arquivo_nome' => $ativ['arquivo_nome'] ?: 'Material Anexo']] : []);
                                if (!empty($anexosAtiv)): 
                                ?>
                                    <div class="mt-2.5 flex flex-wrap gap-2 items-center">
                                        <?php foreach ($anexosAtiv as $anx): 
                                            $urlAnx = $anx['arquivo_url'] ?? '';
                                            if (empty($urlAnx)) continue;
                                            $ehLinkExt = str_starts_with($urlAnx, 'http://') || str_starts_with($urlAnx, 'https://');
                                            $nomeExibicao = $anx['arquivo_nome'] ?: basename($urlAnx);
                                            $extAtiv = strtolower(pathinfo($nomeExibicao, PATHINFO_EXTENSION));
                                            $anexoIdParam = !empty($anx['id']) ? ('&anexo_id=' . (int)$anx['id']) : '';
                                            $urlDownload = $ehLinkExt ? $urlAnx : (BASE_URL . '/download_anexo.php?tipo=atividade&id=' . $ativ['id'] . $anexoIdParam);
                                        ?>
                                            <a href="<?= htmlspecialchars($urlDownload) ?>" target="_blank" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-emerald-50 hover:border-emerald-300 text-gray-700 hover:text-emerald-900 transition-all text-xs font-google group shadow-2xs max-w-full">
                                                <span class="w-5 h-5 rounded-lg bg-gray-100 flex items-center justify-center text-xs flex-shrink-0">
                                                    <?php if ($ehLinkExt): ?>
                                                        <i class="fa-solid fa-arrow-up-right-from-square text-emerald-700 text-[10px]"></i>
                                                    <?php elseif ($extAtiv === 'pdf'): ?>
                                                        <i class="fa-solid fa-file-pdf text-red-600 text-[11px]"></i>
                                                    <?php elseif (in_array($extAtiv, ['doc', 'docx'])): ?>
                                                        <i class="fa-solid fa-file-word text-blue-600 text-[11px]"></i>
                                                    <?php elseif (in_array($extAtiv, ['xls', 'xlsx', 'csv'])): ?>
                                                        <i class="fa-solid fa-file-excel text-emerald-600 text-[11px]"></i>
                                                    <?php elseif (in_array($extAtiv, ['ppt', 'pptx'])): ?>
                                                        <i class="fa-solid fa-file-powerpoint text-amber-600 text-[11px]"></i>
                                                    <?php elseif (in_array($extAtiv, ['zip', 'rar', '7z', 'tar', 'gz'])): ?>
                                                        <i class="fa-solid fa-file-zipper text-purple-600 text-[11px]"></i>
                                                    <?php elseif (in_array($extAtiv, ['png', 'jpg', 'jpeg', 'webp', 'gif'])): ?>
                                                        <i class="fa-solid fa-file-image text-teal-600 text-[11px]"></i>
                                                    <?php else: ?>
                                                        <i class="fa-solid fa-paperclip text-emerald-700 text-[11px]"></i>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="font-semibold truncate max-w-[190px] sm:max-w-[260px] text-[11px]"><?= htmlspecialchars($nomeExibicao) ?></span>
                                                <i class="fa-solid fa-arrow-down text-[9px] text-gray-400 group-hover:text-emerald-700 ml-auto sm:ml-1"></i>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Status e Prazos -->
                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 sm:gap-2 text-[11px] font-google">
                                    <?php if ($tipo === 'ATIVIDADE'): ?>
                                        <?php if ($isProfessor): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-200" title="Alunos com envio concluído">
                                                <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i>
                                                <span><strong><?= $resAtiv['entregues'] ?></strong> entregue(s)</span>
                                            </span>

                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium <?= ($resAtiv['anexados_nao_enviados'] > 0) ? 'bg-amber-100 text-amber-900 border border-amber-300 font-bold' : 'bg-amber-50/70 text-amber-800 border border-amber-200' ?>" title="Alunos que anexaram arquivos mas não clicaram em entregar">
                                                <i class="fa-solid fa-paperclip text-amber-600 text-[10px]"></i>
                                                <span><strong><?= $resAtiv['anexados_nao_enviados'] ?></strong> anexado(s) sem envio</span>
                                            </span>

                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-600 border border-gray-200" title="Alunos sem entrega iniciada">
                                                <i class="fa-regular fa-clock text-gray-400 text-[10px]"></i>
                                                <span><strong><?= $resAtiv['pendentes'] ?></strong> pendente(s)</span>
                                            </span>
                                        <?php else: ?>
                                            <?php if ($statusAluno === 'DEVOLVIDO'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                                    <i class="fa-solid fa-award text-blue-600 text-[10px]"></i>
                                                    <span>Avaliado: <?= number_format($minhaEntrega['nota'] ?? 0, 1) ?> pts</span>
                                                </span>
                                            <?php elseif ($statusAluno === 'ENTREGUE'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                    <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i>
                                                    <span>Concluído e Entregue</span>
                                                </span>
                                            <?php elseif ($statusAluno === 'ANEXADO_NAO_ENVIADO'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                                    <i class="fa-solid fa-triangle-exclamation text-amber-600 text-[10px]"></i>
                                                    <span>Rascunho não enviado</span>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-600 border border-gray-200">
                                                    <i class="fa-regular fa-clock text-gray-400 text-[10px]"></i>
                                                    <span>Pendente de envio</span>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <span class="inline-flex items-center gap-1 text-gray-500 font-google">
                                            <i class="fa-regular fa-calendar-check text-[10px] text-gray-400"></i>
                                            <span><?= !empty($ativ['data_entrega']) ? ('Prazo: ' . date('d/m/Y H:i', strtotime($ativ['data_entrega']))) : 'Sem prazo' ?></span>
                                        </span>

                                        <?php if ($bloquearAposPrazo): ?>
                                            <?php if ($prazoExpirado): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200" title="Envios encerrados após a data limite">
                                                    <i class="fa-solid fa-lock text-[9px]"></i> Envios Encerrados
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-200" title="Novos envios não serão aceitos após o prazo limite">
                                                    <i class="fa-solid fa-lock text-[9px]"></i> Fecha no prazo
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-[11px] text-gray-400">
                                            Publicado em <?= date('d/m/Y', strtotime($ativ['created_at'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Botões de Ação (No celular ocupa largura total para clique fácil e sem quebras) -->
                        <div class="w-full md:w-auto flex items-center justify-end md:justify-start gap-2 pt-2.5 md:pt-0 border-t border-gray-100 md:border-0 mt-2 md:mt-0">
                            <?php if ($isProfessor): ?>
                                <?php if ($tipo === 'ATIVIDADE'): 
                                    $infoPrazoAtiv = NotificacaoService::calcularDescricaoPrazoRestante($ativ['data_entrega'] ?? null);
                                ?>
                                    <button type="button" onclick="abrirModalAcompanharAtividade(<?= $ativ['id'] ?>)" class="flex-1 md:flex-initial inline-flex items-center justify-center gap-1.5 px-3.5 py-2 sm:py-1.5 bg-[#26247B] hover:bg-[#1e1c60] text-white text-xs font-semibold rounded-xl shadow-xs transition-colors font-google">
                                        <i class="fa-solid fa-users-viewfinder text-xs"></i>
                                        <span>Entregas</span>
                                    </button>

                                    <form method="POST" action="<?= BASE_URL ?>/enviar_lembrete_atividade.php" class="inline m-0" onsubmit="return confirm('Deseja enviar um e-mail de lembrete (<?= htmlspecialchars(addslashes($infoPrazoAtiv['resumo_curto'])) ?>) da atividade &quot;<?= htmlspecialchars(addslashes($ativ['titulo'])) ?>&quot; para os alunos com entrega pendente?');">
                                        <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                                        <input type="hidden" name="atividade_id" value="<?= $ativ['id'] ?>">
                                        <button type="submit" class="w-9 h-9 rounded-xl flex items-center justify-center text-gray-400 hover:text-amber-600 hover:bg-amber-50 transition-colors border border-gray-200 md:border-0" title="Enviar lembrete por e-mail (<?= htmlspecialchars($infoPrazoAtiv['resumo_curto']) ?>)">
                                            <i class="fa-solid fa-bell text-xs"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <button type="button" onclick="abrirModalEditarAtividade(<?= htmlspecialchars(json_encode([
                                    'id' => $ativ['id'],
                                    'tipo' => $ativ['tipo'] ?? 'ATIVIDADE',
                                    'topico_id' => $ativ['topico_id'] ?? '',
                                    'titulo' => $ativ['titulo'],
                                    'descricao' => $ativ['descricao'] ?? '',
                                    'pontos' => (float)$ativ['pontos'],
                                    'data_entrega' => !empty($ativ['data_entrega']) ? date('Y-m-d\TH:i', strtotime($ativ['data_entrega'])) : '',
                                    'bloquear_apos_prazo' => (int)($ativ['bloquear_apos_prazo'] ?? 0),
                                    'arquivo_url' => $ativ['arquivo_url'] ?? '',
                                    'arquivo_nome' => $ativ['arquivo_nome'] ?? '',
                                    'anexos' => $anexosAtiv
                                ])) ?>)" class="w-9 h-9 rounded-xl flex items-center justify-center text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 transition-colors border border-gray-200 md:border-0" title="Editar">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </button>

                                <button type="button" onclick="confirmarExcluirAtividade(<?= $ativ['id'] ?>)" class="w-9 h-9 rounded-xl flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors border border-gray-200 md:border-0" title="Excluir">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            <?php else: ?>
                                <?php if ($tipo === 'ATIVIDADE'): ?>
                                    <button type="button" onclick="abrirModalEntregarAtividade(<?= htmlspecialchars(json_encode([
                                        'id' => $ativ['id'],
                                        'titulo' => $ativ['titulo'],
                                        'descricao' => $ativ['descricao'] ?? '',
                                        'pontos' => (float)$ativ['pontos'],
                                        'data_entrega' => !empty($ativ['data_entrega']) ? date('d/m/Y H:i', strtotime($ativ['data_entrega'])) : 'Sem prazo',
                                        'bloquear_apos_prazo' => (int)($ativ['bloquear_apos_prazo'] ?? 0),
                                        'prazo_expirado' => $prazoExpirado ? 1 : 0,
                                        'minha_entrega' => $minhaEntrega
                                    ])) ?>)" class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 sm:py-2 rounded-xl text-xs font-bold font-google shadow-xs transition-all active:scale-[0.98] <?= ($statusAluno === 'ANEXADO_NAO_ENVIADO') ? 'bg-amber-600 hover:bg-amber-700 text-white' : (($statusAluno === 'ENTREGUE' || $statusAluno === 'DEVOLVIDO') ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200' : (($bloquearAposPrazo && $prazoExpirado) ? 'bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200' : 'bg-emerald-700 hover:bg-emerald-800 text-white')) ?>">
                                        <i class="fa-solid <?= ($bloquearAposPrazo && $prazoExpirado && !in_array($statusAluno, ['ENTREGUE', 'DEVOLVIDO'])) ? 'fa-lock' : (($statusAluno === 'ANEXADO_NAO_ENVIADO') ? 'fa-paper-plane' : (($statusAluno === 'ENTREGUE') ? 'fa-folder-open' : (($statusAluno === 'DEVOLVIDO') ? 'fa-award' : 'fa-arrow-up-from-bracket'))) ?> text-xs"></i>
                                        <span><?= ($bloquearAposPrazo && $prazoExpirado && !in_array($statusAluno, ['ENTREGUE', 'DEVOLVIDO'])) ? 'Prazo Encerrado' : (($statusAluno === 'ANEXADO_NAO_ENVIADO') ? 'Concluir Envio' : (($statusAluno === 'ENTREGUE') ? 'Ver Meu Envio' : (($statusAluno === 'DEVOLVIDO') ? 'Ver Nota e Feedback' : 'Entregar Trabalho'))) ?></span>
                                    </button>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400 font-google px-2 text-center w-full md:w-auto">Disponível para estudo</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                    </div>

                    <?php 
                    $comentsAtiv = $comentariosAtividades[(int)$ativ['id']] ?? []; 
                    $totalComentsAtiv = count($comentsAtiv);
                    ?>
                    <!-- FÓRUM / COMENTÁRIOS DA ATIVIDADE -->
                    <?php 
                    $comentsAtiv = $comentariosAtividades[(int)$ativ['id']] ?? []; 
                    $totalComentsAtiv = count($comentsAtiv);
                    $comentsAntigosAtiv = ($totalComentsAtiv > 1) ? array_slice($comentsAtiv, 0, $totalComentsAtiv - 1) : [];
                    $ultimoComentAtiv = ($totalComentsAtiv > 0) ? $comentsAtiv[$totalComentsAtiv - 1] : null;
                    ?>
                    <div class="px-4 sm:px-5 pb-3.5 pt-0" id="forum-box-atividade-<?= $ativ['id'] ?>">
                        <div class="flex items-center justify-between border-t border-gray-100/80 pt-2.5">
                            <button type="button" onclick="toggleFeedComentarios('ATIVIDADE', <?= $ativ['id'] ?>)" class="text-xs font-semibold text-gray-500 hover:text-[#26247B] flex items-center gap-1.5 transition-colors font-google cursor-pointer">
                                <i class="fa-regular fa-comment-dots text-emerald-700"></i>
                                <span id="label-contagem-atividade-<?= $ativ['id'] ?>">
                                    <?= $totalComentsAtiv > 0 ? "{$totalComentsAtiv} comentário(s) da turma" : "Adicionar comentário da turma" ?>
                                </span>
                            </button>
                            <?php if ($totalComentsAtiv > 0): ?>
                                <span class="text-[10px] text-gray-400 font-google hidden sm:inline">Docente notificado por e-mail</span>
                            <?php endif; ?>
                        </div>

                        <!-- Lista recolhível de comentários -->
                        <div id="lista-comentarios-atividade-<?= $ativ['id'] ?>" class="<?= ($totalComentsAtiv > 0) ? 'block' : 'hidden' ?> mt-2.5 space-y-2">
                            <!-- Botão para Expandir / Recolher Comentários Anteriores -->
                            <button type="button" id="btn-expandir-antigos-atividade-<?= $ativ['id'] ?>" onclick="expandirComentariosAntigos('ATIVIDADE', <?= $ativ['id'] ?>)" class="<?= ($totalComentsAtiv > 1) ? 'flex' : 'hidden' ?> items-center gap-1.5 py-1 px-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 transition-colors font-google cursor-pointer group">
                                <i class="fa-solid fa-chevron-down text-[9px] group-hover:translate-y-0.5 transition-transform" id="icone-expandir-atividade-<?= $ativ['id'] ?>"></i>
                                <span id="texto-expandir-atividade-<?= $ativ['id'] ?>">Ver <?= count($comentsAntigosAtiv) ?> comentário(s) anterior(es)</span>
                            </button>

                            <!-- Container de Comentários Anteriores (Oculto até clicar) -->
                            <div id="comentarios-antigos-atividade-<?= $ativ['id'] ?>" class="hidden space-y-2">
                                <?php foreach ($comentsAntigosAtiv as $cmt): ?>
                                    <?= $renderComentarioItem($cmt, 'ATIVIDADE', $ativ['id']) ?>
                                <?php endforeach; ?>
                            </div>

                            <!-- Container do Comentário Mais Recente e Novos -->
                            <div id="itens-comentarios-atividade-<?= $ativ['id'] ?>" class="space-y-2">
                                <?php if ($ultimoComentAtiv): ?>
                                    <div onclick="expandirSeRecolhido('ATIVIDADE', <?= $ativ['id'] ?>)" class="<?= ($totalComentsAtiv > 1) ? 'cursor-pointer' : '' ?>" title="Clique para ver todos os comentários e responder">
                                        <?= $renderComentarioItem($ultimoComentAtiv, 'ATIVIDADE', $ativ['id']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Formulário de Comentário na Atividade -->
                        <form id="form-comentario-atividade-<?= $ativ['id'] ?>" onsubmit="postarComentario(event, 'ATIVIDADE', <?= $ativ['id'] ?>)" class="<?= ($totalComentsAtiv > 1) ? 'hidden' : 'flex' ?> items-center gap-2 mt-2 pt-1">
                            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                            <input type="hidden" name="origem" value="ATIVIDADE">
                            <input type="hidden" name="origem_id" value="<?= $ativ['id'] ?>">
                            <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                 referrerpolicy="no-referrer" 
                                 loading="lazy" 
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';" 
                                 class="w-7 h-7 rounded-full object-cover flex-shrink-0" alt="Avatar">
                            <input type="text" name="conteudo" required onkeydown="if(event.key==='Escape'){ this.value=''; this.blur(); }" placeholder="Fazer uma pergunta ou comentário para o professor..." class="flex-1 min-w-0 text-xs bg-white hover:bg-gray-50 focus:bg-white border border-gray-200 rounded-full px-3.5 py-2 focus:outline-none focus:ring-1 focus:ring-[#008245] focus:border-[#008245] transition-all font-google">
                            <button type="submit" class="flex-shrink-0 w-8 h-8 rounded-full bg-[#008245] hover:bg-[#006837] active:scale-90 text-white flex items-center justify-center transition-all shadow-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#008245]/40" title="Enviar e notificar professor" aria-label="Enviar comentário">
                                <i class="fa-solid fa-paper-plane text-[11px] -ml-0.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php }; ?>

                <!-- 1. Tópicos Cadastrados -->
                <?php foreach ($topicos as $tp): 
                    $itensDesteTopico = $atividadesPorTopico[(int)$tp['id']] ?? [];
                ?>
                    <div class="bloco-topico bg-white rounded-2xl sm:rounded-3xl border border-gray-200 overflow-hidden shadow-xs mb-4" data-topico-id="<?= $tp['id'] ?>">
                        <!-- Cabeçalho do Tópico -->
                        <div class="px-4 sm:px-5 py-3 sm:py-4 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-[#26247B]/10 text-[#26247B] flex items-center justify-center text-sm font-bold">
                                    <i class="fa-regular fa-folder-open"></i>
                                </span>
                                <div>
                                    <h3 class="text-sm sm:text-base font-bold text-gray-900 font-google">
                                        <?= htmlspecialchars($tp['nome']) ?>
                                    </h3>
                                    <span class="text-[10px] sm:text-[11px] text-gray-400 font-google">
                                        <?= count($itensDesteTopico) ?> item(ns) neste tópico
                                    </span>
                                </div>
                            </div>

                            <?php if ($isProfessor): ?>
                                <!-- Ações do Tópico (Renomear / Excluir) -->
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="abrirModalEditarTopico(<?= $tp['id'] ?>, '<?= htmlspecialchars(addslashes($tp['nome'])) ?>')" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-emerald-700 hover:bg-white transition-colors" title="Renomear Tópico">
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    <form method="POST" action="<?= BASE_URL ?>/excluir_topico.php" class="inline m-0" onsubmit="return confirm('Deseja excluir o tópico &quot;<?= htmlspecialchars(addslashes($tp['nome'])) ?>&quot;? As atividades deste tópico serão preservadas.');">
                                        <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                                        <input type="hidden" name="topico_id" value="<?= $tp['id'] ?>">
                                        <button type="submit" class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-white transition-colors" title="Excluir Tópico">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Lista de Itens do Tópico -->
                        <?php if (empty($itensDesteTopico)): ?>
                            <div class="p-6 text-center text-xs text-gray-400 font-google">
                                Nenhum material ou atividade vinculado a este tópico ainda.
                            </div>
                        <?php else: ?>
                            <div class="divide-y divide-gray-100">
                                <?php foreach ($itensDesteTopico as $ativ): ?>
                                    <?php $renderCardAtividade($ativ); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <!-- 2. Atividades Sem Tópico -->
                <?php if (!empty($atividadesSemTopico)): ?>
                    <div class="bloco-topico bg-white rounded-2xl sm:rounded-3xl border border-gray-200 overflow-hidden shadow-xs mb-4" data-topico-id="sem_topico">
                        <?php if (!empty($topicos)): ?>
                            <div class="px-4 sm:px-5 py-3 sm:py-3.5 bg-gray-50/70 border-b border-gray-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-xl bg-gray-200 text-gray-600 flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-layer-group"></i>
                                    </span>
                                    <h3 class="text-xs sm:text-sm font-bold text-gray-700 font-google">
                                        Outras Atividades e Materiais (Sem Tópico)
                                    </h3>
                                </div>
                                <span class="text-[10px] sm:text-[11px] text-gray-400 font-google"><?= count($atividadesSemTopico) ?> item(ns)</span>
                            </div>
                        <?php endif; ?>

                        <div class="divide-y divide-gray-100">
                            <?php foreach ($atividadesSemTopico as $ativ): ?>
                                <?php $renderCardAtividade($ativ); ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>

    </div>

    <!-- ========================================================================= -->
    <!-- ABA 3: PESSOAS (PROFESSORES E ALUNOS)                                     -->
    <!-- ========================================================================= -->
    <div id="aba-conteudo-pessoas" class="<?= $abaInicial !== 'pessoas' ? 'hidden' : 'anim-fade-in' ?> space-y-4 sm:space-y-6 max-w-4xl mx-auto" style="<?= $abaInicial !== 'pessoas' ? 'display: none;' : '' ?>">
        
        <!-- Bloco Docentes (Suporte a múltiplos docentes / Co-docentes) -->
        <div class="bg-white rounded-2xl border border-gray-200 p-4 sm:p-6 shadow-sm">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-sm sm:text-lg font-bold text-gray-900 font-google truncate">
                        Professores
                    </h3>
                    <span class="text-[11px] sm:text-xs text-gray-500 font-google bg-gray-100 px-2 py-0.5 rounded-full flex-shrink-0">
                        <?= count($docentesTurma ?? []) ?>
                    </span>
                </div>
                <?php if ($isTitular): ?>
                    <button type="button" onclick="abrirModalConvidarProfessor()" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-medium font-google border border-emerald-200 transition-colors shadow-xs flex-shrink-0">
                        <i class="fa-solid fa-user-plus text-xs"></i>
                        <span class="hidden sm:inline">Convidar professor</span>
                        <span class="sm:hidden">Convidar</span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="divide-y divide-gray-100 mt-2">
                <?php foreach (($docentesTurma ?? []) as $doc): ?>
                    <div class="py-2.5 sm:py-3 flex items-center justify-between gap-2 -mx-1 sm:-mx-2 px-1 sm:px-2 rounded-xl hover:bg-gray-50/60 transition-colors">
                        <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0 pr-1">
                            <img src="<?= htmlspecialchars($doc['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($doc['nome'] ?? 'Docente') . '&background=047857&color=fff') ?>" 
                                 referrerpolicy="no-referrer" 
                                 loading="lazy" 
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($doc['nome'] ?? 'Docente') ?>&background=047857&color=fff';" 
                                 class="w-8 h-8 sm:w-10 sm:h-10 rounded-full object-cover border border-gray-200 flex-shrink-0">
                            <div class="min-w-0">
                                <h4 class="text-xs sm:text-sm font-semibold text-gray-900 font-google truncate"><?= htmlspecialchars($doc['nome']) ?></h4>
                                <p class="text-[11px] sm:text-xs text-gray-500 truncate"><?= htmlspecialchars($doc['email']) ?></p>
                                <?php if (!empty($doc['departamento'])): ?>
                                    <p class="text-[10px] text-gray-400 truncate"><?= htmlspecialchars($doc['departamento']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                            <span class="text-[9px] sm:text-[10px] font-semibold tracking-wide <?= $doc['eh_titular'] ? 'text-emerald-800 bg-emerald-50 border-emerald-200' : 'text-blue-800 bg-blue-50 border-blue-200' ?> px-2 py-0.5 rounded-full border uppercase font-google">
                                <?= $doc['eh_titular'] ? 'Titular' : 'Co-docente' ?>
                            </span>
                            <?php if ($isTitular && !$doc['eh_titular']): ?>
                                <form method="POST" action="<?= BASE_URL ?>/remover_docente_turma.php" class="inline m-0" onsubmit="return confirm('Deseja realmente remover o co-docente &quot;<?= htmlspecialchars(addslashes($doc['nome'])) ?>&quot; desta turma?');">
                                    <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                                    <input type="hidden" name="professor_id" value="<?= $doc['id'] ?>">
                                    <button type="submit" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Remover co-docente da turma">
                                        <i class="fa-solid fa-user-xmark text-xs"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Bloco Alunos -->
        <div class="bg-white rounded-2xl border border-gray-200 p-4 sm:p-6 shadow-sm">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-sm sm:text-lg font-bold text-gray-900 font-google truncate">
                        Colegas de turma
                    </h3>
                    <span class="text-[11px] sm:text-xs text-gray-500 font-google bg-gray-100 px-2 py-0.5 rounded-full flex-shrink-0">
                        <?= count($alunos ?? []) ?>
                    </span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <?php if (!empty($turma['sigaa_id_turma']) && ($isProfessor || $isAdmin)): ?>
                        <button type="button" id="btn-sync-alunos-sigaa" onclick="sincronizarAlunosSigaaTurma()" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold font-google border border-teal-200 transition-all shadow-2xs active:scale-95 flex-shrink-0" title="Sincronizar novos alunos matriculados">
                            <i class="fa-solid fa-arrows-rotate" id="icone-sync-alunos-sigaa"></i>
                            <span id="texto-sync-alunos-sigaa">Sincronizar Alunos</span>
                        </button>
                    <?php endif; ?>
                    <button type="button" onclick="copiarLinkConvite('<?= BASE_URL ?>/convite.php?codigo=<?= htmlspecialchars($turma['codigo']) ?>')" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-medium font-google border border-emerald-200 transition-colors flex-shrink-0" title="Copiar link para convidar alunos">
                        <i class="fa-solid fa-link text-[10px]"></i>
                        <span class="hidden sm:inline">Convidar com link</span>
                        <span class="sm:hidden">Link convite</span>
                    </button>
                </div>
            </div>

            <?php if (empty($alunos)): ?>
                <p class="text-xs text-gray-400 text-center py-8">Nenhum aluno matriculado nesta turma ainda.</p>
            <?php else: ?>
                <div class="divide-y divide-gray-100 mt-2">
                    <?php foreach ($alunos as $al): ?>
                        <div class="py-2.5 sm:py-3 flex items-center justify-between gap-2 group hover:bg-gray-50/60 -mx-1 sm:-mx-2 px-1 sm:px-2 rounded-xl transition-colors">
                            <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0 pr-1">
                                <img src="<?= htmlspecialchars($al['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($al['nome'] ?? 'Aluno') . '&background=047857&color=fff') ?>" 
                                     referrerpolicy="no-referrer" 
                                     loading="lazy" 
                                     onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($al['nome'] ?? 'Aluno') ?>&background=047857&color=fff';" 
                                     class="w-8 h-8 sm:w-9 sm:h-9 rounded-full object-cover border border-gray-200 flex-shrink-0">
                                <div class="min-w-0">
                                    <h4 class="text-xs sm:text-sm font-semibold text-gray-800 font-google truncate"><?= htmlspecialchars($al['nome']) ?></h4>
                                    <p class="text-[11px] sm:text-xs text-gray-400 truncate"><?= htmlspecialchars($al['email']) ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                                <?php if (!empty($al['matricula']) && $al['matricula'] !== '---'): ?>
                                    <span class="hidden sm:inline font-mono text-[10px] sm:text-xs text-gray-500 bg-gray-50 px-1.5 sm:px-2 py-0.5 rounded border border-gray-100"><?= htmlspecialchars($al['matricula']) ?></span>
                                <?php endif; ?>
                                <?php if ($isProfessor): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/remover_aluno_turma.php" class="inline m-0" onsubmit="return confirm('Deseja realmente remover o aluno &quot;<?= htmlspecialchars(addslashes($al['nome'])) ?>&quot; desta turma?');">
                                        <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                                        <input type="hidden" name="aluno_id" value="<?= $al['id'] ?>">
                                        <button type="submit" class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Remover aluno da turma">
                                            <i class="fa-solid fa-user-xmark text-xs"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- ABA: NOTAS (QUADRO DE NOTAS / GRADEBOOK GERAL DA TURMA)                   -->
    <!-- ========================================================================= -->
    <?php if ($isProfessor && !empty($quadroNotas)): 
        $quadroAlunos = $quadroNotas['alunos'];
        $quadroAtividades = $quadroNotas['atividades'];
        $quadroMatriz = $quadroNotas['matriz'];
        $quadroTotalPontos = $quadroNotas['total_pontos_possiveis'];
    ?>
        <div id="aba-conteudo-notas" class="<?= $abaInicial !== 'notas' ? 'hidden' : 'anim-fade-in' ?> space-y-4 sm:space-y-6 max-w-4xl mx-auto" style="<?= $abaInicial !== 'notas' ? 'display: none;' : '' ?>">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 sm:p-6 shadow-sm">
                
                <!-- Cabeçalho compacto mobile-first -->
                <div class="flex items-center justify-between gap-3 flex-wrap pb-3 border-b border-gray-100">
                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                        <h3 class="text-sm font-bold text-gray-900 font-google flex items-center gap-1.5">
                            <i class="fa-solid fa-table-list text-[#26247B]"></i>
                            <span>Quadro de Notas</span>
                        </h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 font-google whitespace-nowrap">
                            <?= count($quadroAlunos) ?> alunos &bull; <?= count($quadroAtividades) ?> atividades com nota
                        </span>
                    </div>
                    <a href="<?= BASE_URL ?>/exportar_notas.php?turma_id=<?= $turma['id'] ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all font-google active:scale-95 whitespace-nowrap" title="Baixar planilha CSV/Excel com as notas de cada aluno">
                        <i class="fa-solid fa-file-excel"></i>
                        <span>Exportar Planilha</span>
                    </a>
                </div>

                <?php if (empty($quadroAlunos)): ?>
                    <div class="text-center py-6 font-google">
                        <div class="w-11 h-11 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-2 text-lg">
                            <i class="fa-solid fa-users-slash"></i>
                        </div>
                        <p class="text-xs font-semibold text-gray-600">Nenhum aluno matriculado nesta turma ainda.</p>
                    </div>
                <?php elseif (empty($quadroAtividades)): ?>
                    <div class="text-center py-6">
                        <div class="w-11 h-11 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center mx-auto mb-2 text-lg">
                            <i class="fa-solid fa-clipboard-question"></i>
                        </div>
                        <p class="text-sm font-bold text-gray-800 font-google">Nenhuma atividade com pontuação cadastrada.</p>
                        <p class="text-xs text-gray-400 mt-1 max-w-xs mx-auto font-google">Crie atividades com nota na aba "Atividades" para o quadro calcular as médias automaticamente.</p>
                    </div>
                <?php else: ?>
                    <!-- Tabela Matriz do Quadro de Notas -->
                    <div class="mt-4 overflow-x-auto border border-gray-200 rounded-2xl shadow-2xs">
                        <table id="tabela-quadro-notas" data-total-pontos="<?= (float)$quadroTotalPontos ?>" class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200 text-gray-700 font-google font-semibold">
                                    <th class="py-3 px-4 min-w-[220px] sticky left-0 bg-gray-50 z-10 border-r border-gray-200">
                                        Aluno
                                    </th>
                                    <?php foreach ($quadroAtividades as $qAtiv): ?>
                                        <th class="py-3 px-4 min-w-[140px] text-center border-r border-gray-100">
                                            <div class="truncate max-w-[150px] mx-auto text-gray-900 font-bold" title="<?= htmlspecialchars($qAtiv['titulo']) ?>">
                                                <?= htmlspecialchars($qAtiv['titulo']) ?>
                                            </div>
                                            <div class="text-[10px] text-gray-400 font-normal mt-0.5">
                                                <?= number_format((float)$qAtiv['pontos'], 1) ?> pts
                                            </div>
                                        </th>
                                    <?php endforeach; ?>
                                    <th class="py-3 px-4 min-w-[110px] text-center bg-emerald-50/70 text-emerald-950 font-bold border-l border-emerald-200">
                                        Média Final
                                        <div class="text-[10px] text-emerald-700 font-normal">0 a 10</div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($quadroAlunos as $qAluno): 
                                    $alId = (int)$qAluno['id'];
                                    $somaAluno = 0.0;
                                ?>
                                    <tr id="linha-quadro-aluno-<?= $alId ?>" data-aluno-nome="<?= htmlspecialchars($qAluno['nome']) ?>" class="hover:bg-gray-50/80 transition-colors">
                                        <!-- Aluno Coluna Fixa -->
                                        <td class="py-3 px-4 sticky left-0 bg-white hover:bg-gray-50 z-10 border-r border-gray-200">
                                            <div class="flex items-center gap-2.5">
                                                <img src="<?= htmlspecialchars($qAluno['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($qAluno['nome']) . '&background=26247B&color=fff') ?>" 
                                                     referrerpolicy="no-referrer" 
                                                     loading="lazy" 
                                                     onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($qAluno['nome']) ?>&background=26247B&color=fff';" 
                                                     class="w-7 h-7 rounded-full object-cover border border-gray-200 flex-shrink-0">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-gray-900 truncate max-w-[160px] font-google">
                                                        <?= htmlspecialchars($qAluno['nome']) ?>
                                                    </div>
                                                    <div class="text-[10px] text-gray-400 truncate max-w-[160px]">
                                                        <?= htmlspecialchars($qAluno['email']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Células das Atividades -->
                                        <?php foreach ($quadroAtividades as $qAtiv): 
                                            $atId = (int)$qAtiv['id'];
                                            $ent = $quadroMatriz[$alId][$atId] ?? null;
                                            $temNota = ($ent && isset($ent['nota']) && $ent['nota'] !== null);
                                            if ($temNota) {
                                                $somaAluno += (float)$ent['nota'];
                                            }
                                            $statusEnt = $ent['status'] ?? 'PENDENTE';
                                        ?>
                                            <td id="celula-nota-<?= $alId ?>-<?= $atId ?>"
                                                data-aluno-id="<?= $alId ?>"
                                                data-ativ-id="<?= $atId ?>"
                                                data-pontos="<?= (float)$qAtiv['pontos'] ?>"
                                                data-nota="<?= $temNota ? (float)$ent['nota'] : '' ?>"
                                                class="celula-nota-item py-3 px-4 text-center border-r border-gray-100 align-middle">
                                                <?php if ($temNota): ?>
                                                    <button type="button" onclick="abrirModalRapidoNota(<?= $atId ?>, <?= $alId ?>, '<?= htmlspecialchars(addslashes($qAluno['nome'])) ?>', <?= (float)$ent['nota'] ?>, '<?= htmlspecialchars(addslashes($ent['feedback_professor'] ?? '')) ?>', <?= (float)$qAtiv['pontos'] ?>)" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-bold text-xs transition-colors" title="Clique para editar nota ou feedback">
                                                        <span><?= number_format((float)$ent['nota'], 1) ?></span>
                                                        <span class="text-[10px] text-gray-400 font-normal">/<?= number_format((float)$qAtiv['pontos'], 0) ?></span>
                                                    </button>
                                                <?php elseif ($statusEnt === 'ENTREGUE'): ?>
                                                    <button type="button" onclick="abrirModalRapidoNota(<?= $atId ?>, <?= $alId ?>, '<?= htmlspecialchars(addslashes($qAluno['nome'])) ?>', null, '', <?= (float)$qAtiv['pontos'] ?>)" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold text-[11px] transition-colors" title="Entregue sem nota! Clique para avaliar.">
                                                        <i class="fa-solid fa-clock text-[9px] text-amber-600"></i>
                                                        <span>Entregue</span>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" onclick="abrirModalRapidoNota(<?= $atId ?>, <?= $alId ?>, '<?= htmlspecialchars(addslashes($qAluno['nome'])) ?>', null, '', <?= (float)$qAtiv['pontos'] ?>)" class="text-gray-300 hover:text-emerald-700 hover:bg-gray-100 px-2 py-1 rounded text-xs transition-colors font-mono" title="Lançar nota">
                                                        —
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>

                                        <!-- Média Final -->
                                        <?php
                                            $mediaFinalAluno = ($quadroTotalPontos > 0) ? (($somaAluno / $quadroTotalPontos) * 10.0) : 0.0;
                                        ?>
                                        <td id="media-final-aluno-<?= $alId ?>" class="py-3 px-4 text-center bg-emerald-50/30 border-l border-emerald-100 font-bold text-xs <?= $mediaFinalAluno >= 7.0 ? 'text-emerald-800' : ($mediaFinalAluno >= 4.0 ? 'text-amber-800' : 'text-red-700') ?>">
                                            <?= number_format($mediaFinalAluno, 1) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    <?php endif; ?>

    <!-- ============================================================================== -->
    <!-- ABA: GRAVAÇÕES (AULAS GRAVADAS NO CONFERÊNCIAWEB / EDUPLAY)                   -->
    <!-- ============================================================================== -->
    <div id="aba-conteudo-gravacoes" class="<?= $abaInicial !== 'gravacoes' ? 'hidden' : 'anim-fade-in' ?> space-y-4 sm:space-y-6 max-w-4xl mx-auto" style="<?= $abaInicial !== 'gravacoes' ? 'display: none;' : '' ?>">

        <!-- CABEÇALHO DA ABA DE GRAVAÇÕES -->
        <div class="bg-white rounded-2xl border border-gray-200 p-4 sm:p-6 shadow-sm font-google">
            <!-- Linha principal: ícone + título + badge + botão ajuda -->
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#26247B]/10 text-[#26247B] flex items-center justify-center text-lg flex-shrink-0">
                        <i class="fa-solid fa-video"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h2 class="text-sm sm:text-base font-bold text-gray-900 leading-tight">Gravações das Aulas</h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-[#26247B] border border-indigo-100 whitespace-nowrap">
                                <?= count($gravacoes ?? []) ?> aula(s)
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-0.5 truncate">Aulas gravadas no ConferênciaWeb RNP</p>
                    </div>
                </div>
                <button type="button"
                        onclick="abrirModalAjudaGravacoes()"
                        class="w-8 h-8 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-400 border border-gray-200 flex items-center justify-center flex-shrink-0 transition-all"
                        title="Como funciona a gravação no ConferênciaWeb RNP">
                    <i class="fa-solid fa-circle-question text-sm"></i>
                </button>
            </div>
            <?php if ($isProfessor): ?>
                <!-- Ações em linha separada no mobile -->
                <div class="flex gap-2 pt-3">
                    <button type="button"
                            onclick="sincronizarGravacoesRnp(<?= (int)$turma['id'] ?>)"
                            id="btn-sinc-gravacoes-rnp"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-[#26247B] border border-indigo-200/80 text-xs font-bold transition-all"
                            title="Buscar novas gravações processadas na sala do ConferênciaWeb">
                        <i class="fa-solid fa-rotate text-xs" id="icone-sinc-rnp"></i>
                        <span>Sincronizar RNP</span>
                    </button>
                    <button type="button"
                            onclick="abrirModalAdicionarGravacao()"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-[#26247B] hover:bg-[#1E1B68] text-white text-xs font-bold transition-all active:scale-95">
                        <i class="fa-solid fa-plus text-xs"></i>
                        <span>Adicionar Gravação</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- LISTAGEM DE GRAVAÇÕES -->
        <?php if (!empty($gravacoes)): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 font-google">
                <?php foreach ($gravacoes as $grav): 
                    $dataAulaFmt = !empty($grav['data_aula']) ? date('d/m/Y', strtotime($grav['data_aula'])) : 'Data não informada';
                    $duracaoFmt = !empty($grav['duracao_minutos']) ? ($grav['duracao_minutos'] >= 60 ? floor($grav['duracao_minutos']/60) . 'h ' . ($grav['duracao_minutos']%60) . 'm' : $grav['duracao_minutos'] . ' min') : null;
                    $temConfWeb = !empty($grav['url_conferenciaweb']) || !empty($grav['rnp_recording_id']);

                    // URLs de reprodução e download direto via SulaClass
                    $urlAssitir = TurmaGravacao::urlPlayerInterno($grav) ?? '';
                    $urlBaixar = TurmaGravacao::urlDownloadInterno($grav);
                    $tipoPlayer = $temConfWeb ? 'conferenciaweb' : 'mp4';
                    $isVisivel = !empty($grav['visivel_alunos']);

                    // Countdown de expiração (gravações ConferênciaWeb RNP - 30 dias)
                    $diasExpira = isset($grav['dias_ate_expirar']) && $grav['dias_ate_expirar'] !== null
                                  ? (int)$grav['dias_ate_expirar'] : null;
                    $gravacaoExpirada = ($diasExpira !== null && $diasExpira < 0);
                ?>
                    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs hover:shadow-md transition-all overflow-hidden flex flex-col group relative <?= !$isVisivel ? 'opacity-85 ring-1 ring-amber-300' : '' ?>">
                        
                        <!-- THUMBNAIL / PREVIEW DO VÍDEO -->
                        <?php if ($gravacaoExpirada): ?>
                            <div class="relative h-44 bg-gradient-to-br from-slate-900 via-gray-900 to-slate-950 flex items-center justify-center overflow-hidden cursor-not-allowed opacity-80"
                                 title="Esta gravação expirou nos servidores da RNP após o limite de 30 dias">
                        <?php else: ?>
                            <div class="relative h-44 bg-gradient-to-br from-[#1A1856] via-[#26247B] to-[#121040] flex items-center justify-center overflow-hidden cursor-pointer group-hover:brightness-105 transition-all"
                                 onclick="abrirModalAssistirGravacao('<?= htmlspecialchars(addslashes($urlAssitir)) ?>', '<?= htmlspecialchars(addslashes($grav['titulo'])) ?>', '<?= $dataAulaFmt ?>', '<?= $tipoPlayer ?>', <?= (int)$grav['id'] ?>)">
                        <?php endif; ?>
                            
                            <!-- Badges Superiores -->
                            <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 z-10">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-purple-600/90 text-white text-[10px] font-bold backdrop-blur-sm shadow-xs">
                                        <i class="fa-solid fa-chalkboard-user text-[8px]"></i>
                                        <span>ConfWeb RNP</span>
                                    </span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-black/40 text-white text-[10px] font-medium backdrop-blur-sm">
                                    <i class="fa-regular fa-calendar text-[9px] mr-1"></i><?= $dataAulaFmt ?>
                                </span>
                            </div>

                            <?php if ($diasExpira !== null): ?>
                                <?php
                                if ($gravacaoExpirada) {
                                    $expiraBadgeClass = 'bg-gray-700/80 text-gray-100';
                                    $expiraIcone = 'fa-calendar-xmark';
                                    $expiraTexto = 'Expirada';
                                } elseif ($diasExpira === 0) {
                                    $expiraBadgeClass = 'bg-red-600/90 text-white';
                                    $expiraIcone = 'fa-triangle-exclamation';
                                    $expiraTexto = 'Expira hoje!';
                                } elseif ($diasExpira <= 7) {
                                    $expiraBadgeClass = 'bg-amber-500/90 text-white';
                                    $expiraIcone = 'fa-triangle-exclamation';
                                    $expiraTexto = 'Expira em ' . $diasExpira . ' dia' . ($diasExpira > 1 ? 's' : '');
                                } else {
                                    $expiraBadgeClass = 'bg-emerald-600/80 text-white';
                                    $expiraIcone = 'fa-clock-rotate-left';
                                    $expiraTexto = 'Expira em ' . $diasExpira . ' dias';
                                }
                                ?>
                                <div class="absolute top-10 right-3 z-10">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold backdrop-blur-sm shadow-xs <?= $expiraBadgeClass ?>"
                                          title="Gravações do ConferênciaWeb ficam disponíveis por 30 dias na RNP.">
                                        <i class="fa-solid <?= $expiraIcone ?> text-[8px]"></i>
                                        <span><?= $expiraTexto ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <?php if ($gravacaoExpirada): ?>
                                <!-- Ícone de bloqueado quando expirado -->
                                <div class="w-14 h-14 rounded-2xl bg-white/10 text-gray-300 border border-white/20 flex flex-col items-center justify-center text-sm shadow-inner z-10">
                                    <i class="fa-solid fa-lock text-base text-gray-300"></i>
                                    <span class="text-[9px] font-bold uppercase tracking-wider mt-0.5 text-gray-300">Expirada</span>
                                </div>
                            <?php else: ?>
                                <!-- Botão Central de Play com Efeito Pulse -->
                                <div class="w-14 h-14 rounded-2xl bg-white/15 group-hover:bg-white/25 text-white border border-white/30 flex items-center justify-center text-xl backdrop-blur-sm shadow-xl transition-all group-hover:scale-110 z-10">
                                    <i class="fa-solid fa-play ml-1"></i>
                                </div>
                            <?php endif; ?>

                            <!-- Grade Decorativa de Fundo -->
                            <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:16px_16px]"></div>

                            <!-- Duração no Canto Inferior Direito -->
                            <?php if ($duracaoFmt): ?>
                                <div class="absolute bottom-2.5 right-2.5 z-10">
                                    <span class="px-2 py-0.5 rounded-md bg-black/70 text-white text-[10px] font-mono font-bold backdrop-blur-xs flex items-center gap-1">
                                        <i class="fa-solid fa-clock text-[8px]"></i>
                                        <span><?= $duracaoFmt ?></span>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <!-- Horário no Canto Inferior Esquerdo (se houver) -->
                            <?php if (!empty($grav['horario_inicio'])): ?>
                                <div class="absolute bottom-2.5 left-2.5 z-10">
                                    <span class="px-2 py-0.5 rounded-md bg-black/50 text-white/90 text-[10px] font-mono backdrop-blur-xs">
                                        <?= substr($grav['horario_inicio'], 0, 5) ?><?= !empty($grav['horario_fim']) ? ' - ' . substr($grav['horario_fim'], 0, 5) : '' ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- CORPO DO CARD -->
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 line-clamp-2 leading-snug group-hover:text-[#26247B] transition-colors" title="<?= htmlspecialchars($grav['titulo']) ?>">
                                    <?= htmlspecialchars($grav['titulo']) ?>
                                </h3>

                                <?php if (!empty($grav['descricao'])): ?>
                                    <p class="text-xs text-gray-500 line-clamp-2 mt-1.5 leading-relaxed">
                                        <?= htmlspecialchars($grav['descricao']) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-xs text-gray-400 italic mt-1.5">
                                        Sem anotações adicionais para esta aula.
                                    </p>
                                <?php endif; ?>

                                <!-- Badges de Gestão do Docente -->
                                <?php if ($isProfessor): ?>
                                    <div class="flex items-center gap-1.5 mt-3 flex-wrap">
                                        <button type="button" 
                                                onclick="alternarVisibilidadeGravacao(<?= (int)$grav['id'] ?>, <?= (int)$turma['id'] ?>)" 
                                                id="badge-visivel-<?= (int)$grav['id'] ?>"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold transition-colors <?= $isVisivel ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100' ?>"
                                                title="Clique para alternar visibilidade para os alunos">
                                            <i class="fa-solid <?= $isVisivel ? 'fa-eye' : 'fa-eye-slash' ?> text-[9px]"></i>
                                            <span><?= $isVisivel ? 'Visível p/ Alunos' : 'Oculto dos Alunos' ?></span>
                                        </button>

                                        <?php if (!empty($grav['compartilhada_mural'])): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-[#26247B] border border-indigo-200" title="Aviso já publicado no Mural">
                                                <i class="fa-solid fa-bullhorn text-[9px]"></i>
                                                <span>No Mural</span>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($gravacaoExpirada): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500 border border-gray-300" title="Esta gravação não está mais disponível na RNP (limite de 30 dias)">
                                                <i class="fa-solid fa-calendar-xmark text-[9px]"></i>
                                                <span>Expirada na RNP</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- RODAPÉ DE AÇÕES -->
                            <div class="pt-4 mt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                                <?php if ($gravacaoExpirada): ?>
                                    <button type="button" 
                                            disabled 
                                            class="flex-1 py-1.5 px-3 rounded-xl bg-gray-100 text-gray-400 text-xs font-bold flex items-center justify-center gap-1.5 border border-gray-200 cursor-not-allowed select-none" 
                                            title="Esta gravação expirou nos servidores da RNP após 30 dias">
                                        <i class="fa-solid fa-lock text-[10px]"></i>
                                        <span>Expirada</span>
                                    </button>
                                <?php else: ?>
                                    <button type="button" 
                                            onclick="abrirModalAssistirGravacao('<?= htmlspecialchars(addslashes($urlAssitir)) ?>', '<?= htmlspecialchars(addslashes($grav['titulo'])) ?>', '<?= $dataAulaFmt ?>', '<?= $tipoPlayer ?>', <?= (int)$grav['id'] ?>)" 
                                            class="flex-1 py-1.5 px-3 rounded-xl bg-gray-50 hover:bg-[#26247B] text-gray-700 hover:text-white text-xs font-bold transition-all flex items-center justify-center gap-1.5 border border-gray-200 hover:border-[#26247B] shadow-2xs">
                                        <i class="fa-solid fa-play text-[10px]"></i>
                                        <span>Assistir</span>
                                    </button>
                                <?php endif; ?>

                                <!-- Botão de Download MP4 (visível para alunos e professor) -->
                                <?php if ($gravacaoExpirada): ?>
                                    <span class="py-1.5 px-2.5 rounded-xl bg-gray-100 text-gray-400 text-xs font-bold border border-gray-200 cursor-not-allowed" title="Gravação expirada na RNP">
                                        <i class="fa-solid fa-cloud-arrow-down text-[11px]"></i>
                                    </span>
                                <?php else: ?>
                                    <a href="<?= htmlspecialchars($urlBaixar) ?>" 
                                       target="_blank" 
                                       class="py-1.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-800 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-bold transition-all flex items-center justify-center gap-1.5 shadow-2xs" 
                                       title="Baixar arquivo de vídeo MP4 da gravação">
                                        <i class="fa-solid fa-cloud-arrow-down text-[11px]"></i>
                                        <span class="hidden sm:inline">Baixar</span>
                                    </a>
                                <?php endif; ?>

                                <?php if ($isProfessor): ?>
                                    <div class="flex items-center gap-1">
                                        <!-- Compartilhar no Mural (apenas se não estiver expirada) -->
                                        <?php if (!$gravacaoExpirada): ?>
                                            <button type="button" 
                                                    onclick="compartilharGravacaoMural(<?= (int)$grav['id'] ?>, <?= (int)$turma['id'] ?>)" 
                                                    class="w-8 h-8 rounded-xl bg-gray-50 hover:bg-indigo-50 text-gray-500 hover:text-[#26247B] border border-gray-200 flex items-center justify-center text-xs transition-colors shadow-2xs" 
                                                    title="Publicar aviso no Mural com o link da gravação">
                                                <i class="fa-solid fa-bullhorn text-[11px]"></i>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Editar -->
                                        <button type="button" 
                                                onclick='abrirModalEditarGravacao(<?= json_encode($grav, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' 
                                                class="w-8 h-8 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-500 hover:text-gray-900 border border-gray-200 flex items-center justify-center text-xs transition-colors shadow-2xs" 
                                                title="Editar dados da gravação">
                                            <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                                        </button>

                                        <!-- Excluir -->
                                        <button type="button" 
                                                onclick="excluirGravacao(<?= (int)$grav['id'] ?>, <?= (int)$turma['id'] ?>)" 
                                                class="w-8 h-8 rounded-xl bg-gray-50 hover:bg-red-50 text-gray-500 hover:text-red-600 border border-gray-200 flex items-center justify-center text-xs transition-colors shadow-2xs" 
                                                title="Excluir gravação">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <!-- EMPTY STATE: NENHUMA GRAVAÇÃO AINDA -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 border border-gray-200 text-center shadow-sm font-google w-full">
                <div class="flex flex-col sm:flex-row sm:items-center sm:text-left gap-4">
                    <!-- Ícone -->
                    <div class="w-14 h-14 mx-auto sm:mx-0 flex-shrink-0 rounded-2xl bg-indigo-50/70 text-[#26247B] border border-indigo-100 flex items-center justify-center text-2xl shadow-inner">
                        <i class="fa-solid fa-video-slash"></i>
                    </div>
                    <!-- Texto -->
                    <div class="flex-1 min-w-0">
                        <h3 class="text-sm font-bold text-gray-900">Nenhuma gravação de aula disponível</h3>
                        <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                            As aulas síncronas gravadas no ConferênciaWeb RNP aparecerão aqui. Use os botões acima para sincronizar ou adicionar manualmente.
                        </p>
                    </div>
                </div>

                <!-- Instruções compactas -->
                <div class="mt-4 p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs text-gray-600 space-y-1.5">
                    <div class="font-bold text-gray-800 flex items-center gap-1.5 text-xs">
                        <i class="fa-solid fa-circle-info text-[#26247B]"></i>
                        <span>Como funciona o ciclo de gravação na RNP:</span>
                    </div>
                    <p class="leading-relaxed"><strong>1. Durante a aula:</strong> O docente clica no botão <strong>"Iniciar Gravação"</strong> na sala do BigBlueButton.</p>
                    <p class="leading-relaxed"><strong>2. Renderização:</strong> A RNP processa o vídeo após encerrar a sala — costuma levar de <strong>30 min a 2 horas</strong>.</p>
                    <p class="leading-relaxed"><strong>3. Disponibilização:</strong> A gravação surge na aba ConferênciaWeb e pode ser sincronizada aqui para assistir ou baixar o MP4.</p>
                </div>
            </div>
        <?php endif; ?>

    </div>

</div>

<!-- MODAL 1: CONFIGURAÇÕES DA SALA RNP (PROFESSOR) -->
<?php if ($isProfessor): ?>
<div id="modal-config-sala" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalConfigSala()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-video text-emerald-700"></i>
                <span>Configurar Videoconferência</span>
            </h3>
            <button type="button" onclick="fecharModalConfigSala()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/salvar_link_manual.php" method="POST" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">

            <!-- Card Informativo do Docente Responsável -->
            <div class="p-3 bg-emerald-50/70 rounded-xl border border-emerald-200 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2.5">
                    <img src="<?= htmlspecialchars($turma['professor_avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($turma['professor_nome'] ?? 'Docente') . '&background=047857&color=fff') ?>" 
                         referrerpolicy="no-referrer" 
                         loading="lazy" 
                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($turma['professor_nome'] ?? 'Docente') ?>&background=047857&color=fff';" 
                         class="w-8 h-8 rounded-full object-cover border border-emerald-300">
                    <div>
                        <div class="font-medium text-gray-900 font-google"><?= htmlspecialchars($turma['professor_nome']) ?></div>
                        <div class="text-[11px] text-gray-600 font-mono"><?= htmlspecialchars($turma['professor_email']) ?></div>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 font-google">Docente Titular</span>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Link da sala no ConferênciaWeb RNP
                </label>
                <input type="url" name="rnp_url" required value="<?= htmlspecialchars($turma['rnp_url'] ?? '') ?>"
                    placeholder="https://conferenciaweb.rnp.br/uemasul/sua-sala"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                <p class="text-[11px] text-gray-400 mt-1">
                    Você pode usar o link da sala institucional criada ou a sala pessoal direta do professor na RNP.
                </p>
            </div>

            <?php if (!empty($turma['rnp_moderator_pin'])): ?>
                <div class="p-3 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-between text-xs">
                    <div>
                        <span class="text-gray-500 font-google">PIN de Moderador:</span>
                        <div class="font-mono font-bold text-gray-800"><?= htmlspecialchars($turma['rnp_moderator_pin']) ?></div>
                    </div>
                    <button type="button" onclick="copiarTextoGlobal('<?= htmlspecialchars($turma['rnp_moderator_pin']) ?>', 'PIN copiado: <?= htmlspecialchars($turma['rnp_moderator_pin']) ?>');" class="text-emerald-700 hover:underline text-xs font-google font-medium">
                        Copiar PIN
                    </button>
                </div>
            <?php endif; ?>

            <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                <?php if ($usuarioAtual['tipo'] === 'ADMIN'): ?>
                    <a href="<?= BASE_URL ?>/turma.php?id=<?= $turma['id'] ?>&reprocessar=1" class="text-xs text-emerald-700 hover:underline font-google inline-flex items-center gap-1.5" title="Disparar robô RNP para vincular e-mail do docente">
                        <i class="fa-solid fa-arrows-rotate text-[11px]"></i>
                        <span>Sincronizar com RNP</span>
                    </a>
                <?php else: ?>
                    <span></span>
                <?php endif; ?>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="fecharModalConfigSala()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                        Salvar alterações
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- MODAL: CRIAR TÓPICO / MÓDULO -->
<div id="modal-criar-topico" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalCriarTopico()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-folder-plus text-emerald-700"></i>
                <span>Adicionar Tópico / Módulo</span>
            </h3>
            <button type="button" onclick="fecharModalCriarTopico()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= BASE_URL ?>/criar_topico.php" method="POST" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    Nome do Tópico ou Unidade <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nome" required placeholder="Ex: Unidade 1 - Fundamentos e Conceitos Iniciais" class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-google">
                <p class="text-[11px] text-gray-400 mt-1 font-google">Agrupe atividades, leituras e slides por semanas ou módulos de ensino.</p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 font-google">
                <button type="button" onclick="fecharModalCriarTopico()" class="px-4 py-2 text-xs text-gray-600 hover:bg-gray-100 rounded-lg">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-sm">Criar Tópico</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: RENOMEAR TÓPICO -->
<div id="modal-editar-topico" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEditarTopico()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-pen text-emerald-700"></i>
                <span>Renomear Tópico</span>
            </h3>
            <button type="button" onclick="fecharModalEditarTopico()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= BASE_URL ?>/editar_topico.php" method="POST" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
            <input type="hidden" name="topico_id" id="edit-topico-id" value="">
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">Novo Nome do Tópico</label>
                <input type="text" name="nome" id="edit-topico-nome" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-google">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 font-google">
                <button type="button" onclick="fecharModalEditarTopico()" class="px-4 py-2 text-xs text-gray-600 hover:bg-gray-100 rounded-lg">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-sm">Salvar Alteração</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: LANÇAMENTO RÁPIDO DE NOTA (GRADEBOOK) -->
<div id="modal-rapido-nota" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalRapidoNota()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                    <i class="fa-solid fa-award text-emerald-700"></i>
                    <span>Lançar / Alterar Nota</span>
                </h3>
                <p id="rapido-aluno-nome" class="text-xs text-gray-500 font-google mt-0.5"></p>
            </div>
            <button type="button" id="btn-x-modal-rapido" onclick="fecharModalRapidoNota()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="form-rapido-nota" method="POST" action="<?= BASE_URL ?>/lancar_nota_atividade.php" onsubmit="salvarNotaModalRapido(event)" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
            <input type="hidden" name="aba_origem" value="notas">
            <input type="hidden" name="atividade_id" id="rapido-ativ-id" value="">
            <input type="hidden" name="aluno_id" id="rapido-aluno-id" value="">
            <input type="hidden" id="rapido-max-pontos-num" value="10">
            <input type="hidden" id="rapido-aluno-nome-raw" value="">

            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1 flex items-center justify-between">
                    <span>Nota Atribuída</span>
                    <span id="rapido-max-pontos" class="text-[11px] text-gray-400">Máximo: 10 pts</span>
                </label>
                <input type="number" step="0.1" min="0" name="nota" id="rapido-nota-val" required class="w-full px-3.5 py-2.5 text-sm font-bold text-gray-900 rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">Feedback do Professor (Opcional)</label>
                <textarea name="feedback" id="rapido-feedback-val" rows="3" placeholder="Comentários sobre o desempenho, acertos ou orientações de correção..." class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none font-google"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 font-google">
                <button type="button" id="btn-cancelar-modal-rapido" onclick="fecharModalRapidoNota()" class="px-4 py-2 text-xs text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">Cancelar</button>
                <button type="submit" id="btn-submit-rapido-nota" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-check"></i>
                    <span>Salvar Nota</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: CRIAR PUBLICAÇÃO (ATIVIDADE, MATERIAL, PERGUNTA) -->
<div id="modal-criar-atividade" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalCriarAtividade()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 id="criar-ativ-modal-titulo" class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                <i id="criar-ativ-modal-icone" class="fa-solid fa-clipboard-list text-emerald-700"></i>
                <span id="criar-ativ-modal-titulo-texto">Criar Nova Atividade</span>
            </h3>
            <button type="button" onclick="fecharModalCriarAtividade()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/criar_atividade.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
            <input type="hidden" name="tipo" id="criar-ativ-tipo" value="ATIVIDADE">

            <!-- Título -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    <span id="criar-ativ-label-titulo">Título da atividade</span> <span class="text-red-500">*</span>
                </label>
                <input type="text" name="titulo" id="criar-ativ-input-titulo" required placeholder="Ex: Exercício Prático 01 - Arquitetura de Redes"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-google">
            </div>

            <!-- Tópico / Módulo -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    Tópico / Módulo
                </label>
                <select name="topico_id" id="criar-ativ-topico" class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                    <option value="">Nenhum tópico (Sem categoria)</option>
                    <?php foreach ($topicos as $tp): ?>
                        <option value="<?= $tp['id'] ?>"><?= htmlspecialchars($tp['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Descrição / Instruções -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1" id="criar-ativ-label-desc">
                    Instruções (opcional)
                </label>
                <textarea name="descricao" id="criar-ativ-input-desc" rows="3" placeholder="Instruções sobre a entrega, formato de arquivo, etc..."
                    class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none font-google"></textarea>
            </div>

            <!-- Box Pontos e Prazo (Oculto se for MATERIAL) -->
            <div id="criar-ativ-box-pontos-prazo" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            Pontuação máxima
                        </label>
                        <input type="number" step="0.5" min="0" name="pontos" id="criar-ativ-input-pontos" value="10.0"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            Data e hora limite
                        </label>
                        <input type="datetime-local" name="data_entrega" id="criar-ativ-input-prazo"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                    </div>
                </div>
                <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-200">
                    <label class="flex items-start gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="bloquear_apos_prazo" value="1" id="criar-ativ-bloquear-apos-prazo" class="mt-0.5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600 h-4 w-4">
                        <div>
                            <span class="text-xs font-semibold text-gray-800 font-google flex items-center gap-1.5">
                                <i class="fa-solid fa-lock text-emerald-700 text-[10px]"></i>
                                Fechar envios após a data limite
                            </span>
                            <p class="text-[11px] text-gray-500 font-google mt-0.5 leading-snug">
                                Não aceitar entregas nem alterações de alunos após a data e hora limite. Você pode alterar essa opção ou estender o prazo a qualquer momento.
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Seção de Anexo / Arquivo de Apoio -->
            <div class="pt-2 border-t border-gray-100">
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1.5 flex items-center justify-between">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-paperclip text-emerald-700"></i>
                        <span>Anexos / Arquivos de Apoio (opcional)</span>
                    </span>
                    <span class="text-[10px] text-gray-400 font-normal">PDF, Word, Slides, ZIP (selecione um ou vários)</span>
                </label>

                <!-- Input de Upload Múltiplo -->
                <div class="border-2 border-dashed border-gray-300 hover:border-emerald-600 rounded-xl p-3 text-center transition-colors bg-gray-50/50 cursor-pointer" onclick="document.getElementById('criar-ativ-arquivo').click()">
                    <input type="file" name="arquivos[]" id="criar-ativ-arquivo" multiple class="hidden" onchange="mostrarMultiplosArquivosCriar(this)">
                    <div class="flex items-center justify-center gap-2 text-xs text-gray-600 font-google">
                        <i class="fa-solid fa-cloud-arrow-up text-emerald-700 text-sm"></i>
                        <span id="nome-arquivo-criar-ativ">Clique para anexar um ou múltiplos arquivos do seu computador</span>
                    </div>
                </div>

                <!-- Lista de Arquivos Selecionados na Criação -->
                <div id="criar-ativ-lista-arquivos" class="space-y-1.5 mt-2 hidden"></div>

                <!-- Ou Link Externo -->
                <div class="mt-2">
                    <input type="url" name="link_externo" placeholder="Ou cole um link do Google Drive, FileSender RNP, etc..."
                        class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 font-google">
                <button type="button" onclick="fecharModalCriarAtividade()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg">
                    Cancelar
                </button>
                <button type="submit" id="criar-ativ-btn-submit" class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl shadow-sm transition-colors">
                    Criar Atividade
                </button>
            </div>
        </form>
    </div>
</div>
<!-- MODAL 3: EDITAR AVISO / COMUNICADO -->
<div id="modal-editar-postagem" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEditarPost()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-pen text-emerald-700"></i>
                <span>Editar Comunicado / Aviso</span>
            </h3>
            <button type="button" onclick="fecharModalEditarPost()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/editar_postagem.php" method="POST" class="space-y-4">
            <input type="hidden" name="postagem_id" id="edit-post-id" value="">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Título do comunicado (opcional)
                </label>
                <input type="text" name="titulo" id="edit-post-titulo" placeholder="Ex: Informações sobre a avaliação"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Conteúdo da mensagem <span class="text-red-500">*</span>
                </label>
                <textarea name="conteudo" id="edit-post-conteudo" required rows="4" placeholder="Escreva o comunicado aqui..."
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Link de material anexo (opcional)
                </label>
                <input type="url" name="anexo_url" id="edit-post-anexo" placeholder="https://drive.google.com/... ou link de arquivo"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalEditarPost()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                    Salvar alterações
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 4: EDITAR ATIVIDADE -->
<div id="modal-editar-atividade" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEditarAtividade()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-pen text-emerald-700"></i>
                <span>Editar Atividade</span>
            </h3>
            <button type="button" onclick="fecharModalEditarAtividade()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/editar_atividade.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="atividade_id" id="edit-ativ-id" value="">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
            <input type="hidden" name="tipo" id="edit-ativ-tipo" value="ATIVIDADE">

            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    <span id="edit-ativ-label-titulo">Título</span> <span class="text-red-500">*</span>
                </label>
                <input type="text" name="titulo" id="edit-ativ-titulo" required
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-google">
            </div>

            <!-- Tópico / Módulo -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    Tópico / Módulo
                </label>
                <select name="topico_id" id="edit-ativ-topico" class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                    <option value="">Nenhum tópico (Sem categoria)</option>
                    <?php foreach ($topicos as $tp): ?>
                        <option value="<?= $tp['id'] ?>"><?= htmlspecialchars($tp['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    Instruções (opcional)
                </label>
                <textarea name="descricao" id="edit-ativ-descricao" rows="3"
                    class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none font-google"></textarea>
            </div>

            <div id="edit-ativ-box-pontos-prazo" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            Pontuação máxima
                        </label>
                        <input type="number" step="0.5" min="0" name="pontos" id="edit-ativ-pontos"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                            Data e hora limite
                        </label>
                        <input type="datetime-local" name="data_entrega" id="edit-ativ-data"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-mono">
                    </div>
                </div>
                <div class="p-2.5 rounded-xl bg-gray-50 border border-gray-200">
                    <label class="flex items-start gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" name="bloquear_apos_prazo" value="1" id="edit-ativ-bloquear-apos-prazo" class="mt-0.5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600 h-4 w-4">
                        <div>
                            <span class="text-xs font-semibold text-gray-800 font-google flex items-center gap-1.5">
                                <i class="fa-solid fa-lock text-emerald-700 text-[10px]"></i>
                                Fechar envios após a data limite
                            </span>
                            <p class="text-[11px] text-gray-500 font-google mt-0.5 leading-snug">
                                Não aceitar entregas nem alterações de alunos após a data e hora limite. Você pode alterar essa opção ou estender o prazo a qualquer momento.
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Seção de Anexo / Arquivo de Apoio -->
            <div class="pt-2 border-t border-gray-100">
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1.5 flex items-center justify-between">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-paperclip text-emerald-700"></i>
                        <span>Anexos / Arquivos de Apoio</span>
                    </span>
                    <span class="text-[10px] text-gray-400 font-normal">PDF, Word, Slides, ZIP ou links</span>
                </label>

                <!-- Bloco de Anexos Existentes (se houver) -->
                <div id="edit-ativ-anexos-existentes-box" class="space-y-1.5 mb-2.5 hidden">
                    <div class="text-[11px] font-semibold text-gray-600 font-google">Anexos atuais:</div>
                    <div id="edit-ativ-anexos-existentes-lista" class="space-y-1"></div>
                </div>

                <!-- Input para anexar novos arquivos -->
                <div class="border-2 border-dashed border-gray-300 hover:border-emerald-600 rounded-xl p-3 text-center transition-colors bg-gray-50/50 cursor-pointer" onclick="document.getElementById('edit-ativ-novos-arquivos').click()">
                    <input type="file" name="novos_arquivos[]" id="edit-ativ-novos-arquivos" multiple class="hidden" onchange="mostrarMultiplosArquivosEditar(this)">
                    <div class="flex items-center justify-center gap-2 text-xs text-gray-600 font-google">
                        <i class="fa-solid fa-cloud-arrow-up text-emerald-700 text-sm"></i>
                        <span id="nome-arquivo-edit-ativ">Clique para adicionar mais arquivos do seu computador</span>
                    </div>
                </div>

                <!-- Lista de novos arquivos selecionados para adicionar -->
                <div id="edit-ativ-lista-novos-arquivos" class="space-y-1.5 mt-2 hidden"></div>

                <!-- Ou Link Externo -->
                <div class="mt-2">
                    <input type="url" name="link_externo" id="edit-ativ-link-externo" placeholder="Ou cole um link do Google Drive, FileSender RNP, etc..."
                        class="w-full px-3 py-1.5 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalEditarAtividade()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                    Salvar alterações
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 5: EDITAR TURMA -->
<div id="modal-editar-turma" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEditarTurma()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-chalkboard-user text-emerald-700"></i>
                <span>Editar Turma</span>
            </h3>
            <button type="button" onclick="fecharModalEditarTurma()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/editar_turma.php" method="POST" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Nome da disciplina / turma <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nome" required value="<?= htmlspecialchars($turma['nome']) ?>"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <!-- Docente Responsável (Para Administradores) -->
            <?php if (!empty($usuarioAtual) && $usuarioAtual['tipo'] === 'ADMIN' && !empty($docentesDisponiveis)): ?>
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Docente Responsável (Professor Titular)
                    </label>
                    <select name="professor_id" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                        <?php foreach ($docentesDisponiveis as $doc): ?>
                            <option value="<?= $doc['id'] ?>" <?= ($doc['id'] == $turma['professor_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($doc['nome']) ?> (<?= htmlspecialchars($doc['email']) ?>) <?= ($doc['tipo'] === 'ADMIN' ? '— Admin' : '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-[10px] text-gray-500 mt-1">
                        O docente selecionado terá acesso total de gerenciamento e moderação na RNP e no SulaClass.
                    </p>
                </div>
            <?php endif; ?>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Descrição da ementa (opcional)
                </label>
                <textarea name="descricao" rows="3" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none"><?= htmlspecialchars($turma['descricao'] ?? '') ?></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Sala Física / Bloco
                    </label>
                    <input type="text" name="sala_fisica" value="<?= htmlspecialchars($turma['sala_fisica'] ?? '') ?>" placeholder="Ex: Lab 03 - Campus Imperatriz"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Cor do Tema
                    </label>
                    <select name="cor_tema" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                        <option value="institucional" <?= in_array($turma['cor_tema'] ?? '', ['institucional', '']) ? 'selected' : '' ?>>Institucional UEMASUL (Azul, Verde e Ouro)</option>
                        <option value="blue" <?= in_array($turma['cor_tema'] ?? '', ['blue', 'indigo', 'purple']) ? 'selected' : '' ?>>Azul UEMASUL</option>
                        <option value="green" <?= in_array($turma['cor_tema'] ?? '', ['green', 'emerald']) ? 'selected' : '' ?>>Verde UEMASUL</option>
                        <option value="gold" <?= ($turma['cor_tema'] ?? '') === 'gold' ? 'selected' : '' ?>>Dourado / Ouro UEMASUL</option>
                        <option value="red" <?= in_array($turma['cor_tema'] ?? '', ['red', 'rose']) ? 'selected' : '' ?>>Vermelho UEMASUL</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-gray-100 flex-wrap gap-2">
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="confirmarArquivarTurma(<?= $turma['id'] ?>)" class="px-3 py-2 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg font-google transition-colors flex items-center gap-1.5" title="Arquivar turma e remover atividades dos painéis (excluída definitivamente após 30 dias)">
                        <i class="fa-solid fa-box-archive text-xs"></i>
                        <span>Arquivar turma</span>
                    </button>
                    <button type="button" onclick="confirmarExcluirTurma(<?= $turma['id'] ?>)" class="px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg font-google transition-colors flex items-center gap-1.5" title="Excluir imediatamente e liberar espaço">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                        <span>Excluir</span>
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="fecharModalEditarTurma()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                        Salvar alterações
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CONVIDAR PROFESSOR (CO-DOCÊNCIA) -->
<?php if ($isTitular): ?>
<div id="modal-convidar-professor" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalConvidarProfessor()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-chalkboard-user text-emerald-700"></i>
                <span>Convidar Professor para a Turma</span>
            </h3>
            <button type="button" onclick="fecharModalConvidarProfessor()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/adicionar_docente_turma.php" method="POST" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">

            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-blue-900 font-google leading-relaxed">
                <i class="fa-solid fa-circle-info mr-1 text-blue-600"></i>
                Professores convidados terão permissão de <strong>co-docência</strong>: poderão postar avisos, criar e corrigir atividades e acompanhar frequências nesta disciplina.
            </div>

            <?php if (!empty($docentesDisponiveisParaCoDocencia)): ?>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Selecione um professor cadastrado:
                    </label>
                    <select name="professor_id" id="select-prof-codocente" onchange="alternarCampoEmailCoDocente(this)" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google">
                        <option value="">-- Selecionar da lista de docentes --</option>
                        <?php foreach ($docentesDisponiveisParaCoDocencia as $dDisp): ?>
                            <option value="<?= $dDisp['id'] ?>">
                                <?= htmlspecialchars($dDisp['nome']) ?> (<?= htmlspecialchars($dDisp['email']) ?>) <?= !empty($dDisp['departamento']) ? ' - ' . htmlspecialchars($dDisp['departamento']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="text-center text-[11px] text-gray-400 font-google">&mdash; ou digite o e-mail &mdash;</div>
            <?php endif; ?>

            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                    E-mail Institucional (@uemasul.edu.br)
                </label>
                <input type="email" name="email" id="input-email-codocente" placeholder="Ex: docente.colega@uemasul.edu.br" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalConvidarProfessor()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                    Adicionar Co-docente
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
<!-- MODAL 6: HISTÓRICO DE E-MAILS DA TURMA (EXCLUSIVO ADMINISTRADOR) -->
<div id="modal-historico-emails" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalHistoricoEmails()">
    <div class="bg-white rounded-2xl max-w-3xl w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] flex flex-col" onclick="event.stopPropagation()">
        <!-- Cabeçalho -->
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4 flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-sm shadow-sm">
                    <i class="fa-solid fa-envelope-circle-check"></i>
                </div>
                <div>
                    <h3 class="text-base font-semibold text-gray-900 font-google">
                        Histórico de Notificações por E-mail
                    </h3>
                    <p class="text-xs text-gray-500">
                        Painel Administrativo: disparos de avisos, novas atividades e lembretes para alunos.
                    </p>
                </div>
            </div>
            <button type="button" onclick="fecharModalHistoricoEmails()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Status do SMTP (Visível exclusivamente para administradores) -->
        <div class="flex-shrink-0 mb-4">
            <?php if (empty(MAIL_SMTP_USER) || MAIL_DRIVER === 'log'): ?>
                <div class="p-3 bg-amber-50/80 border border-amber-200 rounded-xl text-xs text-amber-800 flex items-start justify-between gap-2.5">
                    <div class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-info text-amber-600 mt-0.5 text-sm flex-shrink-0"></i>
                        <div class="space-y-1">
                            <div class="font-bold text-amber-900">Modo de Simulação / Registro em Log</div>
                            <div>
                                Notificações registradas em banco e log local. Para envio real, configure as credenciais no painel SMTP.
                            </div>
                        </div>
                    </div>
                    <a href="<?= BASE_URL ?>/configuracoes_email.php" class="px-2.5 py-1 rounded bg-amber-200/70 hover:bg-amber-200 text-amber-900 font-semibold font-google text-[11px] whitespace-nowrap transition-colors">
                        Configurar SMTP
                    </a>
                </div>
            <?php else: ?>
                <div class="p-3 bg-emerald-50/80 border border-emerald-200 rounded-xl text-xs text-emerald-800 flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-sm flex-shrink-0"></i>
                        <div>
                            <span class="font-bold">Servidor SMTP Ativo:</span> <?= htmlspecialchars(MAIL_SMTP_HOST) ?>:<?= htmlspecialchars(MAIL_SMTP_PORT) ?> (Remetente: <?= htmlspecialchars(MAIL_FROM_EMAIL) ?>)
                        </div>
                    </div>
                    <a href="<?= BASE_URL ?>/configuracoes_email.php" class="px-2.5 py-1 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-900 font-semibold font-google text-[11px] whitespace-nowrap transition-colors">
                        Gerenciar SMTP
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Lista de Notificações -->
        <div class="flex-1 overflow-y-auto pr-1">
            <?php if (empty($historicoNotificacoes)): ?>
                <div class="text-center py-12 px-4 border border-dashed border-gray-200 rounded-xl bg-gray-50/50">
                    <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 flex items-center justify-center text-gray-400 mb-3 text-lg">
                        <i class="fa-regular fa-envelope-open"></i>
                    </div>
                    <div class="text-sm font-medium text-gray-700">Nenhum e-mail registrado nesta turma ainda</div>
                    <p class="text-xs text-gray-500 mt-1 max-w-sm mx-auto">
                        Quando você postar um novo comunicado no mural ou criar uma atividade, as notificações automáticas para os alunos serão listadas aqui.
                    </p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto border border-gray-100 rounded-xl shadow-sm">
                    <table class="w-full text-left text-xs text-gray-600">
                        <thead class="bg-gray-50 border-b border-gray-100 text-gray-700 font-medium">
                            <tr>
                                <th class="py-2.5 px-3">Data/Hora</th>
                                <th class="py-2.5 px-3">Destinatário</th>
                                <th class="py-2.5 px-3">Tipo</th>
                                <th class="py-2.5 px-3">Assunto</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($historicoNotificacoes as $notif): ?>
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="py-2.5 px-3 text-[11px] text-gray-500 whitespace-nowrap">
                                        <?= date('d/m/Y H:i', strtotime($notif['created_at'])) ?>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-medium text-gray-800"><?= htmlspecialchars($notif['destinatario_nome'] ?: 'Aluno') ?></div>
                                        <div class="text-[10px] text-gray-400 font-mono"><?= htmlspecialchars($notif['destinatario_email']) ?></div>
                                    </td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <?php if ($notif['tipo'] === 'AVISO'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                <i class="fa-solid fa-bullhorn text-[9px]"></i> Aviso
                                            </span>
                                        <?php elseif ($notif['tipo'] === 'NOVA_ATIVIDADE'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                                <i class="fa-solid fa-clipboard-list text-[9px]"></i> Nova Atividade
                                            </span>
                                        <?php elseif ($notif['tipo'] === 'LEMBRETE_PRAZO'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="fa-solid fa-clock text-[9px]"></i> Lembrete Prazo
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700">
                                                <?= htmlspecialchars($notif['tipo']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-3 max-w-[200px] truncate" title="<?= htmlspecialchars($notif['titulo']) ?>">
                                        <?= htmlspecialchars($notif['titulo']) ?>
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <?php if ($notif['status'] === 'ENVIADO'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800">
                                                <i class="fa-solid fa-check text-[9px]"></i> Enviado
                                            </span>
                                        <?php elseif ($notif['status'] === 'SIMULADO'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-sky-100 text-sky-800" title="Simulado/Registrado em log (defina SMTP no .env para envio real)">
                                                <i class="fa-solid fa-clipboard-check text-[9px]"></i> Registrado (Log)
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-red-100 text-red-800" title="<?= htmlspecialchars($notif['erro'] ?? 'Erro no envio') ?>">
                                                <i class="fa-solid fa-triangle-exclamation text-[9px]"></i> Falha
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Rodapé do Modal -->
        <div class="flex items-center justify-between pt-4 border-t border-gray-100 mt-4 flex-shrink-0">
            <span class="text-xs text-gray-400">Total: <?= count($historicoNotificacoes ?? []) ?> registro(s)</span>
            <button type="button" onclick="fecharModalHistoricoEmails()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium rounded-lg font-google transition-colors">
                Fechar
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MODAL 7: ACOMPANHAR ENTREGAS DA ATIVIDADE (DOCENTE) -->
<div id="modal-acompanhar-atividade" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalAcompanharAtividade()">
    <div class="bg-white rounded-2xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] flex flex-col" onclick="event.stopPropagation()">
        
        <!-- Cabeçalho -->
        <div class="flex items-start justify-between pb-3 border-b border-gray-100 flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#26247B]/10 text-[#26247B] flex items-center justify-center text-lg flex-shrink-0">
                    <i class="fa-solid fa-users-viewfinder"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#26247B] bg-indigo-50 px-2 py-0.5 rounded">Acompanhamento Docente</span>
                        <span id="acomp-ativ-pontos" class="text-xs font-bold text-gray-700"></span>
                    </div>
                    <h3 id="acomp-ativ-titulo" class="text-base sm:text-lg font-bold text-gray-900 font-google mt-0.5 leading-snug">
                        Carregando atividade...
                    </h3>
                    <p id="acomp-ativ-prazo" class="text-xs text-gray-500 mt-0.5"></p>
                </div>
            </div>
            <button type="button" id="btn-x-modal-acomp" onclick="fecharModalAcompanharAtividade()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Cards de Métricas em Tempo Real -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 my-3 flex-shrink-0">
            <!-- Total de alunos -->
            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-2.5">
                <span class="text-[10px] font-medium text-slate-500 uppercase tracking-wide">Total Alunos</span>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span id="acomp-cnt-total" class="text-xl font-bold text-slate-800">0</span>
                    <span class="text-[11px] text-slate-400">matriculados</span>
                </div>
            </div>

            <!-- Entregues -->
            <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl p-2.5">
                <span class="text-[10px] font-medium text-emerald-800 uppercase tracking-wide flex items-center gap-1">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i> Concluídos
                </span>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span id="acomp-cnt-entregues" class="text-xl font-bold text-emerald-700">0</span>
                    <span class="text-[11px] text-emerald-600">entregues</span>
                </div>
            </div>

            <!-- Anexados sem envio (RASCUNHO) -->
            <div class="bg-amber-50/80 border border-amber-300 rounded-xl p-2.5 ring-1 ring-amber-300/60 shadow-xs">
                <span class="text-[10px] font-bold text-amber-900 uppercase tracking-wide flex items-center gap-1">
                    <i class="fa-solid fa-paperclip text-amber-600 text-[10px]"></i> Anexou s/ envio
                </span>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span id="acomp-cnt-anexados" class="text-xl font-bold text-amber-700">0</span>
                    <span class="text-[11px] text-amber-800 font-medium">rascunho(s)</span>
                </div>
            </div>

            <!-- Pendentes -->
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-2.5">
                <span class="text-[10px] font-medium text-gray-500 uppercase tracking-wide flex items-center gap-1">
                    <i class="fa-regular fa-clock text-gray-400 text-[10px]"></i> Pendentes
                </span>
                <div class="flex items-baseline gap-1.5 mt-0.5">
                    <span id="acomp-cnt-pendentes" class="text-xl font-bold text-gray-600">0</span>
                    <span class="text-[11px] text-gray-400">não iniciaram</span>
                </div>
            </div>
        </div>

        <!-- Barra de Filtros e Busca -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 mb-2 border-b border-gray-100 flex-shrink-0">
            <!-- Abas / Filtros -->
            <div class="flex items-center gap-1 overflow-x-auto pb-1 sm:pb-0 text-xs font-google" id="acomp-filtros-container">
                <button type="button" onclick="filtrarAlunosAcompanhamento('todos')" id="btn-filtro-todos" class="px-2.5 py-1 rounded-lg font-semibold transition-colors bg-[#26247B] text-white whitespace-nowrap">
                    Todos (<span id="acomp-filtro-qtd-todos">0</span>)
                </button>
                <button type="button" onclick="filtrarAlunosAcompanhamento('ENTREGUE')" id="btn-filtro-ENTREGUE" class="px-2.5 py-1 rounded-lg font-medium transition-colors bg-gray-100 hover:bg-emerald-50 text-gray-700 hover:text-emerald-800 whitespace-nowrap">
                    Entregues (<span id="acomp-filtro-qtd-entregues">0</span>)
                </button>
                <button type="button" onclick="filtrarAlunosAcompanhamento('ANEXADO_NAO_ENVIADO')" id="btn-filtro-ANEXADO_NAO_ENVIADO" class="px-2.5 py-1 rounded-lg font-medium transition-colors bg-gray-100 hover:bg-amber-50 text-gray-700 hover:text-amber-800 whitespace-nowrap">
                    Anexados s/ envio (<span id="acomp-filtro-qtd-anexados">0</span>)
                </button>
                <button type="button" onclick="filtrarAlunosAcompanhamento('PENDENTE')" id="btn-filtro-PENDENTE" class="px-2.5 py-1 rounded-lg font-medium transition-colors bg-gray-100 hover:bg-gray-200 text-gray-700 whitespace-nowrap">
                    Pendentes (<span id="acomp-filtro-qtd-pendentes">0</span>)
                </button>
                <button type="button" onclick="filtrarAlunosAcompanhamento('DEVOLVIDO')" id="btn-filtro-DEVOLVIDO" class="px-2.5 py-1 rounded-lg font-medium transition-colors bg-gray-100 hover:bg-blue-50 text-gray-700 hover:text-blue-800 whitespace-nowrap">
                    Avaliados (<span id="acomp-filtro-qtd-avaliados">0</span>)
                </button>
            </div>

            <!-- Busca -->
            <div class="relative w-full sm:w-56 flex-shrink-0">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" id="acomp-busca-aluno" onkeyup="aplicarBuscaAcompanhamento()" placeholder="Buscar aluno..." class="w-full pl-7 pr-3 py-1 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-[#26247B]">
            </div>
        </div>

        <!-- Lista de Alunos e Entregas -->
        <div id="acomp-lista-alunos-container" class="flex-1 overflow-y-auto divide-y divide-gray-100 pr-1">
            <div class="py-12 px-6 flex flex-col items-center justify-center text-center anim-fade-in">
                <div class="relative w-14 h-14 flex items-center justify-center mb-3">
                    <div class="absolute inset-0 rounded-full border-[3px] border-indigo-100 border-t-[#26247B] border-r-[#008245] animate-spin"></div>
                    <div class="absolute inset-1 rounded-full border-2 border-transparent border-b-[#E5A812] border-l-[#C43426] animate-spin-reverse"></div>
                    <i class="fa-solid fa-graduation-cap text-[#26247B] text-base animate-pulse"></i>
                </div>
                <h4 class="text-xs sm:text-sm font-bold text-gray-800 font-google">Carregando entregas dos alunos...</h4>
                <p class="text-[11px] text-gray-400 font-google mt-0.5">Buscando envios, anexos e notas em tempo real</p>
                <div class="flex items-center justify-center gap-1.5 mt-2.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#26247B] animate-bounce [animation-delay:-0.3s]"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#008245] animate-bounce [animation-delay:-0.15s]"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-[#E5A812] animate-bounce"></span>
                </div>
            </div>
        </div>

        <!-- Rodapé -->
        <div class="flex items-center justify-between pt-3 border-t border-gray-100 mt-2 flex-shrink-0 text-xs text-gray-500">
            <span class="flex items-center gap-1.5 text-gray-500 text-[11px]">
                <i class="fa-solid fa-circle-info text-emerald-700"></i>
                <span>Você pode atribuir notas e comentários aos alunos diretamente nesta lista.</span>
            </span>
            <button type="button" id="btn-fechar-modal-acomp" onclick="fecharModalAcompanharAtividade()" class="px-4 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-google font-medium transition-colors">
                Fechar
            </button>
        </div>

    </div>
</div>

<!-- MODAL 8: ENTREGAR ATIVIDADE / MEU ENVIO (ALUNO) -->
<div id="modal-entregar-trabalho" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEntregarAtividade()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] flex flex-col" onclick="event.stopPropagation()">
        
        <!-- Cabeçalho -->
        <div class="flex items-start justify-between pb-3 border-b border-gray-100 flex-shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-base flex-shrink-0">
                    <i class="fa-solid fa-file-arrow-up"></i>
                </div>
                <div>
                    <h3 id="entrega-modal-titulo" class="text-base font-semibold text-gray-900 font-google">
                        Entregar Atividade
                    </h3>
                    <div class="flex items-center gap-2 text-xs text-gray-500 mt-0.5">
                        <span id="entrega-modal-pontos" class="font-bold text-gray-700">10 pts</span>
                        <span>&bull;</span>
                        <span id="entrega-modal-prazo">Sem prazo</span>
                    </div>
                </div>
            </div>
            <button type="button" onclick="fecharModalEntregarAtividade()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto space-y-3.5 py-3 pr-1">

            <!-- Banner de Instruções / Descrição da Atividade -->
            <div id="entrega-modal-desc-box" class="p-3 bg-gray-50 rounded-xl border border-gray-200/80 text-xs text-gray-700 hidden">
                <span class="font-semibold text-gray-900 block mb-1">Instruções do Professor:</span>
                <p id="entrega-modal-descricao" class="whitespace-pre-line text-gray-600"></p>
            </div>

            <!-- Alerta de Prazo Encerrado com Bloqueio -->
            <div id="entrega-bloqueado-alerta" class="hidden rounded-xl p-3.5 bg-rose-50 border border-rose-200 text-rose-900 text-xs">
                <div class="font-bold flex items-center gap-2 text-rose-900 text-sm">
                    <i class="fa-solid fa-lock text-rose-600"></i>
                    <span>Prazo de entrega encerrado</span>
                </div>
                <p class="mt-1.5 text-rose-800 leading-relaxed">
                    O recebimento de trabalhos para esta atividade foi encerrado após o vencimento do prazo (<strong id="entrega-bloqueado-data"></strong>).
                    Novos envios, atualizações ou cancelamentos estão bloqueados pelo professor.
                </p>
                <p class="mt-1 text-[11px] text-rose-700">
                    Se você precisa enviar com atraso, entre em contato diretamente com o seu professor para solicitar a reabertura do prazo.
                </p>
            </div>

            <!-- Banner Dinâmico de Status Atual do Aluno -->
            <div id="entrega-status-banner" class="hidden rounded-xl p-3 text-xs">
                <!-- Preenchido via JS conforme o status -->
            </div>

            <!-- Anexos Atuais Salvos (se houver) -->
            <div id="entrega-anexos-existentes-box" class="hidden p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-semibold text-slate-800 flex items-center gap-1.5 font-google">
                        <i class="fa-solid fa-paperclip text-emerald-700"></i> Seus Anexos do Trabalho:
                    </span>
                    <span class="text-[10px] text-gray-400 font-normal">Arquivos e links enviados</span>
                </div>
                <div id="entrega-anexos-existentes-lista" class="space-y-1.5"></div>
            </div>

            <!-- Formulário de Envio / Rascunho -->
            <form id="form-entrega-aluno" action="<?= BASE_URL ?>/salvar_entrega_aluno.php" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                <input type="hidden" name="atividade_id" id="entrega-form-ativ-id" value="">
                <input type="hidden" name="acao" id="entrega-form-acao" value="entregar">

                <!-- Upload de Múltiplos Arquivos -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1 flex items-center justify-between">
                        <span>Anexar Arquivos do seu Trabalho</span>
                        <span class="text-[10px] text-gray-400 font-normal">PDF, Word, Imagens, ZIP (um ou vários)</span>
                    </label>
                    <div class="border-2 border-dashed border-gray-300 hover:border-emerald-600 rounded-xl p-3 text-center transition-colors bg-gray-50/50 cursor-pointer" onclick="document.getElementById('input-arquivo-entrega').click()">
                        <input type="file" name="arquivos_entrega[]" id="input-arquivo-entrega" multiple class="hidden" onchange="mostrarArquivosEntrega(this)">
                        <div class="flex items-center justify-center gap-2 text-xs text-gray-600 font-google">
                            <i class="fa-solid fa-cloud-arrow-up text-emerald-700 text-sm"></i>
                            <span id="label-arquivo-entrega">Clique para escolher um ou vários arquivos no computador</span>
                        </div>
                    </div>
                    <!-- Lista de novos arquivos selecionados -->
                    <div id="entrega-novos-arquivos-lista" class="space-y-1.5 mt-2 hidden"></div>
                </div>

                <!-- Ou Link Externo -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 font-google mb-1">
                        Ou Link Externo (Google Drive, GitHub, etc.)
                    </label>
                    <input type="url" name="link_externo" id="entrega-link-externo" placeholder="https://drive.google.com/..." class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>

                <!-- Comentário do Aluno -->
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Comentário particular para o professor (opcional)
                    </label>
                    <textarea name="comentario_aluno" id="entrega-comentario-aluno" rows="2" placeholder="Observações sobre seu trabalho..." class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none resize-none"></textarea>
                </div>

                <!-- Botões de Ação -->
                <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-end gap-2" id="entrega-botoes-container">
                    <button type="button" onclick="fecharModalEntregarAtividade()" class="w-full sm:w-auto px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                        Fechar
                    </button>
                    <!-- Salvar como Rascunho (Anexado mas não enviado) -->
                    <button type="submit" id="btn-salvar-rascunho" onclick="document.getElementById('entrega-form-acao').value='rascunho'" class="w-full sm:w-auto px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-medium rounded-lg font-google shadow-xs transition-colors flex items-center justify-center gap-1.5" title="Salva o arquivo como anexo sem concluir o envio oficial">
                        <i class="fa-solid fa-paperclip"></i>
                        <span>Salvar Rascunho</span>
                    </button>
                    <!-- Concluir e Entregar -->
                    <button type="submit" id="btn-concluir-entrega" onclick="document.getElementById('entrega-form-acao').value='entregar'" class="w-full sm:w-auto px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Concluir e Entregar</span>
                    </button>
                </div>
            </form>

            <!-- Formulário para Cancelar Envio (se já entregue) -->
            <div id="box-cancelar-envio" class="hidden pt-2 border-t border-gray-100">
                <form method="POST" action="<?= BASE_URL ?>/salvar_entrega_aluno.php" onsubmit="return confirm('Tem certeza que deseja cancelar o envio desta atividade? Ela retornará para rascunho e você poderá alterar o arquivo.');">
                    <input type="hidden" name="turma_id" value="<?= $turma['id'] ?>">
                    <input type="hidden" name="atividade_id" id="cancelar-envio-ativ-id" value="">
                    <input type="hidden" name="acao" value="cancelar">
                    <button type="submit" class="w-full py-2 px-3 border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium rounded-lg font-google transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Cancelar Envio (Voltar para Rascunho)</span>
                    </button>
                </form>
            </div>

        </div>

    </div>
</div>

<!-- ============================================================================== -->
<!-- MODAL: ASSISTIR GRAVAÇÃO DE AULA (PLAYER EMBUTIDO EDUPLAY / CONFERÊNCIAWEB)  -->
<!-- ============================================================================== -->
<div id="modal-assistir-gravacao" class="fixed inset-0 bg-black z-50 flex items-center justify-center sm:bg-black/85 sm:backdrop-blur-md sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalAssistirGravacao()">
    <!-- Em celulares, o modal ocupa a tela toda sem bordas para maximizar o vídeo em landscape -->
    <div id="player-grav-wrapper" class="bg-slate-900 rounded-none sm:rounded-3xl max-w-4xl w-full border-0 sm:border sm:border-slate-700/80 shadow-2xl flex flex-col overflow-hidden text-white font-google" onclick="event.stopPropagation()">
        
        <!-- Topo do Player -->
        <div class="px-3 sm:px-4 py-2 sm:py-3 bg-slate-950/80 border-b border-slate-800 flex items-center justify-between gap-2 sm:gap-3 flex-shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span id="player-grav-badge-tipo" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-600 text-white flex-shrink-0">
                        ConferênciaWeb RNP
                    </span>
                    <span id="player-grav-data" class="text-xs text-slate-400"></span>
                </div>
                <h3 id="player-grav-titulo" class="text-sm sm:text-base font-bold text-white truncate mt-0.5" title="">
                    Carregando aula...
                </h3>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                <!-- Botão de Download MP4 no Topo do Player -->
                <a id="player-grav-btn-download" 
                   href="#" 
                   target="_blank" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-semibold transition-colors shadow-2xs" 
                   title="Baixar arquivo de vídeo MP4 da gravação">
                    <i class="fa-solid fa-cloud-arrow-down text-[10px]"></i>
                    <span class="hidden sm:inline">Baixar MP4</span>
                </a>
                <a id="player-grav-link-externo" 
                   href="#" 
                   target="_blank" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition-colors shadow-2xs" 
                   title="Abrir no player oficial do ConferênciaWeb">
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    <span class="hidden sm:inline">Abrir Fora</span>
                </a>
                <button type="button" 
                        onclick="fecharModalAssistirGravacao()" 
                        class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition-colors" 
                        title="Fechar Vídeo">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <!-- Botão tela cheia / landscape no mobile -->
                <button type="button" 
                        id="btn-fullscreen-grav"
                        onclick="alternarFullscreenGravacao()" 
                        class="w-8 h-8 rounded-full bg-indigo-700 hover:bg-indigo-600 text-white flex items-center justify-center transition-colors sm:hidden" 
                        title="Girar / Tela cheia">
                    <i id="ico-fullscreen-grav" class="fa-solid fa-expand text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Área de Exibição do Vídeo (Proporção 16:9) -->
        <div class="relative w-full aspect-video bg-black flex items-center justify-center overflow-hidden">
            <!-- Iframe para Eduplay / BBB -->
            <iframe id="player-grav-iframe" 
                    src="" 
                    class="w-full h-full border-0" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                    allowfullscreen 
                    style="display: none;">
            </iframe>

            <!-- Tag Video para MP4 direto -->
            <video id="player-grav-video" 
                   class="w-full h-full" 
                   controls 
                   controlsList="nodownload" 
                   style="display: none;">
                Seu navegador não suporta a reprodução deste vídeo.
            </video>

            <!-- Fallback para restrições de iframe -->
            <div id="player-grav-fallback" class="p-8 text-center max-w-md mx-auto" style="display: none;">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-slate-800 text-purple-400 border border-slate-700 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-play"></i>
                </div>
                <h4 class="text-base font-bold text-white">Assistir no Player da RNP</h4>
                <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
                    Esta gravação requer o player interativo oficial do ConferênciaWeb com sincronização de chat e slides.
                </p>
                <a id="player-grav-fallback-btn" 
                   href="#" 
                   target="_blank" 
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold mt-4 shadow-md transition-all">
                    <span>Abrir Gravação Agora</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            </div>
        </div>

        <!-- Rodapé do Player -->
        <div class="px-4 py-2.5 bg-slate-950/90 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
            <span class="flex items-center gap-1.5 text-[11px]">
                <i class="fa-solid fa-shield-halved text-emerald-400"></i>
                <span>Ambiente Seguro SulaClass &bull; Rede Nacional de Ensino e Pesquisa (RNP)</span>
            </span>
            <button type="button" 
                    onclick="fecharModalAssistirGravacao()" 
                    class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition-colors">
                Fechar
            </button>
        </div>

    </div>
</div>

<!-- ============================================================================== -->
<!-- MODAL: ADICIONAR / EDITAR GRAVAÇÃO DE AULA (DOCENTE)                          -->
<!-- ============================================================================== -->
<?php if ($isProfessor): ?>
<div id="modal-form-gravacao" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalFormGravacao()">
    <div class="bg-white rounded-3xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-gray-100 font-google max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-[#26247B] flex items-center justify-center text-sm">
                    <i class="fa-solid fa-video"></i>
                </div>
                <div>
                    <h3 id="titulo-modal-form-gravacao" class="text-base font-bold text-gray-900 leading-tight">
                        Adicionar Gravação
                    </h3>
                    <p class="text-xs text-gray-500">Cadastre o link da aula gravada no ConferênciaWeb RNP</p>
                </div>
            </div>
            <button type="button" onclick="fecharModalFormGravacao()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="form-cadastrar-gravacao" onsubmit="salvarGravacaoSubmit(event)" class="space-y-4">
            <input type="hidden" name="turma_id" value="<?= (int)$turma['id'] ?>">
            <input type="hidden" name="gravacao_id" id="form-grav-id" value="">

            <!-- Título da Aula -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">
                    Título / Tema da Aula <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="titulo" 
                       id="form-grav-titulo" 
                       required 
                       placeholder="Ex: Aula 05 - Estruturas de Dados e Algoritmos" 
                       class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3.5 py-2.5 focus:border-[#26247B] focus:ring-2 focus:ring-[#26247B]/10 outline-none transition-all">
            </div>

            <!-- Data da Aula e Duração -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">
                        Data da Aula <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           name="data_aula" 
                           id="form-grav-data" 
                           required 
                           value="<?= date('Y-m-d') ?>" 
                           class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3 py-2 focus:border-[#26247B] focus:ring-2 focus:ring-[#26247B]/10 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">
                        Duração Estimada (minutos)
                    </label>
                    <input type="number" 
                           name="duracao_minutos" 
                           id="form-grav-duracao" 
                           min="1" 
                           max="600" 
                           placeholder="Ex: 90" 
                           class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3 py-2 focus:border-[#26247B] focus:ring-2 focus:ring-[#26247B]/10 outline-none transition-all">
                </div>
            </div>

            <!-- Link do ConferênciaWeb (Destaque Principal) -->
            <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/80">
                <label class="block text-xs font-bold text-[#26247B] mb-1 flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded-full bg-[#26247B] text-white flex items-center justify-center text-[9px]"><i class="fa-solid fa-chalkboard-user"></i></span>
                    <span>Link da Gravação no ConferênciaWeb (RNP) <span class="text-red-500">*</span></span>
                </label>
                <input type="url" 
                       name="url_conferenciaweb" 
                       id="form-grav-confweb" 
                       placeholder="https://gravacao.mconf.rnp.br/playback/presentation/..." 
                       class="w-full text-xs sm:text-sm rounded-xl border border-indigo-200 bg-white px-3 py-2 focus:border-[#26247B] focus:ring-2 focus:ring-indigo-100 outline-none transition-all">
                <p class="text-[11px] text-indigo-700 mt-1 leading-snug">
                    Cole o link do ConferênciaWeb ou use o botão <strong>"Sincronizar RNP"</strong> para puxar automaticamente.
                </p>
            </div>

            <!-- Link Direto MP4 (Opcional) -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1 flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[9px]"><i class="fa-solid fa-cloud-arrow-down"></i></span>
                    <span>Link Alternativo para Download MP4 (Opcional)</span>
                </label>
                <input type="url" 
                       name="url_download" 
                       id="form-grav-download" 
                       placeholder="https://drive.google.com/... ou https://..." 
                       class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3 py-2 focus:border-[#26247B] focus:ring-2 focus:ring-[#26247B]/10 outline-none transition-all">
                <p class="text-[11px] text-gray-400 mt-1">
                    Para gravações sincronizadas da RNP, o download direto em MP4 é gerado automaticamente.
                </p>
            </div>

            <!-- Resumo / Descrição da Aula -->
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">
                    Resumo / Tópicos Abordados (Opcional)
                </label>
                <textarea name="descricao" 
                          id="form-grav-descricao" 
                          rows="2" 
                          placeholder="Conteúdo discutido, referências bibliográficas, avisos dados em aula..." 
                          class="w-full text-xs sm:text-sm rounded-xl border border-gray-200 px-3 py-2 focus:border-[#26247B] focus:ring-2 focus:ring-[#26247B]/10 outline-none transition-all resize-none"></textarea>
            </div>

            <!-- Opções de Publicação -->
            <div class="space-y-2 pt-1 border-t border-gray-100">
                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700 select-none">
                    <input type="checkbox" 
                           name="visivel_alunos" 
                           id="form-grav-visivel" 
                           value="1" 
                           checked 
                           class="w-4 h-4 rounded text-[#26247B] focus:ring-[#26247B] border-gray-300">
                    <span class="font-semibold">Tornar gravação visível para os alunos imediatamente</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700 select-none" id="box-check-compartilhar-mural">
                    <input type="checkbox" 
                           name="compartilhar_mural" 
                           id="form-grav-mural" 
                           value="1" 
                           checked 
                           class="w-4 h-4 rounded text-[#26247B] focus:ring-[#26247B] border-gray-300">
                    <span class="font-semibold">Publicar aviso com link no Mural da turma automaticamente</span>
                </label>
            </div>

            <!-- Botões de Ação -->
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" 
                        onclick="fecharModalFormGravacao()" 
                        class="px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-semibold transition-all">
                    Cancelar
                </button>
                <button type="submit" 
                        id="btn-submit-form-grav" 
                        class="px-5 py-2.5 rounded-xl bg-[#26247B] hover:bg-[#1E1B68] text-white text-xs font-bold transition-all shadow-xs flex items-center gap-2">
                    <span id="txt-submit-form-grav">Salvar Gravação</span>
                </button>
            </div>

        </form>

    </div>
</div>
<?php endif; ?>

<!-- ============================================================================== -->
<!-- MODAL: AJUDA / COMO FUNCIONA A GRAVAÇÃO NA RNP                                -->
<!-- ============================================================================== -->
<div id="modal-ajuda-gravacao" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalAjudaGravacoes()">
    <div class="bg-white rounded-3xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-100 font-google max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-[#26247B] flex items-center justify-center text-sm">
                    <i class="fa-solid fa-circle-question"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 leading-tight">
                    Como Funciona a Gravação na RNP
                </h3>
            </div>
            <button type="button" onclick="fecharModalAjudaGravacoes()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="space-y-3.5 text-xs text-gray-600 leading-relaxed">
            <div class="p-3 rounded-2xl bg-indigo-50/70 border border-indigo-100 text-[#26247B]">
                <strong class="font-bold flex items-center gap-1.5 text-xs mb-1">
                    <i class="fa-solid fa-clock"></i> Tempo de Processamento da RNP (Até 2h)
                </strong>
                Ao terminar uma aula gravada, os servidores centrais da RNP iniciam a compilação de áudio, vídeo e slides. Esse processo é assíncrono e leva geralmente de <strong>30 minutos a 2 horas</strong>.
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-[#26247B] text-white flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">1</span>
                <div>
                    <strong class="text-gray-900 block font-bold">Gravar durante a aula:</strong>
                    Quando o professor iniciar a aula no ConferênciaWeb, deve clicar no botão redondo superior <strong>"Iniciar Gravação"</strong> do BigBlueButton.
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-[#26247B] text-white flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">2</span>
                <div>
                    <strong class="text-gray-900 block font-bold">Disponibilidade por 30 dias na RNP:</strong>
                    Após a renderização, a gravação fica disponível no ConferênciaWeb por <strong>30 dias</strong> contados da data da aula. Uma tag nos cards indica quantos dias faltam para a expiração.
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-[#26247B] text-white flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">3</span>
                <div>
                    <strong class="text-gray-900 block font-bold">Assistir e Baixar MP4:</strong>
                    Tanto o docente quanto os alunos podem assistir à aula diretamente pelo SulaClass ou <strong>baixar o arquivo de vídeo MP4</strong> pelo botão <strong>Baixar</strong>, garantindo acesso permanente ao conteúdo mesmo após os 30 dias da RNP!
                </div>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="button" 
                    onclick="fecharModalAjudaGravacoes()" 
                    class="px-5 py-2.5 rounded-xl bg-[#26247B] hover:bg-[#1E1B68] text-white text-xs font-bold transition-all shadow-xs">
                Entendi
            </button>
        </div>

    </div>
</div>

<!-- JAVASCRIPT: ABAS, CONTROLE DE SALA E MODAIS -->
<script>
var TURMA_ID = <?= (int)$turma['id'] ?>;
var BASE_URL = '<?= BASE_URL ?>';
var rnpStatus = '<?= $turma['rnp_status'] ?>';
window.USUARIO_ATUAL_ID = <?= (int)($usuarioAtual['id'] ?? 0) ?>;
window.USUARIO_ATUAL_NOME = <?= json_encode($usuarioAtual['nome'] ?? 'Você') ?>;
window.USUARIO_ATUAL_AVATAR = <?= json_encode($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>;
window.USUARIO_ATUAL_TIPO = <?= json_encode($usuarioAtual['tipo'] ?? 'ALUNO') ?>;

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

// Checagem de provisionamento inicial da sala RNP
async function checarStatusSalaInstantaneo() {
    if (rnpStatus !== 'PROVISIONANDO') return;
    try {
        const resp = await fetch(`${BASE_URL}/status_sala.php?turma_id=${TURMA_ID}&_t=${Date.now()}`, {
            cache: 'no-cache',
            headers: { 'Cache-Control': 'no-cache' }
        });
        if (!resp.ok) return;
        const data = await resp.json();
        if (data.sucesso && (data.rnp_status === 'ATIVA' || data.rnp_status === 'ERRO')) {
            window.location.reload();
        }
    } catch (err) {
        // Silencioso
    }
}

if (rnpStatus === 'PROVISIONANDO') {
    setInterval(checarStatusSalaInstantaneo, 5000);
}

// Copiar Link do Convite
function copiarLinkConvite(url) {
    if (typeof window.copiarTextoGlobal === 'function') {
        window.copiarTextoGlobal(url, 'Link de convite da turma copiado!');
    } else {
        prompt('Copie o link abaixo:', url);
    }
}

// Copiar Código
function copiarCodigo(codigo) {
    if (typeof window.copiarTextoGlobal === 'function') {
        window.copiarTextoGlobal(codigo, 'Código da turma copiado: ' + codigo);
    } else {
        prompt('Copie o código abaixo:', codigo);
    }
}

// Alternar Abas (Mural, Atividades, Pessoas, Notas, Gravações)
function mudarAba(aba) {
    const abasPossiveis = ['mural', 'atividades', 'pessoas', 'notas', 'gravacoes'];
    const classeInativa = 'flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-200/60 transition-all flex items-center justify-center gap-1.5 sm:gap-2 font-google cursor-pointer focus:outline-none whitespace-nowrap';
    const classeAtiva = 'flex-1 lg:flex-initial px-2 sm:px-6 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#26247B] text-white shadow-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2 font-google cursor-pointer focus:outline-none whitespace-nowrap';

    abasPossiveis.forEach(a => {
        const c = document.getElementById(`aba-conteudo-${a}`);
        const b = document.getElementById(`aba-btn-${a}`);
        if (c) {
            c.classList.add('hidden');
            c.style.display = 'none';
            c.classList.remove('anim-fade-in');
        }
        if (b) {
            b.className = classeInativa;
        }
    });

    const alvoConteudo = document.getElementById(`aba-conteudo-${aba}`);
    const alvoBtn = document.getElementById(`aba-btn-${aba}`);
    if (alvoConteudo) {
        alvoConteudo.classList.remove('hidden');
        alvoConteudo.style.display = 'block';
        void alvoConteudo.offsetWidth; // Dispara reflow para reiniciar animação suave
        alvoConteudo.classList.add('anim-fade-in');
    }
    if (alvoBtn) {
        alvoBtn.className = classeAtiva;
    }

    // Atualizar parâmetro 'aba' na URL sem recarregar a página
    try {
        const url = new URL(window.location);
        url.searchParams.set('aba', aba);
        window.history.replaceState({}, '', url);
    } catch (e) {}
}

// Caixa de Anúncio
function abrirCaixaAnuncio() {
    document.getElementById('linha-anuncio-fechada').classList.add('hidden');
    const bloco = document.getElementById('bloco-anuncio-expandido');
    bloco.classList.remove('hidden');
    bloco.classList.remove('anim-fade-in');
    void bloco.offsetWidth;
    bloco.classList.add('anim-fade-in');
    const txt = document.getElementById('anuncio-texto');
    if (txt) txt.focus();
}

function fecharCaixaAnuncio() {
    const txt = document.getElementById('anuncio-texto') || document.querySelector('#bloco-anuncio-expandido textarea[name="conteudo"]');
    if (txt) {
        txt.value = '';
    }
    document.getElementById('bloco-anuncio-expandido').classList.add('hidden');
    const linha = document.getElementById('linha-anuncio-fechada');
    if (linha) {
        linha.classList.remove('hidden');
        linha.classList.remove('anim-fade-in');
        void linha.offsetWidth;
        linha.classList.add('anim-fade-in');
    }
}

// Modal Convidar Professor (Co-docência)
function abrirModalConvidarProfessor() {
    const m = document.getElementById('modal-convidar-professor');
    if (m) m.style.display = 'flex';
}

function fecharModalConvidarProfessor() {
    const m = document.getElementById('modal-convidar-professor');
    if (m) m.style.display = 'none';
}

function alternarCampoEmailCoDocente(select) {
    const emailInput = document.getElementById('input-email-codocente');
    if (select.value && emailInput) {
        emailInput.value = '';
    }
}

// Modal Configuração da Sala (display: none / flex)
function abrirModalConfigSala() {
    const m = document.getElementById('modal-config-sala');
    if (m) m.style.display = 'flex';
}

function fecharModalConfigSala() {
    const m = document.getElementById('modal-config-sala');
    if (m) m.style.display = 'none';
}

// Modal Criar Atividade
function toggleMenuCriarAtividade(e) {
    e.stopPropagation();
    const m = document.getElementById('dropdown-menu-criar-ativ');
    if (m) m.classList.toggle('hidden');
}

function fecharMenuCriarAtiv() {
    const m = document.getElementById('dropdown-menu-criar-ativ');
    if (m) m.classList.add('hidden');
}

document.addEventListener('click', fecharMenuCriarAtiv);

function abrirModalCriarAtividade(tipo = 'ATIVIDADE') {
    fecharMenuCriarAtiv();
    const inputTipo = document.getElementById('criar-ativ-tipo');
    const tituloTexto = document.getElementById('criar-ativ-modal-titulo-texto');
    const iconeEl = document.getElementById('criar-ativ-modal-icone');
    const labelTitulo = document.getElementById('criar-ativ-label-titulo');
    const inputTitulo = document.getElementById('criar-ativ-input-titulo');
    const boxPontosPrazo = document.getElementById('criar-ativ-box-pontos-prazo');
    const btnSubmit = document.getElementById('criar-ativ-btn-submit');
    const labelDesc = document.getElementById('criar-ativ-label-desc');

    if (inputTipo) inputTipo.value = tipo;

    if (tipo === 'MATERIAL') {
        if (tituloTexto) tituloTexto.innerText = 'Postar Material de Estudo';
        if (iconeEl) iconeEl.className = 'fa-solid fa-book-open text-blue-600';
        if (labelTitulo) labelTitulo.innerText = 'Título do material';
        if (inputTitulo) inputTitulo.placeholder = 'Ex: Slides da Aula 04 - Protocolos TCP/IP';
        if (boxPontosPrazo) boxPontosPrazo.classList.add('hidden');
        if (labelDesc) labelDesc.innerText = 'Descrição do material (opcional)';
        if (btnSubmit) btnSubmit.innerText = 'Postar Material';
    } else if (tipo === 'PERGUNTA') {
        if (tituloTexto) tituloTexto.innerText = 'Criar Pergunta / Discussão';
        if (iconeEl) iconeEl.className = 'fa-solid fa-circle-question text-purple-600';
        if (labelTitulo) labelTitulo.innerText = 'Pergunta ou tema de discussão';
        if (inputTitulo) inputTitulo.placeholder = 'Ex: Qual a diferença entre IPv4 e IPv6?';
        if (boxPontosPrazo) boxPontosPrazo.classList.remove('hidden');
        if (labelDesc) labelDesc.innerText = 'Instruções para a resposta';
        if (btnSubmit) btnSubmit.innerText = 'Publicar Pergunta';
    } else {
        if (tituloTexto) tituloTexto.innerText = 'Criar Nova Atividade';
        if (iconeEl) iconeEl.className = 'fa-solid fa-clipboard-list text-emerald-700';
        if (labelTitulo) labelTitulo.innerText = 'Título da atividade';
        if (inputTitulo) inputTitulo.placeholder = 'Ex: Exercício Prático 01 - Arquitetura de Redes';
        if (boxPontosPrazo) boxPontosPrazo.classList.remove('hidden');
        if (labelDesc) labelDesc.innerText = 'Instruções (opcional)';
        if (btnSubmit) btnSubmit.innerText = 'Criar Atividade';
    }

    const m = document.getElementById('modal-criar-atividade');
    const chkBloquear = document.getElementById('criar-ativ-bloquear-apos-prazo');
    if (chkBloquear) chkBloquear.checked = false;
    if (m) m.style.display = 'flex';
}

function fecharModalCriarAtividade() {
    const m = document.getElementById('modal-criar-atividade');
    if (m) {
        m.style.display = 'none';
        const form = m.querySelector('form');
        if (form) form.reset();
        const nomeArq = document.getElementById('nome-arquivo-criar-ativ');
        if (nomeArq) nomeArq.textContent = 'Clique para anexar um arquivo do seu computador';
    }
}

// Modal Tópico
function abrirModalCriarTopico() {
    fecharMenuCriarAtiv();
    const m = document.getElementById('modal-criar-topico');
    if (m) m.style.display = 'flex';
}

function fecharModalCriarTopico() {
    const m = document.getElementById('modal-criar-topico');
    if (m) {
        m.style.display = 'none';
        const form = m.querySelector('form');
        if (form) form.reset();
    }
}

function abrirModalEditarTopico(id, nome) {
    document.getElementById('edit-topico-id').value = id;
    document.getElementById('edit-topico-nome').value = nome;
    const m = document.getElementById('modal-editar-topico');
    if (m) m.style.display = 'flex';
}

function fecharModalEditarTopico() {
    const m = document.getElementById('modal-editar-topico');
    if (m) m.style.display = 'none';
}

// Modal Rápido Nota (Gradebook)
function abrirModalRapidoNota(ativId, alunoId, alunoNome, nota, feedback, maxPontos) {
    document.getElementById('rapido-ativ-id').value = ativId;
    document.getElementById('rapido-aluno-id').value = alunoId;
    document.getElementById('rapido-aluno-nome').innerText = `Aluno: ${alunoNome}`;
    document.getElementById('rapido-max-pontos').innerText = `Máximo: ${maxPontos} pts`;
    const maxInput = document.getElementById('rapido-max-pontos-num');
    if (maxInput) maxInput.value = maxPontos;
    const nomeInput = document.getElementById('rapido-aluno-nome-raw');
    if (nomeInput) nomeInput.value = alunoNome || '';
    const notaValEl = document.getElementById('rapido-nota-val');
    if (notaValEl) {
        notaValEl.max = maxPontos;
        notaValEl.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');
        notaValEl.value = (nota !== null && nota !== undefined && nota !== '') ? nota : '';
        notaValEl.oninput = function() {
            const pts = parseFloat(maxPontos);
            const v = parseFloat(this.value.replace(',', '.'));
            if (!isNaN(v) && v > pts) {
                this.classList.add('border-red-500', 'bg-red-50', 'text-red-700');
            } else {
                this.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');
            }
        };
    }
    document.getElementById('rapido-feedback-val').value = feedback || '';

    const m = document.getElementById('modal-rapido-nota');
    if (m) m.style.display = 'flex';
}

function fecharModalRapidoNota() {
    if (window.estaSalvandoNota) {
        return; // Impede cancelar/fechar enquanto a requisição de salvamento estiver ativa
    }
    const m = document.getElementById('modal-rapido-nota');
    if (m) m.style.display = 'none';
}

// Atualiza em tempo real a célula da nota e a Média Final na aba "Notas" sem precisar recarregar a página
function atualizarQuadroNotasNoDom(alunoId, alunoNome, atividadeId, notaBruta, feedback, maxPontos) {
    const celula = document.getElementById(`celula-nota-${alunoId}-${atividadeId}`);
    const linha = document.getElementById(`linha-quadro-aluno-${alunoId}`);
    const notaNum = (notaBruta !== null && notaBruta !== undefined && String(notaBruta).trim() !== '' && !isNaN(parseFloat(String(notaBruta).replace(',', '.'))))
        ? parseFloat(String(notaBruta).replace(',', '.'))
        : null;

    if (celula) {
        const ptsMax = parseFloat(celula.getAttribute('data-pontos') || maxPontos || 10);
        const nomeAluno = alunoNome || (linha ? linha.getAttribute('data-aluno-nome') : '') || 'Aluno';
        celula.setAttribute('data-nota', notaNum !== null ? String(notaNum) : '');

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.onclick = () => abrirModalRapidoNota(Number(atividadeId), Number(alunoId), nomeAluno, notaNum, feedback || '', ptsMax);

        if (notaNum !== null) {
            btn.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-bold text-xs transition-colors cursor-pointer';
            btn.title = 'Clique para editar nota ou feedback';
            btn.innerHTML = `<span>${notaNum.toFixed(1)}</span><span class="text-[10px] text-gray-400 font-normal">/${ptsMax.toFixed(0)}</span>`;
        } else {
            btn.className = 'text-gray-300 hover:text-emerald-700 hover:bg-gray-100 px-2 py-1 rounded text-xs transition-colors font-mono cursor-pointer';
            btn.title = 'Lançar nota';
            btn.textContent = '—';
        }

        celula.innerHTML = '';
        celula.appendChild(btn);
    }

    // Recalcular a Média Final do aluno na linha do Quadro de Notas (escala de 0 a 10)
    const mediaCell = document.getElementById(`media-final-aluno-${alunoId}`);
    if (linha && mediaCell) {
        const celulasAluno = linha.querySelectorAll('.celula-nota-item, td[id^="celula-nota-"]');
        let somaObtida = 0.0;
        celulasAluno.forEach(td => {
            const val = td.getAttribute('data-nota');
            if (val !== null && val !== '' && !isNaN(parseFloat(val))) {
                somaObtida += parseFloat(val);
            }
        });

        const tabela = document.getElementById('tabela-quadro-notas');
        const totalPontosTurma = tabela ? parseFloat(tabela.getAttribute('data-total-pontos') || '0') : 0;
        const mediaFinal = (totalPontosTurma > 0) ? ((somaObtida / totalPontosTurma) * 10.0) : 0.0;

        const corTexto = mediaFinal >= 7.0 ? 'text-emerald-800' : (mediaFinal >= 4.0 ? 'text-amber-800' : 'text-red-700');
        mediaCell.className = `py-3 px-4 text-center bg-emerald-50/30 border-l border-emerald-100 font-bold text-xs ${corTexto} transition-all duration-300`;
        mediaCell.textContent = mediaFinal.toFixed(1);

        // Feedback visual sutil (destaque momentâneo) confirmando a atualização automática
        mediaCell.classList.add('bg-emerald-200/60');
        setTimeout(() => {
            mediaCell.classList.remove('bg-emerald-200/60');
        }, 700);
    }
}

async function salvarNotaModalRapido(e) {
    if (e) e.preventDefault();
    if (window.estaSalvandoNota) return;

    const form = document.getElementById('form-rapido-nota');
    if (!form) return;

    const btn = document.getElementById('btn-submit-rapido-nota');
    const btnCancelar = document.getElementById('btn-cancelar-modal-rapido');
    const btnX = document.getElementById('btn-x-modal-rapido');
    const ativId = document.getElementById('rapido-ativ-id').value;
    const alunoId = document.getElementById('rapido-aluno-id').value;
    const notaInput = document.getElementById('rapido-nota-val');
    const nota = notaInput ? notaInput.value.trim() : '';
    const feedbackInput = document.getElementById('rapido-feedback-val');
    const feedback = feedbackInput ? feedbackInput.value.trim() : '';
    const maxPontos = parseFloat(document.getElementById('rapido-max-pontos-num')?.value || '10');
    const alunoNome = document.getElementById('rapido-aluno-nome-raw')?.value || '';

    // Validação estrita dos limites da nota no cliente
    if (nota !== '') {
        const notaNum = parseFloat(nota.replace(',', '.'));
        if (isNaN(notaNum) || notaNum < 0) {
            alert('A nota não pode ser menor que zero.');
            if (notaInput) {
                notaInput.focus();
                notaInput.classList.add('border-red-500', 'bg-red-50');
            }
            return;
        }
        if (notaNum > maxPontos) {
            alert(`A nota informada (${notaNum}) não pode ser maior que o limite da atividade (${maxPontos} pts).`);
            if (notaInput) {
                notaInput.focus();
                notaInput.classList.add('border-red-500', 'bg-red-50');
            }
            return;
        }
    }
    if (notaInput) notaInput.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');

    // Travar interface contra cancelamento ou fechamento durante o salvamento
    window.estaSalvandoNota = true;
    if (btnCancelar) {
        btnCancelar.disabled = true;
        btnCancelar.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
    }
    if (btnX) {
        btnX.disabled = true;
        btnX.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
    }
    if (notaInput) notaInput.disabled = true;
    if (feedbackInput) feedbackInput.disabled = true;

    const textoOriginal = btn ? btn.innerHTML : 'Salvar Nota';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin"></i> <span>Salvando...</span>`;
    }

    try {
        const formData = new FormData(form);
        formData.append('ajax', '1');

        const resp = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await resp.json();

        if (data.sucesso) {
            const notaEfetiva = (data.nota_float !== undefined && data.nota_float !== null) ? data.nota_float : nota;
            atualizarQuadroNotasNoDom(alunoId, alunoNome, ativId, notaEfetiva, feedback, maxPontos);
            window.estaSalvandoNota = false;
            fecharModalRapidoNota();
        } else {
            alert(data.mensagem || 'Erro ao salvar a nota.');
        }
    } catch (err) {
        console.error(err);
        alert('Erro de conexão ao salvar a nota.');
    } finally {
        window.estaSalvandoNota = false;
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = textoOriginal;
        }
        if (btnCancelar) {
            btnCancelar.disabled = false;
            btnCancelar.classList.remove('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
        }
        if (btnX) {
            btnX.disabled = false;
            btnX.classList.remove('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
        }
        if (notaInput) notaInput.disabled = false;
        if (feedbackInput) feedbackInput.disabled = false;
    }
}

// Filtro de Tópicos
function filtrarTopico(id) {
    const pills = document.querySelectorAll('.pill-topico');
    pills.forEach(p => {
        p.className = 'pill-topico px-3.5 py-1.5 rounded-full bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 font-medium transition-all';
    });

    const pillAtiva = document.getElementById(`pill-topico-${id}`);
    if (pillAtiva) {
        pillAtiva.className = 'pill-topico px-3.5 py-1.5 rounded-full bg-[#26247B] text-white font-semibold transition-all';
    }

    const blocos = document.querySelectorAll('.bloco-topico');
    blocos.forEach(b => {
        if (id === 'todos') {
            b.classList.remove('hidden');
        } else {
            const bId = b.getAttribute('data-topico-id');
            if (String(bId) === String(id)) {
                b.classList.remove('hidden');
            } else {
                b.classList.add('hidden');
            }
        }
    });
}

// Menu Dropdown do Aviso (⋮)
function toggleMenuPost(e, id) {
    e.stopPropagation();
    const menu = document.getElementById(`menu-post-${id}`);
    const todos = document.querySelectorAll('[id^="menu-post-"]');
    todos.forEach(m => {
        if (m !== menu) m.classList.add('hidden');
    });
    if (menu) menu.classList.toggle('hidden');
}

function fecharTodosMenus() {
    document.querySelectorAll('[id^="menu-post-"]').forEach(m => m.classList.add('hidden'));
}

document.addEventListener('click', fecharTodosMenus);

// Modal Editar Post
function abrirModalEditarPost(post) {
    document.getElementById('edit-post-id').value = post.id;
    document.getElementById('edit-post-titulo').value = post.titulo || '';
    document.getElementById('edit-post-conteudo').value = post.conteudo || '';
    document.getElementById('edit-post-anexo').value = post.anexo_url || '';
    const m = document.getElementById('modal-editar-postagem');
    if (m) m.style.display = 'flex';
}

function fecharModalEditarPost() {
    const m = document.getElementById('modal-editar-postagem');
    if (m) {
        m.style.display = 'none';
        const form = m.querySelector('form');
        if (form) form.reset();
    }
}

async function confirmarExcluirPost(id) {
    const confirmado = await window.confirmarAcao({
        titulo: 'Excluir comunicado?',
        mensagem: 'Deseja realmente excluir este comunicado do mural da turma?',
        tipo: 'perigo',
        textoConfirmar: 'Excluir',
        textoCancelar: 'Cancelar'
    });
    if (!confirmado) return;

    const postElem = document.getElementById(`post-${id}`);
    if (postElem) {
        postElem.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
        postElem.style.opacity = '0.3';
    }

    try {
        const formData = new FormData();
        formData.append('postagem_id', id);
        formData.append('turma_id', TURMA_ID);

        const res = await fetch(`${BASE_URL}/excluir_postagem.php`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data && data.sucesso) {
            if (postElem) {
                postElem.style.opacity = '0';
                postElem.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    postElem.remove();
                    const feed = document.getElementById('feed-postagens-mural');
                    const feedVazio = document.getElementById('feed-postagens-vazio');
                    if (feed && feedVazio && feed.querySelectorAll('.post-card').length === 0) {
                        feedVazio.classList.remove('hidden');
                    }
                }, 250);
            }
            mostrarToastSucesso('Aviso excluído com sucesso!');
        } else {
            throw new Error((data && data.mensagem) || 'Erro ao excluir aviso.');
        }
    } catch (err) {
        if (postElem) postElem.style.opacity = '1';
        alert(err.message || 'Erro ao excluir aviso.');
    }
}

function mostrarArquivoAtiv(input, targetId) {
    const el = document.getElementById(targetId);
    if (input.files && input.files[0]) {
        el.innerHTML = `<strong>Arquivo:</strong> ${input.files[0].name} (${Math.round(input.files[0].size / 1024)} KB)`;
        el.className = 'text-emerald-800 font-medium';
    }
}

function mostrarMultiplosArquivosCriar(input) {
    const container = document.getElementById('criar-ativ-lista-arquivos');
    const label = document.getElementById('nome-arquivo-criar-ativ');
    if (!container) return;
    container.innerHTML = '';
    
    if (!input.files || input.files.length === 0) {
        container.classList.add('hidden');
        if (label) label.innerText = 'Clique para anexar um ou múltiplos arquivos do seu computador';
        return;
    }

    container.classList.remove('hidden');
    const total = input.files.length;
    if (label) label.innerText = `${total} arquivo(s) selecionado(s) (clique para alterar)`;

    Array.from(input.files).forEach((file) => {
        const sizeStr = file.size > 1048576 
            ? (file.size / 1048576).toFixed(1) + ' MB' 
            : Math.max(1, Math.round(file.size / 1024)) + ' KB';
        const div = document.createElement('div');
        div.className = 'flex items-center justify-between p-2 rounded-lg bg-emerald-50/70 border border-emerald-200 text-xs font-google';
        div.innerHTML = `
            <div class="flex items-center gap-2 truncate pr-2">
                <i class="fa-solid fa-file text-emerald-700 text-xs flex-shrink-0"></i>
                <span class="font-medium text-emerald-950 truncate">${escapeHtml(file.name)}</span>
                <span class="text-[10px] text-gray-500 font-mono">(${sizeStr})</span>
            </div>
            <span class="text-[10px] text-emerald-700 font-semibold uppercase">Novo</span>
        `;
        container.appendChild(div);
    });
}

function mostrarMultiplosArquivosEditar(input) {
    const container = document.getElementById('edit-ativ-lista-novos-arquivos');
    const label = document.getElementById('nome-arquivo-edit-ativ');
    if (!container) return;
    container.innerHTML = '';
    
    if (!input.files || input.files.length === 0) {
        container.classList.add('hidden');
        if (label) label.innerText = 'Clique para adicionar mais arquivos do seu computador';
        return;
    }

    container.classList.remove('hidden');
    const total = input.files.length;
    if (label) label.innerText = `${total} novo(s) arquivo(s) selecionado(s)`;

    Array.from(input.files).forEach((file) => {
        const sizeStr = file.size > 1048576 
            ? (file.size / 1048576).toFixed(1) + ' MB' 
            : Math.max(1, Math.round(file.size / 1024)) + ' KB';
        const div = document.createElement('div');
        div.className = 'flex items-center justify-between p-2 rounded-lg bg-emerald-50/70 border border-emerald-200 text-xs font-google';
        div.innerHTML = `
            <div class="flex items-center gap-2 truncate pr-2">
                <i class="fa-solid fa-file text-emerald-700 text-xs flex-shrink-0"></i>
                <span class="font-medium text-emerald-950 truncate">${escapeHtml(file.name)}</span>
                <span class="text-[10px] text-gray-500 font-mono">(${sizeStr})</span>
            </div>
            <span class="text-[10px] text-emerald-700 font-semibold uppercase">A adicionar</span>
        `;
        container.appendChild(div);
    });
}

// Modal Editar Atividade
function abrirModalEditarAtividade(ativ) {
    document.getElementById('edit-ativ-id').value = ativ.id;
    document.getElementById('edit-ativ-titulo').value = ativ.titulo || '';
    document.getElementById('edit-ativ-descricao').value = ativ.descricao || '';
    document.getElementById('edit-ativ-pontos').value = ativ.pontos || 10.0;
    document.getElementById('edit-ativ-data').value = ativ.data_entrega || '';
    const chkBloquear = document.getElementById('edit-ativ-bloquear-apos-prazo');
    if (chkBloquear) {
        chkBloquear.checked = Boolean(Number(ativ.bloquear_apos_prazo));
    }
    
    if (document.getElementById('edit-ativ-tipo')) {
        document.getElementById('edit-ativ-tipo').value = ativ.tipo || 'ATIVIDADE';
    }
    if (document.getElementById('edit-ativ-topico')) {
        document.getElementById('edit-ativ-topico').value = ativ.topico_id || '';
    }
    const boxPontosPrazo = document.getElementById('edit-ativ-box-pontos-prazo');
    if (boxPontosPrazo) {
        if (ativ.tipo === 'MATERIAL') {
            boxPontosPrazo.classList.add('hidden');
        } else {
            boxPontosPrazo.classList.remove('hidden');
        }
    }
    
    // Gerenciamento de Anexos no Modal de Edição
    const boxExistentes = document.getElementById('edit-ativ-anexos-existentes-box');
    const listaExistentes = document.getElementById('edit-ativ-anexos-existentes-lista');
    const inputNovosArquivos = document.getElementById('edit-ativ-novos-arquivos');
    const listaNovosArquivos = document.getElementById('edit-ativ-lista-novos-arquivos');
    const labelSubstituir = document.getElementById('nome-arquivo-edit-ativ');
    const inputLink = document.getElementById('edit-ativ-link-externo');

    if (inputNovosArquivos) inputNovosArquivos.value = '';
    if (listaNovosArquivos) {
        listaNovosArquivos.innerHTML = '';
        listaNovosArquivos.classList.add('hidden');
    }
    if (labelSubstituir) labelSubstituir.innerText = 'Clique para adicionar mais arquivos do seu computador';
    if (inputLink) inputLink.value = '';

    const anexos = Array.isArray(ativ.anexos) ? [...ativ.anexos] : [];
    if (anexos.length === 0 && ativ.arquivo_url) {
        anexos.push({
            id: 0,
            arquivo_url: ativ.arquivo_url,
            arquivo_nome: ativ.arquivo_nome || 'Arquivo de apoio',
            tipo: (ativ.arquivo_url.startsWith('http://') || ativ.arquivo_url.startsWith('https://')) ? 'LINK' : 'ARQUIVO'
        });
    }

    if (boxExistentes && listaExistentes) {
        if (anexos.length > 0) {
            boxExistentes.classList.remove('hidden');
            listaExistentes.innerHTML = '';
            anexos.forEach((anx) => {
                const isHttp = anx.arquivo_url && (anx.arquivo_url.startsWith('http://') || anx.arquivo_url.startsWith('https://'));
                const urlDownload = isHttp ? anx.arquivo_url : `${BASE_URL}/download_anexo.php?tipo=atividade&id=${ativ.id}&anexo_id=${anx.id || 0}`;
                const iconClass = isHttp ? 'fa-arrow-up-right-from-square text-sky-600' : 'fa-file-lines text-emerald-700';
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-2 rounded-lg bg-gray-50 border border-gray-200 text-xs font-google hover:bg-emerald-50/40 transition-colors';
                div.innerHTML = `
                    <div class="flex items-center gap-2 truncate pr-2">
                        <i class="fa-solid ${iconClass} text-xs flex-shrink-0"></i>
                        <a href="${urlDownload}" target="_blank" class="font-medium text-gray-800 hover:text-emerald-700 truncate underline decoration-gray-300">
                            ${escapeHtml(anx.arquivo_nome || 'Arquivo')}
                        </a>
                    </div>
                    <label class="inline-flex items-center gap-1.5 text-[11px] text-red-600 hover:text-red-800 cursor-pointer flex-shrink-0 select-none">
                        <input type="checkbox" name="remover_anexos[]" value="${anx.id}" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <span>Remover</span>
                    </label>
                `;
                listaExistentes.appendChild(div);
            });
        } else {
            boxExistentes.classList.add('hidden');
            listaExistentes.innerHTML = '';
        }
    }

    const m = document.getElementById('modal-editar-atividade');
    if (m) m.style.display = 'flex';
}

function fecharModalEditarAtividade() {
    const m = document.getElementById('modal-editar-atividade');
    if (m) m.style.display = 'none';
}

async function confirmarExcluirAtividade(id) {
    const confirmado = await window.confirmarAcao({
        titulo: 'Excluir atividade?',
        mensagem: 'Deseja realmente excluir esta atividade? Todas as notas e registros de entregas associados serão removidos definitivamente.',
        tipo: 'perigo',
        textoConfirmar: 'Excluir Atividade',
        textoCancelar: 'Cancelar'
    });
    if (!confirmado) return;

    const ativElem = document.getElementById(`ativ-${id}`);
    if (ativElem) {
        ativElem.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
        ativElem.style.opacity = '0.3';
    }

    try {
        const formData = new FormData();
        formData.append('atividade_id', id);
        formData.append('turma_id', TURMA_ID);

        const res = await fetch(`${BASE_URL}/excluir_atividade.php`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data && data.sucesso) {
            if (ativElem) {
                ativElem.style.opacity = '0';
                ativElem.style.transform = 'scale(0.95)';
                setTimeout(() => ativElem.remove(), 250);
            }
            mostrarToastSucesso('Atividade excluída com sucesso!');
        } else {
            throw new Error((data && data.mensagem) || 'Erro ao excluir atividade.');
        }
    } catch (err) {
        if (ativElem) ativElem.style.opacity = '1';
        alert(err.message || 'Erro ao excluir atividade.');
    }
}

// Modal Editar Turma
function abrirModalEditarTurma() {
    const m = document.getElementById('modal-editar-turma');
    if (m) m.style.display = 'flex';
}

function fecharModalEditarTurma() {
    const m = document.getElementById('modal-editar-turma');
    if (m) m.style.display = 'none';
}

// Modal Histórico de E-mails
function abrirModalHistoricoEmails() {
    const m = document.getElementById('modal-historico-emails');
    if (m) m.style.display = 'flex';
}

function fecharModalHistoricoEmails() {
    const m = document.getElementById('modal-historico-emails');
    if (m) m.style.display = 'none';
}

async function confirmarArquivarTurma(id) {
    const ok = await window.confirmarAcao({
        titulo: 'Arquivar esta turma?',
        mensagem: '• Ela e todas as suas atividades sumirão dos painéis de correção do docente e de tarefas dos alunos.\n• A turma ficará guardada na aba "Arquivadas" por 30 dias.\n• Após 30 dias, ela, sua sala no ConferênciaWeb RNP e todos os seus arquivos serão excluídos definitivamente de forma automática para liberar espaço.',
        tipo: 'aviso',
        textoConfirmar: 'Arquivar Turma',
        textoCancelar: 'Cancelar'
    });
    if (!ok) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `${BASE_URL}/arquivar_turma.php`;
    form.innerHTML = `<input type="hidden" name="turma_id" value="${id}">`;
    document.body.appendChild(form);
    form.submit();
}

async function confirmarExcluirTurma(id) {
    const ok = await window.confirmarAcao({
        titulo: 'Excluir turma definitivamente?',
        mensagem: 'ATENÇÃO: Deseja realmente excluir esta turma agora?\n\nA sala correspondente no ConferênciaWeb RNP também será excluída, e todos os avisos, atividades, entregas e arquivos físicos enviados no servidor serão apagados definitivamente.',
        tipo: 'perigo',
        textoConfirmar: 'Sim, Excluir Definitivamente',
        textoCancelar: 'Cancelar'
    });
    if (!ok) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `${BASE_URL}/excluir_turma.php`;
    form.innerHTML = `<input type="hidden" name="turma_id" value="${id}">`;
    document.body.appendChild(form);
    form.submit();
}

// =========================================================================
// ACOMPANHAMENTO DOCENTE DE ATIVIDADES E ENTREGAS DOS ALUNOS
// =========================================================================
window.dadosAcompanhamento = null;
window.filtroAcompanhamentoAtual = 'todos';

async function abrirModalAcompanharAtividade(ativId) {
    const m = document.getElementById('modal-acompanhar-atividade');
    if (!m) return;
    m.style.display = 'flex';

    const listaEl = document.getElementById('acomp-lista-alunos-container');
    const iconeLoader = (typeof window.gerarSvgLoaderSulaClass === 'function' && window.gerarSvgLoaderSulaClass('w-20 h-20'))
        ? window.gerarSvgLoaderSulaClass('w-20 h-20')
        : `<div class="relative w-14 h-14 flex items-center justify-center mb-3"><div class="absolute inset-0 rounded-full border-[3px] border-indigo-100 border-t-[#26247B] border-r-[#008245] animate-spin"></div></div>`;
    listaEl.innerHTML = `
        <div class="py-10 px-6 flex flex-col items-center justify-center text-center anim-fade-in">
            ${iconeLoader}
            <h4 class="text-xs sm:text-sm font-bold text-gray-800 font-google">Carregando entregas dos alunos...</h4>
            <p class="text-[11px] text-gray-400 font-google mt-0.5">Buscando envios, anexos e notas em tempo real</p>
        </div>
    `;

    try {
        const resp = await fetch(`${BASE_URL}/detalhes_entregas_json.php?turma_id=${TURMA_ID}&atividade_id=${ativId}&_t=${Date.now()}`, {
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await resp.json();

        if (!data.sucesso) {
            listaEl.innerHTML = `<div class="p-6 text-center text-red-500 text-xs">${data.mensagem || 'Erro ao carregar entregas.'}</div>`;
            return;
        }

        window.dadosAcompanhamento = data;
        window.filtroAcompanhamentoAtual = 'todos';

        // Cabeçalho da atividade
        document.getElementById('acomp-ativ-titulo').innerText = data.atividade.titulo;
        document.getElementById('acomp-ativ-pontos').innerText = `${data.atividade.pontos} pts`;
        document.getElementById('acomp-ativ-prazo').innerText = data.atividade.data_entrega ? `Prazo: ${data.atividade.data_entrega}` : 'Sem prazo de entrega';

        // Métricas
        document.getElementById('acomp-cnt-total').innerText = data.resumo.total;
        document.getElementById('acomp-cnt-entregues').innerText = data.resumo.entregues;
        document.getElementById('acomp-cnt-anexados').innerText = data.resumo.anexados_nao_enviados;
        document.getElementById('acomp-cnt-pendentes').innerText = data.resumo.pendentes;

        // Contadores das abas
        document.getElementById('acomp-filtro-qtd-todos').innerText = data.resumo.total;
        document.getElementById('acomp-filtro-qtd-entregues').innerText = data.resumo.entregues;
        document.getElementById('acomp-filtro-qtd-anexados').innerText = data.resumo.anexados_nao_enviados;
        document.getElementById('acomp-filtro-qtd-pendentes').innerText = data.resumo.pendentes;
        document.getElementById('acomp-filtro-qtd-avaliados').innerText = data.resumo.avaliados;

        // Resetar busca
        const buscaInput = document.getElementById('acomp-busca-aluno');
        if (buscaInput) buscaInput.value = '';

        atualizarEstiloBotoesFiltro('todos');
        renderizarAlunosAcompanhamento();

    } catch (err) {
        console.error(err);
        listaEl.innerHTML = `<div class="p-6 text-center text-red-500 text-xs">Erro de conexão ao carregar os dados.</div>`;
    }
}

function fecharModalAcompanharAtividade() {
    if (window.estaSalvandoNota) {
        return; // Impede fechar enquanto uma nota estiver sendo salva
    }
    const m = document.getElementById('modal-acompanhar-atividade');
    if (m) m.style.display = 'none';
}

function filtrarAlunosAcompanhamento(filtro) {
    window.filtroAcompanhamentoAtual = filtro;
    atualizarEstiloBotoesFiltro(filtro);
    renderizarAlunosAcompanhamento();
}

function atualizarEstiloBotoesFiltro(filtroAtivo) {
    const filtros = ['todos', 'ENTREGUE', 'ANEXADO_NAO_ENVIADO', 'PENDENTE', 'DEVOLVIDO'];
    filtros.forEach(f => {
        const btn = document.getElementById(`btn-filtro-${f}`);
        if (!btn) return;
        if (f === filtroAtivo) {
            btn.className = 'px-2.5 py-1 rounded-lg font-semibold transition-colors bg-[#26247B] text-white whitespace-nowrap shadow-xs';
        } else {
            btn.className = 'px-2.5 py-1 rounded-lg font-medium transition-colors bg-gray-100 hover:bg-gray-200 text-gray-700 whitespace-nowrap';
        }
    });
}

function aplicarBuscaAcompanhamento() {
    renderizarAlunosAcompanhamento();
}

function renderizarAlunosAcompanhamento() {
    const container = document.getElementById('acomp-lista-alunos-container');
    if (!container || !window.dadosAcompanhamento) return;

    const filtro = window.filtroAcompanhamentoAtual;
    const busca = (document.getElementById('acomp-busca-aluno')?.value || '').toLowerCase().trim();
    const atividade = window.dadosAcompanhamento.atividade;

    let alunos = window.dadosAcompanhamento.alunos || [];

    // 1. Filtrar por status
    if (filtro === 'ENTREGUE') {
        alunos = alunos.filter(a => a.status === 'ENTREGUE' || a.status === 'DEVOLVIDO');
    } else if (filtro === 'ANEXADO_NAO_ENVIADO') {
        alunos = alunos.filter(a => a.status === 'ANEXADO_NAO_ENVIADO');
    } else if (filtro === 'PENDENTE') {
        alunos = alunos.filter(a => a.status === 'PENDENTE' || !a.status);
    } else if (filtro === 'DEVOLVIDO') {
        alunos = alunos.filter(a => a.status === 'DEVOLVIDO');
    }

    // 2. Filtrar por termo de busca
    if (busca) {
        alunos = alunos.filter(a => 
            (a.aluno_nome && a.aluno_nome.toLowerCase().includes(busca)) ||
            (a.aluno_email && a.aluno_email.toLowerCase().includes(busca)) ||
            (a.aluno_matricula && a.aluno_matricula.toLowerCase().includes(busca))
        );
    }

    if (alunos.length === 0) {
        container.innerHTML = `
            <div class="py-12 text-center text-gray-400 text-xs">
                <i class="fa-regular fa-folder-open text-2xl text-gray-300 mb-2"></i>
                <p>Nenhum aluno encontrado para os filtros selecionados.</p>
            </div>
        `;
        return;
    }

    let html = '';
    alunos.forEach(aluno => {
        const avatarUrl = aluno.aluno_avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(aluno.aluno_nome)}&background=047857&color=fff`;
        const entregaId = aluno.entrega_id || 0;
        const notaValor = (aluno.nota !== null && aluno.nota !== undefined) ? parseFloat(aluno.nota) : '';
        const feedbackValor = aluno.feedback_professor || '';

        // Formatação do badge de status
        let badgeStatus = '';
        if (aluno.status === 'DEVOLVIDO') {
            badgeStatus = `
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                    <i class="fa-solid fa-award text-blue-600 text-[10px]"></i>
                    <span>Avaliado (Nota: ${aluno.nota})</span>
                </span>
            `;
        } else if (aluno.status === 'ENTREGUE') {
            const dataEnvioFormatada = aluno.data_envio ? new Date(aluno.data_envio).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' }) : '';
            badgeStatus = `
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i>
                    <span>Entregue ${dataEnvioFormatada ? `em ${dataEnvioFormatada}` : ''}</span>
                </span>
            `;
            if (aluno.entregue_com_atraso) {
                badgeStatus += `
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700 ml-1">
                        <i class="fa-solid fa-clock text-[9px]"></i> Com atraso
                    </span>
                `;
            }
        } else if (aluno.status === 'ANEXADO_NAO_ENVIADO') {
            const dataAnexoFormatada = aluno.data_anexo ? new Date(aluno.data_anexo).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' }) : '';
            badgeStatus = `
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-300 ring-1 ring-amber-300">
                    <i class="fa-solid fa-paperclip text-amber-600 text-[10px]"></i>
                    <span>Anexou arquivo (Não enviado - Rascunho)</span>
                </span>
            `;
        } else {
            badgeStatus = `
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-gray-100 text-gray-600 border border-gray-200">
                    <i class="fa-regular fa-clock text-gray-400 text-[10px]"></i>
                    <span>Pendente (Não iniciou)</span>
                </span>
            `;
        }

        // Links dos anexos
        let anexoHtml = '';
        const anexosAluno = Array.isArray(aluno.anexos) ? aluno.anexos : [];
        if (anexosAluno.length === 0 && aluno.arquivo_url) {
            anexosAluno.push({
                id: 0,
                arquivo_url: aluno.arquivo_url,
                arquivo_nome: aluno.arquivo_nome || 'Arquivo do Trabalho',
                tipo: (aluno.arquivo_url.startsWith('http://') || aluno.arquivo_url.startsWith('https://')) ? 'LINK' : 'ARQUIVO'
            });
        }

        if (anexosAluno.length > 0) {
            anexoHtml = `
                <div class="mt-2 flex flex-wrap gap-1.5">
                    ${anexosAluno.map(ax => {
                        const isHttp = ax.arquivo_url && (ax.arquivo_url.startsWith('http://') || ax.arquivo_url.startsWith('https://'));
                        const linkDownload = isHttp ? ax.arquivo_url : `${BASE_URL}/download_anexo.php?tipo=entrega&id=${entregaId}&anexo_id=${ax.id || 0}`;
                        const nomeArq = ax.arquivo_nome || 'Arquivo do Trabalho';
                        const icon = isHttp ? 'fa-arrow-up-right-from-square text-sky-600' : 'fa-download text-emerald-700';
                        return `
                            <a href="${linkDownload}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 text-emerald-900 text-xs font-google transition-colors group" title="${escapeHtml(nomeArq)}">
                                <i class="fa-solid ${icon} text-[11px]"></i>
                                <span class="font-medium truncate max-w-[180px] sm:max-w-[260px]">${escapeHtml(nomeArq)}</span>
                            </a>
                        `;
                    }).join('')}
                </div>
            `;
        } else {
            anexoHtml = `<div class="mt-1 text-[11px] text-gray-400 italic">Nenhum arquivo anexado</div>`;
        }

        // Comentário do aluno
        let comentarioHtml = '';
        if (aluno.comentario_aluno) {
            comentarioHtml = `
                <div class="mt-1.5 text-xs text-gray-600 bg-gray-50 border border-gray-100 p-2 rounded-lg">
                    <span class="font-semibold text-gray-700 text-[11px]"><i class="fa-regular fa-comment-dots text-gray-400 mr-1"></i> Comentário do Aluno:</span>
                    <p class="mt-0.5 italic text-gray-600">${aluno.comentario_aluno}</p>
                </div>
            `;
        }

        html += `
            <div class="py-3 px-2 hover:bg-slate-50/60 rounded-xl transition-colors flex flex-col md:flex-row md:items-center justify-between gap-3" id="row-aluno-${aluno.aluno_id}">
                
                <!-- Informações do Aluno e Status -->
                <div class="flex items-start gap-3 min-w-0 flex-1">
                    <img src="${avatarUrl}" referrerpolicy="no-referrer" loading="lazy" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=' + encodeURIComponent('${aluno.aluno_nome ? aluno.aluno_nome.replace(/'/g, '') : 'Aluno'}') + '&background=047857&color=fff';" class="w-10 h-10 rounded-full object-cover flex-shrink-0 mt-0.5 border border-gray-200">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-gray-900 text-xs sm:text-sm font-google">${aluno.aluno_nome}</span>
                            ${aluno.aluno_matricula ? `<span class="text-[10px] text-gray-400 font-mono">(${aluno.aluno_matricula})</span>` : ''}
                        </div>
                        <div class="text-[11px] text-gray-500 truncate">${aluno.aluno_email}</div>
                        
                        <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                            ${badgeStatus}
                        </div>

                        ${anexoHtml}
                        ${comentarioHtml}
                    </div>
                </div>

                <!-- Lançamento de Nota e Feedback do Professor -->
                <div class="bg-gray-50 p-2.5 rounded-xl border border-gray-200/80 flex-shrink-0 w-full md:w-80">
                    <div class="text-[11px] font-semibold text-gray-700 mb-1.5 flex items-center justify-between">
                        <span>Lançar Avaliação:</span>
                        <span class="text-[10px] text-gray-400">Máx: ${atividade.pontos} pts</span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center gap-1.5">
                            <div class="w-24 flex-shrink-0">
                                <input type="number" step="0.1" min="0" max="${atividade.pontos}" id="nota-input-${aluno.aluno_id}" value="${notaValor}" placeholder="Nota" oninput="validarNotaInputRealTime(this, ${atividade.pontos})" class="w-full px-2 py-1 text-xs border border-gray-300 rounded-lg focus:ring-1 focus:ring-[#26247B] outline-none text-center font-bold">
                            </div>
                            <div class="flex-1">
                                <input type="text" id="feedback-input-${aluno.aluno_id}" value="${feedbackValor.replace(/"/g, '&quot;')}" placeholder="Feedback / Comentário..." class="w-full px-2 py-1 text-xs border border-gray-300 rounded-lg focus:ring-1 focus:ring-[#26247B] outline-none">
                            </div>
                        </div>

                        <div class="flex items-center justify-end">
                            <button type="button" id="btn-salvar-nota-${aluno.aluno_id}" onclick="salvarNotaAluno(${aluno.aluno_id}, ${entregaId}, this)" class="px-3 py-1 bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-semibold rounded-lg font-google shadow-xs transition-colors flex items-center gap-1">
                                <i class="fa-solid fa-check text-[10px]"></i>
                                <span>Salvar Nota</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        `;
    });

    container.innerHTML = html;
}

function validarNotaInputRealTime(input, maxPts) {
    if (!input) return;
    const val = parseFloat(input.value.replace(',', '.'));
    if (!isNaN(val) && val > maxPts) {
        input.classList.add('border-red-500', 'bg-red-50', 'text-red-700');
        input.title = `A nota não pode ser maior que o limite de ${maxPts} pts`;
    } else {
        input.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');
        input.title = '';
    }
}

async function salvarNotaAluno(alunoId, entregaId, btn) {
    if (window.estaSalvandoNota) return;

    const notaInput = document.getElementById(`nota-input-${alunoId}`);
    const feedbackInput = document.getElementById(`feedback-input-${alunoId}`);
    if (!notaInput || !feedbackInput) return;

    const maxPtsAtiv = parseFloat(window.dadosAcompanhamento?.atividade?.pontos || '10');
    const nota = notaInput.value.trim();
    const feedback = feedbackInput.value.trim();
    const atividadeId = window.dadosAcompanhamento?.atividade?.id;

    // 1. Validação estrita do valor da nota no cliente
    if (nota !== '') {
        const notaNum = parseFloat(nota.replace(',', '.'));
        if (isNaN(notaNum) || notaNum < 0) {
            alert('A nota não pode ser menor que zero.');
            notaInput.focus();
            notaInput.classList.add('border-red-500', 'bg-red-50');
            return;
        }
        if (notaNum > maxPtsAtiv) {
            alert(`A nota informada (${notaNum}) não pode ser maior que o limite da atividade (${maxPtsAtiv} pts).`);
            notaInput.focus();
            notaInput.classList.add('border-red-500', 'bg-red-50');
            return;
        }
    }
    notaInput.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');

    // 2. Travar interface: impede fechar/cancelar enquanto salva
    window.estaSalvandoNota = true;
    const btnFechar = document.getElementById('btn-fechar-modal-acomp');
    const btnX = document.getElementById('btn-x-modal-acomp');
    if (btnFechar) {
        btnFechar.disabled = true;
        btnFechar.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
    }
    if (btnX) {
        btnX.disabled = true;
        btnX.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
    }
    notaInput.disabled = true;
    feedbackInput.disabled = true;

    const textoOriginal = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin text-[10px]"></i> <span>Salvando...</span>`;

    try {
        const formData = new FormData();
        formData.append('turma_id', TURMA_ID);
        formData.append('atividade_id', atividadeId);
        formData.append('aluno_id', alunoId);
        formData.append('entrega_id', entregaId);
        formData.append('nota', nota);
        formData.append('feedback', feedback);
        formData.append('ajax', '1');

        const resp = await fetch(`${BASE_URL}/lancar_nota_atividade.php`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await resp.json();

        if (data.sucesso) {
            btn.className = 'px-3 py-1 bg-emerald-600 text-white text-[11px] font-semibold rounded-lg font-google shadow-xs flex items-center gap-1';
            btn.innerHTML = `<i class="fa-solid fa-check text-[10px]"></i> <span>Salvo!</span>`;

            let nomeAlunoEncontrado = '';

            // Atualizar cache local do modal de acompanhamento
            if (window.dadosAcompanhamento?.alunos) {
                const item = window.dadosAcompanhamento.alunos.find(a => a.aluno_id == alunoId);
                if (item) {
                    const jaEraAvaliado = (item.status === 'DEVOLVIDO');
                    item.nota = (nota !== '') ? parseFloat(nota) : null;
                    item.feedback_professor = feedback;
                    item.status = 'DEVOLVIDO';
                    nomeAlunoEncontrado = item.aluno_nome || '';

                    if (!jaEraAvaliado && window.dadosAcompanhamento.resumo) {
                        window.dadosAcompanhamento.resumo.avaliados = (window.dadosAcompanhamento.resumo.avaliados || 0) + 1;
                        const cntAv = document.getElementById('acomp-filtro-qtd-avaliados');
                        if (cntAv) cntAv.innerText = window.dadosAcompanhamento.resumo.avaliados;
                    }
                }
            }

            // Atualizar imediatamente a aba "Notas" (Quadro de Notas e Média Final) sem precisar recarregar
            if (atividadeId) {
                const notaEfetiva = (data.nota_float !== undefined && data.nota_float !== null) ? data.nota_float : nota;
                atualizarQuadroNotasNoDom(alunoId, nomeAlunoEncontrado, atividadeId, notaEfetiva, feedback, maxPtsAtiv);
            }

            setTimeout(() => {
                btn.className = 'px-3 py-1 bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-semibold rounded-lg font-google shadow-xs transition-colors flex items-center gap-1';
                btn.innerHTML = `<i class="fa-solid fa-check text-[10px]"></i> <span>Salvar Nota</span>`;
                btn.disabled = false;
                renderizarAlunosAcompanhamento();
            }, 900);

        } else {
            alert(data.mensagem || 'Erro ao salvar a avaliação.');
            btn.innerHTML = textoOriginal;
            btn.disabled = false;
        }

    } catch (e) {
        console.error(e);
        alert('Erro de conexão ao salvar a nota.');
        btn.innerHTML = textoOriginal;
        btn.disabled = false;
    } finally {
        window.estaSalvandoNota = false;
        if (btnFechar) {
            btnFechar.disabled = false;
            btnFechar.classList.remove('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
        }
        if (btnX) {
            btnX.disabled = false;
            btnX.classList.remove('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
        }
        notaInput.disabled = false;
        feedbackInput.disabled = false;
    }
}

// =========================================================================
// ENTREGA DE ATIVIDADE PELO ALUNO (RASCUNHO / ENVIO DEFINITIVO)
// =========================================================================
function abrirModalEntregarAtividade(ativ) {
    const m = document.getElementById('modal-entregar-trabalho');
    if (!m) return;

    document.getElementById('entrega-modal-titulo').innerText = ativ.titulo;
    document.getElementById('entrega-modal-pontos').innerText = `${ativ.pontos} pts`;
    document.getElementById('entrega-modal-prazo').innerText = ativ.data_entrega ? `Prazo: ${ativ.data_entrega}` : 'Sem prazo de entrega';

    const ativId = ativ.id;
    document.getElementById('entrega-form-ativ-id').value = ativId;
    const delAtiv = document.getElementById('entrega-del-ativ-id');
    if (delAtiv) delAtiv.value = ativId;
    const cancAtiv = document.getElementById('cancelar-envio-ativ-id');
    if (cancAtiv) cancAtiv.value = ativId;

    // Descrição / Instruções
    const descBox = document.getElementById('entrega-modal-desc-box');
    const descText = document.getElementById('entrega-modal-descricao');
    if (ativ.descricao && ativ.descricao.trim() !== '') {
        descText.innerText = ativ.descricao;
        descBox.classList.remove('hidden');
    } else {
        descBox.classList.add('hidden');
    }

    const entrega = ativ.minha_entrega;
    const banner = document.getElementById('entrega-status-banner');
    const bannerBloqueado = document.getElementById('entrega-bloqueado-alerta');
    const dataBloqueadaEl = document.getElementById('entrega-bloqueado-data');
    const anexoExistenteBox = document.getElementById('entrega-anexos-existentes-box');
    const anexoExistenteLista = document.getElementById('entrega-anexos-existentes-lista');
    const boxCancelar = document.getElementById('box-cancelar-envio');
    const formEntrega = document.getElementById('form-entrega-aluno');

    const inputComentario = document.getElementById('entrega-comentario-aluno');
    const inputLink = document.getElementById('entrega-link-externo');
    const inputArquivo = document.getElementById('input-arquivo-entrega');
    const labelArquivo = document.getElementById('label-arquivo-entrega');
    const novosArquivosLista = document.getElementById('entrega-novos-arquivos-lista');

    if (inputArquivo) inputArquivo.value = '';
    if (labelArquivo) {
        labelArquivo.innerText = 'Clique para escolher um ou vários arquivos no computador';
        labelArquivo.className = 'text-xs text-gray-600 font-google';
    }
    if (novosArquivosLista) {
        novosArquivosLista.innerHTML = '';
        novosArquivosLista.classList.add('hidden');
    }

    const isBloqueadoAposPrazo = Boolean(Number(ativ.bloquear_apos_prazo)) && Boolean(Number(ativ.prazo_expirado));

    // Renderizar anexos já enviados/salvos pelo aluno
    const anexosEntrega = (entrega && Array.isArray(entrega.anexos)) ? [...entrega.anexos] : [];
    if (anexosEntrega.length === 0 && entrega && entrega.arquivo_url) {
        anexosEntrega.push({
            id: 0,
            arquivo_url: entrega.arquivo_url,
            arquivo_nome: entrega.arquivo_nome || 'Arquivo da Entrega',
            tipo: (entrega.arquivo_url.startsWith('http://') || entrega.arquivo_url.startsWith('https://')) ? 'LINK' : 'ARQUIVO'
        });
    }

    if (anexoExistenteBox && anexoExistenteLista) {
        if (anexosEntrega.length > 0) {
            anexoExistenteBox.classList.remove('hidden');
            anexoExistenteLista.innerHTML = '';
            anexosEntrega.forEach((ax) => {
                const isHttp = ax.arquivo_url && (ax.arquivo_url.startsWith('http://') || ax.arquivo_url.startsWith('https://'));
                const urlDownload = isHttp ? ax.arquivo_url : `${BASE_URL}/download_anexo.php?tipo=entrega&id=${entrega.id}&anexo_id=${ax.id || 0}`;
                const iconClass = isHttp ? 'fa-arrow-up-right-from-square text-sky-600' : 'fa-file-lines text-emerald-700';
                const canRemove = !isBloqueadoAposPrazo && entrega.status !== 'DEVOLVIDO';

                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-2 rounded-lg bg-white border border-slate-200 text-xs font-google shadow-xs hover:bg-emerald-50/40 transition-colors';
                div.innerHTML = `
                    <div class="flex items-center gap-2 truncate pr-2">
                        <i class="fa-solid ${iconClass} text-xs flex-shrink-0"></i>
                        <a href="${urlDownload}" target="_blank" class="font-medium text-emerald-900 hover:underline truncate">
                            ${escapeHtml(ax.arquivo_nome || 'Arquivo')}
                        </a>
                    </div>
                    ${canRemove ? `
                        <button type="button" onclick="removerAnexoEntrega(${ax.id || 0})" class="inline-flex items-center gap-1 text-[11px] text-red-600 hover:text-red-800 hover:underline flex-shrink-0 select-none">
                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                            <span>Remover</span>
                        </button>
                    ` : ''}
                `;
                anexoExistenteLista.appendChild(div);
            });
        } else {
            anexoExistenteBox.classList.add('hidden');
            anexoExistenteLista.innerHTML = '';
        }
    }

    if (inputComentario) inputComentario.value = entrega ? (entrega.comentario_aluno || '') : '';
    if (inputLink && entrega && entrega.arquivo_url && (entrega.arquivo_url.startsWith('http://') || entrega.arquivo_url.startsWith('https://')) && anexosEntrega.length === 1) {
        inputLink.value = '';
    } else if (inputLink) {
        inputLink.value = '';
    }

    if (isBloqueadoAposPrazo) {
        if (bannerBloqueado) {
            if (dataBloqueadaEl) dataBloqueadaEl.innerText = ativ.data_entrega || 'data limite';
            bannerBloqueado.classList.remove('hidden');
        }
    } else {
        if (bannerBloqueado) bannerBloqueado.classList.add('hidden');
    }

    // Configurar Banner de Status
    if (!entrega || entrega.status === 'PENDENTE') {
        banner.className = 'rounded-xl p-3 text-xs bg-gray-50 border border-gray-200 text-gray-700';
        banner.innerHTML = `
            <div class="font-semibold flex items-center gap-1.5 text-gray-800">
                <i class="fa-regular fa-clock text-gray-500"></i> Atividade Pendente
            </div>
            <p class="mt-1 text-gray-600">Você ainda não entregou esta atividade. Anexe seu arquivo e salve como rascunho ou conclua a entrega.</p>
        `;
        banner.classList.remove('hidden');
        if (boxCancelar) boxCancelar.classList.add('hidden');
        if (formEntrega) {
            if (isBloqueadoAposPrazo) formEntrega.classList.add('hidden');
            else formEntrega.classList.remove('hidden');
        }

    } else if (entrega.status === 'ANEXADO_NAO_ENVIADO') {
        banner.className = 'rounded-xl p-3 text-xs bg-amber-50 border border-amber-300 ring-1 ring-amber-300 text-amber-900';
        banner.innerHTML = `
            <div class="font-bold flex items-center gap-1.5 text-amber-900">
                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i> Arquivo anexado, mas envio NÃO concluído!
            </div>
            <p class="mt-1 text-amber-800">${isBloqueadoAposPrazo ? 'O prazo para entrega encerrou antes da conclusão. Como o recebimento foi fechado após o prazo, não é mais possível oficializar a entrega.' : 'Seu arquivo está salvo como rascunho. O professor consegue ver que você anexou, mas para oficializar o envio você deve clicar em <strong>"Concluir e Entregar"</strong> abaixo.'}</p>
        `;
        banner.classList.remove('hidden');
        if (boxCancelar) boxCancelar.classList.add('hidden');
        if (formEntrega) {
            if (isBloqueadoAposPrazo) formEntrega.classList.add('hidden');
            else formEntrega.classList.remove('hidden');
        }

    } else if (entrega.status === 'ENTREGUE') {
        const dataEnvioFormatada = entrega.data_envio ? new Date(entrega.data_envio).toLocaleString('pt-BR') : '';
        banner.className = 'rounded-xl p-3 text-xs bg-emerald-50 border border-emerald-300 text-emerald-900';
        banner.innerHTML = `
            <div class="font-bold flex items-center gap-1.5 text-emerald-900">
                <i class="fa-solid fa-circle-check text-emerald-600"></i> Atividade Entregue com Sucesso!
            </div>
            <p class="mt-1 text-emerald-800">Enviada em ${dataEnvioFormatada}. Seu professor foi notificado e avaliará seu trabalho em breve.</p>
        `;
        banner.classList.remove('hidden');
        if (boxCancelar) {
            if (isBloqueadoAposPrazo) boxCancelar.classList.add('hidden');
            else boxCancelar.classList.remove('hidden');
        }
        if (formEntrega) formEntrega.classList.remove('hidden');

    } else if (entrega.status === 'DEVOLVIDO') {
        banner.className = 'rounded-xl p-3 text-xs bg-blue-50 border border-blue-300 text-blue-900';
        banner.innerHTML = `
            <div class="font-bold flex items-center gap-1.5 text-blue-900">
                <i class="fa-solid fa-award text-blue-600"></i> Atividade Avaliada pelo Professor!
            </div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xs text-blue-800">Sua Nota:</span>
                <span class="text-base font-bold text-blue-900">${entrega.nota !== null ? entrega.nota : '-'} / ${ativ.pontos} pts</span>
            </div>
            ${entrega.feedback_professor ? `
                <div class="mt-2 p-2 bg-white/80 rounded-lg border border-blue-200">
                    <span class="font-semibold block text-blue-900">Feedback do Professor:</span>
                    <p class="mt-0.5 text-blue-800 italic">${entrega.feedback_professor}</p>
                </div>
            ` : ''}
        `;
        banner.classList.remove('hidden');
        if (boxCancelar) boxCancelar.classList.add('hidden');
        if (formEntrega) formEntrega.classList.add('hidden');
    }

    // Resetar botões de ação para estado habilitado
    const btnEntregar = document.getElementById('btn-concluir-entrega');
    if (btnEntregar) {
        btnEntregar.disabled = false;
        btnEntregar.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>Concluir e Entregar</span>';
    }
    const btnRascunho = document.getElementById('btn-salvar-rascunho');
    if (btnRascunho) {
        btnRascunho.disabled = false;
        btnRascunho.innerHTML = '<i class="fa-solid fa-paperclip"></i> <span>Salvar Rascunho</span>';
    }

    m.style.display = 'flex';
}

function fecharModalEntregarAtividade() {
    const m = document.getElementById('modal-entregar-trabalho');
    if (m) {
        m.style.display = 'none';
        const form = document.getElementById('form-entrega-aluno');
        if (form) form.reset();
        const label = document.getElementById('label-arquivo-entrega');
        if (label) {
            label.innerText = 'Clique para escolher um ou vários arquivos no computador';
            label.className = 'text-xs text-gray-600 font-google';
        }
        const listaNovos = document.getElementById('entrega-novos-arquivos-lista');
        if (listaNovos) {
            listaNovos.innerHTML = '';
            listaNovos.classList.add('hidden');
        }
        const btnEntregar = document.getElementById('btn-concluir-entrega');
        if (btnEntregar) {
            btnEntregar.disabled = false;
            btnEntregar.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>Concluir e Entregar</span>';
        }
        const btnRascunho = document.getElementById('btn-salvar-rascunho');
        if (btnRascunho) {
            btnRascunho.disabled = false;
            btnRascunho.innerHTML = '<i class="fa-solid fa-paperclip"></i> <span>Salvar Rascunho</span>';
        }
    }
}

function mostrarArquivosEntrega(input) {
    const container = document.getElementById('entrega-novos-arquivos-lista');
    const label = document.getElementById('label-arquivo-entrega');
    if (!container) return;
    container.innerHTML = '';
    
    if (!input.files || input.files.length === 0) {
        container.classList.add('hidden');
        if (label) label.innerText = 'Clique para escolher um ou vários arquivos no computador';
        return;
    }

    container.classList.remove('hidden');
    const total = input.files.length;
    if (label) {
        label.innerText = `${total} arquivo(s) selecionado(s) para entrega (clique para alterar)`;
        label.className = 'text-xs font-semibold text-emerald-800 font-google';
    }

    Array.from(input.files).forEach((file) => {
        const sizeStr = file.size > 1048576 
            ? (file.size / 1048576).toFixed(1) + ' MB' 
            : Math.max(1, Math.round(file.size / 1024)) + ' KB';
        const div = document.createElement('div');
        div.className = 'flex items-center justify-between p-2 rounded-lg bg-emerald-50/70 border border-emerald-200 text-xs font-google';
        div.innerHTML = `
            <div class="flex items-center gap-2 truncate pr-2">
                <i class="fa-solid fa-file text-emerald-700 text-xs flex-shrink-0"></i>
                <span class="font-medium text-emerald-950 truncate">${escapeHtml(file.name)}</span>
                <span class="text-[10px] text-gray-500 font-mono">(${sizeStr})</span>
            </div>
            <span class="text-[10px] text-emerald-700 font-semibold uppercase">Pronto para envio</span>
        `;
        container.appendChild(div);
    });
}

async function removerAnexoEntrega(anexoId) {
    const ok = await window.confirmarAcao({
        titulo: 'Remover arquivo?',
        mensagem: 'Deseja realmente remover este arquivo da sua entrega?',
        tipo: 'aviso',
        textoConfirmar: 'Remover',
        textoCancelar: 'Cancelar'
    });
    if (!ok) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `${BASE_URL}/salvar_entrega_aluno.php`;
    form.innerHTML = `
        <input type="hidden" name="turma_id" value="${TURMA_ID}">
        <input type="hidden" name="atividade_id" value="${document.getElementById('entrega-form-ativ-id').value}">
        <input type="hidden" name="acao" value="remover_anexo">
        <input type="hidden" name="anexo_id" value="${anexoId || 0}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Feedback visual ao submeter entrega/rascunho
document.addEventListener('DOMContentLoaded', function() {
    const formEntregaEl = document.getElementById('form-entrega-aluno');
    if (formEntregaEl) {
        formEntregaEl.addEventListener('submit', function() {
            const acao = document.getElementById('entrega-form-acao').value;
            const btn = (acao === 'rascunho') ? document.getElementById('btn-salvar-rascunho') : document.getElementById('btn-concluir-entrega');
            if (btn) {
                setTimeout(() => {
                    btn.disabled = true;
                    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>${acao === 'rascunho' ? 'Salvando...' : 'Enviando...'}</span>`;
                }, 20);
            }
        });
    }
});

// =========================================================================
// SISTEMA DE FÓRUM E COMENTÁRIOS DA TURMA (MURAL E ATIVIDADES)
// =========================================================================
function mostrarToastSucesso(msg) {
    let t = document.getElementById('toast-comentarios-notif');
    if (!t) {
        t = document.createElement('div');
        t.id = 'toast-comentarios-notif';
        t.className = 'fixed bottom-5 right-5 z-50 flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-gray-900/95 text-white text-xs shadow-2xl font-google transition-all duration-300 transform translate-y-12 opacity-0 pointer-events-none';
        document.body.appendChild(t);
    }
    t.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-400 text-sm"></i><span>${msg}</span>`;
    t.classList.remove('translate-y-12', 'opacity-0', 'pointer-events-none');
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(() => {
        t.classList.add('translate-y-12', 'opacity-0', 'pointer-events-none');
    }, 4000);
}

// Expandir apenas se estiver recolhido (para o clique no card do último comentário)
function expandirSeRecolhido(origem, id) {
    const origemMin = origem.toLowerCase();
    const boxAntigos = document.getElementById(`comentarios-antigos-${origemMin}-${id}`);
    if (boxAntigos && boxAntigos.classList.contains('hidden')) {
        expandirComentariosAntigos(origem, id);
    }
}

// Expandir/Recolher comentários anteriores (Mantém o feed limpo e compacto)
function expandirComentariosAntigos(origem, id) {
    const origemMin = origem.toLowerCase();
    const boxAntigos = document.getElementById(`comentarios-antigos-${origemMin}-${id}`);
    const form = document.getElementById(`form-comentario-${origemMin}-${id}`);
    const btnExpandir = document.getElementById(`btn-expandir-antigos-${origemMin}-${id}`);
    const icone = document.getElementById(`icone-expandir-${origemMin}-${id}`);
    const texto = document.getElementById(`texto-expandir-${origemMin}-${id}`);
    const feed = document.getElementById(`lista-comentarios-${origemMin}-${id}`);

    if (feed && feed.classList.contains('hidden')) {
        feed.classList.remove('hidden');
    }

    if (boxAntigos) {
        const estavaEscondido = boxAntigos.classList.contains('hidden');
        if (estavaEscondido) {
            boxAntigos.classList.remove('hidden');
            boxAntigos.classList.add('anim-fade-in');
            if (btnExpandir) {
                btnExpandir.classList.remove('hidden');
                btnExpandir.classList.add('flex');
            }
            if (icone) icone.className = 'fa-solid fa-chevron-up text-[9px]';
            if (texto) texto.textContent = 'Recolher comentários anteriores';
            if (form) {
                form.classList.remove('hidden');
                form.classList.add('flex');
            }
        } else {
            boxAntigos.classList.add('hidden');
            if (icone) icone.className = 'fa-solid fa-chevron-down text-[9px]';
            const totalAntigos = boxAntigos.children.length;
            if (texto) texto.textContent = `Ver ${totalAntigos} comentário(s) anterior(es)`;
            if (totalAntigos === 0 && btnExpandir) {
                btnExpandir.classList.add('hidden');
                btnExpandir.classList.remove('flex');
            }
        }
    }

    // Exibe o formulário de envio e foca no campo
    if (form && form.classList.contains('hidden')) {
        form.classList.remove('hidden');
        form.classList.add('flex');
        const input = form.querySelector('input[name="conteudo"]');
        if (input) input.focus();
    }
}

function toggleFeedComentarios(origem, id) {
    const origemMin = origem.toLowerCase();
    const feed = document.getElementById(`lista-comentarios-${origemMin}-${id}`);
    const form = document.getElementById(`form-comentario-${origemMin}-${id}`);
    const boxAntigos = document.getElementById(`comentarios-antigos-${origemMin}-${id}`);

    if (!feed) return;
    const estavaEscondido = feed.classList.contains('hidden');

    if (estavaEscondido) {
        feed.classList.remove('hidden');
        feed.classList.add('anim-fade-in');
        if (form) {
            form.classList.remove('hidden');
            form.classList.add('flex');
            const input = form.querySelector('input[name="conteudo"]');
            if (input) input.focus();
        }
    } else {
        // Se há comentários anteriores recolhidos, expande para ver tudo!
        if (boxAntigos && boxAntigos.classList.contains('hidden')) {
            expandirComentariosAntigos(origem, id);
        } else if (form) {
            form.classList.toggle('hidden');
            form.classList.toggle('flex');
            if (!form.classList.contains('hidden')) {
                const input = form.querySelector('input[name="conteudo"]');
                if (input) input.focus();
            }
        }
    }
}

// Postagem Otimista de Aviso no Mural (Sensação Instantânea de Envio 0ms)
async function postarAvisoMuralOtimista(e) {
    e.preventDefault();
    const form = e.target;
    const txt = document.getElementById('anuncio-texto') || form.querySelector('textarea[name="conteudo"]');
    const conteudo = txt ? txt.value.trim() : '';
    if (!conteudo) return;

    const valorOriginal = conteudo;

    // 1. Limpar e fechar a caixa instantaneamente (0ms de latência)
    fecharCaixaAnuncio();

    // 2. Ocultar estado vazio se existir
    const feedVazio = document.getElementById('feed-postagens-vazio');
    if (feedVazio) feedVazio.classList.add('hidden');

    const feed = document.getElementById('feed-postagens-mural');
    if (!feed) {
        form.submit();
        return;
    }

    // 3. Renderização Otimista: Card aparece imediatamente no topo do mural!
    const tempId = 'temp-' + Date.now();
    const cardTemp = document.createElement('div');
    cardTemp.id = `post-${tempId}`;
    cardTemp.className = 'bg-white rounded-xl border border-gray-200 p-4 sm:p-5 shadow-sm relative post-card anim-fade-in';

    const usuarioNome = window.USUARIO_ATUAL_NOME || 'Você';
    const usuarioAvatar = window.USUARIO_ATUAL_AVATAR || 'https://ui-avatars.com/api/?name=User&background=047857&color=fff';

    cardTemp.innerHTML = `
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center space-x-3">
                <img src="${usuarioAvatar}" referrerpolicy="no-referrer" loading="lazy" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=' + encodeURIComponent(usuarioNome) + '&background=047857&color=fff';" class="w-9 h-9 rounded-full object-cover">
                <div>
                    <h4 class="text-xs font-bold text-gray-800 font-google">${usuarioNome}</h4>
                    <div class="flex items-center gap-1.5 text-[11px] text-gray-400">
                        <span>Agora mesmo</span>
                        <span class="text-emerald-600 font-medium flex items-center gap-1 status-post-envio">
                            <i class="fa-solid fa-check text-[9px]"></i> Enviado
                        </span>
                    </div>
                </div>
            </div>

            <!-- Menu de Opções ⋮ do Aviso -->
            <div class="relative box-menu-post">
                <button type="button" onclick="toggleMenuPost(event, '${tempId}')" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors" title="Opções do aviso">
                    <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                </button>
                <div id="menu-post-${tempId}" class="hidden absolute right-0 top-8 w-36 bg-white rounded-xl shadow-xl border border-gray-200 py-1 z-30 text-xs font-google" onclick="event.stopPropagation()">
                    <div class="px-3.5 py-2 text-gray-400 flex items-center gap-2">
                        <i class="fa-solid fa-circle-notch fa-spin text-[10px]"></i>
                        <span>Enviando...</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-xs sm:text-sm text-gray-700 whitespace-pre-line leading-relaxed">
            ${escapeHtml(valorOriginal)}
        </div>

        <!-- FÓRUM / COMENTÁRIOS DO AVISO -->
        <div class="mt-3.5 pt-3 border-t border-gray-100 box-comentarios-post">
            <div class="flex items-center justify-between mb-2">
                <button type="button" class="text-xs font-semibold text-gray-500 hover:text-[#26247B] flex items-center gap-1.5 transition-colors font-google">
                    <i class="fa-regular fa-comment-dots text-emerald-700"></i>
                    <span>Adicionar comentário para a turma</span>
                </button>
            </div>
        </div>
    `;

    feed.prepend(cardTemp);
    mostrarToastSucesso('Aviso publicado no mural!');

    // 4. Salvar no servidor em segundo plano (resposta HTTP < 15ms)
    const formData = new FormData(form);
    formData.set('conteudo', valorOriginal);

    try {
        const res = await fetch(`${BASE_URL}/postar_mural.php`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data && data.sucesso && data.postagem) {
            const realId = data.postagem.id;
            cardTemp.id = `post-${realId}`;
            const statusIcon = cardTemp.querySelector('.status-post-envio');
            if (statusIcon) {
                statusIcon.innerHTML = `<i class="fa-solid fa-check-double text-[9px]"></i> Publicado`;
            }

            // Atualizar o Menu de Opções ⋮ do Aviso com o ID real e ações
            const boxMenu = cardTemp.querySelector('.box-menu-post');
            if (boxMenu) {
                boxMenu.innerHTML = `
                    <button type="button" onclick="toggleMenuPost(event, ${realId})" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors" title="Opções do aviso">
                        <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                    </button>
                    <div id="menu-post-${realId}" class="hidden absolute right-0 top-8 w-36 bg-white rounded-xl shadow-xl border border-gray-200 py-1 z-30 text-xs font-google" onclick="event.stopPropagation()">
                        <button type="button" onclick='abrirModalEditarPost(${JSON.stringify({
                            id: realId,
                            titulo: '',
                            conteudo: valorOriginal,
                            anexo_url: ''
                        })}); fecharTodosMenus();' class="w-full text-left px-3.5 py-2 text-gray-700 hover:bg-gray-50 flex items-center gap-2 transition-colors">
                            <i class="fa-solid fa-pen text-gray-400 text-[11px]"></i>
                            <span>Editar</span>
                        </button>
                        <button type="button" onclick="confirmarExcluirPost(${realId}); fecharTodosMenus();" class="w-full text-left px-3.5 py-2 text-red-600 hover:bg-red-50 flex items-center gap-2 transition-colors">
                            <i class="fa-solid fa-trash-can text-red-500 text-[11px]"></i>
                            <span>Excluir</span>
                        </button>
                    </div>
                `;
            }

            // Atualizar a Área de Comentários com o ID real
            const boxComents = cardTemp.querySelector('.box-comentarios-post');
            if (boxComents) {
                boxComents.innerHTML = `
                    <div class="flex items-center justify-between mb-2">
                        <button type="button" onclick="toggleFeedComentarios('MURAL', ${realId})" class="text-xs font-semibold text-gray-500 hover:text-[#26247B] flex items-center gap-1.5 transition-colors font-google">
                            <i class="fa-regular fa-comment-dots text-emerald-700"></i>
                            <span id="label-contagem-mural-${realId}">Adicionar comentário para a turma</span>
                        </button>
                    </div>

                    <div id="lista-comentarios-mural-${realId}" class="hidden space-y-2 mb-2.5">
                        <div id="itens-comentarios-mural-${realId}" class="space-y-2"></div>
                    </div>

                    <form onsubmit="postarComentario(event, 'MURAL', ${realId})" class="flex items-center gap-2 mt-2">
                        <input type="hidden" name="turma_id" value="${TURMA_ID}">
                        <input type="hidden" name="origem" value="MURAL">
                        <input type="hidden" name="origem_id" value="${realId}">
                        <img src="${usuarioAvatar}" class="w-7 h-7 rounded-full object-cover flex-shrink-0" alt="Avatar">
                        <input type="text" name="conteudo" required onkeydown="if(event.key==='Escape'){ this.value=''; this.blur(); }" placeholder="Adicionar comentário para a turma..." class="flex-1 min-w-0 text-xs bg-gray-50/80 hover:bg-gray-100/70 focus:bg-white border border-gray-200 rounded-full px-3.5 py-2 focus:outline-none focus:ring-1 focus:ring-[#26247B] focus:border-[#26247B] transition-all font-google">
                        <button type="submit" class="flex-shrink-0 w-8 h-8 rounded-full bg-[#26247B] hover:bg-[#1e1c60] active:scale-90 text-white flex items-center justify-center transition-all shadow-xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#26247B]/40" title="Publicar comentário e notificar professor" aria-label="Enviar comentário">
                            <i class="fa-solid fa-paper-plane text-[11px] -ml-0.5"></i>
                        </button>
                    </form>
                `;
            }
        }
    } catch (err) {
        console.error('[Mural] Erro ao sincronizar aviso em segundo plano:', err);
    }
}

// Postagem Otimista de Comentários (Mural & Atividades com Sensação Fluida 0ms)
async function postarComentario(e, origem, id) {
    if (e && e.preventDefault) e.preventDefault();
    const form = (e && e.target) ? (e.target.closest('form') || e.target) : null;
    if (!form) return;

    const input = form.querySelector('input[name="conteudo"]');
    const conteudo = input ? input.value.trim() : '';
    if (!conteudo) {
        if (input) {
            input.focus();
            input.classList.add('ring-2', 'ring-amber-400');
            setTimeout(() => input.classList.remove('ring-2', 'ring-amber-400'), 500);
        }
        return;
    }

    const valorOriginal = conteudo;
    input.value = ''; // Limpa instantaneamente o campo para digitação fluida

    const origemMin = origem.toLowerCase();
    const containerItens = document.getElementById(`itens-comentarios-${origemMin}-${id}`);
    const listaWrapper = document.getElementById(`lista-comentarios-${origemMin}-${id}`);

    // Abrir imediatamente a lista se estiver oculta
    if (listaWrapper && listaWrapper.classList.contains('hidden')) {
        listaWrapper.classList.remove('hidden');
    }

    // 1. ATUALIZAÇÃO OTIMISTA INSTANTÂNEA: O comentário surge imediatamente na tela
    const tempId = 'temp-' + Date.now();
    const div = document.createElement('div');
    div.id = `comentario-${origemMin}-${tempId}`;
    div.className = (origemMin === 'mural')
        ? 'flex items-start justify-between gap-2.5 p-2.5 rounded-xl bg-gray-50/70 hover:bg-gray-100/70 transition-all text-xs border border-gray-100/60 anim-fade-in'
        : 'flex items-start justify-between gap-2.5 p-2.5 rounded-xl bg-gray-50/70 hover:bg-gray-100/80 transition-all text-xs border border-gray-100/60 anim-fade-in';

    const usuarioNome = window.USUARIO_ATUAL_NOME || 'Você';
    const usuarioAvatar = window.USUARIO_ATUAL_AVATAR || 'https://ui-avatars.com/api/?name=User&background=047857&color=fff';
    const usuarioTipo = window.USUARIO_ATUAL_TIPO || 'ALUNO';
    const ehDocente = (usuarioTipo === 'PROFESSOR' || usuarioTipo === 'ADMIN');
    const badgeDocente = ehDocente ? '<span class="bg-emerald-100 text-emerald-800 text-[9px] font-bold px-1.5 py-0.5 rounded-full font-google">Docente</span>' : '';

    div.innerHTML = `
        <div class="flex items-start gap-2.5 min-w-0">
            <img src="${usuarioAvatar}" referrerpolicy="no-referrer" loading="lazy" onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=' + encodeURIComponent(usuarioNome) + '&background=047857&color=fff';" class="w-6 h-6 rounded-full object-cover mt-0.5 flex-shrink-0">
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-bold text-gray-800 font-google text-xs">${usuarioNome}</span>
                    ${badgeDocente}
                    <span class="text-[10px] text-gray-400 font-google flex items-center gap-1">
                        <span>Agora mesmo</span>
                        <i class="fa-solid fa-check text-[9px] text-gray-400 status-icon" title="Enviado"></i>
                    </span>
                </div>
                <p class="text-gray-700 font-google text-xs mt-0.5 whitespace-pre-line leading-relaxed">${escapeHtml(valorOriginal)}</p>
            </div>
        </div>
        <div class="btn-acao-box p-1 text-gray-400">
            <i class="fa-solid fa-circle-notch fa-spin text-[10px] text-gray-300"></i>
        </div>
    `;

    const boxAntigos = document.getElementById(`comentarios-antigos-${origemMin}-${id}`);
    const btnExpandir = document.getElementById(`btn-expandir-antigos-${origemMin}-${id}`);
    const iconeExpandir = document.getElementById(`icone-expandir-${origemMin}-${id}`);
    const textoExpandir = document.getElementById(`texto-expandir-${origemMin}-${id}`);

    // Se já existiam comentários em containerItens, move para os comentários anteriores (boxAntigos)
    if (containerItens && containerItens.children.length > 0 && boxAntigos) {
        while (containerItens.firstChild) {
            boxAntigos.appendChild(containerItens.firstChild);
        }
    }

    // O novo comentário é adicionado em containerItens envolvido por wrapper interativo
    const wrapperNovo = document.createElement('div');
    wrapperNovo.onclick = () => expandirSeRecolhido(origem, id);
    wrapperNovo.className = 'cursor-pointer';
    wrapperNovo.title = 'Clique para ver todos os comentários e responder';
    wrapperNovo.appendChild(div);

    if (containerItens) {
        containerItens.appendChild(wrapperNovo);
    }

    const totalAntigos = boxAntigos ? boxAntigos.children.length : 0;
    const totalCount = totalAntigos + (containerItens ? containerItens.children.length : 0);
    const label = document.getElementById(`label-contagem-${origemMin}-${id}`);
    if (label) {
        label.textContent = `${totalCount} comentário(s) da turma`;
    }

    // Se agora temos mais de 1 comentário, exibe imediatamente o botão para "Recolher comentários anteriores"!
    if (totalCount > 1) {
        if (btnExpandir) {
            btnExpandir.classList.remove('hidden');
            btnExpandir.classList.add('flex');
        }
        if (boxAntigos) {
            boxAntigos.classList.remove('hidden');
        }
        if (iconeExpandir) {
            iconeExpandir.className = 'fa-solid fa-chevron-up text-[9px]';
        }
        if (textoExpandir) {
            textoExpandir.textContent = 'Recolher comentários anteriores';
        }
    }

    // 2. DISPARO EM SEGUNDO PLANO (Resposta HTTP em menos de 15ms)
    const formData = new FormData(form);
    formData.set('conteudo', valorOriginal);

    try {
        const res = await fetch(`${BASE_URL}/postar_comentario.php`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const data = await res.json();

        if (!res.ok || !data.sucesso) {
            throw new Error(data.mensagem || 'Erro ao publicar comentário.');
        }

        const realId = data.comentario.id;
        div.id = `comentario-${origemMin}-${realId}`;

        // Confirmar ícone de entrega
        const statusIcon = div.querySelector('.status-icon');
        if (statusIcon) {
            statusIcon.className = 'fa-solid fa-check-double text-[9px] text-emerald-600 status-icon';
            statusIcon.title = 'Entregue com sucesso';
        }

        // Habilitar botão de excluir comentário
        const btnBox = div.querySelector('.btn-acao-box');
        if (btnBox) {
            btnBox.innerHTML = `
                <button type="button" onclick="event.stopPropagation(); excluirComentario('${origem}', ${realId}, ${id})" class="text-gray-400 hover:text-red-600 transition-colors" title="Excluir comentário">
                    <i class="fa-regular fa-trash-can text-[11px]"></i>
                </button>
            `;
        }

    } catch (err) {
        console.error('[Comentário] Erro de sincronização:', err);
        const statusIcon = div.querySelector('.status-icon');
        if (statusIcon) {
            statusIcon.className = 'fa-solid fa-circle-exclamation text-[9px] text-red-500 status-icon';
            statusIcon.title = 'Falha ao sincronizar com servidor';
        }
    }
}

async function excluirComentario(origem, comentarioId, origemId) {
    const confirmado = await window.confirmarAcao({
        titulo: 'Excluir comentário?',
        mensagem: 'Deseja realmente excluir este comentário? Esta ação não poderá ser desfeita.',
        tipo: 'perigo',
        textoConfirmar: 'Excluir',
        textoCancelar: 'Cancelar'
    });
    if (!confirmado) return;

    const origemMin = origem.toLowerCase();
    const elem = document.getElementById(`comentario-${origemMin}-${comentarioId}`);

    const formData = new FormData();
    formData.append('id', comentarioId);
    formData.append('origem', origem);
    formData.append('turma_id', '<?= (int)$turma['id'] ?>');

    try {
        const res = await fetch(`${BASE_URL}/excluir_comentario.php`, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const data = await res.json();
        if (!res.ok || !data.sucesso) {
            throw new Error(data.mensagem || 'Não foi possível excluir o comentário.');
        }

        if (elem) {
            elem.style.transition = 'all 0.25s ease';
            elem.style.opacity = '0';
            elem.style.transform = 'translateY(-4px)';
            setTimeout(() => {
                const parentWrapper = (elem.parentElement && elem.parentElement.parentElement && elem.parentElement.parentElement.id === `itens-comentarios-${origemMin}-${origemId}`) ? elem.parentElement : null;
                if (parentWrapper) {
                    parentWrapper.remove();
                } else {
                    elem.remove();
                }

                const containerItens = document.getElementById(`itens-comentarios-${origemMin}-${origemId}`);
                const boxAntigos = document.getElementById(`comentarios-antigos-${origemMin}-${origemId}`);
                const btnExp = document.getElementById(`btn-expandir-antigos-${origemMin}-${origemId}`);
                const textoExp = document.getElementById(`texto-expandir-${origemMin}-${origemId}`);
                const iconeExp = document.getElementById(`icone-expandir-${origemMin}-${origemId}`);

                // Se containerItens ficou vazio, puxa o mais recente de boxAntigos
                if (containerItens && containerItens.children.length === 0 && boxAntigos && boxAntigos.children.length > 0) {
                    const last = boxAntigos.lastElementChild;
                    if (last) {
                        const novoWrapper = document.createElement('div');
                        novoWrapper.onclick = () => expandirSeRecolhido(origem, origemId);
                        novoWrapper.className = 'cursor-pointer';
                        novoWrapper.title = 'Clique para ver todos os comentários e responder';
                        novoWrapper.appendChild(last);
                        containerItens.appendChild(novoWrapper);
                    }
                }

                const totalAntigos = boxAntigos ? boxAntigos.children.length : 0;
                const totalAgora = totalAntigos + (containerItens ? containerItens.children.length : 0);

                const label = document.getElementById(`label-contagem-${origemMin}-${origemId}`);
                if (label) {
                    label.textContent = totalAgora > 0 ? `${totalAgora} comentário(s) da turma` : 'Adicionar comentário da turma';
                }

                if (totalAgora <= 1) {
                    if (btnExp) {
                        btnExp.classList.add('hidden');
                        btnExp.classList.remove('flex');
                    }
                    if (boxAntigos) {
                        boxAntigos.classList.add('hidden');
                    }
                } else {
                    if (textoExp) {
                        const estaAberto = boxAntigos && !boxAntigos.classList.contains('hidden');
                        if (estaAberto) {
                            textoExp.textContent = 'Recolher comentários anteriores';
                            if (iconeExp) iconeExp.className = 'fa-solid fa-chevron-up text-[9px]';
                        } else {
                            textoExp.textContent = `Ver ${totalAntigos} comentário(s) anterior(es)`;
                            if (iconeExp) iconeExp.className = 'fa-solid fa-chevron-down text-[9px]';
                        }
                    }
                }
            }, 250);
        }

        mostrarToastSucesso('Comentário excluído.');
    } catch (err) {
        alert(err.message || 'Erro ao excluir comentário.');
    }
}

// ==============================================================================
// GESTÃO DE GRAVAÇÕES DE AULAS (CONFERÊNCIAWEB RNP E EDUPLAY)
// ==============================================================================

/**
 * Abre o modal de player para assistir à gravação.
 */
function abrirModalAssistirGravacao(url, titulo, data, tipo, gravacaoId = 0) {
    const modal = document.getElementById('modal-assistir-gravacao');
    const iframe = document.getElementById('player-grav-iframe');
    const video = document.getElementById('player-grav-video');
    const fallback = document.getElementById('player-grav-fallback');
    const titEl = document.getElementById('player-grav-titulo');
    const dataEl = document.getElementById('player-grav-data');
    const badgeEl = document.getElementById('player-grav-badge-tipo');
    const linkExterno = document.getElementById('player-grav-link-externo');
    const fallbackBtn = document.getElementById('player-grav-fallback-btn');
    const btnDownload = document.getElementById('player-grav-btn-download');

    if (!modal) return;

    titEl.textContent = titulo || 'Aula Gravada';
    titEl.title = titulo || 'Aula Gravada';
    dataEl.textContent = data ? `Data: ${data}` : '';
    linkExterno.href = url || '#';
    if (fallbackBtn) fallbackBtn.href = url || '#';

    // Configurar botão de download no player
    if (btnDownload) {
        if (gravacaoId > 0) {
            btnDownload.href = BASE_URL + '/baixar_gravacao.php?id=' + parseInt(gravacaoId);
            btnDownload.style.display = 'inline-flex';
        } else {
            btnDownload.style.display = 'none';
        }
    }

    // Reset visual dos players
    iframe.style.display = 'none';
    iframe.src = '';
    video.style.display = 'none';
    video.pause();
    video.removeAttribute('src');
    fallback.style.display = 'none';

    // Formatar URL para embed
    let embedUrl = url;
    if (tipo === 'mp4' || url.endsWith('.mp4') || url.endsWith('.webm')) {
        badgeEl.textContent = 'Vídeo MP4';
        badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-600 text-white flex-shrink-0';
        video.src = url;
        video.style.display = 'block';
        video.play().catch(() => {});

    } else if (tipo === 'conferenciaweb' || url.includes('conferenciaweb.rnp.br') || url.includes('mconf.rnp.br') || url.includes('assistir_gravacao.php')) {
        badgeEl.textContent = 'ConferênciaWeb RNP';
        badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-600 text-white flex-shrink-0';
        
        // Tenta exibir via iframe no player interativo
        iframe.src = embedUrl;
        iframe.style.display = 'block';
    } else {
        badgeEl.textContent = 'Gravação de Aula';
        badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white flex-shrink-0';
        iframe.src = embedUrl;
        iframe.style.display = 'block';
    }

    modal.style.display = 'flex';

    // Em mobile: forçar landscape + tela cheia para maximizar a área de vídeo
    if (window.innerWidth < 640) {
        _entrarLandscapeGravacao();
    }
}

/**
 * Tenta girar para landscape e entrar em fullscreen (mobile).
 * Se o navegador não suportar a API de orientação, faz o fullscreen do wrapper.
 */
function _entrarLandscapeGravacao() {
    const wrapper = document.getElementById('player-grav-wrapper') || document.getElementById('modal-assistir-gravacao');
    const ico = document.getElementById('ico-fullscreen-grav');

    const tentarFullscreen = () => {
        const el = wrapper;
        if (el.requestFullscreen) el.requestFullscreen({ navigationUI: 'hide' });
        else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
        if (ico) ico.className = 'fa-solid fa-compress text-xs';
    };

    if (screen.orientation && screen.orientation.lock) {
        screen.orientation.lock('landscape').then(tentarFullscreen).catch(tentarFullscreen);
    } else {
        tentarFullscreen();
    }
}

function alternarFullscreenGravacao() {
    const ico = document.getElementById('ico-fullscreen-grav');
    const estaCheia = document.fullscreenElement || document.webkitFullscreenElement;
    if (estaCheia) {
        if (document.exitFullscreen) document.exitFullscreen();
        else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
        if (screen.orientation && screen.orientation.unlock) screen.orientation.unlock();
        if (ico) ico.className = 'fa-solid fa-expand text-xs';
    } else {
        _entrarLandscapeGravacao();
    }
}

function fecharModalAssistirGravacao() {
    const modal = document.getElementById('modal-assistir-gravacao');
    const iframe = document.getElementById('player-grav-iframe');
    const video = document.getElementById('player-grav-video');

    if (iframe) iframe.src = '';
    if (video) {
        video.pause();
        video.removeAttribute('src');
    }
    if (modal) modal.style.display = 'none';

    // Sair de fullscreen e restaurar orientação portrait ao fechar
    try {
        if (document.fullscreenElement || document.webkitFullscreenElement) {
            if (document.exitFullscreen) document.exitFullscreen();
            else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
        }
        if (screen.orientation && screen.orientation.unlock) screen.orientation.unlock();
    } catch (e) { /* Silencia erros de orientação em desktop */ }
}

function abrirModalAdicionarGravacao() {
    const modal = document.getElementById('modal-form-gravacao');
    const form = document.getElementById('form-cadastrar-gravacao');
    const tit = document.getElementById('titulo-modal-form-gravacao');
    const boxMural = document.getElementById('box-check-compartilhar-mural');

    if (!modal) return;
    if (form) form.reset();

    document.getElementById('form-grav-id').value = '';
    document.getElementById('form-grav-data').value = new Date().toISOString().split('T')[0];
    document.getElementById('form-grav-visivel').checked = true;
    if (boxMural) boxMural.style.display = 'block';

    if (tit) tit.textContent = 'Adicionar Gravação de Aula';
    document.getElementById('txt-submit-form-grav').textContent = 'Salvar Gravação';

    modal.style.display = 'flex';
}

function abrirModalEditarGravacao(grav) {
    const modal = document.getElementById('modal-form-gravacao');
    const tit = document.getElementById('titulo-modal-form-gravacao');
    const boxMural = document.getElementById('box-check-compartilhar-mural');

    if (!modal) return;

    document.getElementById('form-grav-id').value = grav.id || '';
    document.getElementById('form-grav-titulo').value = grav.titulo || '';
    document.getElementById('form-grav-data').value = grav.data_aula || '';
    document.getElementById('form-grav-duracao').value = grav.duracao_minutos || '';
    document.getElementById('form-grav-confweb').value = grav.url_conferenciaweb || '';
    document.getElementById('form-grav-download').value = grav.url_download || '';
    document.getElementById('form-grav-descricao').value = grav.descricao || '';
    document.getElementById('form-grav-visivel').checked = (grav.visivel_alunos != 0);

    if (boxMural) boxMural.style.display = 'none';

    if (tit) tit.textContent = 'Editar Gravação de Aula';
    document.getElementById('txt-submit-form-grav').textContent = 'Salvar Alterações';

    modal.style.display = 'flex';
}

function fecharModalFormGravacao() {
    const modal = document.getElementById('modal-form-gravacao');
    if (modal) modal.style.display = 'none';
}

function abrirModalAjudaGravacoes() {
    const modal = document.getElementById('modal-ajuda-gravacao');
    if (modal) modal.style.display = 'flex';
}

function fecharModalAjudaGravacoes() {
    const modal = document.getElementById('modal-ajuda-gravacao');
    if (modal) modal.style.display = 'none';
}

/**
 * Salva a gravação via AJAX.
 */
async function salvarGravacaoSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('btn-submit-form-grav');
    const txt = document.getElementById('txt-submit-form-grav');

    const formData = new FormData(form);

    btn.disabled = true;
    txt.textContent = 'Salvando...';

    try {
        const resp = await fetch(BASE_URL + '/salvar_gravacao.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();

        if (data.sucesso) {
            fecharModalFormGravacao();
            mostrarToastSucesso(data.mensagem || 'Gravação salva com sucesso!');
            setTimeout(() => {
                window.location.href = BASE_URL + '/turma.php?id=' + TURMA_ID + '&aba=gravacoes';
            }, 800);
        } else {
            alert(data.erro || 'Não foi possível salvar a gravação.');
        }
    } catch (err) {
        alert('Erro de conexão ao salvar a gravação.');
    } finally {
        btn.disabled = false;
        txt.textContent = 'Salvar Gravação';
    }
}

/**
 * Alterna visibilidade da gravação para os alunos.
 */
async function alternarVisibilidadeGravacao(gravacaoId, turmaId) {
    try {
        const formData = new FormData();
        formData.append('gravacao_id', gravacaoId);
        formData.append('turma_id', turmaId);

        const resp = await fetch(BASE_URL + '/alternar_visibilidade_gravacao.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();

        if (data.sucesso) {
            mostrarToastSucesso(data.mensagem);
            setTimeout(() => {
                window.location.href = BASE_URL + '/turma.php?id=' + turmaId + '&aba=gravacoes';
            }, 600);
        } else {
            alert(data.erro || 'Erro ao alterar visibilidade.');
        }
    } catch (err) {
        alert('Erro de conexão ao alterar visibilidade.');
    }
}

/**
 * Publica aviso da gravação no Mural da Turma.
 */
async function compartilharGravacaoMural(gravacaoId, turmaId) {
    const confirmou = await window.confirmarAcao({
        titulo: 'Publicar no Mural?',
        mensagem: 'Deseja criar um aviso no Mural da turma avisando aos alunos sobre esta aula gravada?',
        tipo: 'info',
        textoConfirmar: 'Publicar no Mural'
    });

    if (!confirmou) return;

    try {
        const formData = new FormData();
        formData.append('gravacao_id', gravacaoId);
        formData.append('turma_id', turmaId);

        const resp = await fetch(BASE_URL + '/compartilhar_gravacao_mural.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();

        if (data.sucesso) {
            mostrarToastSucesso(data.mensagem);
            setTimeout(() => {
                window.location.href = BASE_URL + '/turma.php?id=' + turmaId + '&aba=gravacoes';
            }, 800);
        } else {
            alert(data.erro || 'Erro ao compartilhar no mural.');
        }
    } catch (err) {
        alert('Erro de conexão ao publicar no mural.');
    }
}

/**
 * Exclui a gravação.
 */
async function excluirGravacao(gravacaoId, turmaId) {
    const confirmou = await window.confirmarAcao({
        titulo: 'Excluir Gravação?',
        mensagem: 'Deseja realmente remover esta aula gravada do SulaClass? O registro e os links associados serão excluídos.',
        tipo: 'perigo',
        textoConfirmar: 'Excluir Gravação'
    });

    if (!confirmou) return;

    try {
        const formData = new FormData();
        formData.append('gravacao_id', gravacaoId);
        formData.append('turma_id', turmaId);

        const resp = await fetch(BASE_URL + '/excluir_gravacao.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();

        if (data.sucesso) {
            mostrarToastSucesso(data.mensagem);
            setTimeout(() => {
                window.location.href = BASE_URL + '/turma.php?id=' + turmaId + '&aba=gravacoes';
            }, 600);
        } else {
            alert(data.erro || 'Erro ao excluir gravação.');
        }
    } catch (err) {
        alert('Erro de conexão ao excluir gravação.');
    }
}

/**
 * Sincroniza gravações com a RNP.
 */
async function sincronizarGravacoesRnp(turmaId) {
    const icone = document.getElementById('icone-sinc-rnp');
    const btn = document.getElementById('btn-sinc-gravacoes-rnp');

    if (icone) icone.classList.add('fa-spin');
    if (btn) btn.disabled = true;

    try {
        const formData = new FormData();
        formData.append('turma_id', turmaId);

        const resp = await fetch(BASE_URL + '/sincronizar_gravacoes_rnp.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();

        if (icone) icone.classList.remove('fa-spin');
        if (btn) btn.disabled = false;

        if (data.sucesso) {
            mostrarToastSucesso(data.mensagem || 'Sincronização RNP concluída!');
            if (data.novas_encontradas > 0) {
                setTimeout(() => {
                    window.location.href = BASE_URL + '/turma.php?id=' + turmaId + '&aba=gravacoes';
                }, 900);
            }
        } else {
            alert(data.mensagem || 'Nenhuma gravação nova encontrada no momento.');
        }
    } catch (err) {
        if (icone) icone.classList.remove('fa-spin');
        if (btn) btn.disabled = false;
        alert('A consulta de gravações da RNP foi disparada. Se alguma aula foi gravada recentemente, ela será processada.');
    }
}

// Checar se há aba solicitada via URL
function inicializarAbaPorUrl() {
    const params = new URLSearchParams(window.location.search);
    const abaParam = params.get('aba') || 'mural';
    if (['mural', 'atividades', 'pessoas', 'notas', 'gravacoes'].includes(abaParam)) {
        if (typeof mudarAba === 'function') {
            mudarAba(abaParam);
        }
    }

    // Rolar até post ou atividade se houver hash na URL
    if (window.location.hash) {
        const targetElem = document.querySelector(window.location.hash);
        if (targetElem) {
            setTimeout(() => {
                targetElem.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetElem.classList.add('ring-2', 'ring-[#26247B]', 'ring-offset-2');
                setTimeout(() => targetElem.classList.remove('ring-2', 'ring-[#26247B]', 'ring-offset-2'), 2500);
            }, 400);
        }
    }
}
// Sincronizar alunos de turma vinculada ao SIGAA
async function sincronizarAlunosSigaaTurma() {
    const btn = document.getElementById('btn-sync-alunos-sigaa');
    const icone = document.getElementById('icone-sync-alunos-sigaa');
    const texto = document.getElementById('texto-sync-alunos-sigaa');
    if (!btn) return;

    btn.setAttribute('disabled', 'disabled');
    if (icone) icone.classList.add('fa-spin');
    if (texto) texto.innerText = 'Sincronizando...';

    try {
        const resp = await fetch(`<?= BASE_URL ?>/sigaa_api.php?acao=sincronizar_turma_alunos&turma_id=<?= (int)$turma['id'] ?>&_t=${Date.now()}`);
        const data = await resp.json();

        if (icone) icone.classList.remove('fa-spin');
        btn.removeAttribute('disabled');
        if (texto) texto.innerText = 'Sincronizar Alunos';

        if (data.sucesso) {
            mostrarToastSucesso(data.mensagem || 'Alunos sincronizados com sucesso!');
            setTimeout(() => {
                window.location.reload();
            }, 1200);
        } else {
            alert(data.mensagem || 'Falha ao sincronizar alunos.');
        }
    } catch (e) {
        if (icone) icone.classList.remove('fa-spin');
        btn.removeAttribute('disabled');
        if (texto) texto.innerText = 'Sincronizar Alunos';
        alert('Erro de conexão ao sincronizar alunos.');
    }
}

document.addEventListener('DOMContentLoaded', inicializarAbaPorUrl);
document.addEventListener('app:navigated', inicializarAbaPorUrl);
inicializarAbaPorUrl();
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
