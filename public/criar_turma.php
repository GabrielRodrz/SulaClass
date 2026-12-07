<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Docente.php';
require_once dirname(__DIR__) . '/controllers/TurmaController.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if ($usuarioAtual && ($usuarioAtual['tipo'] ?? '') === 'ALUNO') {
    require_once dirname(__DIR__) . '/models/SigaaIntegracao.php';
    if (SigaaIntegracao::promoverDocenteSeTiverTurmasVigentes($usuarioAtual)) {
        $usuarioAtual = $_SESSION['usuario'] ?? $usuarioAtual;
    }
}

if (!$usuarioAtual || !Docente::podeCriarTurmas($usuarioAtual)) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso restrito a professores e administradores autorizados.'));
    exit;
}

$docentesDisponiveis = ($usuarioAtual['tipo'] === 'ADMIN') ? Docente::listarDocentesParaSelecao() : [];

$controller = new TurmaController();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $controller->criar();
} else {
    require_once dirname(__DIR__) . '/models/SigaaIntegracao.php';

    $sigaaOnline = SigaaDatabase::isDisponivel();
    $periodoVigente = ['ano' => (int)date('Y'), 'periodo' => 2, 'rotulo' => date('Y') . '.2'];
    $turmasSigaaDocente = [];

    if ($sigaaOnline) {
        $periodoVigente = SigaaIntegracao::getPeriodoVigente();

        if ($usuarioAtual['tipo'] === 'ADMIN') {
            // Admin Geral: lista turmas do período vigente com o docente de cada uma
            $turmasSigaaDocente = SigaaIntegracao::pesquisarTurmas(
                '',
                $periodoVigente['ano'],
                $periodoVigente['periodo'],
                50
            );
        } else {
            // Professor: lista as turmas associadas ao seu e-mail / CPF
            $turmasSigaaDocente = SigaaIntegracao::buscarTurmasDocente(
                $usuarioAtual['email'],
                $periodoVigente['ano'],
                $periodoVigente['periodo'],
                $usuarioAtual['cpf'] ?? null
            );
        }
    }

    require VIEWS_PATH . '/turmas/criar.php';
}

