<?php
$usuarioAtual = $_SESSION['usuario'] ?? null;
if (empty($usuarioAtual) || $usuarioAtual['tipo'] !== 'ADMIN') {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso restrito ao administrador do sistema.'));
    exit;
}

$tituloPagina = "Gestão de Docentes e Administradores - SulaClass";
$permitirNovosExternos = $permitirNovosExternos ?? Docente::isPermitidoNovosExternos();
$permitirTodosCriarTurmas = $permitirTodosCriarTurmas ?? Docente::isPermitidoTodosCriarTurmas();
require VIEWS_PATH . '/layout/header.php';
?>

<div class="max-w-[1240px] mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Topo da Página -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="<?= BASE_URL ?>/index.php" class="text-xs text-gray-500 hover:text-emerald-800 transition-colors font-google">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Minhas turmas
                </a>
            </div>
            <h1 class="text-2xl font-medium text-gray-900 font-google flex items-center gap-2.5">
                <span>Gestão de Usuários e Permissões</span>
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 max-w-2xl font-google">
                Gerencie alunos, docentes e administradores com e-mail institucional (@uemasul.edu.br). Todos os usuários autorizados acessam com suas contas institucionais, com permissões diferenciadas para discentes, docentes e gestores.
            </p>
        </div>

        <!-- Ações do Topo -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL ?>/configuracoes_email.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-medium text-gray-700 transition-colors shadow-2xs font-google" title="Configurar envio de e-mails institucionais (SMTP)">
                <i class="fa-solid fa-envelope-open-text text-gray-500 text-xs"></i>
                <span>Configurar E-mail</span>
            </a>

            <a href="<?= BASE_URL ?>/baixar_modelo_csv.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-medium text-gray-700 transition-colors shadow-2xs font-google" title="Baixar planilha de exemplo para importação em lote">
                <i class="fa-solid fa-file-csv text-gray-500 text-xs"></i>
                <span>Modelo CSV</span>
            </a>

            <button type="button" onclick="abrirModalIndividual('ALUNO')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-medium text-gray-700 transition-colors shadow-2xs font-google">
                <i class="fa-solid fa-graduation-cap text-[#26247B] text-xs"></i>
                <span>+ Adicionar Aluno</span>
            </button>

            <button type="button" onclick="abrirModalIndividual('PROFESSOR')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-medium text-gray-700 transition-colors shadow-2xs font-google">
                <i class="fa-solid fa-chalkboard-user text-[#008245] text-xs"></i>
                <span>+ Adicionar Docente</span>
            </button>

            <button type="button" onclick="abrirModalIndividual('ADMIN')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-medium text-gray-700 transition-colors shadow-2xs font-google">
                <i class="fa-solid fa-shield-halved text-[#D97706] text-xs"></i>
                <span>+ Adicionar Admin</span>
            </button>

            <button type="button" onclick="abrirModalCsv()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#008245] hover:bg-[#006837] text-white text-xs font-medium shadow-xs transition-colors font-google">
                <i class="fa-solid fa-file-arrow-up text-xs"></i>
                <span>Importar CSV</span>
            </button>

            <?php if (!empty($totalExternos) && $totalExternos > 0): ?>
                <button type="button" onclick="abrirModalRemoverExternos()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-xs font-semibold text-amber-900 transition-colors shadow-2xs font-google" title="Remover em lote todos os usuários com e-mail fora de @uemasul.edu.br">
                    <i class="fa-solid fa-user-xmark text-amber-700 text-xs"></i>
                    <span>Remover Externos (<?= $totalExternos ?>)</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mensagens de Alerta -->
    <?php if (!empty($_GET['sucesso'])): ?>
        <div data-alerta-banner class="mt-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-base text-emerald-600"></i>
                <span><?= htmlspecialchars($_GET['sucesso']) ?></span>
            </div>
            <button type="button" onclick="fecharAlertaBanner(this)" class="text-emerald-700 hover:text-emerald-900 p-1" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['erro'])): ?>
        <div data-alerta-banner class="mt-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-base text-red-600"></i>
                <span><?= htmlspecialchars($_GET['erro']) ?></span>
            </div>
            <button type="button" onclick="fecharAlertaBanner(this)" class="text-red-700 hover:text-red-900 p-1" title="Fechar"><i class="fa-solid fa-xmark"></i></button>
        </div>
    <?php endif; ?>

    <!-- Barra Compacta e Discreta de Políticas de Acesso -->
    <div class="mt-4 p-2.5 sm:px-4 bg-white rounded-xl border border-gray-200 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs font-google">
        <div class="flex items-center gap-2 text-gray-700">
            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
            <span class="font-semibold text-gray-800 text-xs">Políticas de Acesso</span>
        </div>

        <div class="flex flex-wrap items-center gap-3 sm:gap-6 divide-y sm:divide-y-0 sm:divide-x divide-gray-100">
            
            <!-- Trava 1: Contas Externas -->
            <div class="flex items-center gap-2" title="<?= !empty($permitirNovosExternos) ? 'Aberto: Qualquer conta Google externa pode entrar e será registrada como Aluno.' : 'Restrito: Apenas e-mails @uemasul.edu.br ou externos previamente autorizados/cadastrados podem acessar.' ?>">
                <span class="text-gray-500 text-[11px]">Login externo:</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($permitirNovosExternos) ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' ?>">
                    <i class="fa-solid <?= !empty($permitirNovosExternos) ? 'fa-lock-open text-[9px]' : 'fa-lock text-[9px]' ?>"></i>
                    <?= !empty($permitirNovosExternos) ? 'Aberto (Gmail)' : 'Restrito' ?>
                </span>
                <form action="<?= BASE_URL ?>/alternar_trava_externos.php" method="POST" class="inline m-0" onsubmit="return confirm('<?= !empty($permitirNovosExternos) ? 'ATENÇÃO: Deseja BLOQUEAR novos acessos externos? Apenas quem já tiver cadastro no sistema ou e-mail @uemasul.edu.br poderá entrar.' : 'ATENÇÃO: Deseja LIBERAR o acesso externo? Qualquer pessoa com qualquer conta Google poderá acessar o sistema como Aluno.' ?>');">
                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors cursor-pointer <?= !empty($permitirNovosExternos) ? 'border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900' : 'border-gray-300 bg-white hover:bg-gray-50 text-gray-700' ?>">
                        <?= !empty($permitirNovosExternos) ? 'Bloquear' : 'Liberar' ?>
                    </button>
                </form>
            </div>

            <!-- Trava 2: Permissão de Criação de Turmas -->
            <div class="flex items-center gap-2 pt-2 sm:pt-0 sm:pl-6" title="<?= !empty($permitirTodosCriarTurmas) ? 'Liberado para todos: Alunos, docentes e gestores têm permissão para criar turmas.' : 'Restrito aos docentes: Apenas professores e administradores podem criar novas turmas e salas.' ?>">
                <span class="text-gray-500 text-[11px]">Criação de turmas:</span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($permitirTodosCriarTurmas) ? 'bg-indigo-100 text-indigo-800 border border-indigo-300' : 'bg-gray-100 text-gray-700 border border-gray-200' ?>">
                    <i class="fa-solid <?= !empty($permitirTodosCriarTurmas) ? 'fa-users text-[9px]' : 'fa-chalkboard-user text-[9px]' ?>"></i>
                    <?= !empty($permitirTodosCriarTurmas) ? 'Todos criam' : 'Só Docentes' ?>
                </span>
                <form action="<?= BASE_URL ?>/alternar_trava_turmas.php" method="POST" class="inline m-0" onsubmit="return confirm('<?= !empty($permitirTodosCriarTurmas) ? 'Deseja RESTRINGIR a criação de turmas apenas para Professores e Administradores?' : 'Deseja LIBERAR a criação de turmas para TODOS os usuários (incluindo alunos)?' ?>');">
                    <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors cursor-pointer <?= !empty($permitirTodosCriarTurmas) ? 'border-indigo-300 bg-indigo-50 hover:bg-indigo-100 text-indigo-900' : 'border-gray-300 bg-white hover:bg-gray-50 text-gray-700' ?>">
                        <?= !empty($permitirTodosCriarTurmas) ? 'Restringir' : 'Liberar p/ Todos' ?>
                    </button>
                </form>
            </div>

        </div>
    </div>

    <!-- Chips / Resumo de Indicadores -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 sm:gap-4 my-6">
        
        <!-- Administradores Gerais -->
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-700 flex items-center justify-center text-lg shadow-inner flex-shrink-0">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-google">Administradores</p>
                <p class="text-xl font-bold text-gray-900 font-google"><?= $totalAdmins ?></p>
            </div>
        </div>

        <!-- Total de Docentes -->
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg shadow-inner flex-shrink-0">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-google">Docentes</p>
                <p class="text-xl font-bold text-gray-900 font-google"><?= $totalDocentes ?></p>
            </div>
        </div>

        <!-- Alunos e Outros Setores -->
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-700 flex items-center justify-center text-lg shadow-inner flex-shrink-0">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-google">Alunos</p>
                <p class="text-xl font-bold text-gray-900 font-google"><?= $totalAlunos ?></p>
            </div>
        </div>

        <!-- Externos / Temporários (fora de @uemasul.edu.br) -->
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-lg shadow-inner flex-shrink-0">
                <i class="fa-solid fa-globe"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-google">Externos / Temporários</p>
                <p class="text-xl font-bold text-gray-900 font-google"><?= $totalExternos ?></p>
            </div>
        </div>

        <!-- Contas Ativas -->
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-[#008245] flex items-center justify-center text-lg shadow-inner flex-shrink-0">
                <i class="fa-solid fa-user-check"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 font-google">Contas Ativas</p>
                <p class="text-xl font-bold text-gray-900 font-google"><?= $totalAtivosGoogle ?> <span class="text-xs font-normal text-gray-400">/ <?= $totalGeral ?></span></p>
            </div>
        </div>
    </div>

    <!-- Barra de Pesquisa, Abas e Tabela -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        
        <div class="p-4 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <!-- Abas de Filtro de Vínculo / Papel (Ocupa de lado a lado no celular e telas médias como Z Fold 6) -->
            <div class="w-full lg:w-auto overflow-x-auto no-scrollbar">
                <div class="flex items-center gap-1 sm:gap-1.5 p-1 bg-gray-100/80 rounded-xl text-xs font-google w-full min-w-full lg:w-auto lg:min-w-0">
                    <button type="button" onclick="setFiltroTipo('todos')" id="tab-todos" class="tab-tipo flex-1 lg:flex-initial px-2.5 sm:px-3 py-1.5 rounded-lg font-medium bg-white text-gray-900 shadow-xs transition-colors whitespace-nowrap text-center">
                        Todos (<?= $totalGeral ?>)
                    </button>
                    <button type="button" onclick="setFiltroTipo('professor')" id="tab-professor" class="tab-tipo flex-1 lg:flex-initial px-2.5 sm:px-3 py-1.5 rounded-lg font-medium text-gray-600 hover:text-gray-900 transition-colors whitespace-nowrap text-center">
                        <i class="fa-solid fa-chalkboard-user text-emerald-600 mr-1 text-[11px]"></i> Docentes (<?= $totalDocentes ?>)
                    </button>
                    <button type="button" onclick="setFiltroTipo('aluno')" id="tab-aluno" class="tab-tipo flex-1 lg:flex-initial px-2.5 sm:px-3 py-1.5 rounded-lg font-medium text-gray-600 hover:text-gray-900 transition-colors whitespace-nowrap text-center">
                        <i class="fa-solid fa-graduation-cap text-blue-600 mr-1 text-[11px]"></i> Alunos (<?= $totalAlunos ?>)
                    </button>
                    <button type="button" onclick="setFiltroTipo('externo')" id="tab-externo" class="tab-tipo flex-1 lg:flex-initial px-2.5 sm:px-3 py-1.5 rounded-lg font-medium text-gray-600 hover:text-gray-900 transition-colors whitespace-nowrap text-center">
                        <i class="fa-solid fa-globe text-amber-600 mr-1 text-[11px]"></i> Externos (<?= $totalExternos ?>)
                    </button>
                    <button type="button" onclick="setFiltroTipo('admin')" id="tab-admin" class="tab-tipo flex-1 lg:flex-initial px-2.5 sm:px-3 py-1.5 rounded-lg font-medium text-gray-600 hover:text-gray-900 transition-colors whitespace-nowrap text-center">
                        <i class="fa-solid fa-shield-halved text-purple-600 mr-1 text-[11px]"></i> Admins (<?= $totalAdmins ?>)
                    </button>
                </div>
            </div>

            <!-- Busca por texto com aproximação inteligente e botão limpar -->
            <div class="flex items-center gap-3 w-full lg:w-auto">
                <div class="relative w-full md:w-80">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text" id="filtro-docentes" placeholder="Pesquisar por nome, e-mail, setor, CPF..." 
                        class="w-full pl-9 pr-8 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none font-google"
                        oninput="filtrarTabela(); toggleBtnLimparBusca();">
                    <button type="button" id="btn-limpar-busca" onclick="limparFiltroBusca();" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 hidden text-xs p-1 cursor-pointer" title="Limpar pesquisa">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </button>
                </div>
                <div class="text-xs text-gray-400 font-google whitespace-nowrap hidden sm:block">
                    <span id="contador-linhas"><?= count($docentes) ?></span> registros
                </div>
            </div>
        </div>

        <?php if (empty($docentes)): ?>
            <div class="text-center py-16 px-4">
                <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center mx-auto mb-4 text-2xl">
                    <i class="fa-solid fa-users"></i>
                </div>
                <h3 class="text-base font-medium text-gray-800 font-google mb-1">Nenhum registro encontrado</h3>
                <p class="text-xs text-gray-500 max-w-sm mx-auto mb-5">
                    Adicione docentes ou administradores para liberar permissões no SulaClass.
                </p>
                <div class="flex items-center justify-center gap-3">
                    <button onclick="abrirModalIndividual('PROFESSOR')" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm">
                        + Adicionar Docente
                    </button>
                    <button onclick="abrirModalIndividual('ADMIN')" class="px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white text-xs font-medium rounded-lg font-google shadow-sm">
                        + Adicionar Administrador
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto" id="container-tabela-docentes">
                <table class="w-full text-left text-xs" id="tabela-docentes">
                    <thead class="bg-gray-50/75 text-gray-500 font-medium border-b border-gray-200 text-[11px] font-google">
                        <tr>
                            <th class="py-3 px-4">Usuário</th>
                            <th class="py-3 px-4">E-mail Institucional</th>
                            <th class="py-3 px-4">Papel / Função</th>
                            <th class="py-3 px-4">CPF & Matrícula</th>
                            <th class="py-3 px-4">Setor / Lotação</th>
                            <th class="py-3 px-4">Status de Acesso</th>
                            <th class="py-3 px-4 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($docentes as $d): 
                            $ehSuperAdmin = in_array(strtolower($d['email']), ['noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br']);
                            $ehProprioUsuario = (!empty($usuarioAtual['email']) && strtolower($usuarioAtual['email']) === strtolower($d['email']));
                            $tipoUsuario = strtoupper($d['tipo'] ?? 'ALUNO');
                            $temAcesso = !empty($d['usuario_google_id']) || !empty($d['usuario_id']);
                            $emailLower = strtolower(trim($d['email']));
                            $ehExterno = !str_ends_with($emailLower, '@uemasul.edu.br');
                            $corAvatar = ($tipoUsuario === 'ADMIN') ? '6D28D9' : (($tipoUsuario === 'PROFESSOR') ? '047857' : ($ehExterno ? 'D97706' : '1D4ED8'));
                            $avatar = $d['usuario_avatar'] ?? ('https://ui-avatars.com/api/?name=' . urlencode($d['nome']) . '&background=' . $corAvatar . '&color=fff');
                            $cpfFormatado = Docente::formatarCpf($d['cpf'] ?? null);
                            $buscaTexto = mb_strtolower($d['nome'] . ' ' . $d['email'] . ' ' . ($d['matricula'] ?? '') . ' ' . ($d['cpf'] ?? '') . ' ' . ($d['departamento'] ?? '') . ' ' . $tipoUsuario . ' ' . ($ehExterno ? 'externo temporario' : 'institucional'), 'UTF-8');
                        ?>
                            <tr class="hover:bg-gray-50/60 transition-colors item-docente" 
                                data-busca="<?= htmlspecialchars($buscaTexto) ?>"
                                data-nome="<?= htmlspecialchars(mb_strtolower($d['nome'], 'UTF-8')) ?>"
                                data-email="<?= htmlspecialchars($emailLower) ?>"
                                data-tipo="<?= strtolower($tipoUsuario) ?>" 
                                data-externo="<?= $ehExterno ? '1' : '0' ?>">
                                <!-- Nome e Avatar -->
                                <td class="py-3 px-4 font-medium text-gray-900 flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($avatar) ?>" 
                                         referrerpolicy="no-referrer"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($d['nome']) ?>&background=<?= $corAvatar ?>&color=fff';"
                                         class="w-8 h-8 rounded-full object-cover border <?= ($tipoUsuario === 'ADMIN') ? 'border-purple-300 ring-2 ring-purple-100' : (($tipoUsuario === 'PROFESSOR') ? 'border-emerald-300' : ($ehExterno ? 'border-amber-300' : 'border-blue-200')) ?>">
                                    <div>
                                        <div class="font-google font-medium text-gray-900 text-xs flex items-center gap-1.5 flex-wrap">
                                            <span><?= htmlspecialchars($d['nome']) ?></span>
                                            <?php if ($ehProprioUsuario): ?>
                                                <span class="text-[9px] font-semibold bg-gray-100 text-gray-600 px-1.5 py-0.2 rounded font-mono">Você</span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[10px] text-gray-400 font-normal">
                                            <?= !empty($d['created_at']) ? ('Cadastrado em ' . date('d/m/Y', strtotime($d['created_at']))) : 'Cadastrado no sistema' ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- E-mail -->
                                <td class="py-3 px-4 font-mono text-gray-700 text-xs">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <i class="fa-regular fa-envelope text-gray-400 text-xs"></i>
                                        <span><?= htmlspecialchars($d['email']) ?></span>
                                        <?php if ($ehExterno): ?>
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-300 uppercase tracking-wider font-google" title="Conta externa fora do domínio @uemasul.edu.br (Temporária)">
                                                <i class="fa-solid fa-globe text-[8px]"></i> Externo
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Papel / Função -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <?php if ($ehSuperAdmin): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-900 border border-amber-300 font-google shadow-xs" title="Conta Institucional Padrão de Produção">
                                            <i class="fa-solid fa-crown text-amber-600 text-xs"></i>
                                            <span>Admin Padrão (Produção)</span>
                                        </span>
                                    <?php elseif ($tipoUsuario === 'ADMIN'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-900 border border-purple-200 font-google">
                                            <i class="fa-solid fa-shield-halved text-purple-600 text-xs"></i>
                                            <span>Administrador</span>
                                        </span>
                                    <?php elseif ($tipoUsuario === 'PROFESSOR'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 font-google">
                                            <i class="fa-solid fa-chalkboard-user text-emerald-600 text-xs"></i>
                                            <span>Docente</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-medium bg-blue-50 text-blue-800 border border-blue-200 font-google">
                                            <i class="fa-solid fa-graduation-cap text-blue-600 text-xs"></i>
                                            <span>Aluno / Usuário</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- CPF / Matrícula -->
                                <td class="py-3 px-4 text-gray-700 text-xs">
                                    <?php if (!empty($d['cpf'])): ?>
                                        <div class="font-mono font-medium"><?= htmlspecialchars($cpfFormatado) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($d['matricula'])): ?>
                                        <span class="text-[10px] text-gray-400 font-mono">Matrícula: <?= htmlspecialchars($d['matricula']) ?></span>
                                    <?php elseif (empty($d['cpf'])): ?>
                                        <span class="text-gray-400">---</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Centro -->
                                <td class="py-3 px-4 text-gray-600 text-xs">
                                    <?= htmlspecialchars($d['departamento'] ?: ($tipoUsuario === 'ADMIN' ? 'Administração Geral' : ($tipoUsuario === 'PROFESSOR' ? 'Centro Acadêmico / Docente' : 'Discente / UEMASUL'))) ?>
                                </td>

                                <!-- Status de Acesso -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <?php if ($temAcesso): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-800 border border-emerald-200 font-google">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            <span>Acesso Ativo</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-medium bg-gray-100 text-gray-600 font-google" title="Irá acessar automaticamente no 1º login institucional com este e-mail">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                            <span>Aguardando 1º acesso</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Ações -->
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">

                                        <!-- Alternar Papel -->
                                        <?php if ($ehSuperAdmin): ?>
                                            <span class="px-2 py-1 rounded-lg bg-gray-100 text-gray-400 text-[10px] font-medium inline-flex items-center gap-1" title="Conta Admin Padrão (Protegida)">
                                                <i class="fa-solid fa-lock text-[9px]"></i> Fixa
                                            </span>
                                        <?php elseif (!$ehProprioUsuario): ?>
                                            <?php if ($tipoUsuario === 'ALUNO'): ?>
                                                <!-- Promover Aluno a Docente -->
                                                <form action="<?= BASE_URL ?>/alternar_papel_docente.php" method="POST" class="inline m-0" onsubmit="return confirm('Deseja promover <?= addslashes($d['nome']) ?> a Docente? Ele poderá criar e gerenciar turmas.');">
                                                    <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                    <input type="hidden" name="novo_tipo" value="PROFESSOR">
                                                    <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 transition-colors" title="Promover a Docente (pode criar turmas)">
                                                        <i class="fa-solid fa-chalkboard-user text-xs"></i>
                                                    </button>
                                                </form>
                                                <!-- Promover Aluno a Admin -->
                                                <form action="<?= BASE_URL ?>/alternar_papel_docente.php" method="POST" class="inline m-0" onsubmit="return confirm('Deseja promover <?= addslashes($d['nome']) ?> a Administrador Geral?');">
                                                    <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                    <input type="hidden" name="novo_tipo" value="ADMIN">
                                                    <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-purple-600 hover:bg-purple-50 transition-colors" title="Promover a Administrador Geral">
                                                        <i class="fa-solid fa-shield-halved text-xs"></i>
                                                    </button>
                                                </form>
                                            <?php elseif ($tipoUsuario === 'PROFESSOR'): ?>
                                                <!-- Mudar Docente para Aluno -->
                                                <form action="<?= BASE_URL ?>/alternar_papel_docente.php" method="POST" class="inline m-0" onsubmit="return confirm('Deseja alterar <?= addslashes($d['nome']) ?> para Aluno? Ele não poderá mais criar novas turmas.');">
                                                    <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                    <input type="hidden" name="novo_tipo" value="ALUNO">
                                                    <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-blue-700 hover:bg-blue-50 transition-colors" title="Definir como Aluno (não cria turmas)">
                                                        <i class="fa-solid fa-graduation-cap text-xs"></i>
                                                    </button>
                                                </form>
                                                <!-- Promover Docente a Admin -->
                                                <form action="<?= BASE_URL ?>/alternar_papel_docente.php" method="POST" class="inline m-0" onsubmit="return confirm('Deseja promover <?= addslashes($d['nome']) ?> a Administrador Geral?');">
                                                    <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                    <input type="hidden" name="novo_tipo" value="ADMIN">
                                                    <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-purple-600 hover:bg-purple-50 transition-colors" title="Promover a Administrador Geral">
                                                        <i class="fa-solid fa-shield-halved text-xs"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <!-- Rebaixar Admin para Docente -->
                                                <form action="<?= BASE_URL ?>/alternar_papel_docente.php" method="POST" class="inline m-0" onsubmit="return confirm('Deseja remover privilégios de Admin de <?= addslashes($d['nome']) ?> e alterá-lo para Docente? Ele poderá criar e gerenciar turmas.');">
                                                    <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                    <input type="hidden" name="novo_tipo" value="PROFESSOR">
                                                    <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 transition-colors" title="Rebaixar para Docente (pode criar turmas)">
                                                        <i class="fa-solid fa-chalkboard-user text-xs"></i>
                                                    </button>
                                                </form>
                                                <!-- Rebaixar Admin para Aluno -->
                                                <form action="<?= BASE_URL ?>/alternar_papel_docente.php" method="POST" class="inline m-0" onsubmit="return confirm('Deseja remover privilégios de Admin de <?= addslashes($d['nome']) ?> e alterá-lo para Aluno? Ele não poderá mais criar turmas.');">
                                                    <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                    <input type="hidden" name="novo_tipo" value="ALUNO">
                                                    <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-blue-700 hover:bg-blue-50 transition-colors" title="Rebaixar para Aluno (não cria turmas)">
                                                        <i class="fa-solid fa-graduation-cap text-xs"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <!-- Editar Dados -->
                                        <button type="button" onclick="abrirModalEditarDocente(<?= htmlspecialchars(json_encode([
                                            'id' => (int)($d['docente_id'] ?? $d['id'] ?? 0),
                                            'usuario_id' => (int)($d['usuario_id'] ?? 0),
                                            'nome' => $d['nome'],
                                            'email' => $d['email'],
                                            'cpf' => $d['cpf'] ?? '',
                                            'matricula' => $d['matricula'] ?? '',
                                            'departamento' => $d['departamento'] ?? '',
                                            'tipo' => $tipoUsuario,
                                            'is_super_admin' => $ehSuperAdmin
                                        ])) ?>)" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-emerald-700 hover:bg-emerald-50 transition-colors" title="Editar dados">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </button>

                                        <!-- Excluir Usuário -->
                                        <?php if (!$ehSuperAdmin && !$ehProprioUsuario): ?>
                                            <form action="<?= BASE_URL ?>/remover_docente.php" method="POST" onsubmit="return confirm('ATENÇÃO: Deseja realmente excluir <?= addslashes($d['nome']) ?> do sistema? Suas turmas e vínculos serão desvinculados com segurança.');" class="inline m-0">
                                                <input type="hidden" name="docente_id" value="<?= (int)($d['docente_id'] ?? $d['id'] ?? 0) ?>">
                                                <input type="hidden" name="usuario_id" value="<?= (int)($d['usuario_id'] ?? 0) ?>">
                                                <input type="hidden" name="email" value="<?= htmlspecialchars($d['email']) ?>">
                                                <button type="submit" class="w-7 h-7 rounded-lg inline-flex items-center justify-center text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Excluir usuário do sistema">
                                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Estado Vazio para Busca sem Resultados -->
            <div id="busca-sem-resultados" class="text-center py-12 px-4 hidden">
                <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3 text-lg">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h4 class="text-sm font-semibold text-gray-800 font-google mb-1">Nenhum usuário encontrado</h4>
                <p class="text-xs text-gray-500 max-w-sm mx-auto mb-4 font-google" id="busca-sem-resultados-texto">
                    Não encontramos usuários correspondentes aos critérios da sua busca.
                </p>
                <button type="button" onclick="limparFiltroBusca()" class="px-3.5 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-medium text-gray-700 transition-colors shadow-2xs font-google">
                    <i class="fa-solid fa-xmark mr-1 text-gray-400"></i> Limpar pesquisa
                </button>
            </div>

            <!-- Barra de Rodapé: Paginação e Controle de Visualização -->
            <div id="barra-paginacao-docentes" class="p-3.5 sm:p-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gray-50/60 font-google">
                <!-- Seletor de Itens por Tela e Resumo -->
                <div class="flex items-center gap-3 text-xs text-gray-600 flex-wrap">
                    <div class="flex items-center gap-1.5">
                        <label for="select-itens-por-pagina" class="text-[11px] text-gray-500">Exibir:</label>
                        <select id="select-itens-por-pagina" onchange="alterarItensPorPagina(this.value)" class="px-2 py-1 text-xs rounded-lg border border-gray-300 bg-white focus:ring-1 focus:ring-emerald-700 outline-none font-medium cursor-pointer">
                            <option value="10" selected>10 por tela</option>
                            <option value="25">25 por tela</option>
                            <option value="50">50 por tela</option>
                            <option value="999999">Todos</option>
                        </select>
                    </div>
                    <span class="text-gray-300 hidden sm:inline">|</span>
                    <span id="texto-resumo-paginacao" class="text-[11px] font-medium text-gray-600">Carregando usuários...</span>
                </div>

                <!-- Botões de Navegação de Página -->
                <div class="flex items-center gap-1 self-center sm:self-auto" id="container-botoes-paginacao">
                    <!-- Renderizado dinamicamente via JS -->
                </div>
            </div>
        <?php endif; ?>

    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL 1: ADICIONAR DOCENTE, ALUNO OU ADMINISTRADOR                       -->
<!-- ========================================================================= -->
<div id="modal-individual" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalIndividual()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 id="modal-individual-titulo" class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i id="modal-individual-icone" class="fa-solid fa-user-plus text-emerald-700"></i>
                <span id="modal-individual-texto">Adicionar Usuário</span>
            </h3>
            <button type="button" onclick="fecharModalIndividual()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/adicionar_docente.php" method="POST" class="space-y-4">
            
            <!-- Papel / Função -->
            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Nível de Acesso / Papel <span class="text-red-500">*</span>
                </label>
                <select name="tipo" id="add-tipo" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google font-medium" onchange="atualizarEstiloTipoModal(this.value)">
                    <option value="ALUNO">Aluno / Usuário Institucional (participa de turmas por código)</option>
                    <option value="PROFESSOR">Docente (pode criar e gerenciar turmas)</option>
                    <option value="ADMIN">Administrador Geral (Acesso Total ao SulaClass)</option>
                </select>
                <p id="help-tipo" class="text-[10px] text-gray-500 mt-1 font-google">
                    Alunos podem participar de turmas utilizando o código fornecido pelo professor.
                </p>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Nome Completo <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nome" required placeholder="Ex: Maria Clara Souza"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    E-mail Institucional (@uemasul.edu.br) <span class="text-red-500">*</span>
                </label>
                <input type="email" name="email" required placeholder="Ex: maria.souza@uemasul.edu.br"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                <p class="text-[10px] text-gray-400 mt-1">
                    E-mail institucional (@uemasul.edu.br) utilizado pelo usuário para acessar a plataforma.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        CPF (opcional)
                    </label>
                    <input type="text" name="cpf" placeholder="000.000.000-00"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Matrícula (opcional)
                    </label>
                    <input type="text" name="matricula" placeholder="Ex: 202601001"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Centro (opcional)
                </label>
                <input type="text" name="departamento" placeholder="Ex: CCET, CCHSL, CCA ou Centro de Ensino"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalIndividual()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" id="btn-submit-add" class="px-5 py-2 bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                    Salvar Usuário
                </button>
            </div>

        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 2: IMPORTAR CSV DE USUÁRIOS                                         -->
<!-- ========================================================================= -->
<div id="modal-csv" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalCsv()">
    <div class="bg-white rounded-2xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-file-arrow-up text-emerald-700"></i>
                <span>Importar Lista via CSV</span>
            </h3>
            <button type="button" onclick="fecharModalCsv()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/importar_docentes_csv.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-blue-900">
                <div class="font-bold flex items-center gap-1.5 mb-1 text-blue-800">
                    <i class="fa-solid fa-chalkboard-user"></i> Importação de Professores ou Lista Geral
                </div>
                <p class="text-[11px] text-blue-800 leading-relaxed">
                    Você pode importar tanto a <strong>planilha separada de professores (efetivos e substitutos)</strong> quanto uma lista geral de usuários institucionais.
                </p>
            </div>

            <!-- Regra de Papel -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 font-google mb-1.5">
                    Como deseja registrar os usuários deste arquivo CSV?
                </label>
                <select name="regra_papel" class="w-full px-3 py-2.5 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google font-medium text-gray-800">
                    <option value="todos_docentes" selected>⭐ Importar como DOCENTES / PROFESSORES (Efetivos e Substitutos)</option>
                    <option value="todos_alunos">Importar como ALUNOS / USUÁRIOS GERAIS (Apenas participam de turmas)</option>
                    <option value="auto">Detectar automaticamente (por Vínculo, Cargo, Centro ou Unidade)</option>
                </select>
                <p class="text-[10px] text-gray-500 mt-1.5 font-google leading-normal">
                    <i class="fa-solid fa-circle-info text-blue-600 mr-0.5"></i>
                    Para sua planilha de <strong>professores substitutos e efetivos</strong>, deixe marcada a opção de <strong>Docentes</strong>. Se algum professor já estiver cadastrado como Aluno no sistema, ele será automaticamente promovido para Docente e poderá criar turmas.
                </p>
            </div>

            <!-- Upload File -->
            <div class="border-2 border-dashed border-gray-300 rounded-xl p-5 text-center hover:border-emerald-700 transition-colors bg-gray-50/50">
                <input type="file" name="csv_docentes" id="input-csv-docentes" accept=".csv,text/csv,text/plain" required class="hidden" onchange="mostrarArquivoSelecionado(this)">
                <label for="input-csv-docentes" class="cursor-pointer block">
                    <i class="fa-solid fa-cloud-arrow-up text-3xl text-emerald-700 mb-2"></i>
                    <div class="text-xs font-medium text-gray-800 font-google">Clique para selecionar o arquivo CSV do seu computador</div>
                    <div class="text-[11px] text-gray-400 mt-1" id="nome-arquivo-selecionado">Formatos aceitos: .csv (delimitado por vírgula ou ponto-e-vírgula)</div>
                </label>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                <a href="<?= BASE_URL ?>/baixar_modelo_csv.php" class="text-xs font-medium text-emerald-800 hover:underline font-google flex items-center gap-1">
                    <i class="fa-solid fa-download text-[11px]"></i>
                    <span>Baixar Modelo CSV</span>
                </a>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="fecharModalCsv()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                        Processar e Importar
                    </button>
                </div>
            </div>

        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 3: EDITAR DADOS DO USUÁRIO                                          -->
<!-- ========================================================================= -->
<div id="modal-editar-docente" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalEditarDocente()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-medium text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-user-pen text-emerald-700"></i>
                <span>Editar Dados do Usuário</span>
            </h3>
            <button type="button" onclick="fecharModalEditarDocente()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="<?= BASE_URL ?>/editar_docente.php" method="POST" class="space-y-4">
            <input type="hidden" name="id" id="edit-docente-id" value="">

            <!-- Papel / Nível de Acesso -->
            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Papel / Nível de Acesso
                </label>
                <select name="tipo" id="edit-docente-tipo" class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none bg-white font-google font-medium">
                    <option value="ALUNO">Aluno / Usuário (apenas participa de turmas)</option>
                    <option value="PROFESSOR">Docente (pode criar e gerenciar turmas)</option>
                    <option value="ADMIN">Administrador Geral</option>
                </select>
                <p id="edit-tipo-aviso" class="text-[10px] text-amber-700 mt-1 font-google hidden">
                    <i class="fa-solid fa-lock text-[9px]"></i> A conta institucional padrão deve permanecer como Administrador.
                </p>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Nome Completo <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nome" id="edit-docente-nome" required
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    E-mail institucional (@uemasul.edu.br) <span class="text-red-500">*</span>
                </label>
                <input type="email" name="email" id="edit-docente-email" required
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        CPF (opcional)
                    </label>
                    <input type="text" name="cpf" id="edit-docente-cpf" placeholder="000.000.000-00"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                        Matrícula (opcional)
                    </label>
                    <input type="text" name="matricula" id="edit-docente-matricula" placeholder="DOC-2026"
                        class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 font-google mb-1">
                    Centro (opcional)
                </label>
                <input type="text" name="departamento" id="edit-docente-depto" placeholder="Ex: CCET - Centro de Ciências Exatas, Naturais e Tecnológicas"
                    class="w-full px-3 py-2 text-xs rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalEditarDocente()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors">
                    Salvar alterações
                </button>
            </div>
        </form>

    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 4: CONFIRMAR REMOVER USUÁRIOS EXTERNOS                              -->
<!-- ========================================================================= -->
<div id="modal-remover-externos" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 items-center justify-center p-3 sm:p-4" style="display: none;" onclick="if(event.target === this) fecharModalRemoverExternos()">
    <div class="bg-white rounded-2xl max-w-md w-full p-4 sm:p-6 shadow-2xl border border-gray-200 max-h-[92vh] overflow-y-auto" onclick="event.stopPropagation()">
        
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
            <h3 class="text-base font-bold text-gray-900 font-google flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                <span>Remover Usuários Externos</span>
            </h3>
            <button type="button" onclick="fecharModalRemoverExternos()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="space-y-3 text-xs text-gray-600 font-google mb-6">
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                <p class="font-bold mb-1 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-exclamation text-amber-700"></i>
                    <span>Atenção: Ação Irreversível</span>
                </p>
                <p class="text-[11px] leading-relaxed">
                    Esta ação removerá do sistema <strong>todas as contas com e-mails fora do domínio institucional (@uemasul.edu.br)</strong> (ex: contas Gmail, Outlook, Hotmail, etc.).
                </p>
            </div>
            <p>
                <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i>
                Contas institucionais oficiais da UEMASUL e o Administrador Geral padrão estão <strong>100% protegidos</strong> e não serão afetados.
            </p>
            <p class="text-[11px] text-gray-500">
                Os usuários externos excluídos perderão imediatamente o acesso de login ao SulaClass.
            </p>
        </div>

        <form action="<?= BASE_URL ?>/remover_externos.php" method="POST">
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="fecharModalRemoverExternos()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-lg font-google">
                    Cancelar
                </button>
                <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-lg font-google shadow-sm transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Remover Todos os Externos</span>
                </button>
            </div>
        </form>

    </div>
</div>

<script>
function abrirModalRemoverExternos() {
    const m = document.getElementById('modal-remover-externos');
    if (m) m.style.display = 'flex';
}

function fecharModalRemoverExternos() {
    const m = document.getElementById('modal-remover-externos');
    if (m) m.style.display = 'none';
}

function abrirModalIndividual(tipoPreSelecionado = 'ALUNO') {
    const sel = document.getElementById('add-tipo');
    if (sel) {
        sel.value = tipoPreSelecionado;
        atualizarEstiloTipoModal(tipoPreSelecionado);
    }
    const m = document.getElementById('modal-individual');
    if (m) m.style.display = 'flex';
}

function atualizarEstiloTipoModal(tipo) {
    const txtTitulo = document.getElementById('modal-individual-texto');
    const icoTitulo = document.getElementById('modal-individual-icone');
    const btnSubmit = document.getElementById('btn-submit-add');
    const helpTipo = document.getElementById('help-tipo');

    if (tipo === 'ADMIN') {
        if (txtTitulo) txtTitulo.innerText = 'Adicionar Novo Administrador';
        if (icoTitulo) icoTitulo.className = 'fa-solid fa-shield-halved text-purple-700';
        if (btnSubmit) {
            btnSubmit.className = 'px-5 py-2 bg-purple-700 hover:bg-purple-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors';
            btnSubmit.innerText = 'Cadastrar Administrador';
        }
        if (helpTipo) helpTipo.innerText = 'Administradores têm acesso irrestrito para gerenciar todas as turmas, adicionar novos admins e importar CSVs.';
    } else if (tipo === 'PROFESSOR') {
        if (txtTitulo) txtTitulo.innerText = 'Adicionar Novo Docente';
        if (icoTitulo) icoTitulo.className = 'fa-solid fa-chalkboard-user text-emerald-700';
        if (btnSubmit) {
            btnSubmit.className = 'px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors';
            btnSubmit.innerText = 'Cadastrar Docente';
        }
        if (helpTipo) helpTipo.innerText = 'Docentes podem criar turmas, postar atividades, gerenciar presenças e realizar videoconferências na RNP.';
    } else {
        if (txtTitulo) txtTitulo.innerText = 'Adicionar Novo Aluno / Usuário';
        if (icoTitulo) icoTitulo.className = 'fa-solid fa-graduation-cap text-blue-700';
        if (btnSubmit) {
            btnSubmit.className = 'px-5 py-2 bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium rounded-lg font-google shadow-sm transition-colors';
            btnSubmit.innerText = 'Cadastrar Aluno';
        }
        if (helpTipo) helpTipo.innerText = 'Alunos acessam o SulaClass com a conta autorizada e podem participar de turmas utilizando o código ou link da turma.';
    }
}

function fecharModalIndividual() {
    const m = document.getElementById('modal-individual');
    if (m) m.style.display = 'none';
}

function abrirModalCsv() {
    const m = document.getElementById('modal-csv');
    if (m) m.style.display = 'flex';
}

function fecharModalCsv() {
    const m = document.getElementById('modal-csv');
    if (m) m.style.display = 'none';
}

function abrirModalEditarDocente(doc) {
    document.getElementById('edit-docente-id').value = doc.id || doc.docente_id || 0;
    document.getElementById('edit-docente-nome').value = doc.nome || '';
    document.getElementById('edit-docente-email').value = doc.email || '';
    document.getElementById('edit-docente-cpf').value = doc.cpf || '';
    document.getElementById('edit-docente-matricula').value = doc.matricula || '';
    document.getElementById('edit-docente-depto').value = doc.departamento || '';
    
    const selTipo = document.getElementById('edit-docente-tipo');
    const avisoTipo = document.getElementById('edit-tipo-aviso');
    if (selTipo) {
        selTipo.value = doc.tipo || 'ALUNO';
        if (doc.is_super_admin) {
            selTipo.disabled = true;
            if (avisoTipo) avisoTipo.classList.remove('hidden');
        } else {
            selTipo.disabled = false;
            if (avisoTipo) avisoTipo.classList.add('hidden');
        }
    }

    const m = document.getElementById('modal-editar-docente');
    if (m) m.style.display = 'flex';
}

function fecharModalEditarDocente() {
    const m = document.getElementById('modal-editar-docente');
    if (m) m.style.display = 'none';
}

function mostrarArquivoSelecionado(input) {
    const nomeEl = document.getElementById('nome-arquivo-selecionado');
    if (input.files && input.files[0]) {
        nomeEl.innerText = 'Arquivo selecionado: ' + input.files[0].name + ' (' + Math.round(input.files[0].size / 1024) + ' KB)';
        nomeEl.className = 'text-[11px] text-emerald-700 font-semibold mt-0.5';
    }
}

// =============================================================================
// PAGINAÇÃO E BUSCA POR APROXIMAÇÃO (FUZZY SEARCH INTELIGENTE)
// =============================================================================
let filtroTipoAtual = 'todos';
let paginaAtual = 1;
let itensPorPagina = 10;
let cacheDocentes = [];

function normalizar(texto) {
    if (!texto) return '';
    return texto
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '') // remove acentos
        .replace(/[^a-z0-9@]/g, ' ')     // substitui pontuações por espaço
        .replace(/\s+/g, ' ')
        .trim();
}

function calcularDistanciaLevenshtein(a, b) {
    if (a.length === 0) return b.length;
    if (b.length === 0) return a.length;
    const matrix = [];
    for (let i = 0; i <= b.length; i++) matrix[i] = [i];
    for (let j = 0; j <= a.length; j++) matrix[0][j] = j;
    for (let i = 1; i <= b.length; i++) {
        for (let j = 1; j <= a.length; j++) {
            if (b.charAt(i - 1) === a.charAt(j - 1)) {
                matrix[i][j] = matrix[i - 1][j - 1];
            } else {
                matrix[i][j] = Math.min(
                    matrix[i - 1][j - 1] + 1,
                    matrix[i][j - 1] + 1,
                    matrix[i - 1][j] + 1
                );
            }
        }
    }
    return matrix[b.length][a.length];
}

function calcularScoreFuzzy(termoNorm, item) {
    if (!termoNorm) return 100;

    const nomeNorm = item.nome;
    const emailNorm = item.email;
    const buscaNorm = item.busca;

    // 1. Match exato no nome ou e-mail
    if (nomeNorm === termoNorm || emailNorm === termoNorm) return 1000;

    // 2. Início do nome ou do e-mail
    if (nomeNorm.startsWith(termoNorm) || emailNorm.startsWith(termoNorm)) return 800;

    // 3. Uma das palavras do nome ou setor começa com o termo
    const palavrasBusca = buscaNorm.split(' ').filter(Boolean);
    for (let p of palavrasBusca) {
        if (p.startsWith(termoNorm)) return 600;
    }

    // 4. Termos múltiplos (ex: "gabriel silva", "eng comp", etc.)
    const termosTokens = termoNorm.split(' ').filter(Boolean);
    if (termosTokens.length > 1) {
        let todosEncontrados = true;
        let scoreBonus = 0;
        for (let t of termosTokens) {
            let achouToken = false;
            for (let p of palavrasBusca) {
                if (p.startsWith(t) || p.includes(t)) {
                    achouToken = true;
                    scoreBonus += 50;
                    break;
                }
            }
            if (!achouToken && t.length >= 4) {
                for (let p of palavrasBusca) {
                    if (p.length >= 3 && calcularDistanciaLevenshtein(p.slice(0, t.length + 1), t) <= 1) {
                        achouToken = true;
                        scoreBonus += 25;
                        break;
                    }
                }
            }
            if (!achouToken) {
                todosEncontrados = false;
                break;
            }
        }
        if (todosEncontrados) {
            return 500 + scoreBonus;
        }
    }

    // 5. Contém como substring
    if (buscaNorm.includes(termoNorm)) return 400;

    // 6. Aproximação por Levenshtein em palavras (para palavras com 4+ letras)
    if (termoNorm.length >= 4) {
        for (let p of palavrasBusca) {
            if (p.length >= 3) {
                const pedaco = p.slice(0, termoNorm.length + 1);
                if (calcularDistanciaLevenshtein(pedaco, termoNorm) <= 1) {
                    return 250;
                }
            }
        }
    }

    return 0; // Não deu match
}

function inicializarCacheDocentes() {
    const linhas = document.querySelectorAll('.item-docente');
    cacheDocentes = Array.from(linhas).map((el, idx) => ({
        el: el,
        ordemOriginal: idx,
        busca: normalizar(el.getAttribute('data-busca') || ''),
        nome: normalizar(el.getAttribute('data-nome') || ''),
        email: normalizar(el.getAttribute('data-email') || ''),
        tipo: el.getAttribute('data-tipo') || '',
        ehExterno: el.getAttribute('data-externo') === '1'
    }));
}

function setFiltroTipo(tipo) {
    filtroTipoAtual = tipo;
    document.querySelectorAll('.tab-tipo').forEach(tab => {
        tab.classList.remove('bg-white', 'text-gray-900', 'shadow-xs');
        tab.classList.add('text-gray-600');
    });
    const btnAtivo = document.getElementById(`tab-${tipo}`);
    if (btnAtivo) {
        btnAtivo.classList.add('bg-white', 'text-gray-900', 'shadow-xs');
        btnAtivo.classList.remove('text-gray-600');
    }
    aplicarFiltrosEPaginacao(true);
}

function filtrarTabela() {
    aplicarFiltrosEPaginacao(true);
}

function aplicarFiltrosEPaginacao(resetarPagina = false) {
    if (resetarPagina) paginaAtual = 1;
    if (cacheDocentes.length === 0) inicializarCacheDocentes();

    const inputBusca = document.getElementById('filtro-docentes');
    const termoOriginal = inputBusca ? inputBusca.value.trim() : '';
    const termo = normalizar(termoOriginal);

    // 1. Filtrar e calcular relevância
    let resultados = [];
    for (let item of cacheDocentes) {
        const bateTipo = (filtroTipoAtual === 'todos') ||
                         (filtroTipoAtual === 'externo' ? item.ehExterno : item.tipo === filtroTipoAtual);
        if (!bateTipo) continue;

        const score = calcularScoreFuzzy(termo, item);
        if (score > 0) {
            resultados.push({ item: item, score: score });
        }
    }

    // 2. Ordenação: se estiver pesquisando, prioriza maior proximidade/relevância
    if (termo.length > 0) {
        resultados.sort((a, b) => b.score - a.score || a.item.ordemOriginal - b.item.ordemOriginal);
    } else {
        resultados.sort((a, b) => a.item.ordemOriginal - b.item.ordemOriginal);
    }

    const totalResultados = resultados.length;
    const contador = document.getElementById('contador-linhas');
    if (contador) contador.innerText = totalResultados;

    const containerTabela = document.getElementById('container-tabela-docentes');
    const semResultados = document.getElementById('busca-sem-resultados');
    const barraPaginacao = document.getElementById('barra-paginacao-docentes');
    const tbody = document.querySelector('#tabela-docentes tbody');

    // Se nenhum resultado for encontrado
    if (totalResultados === 0) {
        if (containerTabela) containerTabela.style.display = 'none';
        if (semResultados) {
            semResultados.classList.remove('hidden');
            const txt = document.getElementById('busca-sem-resultados-texto');
            if (txt) {
                txt.innerText = termoOriginal 
                    ? `Nenhum usuário corresponde a "${termoOriginal}" no filtro atual.`
                    : 'Nenhum usuário cadastrado nesta categoria.';
            }
        }
        if (barraPaginacao) barraPaginacao.style.display = 'none';
        return;
    }

    // Há resultados encontrados
    if (containerTabela) containerTabela.style.display = 'block';
    if (semResultados) semResultados.classList.add('hidden');
    if (barraPaginacao) barraPaginacao.style.display = 'flex';

    // 3. Paginação matemática
    const totalPaginas = Math.ceil(totalResultados / itensPorPagina);
    if (paginaAtual > totalPaginas) paginaAtual = totalPaginas;
    if (paginaAtual < 1) paginaAtual = 1;

    const inicio = (paginaAtual - 1) * itensPorPagina;
    const fim = Math.min(inicio + itensPorPagina, totalResultados);

    // Oculta todas as linhas
    for (let item of cacheDocentes) {
        item.el.style.display = 'none';
    }

    // Exibe e anexa no tbody apenas os registros da página atual na ordem de relevância
    if (tbody) {
        const fragmento = document.createDocumentFragment();
        for (let i = inicio; i < fim; i++) {
            const linhaEl = resultados[i].item.el;
            linhaEl.style.display = '';
            fragmento.appendChild(linhaEl);
        }
        tbody.appendChild(fragmento);
    }

    // 4. Atualizar resumo de registros exibidos
    const resumoTxt = document.getElementById('texto-resumo-paginacao');
    if (resumoTxt) {
        const de = totalResultados === 0 ? 0 : (inicio + 1);
        const ate = fim;
        resumoTxt.innerText = `Exibindo ${de}–${ate} de ${totalResultados} ${termoOriginal ? 'encontrados' : 'usuários'}`;
    }

    // 5. Renderizar botões de navegação
    renderizarBotoesPaginacao(totalPaginas);
}

function gerarArrayPaginas(atual, total) {
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
    if (atual <= 4) {
        return [1, 2, 3, 4, 5, '...', total];
    }
    if (atual >= total - 3) {
        return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
    }
    return [1, '...', atual - 1, atual, atual + 1, '...', total];
}

function renderizarBotoesPaginacao(totalPaginas) {
    const container = document.getElementById('container-botoes-paginacao');
    if (!container) return;
    container.innerHTML = '';

    if (totalPaginas <= 1) {
        container.style.display = 'none';
        return;
    }
    container.style.display = 'flex';

    // Botão Anterior
    const btnAnt = document.createElement('button');
    btnAnt.type = 'button';
    btnAnt.disabled = (paginaAtual === 1);
    btnAnt.innerHTML = '<i class="fa-solid fa-chevron-left text-[10px]"></i>';
    btnAnt.className = `w-7 h-7 rounded-lg inline-flex items-center justify-center text-xs font-medium transition-all ${
        paginaAtual === 1 ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-gray-700 hover:bg-gray-200/70 active:scale-95 cursor-pointer'
    }`;
    btnAnt.title = 'Página anterior';
    btnAnt.onclick = () => { if (paginaAtual > 1) irParaPagina(paginaAtual - 1); };
    container.appendChild(btnAnt);

    // Números das páginas
    const paginas = gerarArrayPaginas(paginaAtual, totalPaginas);
    paginas.forEach(p => {
        if (p === '...') {
            const span = document.createElement('span');
            span.className = 'w-7 h-7 inline-flex items-center justify-center text-xs text-gray-400 select-none';
            span.innerText = '…';
            container.appendChild(span);
        } else {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerText = p;
            const isAtiva = (p === paginaAtual);
            btn.className = `w-7 h-7 rounded-lg inline-flex items-center justify-center text-xs font-semibold transition-all cursor-pointer ${
                isAtiva ? 'bg-[#26247B] text-white shadow-xs' : 'text-gray-600 hover:bg-gray-200/70 active:scale-95'
            }`;
            btn.onclick = () => irParaPagina(p);
            container.appendChild(btn);
        }
    });

    // Botão Próximo
    const btnProx = document.createElement('button');
    btnProx.type = 'button';
    btnProx.disabled = (paginaAtual === totalPaginas);
    btnProx.innerHTML = '<i class="fa-solid fa-chevron-right text-[10px]"></i>';
    btnProx.className = `w-7 h-7 rounded-lg inline-flex items-center justify-center text-xs font-medium transition-all ${
        paginaAtual === totalPaginas ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-gray-700 hover:bg-gray-200/70 active:scale-95 cursor-pointer'
    }`;
    btnProx.title = 'Próxima página';
    btnProx.onclick = () => { if (paginaAtual < totalPaginas) irParaPagina(paginaAtual + 1); };
    container.appendChild(btnProx);
}

function irParaPagina(p) {
    paginaAtual = p;
    aplicarFiltrosEPaginacao(false);
    const tabelaBox = document.getElementById('container-tabela-docentes');
    if (tabelaBox) {
        tabelaBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function alterarItensPorPagina(qtd) {
    itensPorPagina = parseInt(qtd, 10) || 10;
    aplicarFiltrosEPaginacao(true);
}

function toggleBtnLimparBusca() {
    const input = document.getElementById('filtro-docentes');
    const btn = document.getElementById('btn-limpar-busca');
    if (input && btn) {
        if (input.value.trim().length > 0) {
            btn.classList.remove('hidden');
        } else {
            btn.classList.add('hidden');
        }
    }
}

function limparFiltroBusca() {
    const input = document.getElementById('filtro-docentes');
    if (input) {
        input.value = '';
        input.focus();
    }
    toggleBtnLimparBusca();
    aplicarFiltrosEPaginacao(true);
}

// Inicialização imediata e robusta
function iniciarGerenciadorDocentes() {
    try {
        const selectItens = document.getElementById('select-itens-por-pagina');
        if (selectItens) {
            itensPorPagina = parseInt(selectItens.value, 10) || 10;
        }
        inicializarCacheDocentes();
        aplicarFiltrosEPaginacao(true);
    } catch (e) {
        console.error("Erro ao inicializar paginação de usuários:", e);
        // Fallback seguro: garante que as linhas fiquem visíveis caso ocorra qualquer erro
        document.querySelectorAll('.item-docente').forEach(el => el.style.display = '');
        const resumoTxt = document.getElementById('texto-resumo-paginacao');
        if (resumoTxt) resumoTxt.innerText = 'Exibindo todos os usuários';
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciarGerenciadorDocentes);
} else {
    iniciarGerenciadorDocentes();
}
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
