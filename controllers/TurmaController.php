<?php
/**
 * ==============================================================================
 * Controller: TurmaController
 * Gerencia a criação de turmas, orquestração da RNP e controle de acesso
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';

class TurmaController {

    /**
     * Processa a criação de uma nova turma
     */
    public function criar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/criar_turma.php');
            exit;
        }

        require_once dirname(__DIR__) . '/models/Docente.php';
        $usuario = $_SESSION['usuario'] ?? null;
        if ($usuario && ($usuario['tipo'] ?? '') === 'ALUNO') {
            require_once dirname(__DIR__) . '/models/SigaaIntegracao.php';
            if (SigaaIntegracao::promoverDocenteSeTiverTurmasVigentes($usuario)) {
                $usuario = $_SESSION['usuario'] ?? $usuario;
            }
        }
        if (!$usuario || !Docente::podeCriarTurmas($usuario)) {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Acesso restrito a usuários autorizados para criar turmas.'));
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $salaFisica = trim($_POST['sala_fisica'] ?? '');
        $corTema = $_POST['cor_tema'] ?? 'indigo';
        $tipoProvisionamento = $_POST['tipo_provisionamento'] ?? 'AUTOMATICO_FILA';
        $urlManual = trim($_POST['url_manual'] ?? '');

        // Se for ADMIN, pode selecionar qual professor é o responsável pela turma
        $professorId = (int)$usuario['id'];
        if ($usuario['tipo'] === 'ADMIN' && !empty($_POST['professor_id'])) {
            $professorId = (int)$_POST['professor_id'];
        }

        $origem = $_POST['origem'] ?? 'livre';
        $sigaaIdTurma = (int)($_POST['sigaa_id_turma'] ?? 0);

        // Se a turma estiver sendo criada a partir do SIGAA
        if ($origem === 'sigaa' && $sigaaIdTurma > 0) {
            require_once dirname(__DIR__) . '/models/SigaaIntegracao.php';
            try {
                $resultado = SigaaIntegracao::importarTurmaParaSulaClass($sigaaIdTurma, $professorId, [
                    'nome'                 => $nome,
                    'descricao'            => $descricao,
                    'sala_fisica'          => $salaFisica,
                    'cor_tema'             => $corTema,
                    'tipo_provisionamento' => $tipoProvisionamento,
                    'url_manual'           => $urlManual,
                ]);

                $turmaId = (int)$resultado['turma_id'];
                $totalAlunos = (int)$resultado['total_alunos_importados'];
                $msgSucesso = "Turma criada com sucesso a partir do sistema acadêmico! {$totalAlunos} alunos foram matriculados automaticamente.";
                if (!empty($resultado['ja_existia'])) {
                    $msgSucesso = "Esta turma já havia sido criada no SulaClass. Os {$totalAlunos} alunos foram sincronizados com sucesso!";
                }

                header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&criada=1&sucesso=' . urlencode($msgSucesso));
                exit;
            } catch (Exception $e) {
                header('Location: ' . BASE_URL . '/criar_turma.php?erro=' . urlencode('Erro ao importar turma: ' . $e->getMessage()));
                exit;
            }
        }

        if (empty($nome)) {
            header('Location: ' . BASE_URL . '/criar_turma.php?erro=' . urlencode('O nome da disciplina é obrigatório.'));
            exit;
        }

        try {
            $turmaId = Turma::criar([
                'nome'                 => $nome,
                'descricao'            => $descricao,
                'sala_fisica'          => $salaFisica,
                'cor_tema'             => $corTema,
                'professor_id'         => $professorId,
                'tipo_provisionamento' => $tipoProvisionamento,
                'url_manual'           => $urlManual
            ]);

            header('Location: ' . BASE_URL . '/turma.php?id=' . $turmaId . '&criada=1');
            exit;

        } catch (Exception $e) {
            header('Location: ' . BASE_URL . '/criar_turma.php?erro=' . urlencode('Erro ao cadastrar turma: ' . $e->getMessage()));
            exit;
        }
    }

    /**
     * Processa a entrada na turma por código (Participar da turma)
     * Rota: POST /participar_turma.php
     */
    public function participar(): void {
        $usuario = $_SESSION['usuario'] ?? null;
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_POST['ajax']));

        if (!$usuario) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['sucesso' => false, 'mensagem' => 'Sessão expirada. Faça login novamente.']);
                exit;
            }
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }

        $codigo = trim($_POST['codigo'] ?? $_GET['codigo'] ?? '');

        if (empty($codigo)) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['sucesso' => false, 'mensagem' => 'Por favor, digite o código da turma.']);
                exit;
            }
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Por favor, digite o código da turma.'));
            exit;
        }

        $resultado = Turma::entrarComCodigo($codigo, (int)$usuario['id'], $usuario['tipo']);

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            if ($resultado['sucesso']) {
                $resultado['redirect_url'] = BASE_URL . '/turma.php?id=' . $resultado['turma_id'] . '&sucesso=' . urlencode($resultado['mensagem']);
            }
            echo json_encode($resultado);
            exit;
        }

        if ($resultado['sucesso']) {
            header('Location: ' . BASE_URL . '/turma.php?id=' . $resultado['turma_id'] . '&sucesso=' . urlencode($resultado['mensagem']));
            exit;
        } else {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode($resultado['mensagem']));
            exit;
        }
    }

    /**
     * Abre ou fecha a sala de aula para os alunos (Toggle do Professor)
     */
    public function alternarStatusSala(): void {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Método inválido']);
            exit;
        }

        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_POST['turma_id'] ?? 0);
        $aberta = (int)($_POST['aberta'] ?? 0);

        if (!$turmaId) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'ID da turma não informado']);
            exit;
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Turma não encontrada']);
            exit;
        }

        // Validar se o usuário é docente desta turma (titular ou co-docente) ou admin
        if (!$usuario || !Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Você não tem permissão para alterar esta sala']);
            exit;
        }

        $sucesso = Turma::alternarSalaAberta($turmaId, (bool)$aberta);

        echo json_encode([
            'sucesso'     => $sucesso,
            'sala_aberta' => $aberta,
            'mensagem'    => $aberta ? 'A sala foi aberta para os alunos!' : 'A sala foi fechada para os alunos.'
        ]);
        exit;
    }

    /**
     * Endpoint AJAX consumido pelo frontend para polling de status da sala RNP
     * Chamado a cada 3 segundos enquanto rnp_status = 'PROVISIONANDO'
     */
    public function statusSalaJson(): void {
        header('Content-Type: application/json; charset=utf-8');

        $turmaId = (int)($_GET['turma_id'] ?? 0);
        if (!$turmaId) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'ID inválido']);
            exit;
        }

        $status = Turma::obterStatusSala($turmaId);
        if (!$status) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Turma não encontrada']);
            exit;
        }

        echo json_encode([
            'sucesso'              => true,
            'turma_id'             => $status['id'],
            'rnp_status'           => $status['rnp_status'],
            'rnp_url'              => $status['rnp_url'],
            'rnp_moderator_pin'    => $status['rnp_moderator_pin'],
            'sala_aberta'          => (int)$status['sala_aberta'],
            'rnp_em_aula'          => (int)($status['rnp_em_aula'] ?? 0),
            'rnp_erro_msg'         => $status['rnp_erro_msg'],
            'tipo_provisionamento' => $status['tipo_provisionamento']
        ]);
        exit;
    }

    /**
     * Atualização do link manual caso o professor deseje substituir
     */
    public function salvarLinkManual(): void {
        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_POST['turma_id'] ?? 0);
        $url = trim($_POST['rnp_url'] ?? '');

        if (!$turmaId || empty($url)) {
            header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=Link+invalido");
            exit;
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma || !$usuario || !Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
            header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=Acesso+negado");
            exit;
        }

        Turma::atualizarManual($turmaId, $url);
        header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&sucesso=Link+manual+salvo");
        exit;
    }

    /**
     * Processa a edição dos dados da turma
     */
    public function editar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_POST['turma_id'] ?? 0);

        if (!$turmaId) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma || !$usuario || !Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
            header('Location: ' . BASE_URL . "/turma.php?id={$turmaId}&erro=" . urlencode('Acesso negado. Apenas docentes desta turma podem editá-la.'));
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $salaFisica = trim($_POST['sala_fisica'] ?? '');
        $corTema = $_POST['cor_tema'] ?? 'emerald';

        $origem = trim($_POST['origem'] ?? 'turma');

        if (empty($nome)) {
            $destErro = ($origem === 'index') ? BASE_URL . '/index.php' : BASE_URL . "/turma.php?id={$turmaId}";
            header('Location: ' . $destErro . '?erro=' . urlencode('O nome da disciplina é obrigatório.'));
            exit;
        }

        $dadosAtualizacao = [
            'nome'        => $nome,
            'descricao'   => $descricao,
            'sala_fisica' => $salaFisica,
            'cor_tema'    => $corTema
        ];

        // Se for ADMIN, pode alterar o docente responsável pela turma
        if ($usuario['tipo'] === 'ADMIN' && !empty($_POST['professor_id'])) {
            $dadosAtualizacao['professor_id'] = (int)$_POST['professor_id'];
        }

        Turma::atualizar($turmaId, $dadosAtualizacao);

        $destSucesso = ($origem === 'index') ? BASE_URL . '/index.php' : BASE_URL . "/turma.php?id={$turmaId}";
        header('Location: ' . $destSucesso . '?sucesso=' . urlencode('Informações da turma atualizadas com sucesso!'));
        exit;
    }

    /**
     * Processa o arquivamento da turma
     */
    public function arquivar(): void {
        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_POST['turma_id'] ?? $_GET['id'] ?? 0);

        if (!$turmaId) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma || !$usuario || (!Turma::isTitular($turmaId, (int)$usuario['id']) && $usuario['tipo'] !== 'ADMIN')) {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Você não tem permissão para arquivar esta turma. Apenas o docente titular ou administrador pode arquivá-la.'));
            exit;
        }

        Turma::arquivar($turmaId);
        header('Location: ' . BASE_URL . '/index.php?sucesso=' . urlencode("A turma '{$turma['nome']}' foi arquivada. Todas as atividades associadas foram removidas dos painéis. Ela será excluída permanentemente em 30 dias caso não seja restaurada."));
        exit;
    }

    /**
     * Processa a restauração da turma arquivada
     */
    public function restaurar(): void {
        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_POST['turma_id'] ?? $_GET['id'] ?? 0);

        if (!$turmaId) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma || !$usuario || (!Turma::isTitular($turmaId, (int)$usuario['id']) && $usuario['tipo'] !== 'ADMIN')) {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Você não tem permissão para restaurar esta turma.'));
            exit;
        }

        Turma::restaurar($turmaId);
        header('Location: ' . BASE_URL . '/index.php?sucesso=' . urlencode("A turma '{$turma['nome']}' foi restaurada e está ativa novamente!"));
        exit;
    }

    /**
     * Processa a exclusão da turma (limpa do banco e remove todos os arquivos físicos)
     */
    public function excluir(): void {
        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_POST['turma_id'] ?? $_GET['id'] ?? 0);

        if (!$turmaId) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma || !$usuario || (!Turma::isTitular($turmaId, (int)$usuario['id']) && $usuario['tipo'] !== 'ADMIN')) {
            header('Location: ' . BASE_URL . '/index.php?erro=' . urlencode('Você não tem permissão para excluir esta turma. Apenas o docente titular ou administrador pode excluí-la.'));
            exit;
        }

        Turma::excluirDefinitivamenteComArquivos($turmaId);
        header('Location: ' . BASE_URL . '/index.php?sucesso=' . urlencode("A turma '{$turma['nome']}' e todos os seus arquivos físicos foram excluídos definitivamente do servidor."));
        exit;
    }
}

