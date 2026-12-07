<?php
/**
 * ==============================================================================
 * Model / Service: NotificacaoService
 * Sistema de Notificações por E-mail para Alunos do SulaClass
 * Suporte a Socket SMTP com TLS/SSL, Google Workspace, Mail() nativo e Logs
 * ==============================================================================
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Turma.php';

class NotificacaoService {

    private static bool $tabelaVerificada = false;

    /**
     * Garante a criação da tabela notificacoes_email no MariaDB
     */
    public static function garantirTabela(): void {
        if (self::$tabelaVerificada) return;

        try {
            $db = Database::getConnection();
            $db->exec("
                CREATE TABLE IF NOT EXISTS `notificacoes_email` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `turma_id` INT UNSIGNED NOT NULL,
                    `usuario_id` INT UNSIGNED NULL COMMENT 'ID do discente destinatário',
                    `destinatario_nome` VARCHAR(150) NOT NULL,
                    `destinatario_email` VARCHAR(191) NOT NULL,
                    `tipo` VARCHAR(50) NOT NULL,
                    `titulo` VARCHAR(255) NOT NULL,
                    `conteudo_resumo` TEXT NULL,
                    `status` VARCHAR(30) NOT NULL DEFAULT 'SIMULADO',
                    `erro_msg` TEXT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`turma_id`) REFERENCES `turmas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                    INDEX `idx_notif_turma` (`turma_id`),
                    INDEX `idx_notif_email` (`destinatario_email`),
                    INDEX `idx_notif_tipo` (`tipo`),
                    INDEX `idx_notif_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            self::$tabelaVerificada = true;
        } catch (Exception $e) {
            error_log("Erro ao garantir tabela notificacoes_email: " . $e->getMessage());
        }
    }

    /**
     * Envia um e-mail com fallback inteligente (SMTP Socket -> Mail() nativo -> Registro Simulado)
     */
    public static function enviarEmail(
        string $destinatarioEmail,
        string $destinatarioNome,
        string $assunto,
        string $corpoHtml,
        ?string $corpoTexto = null,
        int $turmaId = 0,
        ?int $usuarioId = null,
        string $tipo = 'AVISO'
    ): array {
        self::garantirTabela();
        $destinatarioEmail = strtolower(trim($destinatarioEmail));
        $corpoTexto = $corpoTexto ?: strip_tags(str_replace(['<br>', '<br/>', '<p>', '</p>'], ["\n", "\n", "\n", "\n"], $corpoHtml));

        if (!filter_var($destinatarioEmail, FILTER_VALIDATE_EMAIL)) {
            return ['sucesso' => false, 'status' => 'ERRO', 'mensagem' => "E-mail inválido: '{$destinatarioEmail}'"];
        }

        $driver = defined('MAIL_DRIVER') ? strtolower(MAIL_DRIVER) : 'smtp';
        $smtpUser = defined('MAIL_SMTP_USER') ? trim(MAIL_SMTP_USER) : '';
        $smtpPass = defined('MAIL_SMTP_PASS') ? trim(MAIL_SMTP_PASS) : '';

        $status = 'SIMULADO';
        $erroMsg = null;
        $sucesso = true;

        // Se o driver for explicitamente 'log' ou se as credenciais SMTP estiverem vazias:
        // opera em modo de Simulação/Auditoria Segura (não trava a requisição)
        if ($driver === 'log' || (empty($smtpUser) && empty($smtpPass))) {
            $status = 'SIMULADO';
            self::registrarLogArquivo($destinatarioEmail, $assunto, "Envio Simulado (SMTP não configurado no .env)");
        } elseif ($driver === 'mail') {
            // Tentativa via mail() nativo do PHP
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM_EMAIL . ">\r\n";
            $enviou = @mail($destinatarioEmail, $assunto, $corpoHtml, $headers);
            $status = $enviou ? 'ENVIADO' : 'ERRO';
            $sucesso = $enviou;
            if (!$enviou) $erroMsg = "Função mail() nativa retornou falso.";
        } else {
            // Driver SMTP Socket com TLS/SSL
            try {
                self::enviarSmtpSocket($destinatarioEmail, $destinatarioNome, $assunto, $corpoHtml, $corpoTexto);
                $status = 'ENVIADO';
                $sucesso = true;
            } catch (Exception $eSmtp) {
                // Se o SMTP falhar, grava como ERRO e tenta fallback para registro
                $status = 'ERRO';
                $sucesso = false;
                $erroMsg = $eSmtp->getMessage();
                error_log("[NotificacaoService] Falha SMTP para {$destinatarioEmail}: " . $erroMsg);
                self::registrarLogArquivo($destinatarioEmail, $assunto, "ERRO SMTP: " . $erroMsg);
            }
        }

        // Registrar no banco de dados se tiver uma turma vinculada
        if ($turmaId > 0) {
            try {
                $db = Database::getConnection();
                $resumo = mb_substr(trim($corpoTexto), 0, 300);
                $stmt = $db->prepare("
                    INSERT INTO `notificacoes_email` 
                        (turma_id, usuario_id, destinatario_nome, destinatario_email, tipo, titulo, conteudo_resumo, status, erro_msg)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $turmaId, 
                    $usuarioId, 
                    $destinatarioNome, 
                    $destinatarioEmail, 
                    $tipo, 
                    $assunto, 
                    $resumo, 
                    $status, 
                    $erroMsg
                ]);
            } catch (Exception $eDb) {
                error_log("Erro ao gravar notificacao_email no DB: " . $eDb->getMessage());
            }
        }

        return [
            'sucesso'  => $sucesso,
            'status'   => $status,
            'mensagem' => ($status === 'ENVIADO') 
                ? "E-mail enviado com sucesso para {$destinatarioEmail}." 
                : (($status === 'SIMULADO') ? "Notificação registrada em modo simulação." : "Erro: {$erroMsg}")
        ];
    }

    /**
     * Cliente SMTP Socket Puro com TLS/SSL (RFC 5321 & RFC 2045)
     */
    private static function enviarSmtpSocket(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): bool {
        $host = MAIL_SMTP_HOST;
        $port = MAIL_SMTP_PORT;
        $user = MAIL_SMTP_USER;
        $pass = MAIL_SMTP_PASS;
        $secure = strtolower(MAIL_SMTP_SECURE);
        $fromEmail = MAIL_FROM_EMAIL;
        $fromName = MAIL_FROM_NAME;

        $timeout = 15;
        $socketHost = ($secure === 'ssl') ? "ssl://{$host}" : $host;

        $socket = @fsockopen($socketHost, $port, $errno, $errstr, $timeout);
        if (!$socket) {
            throw new Exception("Falha ao conectar no servidor SMTP ({$host}:{$port}): {$errstr} ({$errno})");
        }

        self::lerRespostaSmtp($socket, 220);

        // EHLO Inicial
        fputs($socket, "EHLO " . gethostname() . "\r\n");
        self::lerRespostaSmtp($socket, 250);

        // STARTTLS se for TLS (porta 587)
        if ($secure === 'tls') {
            fputs($socket, "STARTTLS\r\n");
            self::lerRespostaSmtp($socket, 220);

            $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            }
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }

            if (!stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                throw new Exception("Falha ao negociar criptografia TLS com servidor SMTP.");
            }

            fputs($socket, "EHLO " . gethostname() . "\r\n");
            self::lerRespostaSmtp($socket, 250);
        }

        // Autenticação AUTH LOGIN
        if (!empty($user) && !empty($pass)) {
            fputs($socket, "AUTH LOGIN\r\n");
            self::lerRespostaSmtp($socket, 334);

            fputs($socket, base64_encode($user) . "\r\n");
            self::lerRespostaSmtp($socket, 334);

            fputs($socket, base64_encode($pass) . "\r\n");
            self::lerRespostaSmtp($socket, 235);
        }

        // Remetente e Destinatário
        fputs($socket, "MAIL FROM: <{$fromEmail}>\r\n");
        self::lerRespostaSmtp($socket, 250);

        fputs($socket, "RCPT TO: <{$toEmail}>\r\n");
        self::lerRespostaSmtp($socket, 250);

        // Envio do Conteúdo (DATA)
        fputs($socket, "DATA\r\n");
        self::lerRespostaSmtp($socket, 354);

        $boundary = "----=_Part_" . md5(uniqid((string)time(), true));
        $headers = [];
        $headers[] = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$fromEmail}>";
        $headers[] = "To: =?UTF-8?B?" . base64_encode($toName) . "?= <{$toEmail}>";
        $headers[] = "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=";
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
        $headers[] = "Date: " . date('r');
        $headers[] = "X-Mailer: SulaClass-Mailer";

        $mensagem = implode("\r\n", $headers) . "\r\n\r\n";
        
        // Versão Texto Puro
        $mensagem .= "--{$boundary}\r\n";
        $mensagem .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $mensagem .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $mensagem .= chunk_split(base64_encode($textBody)) . "\r\n";

        // Versão HTML
        $mensagem .= "--{$boundary}\r\n";
        $mensagem .= "Content-Type: text/html; charset=UTF-8\r\n";
        $mensagem .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $mensagem .= chunk_split(base64_encode($htmlBody)) . "\r\n";
        $mensagem .= "--{$boundary}--\r\n";
        $mensagem .= "\r\n.\r\n";

        fputs($socket, $mensagem);
        self::lerRespostaSmtp($socket, 250);

        fputs($socket, "QUIT\r\n");
        fclose($socket);
        return true;
    }

    /**
     * Valida o código de resposta SMTP
     */
    private static function lerRespostaSmtp($socket, int $codigoEsperado): string {
        $resposta = '';
        while (!feof($socket)) {
            $linha = fgets($socket, 515);
            $resposta .= $linha;
            if (preg_match('/^[0-9]{3}[ ]/', $linha)) {
                break;
            }
        }
        $codigoRecebido = (int)substr($resposta, 0, 3);
        if ($codigoRecebido !== $codigoEsperado) {
            throw new Exception("Erro SMTP (esperado {$codigoEsperado}, recebido {$codigoRecebido}): " . trim($resposta));
        }
        return $resposta;
    }

    /**
     * Escreve no log de e-mails para auditoria
     */
    private static function registrarLogArquivo(string $destinatario, string $assunto, string $status): void {
        $pastaLogs = defined('LOGS_PATH') ? LOGS_PATH : (dirname(__DIR__) . '/logs');
        if (!is_dir($pastaLogs)) {
            @mkdir($pastaLogs, 0777, true);
        }
        $logFile = $pastaLogs . '/notificacoes_email.log';
        $linha = sprintf("[%s] [%s] Para: %s | Assunto: %s\n", date('Y-m-d H:i:s'), $status, $destinatario, $assunto);
        @file_put_contents($logFile, $linha, FILE_APPEND);
    }

    /**
     * Atualiza variáveis no arquivo .env
     */
    public static function salvarConfiguracoesEnv(array $novosValores): bool {
        $caminhoEnv = dirname(__DIR__) . '/.env';
        if (!file_exists($caminhoEnv) || !is_writable($caminhoEnv)) {
            return false;
        }
        $conteudo = file_get_contents($caminhoEnv);
        foreach ($novosValores as $chave => $valor) {
            $valorFormatado = (str_contains((string)$valor, ' ') || str_contains((string)$valor, '#')) 
                ? '"' . addslashes((string)$valor) . '"' 
                : (string)$valor;
            if (preg_match("/^{$chave}=.*/m", $conteudo)) {
                $conteudo = preg_replace("/^{$chave}=.*/m", "{$chave}={$valorFormatado}", $conteudo);
            } else {
                $conteudo .= "\n{$chave}={$valorFormatado}";
            }
        }
        return (bool)file_put_contents($caminhoEnv, $conteudo);
    }

    /**
     * Testa a conexão SMTP e opcionalmente envia um e-mail de teste com diagnóstico detalhado
     */
    public static function testarConexaoSmtp(string $toEmail, ?array $cfg = null): array {
        $host = !empty($cfg['host']) ? $cfg['host'] : (defined('MAIL_SMTP_HOST') ? MAIL_SMTP_HOST : 'smtp.gmail.com');
        $port = !empty($cfg['port']) ? (int)$cfg['port'] : (defined('MAIL_SMTP_PORT') ? (int)MAIL_SMTP_PORT : 587);
        $user = isset($cfg['user']) ? trim($cfg['user']) : (defined('MAIL_SMTP_USER') ? trim(MAIL_SMTP_USER) : '');
        $pass = isset($cfg['pass']) ? trim($cfg['pass']) : (defined('MAIL_SMTP_PASS') ? trim(MAIL_SMTP_PASS) : '');
        $secure = isset($cfg['secure']) ? strtolower($cfg['secure']) : (defined('MAIL_SMTP_SECURE') ? strtolower(MAIL_SMTP_SECURE) : 'tls');
        $fromEmail = !empty($cfg['from_email']) ? trim($cfg['from_email']) : (defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : $user);
        $fromName = !empty($cfg['from_name']) ? trim($cfg['from_name']) : (defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'SulaClass');

        // Se for servidor do Google, remove espaços da senha de app (ex: 'abcd efgh ijkl mnop' -> 'abcdefghijklmnop')
        if (str_contains($host, 'gmail.com') || str_contains($host, 'google.com')) {
            $pass = str_replace(' ', '', $pass);
        }

        $log = [];
        $precisaSenhaApp = false;

        $log[] = "[1/6] Conectando ao host {$host}:{$port} (" . strtoupper($secure) . ")...";

        $timeout = 15;
        $socketHost = ($secure === 'ssl') ? "ssl://{$host}" : $host;
        $socket = @fsockopen($socketHost, $port, $errno, $errstr, $timeout);

        if (!$socket) {
            $log[] = "❌ Falha ao conectar em {$host}:{$port}: {$errstr} ({$errno})";
            return [
                'sucesso' => false,
                'mensagem' => "Falha na conexão com {$host}:{$port}: {$errstr}",
                'log' => $log,
                'precisa_senha_app' => false
            ];
        }

        try {
            $resp220 = self::lerRespostaSmtp($socket, 220);
            $log[] = "✔️ Conectado! Resposta: " . trim($resp220);

            // EHLO
            $log[] = "[2/6] Negociando EHLO " . gethostname() . "...";
            fputs($socket, "EHLO " . gethostname() . "\r\n");
            self::lerRespostaSmtp($socket, 250);
            $log[] = "✔️ EHLO aceito com sucesso.";

            // STARTTLS
            if ($secure === 'tls') {
                $log[] = "[3/6] Iniciando handshake TLS (STARTTLS)...";
                fputs($socket, "STARTTLS\r\n");
                self::lerRespostaSmtp($socket, 220);

                $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }

                if (!stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                    throw new Exception("Falha ao negociar o túnel de criptografia TLS com o servidor.");
                }

                fputs($socket, "EHLO " . gethostname() . "\r\n");
                self::lerRespostaSmtp($socket, 250);
                $log[] = "✔️ Conexão segura TLS estabelecida.";
            }

            // AUTH LOGIN
            $log[] = "[4/6] Autenticando com usuário '{$user}'...";
            if (!empty($user) && !empty($pass)) {
                fputs($socket, "AUTH LOGIN\r\n");
                self::lerRespostaSmtp($socket, 334);

                fputs($socket, base64_encode($user) . "\r\n");
                self::lerRespostaSmtp($socket, 334);

                fputs($socket, base64_encode($pass) . "\r\n");
                try {
                    self::lerRespostaSmtp($socket, 235);
                    $log[] = "✔️ Autenticação aceita com sucesso!";
                } catch (Exception $eAuth) {
                    if (str_contains($eAuth->getMessage(), '535') || str_contains($eAuth->getMessage(), 'BadCredentials')) {
                        $precisaSenhaApp = true;
                        $log[] = "❌ ERRO DE AUTENTICAÇÃO (535 BadCredentials): O Google não aceitou sua senha.";
                        $log[] = "👉 IMPORTANTE: Para contas Google (@uemasul.edu.br), o Google exige uma SENHA DE APP de 16 caracteres gerada em https://myaccount.google.com/apppasswords com a Verificação em 2 Etapas ativada.";
                    }
                    throw $eAuth;
                }
            } else {
                $log[] = "⚠️ Usuário ou senha não informados.";
            }

            // MAIL FROM e RCPT TO
            $log[] = "[5/6] Definindo remetente <{$fromEmail}> e destinatário <{$toEmail}>...";
            fputs($socket, "MAIL FROM: <{$fromEmail}>\r\n");
            self::lerRespostaSmtp($socket, 250);

            fputs($socket, "RCPT TO: <{$toEmail}>\r\n");
            self::lerRespostaSmtp($socket, 250);

            // DATA
            $log[] = "[6/6] Transmitindo mensagem de teste...";
            fputs($socket, "DATA\r\n");
            self::lerRespostaSmtp($socket, 354);

            $assuntoTeste = "Teste de Envio de E-mail - SulaClass (" . date('d/m/Y H:i') . ")";
            $corpoHtmlTeste = self::montarTemplateHtml(
                "Teste de Conexão SMTP",
                "Este é um e-mail de teste automático enviado pelo <strong>SulaClass</strong>.<br><br>Se você recebeu esta mensagem, suas configurações de e-mail institucional estão <strong>100% corretas e operacionais</strong>!",
                "Acessar o SulaClass",
                BASE_URL . "/index.php"
            );
            $corpoTextoTeste = "Teste de Envio de E-mail - SulaClass\n\nSuas configurações de e-mail estão funcionando perfeitamente!";

            $boundary = "----=_Part_" . md5(uniqid((string)time(), true));
            $headers = [];
            $headers[] = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$fromEmail}>";
            $headers[] = "To: <{$toEmail}>";
            $headers[] = "Subject: =?UTF-8?B?" . base64_encode($assuntoTeste) . "?=";
            $headers[] = "MIME-Version: 1.0";
            $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
            $headers[] = "Date: " . date('r');
            $headers[] = "X-Mailer: SulaClass-Mailer";

            $msg = implode("\r\n", $headers) . "\r\n\r\n";
            $msg .= "--{$boundary}\r\n";
            $msg .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
            $msg .= chunk_split(base64_encode($corpoTextoTeste)) . "\r\n";
            $msg .= "--{$boundary}\r\n";
            $msg .= "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
            $msg .= chunk_split(base64_encode($corpoHtmlTeste)) . "\r\n";
            $msg .= "--{$boundary}--\r\n.\r\n";

            fputs($socket, $msg);
            self::lerRespostaSmtp($socket, 250);

            fputs($socket, "QUIT\r\n");
            fclose($socket);

            $log[] = "🎉 SUCESSO! E-mail de teste transmitido com sucesso para {$toEmail}.";
            self::registrarLogArquivo($toEmail, $assuntoTeste, "SUCESSO SMTP TESTE");

            return [
                'sucesso' => true,
                'mensagem' => "E-mail de teste enviado com sucesso para {$toEmail}!",
                'log' => $log,
                'precisa_senha_app' => false
            ];

        } catch (\Throwable $e) {
            @fputs($socket, "QUIT\r\n");
            @fclose($socket);

            $log[] = "❌ ERRO: " . $e->getMessage();
            self::registrarLogArquivo($toEmail, "Teste SMTP", "ERRO: " . $e->getMessage());

            return [
                'sucesso' => false,
                'mensagem' => $e->getMessage(),
                'log' => $log,
                'precisa_senha_app' => $precisaSenhaApp
            ];
        }
    }

    // =========================================================================
    // DISPARADORES DE NOTIFICAÇÃO ESPECÍFICOS
    // =========================================================================

    /**
     * Notificar todos os alunos da turma sobre um NOVO AVISO no mural
     */
    public static function notificarNovoAviso(int $turmaId, int $postagemId, string $conteudo, int $autorId): int {
        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) return 0;

        $alunos = Turma::listarAlunos($turmaId);
        if (empty($alunos)) return 0;

        $db = Database::getConnection();
        $stmtAutor = $db->prepare("SELECT nome FROM usuarios WHERE id = ? LIMIT 1");
        $stmtAutor->execute([$autorId]);
        $autorNome = $stmtAutor->fetchColumn() ?: 'Professor(a)';

        $assunto = "[SulaClass] Novo aviso: {$turma['nome']}";
        $linkTurma = BASE_URL . "/turma.php?id={$turmaId}";

        $totalNotificados = 0;
        foreach ($alunos as $aluno) {
            if (empty($aluno['email'])) continue;

            $html = self::gerarTemplateHtml([
                'tipo_badge'       => 'AVISO NO MURAL',
                'badge_cor'        => '#047857',
                'titulo_principal' => "Novo aviso publicado em {$turma['nome']}",
                'destinatario_nome'=> $aluno['nome'],
                'autor_nome'       => $autorNome,
                'turma_nome'       => $turma['nome'],
                'turma_codigo'     => $turma['codigo'],
                'conteudo_texto'   => $conteudo,
                'botao_texto'      => 'Acessar Mural da Turma',
                'botao_link'       => $linkTurma,
                'detalhes_extras'  => []
            ]);

            self::enviarEmail(
                $aluno['email'],
                $aluno['nome'],
                $assunto,
                $html,
                null,
                $turmaId,
                (int)$aluno['id'],
                'AVISO'
            );
            $totalNotificados++;
        }

        return $totalNotificados;
    }

    /**
     * Dispara a notificação de novo comentário de forma 100% assíncrona em segundo plano,
     * garantindo resposta instantânea (poucos milissegundos) para o aluno no navegador.
     */
    public static function dispararNotificacaoComentarioAssincrono(
        string $origem,
        int $origemId,
        int $turmaId,
        int $autorComentarioId,
        string $conteudo
    ): void {
        register_shutdown_function(function() use ($origem, $origemId, $turmaId, $autorComentarioId, $conteudo) {
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            try {
                self::notificarNovoComentario($origem, $origemId, $turmaId, $autorComentarioId, $conteudo);
            } catch (\Throwable $e) {
                error_log("[NotificacaoService] Erro ao disparar notificação de comentário: " . $e->getMessage());
            }
        });
    }

    /**
     * Notificar o Professor (ou Alunos da conversa) quando um novo comentário for publicado
     * Seja no mural de avisos ou em atividades/materiais/perguntas.
     */
    public static function notificarNovoComentario(
        string $origem,
        int $origemId,
        int $turmaId,
        int $autorComentarioId,
        string $conteudo
    ): int {
        require_once dirname(__DIR__) . '/models/Turma.php';
        require_once dirname(__DIR__) . '/models/Postagem.php';

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) return 0;

        $db = Database::getConnection();

        // Buscar dados do autor do comentário
        $stmtAutor = $db->prepare("SELECT id, nome, email, tipo FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtAutor->execute([$autorComentarioId]);
        $autor = $stmtAutor->fetch(PDO::FETCH_ASSOC);
        if (!$autor) return 0;

        $autorNome = $autor['nome'];
        $ehDocenteTitular = ((int)$turma['professor_id'] === $autorComentarioId);

        // Obter título e detalhes da publicação de origem
        $post = null;
        if ($origem === 'ATIVIDADE') {
            $ativ = Postagem::buscarAtividadePorId($origemId);
            if (!$ativ) return 0;
            $tituloOrigem = $ativ['titulo'];
            $tipoOrigemNome = ($ativ['tipo'] === 'MATERIAL') ? 'Material de Estudo' : (($ativ['tipo'] === 'PERGUNTA') ? 'Pergunta' : 'Atividade');
            $linkOrigem = BASE_URL . "/turma.php?id={$turmaId}&aba=atividades#ativ-{$origemId}";
        } else {
            $post = Postagem::buscarPorId($origemId);
            if (!$post) return 0;
            $tituloOrigem = !empty($post['titulo']) ? $post['titulo'] : 'Aviso no Mural';
            $tipoOrigemNome = 'Aviso no Mural';
            $linkOrigem = BASE_URL . "/turma.php?id={$turmaId}&aba=mural#post-{$origemId}";
        }

        $destinatarios = [];

        // 1. O Docente Titular SEMPRE deve ser notificado (exceto se for ele quem comentou)
        if (!empty($turma['professor_email']) && (int)$turma['professor_id'] !== $autorComentarioId) {
            $destinatarios[$turma['professor_email']] = [
                'id'    => (int)$turma['professor_id'],
                'nome'  => $turma['professor_nome'],
                'email' => $turma['professor_email']
            ];
        }

        // 2. Co-docentes da Turma (se houver e não for o autor)
        $docentesTurma = Turma::listarDocentes($turmaId);
        foreach ($docentesTurma as $doc) {
            if (!empty($doc['email']) && (int)$doc['id'] !== $autorComentarioId) {
                $destinatarios[$doc['email']] = [
                    'id'    => (int)$doc['id'],
                    'nome'  => $doc['nome'],
                    'email' => $doc['email']
                ];
            }
        }

        // 3. Notificar participantes anteriores da conversa (alunos ou professores que comentaram antes)
        $tabela = ($origem === 'ATIVIDADE') ? 'atividade_comentarios' : 'mural_comentarios';
        $coluna = ($origem === 'ATIVIDADE') ? 'atividade_id' : 'postagem_id';
        $stmtParticipantes = $db->prepare("
            SELECT DISTINCT u.id, u.nome, u.email
            FROM `{$tabela}` c
            JOIN `usuarios` u ON u.id = c.usuario_id
            WHERE c.`{$coluna}` = ? AND c.usuario_id != ?
        ");
        $stmtParticipantes->execute([$origemId, $autorComentarioId]);
        $participantes = $stmtParticipantes->fetchAll(PDO::FETCH_ASSOC);

        foreach ($participantes as $part) {
            if (!empty($part['email']) && (int)$part['id'] !== $autorComentarioId) {
                if (!isset($destinatarios[$part['email']])) {
                    $destinatarios[$part['email']] = $part;
                }
            }
        }

        // 4. Se for aviso no mural criado por outro usuário (aluno ou outro professor), garantir que o autor do post receba
        if ($origem === 'MURAL' && !empty($post['usuario_id']) && (int)$post['usuario_id'] !== $autorComentarioId) {
            $stmtAutorPost = $db->prepare("SELECT id, nome, email FROM `usuarios` WHERE id = ? LIMIT 1");
            $stmtAutorPost->execute([(int)$post['usuario_id']]);
            $autorPost = $stmtAutorPost->fetch(PDO::FETCH_ASSOC);
            if ($autorPost && !empty($autorPost['email']) && !isset($destinatarios[$autorPost['email']])) {
                $destinatarios[$autorPost['email']] = $autorPost;
            }
        }

        if (empty($destinatarios)) return 0;

        if ($ehDocenteTitular) {
            $assunto = "💬 [Resposta do Docente] {$autorNome} respondeu em \"{$tituloOrigem}\" - {$turma['nome']}";
            $badgeTexto = 'RESPOSTA DO DOCENTE';
            $badgeCor = '#008245'; // Verde UEMASUL
            $tituloCard = "Professor(a) {$autorNome} respondeu à conversa";
            $botaoTexto = 'Ver Resposta no SulaClass';
        } else {
            $assunto = "💬 [Novo Comentário] {$autorNome} comentou em \"{$tituloOrigem}\" - {$turma['nome']}";
            $badgeTexto = 'COMENTÁRIO NA TURMA';
            $badgeCor = '#26247B';
            $tituloCard = "{$autorNome} adicionou um comentário";
            $botaoTexto = 'Visualizar e Responder no SulaClass';
        }

        $totalNotificados = 0;
        foreach ($destinatarios as $dest) {
            $html = self::gerarTemplateHtml([
                'tipo_badge'       => $badgeTexto,
                'badge_cor'        => $badgeCor,
                'titulo_principal' => $tituloCard,
                'destinatario_nome'=> $dest['nome'],
                'autor_nome'       => $autorNome,
                'turma_nome'       => $turma['nome'],
                'turma_codigo'     => $turma['codigo'],
                'conteudo_texto'   => "\"{$conteudo}\"",
                'botao_texto'      => $botaoTexto,
                'botao_link'       => $linkOrigem,
                'detalhes_extras'  => [
                    'Publicação'   => $tipoOrigemNome . ': ' . $tituloOrigem,
                    'Disciplina'   => $turma['nome'],
                    'Comentado por'=> $autorNome,
                    'Horário'      => date('d/m/Y \à\s H:i')
                ]
            ]);

            self::enviarEmail(
                $dest['email'],
                $dest['nome'],
                $assunto,
                $html,
                null,
                $turmaId,
                (int)$dest['id'],
                'COMENTARIO'
            );
            $totalNotificados++;
        }

        return $totalNotificados;
    }

    /**
     * Notificar o Professor quando um aluno envia uma atividade ou mensagem no chat/comentário da entrega
     */
    public static function notificarNovaEntregaOuChat(
        int $turmaId,
        int $atividadeId,
        int $alunoId,
        ?string $comentarioAluno = null,
        bool $apenasComentario = false
    ): int {
        require_once dirname(__DIR__) . '/models/Turma.php';
        require_once dirname(__DIR__) . '/models/Postagem.php';

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) return 0;

        $atividade = Postagem::buscarAtividadePorId($atividadeId);
        if (!$atividade) return 0;

        $db = Database::getConnection();
        $stmtAluno = $db->prepare("SELECT id, nome, email, matricula FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtAluno->execute([$alunoId]);
        $aluno = $stmtAluno->fetch(PDO::FETCH_ASSOC);
        if (!$aluno) return 0;

        $alunoNome = $aluno['nome'];
        $tituloAtiv = $atividade['titulo'];
        $linkAtiv = BASE_URL . "/turma.php?id={$turmaId}&aba=atividades#ativ-{$atividadeId}";

        // Destinatários: Docente Titular + Co-docentes
        $destinatarios = [];
        $stmtProf = $db->prepare("SELECT id, nome, email FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtProf->execute([$turma['professor_id']]);
        $profTitular = $stmtProf->fetch(PDO::FETCH_ASSOC);
        if ($profTitular && !empty($profTitular['email']) && (int)$profTitular['id'] !== $alunoId) {
            $destinatarios[$profTitular['email']] = $profTitular;
        }

        $docentesTurma = Turma::listarDocentes($turmaId);
        foreach ($docentesTurma as $doc) {
            if (!empty($doc['email']) && (int)$doc['id'] !== $alunoId) {
                $destinatarios[$doc['email']] = [
                    'id' => $doc['id'],
                    'nome' => $doc['nome'],
                    'email' => $doc['email']
                ];
            }
        }

        if (empty($destinatarios)) return 0;

        $temComentario = !empty(trim($comentarioAluno ?? ''));
        $textoComentario = $temComentario ? trim($comentarioAluno) : '';

        if ($apenasComentario) {
            $assunto = "💬 [Chat na Entrega] {$alunoNome} enviou uma mensagem em \"{$tituloAtiv}\" - {$turma['nome']}";
            $badgeTexto = 'MENSAGEM NA ENTREGA';
            $badgeCor = '#26247B';
            $tituloCard = "{$alunoNome} enviou uma mensagem no chat da atividade";
            $botaoTexto = 'Visualizar Mensagem e Responder';
            $conteudoCorpo = "\"{$textoComentario}\"";
        } else {
            $assunto = "📥 [Nova Entrega] {$alunoNome} entregou a atividade \"{$tituloAtiv}\" - {$turma['nome']}";
            $badgeTexto = 'ENTREGA DE ATIVIDADE';
            $badgeCor = '#008245';
            $tituloCard = "{$alunoNome} concluiu o envio da atividade";
            $botaoTexto = 'Avaliar Trabalho do Aluno';
            $conteudoCorpo = $temComentario 
                ? "O aluno enviou a atividade com a seguinte observação:\n\n\"{$textoComentario}\""
                : "O aluno concluiu o envio dos arquivos e materiais desta atividade.";
        }

        $detalhes = [
            'Atividade' => $tituloAtiv,
            'Disciplina' => $turma['nome'],
            'Aluno' => $alunoNome . (!empty($aluno['matricula']) ? " ({$aluno['matricula']})" : ''),
            'Data de Envio' => date('d/m/Y \à\s H:i')
        ];
        if ($temComentario) {
            $detalhes['Mensagem do Aluno'] = $textoComentario;
        }

        $totalNotificados = 0;
        foreach ($destinatarios as $dest) {
            $html = self::gerarTemplateHtml([
                'tipo_badge'       => $badgeTexto,
                'badge_cor'        => $badgeCor,
                'titulo_principal' => $tituloCard,
                'destinatario_nome'=> $dest['nome'],
                'autor_nome'       => $alunoNome,
                'turma_nome'       => $turma['nome'],
                'turma_codigo'     => $turma['codigo'],
                'conteudo_texto'   => $conteudoCorpo,
                'botao_texto'      => $botaoTexto,
                'botao_link'       => $linkAtiv,
                'detalhes_extras'  => $detalhes
            ]);

            self::enviarEmail(
                $dest['email'],
                $dest['nome'],
                $assunto,
                $html,
                null,
                $turmaId,
                (int)$dest['id'],
                'ENTREGA'
            );
            $totalNotificados++;
        }

        return $totalNotificados;
    }

    /**
     * Notificar quando uma mensagem é enviada no chat particular da entrega
     * Se o aluno enviou -> notifica o professor
     * Se o professor enviou -> notifica o aluno
     */
    public static function notificarMensagemChatEntrega(int $entregaId, int $remetenteId, string $mensagem): int {
        require_once dirname(__DIR__) . '/models/Turma.php';
        require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';
        require_once dirname(__DIR__) . '/models/Postagem.php';

        $entrega = AtividadeEntrega::buscarPorId($entregaId);
        if (!$entrega) return 0;

        $turmaId = (int)$entrega['turma_id'];
        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) return 0;

        $atividade = Postagem::buscarAtividadePorId((int)$entrega['atividade_id']);
        if (!$atividade) return 0;

        $db = Database::getConnection();
        $stmtRemetente = $db->prepare("SELECT id, nome, email, tipo FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtRemetente->execute([$remetenteId]);
        $remetente = $stmtRemetente->fetch(PDO::FETCH_ASSOC);
        if (!$remetente) return 0;

        $remetenteNome = $remetente['nome'];
        $ehDocente = ((int)$turma['professor_id'] === $remetenteId) || Turma::isDocenteDaTurma($turmaId, $remetenteId, $remetente['tipo']);
        $linkAtiv = BASE_URL . "/turma.php?id={$turmaId}&aba=atividades#ativ-{$entrega['atividade_id']}";

        $destinatarios = [];

        if (!$ehDocente) {
            // ALUNO ENVIOU NO CHAT -> NOTIFICAR PROFESSOR(ES)
            $stmtProf = $db->prepare("SELECT id, nome, email FROM `usuarios` WHERE id = ? LIMIT 1");
            $stmtProf->execute([$turma['professor_id']]);
            $profTitular = $stmtProf->fetch(PDO::FETCH_ASSOC);
            if ($profTitular && !empty($profTitular['email']) && (int)$profTitular['id'] !== $remetenteId) {
                $destinatarios[$profTitular['email']] = $profTitular;
            }
            $docentesTurma = Turma::listarDocentes($turmaId);
            foreach ($docentesTurma as $doc) {
                if (!empty($doc['email']) && (int)$doc['id'] !== $remetenteId) {
                    $destinatarios[$doc['email']] = [
                        'id' => $doc['id'],
                        'nome' => $doc['nome'],
                        'email' => $doc['email']
                    ];
                }
            }

            $assunto = "💬 [Chat na Entrega] {$remetenteNome} enviou uma mensagem em \"{$atividade['titulo']}\" - {$turma['nome']}";
            $badgeTexto = 'CHAT NA ENTREGA';
            $badgeCor = '#26247B';
            $tituloCard = "{$remetenteNome} enviou uma mensagem no chat da atividade";
            $botaoTexto = 'Responder no SulaClass';

        } else {
            // PROFESSOR ENVIOU NO CHAT -> NOTIFICAR ALUNO DONO DA ENTREGA
            $stmtAluno = $db->prepare("SELECT id, nome, email FROM `usuarios` WHERE id = ? LIMIT 1");
            $stmtAluno->execute([$entrega['aluno_id']]);
            $aluno = $stmtAluno->fetch(PDO::FETCH_ASSOC);
            if ($aluno && !empty($aluno['email']) && (int)$aluno['id'] !== $remetenteId) {
                $destinatarios[$aluno['email']] = $aluno;
            }

            $assunto = "💬 [Mensagem do Docente] Professor(a) {$remetenteNome} enviou uma mensagem em \"{$atividade['titulo']}\" - {$turma['nome']}";
            $badgeTexto = 'MENSAGEM DO DOCENTE';
            $badgeCor = '#008245';
            $tituloCard = "Professor(a) {$remetenteNome} enviou uma mensagem para você";
            $botaoTexto = 'Acessar Conversa no SulaClass';
        }

        if (empty($destinatarios)) return 0;

        $totalNotificados = 0;
        foreach ($destinatarios as $dest) {
            $html = self::gerarTemplateHtml([
                'tipo_badge'       => $badgeTexto,
                'badge_cor'        => $badgeCor,
                'titulo_principal' => $tituloCard,
                'destinatario_nome'=> $dest['nome'],
                'autor_nome'       => $remetenteNome,
                'turma_nome'       => $turma['nome'],
                'turma_codigo'     => $turma['codigo'],
                'conteudo_texto'   => "\"{$mensagem}\"",
                'botao_texto'      => $botaoTexto,
                'botao_link'       => $linkAtiv,
                'detalhes_extras'  => [
                    'Atividade'    => $atividade['titulo'],
                    'Disciplina'   => $turma['nome'],
                    'Mensagem de'  => $remetenteNome,
                    'Horário'      => date('d/m/Y \à\s H:i')
                ]
            ]);

            self::enviarEmail(
                $dest['email'],
                $dest['nome'],
                $assunto,
                $html,
                null,
                $turmaId,
                (int)$dest['id'],
                'CHAT'
            );
            $totalNotificados++;
        }

        return $totalNotificados;
    }

    /**
     * Notificar o Aluno quando o professor lança nota e/ou feedback na atividade
     */
    public static function notificarFeedbackDocente(
        int $turmaId,
        int $atividadeId,
        int $alunoId,
        ?float $nota,
        string $feedback
    ): int {
        require_once dirname(__DIR__) . '/models/Turma.php';
        require_once dirname(__DIR__) . '/models/Postagem.php';

        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) return 0;

        $atividade = Postagem::buscarAtividadePorId($atividadeId);
        if (!$atividade) return 0;

        $db = Database::getConnection();
        $stmtAluno = $db->prepare("SELECT id, nome, email FROM `usuarios` WHERE id = ? LIMIT 1");
        $stmtAluno->execute([$alunoId]);
        $aluno = $stmtAluno->fetch(PDO::FETCH_ASSOC);
        if (!$aluno || empty($aluno['email'])) return 0;

        $tituloAtiv = $atividade['titulo'];
        $linkAtiv = BASE_URL . "/turma.php?id={$turmaId}&aba=atividades#ativ-{$atividadeId}";

        $assunto = "📝 [Avaliação Disponível] Sua atividade \"{$tituloAtiv}\" foi avaliada - {$turma['nome']}";
        $badgeTexto = 'AVALIAÇÃO & FEEDBACK';
        $badgeCor = '#008245';

        $detalhes = [
            'Atividade' => $tituloAtiv,
            'Disciplina' => $turma['nome'],
            'Data da Avaliação' => date('d/m/Y \à\s H:i')
        ];
        if ($nota !== null) {
            $detalhes['Nota Atribuída'] = number_format($nota, 1) . ' / ' . number_format((float)$atividade['pontos'], 1) . ' pts';
        }
        if (!empty($feedback)) {
            $detalhes['Feedback do Professor'] = $feedback;
        }

        $conteudoTexto = "O professor concluiu a avaliação do seu trabalho.";
        if (!empty($feedback)) {
            $conteudoTexto .= "\n\nFeedback pedagógico:\n\"{$feedback}\"";
        }

        $html = self::gerarTemplateHtml([
            'tipo_badge'       => $badgeTexto,
            'badge_cor'        => $badgeCor,
            'titulo_principal' => "Sua entrega da atividade foi avaliada",
            'destinatario_nome'=> $aluno['nome'],
            'autor_nome'       => $turma['professor_nome'] ?? 'Professor',
            'turma_nome'       => $turma['nome'],
            'turma_codigo'     => $turma['codigo'],
            'conteudo_texto'   => $conteudoTexto,
            'botao_texto'      => 'Ver Avaliação Completa no SulaClass',
            'botao_link'       => $linkAtiv,
            'detalhes_extras'  => $detalhes
        ]);

        $res = self::enviarEmail(
            $aluno['email'],
            $aluno['nome'],
            $assunto,
            $html,
            null,
            $turmaId,
            (int)$aluno['id'],
            'NOTA'
        );

        return $res['sucesso'] ? 1 : 0;
    }

    /**
     * Notificar todos os alunos da turma sobre uma NOVA ATIVIDADE, MATERIAL ou PERGUNTA
     */
    public static function notificarNovaAtividade(
        int $turmaId,
        int $atividadeId,
        string $titulo,
        ?string $descricao,
        float $pontos,
        ?string $dataEntrega,
        ?string $arquivoNome = null,
        string $tipoPublicacao = 'ATIVIDADE'
    ): int {
        $turma = Turma::buscarPorId($turmaId);
        if (!$turma) return 0;

        $alunos = Turma::listarAlunos($turmaId);
        if (empty($alunos)) return 0;

        $tipoPublicacao = strtoupper(trim($tipoPublicacao));
        $dataEntregaFormatada = !empty($dataEntrega) 
            ? date('d/m/Y \à\s H:i', strtotime($dataEntrega)) 
            : 'Sem data de entrega definida';

        if ($tipoPublicacao === 'MATERIAL') {
            $badgeTexto = 'NOVO MATERIAL';
            $badgeCor = '#2563EB';
            $assunto = "[SulaClass] Novo material postado: {$titulo} ({$turma['nome']})";
            $tituloCard = "Novo material de estudo: \"{$titulo}\"";
            $botaoTexto = 'Acessar Material de Estudo';
            $conteudoPadrao = 'O professor compartilhou um novo material de estudo. Acesse o SulaClass para consultar.';
        } elseif ($tipoPublicacao === 'PERGUNTA') {
            $badgeTexto = 'NOVA PERGUNTA';
            $badgeCor = '#7C3AED';
            $assunto = "[SulaClass] Nova pergunta: {$titulo} ({$turma['nome']})";
            $tituloCard = "Nova pergunta da turma: \"{$titulo}\"";
            $botaoTexto = 'Responder Pergunta no SulaClass';
            $conteudoPadrao = 'O professor lançou uma nova pergunta para a turma. Acesse para responder e interagir.';
        } else {
            $badgeTexto = 'NOVA ATIVIDADE';
            $badgeCor = '#059669';
            $assunto = "[SulaClass] Nova atividade: {$titulo} ({$turma['nome']})";
            $tituloCard = "Nova atividade: \"{$titulo}\"";
            $botaoTexto = 'Acessar e Entregar Atividade';
            $conteudoPadrao = 'O professor publicou uma nova tarefa. Acesse o SulaClass para visualizar todas as instruções e realizar o envio.';
        }

        $linkAtividades = BASE_URL . "/turma.php?id={$turmaId}&aba=atividades";

        $detalhesExtras = [];
        if ($tipoPublicacao !== 'MATERIAL') {
            $detalhesExtras['Prazo de Entrega'] = $dataEntregaFormatada;
            $detalhesExtras['Pontuação'] = number_format($pontos, 1, ',', '.') . ' pontos';
        }
        if (!empty($arquivoNome)) {
            $detalhesExtras['Material em anexo'] = $arquivoNome;
        }

        $totalNotificados = 0;
        foreach ($alunos as $aluno) {
            if (empty($aluno['email'])) continue;

            $html = self::gerarTemplateHtml([
                'tipo_badge'       => $badgeTexto,
                'badge_cor'        => $badgeCor,
                'titulo_principal' => $tituloCard,
                'destinatario_nome'=> $aluno['nome'],
                'autor_nome'       => $turma['professor_nome'] ?? 'Docente',
                'turma_nome'       => $turma['nome'],
                'turma_codigo'     => $turma['codigo'],
                'conteudo_texto'   => $descricao ?: $conteudoPadrao,
                'botao_texto'      => $botaoTexto,
                'botao_link'       => $linkAtividades,
                'detalhes_extras'  => $detalhesExtras
            ]);

            self::enviarEmail(
                $aluno['email'],
                $aluno['nome'],
                $assunto,
                $html,
                null,
                $turmaId,
                (int)$aluno['id'],
                'NOVA_ATIVIDADE'
            );
            $totalNotificados++;
        }

        return $totalNotificados;
    }

    /**
     * Calcula dinamicamente a descrição real do tempo restante (ou atraso) até o prazo da atividade
     */
    public static function calcularDescricaoPrazoRestante(?string $dataEntrega): array {
        if (empty($dataEntrega)) {
            return [
                'tem_prazo'            => false,
                'expirado'             => false,
                'resumo_curto'         => 'sem prazo fixo',
                'badge_texto'          => 'LEMBRETE DE ENTREGA',
                'badge_cor'            => '#26247B',
                'assunto_prefixo'      => '🔔 [LEMBRETE DE ATIVIDADE] Entrega pendente',
                'titulo_principal'     => 'Lembrete: Você possui uma atividade pendente de envio',
                'frase_prazo'          => 'Esta atividade aguarda o seu envio no SulaClass. Realize a entrega o quanto antes para manter suas atividades em dia.',
                'data_formatada'       => 'Sem prazo fixo'
            ];
        }

        $tsEntrega = strtotime($dataEntrega);
        $tsAgora = time();
        $dataFormatada = date('d/m/Y \à\s H:i', $tsEntrega);
        $segundosRestantes = $tsEntrega - $tsAgora;

        // Caso 1: Prazo já encerrado (em atraso)
        if ($segundosRestantes <= 0) {
            $segAtraso = abs($segundosRestantes);
            if ($segAtraso < 3600) {
                $min = max(1, (int)floor($segAtraso / 60));
                $txtAtraso = $min === 1 ? 'há 1 minuto' : "há {$min} minutos";
            } elseif ($segAtraso < 86400) {
                $horas = (int)floor($segAtraso / 3600);
                $minRest = (int)floor(($segAtraso % 3600) / 60);
                $txtAtraso = ($horas === 1 ? 'há 1 hora' : "há {$horas} horas") . ($minRest > 0 ? " e {$minRest} min" : '');
            } else {
                $dias = (int)floor($segAtraso / 86400);
                $horasRest = (int)floor(($segAtraso % 86400) / 3600);
                $txtAtraso = ($dias === 1 ? 'há 1 dia' : "há {$dias} dias") . ($horasRest > 0 ? " e {$horasRest}h" : '');
            }

            return [
                'tem_prazo'            => true,
                'expirado'             => true,
                'resumo_curto'         => "prazo encerrado {$txtAtraso}",
                'badge_texto'          => 'PRAZO ENCERRADO • PENDENTE',
                'badge_cor'            => '#DC2626',
                'assunto_prefixo'      => "⚠️ [ATIVIDADE PENDENTE] Prazo encerrado ({$txtAtraso})",
                'titulo_principal'     => "Atenção: O prazo desta atividade encerrou ({$txtAtraso})!",
                'frase_prazo'          => "O prazo final de entrega era {$dataFormatada} (encerrou {$txtAtraso}). Acesse o SulaClass e regularize o seu envio o mais rápido possível!",
                'data_formatada'       => $dataFormatada
            ];
        }

        // Caso 2: Faltam menos de 60 minutos
        if ($segundosRestantes < 3600) {
            $min = max(1, (int)ceil($segundosRestantes / 60));
            $txtMin = $min === 1 ? '1 minuto' : "{$min} minutos";
            $verbo = $min === 1 ? 'Falta' : 'Faltam';

            return [
                'tem_prazo'            => true,
                'expirado'             => false,
                'resumo_curto'         => mb_strtolower("{$verbo} {$txtMin}"),
                'badge_texto'          => mb_strtoupper("{$verbo} {$txtMin}"),
                'badge_cor'            => '#DC2626',
                'assunto_prefixo'      => "🚨 [PRAZO URGENTE] {$verbo} {$txtMin} para a entrega",
                'titulo_principal'     => "Urgente: O prazo de entrega encerra em {$txtMin}!",
                'frase_prazo'          => "O prazo final encerra hoje em apenas {$txtMin} ({$dataFormatada}). Conclua seu envio imediatamente para não perder o prazo!",
                'data_formatada'       => $dataFormatada
            ];
        }

        // Caso 3: Faltam entre 1 hora e menos de 24 horas
        if ($segundosRestantes < 86400) {
            $horas = (int)floor($segundosRestantes / 3600);
            $minRest = (int)floor(($segundosRestantes % 3600) / 60);
            $txtHoras = ($horas === 1 ? '1 hora' : "{$horas} horas") . ($minRest > 0 ? " e {$minRest} min" : '');
            $verbo = ($horas === 1 && $minRest === 0) ? 'Falta' : 'Faltam';

            return [
                'tem_prazo'            => true,
                'expirado'             => false,
                'resumo_curto'         => mb_strtolower("{$verbo} {$txtHoras}"),
                'badge_texto'          => mb_strtoupper("{$verbo} {$txtHoras}"),
                'badge_cor'            => '#D97706',
                'assunto_prefixo'      => "⚠️ [AVISO DE PRAZO] {$verbo} {$txtHoras} para a entrega",
                'titulo_principal'     => "Atenção: O prazo de entrega encerra em {$txtHoras}!",
                'frase_prazo'          => "O prazo final encerra em {$txtHoras} ({$dataFormatada}). Não deixe para a última hora para evitar imprevistos!",
                'data_formatada'       => $dataFormatada
            ];
        }

        // Caso 4: Faltam 24 horas ou mais (1 dia ou vários dias)
        $dias = (int)floor($segundosRestantes / 86400);
        $horasRest = (int)floor(($segundosRestantes % 86400) / 3600);
        if ($dias === 1) {
            $txtDias = $horasRest > 0 ? "1 dia e {$horasRest}h" : '1 dia';
            $verbo = 'Falta';
            $tituloPrincipal = "Atenção: Falta {$txtDias} para o prazo de entrega!";
        } else {
            $txtDias = $horasRest > 0 ? "{$dias} dias e {$horasRest}h" : "{$dias} dias";
            $verbo = 'Faltam';
            $tituloPrincipal = "Lembrete: Faltam {$txtDias} para o prazo de entrega!";
        }

        return [
            'tem_prazo'            => true,
            'expirado'             => false,
            'resumo_curto'         => mb_strtolower("{$verbo} {$txtDias}"),
            'badge_texto'          => mb_strtoupper("{$verbo} {$txtDias}"),
            'badge_cor'            => ($dias <= 2) ? '#D97706' : '#059669',
            'assunto_prefixo'      => "⚠️ [AVISO DE PRAZO] {$verbo} {$txtDias} para a entrega",
            'titulo_principal'     => $tituloPrincipal,
            'frase_prazo'          => "O prazo final encerra em {$txtDias}, na data {$dataFormatada}. Organize-se para realizar o envio dentro do prazo!",
            'data_formatada'       => $dataFormatada
        ];
    }

    /**
     * Notificar alunos sobre o prazo da atividade de acordo com o tempo real restante
     * Envia apenas para os alunos que AINDA NÃO entregaram a atividade.
     */
    public static function notificarLembretePrazo(int $turmaId, int $atividadeId): int {
        require_once dirname(__DIR__) . '/models/Postagem.php';
        $turma = Turma::buscarPorId($turmaId);
        $atividade = Postagem::buscarAtividadePorId($atividadeId);
        if (!$turma || !$atividade) return 0;

        $db = Database::getConnection();

        // Buscar EXCLUSIVAMENTE alunos matriculados que AINDA NÃO entregaram a tarefa
        $stmtAlunos = $db->prepare("
            SELECT u.id, u.nome, u.email
            FROM matriculas m
            JOIN usuarios u ON u.id = m.aluno_id
            LEFT JOIN atividades_entregas ae ON (ae.atividade_id = ? AND ae.aluno_id = u.id)
            WHERE m.turma_id = ?
              AND (ae.id IS NULL OR ae.status IN ('PENDENTE', 'ANEXADO_NAO_ENVIADO'))
        ");
        $stmtAlunos->execute([$atividadeId, $turmaId]);
        $alunosPendentes = $stmtAlunos->fetchAll(PDO::FETCH_ASSOC);

        // Se todos já tiverem entregue, não há necessidade de enviar lembretes
        if (empty($alunosPendentes)) return 0;

        $infoPrazo = self::calcularDescricaoPrazoRestante($atividade['data_entrega'] ?? null);
        $dataEntregaFormatada = $infoPrazo['data_formatada'];

        $assunto = "{$infoPrazo['assunto_prefixo']}: {$atividade['titulo']} - {$turma['nome']}";
        $linkAtividade = BASE_URL . "/turma.php?id={$turmaId}&aba=atividades#ativ-{$atividadeId}";

        $totalNotificados = 0;
        foreach ($alunosPendentes as $aluno) {
            if (empty($aluno['email'])) continue;

            $html = self::gerarTemplateHtml([
                'tipo_badge'       => $infoPrazo['badge_texto'],
                'badge_cor'        => $infoPrazo['badge_cor'],
                'titulo_principal' => $infoPrazo['titulo_principal'],
                'destinatario_nome'=> $aluno['nome'],
                'autor_nome'       => $turma['professor_nome'] ?? 'Docente',
                'turma_nome'       => $turma['nome'],
                'turma_codigo'     => $turma['codigo'],
                'conteudo_texto'   => "Identificamos que você ainda não concluiu o envio da atividade \"{$atividade['titulo']}\". {$infoPrazo['frase_prazo']}",
                'botao_texto'      => 'Acessar e Entregar Atividade',
                'botao_link'       => $linkAtividade,
                'detalhes_extras'  => [
                    'Atividade'        => $atividade['titulo'],
                    'Prazo Final'      => $dataEntregaFormatada,
                    'Tempo Restante'   => ucfirst($infoPrazo['resumo_curto']),
                    'Pontuação'        => number_format((float)($atividade['pontos'] ?? 10), 1, ',', '.') . ' pontos',
                    'Seu Status'       => 'Pendente de Envio'
                ]
            ]);

            self::enviarEmail(
                $aluno['email'],
                $aluno['nome'],
                $assunto,
                $html,
                null,
                $turmaId,
                (int)$aluno['id'],
                'LEMBRETE_PRAZO'
            );
            $totalNotificados++;
        }

        return $totalNotificados;
    }

    /**
     * Rotina automática para verificar prazos de atividades nas próximas 24 horas (1 dia antes)
     * e enviar avisos apenas aos alunos pendentes, sem duplicidade nas últimas 20 horas.
     */
    public static function verificarPrazosProximosEEnviarLembretes(): array {
        self::garantirTabela();
        $db = Database::getConnection();

        // Buscar atividades com entrega entre NOW() e próximas 24h (faltando 1 dia)
        $stmt = $db->query("
            SELECT a.id, a.turma_id, a.titulo, a.data_entrega, t.nome AS turma_nome
            FROM atividades a
            JOIN turmas t ON t.id = a.turma_id
            WHERE a.data_entrega IS NOT NULL
              AND a.data_entrega >= NOW()
              AND a.data_entrega <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
        ");
        $atividades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $relatorio = [
            'total_atividades_verificadas' => count($atividades),
            'atividades_notificadas'       => 0,
            'total_alunos_lembrados'      => 0,
            'detalhes'                    => []
        ];

        foreach ($atividades as $ativ) {
            // Checar se já enviou lembrete para esta atividade nas últimas 20 horas
            $stmtCheck = $db->prepare("
                SELECT COUNT(*) FROM `notificacoes_email`
                WHERE turma_id = ?
                  AND tipo = 'LEMBRETE_PRAZO'
                  AND titulo LIKE ?
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 20 HOUR)
            ");
            $stmtCheck->execute([$ativ['turma_id'], "%{$ativ['titulo']}%"]);
            $jaEnviou = (int)$stmtCheck->fetchColumn();

            if ($jaEnviou === 0) {
                $enviados = self::notificarLembretePrazo((int)$ativ['turma_id'], (int)$ativ['id']);
                if ($enviados > 0) {
                    $relatorio['atividades_notificadas']++;
                    $relatorio['total_alunos_lembrados'] += $enviados;
                    $relatorio['detalhes'][] = [
                        'turma'        => $ativ['turma_nome'],
                        'atividade'    => $ativ['titulo'],
                        'data_entrega' => $ativ['data_entrega'],
                        'alunos'       => $enviados
                    ];
                }
            }
        }

        return $relatorio;
    }

    /**
     * Execução Automática em Background (Heartbeat / Web Cron)
     * Executa a checagem no máximo 1 vez a cada 30 minutos quando usuários navegam no sistema.
     * Não bloqueia a navegação e garante que lembretes sejam disparados mesmo sem crontab no servidor.
     */
    public static function executarRotinaAutomaticaSeNecessario(): void {
        $dirUploads = dirname(__DIR__) . '/uploads';
        if (!is_dir($dirUploads)) {
            @mkdir($dirUploads, 0755, true);
        }

        $arquivoLock = $dirUploads . '/cron_last_run.txt';
        $agora = time();

        if (file_exists($arquivoLock)) {
            $ultimaExecucao = (int)@file_get_contents($arquivoLock);
            // Se executou há menos de 30 minutos (1800 segundos), não repete
            if (($agora - $ultimaExecucao) < 1800) {
                return;
            }
        }

        // Grava timestamp atual imediatamente para evitar requisições simultâneas
        @file_put_contents($arquivoLock, (string)$agora);

        // Dispara a rotina de lembretes de prazo
        try {
            self::verificarPrazosProximosEEnviarLembretes();
        } catch (\Throwable $e) {
            error_log("[NotificacaoService] Erro no notificador automático: " . $e->getMessage());
        }
    }

    /**
     * Listar histórico de notificações por turma
     */
    public static function listarHistoricoPorTurma(int $turmaId, int $limite = 30): array {
        self::garantirTabela();
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT * FROM `notificacoes_email`
            WHERE turma_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $turmaId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================================
    // TEMPLATE HTML RESPONSIVO INSTITUCIONAL (UEMASUL / CLASSROOM)
    // =========================================================================

    /**
     * Montar Template HTML padrão para e-mails institucionais de teste ou avisos gerais
     */
    public static function montarTemplateHtml(
        string $titulo, 
        string $mensagemHtml, 
        string $botaoTexto = 'Acessar o SulaClass', 
        string $botaoLink = ''
    ): string {
        return self::gerarTemplateHtml([
            'tipo_badge'        => 'TESTE INSTITUCIONAL',
            'badge_cor'         => '#008245',
            'titulo_principal'  => $titulo,
            'destinatario_nome' => 'Administrador',
            'autor_nome'        => 'SulaClass',
            'turma_nome'        => 'Configurações de E-mail (SMTP)',
            'turma_codigo'      => 'SISTEMA',
            'conteudo_html'     => $mensagemHtml,
            'conteudo_texto'    => strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $mensagemHtml)),
            'botao_texto'       => $botaoTexto,
            'botao_link'        => !empty($botaoLink) ? $botaoLink : (defined('BASE_URL') ? BASE_URL . '/index.php' : '#'),
            'detalhes_extras'   => [
                'Data do Teste' => date('d/m/Y H:i:s'),
                'Servidor SMTP' => defined('MAIL_SMTP_HOST') ? MAIL_SMTP_HOST : 'Configurado',
                'Status'        => 'Conexão e Autenticação SMTP Bem-Sucedidas'
            ]
        ]);
    }

    /**
     * Monta o layout HTML responsivo dos e-mails
     */
    private static function gerarTemplateHtml(array $dados): string {
        $tipoBadge = htmlspecialchars($dados['tipo_badge'] ?? 'NOTIFICAÇÃO');
        $badgeCor = htmlspecialchars($dados['badge_cor'] ?? '#047857');
        $tituloPrincipal = htmlspecialchars($dados['titulo_principal'] ?? '');
        $destinatarioNome = htmlspecialchars($dados['destinatario_nome'] ?? 'Discente');
        $autorNome = htmlspecialchars($dados['autor_nome'] ?? 'Docente');
        $turmaNome = htmlspecialchars($dados['turma_nome'] ?? 'Disciplina');
        $turmaCodigo = htmlspecialchars($dados['turma_codigo'] ?? '');
        $conteudoTexto = !empty($dados['conteudo_html']) 
            ? $dados['conteudo_html'] 
            : nl2br(htmlspecialchars($dados['conteudo_texto'] ?? ''));
        $botaoTexto = htmlspecialchars($dados['botao_texto'] ?? 'Acessar Turma');
        $botaoLink = htmlspecialchars($dados['botao_link'] ?? BASE_URL);
        $detalhesExtras = $dados['detalhes_extras'] ?? [];

        $tabelaExtrasHtml = '';
        if (!empty($detalhesExtras)) {
            $tabelaExtrasHtml .= '<div style="margin: 18px 0; padding: 14px 18px; background-color: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">';
            foreach ($detalhesExtras as $rotulo => $valor) {
                $tabelaExtrasHtml .= '<div style="display: flex; justify-content: space-between; padding: 4px 0; font-size: 13px;">';
                $tabelaExtrasHtml .= '<span style="color: #64748b; font-weight: 500;">' . htmlspecialchars($rotulo) . ':</span>';
                $tabelaExtrasHtml .= '<span style="color: #1e293b; font-weight: 600;">' . htmlspecialchars($valor) . '</span>';
                $tabelaExtrasHtml .= '</div>';
            }
            $tabelaExtrasHtml .= '</div>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$tituloPrincipal}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155; line-height: 1.6;">

    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 30px 15px;">
        <tr>
            <td align="center">
                
                <!-- CONTAINER PRINCIPAL -->
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; background-color: #ffffff; border-radius: 20px; overflow: hidden; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0;">
                    
                    <!-- FAIXA 4 CORES DO BRASÃO UEMASUL (AZUL, VERMELHO, VERDE, OURO) -->
                    <tr>
                        <td style="height: 5px; background: linear-gradient(90deg, #26247B 0%, #C43426 33%, #008245 66%, #E5A812 100%); line-height: 5px; font-size: 5px;">&nbsp;</td>
                    </tr>

                    <!-- TOPO COM IDENTIDADE UEMASUL -->
                    <tr>
                        <td style="background-color: #26247B; padding: 24px 30px; text-align: left;">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <div style="color: #ffffff; font-size: 22px; font-weight: 700; letter-spacing: -0.5px;">
                                            Sula<span style="color: #008245;">Class</span>
                                        </div>
                                        <div style="color: #e0e7ff; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; margin-top: 3px; font-weight: 600;">
                                            Ambiente Virtual de Aprendizagem
                                        </div>
                                    </td>
                                    <td align="right">
                                        <span style="background-color: rgba(255, 255, 255, 0.2); color: #ffffff; font-size: 11px; padding: 4px 10px; border-radius: 9999px; font-weight: 600;">
                                            {$turmaCodigo}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- CORPO DO E-MAIL -->
                    <tr>
                        <td style="padding: 32px 30px;">
                            
                            <!-- BADGE DE CATEGORIA -->
                            <div style="display: inline-block; background-color: {$badgeCor}; color: #ffffff; font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 3px 10px; border-radius: 6px; letter-spacing: 0.5px; margin-bottom: 14px;">
                                {$tipoBadge}
                            </div>

                            <!-- TÍTULO DA NOTIFICAÇÃO -->
                            <h1 style="color: #0f172a; font-size: 20px; font-weight: 700; margin: 0 0 8px 0; line-height: 1.3;">
                                {$tituloPrincipal}
                            </h1>
                            <div style="color: #64748b; font-size: 13px; margin-bottom: 20px;">
                                Turma: <strong style="color: #334155;">{$turmaNome}</strong> &bull; Publicado por <strong style="color: #334155;">{$autorNome}</strong>
                            </div>

                            <!-- SAUDAÇÃO AO ALUNO -->
                            <p style="font-size: 14px; color: #475569; margin: 0 0 16px 0;">
                                Olá, <strong>{$destinatarioNome}</strong>,
                            </p>

                            <!-- CARD DE CONTEÚDO -->
                            <div style="background-color: #f8fafc; border-left: 4px solid {$badgeCor}; padding: 18px 20px; border-radius: 8px; margin: 16px 0 24px 0; font-size: 14px; color: #1e293b;">
                                {$conteudoTexto}
                            </div>

                            <!-- DETALHES ADICIONAIS / DATAS -->
                            {$tabelaExtrasHtml}

                            <!-- BOTÃO DE AÇÃO -->
                            <div style="text-align: center; margin: 30px 0 20px 0;">
                                <a href="{$botaoLink}" target="_blank" style="display: inline-block; background-color: #008245; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 600; padding: 14px 28px; border-radius: 12px; box-shadow: 0 2px 6px rgba(0, 130, 69, 0.3);">
                                    {$botaoTexto} &rarr;
                                </a>
                            </div>

                            <p style="font-size: 12px; color: #94a3b8; text-align: center; margin-top: 20px;">
                                Caso o botão não abra, copie este link no seu navegador:<br>
                                <a href="{$botaoLink}" style="color: #26247B; word-break: break-all;">{$botaoLink}</a>
                            </p>

                        </td>
                    </tr>

                    <!-- RODAPÉ INSTITUCIONAL -->
                    <tr>
                        <td style="background-color: #f8fafc; padding: 20px 30px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 11px; color: #94a3b8;">
                            <div style="font-weight: 600; color: #64748b; margin-bottom: 4px;">
                                SulaClass &bull; Ambiente Virtual de Aprendizagem
                            </div>
                            <div>
                                Você está recebendo esta notificação porque está matriculado na disciplina <strong>{$turmaNome}</strong> no SulaClass.
                            </div>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
HTML;
    }
}
