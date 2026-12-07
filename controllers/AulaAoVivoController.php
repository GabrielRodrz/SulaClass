<?php
/**
 * ==============================================================================
 * Controller: AulaAoVivoController
 * "Porteiro Inteligente" & Registro Automático de Presença
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/Frequencia.php';

class AulaAoVivoController {

    /**
     * Ponto de entrada do Porteiro Inteligente
     * Rota: entrar_aula.php?turma_id=X
     */
    public function entrar(): void {
        $usuario = $_SESSION['usuario'] ?? null;
        $turmaId = (int)($_GET['turma_id'] ?? 0);

        if (!$usuario || empty($usuario['id'])) {
            header('Location: ' . BASE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }

        // Sincronizar sempre os dados mais recentes da conta logada a partir do banco de dados
        $db = Database::getConnection();
        $stmtUser = $db->prepare("SELECT id, nome, email, tipo, avatar FROM usuarios WHERE id = ? LIMIT 1");
        $stmtUser->execute([(int)$usuario['id']]);
        $usuarioDb = $stmtUser->fetch(PDO::FETCH_ASSOC);
        if ($usuarioDb) {
            $_SESSION['usuario']['nome']  = $usuarioDb['nome'];
            $_SESSION['usuario']['email'] = $usuarioDb['email'];
            $_SESSION['usuario']['tipo']  = $usuarioDb['tipo'];
            $usuario = $_SESSION['usuario'];
        }

        if (!$turmaId) {
            die('Turma inválida.');
        }

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) {
            die('Turma não encontrada no SulaClass.');
        }

        // 1. Verificar se a sala possui URL válida
        if (empty($turma['rnp_url']) || !in_array($turma['rnp_status'], ['ATIVA', 'MANUAL'])) {
            $titulo = "Sala em Provisionamento";
            $mensagem = "A sala virtual da RNP ainda está sendo preparada pelo nosso robô. Por favor, aguarde alguns instantes.";
            require VIEWS_PATH . '/aula/aguardando.php';
            exit;
        }

        $isProfessor = Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo']);

        // 2. Se for Professor/Moderador ou Admin: gera sessão direta assinada de Moderador na RNP
        //    com o nome real da conta logada, iniciando a sala automaticamente para os alunos.
        if ($isProfessor) {
            Turma::alternarSalaAberta($turmaId, true);

            $urlModerador = Turma::gerarUrlModeradorDiretaRnp(
                $turma,
                $usuario['nome'] ?? 'Docente UEMASUL',
                $usuario['email'] ?? ''
            );

            if (!empty($urlModerador)) {
                header("Location: " . $urlModerador, true, 302);
                exit;
            }

            // Fallback seguro caso seja link externo ou falha de rede: garante atualização do nome na sessão convidado
            $destinoDocenteFallback = self::gerarUrlConvidadoRnp(
                $turma['rnp_url'],
                $usuario['nome'] ?? 'Docente UEMASUL',
                $usuario['email'] ?? '',
                $turma['rnp_comunidade_id'] ?? null
            );

            header("Location: " . $destinoDocenteFallback, true, 302);
            exit;
        }

        // 3. Se for Aluno: Registra presença e redireciona para a sala no ConferênciaWeb RNP com o nome real do aluno.
        //    O ConferênciaWeb RNP só libera o botão "Entrar" para o aluno quando o professor tiver iniciado a conferência.
        Frequencia::registrarPresenca(
            $turmaId,
            $usuario['id'],
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Navegador Web'
        );

        // 4. Redirecionar Discente como Convidado com Nome e E-mail Institucional Pré-preenchidos
        $urlDestinoAluno = self::gerarUrlConvidadoRnp(
            $turma['rnp_url'],
            $usuario['nome'] ?? 'Discente UEMASUL',
            $usuario['email'] ?? '',
            $turma['rnp_comunidade_id'] ?? null
        );

        header("Location: " . $urlDestinoAluno, true, 302);
        exit;
    }

    /**
     * Gera a URL do ConferênciaWeb (RNP) configurada para entrada direta como convidado,
     * preenchendo automaticamente o Nome e o E-mail institucional do discente.
     */
    public static function gerarUrlConvidadoRnp(string $rnpUrl, string $nome, string $email, ?string $comunidadeId = null): string {
        $parsed = parse_url($rnpUrl);
        $host = strtolower($parsed['host'] ?? '');

        // Se não for sala hospedada no ConferênciaWeb da RNP, mantém a URL original (ex: link externo Meet/Zoom)
        if (!str_contains($host, 'conferenciaweb.rnp.br')) {
            return $rnpUrl;
        }

        $path = trim($parsed['path'] ?? '', '/');
        $parts = !empty($path) ? explode('/', $path) : [];

        // O slug real da sala deve SEMPRE ser extraído prioritariamente da URL configurada ($rnpUrl)
        $slug = !empty($parts) ? end($parts) : ($comunidadeId ?: '');

        if (empty($slug)) {
            return $rnpUrl;
        }

        // Detecta se a sala pertence a uma organização (ex: /uemasul/slug ou /orgs/uemasul/group_rooms/slug)
        $institution = 'uemasul';
        if (count($parts) >= 2) {
            if ($parts[0] === 'orgs' && isset($parts[1])) {
                $institution = $parts[1];
            } elseif (!in_array($parts[0], ['webconf', 'sala', 'conference'])) {
                $institution = $parts[0];
            }
        } elseif (count($parts) === 1 && in_array($parts[0], ['webconf', 'sala', 'conference'])) {
            $institution = null;
        }

        // Monta os parâmetros para submissão automática como convidado no ConferênciaWeb (Mconf / BBB)
        $params = [
            'user' => [
                'name'  => trim($nome),
                'email' => strtolower(trim($email))
            ],
            'show-suggestion' => 'false',
            'commit'          => 'Entrar'
        ];

        if (!empty($institution)) {
            $params['institution_slug'] = $institution;
        }

        return "https://conferenciaweb.rnp.br/conference/rooms/{$slug}/invite?" . http_build_query($params);
    }

    /**
     * Endpoint AJAX para a Sala de Espera do aluno saber se o professor acabou de abrir a sala
     */
    public function verificarAberturaAjax(): void {
        header('Content-Type: application/json; charset=utf-8');
        $turmaId = (int)($_GET['turma_id'] ?? 0);
        
        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) {
            echo json_encode(['aberta' => false]);
            exit;
        }

        echo json_encode([
            'aberta' => (bool)$turma['sala_aberta'],
            'url'    => BASE_URL . '/entrar_aula.php?turma_id=' . $turmaId
        ]);
        exit;
    }
}

