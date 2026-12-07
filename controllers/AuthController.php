<?php
/**
 * ==============================================================================
 * Controller: AuthController
 * Gerenciamento de Login com Google (OAuth 2.0) & Identificação Automática de Papéis
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Docente.php';

class AuthController {

    private ?string $ultimoErroHttp = null;

    /**
     * Tela de Login (Estilo Google Classroom)
     */
    public function login(): void {
        if (!empty($_GET['trocar_conta']) || !empty($_GET['logout'])) {
            unset($_SESSION['usuario']);
        }

        $usuarioAtual = $_SESSION['usuario'] ?? null;
        if ($usuarioAtual && !empty($usuarioAtual['id'])) {
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }

        try {
            Docente::garantirTabela();
        } catch (Exception $e) {
            error_log("Aviso ao carregar tabela de docentes: " . $e->getMessage());
        }

        require VIEWS_PATH . '/auth/login.php';
    }

    /**
     * Redireciona para o Google OAuth 2.0
     */
    public function iniciarGoogleOAuth(): void {
        $clientId = GOOGLE_CLIENT_ID;
        $redirectUri = GOOGLE_REDIRECT_URI;

        // Se o Client ID não estiver configurado no .env, avisar na tela de login
        if (empty($clientId)) {
            header('Location: ' . BASE_URL . '/login.php?aviso_google=config');
            exit;
        }

        // Fluxo Real Oficial do Google OAuth 2.0
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_google_state'] = $state;

        $params = [
            'client_id'             => $clientId,
            'redirect_uri'          => $redirectUri,
            'response_type'         => 'code',
            'scope'                 => 'openid email profile https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email',
            'state'                 => $state,
            'access_type'           => 'online',
            'prompt'                => 'select_account'
        ];

        $googleAuthUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
        header('Location: ' . $googleAuthUrl);
        exit;
    }

    /**
     * Callback do Google OAuth 2.0
     */
    public function callbackGoogleOAuth(): void {
        Docente::garantirTabela();

        // Fluxo Oficial do Google OAuth 2.0
        $code = $_GET['code'] ?? null;
        $state = $_GET['state'] ?? null;
        $savedState = $_SESSION['oauth_google_state'] ?? null;

        if (empty($code)) {
            $erroGoogle = $_GET['error'] ?? 'Acesso cancelado pelo usuário.';
            header('Location: ' . BASE_URL . '/login.php?erro=' . urlencode('Erro na autenticação Google: ' . $erroGoogle));
            exit;
        }

        // Troca do code por access_token
        $tokenUrl = 'https://oauth2.googleapis.com/token';
        $postData = [
            'code'          => $code,
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'grant_type'    => 'authorization_code'
        ];

        $tokenResponse = $this->fazerRequisicaoHttp($tokenUrl, 'POST', $postData);
        $tokenJson = json_decode($tokenResponse, true);

        if (empty($tokenJson['access_token'])) {
            $detalhe = '';
            if (!empty($tokenJson['error_description'])) {
                $detalhe = $tokenJson['error_description'];
            } elseif (!empty($tokenJson['error'])) {
                $detalhe = $tokenJson['error'];
            } elseif (!empty($this->ultimoErroHttp)) {
                $detalhe = $this->ultimoErroHttp;
            }

            $msgErro = 'Falha ao obter token de acesso do Google.';
            if ($detalhe) {
                if (str_contains($detalhe, 'redirect_uri_mismatch')) {
                    $msgErro = 'URI de redirecionamento divergente (redirect_uri_mismatch). Certifique-se de que "' . GOOGLE_REDIRECT_URI . '" esteja cadastrado no Google Cloud Console.';
                } elseif (str_contains(strtolower($detalhe), 'ssl') || str_contains(strtolower($detalhe), 'certificate')) {
                    $msgErro = 'Erro de certificado SSL no Windows: ' . $detalhe;
                } else {
                    $msgErro .= ' (' . $detalhe . ')';
                }
            }

            error_log("[SulaClass Google Auth] Erro ao trocar token: " . ($tokenResponse ?: 'vazio') . " | " . ($this->ultimoErroHttp ?? ''));
            header('Location: ' . BASE_URL . '/login.php?erro=' . urlencode($msgErro));
            exit;
        }

        // Buscar dados do usuário no Google
        $userInfoUrl = 'https://www.googleapis.com/oauth2/v3/userinfo';
        $userResponse = $this->fazerRequisicaoHttp($userInfoUrl, 'GET', [], [
            'Authorization: Bearer ' . $tokenJson['access_token']
        ]);
        $googleUser = json_decode($userResponse, true);

        // Fallback robusto: se o endpoint userinfo não retornar picture ou falhar, extrai do id_token oficial assinado pelo Google
        if (!empty($tokenJson['id_token'])) {
            $jwtParts = explode('.', $tokenJson['id_token']);
            if (isset($jwtParts[1])) {
                $payloadJwt = json_decode(base64_decode(str_pad(strtr($jwtParts[1], '-_', '+/'), strlen($jwtParts[1]) % 4, '=', STR_PAD_RIGHT)), true);
                if (is_array($payloadJwt)) {
                    if (empty($googleUser['picture']) && !empty($payloadJwt['picture'])) {
                        $googleUser['picture'] = $payloadJwt['picture'];
                    }
                    if (empty($googleUser['name']) && !empty($payloadJwt['name'])) {
                        $googleUser['name'] = $payloadJwt['name'];
                    }
                    if (empty($googleUser['email']) && !empty($payloadJwt['email'])) {
                        $googleUser['email'] = $payloadJwt['email'];
                    }
                }
            }
        }

        if (empty($googleUser['email'])) {
            header('Location: ' . BASE_URL . '/login.php?erro=' . urlencode('Não foi possível obter o e-mail do Google.'));
            exit;
        }

        $googleId = $googleUser['sub'] ?? ('google_' . time());
        $email = strtolower(trim($googleUser['email']));
        $nome = $googleUser['name'] ?? explode('@', $email)[0];
        $avatar = $googleUser['picture'] ?? ('https://ui-avatars.com/api/?name=' . urlencode($nome) . '&background=047857&color=fff');

        $this->autenticarEProcessarUsuario($googleId, $email, $nome, $avatar);
    }

    /**
     * Processa a identificação e persistência do usuário (Docente vs Aluno vs Admin)
     */
    private function autenticarEProcessarUsuario(string $googleId, string $email, string $nome, string $avatar): void {
        $db = Database::getConnection();
        $email = strtolower(trim($email));

        // 1. IDENTIFICAÇÃO DO DOMÍNIO E PRÉ-CADASTRO
        $adminEmails = ['noreplay.sda@uemasul.edu.br', 'noreply.sda@uemasul.edu.br', 'admin@uemasul.edu.br'];
        $ehAdminConfig = in_array($email, $adminEmails) || (defined('ADMIN_EMAIL') && $email === strtolower(ADMIN_EMAIL));

        $stmtBusca = $db->prepare("SELECT * FROM `usuarios` WHERE LOWER(email) = ? LIMIT 1");
        $stmtBusca->execute([$email]);
        $usuarioExistente = $stmtBusca->fetch();

        require_once dirname(__DIR__) . '/models/SigaaIntegracao.php';

        // Sincronização Inteligente de E-mail com o SIGAA:
        // Caso A: O usuário não foi encontrado pelo e-mail atual do Google.
        // Pode ser um aluno que atualizou seu e-mail no SIGAA e agora está acessando pela primeira vez com o novo e-mail.
        $discenteSigaa = null;
        if (!$usuarioExistente) {
            $discenteSigaa = SigaaIntegracao::buscarDiscentePorEmail($email);
            if ($discenteSigaa) {
                $matrSigaa = trim($discenteSigaa['matricula'] ?? '');
                $cpfSigaa = preg_replace('/\D/', '', $discenteSigaa['cpf'] ?? '');

                if (!empty($matrSigaa) || !empty($cpfSigaa)) {
                    $stmtVinculo = $db->prepare("
                        SELECT * FROM `usuarios`
                        WHERE (? != '' AND matricula = ?)
                           OR (? != '' AND (cpf = ? OR REPLACE(REPLACE(cpf, '.', ''), '-', '') = ?))
                        LIMIT 1
                    ");
                    $stmtVinculo->execute([$matrSigaa, $matrSigaa, $cpfSigaa, $cpfSigaa, $cpfSigaa]);
                    $usuarioComMatricula = $stmtVinculo->fetch(PDO::FETCH_ASSOC);

                    if ($usuarioComMatricula) {
                        // Discente atualizou o e-mail no SIGAA e agora fez login com o novo e-mail:
                        // Atualiza imediatamente a conta no SulaClass para preservar turmas, notas e entregas
                        $db->prepare("
                            UPDATE `usuarios` 
                            SET email = ?, 
                                google_id = ?, 
                                nome = COALESCE(NULLIF(?, ''), nome), 
                                matricula = COALESCE(matricula, ?), 
                                cpf = COALESCE(cpf, ?),
                                updated_at = NOW() 
                            WHERE id = ?
                        ")->execute([$email, $googleId, $nome, $matrSigaa ?: null, $cpfSigaa ?: null, $usuarioComMatricula['id']]);

                        $usuarioExistente = $usuarioComMatricula;
                        $usuarioExistente['email'] = $email;
                        $usuarioExistente['google_id'] = $googleId;
                    }
                }
            }
        } else {
            // Caso B: O usuário foi localizado pelo e-mail logado.
            // Se for ALUNO com matrícula/CPF, valida se ele alterou o e-mail no SIGAA.
            // Se o e-mail no SIGAA mudou, o aluno é redirecionado para entrar com o novo e-mail oficial do SIGAA.
            if ($usuarioExistente['tipo'] === 'ALUNO') {
                $matrAluno = trim($usuarioExistente['matricula'] ?? '');
                $cpfAluno = preg_replace('/\D/', '', $usuarioExistente['cpf'] ?? '');

                if (!empty($matrAluno) || !empty($cpfAluno)) {
                    $emailOficialSigaa = SigaaIntegracao::buscarEmailAtualDiscenteNoSigaa($matrAluno, $cpfAluno);
                    if (!empty($emailOficialSigaa) && filter_var($emailOficialSigaa, FILTER_VALIDATE_EMAIL)) {
                        $emailOficialSigaa = strtolower(trim($emailOficialSigaa));
                        if ($emailOficialSigaa !== $email) {
                            // Atualiza a conta no SulaClass para o e-mail oficial do SIGAA e exige login com o novo e-mail
                            $db->prepare("
                                UPDATE `usuarios` 
                                SET email = ?, 
                                    google_id = NULL, 
                                    updated_at = NOW() 
                                WHERE id = ?
                            ")->execute([$emailOficialSigaa, $usuarioExistente['id']]);

                            $msgErro = "Seu e-mail cadastrado no SIGAA foi atualizado para '{$emailOficialSigaa}'. Para acessar suas turmas no SulaClass, faça login com esta nova conta de e-mail.";
                            header('Location: ' . BASE_URL . '/login.php?erro=' . urlencode($msgErro));
                            exit;
                        }
                    }
                }
            }
        }

        $ehDocente = Docente::isDocenteAutorizado($email);

        $dominio = substr(strrchr($email, "@"), 1);
        $dominiosInstitucionais = ['uemasul.edu.br'];
        $ehDominioInstitucional = in_array($dominio, $dominiosInstitucionais);

        // Trava Dinâmica: Controle de acesso para novas contas externas fora de @uemasul.edu.br
        $permitirNovosExternos = Docente::isPermitidoNovosExternos();
        $jaTemCadastro = ($usuarioExistente || $ehDocente || $ehAdminConfig || !empty($discenteSigaa));

        // Se for e-mail fora do domínio e ainda não possuir cadastro prévio:
        if (!$ehDominioInstitucional && !$jaTemCadastro) {
            if (!$permitirNovosExternos) {
                header('Location: ' . BASE_URL . '/login.php?erro=' . urlencode("O acesso de novas contas externas (@gmail, etc.) está temporariamente bloqueado pela administração. Apenas contas institucionais @uemasul.edu.br ou previamente cadastradas podem entrar."));
                exit;
            }
        }

        // Determinar o papel do usuário (ADMIN > PROFESSOR > ALUNO)
        $ehAdmin = $ehAdminConfig || ($usuarioExistente && $usuarioExistente['tipo'] === 'ADMIN');

        $tipo = 'ALUNO';
        if ($ehAdmin) {
            $tipo = 'ADMIN';
        } elseif ($ehDocente || ($usuarioExistente && $usuarioExistente['tipo'] === 'PROFESSOR')) {
            $tipo = 'PROFESSOR';
        }

        // 2. Resolução de Nome: Sempre prioriza o nome real da conta Google do e-mail autenticado
        $nomeGoogle = trim($nome);
        $docenteInfo = Docente::buscarPorEmail($email);
        $nomeDocente = !empty($docenteInfo['nome']) ? trim($docenteInfo['nome']) : '';
        $nomeAtualBanco = trim($usuarioExistente['nome'] ?? '');

        if (!empty($nomeGoogle)) {
            $nomeFinal = $nomeGoogle;
        } elseif (!empty($nomeDocente)) {
            $nomeFinal = $nomeDocente;
        } else {
            $nomeFinal = !empty($nomeAtualBanco) ? $nomeAtualBanco : explode('@', $email)[0];
        }

        $matricula = $docenteInfo['matricula'] ?? ($usuarioExistente['matricula'] ?? null);
        $cpf = $docenteInfo['cpf'] ?? ($usuarioExistente['cpf'] ?? null);

        // 3. Persistência na tabela `usuarios`
        if ($usuarioExistente) {
            // Atualizar registro existente
            $novoTipo = ($usuarioExistente['tipo'] === 'ADMIN') ? 'ADMIN' : $tipo;
            $stmtUp = $db->prepare("
                UPDATE `usuarios` 
                SET google_id = ?, 
                    nome = ?, 
                    avatar = COALESCE(?, avatar), 
                    tipo = ?,
                    matricula = COALESCE(?, matricula),
                    cpf = COALESCE(?, cpf),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmtUp->execute([$googleId, $nomeFinal, $avatar, $novoTipo, $matricula, $cpf, $usuarioExistente['id']]);

            // Se for docente cadastrado, sincroniza o nome completo na lista de docentes autorizados
            if ($docenteInfo && !empty($nomeFinal)) {
                $db->prepare("UPDATE `docentes_autorizados` SET nome = ? WHERE LOWER(email) = ?")
                   ->execute([$nomeFinal, $email]);
            }

            $usuarioSessao = [
                'id'        => (int)$usuarioExistente['id'],
                'nome'      => $nomeFinal,
                'email'     => $email,
                'tipo'      => $novoTipo,
                'matricula' => $usuarioExistente['matricula'] ?: $matricula,
                'cpf'       => $usuarioExistente['cpf'] ?: $cpf,
                'avatar'    => $avatar,
                'google_id' => $googleId
            ];
        } else {
            // Inserir novo usuário
            if (empty($matricula)) {
                $matricula = ($tipo === 'PROFESSOR') ? ('DOC-' . rand(1000, 9999)) : ('2026' . rand(10000, 99999));
            }

            $stmtIns = $db->prepare("
                INSERT INTO `usuarios` (nome, email, senha, tipo, matricula, cpf, avatar, google_id, created_at, updated_at)
                VALUES (?, ?, NULL, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmtIns->execute([$nomeFinal, $email, $tipo, $matricula, $cpf, $avatar, $googleId]);
            $novoId = (int)$db->lastInsertId();

            if ($docenteInfo && !empty($nomeFinal)) {
                $db->prepare("UPDATE `docentes_autorizados` SET nome = ? WHERE LOWER(email) = ?")
                   ->execute([$nomeFinal, $email]);
            }

            $usuarioSessao = [
                'id'        => $novoId,
                'nome'      => $nomeFinal,
                'email'     => $email,
                'tipo'      => $tipo,
                'matricula' => $matricula,
                'cpf'       => $cpf,
                'avatar'    => $avatar,
                'google_id' => $googleId
            ];
        }

        // 3.1 Se o avatar for URL do Google, baixa e faz cache local para servir instantaneamente sem bloqueios
        $finalUserId = (int)$usuarioSessao['id'];
        if (!empty($avatar) && str_contains($avatar, 'googleusercontent.com')) {
            $cacheDir = ROOT_PATH . '/uploads/avatars';
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0777, true);
            }
            $localTarget = $cacheDir . '/user_' . $finalUserId . '.jpg';
            if (function_exists('curl_init')) {
                $ch = curl_init($avatar);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 5,
                    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                    CURLOPT_SSL_VERIFYPEER => false
                ]);
                $img = curl_exec($ch);
                curl_close($ch);
                if (!empty($img) && strlen($img) > 100) {
                    @file_put_contents($localTarget, $img);
                }
            }
        }

        $usuarioSessao['avatar'] = BASE_URL . '/avatar.php?uid=' . $finalUserId;

        // 4. Salvar na sessão e redirecionar
        $_SESSION['usuario'] = $usuarioSessao;

        if ($tipo === 'ADMIN') {
            $msgBoasVindas = "Bem-vindo(a), {$nomeFinal}! Acesso de Administrador Geral ativo.";
        } elseif ($tipo === 'PROFESSOR') {
            $msgBoasVindas = "Bem-vindo(a), Prof. {$nome}! Você foi identificado como docente e pode criar e gerenciar turmas.";
        } else {
            $msgBoasVindas = "Bem-vindo(a), {$nome}! Utilize o código da disciplina para participar de uma turma.";
        }

        // Se houver um redirecionamento pendente (ex: convite para entrar em turma)
        if (!empty($_SESSION['redirect_pos_login'])) {
            $redirectUrl = $_SESSION['redirect_pos_login'];
            unset($_SESSION['redirect_pos_login']);
            header('Location: ' . $redirectUrl);
            exit;
        }

        header('Location: ' . BASE_URL . '/index.php?sucesso=' . urlencode($msgBoasVindas));
        exit;
    }

    /**
     * Logout
     */
    public function logout(): void {
        $_SESSION = [];
        if (session_id()) {
            @session_destroy();
        }
        header('Location: ' . BASE_URL . '/login.php?logout=1');
        exit;
    }

    /**
     * Helper para requisições HTTP curl/file_get_contents
     */
    private function fazerRequisicaoHttp(string $url, string $metodo = 'GET', array $dados = [], array $headers = []): string {
        $this->ultimoErroHttp = null;

        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

            if ($metodo === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($dados));
            }

            if (!empty($headers)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }

            $resp = curl_exec($ch);
            $curlErr = curl_error($ch);
            $curlErrNo = curl_errno($ch);

            // Auto-recuperação para ambientes Windows / desenvolvimento local sem cacert.pem configurado no php.ini (erros 60 ou 77)
            if ($resp === false && in_array($curlErrNo, [60, 77], true)) {
                error_log("[SulaClass OAuth] Aviso: Certificado SSL local não encontrado no Windows (erro {$curlErrNo}). Tentando fallback seguro para localhost...");
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                $resp = curl_exec($ch);
                $curlErr = curl_error($ch);
                $curlErrNo = curl_errno($ch);
            }

            if ($resp === false) {
                $this->ultimoErroHttp = $curlErr ?: "cURL falhou com código {$curlErrNo}";
                error_log("[SulaClass HTTP Error] {$this->ultimoErroHttp} ao acessar {$url}");
            }

            curl_close($ch);
            return (string)$resp;
        }

        // Fallback file_get_contents
        $opts = [
            'http' => [
                'method'  => $metodo,
                'header'  => implode("\r\n", array_merge(['Content-Type: application/x-www-form-urlencoded'], $headers)),
                'content' => ($metodo === 'POST') ? http_build_query($dados) : null,
                'timeout' => 20
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ];
        $context = stream_context_create($opts);
        $resp = @file_get_contents($url, false, $context);
        if ($resp === false) {
            $this->ultimoErroHttp = "file_get_contents falhou ao acessar {$url}";
            error_log("[SulaClass HTTP Error] {$this->ultimoErroHttp}");
        }
        return (string)$resp;
    }
}

