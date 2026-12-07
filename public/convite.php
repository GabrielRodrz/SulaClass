<?php
/**
 * SulaClass - Página de Convite / Entrada Rápida na Turma via Link
 * Identifica a turma, solicita login institucional se não autenticado,
 * exibe o nome do usuário e permite entrar com 1 clique.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';

$codigo = trim($_GET['codigo'] ?? $_GET['c'] ?? $_POST['codigo'] ?? '');

// Se nenhum código foi passado, direciona para a tela tradicional de digitar código
if (empty($codigo)) {
    header('Location: ' . BASE_URL . '/participar.php');
    exit;
}

$turma = Turma::buscarPorCodigo($codigo);
$usuarioAtual = $_SESSION['usuario'] ?? null;

// PROCESSAMENTO DO POST: Quando o usuário clica em "Participar da turma"
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $turma) {
    if (!$usuarioAtual) {
        $_SESSION['redirect_pos_login'] = BASE_URL . '/convite.php?codigo=' . urlencode($codigo);
        header('Location: ' . BASE_URL . '/auth_google.php');
        exit;
    }

    $resultado = Turma::entrarComCodigo($codigo, (int)$usuarioAtual['id'], $usuarioAtual['tipo']);
    if ($resultado['sucesso']) {
        header('Location: ' . BASE_URL . '/turma.php?id=' . $turma['id'] . '&sucesso=' . urlencode($resultado['mensagem']));
        exit;
    } else {
        $erro = $resultado['mensagem'];
    }
}

// Se o usuário já estiver logado e já pertencer à turma (ou for o professor/admin)
if ($usuarioAtual && $turma && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $db = Database::getConnection();
    $stmtMat = $db->prepare("SELECT id FROM `matriculas` WHERE turma_id = ? AND aluno_id = ? LIMIT 1");
    $stmtMat->execute([(int)$turma['id'], (int)$usuarioAtual['id']]);
    $jaMatriculado = (bool)$stmtMat->fetch();
    $isDocenteOrAdmin = ($turma['professor_id'] == $usuarioAtual['id'] || $usuarioAtual['tipo'] === 'ADMIN');

    if ($jaMatriculado || $isDocenteOrAdmin) {
        header('Location: ' . BASE_URL . '/turma.php?id=' . $turma['id'] . '&sucesso=' . urlencode("Você já está participando desta turma."));
        exit;
    }
}

// Se não estiver logado, salva URL para retornar após o login Google
if (!$usuarioAtual && $turma) {
    $_SESSION['redirect_pos_login'] = BASE_URL . '/convite.php?codigo=' . urlencode($codigo);
}

// Paleta visual do card da turma
$corTema = $turma['cor_tema'] ?? 'institucional';
$gradientes = [
    'institucional' => 'from-[#26247B] via-[#008245] to-[#E5A812]',
    'blue'          => 'from-[#1C1A5E] to-[#26247B]',
    'green'         => 'from-[#006636] to-[#008245]',
    'gold'          => 'from-[#C9900E] to-[#E5A812]',
    'red'           => 'from-[#991B1B] to-[#C43426]',
];
$gradienteCapa = $gradientes[$corTema] ?? $gradientes['institucional'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title><?= $turma ? htmlspecialchars($turma['nome']) . ' - Convite' : 'Turma não encontrada' ?> - SulaClass</title>
    
    <!-- Conexão Segura para Fotos de Contas Google -->
    <link rel="preconnect" href="https://lh3.googleusercontent.com">
    <link rel="dns-prefetch" href="https://lh3.googleusercontent.com">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&family=Roboto:wght@400;500;700&display=swap');
        body {
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fafc;
            color: #3c4043;
        }
        h1, h2, h3, h4, .font-google {
            font-family: 'Google Sans', 'Roboto', sans-serif;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between bg-slate-50">

    <!-- FAIXA INSTITUCIONAL 4 CORES DO BRASÃO UEMASUL -->
    <div class="h-1.5 w-full bg-gradient-to-r from-[#26247B] via-[#C43426] via-[#008245] to-[#E5A812] fixed top-0 left-0 z-50"></div>

    <!-- TOPO INSTITUCIONAL -->
    <header class="py-5 px-6 pt-7">
        <div class="max-w-4xl mx-auto flex items-center justify-between">
            <a href="<?= BASE_URL ?>/index.php" class="flex items-center space-x-2 sm:space-x-2.5 group">
                <img src="<?= BASE_URL ?>/assets/img/logo.svg" class="w-8 h-8 sm:w-9 sm:h-9 object-contain group-hover:scale-105 transition-transform" alt="SulaClass">
                <div class="flex items-baseline space-x-1">
                    <span class="text-xl font-bold tracking-tight text-[#26247B] font-google">Sula<span class="text-[#008245]">Class</span></span>
                </div>
            </a>
            <?php if ($usuarioAtual): ?>
                <div class="flex items-center gap-3">
                    <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                         referrerpolicy="no-referrer"
                         loading="lazy"
                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';"
                         class="w-8 h-8 rounded-full border border-gray-200 object-cover" 
                         title="<?= htmlspecialchars($usuarioAtual['nome']) ?>">
                    <span class="hidden sm:inline text-xs font-medium text-gray-700 font-google">
                        <?= htmlspecialchars($usuarioAtual['nome']) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- CONTEÚDO PRINCIPAL: CARD DE CONVITE -->
    <main class="flex-grow flex items-center justify-center px-4 py-8">
        <div class="max-w-md w-full">

            <?php if (!$turma): ?>
                <!-- TURMA NÃO ENCONTRADA -->
                <div class="bg-white rounded-3xl border border-gray-200 shadow-sm p-8 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4 border border-amber-200">
                        <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                    </div>
                    <h1 class="text-xl font-bold text-gray-900 font-google mb-2">
                        Turma não encontrada
                    </h1>
                    <p class="text-xs text-gray-500 mb-6 leading-relaxed font-google">
                        O código ou link de convite <strong><?= htmlspecialchars($codigo) ?></strong> não foi localizado. Verifique se o link foi digitado corretamente ou peça um novo convite ao seu professor.
                    </p>
                    <a href="<?= BASE_URL ?>/index.php" class="inline-flex items-center justify-center px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium font-google shadow-sm transition-all">
                        Ir para a página inicial
                    </a>
                </div>

            <?php else: ?>
                <!-- CARD DE CONVITE INSTITUCIONAL UEMASUL -->
                <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
                    
                    <!-- Capa da Turma -->
                    <div class="bg-gradient-to-r <?= $gradienteCapa ?> p-6 text-white relative">
                        <div class="relative z-10">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm text-[10px] font-medium text-white mb-2 font-mono uppercase tracking-wider">
                                Código: <?= htmlspecialchars($turma['codigo']) ?>
                            </span>
                            <h1 class="text-2xl font-bold font-google tracking-tight text-white mb-1">
                                <?= htmlspecialchars($turma['nome']) ?>
                            </h1>
                            <div class="flex items-center gap-2 text-xs text-white/90 font-google">
                                <i class="fa-solid fa-chalkboard-user text-white/70"></i>
                                <span>Prof. <?= htmlspecialchars($turma['professor_nome']) ?></span>
                            </div>
                            <?php if (!empty($turma['sala_fisica'])): ?>
                                <p class="text-[11px] text-white/75 mt-1 font-google">
                                    <i class="fa-solid fa-location-dot text-white/60 mr-1"></i><?= htmlspecialchars($turma['sala_fisica']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="p-4 sm:p-7 space-y-4 sm:space-y-5">
                        
                        <?php if (!empty($erro)): ?>
                            <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2.5 font-google">
                                <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                                <span><?= htmlspecialchars($erro) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($usuarioAtual): ?>
                            <!-- USUÁRIO JÁ CONECTADO: MOSTRAR NOME COMPLETO DO GOOGLE E BOTÃO DE PARTICIPAR -->
                            <div class="p-4 rounded-2xl border border-gray-200 bg-slate-50/80">
                                <div class="text-[11px] font-medium text-gray-500 font-google mb-2">
                                    Você está conectado(a) como:
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                                             referrerpolicy="no-referrer"
                                             loading="lazy"
                                             onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';"
                                             class="w-11 h-11 rounded-full object-cover border border-white shadow-xs flex-shrink-0">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-gray-900 font-google truncate">
                                                <?= htmlspecialchars($usuarioAtual['nome']) ?>
                                            </div>
                                            <div class="text-[11px] text-gray-500 truncate font-mono">
                                                <?= htmlspecialchars($usuarioAtual['email']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <a href="<?= BASE_URL ?>/login.php?logout=1" class="px-2.5 py-1 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100/60 rounded-lg transition-colors font-google flex-shrink-0" title="Trocar para outra conta Google">
                                        Alternar conta
                                    </a>
                                </div>
                            </div>

                            <div class="text-center py-1">
                                <h2 class="text-sm font-semibold text-gray-900 font-google">
                                    Deseja participar desta turma?
                                </h2>
                                <p class="text-xs text-gray-500 mt-1 font-google leading-relaxed">
                                    Você entrará nesta turma como aluno(a) utilizando sua conta institucional <strong>@uemasul.edu.br</strong>.
                                </p>
                            </div>

                            <form method="POST" action="<?= BASE_URL ?>/convite.php" class="space-y-3 pt-2">
                                <input type="hidden" name="codigo" value="<?= htmlspecialchars($codigo) ?>">
                                <button type="submit" class="w-full py-3 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 active:scale-[0.99] text-white text-sm font-medium font-google shadow-md transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-right-to-bracket"></i>
                                    <span>Participar da turma</span>
                                </button>
                                <a href="<?= BASE_URL ?>/index.php" class="block text-center text-xs text-gray-400 hover:text-gray-600 font-google py-1 transition-colors">
                                    Cancelar e voltar
                                </a>
                            </form>

                        <?php else: ?>
                            <!-- USUÁRIO NÃO LOGADO: CONVITE PARA LOGAR COM GOOGLE @UEMASUL.EDU.BR -->
                            <div class="text-center py-2">
                                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center mx-auto mb-3 shadow-xs">
                                    <i class="fa-solid fa-graduation-cap text-xl"></i>
                                </div>
                                <h2 class="text-base font-semibold text-gray-900 font-google">
                                    Você foi convidado(a) para participar desta turma
                                </h2>
                                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed font-google">
                                    Para entrar, faça login com seu e-mail institucional oficial <strong>@uemasul.edu.br</strong>. Seu nome completo e foto serão identificados automaticamente pela sua conta Google.
                                </p>
                            </div>

                            <div class="pt-2">
                                <a href="<?= BASE_URL ?>/auth_google.php" class="w-full py-3.5 px-4 bg-white hover:bg-gray-50 active:scale-[0.99] border-2 border-gray-300 hover:border-emerald-600 rounded-xl shadow-xs transition-all flex items-center justify-center gap-3 text-xs font-semibold text-gray-800 font-google group">
                                    <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                    </svg>
                                    <span class="group-hover:text-emerald-800 transition-colors">Entrar com Google (@uemasul.edu.br)</span>
                                </a>
                            </div>

                            <p class="text-[11px] text-gray-400 text-center font-google pt-2">
                                Não é necessário pré-cadastro. Basta usar seu e-mail institucional oficial.
                            </p>
                        <?php endif; ?>

                    </div>

                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- RODAPÉ INSTITUCIONAL -->
    <footer class="py-5 text-center text-xs text-gray-400 border-t border-gray-200/60 font-google">
        SulaClass
    </footer>

</body>
</html>
