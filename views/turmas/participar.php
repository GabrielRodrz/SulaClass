<?php
/** @var array $usuarioAtual */
$usuarioAtual = $usuarioAtual ?? ($_SESSION['usuario'] ?? []);
$tituloPagina = "Participar da turma - SulaClass";
require VIEWS_PATH . '/layout/header.php';
?>

<div class="max-w-xl mx-auto px-4 sm:px-6 py-6 sm:py-10">

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        
        <div class="px-4 sm:px-6 py-4 sm:py-5 border-b border-gray-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center">
                    <i class="fa-solid fa-arrow-right-to-bracket text-sm"></i>
                </div>
                <h1 class="text-lg font-medium text-gray-800 font-google">
                    Participar da turma
                </h1>
            </div>
            <a href="<?= BASE_URL ?>/index.php" class="w-9 h-9 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                <i class="fa-solid fa-xmark text-lg"></i>
            </a>
        </div>

        <?php if (!empty($_GET['erro'])): ?>
            <div class="mx-4 sm:mx-6 mt-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-center gap-2.5 font-google">
                <i class="fa-solid fa-circle-exclamation text-sm flex-shrink-0"></i>
                <span><?= htmlspecialchars($_GET['erro']) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/participar_turma.php" method="POST" class="p-4 sm:p-6 space-y-4 sm:space-y-5">
            
            <!-- Conta Conectada -->
            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/70">
                <p class="text-[11px] font-medium text-gray-500 font-google mb-2">
                    Você está conectado no momento como:
                </p>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="<?= htmlspecialchars($usuarioAtual['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuarioAtual['nome'] ?? 'User') . '&background=047857&color=fff') ?>" 
                             referrerpolicy="no-referrer"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuarioAtual['nome'] ?? 'User') ?>&background=047857&color=fff';"
                             class="w-10 h-10 rounded-full object-cover border border-white shadow-sm flex-shrink-0">
                        <div class="overflow-hidden min-w-0">
                            <div class="text-xs font-semibold text-gray-800 font-google truncate">
                                <?= htmlspecialchars($usuarioAtual['nome'] ?? 'Usuário') ?>
                            </div>
                            <div class="text-[11px] text-gray-500 truncate font-mono">
                                <?= htmlspecialchars($usuarioAtual['email'] ?? '') ?>
                            </div>
                        </div>
                    </div>
                    <a href="<?= BASE_URL ?>/login.php" class="px-3 py-1.5 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100/60 rounded-lg transition-colors font-google self-start sm:self-auto flex-shrink-0">
                        Alternar conta
                    </a>
                </div>
            </div>

            <!-- Código da Turma -->
            <div class="p-4 rounded-xl border border-gray-200 bg-white">
                <label for="codigo" class="block text-xs font-semibold text-gray-800 font-google mb-1">
                    Código da turma
                </label>
                <p class="text-xs text-gray-500 mb-3 font-google">
                    Peça o código da turma para seu professor e digite-o aqui.
                </p>

                <input type="text" 
                       id="codigo" 
                       name="codigo" 
                       required 
                       autocomplete="off" 
                       autofocus
                       placeholder="Ex: k7m2p9 ou 8x3n7p"
                       class="w-full px-3.5 py-3 text-sm font-mono uppercase tracking-wider rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-700 focus:border-emerald-700 outline-none transition-all placeholder:text-gray-400 placeholder:font-sans placeholder:normal-case placeholder:tracking-normal">
            </div>

            <!-- Dicas de Entrada -->
            <div class="text-xs text-gray-500 space-y-1.5 px-1 font-google">
                <p class="font-medium text-gray-700">Para entrar com um código da turma:</p>
                <ul class="list-disc list-inside space-y-1 text-[11px] text-gray-500 pl-1">
                    <li>Use uma conta institucional da UEMASUL autorizada.</li>
                    <li>O código possui letras e números fornecidos pelo docente titular.</li>
                </ul>
            </div>

            <!-- Botões -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="<?= BASE_URL ?>/index.php" class="px-4 py-2 text-xs font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-colors font-google">
                    Cancelar
                </a>
                <button type="submit" class="px-6 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium rounded-lg shadow-sm transition-all font-google">
                    Participar
                </button>
            </div>

        </form>

    </div>

</div>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>

