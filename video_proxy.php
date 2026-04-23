<?php
/**
 * VIDEO PROXY - Serve vídeos diferentes baseado no detector
 * 
 * USO:
 * 1. Faça upload dos vídeos (fake e real) no servidor
 * 2. No Facebook Ads, use esta URL:
 *    https://upproclk.online/video_proxy.php?id=CREATIVE_ID
 * 3. O sistema detecta automaticamente e serve o vídeo correto
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Range, Accept-Encoding');

require_once __DIR__ . '/config/db.php';

// ID do criativo
$creativeId = (int)($_GET['id'] ?? 0);

if ($creativeId === 0) {
    http_response_code(404);
    die('Creative not found');
}

try {
    $db = getDB();
    
    // Busca criativo
    $stmt = $db->prepare("SELECT * FROM ad_creatives WHERE id = ? AND active = 1");
    $stmt->execute([$creativeId]);
    $creative = $stmt->fetch();
    
    if (!$creative) {
        http_response_code(404);
        die('Creative not found');
    }
    
    // ══════════════════════════════════════════════════════════
    // DETECÇÃO DO TIPO DE VISUALIZADOR (AGRESSIVA)
    // ══════════════════════════════════════════════════════════
    
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    
    $isFacebookBot = false;
    $isLibrary = false;
    
    // ═══════════════════════════════════════════════════════════
    // ESTRATÉGIA: SEMPRE MOSTRAR ISCA PARA FACEBOOK
    // Só mostra REAL se vier de referrer específico ou parâmetro
    // ═══════════════════════════════════════════════════════════
    
    // Detecta se vem do Facebook (qualquer coisa FB = ISCA)
    $facebookPatterns = [
        'facebook',
        'fbcdn',
        'fbsbx',
        'instagram',
        'facebookexternalhit',
        'facebot',
        'ia_archiver',
    ];
    
    foreach ($facebookPatterns as $pattern) {
        if (stripos($userAgent, $pattern) !== false || 
            stripos($referer, $pattern) !== false) {
            $isFacebookBot = true;
            break;
        }
    }
    
    // Detecta biblioteca de anúncios
    $libraryPatterns = [
        'ads/library',
        'ad_library',
        'transparency',
        'adsarchive',
        'ads.facebook.com',
        'business.facebook.com',
    ];
    
    foreach ($libraryPatterns as $pattern) {
        if (stripos($referer, $pattern) !== false || 
            stripos($requestUri, $pattern) !== false) {
            $isLibrary = true;
            $isFacebookBot = true;
            break;
        }
    }
    
    // Detecta IPs do Facebook (ranges conhecidos)
    $facebookIPRanges = [
        '31.13.', '66.220.', '69.63.', '69.171.',
        '74.119.', '173.252.', '204.15.', '157.240.',
        '185.60.', '129.134.', '179.60.', '185.89.',
    ];
    
    foreach ($facebookIPRanges as $range) {
        if (strpos($ip, $range) === 0) {
            $isFacebookBot = true;
            break;
        }
    }
    
    // Se não tem referer = SUSPEITO (crawlers)
    if (empty($referer)) {
        $isFacebookBot = true;
    }
    
    // OVERRIDE: Parâmetro secreto para forçar vídeo real
    // Use: video_proxy.php?id=1&real=SENHA_SECRETA
    $forceReal = $_GET['real'] ?? '';
    if ($forceReal === 'minhaSenha123') {
        $isFacebookBot = false;
        $isLibrary = false;
    }
    
    // ══════════════════════════════════════════════════════════
    // DECIDE QUAL VÍDEO SERVIR
    // ══════════════════════════════════════════════════════════
    
    if ($isFacebookBot || $isLibrary) {
        // Biblioteca/Bot - Serve vídeo FAKE
        $videoPath = $creative['fake_file'];
        $viewType = 'library';
    } else {
        // Usuário real - Serve vídeo REAL
        $videoPath = $creative['real_file'];
        $viewType = 'real';
    }
    
    // ══════════════════════════════════════════════════════════
    // LOG DA VISUALIZAÇÃO
    // ══════════════════════════════════════════════════════════
    
    $logStmt = $db->prepare("
        INSERT INTO ad_creative_logs 
        (creative_id, ip, user_agent, referer, view_type, is_bot)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $logStmt->execute([
        $creativeId,
        $ip,
        substr($userAgent, 0, 500),
        substr($referer, 0, 500),
        $viewType,
        $isFacebookBot ? 1 : 0
    ]);
    
    // Atualiza contadores
    if ($viewType === 'library') {
        $db->prepare("UPDATE ad_creatives SET views_library = views_library + 1 WHERE id = ?")
           ->execute([$creativeId]);
    } else {
        $db->prepare("UPDATE ad_creatives SET views_real = views_real + 1 WHERE id = ?")
           ->execute([$creativeId]);
    }
    
    // ══════════════════════════════════════════════════════════
    // SERVE O VÍDEO
    // ══════════════════════════════════════════════════════════
    
    if (!file_exists($videoPath)) {
        http_response_code(404);
        die('Video file not found');
    }
    
    $fileSize = filesize($videoPath);
    $fileInfo = pathinfo($videoPath);
    $extension = strtolower($fileInfo['extension']);
    
    // Define Content-Type baseado na extensão
    $contentTypes = [
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'ogg' => 'video/ogg',
        'mov' => 'video/quicktime',
        'avi' => 'video/x-msvideo',
    ];
    
    $contentType = $contentTypes[$extension] ?? 'application/octet-stream';
    
    // Suporte a Range Requests (streaming)
    $start = 0;
    $end = $fileSize - 1;
    
    if (isset($_SERVER['HTTP_RANGE'])) {
        $range = $_SERVER['HTTP_RANGE'];
        $range = str_replace('bytes=', '', $range);
        $parts = explode('-', $range);
        $start = intval($parts[0]);
        $end = !empty($parts[1]) ? intval($parts[1]) : $end;
        
        header('HTTP/1.1 206 Partial Content');
        header("Content-Range: bytes $start-$end/$fileSize");
    } else {
        header('HTTP/1.1 200 OK');
    }
    
    header("Content-Type: $contentType");
    header("Content-Length: " . ($end - $start + 1));
    header('Accept-Ranges: bytes');
    header('Cache-Control: public, max-age=3600');
    
    // Abre arquivo e envia
    $fp = fopen($videoPath, 'rb');
    fseek($fp, $start);
    
    $buffer = 8192;
    $remaining = $end - $start + 1;
    
    while ($remaining > 0 && !feof($fp)) {
        $read = min($buffer, $remaining);
        echo fread($fp, $read);
        $remaining -= $read;
        flush();
    }
    
    fclose($fp);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log('Video Proxy Error: ' . $e->getMessage());
    die('Server error');
}
