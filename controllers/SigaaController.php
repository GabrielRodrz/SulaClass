<?php
/**
 * ==============================================================================
 * Controller: SigaaController
 * Endpoints AJAX para integração do SIGAA com o SulaClass
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/sigaa_database.php';
require_once dirname(__DIR__) . '/models/SigaaIntegracao.php';
require_once dirname(__DIR__) . '/models/Docente.php';

class SigaaController {

    /**
     * Responde com JSON padronizado
     */
    private function responderJson(array $dados, int $statusCode = 200): void {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, no-store, must-revalidate');
        }
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Valida se o usuário tem permissão de docente ou administrador
     */
    private function validarPermissaoDocente(): array {
        $usuario = $_SESSION['usuario'] ?? null;
        if (!$usuario || !Docente::podeCriarTurmas($usuario)) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'Acesso não autorizado. Apenas docentes e administradores podem consultar turmas do SIGAA.'
            ], 403);
        }
        return $usuario;
    }

    /**
     * Retorna o status da conexão e período vigente
     */
    public function status(): void {
        $this->validarPermissaoDocente();

        $disponivel = SigaaDatabase::isDisponivel();
        if (!$disponivel) {
            $this->responderJson([
                'sucesso' => false,
                'sigaa_online' => false,
                'mensagem' => 'Banco de dados do SIGAA temporariamente inacessível.',
                'erro' => SigaaDatabase::getUltimoErro()
            ]);
        }

        $periodo = SigaaIntegracao::getPeriodoVigente();

        $this->responderJson([
            'sucesso' => true,
            'sigaa_online' => true,
            'periodo' => $periodo
        ]);
    }

    /**
     * Retorna as turmas do docente logado para o período vigente do SIGAA
     */
    public function minhasTurmas(): void {
        $usuario = $this->validarPermissaoDocente();

        if (!SigaaDatabase::isDisponivel()) {
            $this->responderJson([
                'sucesso' => false,
                'sigaa_online' => false,
                'mensagem' => 'Banco de dados do SIGAA temporariamente inacessível. Você pode criar sua turma livremente no modo manual.',
                'turmas' => []
            ]);
        }

        $periodo = SigaaIntegracao::getPeriodoVigente();
        $email = $usuario['email'];
        $cpf = $usuario['cpf'] ?? null;
        $ehAdmin = ($usuario['tipo'] === 'ADMIN');

        // Se for ADMIN e não filtrou por docente específico, lista todas as turmas do período vigente
        if ($ehAdmin && empty($_GET['docente_email'])) {
            $limite = min(100, max(10, (int)($_GET['limite'] ?? 50)));
            $turmas = SigaaIntegracao::pesquisarTurmas('', $periodo['ano'], $periodo['periodo'], $limite);
        } else {
            if ($ehAdmin && !empty($_GET['docente_email'])) {
                $email = trim($_GET['docente_email']);
                $cpf = null;
            }
            $turmas = SigaaIntegracao::buscarTurmasDocente($email, $periodo['ano'], $periodo['periodo'], $cpf);
        }

        $this->responderJson([
            'sucesso' => true,
            'sigaa_online' => true,
            'periodo' => $periodo,
            'email_consultado' => $email,
            'eh_admin' => $ehAdmin,
            'total_turmas' => count($turmas),
            'turmas' => $turmas
        ]);
    }

    /**
     * Pesquisa turmas no período vigente do SIGAA
     */
    public function pesquisar(): void {
        $this->validarPermissaoDocente();

        if (!SigaaDatabase::isDisponivel()) {
            $this->responderJson([
                'sucesso' => false,
                'sigaa_online' => false,
                'mensagem' => 'Banco de dados do SIGAA temporariamente inacessível.',
                'turmas' => []
            ]);
        }

        $termo = trim($_GET['q'] ?? '');
        $periodo = SigaaIntegracao::getPeriodoVigente();
        $limite = min(50, max(5, (int)($_GET['limite'] ?? 30)));

        $turmas = SigaaIntegracao::pesquisarTurmas($termo, $periodo['ano'], $periodo['periodo'], $limite);

        $this->responderJson([
            'sucesso' => true,
            'sigaa_online' => true,
            'periodo' => $periodo,
            'termo' => $termo,
            'total_encontradas' => count($turmas),
            'turmas' => $turmas
        ]);
    }

    /**
     * Retorna os detalhes completos de uma turma no SIGAA (docentes e alunos)
     */
    public function detalhesTurma(): void {
        $this->validarPermissaoDocente();

        $idTurma = (int)($_GET['id'] ?? 0);
        if ($idTurma <= 0) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'ID de turma inválido.'
            ], 400);
        }

        if (!SigaaDatabase::isDisponivel()) {
            $this->responderJson([
                'sucesso' => false,
                'sigaa_online' => false,
                'mensagem' => 'Banco de dados do SIGAA temporariamente inacessível.'
            ]);
        }

        $detalhes = SigaaIntegracao::buscarDetalhesTurma($idTurma);
        if (!$detalhes) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'Turma não encontrada no SIGAA.'
            ], 404);
        }

        $this->responderJson([
            'sucesso' => true,
            'sigaa_online' => true,
            'turma' => $detalhes['turma'],
            'docentes' => $detalhes['docentes'],
            'alunos' => $detalhes['alunos'],
            'total_alunos' => $detalhes['total_alunos']
        ]);
    }

    /**
     * Sincroniza alunos de uma turma existente no SulaClass com a lista atualizada do SIGAA
     */
    public function sincronizarTurmaAlunos(): void {
        $usuario = $this->validarPermissaoDocente();

        $turmaId = (int)($_POST['turma_id'] ?? $_GET['turma_id'] ?? 0);
        if ($turmaId <= 0) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'ID de turma inválido.'
            ], 400);
        }

        require_once dirname(__DIR__) . '/models/Turma.php';
        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'Turma não encontrada no SulaClass.'
            ], 404);
        }

        // Valida se o usuário é docente desta turma ou ADMIN
        if (!Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'Você não tem permissão para sincronizar esta turma.'
            ], 403);
        }

        $sigaaIdTurma = (int)($turma['sigaa_id_turma'] ?? 0);
        if ($sigaaIdTurma <= 0) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => 'Esta turma foi criada no modo livre e não possui vínculo direto com uma turma do SIGAA.'
            ], 400);
        }

        if (!SigaaDatabase::isDisponivel()) {
            $this->responderJson([
                'sucesso' => false,
                'sigaa_online' => false,
                'mensagem' => 'Banco de dados do SIGAA temporariamente inacessível.'
            ]);
        }

        $detalhes = SigaaIntegracao::buscarDetalhesTurma($sigaaIdTurma);
        if (!$detalhes) {
            $this->responderJson([
                'sucesso' => false,
                'mensagem' => "Não foi possível localizar a turma #{$sigaaIdTurma} no banco do SIGAA."
            ], 404);
        }

        // Sincroniza alunos e atualiza e-mails caso tenham mudado no SIGAA
        $res = SigaaIntegracao::sincronizarAlunosTurma($turmaId, $detalhes['alunos']);
        $totalAtual = count(Turma::listarAlunos($turmaId));

        $partesMsg = [];
        if (!empty($res['novos_usuarios']) && $res['novos_usuarios'] > 0) {
            $partesMsg[] = "{$res['novos_usuarios']} novo(s) discente(s) adicionado(s)";
        }
        if (!empty($res['emails_atualizados']) && $res['emails_atualizados'] > 0) {
            $partesMsg[] = "{$res['emails_atualizados']} e-mail(s) de discente(s) atualizado(s) conforme o SIGAA";
        }

        if (!empty($partesMsg)) {
            $msg = "Sincronização concluída! " . implode(' e ', $partesMsg) . ".";
        } else {
            $msg = "Sincronização concluída! Todos os {$totalAtual} discentes do SIGAA já estão em dia nesta turma.";
        }

        $this->responderJson([
            'sucesso' => true,
            'sigaa_online' => true,
            'novos_alunos' => $res['novos_usuarios'],
            'emails_atualizados' => $res['emails_atualizados'] ?? 0,
            'total_alunos' => $totalAtual,
            'mensagem' => $msg
        ]);
    }
}

