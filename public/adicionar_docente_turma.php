<?php
/**
 * Endpoint: Adicionar Docente / Co-docente à Turma
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Docente.php';

$usuarioAtual = $_SESSION['usuario'] ?? null;
if (!$usuarioAtual) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$turmaId = (int)($_POST['turma_id'] ?? 0);
$professorId = (int)($_POST['professor_id'] ?? 0);
$email = strtolower(trim($_POST['email'] ?? ''));

if ($turmaId <= 0) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Parâmetros inválidos.'));
    exit;
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Turma não encontrada.'));
    exit;
}

// Apenas o Docente Titular ou Administrador Geral podem adicionar co-docentes
$isTitular = Turma::isTitular($turmaId, (int)$usuarioAtual['id']) || ($usuarioAtual['tipo'] === 'ADMIN');
if (!$isTitular) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Apenas o docente titular ou administrador pode convidar novos professores para a turma.'));
    exit;
}

$db = Database::getConnection();

// Se o professor_id não foi selecionado, buscar pelo e-mail digitado
if ($professorId <= 0 && !empty($email)) {
    // Validar domínio institucional
    $dominio = substr(strrchr($email, "@"), 1);
    if ($dominio !== 'uemasul.edu.br') {
        header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('O e-mail do docente deve pertencer ao domínio @uemasul.edu.br.'));
        exit;
    }

    $stmtU = $db->prepare("SELECT id FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
    $stmtU->execute([$email]);
    $professorId = (int)$stmtU->fetchColumn();

    // Se o docente ainda não fez o 1º login, criar pré-cadastro como PROFESSOR
    if ($professorId <= 0) {
        $docAutorizado = Docente::buscarPorEmail($email);
        $nomeDoc = $docAutorizado['nome'] ?? ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0]));
        Docente::adicionar($nomeDoc, $email, null, null, null, 'PROFESSOR');
        
        $stmtU->execute([$email]);
        $professorId = (int)$stmtU->fetchColumn();
    }
}

if ($professorId <= 0) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Selecione ou informe um professor válido.'));
    exit;
}

try {
    Turma::adicionarDocente($turmaId, $professorId, 'CO_DOCENTE');
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&sucesso=" . urlencode('Professor(a) adicionado(a) como co-docente da turma com sucesso!'));
    exit;
} catch (Exception $e) {
    header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&aba=pessoas&erro=" . urlencode('Erro ao adicionar docente: ' . $e->getMessage()));
    exit;
}

