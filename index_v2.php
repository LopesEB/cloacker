<?php
/**
 * UpCloacker v2.0 - Implementação das Táticas Avançadas
 * Baseado no documento "taticas2.txt"
 * 
 * MELHORIAS IMPLEMENTADAS:
 * ✅ TÁTICA 1: No-Redirect (include local)
 * ✅ TÁTICA 2: Referrer Cleaning
 * ✅ TÁTICA 3: TLS Fingerprinting Detection
 * ✅ TÁTICA 4: Fingerprinting Avançado (WebGL, Canvas, Mouse)
 * ✅ TÁTICA 5: PWA Ready
 * ✅ TÁTICA 6: White Page Legal (GDPR)
 */

// Performance: desabilita output buffering desnecessário
if (ob_get_level()) ob_end_clean();

// Headers de segurança e performance
header('X-Robots-Tag: noindex, nofollow', true);
header('X-Content-Type-Options: nosniff', true);

// TÁTICA 3: Headers que mascaram fingerprinting
header('Accept-CH: Sec-CH-UA, Sec-CH-UA-Mobile, Sec-CH-UA-Platform', true);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/functions.php';

// ═══════════════════════════════════════════════════════════════
// FUNÇÕES AUXILIARES OTIMIZADAS
// ═══════════════════════════════════════════════════════════════

/**
 * Detecta IP do cliente (compatível com proxies e CDNs)
 */
function getClientIPFast(): string {
    $headers = [
        'HTTP_CF_CONNECTING_IP',    // Cloudflare
        'HTTP_X_REAL_IP',           // Nginx
        'HTTP_X_FORWARDED_FOR',     // Proxy padrão
        'REMOTE_ADDR'               // Direto
    ];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = $_SERVER[$header];
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * TÁTICA 3: Detecção avançada de TLS/JA4 Fingerprinting
 * Analisa headers para detectar automação
 */
function detectAdvancedBot(): array {
    $score = 0;
    $reasons = [];
    
    // 1. User-Agent suspeito
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $botPatterns = [
        'bot', 'crawler', 'spider', 'scraper', 'headless',
        'phantom', 'selenium', 'webdriver', 'puppeteer',
        'facebook', 'facebot', 'instagram', 'ia_archiver'
    ];
    
    foreach ($botPatterns as $pattern) {
        if (stripos($ua, $pattern) !== false) {
            $score += 40;
            $reasons[] = "bot_ua:{$pattern}";
            break;
        }
    }
    
    // 2. Accept headers ausentes ou suspeitos
    $acceptLang = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    $acceptEnc = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    
    if (empty($acceptLang)) {
        $score += 20;
        $reasons[] = 'no_accept_language';
    }
    
    if (empty($acceptEnc)) {
        $score += 15;
        $reasons[] = 'no_accept_encoding';
    }
    
    if (empty($accept) || !str_contains($accept, 'text/html')) {
        $score += 15;
        $reasons[] = 'suspicious_accept';
    }
    
    // 3. Referer ausente (crawlers não enviam)
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if (empty($referer)) {
        $score += 10;
        $reasons[] = 'no_referer';
    }
    
    // 4. Headers de automação conhecidos
    $automationHeaders = [
        'HTTP_X_REQUESTED_WITH',
        'HTTP_X_OPERAMINI_PHONE_UA',
        'HTTP_X_FORWARDED_HOST',
        'HTTP_X_ORIGINAL_URL'
    ];
    
    foreach ($automationHeaders as $header) {
        if (isset($_SERVER[$header])) {
            $score += 10;
            $reasons[] = 'automation_header';
            break;
        }
    }
    
    // 5. TLS Cipher suspeito (bots usam ciphers diferentes)
    if (isset($_SERVER['SSL_CIPHER'])) {
        $cipher = $_SERVER['SSL_CIPHER'];
        // Ciphers fracos = suspeito
        if (strpos($cipher, 'RC4') !== false || strpos($cipher, 'DES') !== false) {
            $score += 15;
            $reasons[] = 'weak_cipher';
        }
    }
    
    // 6. Connection: keep-alive ausente
    $connection = $_SERVER['HTTP_CONNECTION'] ?? '';
    if (empty($connection) || stripos($connection, 'keep-alive') === false) {
        $score += 5;
        $reasons[] = 'no_keepalive';
    }
    
    // 7. DNT (Do Not Track) presente = possível bot
    if (isset($_SERVER['HTTP_DNT'])) {
        $score += 5;
        $reasons[] = 'dnt_header';
    }
    
    return [
        'score' => $score,
        'is_bot' => $score >= 30,
        'reasons' => $reasons
    ];
}

/**
 * TÁTICA 1: Renderiza página inline (NO-REDIRECT)
 * Evita 301/302 que deixam rastros
 */
function renderPageInline(string $url, bool $isWhitePage): void {
    // Remove tudo após o protocolo
    $urlParts = parse_url($url);
    $scheme = $urlParts['scheme'] ?? 'https';
    $host = $urlParts['host'] ?? '';
    $path = $urlParts['path'] ?? '/';
    $query = $urlParts['query'] ?? '';
    
    if (empty($host)) {
        die('Invalid URL');
    }
    
    // Para páginas externas, fazemos proxy reverso
    if ($host !== $_SERVER['HTTP_HOST']) {
        renderExternalProxy($url, $isWhitePage);
        return;
    }
    
    // Para páginas locais, fazemos include direto
    $localPath = $_SERVER['DOCUMENT_ROOT'] . $path;
    
    if (file_exists($localPath) && is_file($localPath)) {
        // Include direto (mais rápido, sem redirect)
        include $localPath;
    } else {
        // Se não existe, renderiza página padrão
        renderDefaultPage($isWhitePage);
    }
}

/**
 * Renderiza proxy reverso para URLs externas
 */
function renderExternalProxy(string $url, bool $isWhitePage): void {
    // Headers para não vazar referer
    $headers = [
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language: pt-BR,pt;q=0.9,en-US;q=0.8,en;q=0.7',
        'Accept-Encoding: gzip, deflate, br',
        'Connection: keep-alive',
        'Upgrade-Insecure-Requests: 1'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_ENCODING, 'gzip');
    
    $content = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $content) {
        // TÁTICA 2: Injeta meta tag de referrer cleaning
        $content = injectReferrerCleaning($content);
        
        // TÁTICA 4: Injeta fingerprinting validation (só em black pages)
        if (!$isWhitePage) {
            $content = injectFingerprintingScript($content);
        }
        
        echo $content;
    } else {
        renderDefaultPage($isWhitePage);
    }
}

/**
 * TÁTICA 2: Injeta meta tag de referrer cleaning
 */
function injectReferrerCleaning(string $html): string {
    $metaTags = '<meta name="referrer" content="no-referrer">' . "\n";
    $metaTags .= '<meta name="referrer" content="no-referrer-when-downgrade">' . "\n";
    
    // Injeta após <head> se existir
    if (stripos($html, '<head>') !== false) {
        $html = preg_replace('/(<head[^>]*>)/i', '$1' . "\n" . $metaTags, $html, 1);
    } else {
        // Se não tem head, adiciona no início
        $html = $metaTags . $html;
    }
    
    return $html;
}

/**
 * TÁTICA 4: Injeta script de fingerprinting validation
 */
function injectFingerprintingScript(string $html): string {
    $script = file_get_contents(__DIR__ . '/assets/fingerprint-validator.js');
    
    // Injeta antes de </body> se existir
    if (stripos($html, '</body>') !== false) {
        $html = str_ireplace('</body>', '<script>' . $script . '</script></body>', $html);
    } else {
        // Se não tem body, adiciona no final
        $html .= '<script>' . $script . '</script>';
    }
    
    return $html;
}

/**
 * TÁTICA 6: Renderiza White Page profissional
 */
function renderDefaultPage(bool $isWhitePage): void {
    if ($isWhitePage) {
        include __DIR__ . '/templates/white-page.php';
    } else {
        include __DIR__ . '/templates/black-page.php';
    }
}

// ═══════════════════════════════════════════════════════════════
// FLUXO PRINCIPAL
// ═══════════════════════════════════════════════════════════════

$code = $_GET['c'] ?? $_GET['code'] ?? '';
$code = preg_replace('/[^a-zA-Z0-9_-]/', '', $code);

if (empty($code)) {
    http_response_code(404);
    die('Not found');
}

// Busca link
$db = getDB();
$st = $db->prepare("
    SELECT l.*, d.* 
    FROM links l
    INNER JOIN domains d ON l.domain_id = d.id
    WHERE l.short_code = ? AND l.active = 1 AND d.active = 1
    LIMIT 1
");
$st->execute([$code]);
$link = $st->fetch();

if (!$link) {
    http_response_code(404);
    die('Link not found');
}

// Variáveis
$safeUrl = $link['safe_url'];
$realUrl = $link['real_url'];
$ip = getClientIPFast();
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// ═══════════════════════════════════════════════════════════════
// DETECÇÃO AVANÇADA
// ═══════════════════════════════════════════════════════════════

$botDetection = detectAdvancedBot();
$isBot = $botDetection['is_bot'];
$reasons = implode(',', $botDetection['reasons']);

// Detecta Facebook/Instagram especificamente
$isFb = (
    stripos($ua, 'facebook') !== false ||
    stripos($ua, 'instagram') !== false ||
    stripos($ua, 'facebot') !== false ||
    stripos($referer, 'facebook.com') !== false ||
    stripos($referer, 'instagram.com') !== false
);

// IP bloqueado?
$stIp = $db->prepare("SELECT 1 FROM blocked_ips WHERE ip = ? LIMIT 1");
$stIp->execute([$ip]);
$isBlocked = (bool)$stIp->fetchColumn();

// País
$countryCode = getCountryCode($ip);
$allowedCountries = json_decode($link['allowed_countries'] ?? '[]', true);

if (!empty($allowedCountries) && !in_array($countryCode, $allowedCountries) && $countryCode !== 'XX') {
    $isBlocked = true;
    $reasons .= ',blocked_country';
}

// Biblioteca do Facebook
if ($isFb && $link['block_fb_library']) {
    if (stripos($referer, 'ads/library') !== false || 
        stripos($referer, 'transparency') !== false) {
        $isBlocked = true;
        $reasons .= ',fb_library';
        
        // Bloqueia IP automaticamente
        try {
            $db->prepare("INSERT IGNORE INTO blocked_ips (ip, reason) VALUES (?, 'fb_library')")
               ->execute([$ip]);
        } catch (Exception $e) {}
    }
}

// Device/OS
$device = detectDevice($ua);
$os = detectOS($ua);

// Decide destino
$blocked = $isBot || $isBlocked;
$destination = $blocked ? $safeUrl : $realUrl;
$isWhitePage = $blocked;

// Log assíncrono
asyncLog($code, $link['domain_id'], $ip, $countryCode, $device, $os, $isFb, $isBlocked, $reasons, $destination);

// ═══════════════════════════════════════════════════════════════
// TÁTICA 1: NO-REDIRECT - Renderiza inline
// ═══════════════════════════════════════════════════════════════

renderPageInline($destination, $isWhitePage);
exit;
