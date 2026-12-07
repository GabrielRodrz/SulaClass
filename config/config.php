<?php
/**
 * ==============================================================================
 * SulaClass - Configurações Gerais da Aplicação
 * ==============================================================================
 */

// Suprimir avisos de depreciação do PHP 8.5+ para não interferir em redirecionamentos HTTP (headers)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Fuso horário oficial institucional (Maranhão / Brasília - UTC-3)
date_default_timezone_set('America/Fortaleza');

// Restaurar sessão ao migrar automaticamente de HTTP local (IP) para o túnel seguro HTTPS
if (!empty($_GET['sid']) && preg_match('/^[a-zA-Z0-9,-]{16,64}$/', (string)$_GET['sid'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_id((string)$_GET['sid']);
    }
}

// Iniciar sessão se ainda não iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Otimização de Performance: Compressão Gzip automática para respostas ultra-rápidas
if (extension_loaded('zlib') && !headers_sent() && !ini_get('zlib.output_compression')) {
    @ini_set('zlib.output_compression', '1');
    @ini_set('zlib.output_compression_level', '5');
}

// Carregar arquivo .env se existir na raiz
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            if (!empty($k)) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
}

// Configurações da Aplicação
define('APP_NAME', 'SulaClass');
define('APP_SUBTITLE', 'Ambiente Virtual de Aprendizagem & ConferênciaWeb RNP');
define('APP_VERSION', '4.2.0');

// Base URL dinâmica ou estática com suporte a Proxy Reverso / Cloudflare / HTTPS
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? 80) == 443)
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains($_SERVER['HTTP_CF_VISITOR'], 'https'));
$protocol = $isHttps ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$rawScriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
if ($rawScriptDir === '.' || $rawScriptDir === '/' || $rawScriptDir === '\\') {
    $rawScriptDir = '';
}
if (str_ends_with($rawScriptDir, '/public')) {
    $basePath = substr($rawScriptDir, 0, -7);
} else {
    $basePath = $rawScriptDir;
}
$basePath = rtrim($basePath, '/');
// Codificar espaços e caracteres especiais na URL base para navegadores e proxies
$segments = explode('/', $basePath);
$encodedSegments = array_map('rawurlencode', $segments);
$basePath = implode('/', $encodedSegments);

// Suporte opcional à variável APP_URL definida explicitamente no .env
$envAppUrl = getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? null);
if (!empty($envAppUrl)) {
    define('BASE_URL', rtrim($envAppUrl, '/'));
} else {
    define('BASE_URL', $protocol . $host . $basePath);
}

// Detecção dinâmica de túnel HTTPS Cloudflare ativo para instalação perfeita do PWA
function getActiveTunnelOrigin(): ?string {
    $tunnelLog = '/tmp/tunnel.log';
    if (file_exists($tunnelLog)) {
        $content = @file_get_contents($tunnelLog);
        if ($content && preg_match('/https:\/\/[a-zA-Z0-9.-]+\.trycloudflare\.com/', $content, $m)) {
            return rtrim($m[0], '/');
        }
    }
    return null;
}
$tunnelOrigin = getActiveTunnelOrigin();
define('TUNNEL_ORIGIN', $tunnelOrigin);
define('TUNNEL_URL', $tunnelOrigin ? ($tunnelOrigin . $basePath) : null);

$currentReqUri = $_SERVER['REQUEST_URI'] ?? ($basePath . '/index.php');
$sepUri = str_contains($currentReqUri, '?') ? '&' : '?';
$sidQuery = session_id() ? ('&sid=' . rawurlencode(session_id())) : '';
define('TUNNEL_CURRENT_URL', $tunnelOrigin ? ($tunnelOrigin . $currentReqUri . $sepUri . 'instalar=1' . $sidQuery) : null);

// Redirecionamento automático de IP local HTTP (ex: 10.0.0.161) para HTTPS do túnel em celulares
// Isso garante que o Chrome Android habilite o PWA nativo (beforeinstallprompt) já no carregamento da página!
$hostSemPorta = strtolower(explode(':', $host)[0]);
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
if (
    !$isHttps 
    && $tunnelOrigin 
    && php_sapi_name() !== 'cli' 
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && !in_array($hostSemPorta, ['localhost', '127.0.0.1'], true)
    && str_contains($acceptHeader, 'text/html')
    && !headers_sent()
) {
    $sidRedirect = session_id() ? ($sepUri . 'sid=' . rawurlencode(session_id())) : '';
    header('Location: ' . $tunnelOrigin . $currentReqUri . $sidRedirect);
    exit;
}

// Caminhos do Sistema de Arquivos
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('CONTROLLERS_PATH', ROOT_PATH . '/controllers');
define('MODELS_PATH', ROOT_PATH . '/models');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('LOGS_PATH', ROOT_PATH . '/logs');
define('RNP_BOT_PATH', ROOT_PATH . '/rnp-bot');

// Caminhos dos Scripts de Automação
function getResolvedNodeBinary(): string {
    $candidatos = [
        '/opt/homebrew/bin/node',
        '/usr/local/bin/node',
        '/usr/bin/node',
        trim((string)@shell_exec('which node'))
    ];
    foreach ($candidatos as $bin) {
        if (!empty($bin) && @file_exists($bin) && @is_executable($bin)) {
            return $bin;
        }
    }
    return 'node';
}
define('NODE_BINARY', getResolvedNodeBinary());
define('RNP_PROVISION_SCRIPT', RNP_BOT_PATH . '/provisionar_sala.js');

// Configurações do Banco de Dados MariaDB / MySQL
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
// Portas típicas: 3306 (Padrão MySQL/MariaDB) ou 8889 (Padrão MAMP clássico)
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'uemasul_classroom');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: 'root');
define('DB_CHARSET', 'utf8mb4');

// Configurações do Google Sign-In (OAuth 2.0)
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: (BASE_URL . '/auth_google_callback.php'));
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'noreplay.sda@uemasul.edu.br');

// Configurações de Envio de E-mails & Notificações (SMTP)
define('MAIL_SMTP_HOST', getenv('MAIL_SMTP_HOST') ?: 'smtp.gmail.com');
define('MAIL_SMTP_PORT', (int)(getenv('MAIL_SMTP_PORT') ?: 587));
define('MAIL_SMTP_USER', getenv('MAIL_SMTP_USER') ?: '');
define('MAIL_SMTP_PASS', getenv('MAIL_SMTP_PASS') ?: '');
define('MAIL_SMTP_SECURE', strtolower(getenv('MAIL_SMTP_SECURE') ?: 'tls')); // 'tls' (587), 'ssl' (465) ou 'none'
define('MAIL_FROM_EMAIL', getenv('MAIL_FROM_EMAIL') ?: 'notificacoes@uemasul.edu.br');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'SulaClass');
define('MAIL_DRIVER', getenv('MAIL_DRIVER') ?: 'smtp'); // 'smtp', 'mail' ou 'log'

// Configurações do Banco de Dados SIGAA (PostgreSQL - Réplica de Leitura)
define('SIGAA_DB_HOST', getenv('SIGAA_DB_HOST') ?: '147.15.22.109');
define('SIGAA_DB_PORT', getenv('SIGAA_DB_PORT') ?: '5432');
define('SIGAA_DB_NAME', getenv('SIGAA_DB_NAME') ?: 'uemasul_sigaa');
define('SIGAA_DB_USER', getenv('SIGAA_DB_USER') ?: 'desenvolvedor');
define('SIGAA_DB_PASS', getenv('SIGAA_DB_PASS') ?: '9gpYr2gmSvaDYiIKw1l0');

// Limpar resíduos de contas de teste legadas ou sessões de demonstração se existirem
if (
    (isset($_SESSION['usuario']['email']) && in_array(strtolower($_SESSION['usuario']['email']), ['carlos.silva@uemasul.edu.br', 'murilo@uemasul.edu.br', 'ana.souza@uemasul.edu.br', 'marcos.lima@uemasul.edu.br']))
    || (!empty($_SESSION['usuario']['google_id']) && str_starts_with((string)$_SESSION['usuario']['google_id'], 'google_sim_'))
) {
    unset($_SESSION['usuario']);
}

