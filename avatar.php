<?php
/**
 * ==============================================================================
 * SulaClass - Proxy e Cache Local de Avatares
 * Garante exibição instantânea das fotos de perfil do Google sem bloqueios
 * de CORS, Referrer ou extensões de privacidade do navegador.
 * ==============================================================================
 */

require_once __DIR__ . '/config/config.php';

$userId = (int)($_GET['uid'] ?? 0);
$cacheDir = __DIR__ . '/uploads/avatars';

if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0777, true);
}

$localFile = $cacheDir . '/user_' . $userId . '.jpg';

// 1. Se o arquivo já existe em cache e tem conteúdo válido, serve direto do disco (ultrarrápido)
if ($userId > 0 && file_exists($localFile) && filesize($localFile) > 100) {
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=604800');
    header('X-Avatar-Source: local-cache');
    readfile($localFile);
    exit;
}

// 2. Se não está em cache, consulta o avatar do usuário no banco de dados
$avatarUrl = null;
$nome = 'Usuário';

if ($userId > 0) {
    try {
        require_once __DIR__ . '/config/database.php';
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT nome, avatar FROM usuarios WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $avatarUrl = $row['avatar'];
            $nome = $row['nome'] ?? 'Usuário';
        }
    } catch (\Throwable $e) {
        // Silenciar erro de DB
    }
}

// 3. Se houver URL do Google, baixa no servidor e salva no cache local
if (!empty($avatarUrl) && str_contains($avatarUrl, 'googleusercontent.com')) {
    if (function_exists('curl_init')) {
        $ch = curl_init($avatarUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $imgData = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($imgData) && strlen($imgData) > 100) {
            @file_put_contents($localFile, $imgData);
            header('Content-Type: image/jpeg');
            header('Cache-Control: public, max-age=604800');
            header('X-Avatar-Source: google-fetched');
            echo $imgData;
            exit;
        }
    }
}

// 4. Se tiver arquivo local existente mesmo antigo, serve ele
if ($userId > 0 && file_exists($localFile) && filesize($localFile) > 0) {
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=86400');
    readfile($localFile);
    exit;
}

// 5. Fallback para ui-avatars caso não tenha foto no Google
$nomeLimpo = trim(preg_replace('/[()]/', '', $nome));
$fallbackUrl = 'https://ui-avatars.com/api/?name=' . urlencode($nomeLimpo ?: 'Docente') . '&background=047857&color=fff';
header('Location: ' . $fallbackUrl);
exit;

