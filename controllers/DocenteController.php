<?php
/**
 * ==============================================================================
 * Controller: DocenteController
 * Gestão de Docentes Autorizados & Importação de Arquivos CSV
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Docente.php';

class DocenteController {

    /**
     * Tela Principal de Gestão de Usuários (Docentes, Alunos e Administradores)
     */
    public function index(): void {
        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso restrito ao administrador do sistema.'));
            exit;
        }

        $docentes = Docente::listarTodos();

        $totalGeral = count($docentes);
        $totalDocentes = 0;
        $totalAlunos = 0;
        $totalAdmins = 0;
        $totalAtivosGoogle = 0;
        $totalPendentes = 0;
        $totalExternos = 0;

        foreach ($docentes as $d) {
            $t = $d['tipo'] ?? 'ALUNO';
            if ($t === 'ADMIN') {
                $totalAdmins++;
            } elseif ($t === 'PROFESSOR') {
                $totalDocentes++;
            } else {
                $totalAlunos++;
            }

            if (!empty($d['usuario_google_id']) || !empty($d['usuario_id'])) {
                $totalAtivosGoogle++;
            } else {
                $totalPendentes++;
            }

            $em = strtolower(trim($d['email'] ?? ''));
            if (!str_ends_with($em, '@uemasul.edu.br')) {
                $totalExternos++;
            }
        }

        $permitirNovosExternos = Docente::isPermitidoNovosExternos();
        $permitirTodosCriarTurmas = Docente::isPermitidoTodosCriarTurmas();

        require VIEWS_PATH . '/docentes/index.php';
    }

    /**
     * Alternar Trava de Login para Novos Usuários Externos
     */
    public function alternarTravaExternos(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $novoEstado = Docente::alternarPermissaoNovosExternos();
        if ($novoEstado) {
            $msg = 'Trava DESBLOQUEADA com sucesso! Qualquer pessoa com conta Google externa agora pode entrar no sistema como Aluno.';
        } else {
            $msg = 'Trava BLOQUEADA com sucesso! Novos logins com contas externas foram desativados. Apenas usuários já cadastrados ou @uemasul.edu.br podem acessar.';
        }

        header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode($msg));
        exit;
    }

    /**
     * Alternar Trava de Permissão de Criação de Turmas
     */
    public function alternarTravaTurmas(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $novoEstado = Docente::alternarPermissaoTodosCriarTurmas();
        if ($novoEstado) {
            $msg = 'Permissão LIBERADA! Todos os usuários (inclusive alunos) agora podem criar turmas.';
        } else {
            $msg = 'Permissão RESTRITA com sucesso! Agora apenas Docentes e Administradores podem criar turmas.';
        }

        header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode($msg));
        exit;
    }

    /**
     * Adicionar 1 Usuário Individualmente (Docente, Aluno ou Administrador)
     */
    public function adicionar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $cpf = trim($_POST['cpf'] ?? '');
        $matricula = trim($_POST['matricula'] ?? '');
        $departamento = trim($_POST['departamento'] ?? '');
        $tipo = trim($_POST['tipo'] ?? 'PROFESSOR');

        try {
            Docente::adicionar($nome, $email, $matricula, $departamento, $cpf, $tipo);
            $rotulo = ($tipo === 'ADMIN') ? 'Administrador Geral' : (($tipo === 'ALUNO') ? 'Aluno' : 'Docente');
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode("{$rotulo} '{$nome}' cadastrado com sucesso!"));
            exit;
        } catch (Exception $e) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode($e->getMessage()));
            exit;
        }
    }

    /**
     * Importação em Lote via Arquivo CSV (Google Workspace Admin ou Personalizado)
     */
    public function importarCsv(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        if (empty($_FILES['csv_docentes']['tmp_name'])) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode('Nenhum arquivo CSV foi enviado.'));
            exit;
        }

        $arquivoTmp = $_FILES['csv_docentes']['tmp_name'];
        $nomeArquivo = $_FILES['csv_docentes']['name'] ?? 'arquivo.csv';
        $ext = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

        if (!in_array($ext, ['csv', 'txt'])) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode('Formato inválido. Por favor envie um arquivo com extensão .csv'));
            exit;
        }

        $regraPapel = trim($_POST['regra_papel'] ?? 'auto');

        try {
            $resultado = Docente::importarCsv($arquivoTmp, $regraPapel);

            $msg = "Importação concluída com sucesso! {$resultado['inseridos']} novos usuários inseridos, {$resultado['atualizados']} atualizados (Total processado: {$resultado['total']}).";
            if (!empty($resultado['erros'])) {
                $msg .= " Avisos: " . implode(' | ', array_slice($resultado['erros'], 0, 3));
            }

            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode($msg));
            exit;
        } catch (Exception $e) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode('Erro ao processar CSV: ' . $e->getMessage()));
            exit;
        }
    }

    /**
     * Remover Docente ou Administrador da Lista
     */
    public function remover(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $docenteId = (int)($_POST['docente_id'] ?? $_POST['id'] ?? 0);
        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $email = trim($_POST['email'] ?? '');

        try {
            Docente::excluirUsuario($usuarioId, $docenteId, $email, $usuarioAtual['email']);
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode('Registro excluído com sucesso do sistema!'));
            exit;
        } catch (Exception $e) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode($e->getMessage()));
            exit;
        }
    }

    /**
     * Alternar Papel (Promover a Administrador / Rebaixar a Docente)
     */
    public function alternarPapel(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $email = trim($_POST['email'] ?? '');
        $novoTipo = trim($_POST['novo_tipo'] ?? 'PROFESSOR');

        try {
            Docente::alternarPapel($usuarioId, $email, $novoTipo, $usuarioAtual['email']);
            $rotulo = ($novoTipo === 'ADMIN') ? 'promovido a Administrador Geral' : (($novoTipo === 'PROFESSOR') ? 'definido como Docente' : 'alterado para Aluno');
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode("Papel do usuário {$rotulo} com sucesso!"));
            exit;
        } catch (Exception $e) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode($e->getMessage()));
            exit;
        }
    }

    /**
     * Limpar lista de usuários (preserva o Super Admin padrão)
     */
    public function limpar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $tipoLimpeza = trim($_POST['tipo_limpeza'] ?? 'todos');
        Docente::limparTodos($tipoLimpeza);

        if ($tipoLimpeza === 'externos') {
            $msg = 'Todos os usuários externos (fora do domínio @uemasul.edu.br) foram removidos com sucesso.';
        } elseif ($tipoLimpeza === 'alunos') {
            $msg = 'Lista de alunos limpa com sucesso.';
        } elseif ($tipoLimpeza === 'docentes') {
            $msg = 'Lista de docentes limpa com sucesso.';
        } else {
            $msg = 'Lista de usuários limpa com sucesso (administradores protegidos).';
        }
        header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode($msg));
        exit;
    }

    /**
     * Remover em lote todos os usuários com e-mail fora do domínio @uemasul.edu.br
     */
    public function removerExternos(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $totalRemovidos = Docente::removerUsuariosExternos();
        header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode("Todos os usuários externos ({$totalRemovidos} conta(s) fora do domínio @uemasul.edu.br) foram removidos do sistema com sucesso!"));
        exit;
    }

    /**
     * Editar Dados de um Docente ou Administrador
     */
    public function editar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php');
            exit;
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso negado. Restrito ao administrador.'));
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $cpf = trim($_POST['cpf'] ?? '');
        $matricula = trim($_POST['matricula'] ?? '');
        $departamento = trim($_POST['departamento'] ?? '');
        $tipo = trim($_POST['tipo'] ?? 'PROFESSOR');

        if (empty($nome) || empty($email)) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode('Nome e e-mail são obrigatórios.'));
            exit;
        }

        try {
            Docente::atualizar($id, $nome, $email, $matricula, $departamento, $cpf, $tipo);
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?sucesso=' . urlencode("Dados de '{$nome}' atualizados com sucesso!"));
            exit;
        } catch (Exception $e) {
            header('Location: ' . BASE_URL . '/gerenciar_docentes.php?erro=' . urlencode($e->getMessage()));
            exit;
        }
    }

    /**
     * Download do Modelo CSV de Exemplo
     */
    public function baixarModeloCsv(): void {
        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if (!$usuarioAtual || $usuarioAtual['tipo'] !== 'ADMIN') {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso restrito ao administrador do sistema.'));
            exit;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="modelo_docentes_uemasul.csv"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM para abrir com acentuação correta no Excel
        echo Docente::gerarCsvExemplo();
        exit;
    }
}

