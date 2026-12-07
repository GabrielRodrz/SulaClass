<?php
/** @var array $turma */
$turma = $turma ?? [];
$tituloPagina = "Aguardando início da aula - SulaClass";
require VIEWS_PATH . '/layout/header.php';
?>

<div class="max-w-lg mx-auto px-4 py-8 sm:py-16 text-center">

    <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-10 shadow-sm relative overflow-hidden">
        
        <!-- Ícone Estilo Google Meet com Halo Pulsante -->
        <div class="relative w-20 h-20 mx-auto mb-6 flex items-center justify-center">
            <span class="absolute inline-flex h-full w-full rounded-full bg-emerald-100 opacity-75 animate-ping"></span>
            <div class="relative w-16 h-16 rounded-full bg-emerald-700 text-white flex items-center justify-center text-2xl shadow-sm">
                <i class="fa-solid fa-video"></i>
            </div>
        </div>

        <h1 class="text-xl sm:text-2xl font-medium text-gray-800 font-google mb-2">
            Aguardando o professor iniciar a aula
        </h1>

        <p class="text-gray-500 text-xs sm:text-sm leading-relaxed mb-6 font-normal">
            A videoconferência da turma <strong class="text-gray-800 font-medium"><?= htmlspecialchars($turma['nome']) ?></strong> ainda não foi aberta. Você será conectado automaticamente assim que o professor liberar a entrada.
        </p>

        <?php if (!empty($usuario)): ?>
            <!-- Identificação do Aluno Convidado -->
            <div class="mb-6 p-3 bg-emerald-50/60 border border-emerald-200/60 rounded-xl text-left flex items-center gap-3">
                <img src="<?= htmlspecialchars($usuario['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuario['nome'] ?? 'Aluno') . '&background=047857&color=fff') ?>" 
                     alt="Avatar" 
                     referrerpolicy="no-referrer"
                     loading="lazy"
                     onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($usuario['nome'] ?? 'Aluno') ?>&background=047857&color=fff';"
                     class="w-9 h-9 rounded-full object-cover border border-emerald-200 flex-shrink-0">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-medium text-gray-800 truncate"><?= htmlspecialchars($usuario['nome']) ?></p>
                    <p class="text-[11px] text-gray-500 truncate"><?= htmlspecialchars($usuario['email']) ?></p>
                </div>
                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-medium rounded-md flex-shrink-0">
                    Discente
                </span>
            </div>
        <?php endif; ?>

        <!-- Indicador de Status Discreto -->
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-gray-50 border border-gray-200 text-gray-600 text-xs mb-8 font-google">
            <i class="fa-solid fa-circle-notch fa-spin text-emerald-700 text-xs"></i>
            <span>Verificando liberação da sala...</span>
        </div>

        <!-- Botões -->
        <div>
            <a href="<?= BASE_URL ?>/turma.php?id=<?= $turma['id'] ?>" class="inline-flex items-center gap-2 px-5 py-2 text-xs font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition-colors font-google">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Voltar ao mural da turma</span>
            </a>
        </div>

    </div>

</div>

<script>
const TURMA_ID = <?= (int)$turma['id'] ?>;
const BASE_URL = '<?= BASE_URL ?>';
let redirecionando = false;

async function checarSala() {
    if (redirecionando) return;
    try {
        const resp = await fetch(`${BASE_URL}/verificar_abertura.php?turma_id=${TURMA_ID}&_t=${Date.now()}`, {
            cache: 'no-cache',
            headers: { 'Cache-Control': 'no-cache' }
        });
        const data = await resp.json();

        if (data.aberta && !redirecionando) {
            redirecionando = true;
            const statusBox = document.querySelector('.inline-flex span');
            if (statusBox) {
                statusBox.textContent = 'Sala liberada pelo professor! Conectando...';
            }
            // Professor liberou a sala: redireciona automaticamente para a aula
            window.location.href = data.url;
        }
    } catch (e) {
        console.error('Erro ao verificar status da sala:', e);
    }
}

// Checa imediatamente ao abrir e depois a cada 2.5 segundos
checarSala();
setInterval(checarSala, 2500);
</script>

<?php require VIEWS_PATH . '/layout/footer.php'; ?>
