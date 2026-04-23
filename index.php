<?php
/**
 * CLOAKER PRO v8 — Ultra-Fast Redirector
 */

if (ob_get_level()) ob_end_clean();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/config.php';

if (!function_exists('str_contains')) {
    function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; }
}

// ═══════════════════════════════════════════════════════════
// HELPER FUNCTIONS (defined first to avoid any call-before-define issue)
// ═══════════════════════════════════════════════════════════

function getClientIPFast(): string {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'] as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = trim(explode(',', $_SERVER[$h])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

function getDefaultSafe(): string {
    try {
        $db = getDB();
        $st = $db->prepare("SELECT config_value FROM settings WHERE config_key = 'default_safe_url'");
        $st->execute();
        $url = $st->fetchColumn();
        if ($url) return $url;
    } catch (\Exception $e) {}
    return 'https://www.google.com';
}

function fastRedirect(string $url, bool $preserveParams = false): void {
    if (!preg_match('/^https?:\/\//i', $url)) $url = 'https://' . $url;
    
    // Preserva parâmetros GET (UTM e outros) se solicitado
    if ($preserveParams && !empty($_GET)) {
        $params = $_GET;
        // Remove o parâmetro 'slug' interno do cloacker
        unset($params['slug']);
        
        if (!empty($params)) {
            $queryString = http_build_query($params);
            $separator = (strpos($url, '?') !== false) ? '&' : '?';
            $url .= $separator . $queryString;
        }
    }
    
    header('HTTP/1.1 302 Found');
    header('Location: ' . $url);
    header('Cache-Control: no-cache, no-store');
    header('Connection: close');
    echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"><script>window.location.replace("' . addslashes($url) . '");</script></head><body></body></html>';
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        ignore_user_abort(true);
        flush();
    }
    exit;
}

function asyncLog($code, $domainId, $ip, $country, $device, $os, $isFb, $isBlocked, $reason, $dest): void {
    try {
        $db = getDB();
        $db->prepare("INSERT INTO access_logs
            (link_code, domain_id, ip, country_code, user_agent, referer, device_type, os_type, is_fb_library, is_blocked, block_reason, destination)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([
            $code, $domainId, $ip, $country,
            substr(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '', 0, 500),
            substr(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '', 0, 500),
            $device, $os, $isFb ? 1 : 0, $isBlocked ? 1 : 0, $reason, $dest
        ]);
    } catch (\Exception $e) {}
}

// ═══════════════════════════════════════════════════════════
// MAIN LOGIC
// ═══════════════════════════════════════════════════════════

$slug = isset($_GET['slug']) ? $_GET['slug'] : '';
$code = preg_replace('/[^a-zA-Z0-9]/', '', trim($slug));

if (empty($code)) {
    $uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $path = trim(parse_url($uri, PHP_URL_PATH), '/');
    if (!empty($path) && $path !== 'index.php') {
        $code = preg_replace('/[^a-zA-Z0-9]/', '', $path);
    }
}

if (empty($code)) {
    fastRedirect(getDefaultSafe());
}

$db = getDB();
$st = $db->prepare("
    SELECT l.id, l.domain_id, l.active,
           d.real_url, d.safe_url, d.active AS domain_active,
           d.allow_mobile, d.allow_desktop,
           d.allow_android, d.allow_iphone, d.allow_ipad,
           d.allow_windows, d.allow_mac, d.allow_linux,
           d.allowed_countries, d.blocked_referers, d.block_fb_library
    FROM links l
    JOIN domains d ON d.id = l.domain_id
    WHERE l.code = ? LIMIT 1
");
$st->execute([$code]);
$link = $st->fetch();

if (!$link || !$link['active'] || !$link['domain_active']) {
    fastRedirect(getDefaultSafe());
}

$safeUrl  = $link['safe_url'];
$realUrl  = $link['real_url'];
$domainId = (int)$link['domain_id'];
$ua       = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
$ip       = getClientIPFast();

// ── 1. BOT DETECTION ──
$bots = ['bot','crawl','spider','slurp','mediapartners','AdsBot','Googlebot','bingbot','facebookexternalhit','Facebot'];
$isBot = false;
foreach ($bots as $b) {
    if (stripos($ua, $b) !== false) { $isBot = true; break; }
}
if ($isBot) {
    asyncLog($code, $domainId, $ip, 'XX', 'bot', 'other', true, false, 'bot_detected', 'safe');
    fastRedirect($safeUrl);
}

// ── 2. IP BLOCKED ──
$stIp = $db->prepare("SELECT 1 FROM blocked_ips WHERE ip = ? AND (domain_id IS NULL OR domain_id = ?) LIMIT 1");
$stIp->execute([$ip, $domainId]);
if ($stIp->fetchColumn()) {
    asyncLog($code, $domainId, $ip, 'XX', 'unknown', 'other', false, true, 'ip_blocked', 'safe');
    fastRedirect($safeUrl);
}

// ── 3. FACEBOOK LIBRARY ──
$isFb    = false;
$referer = strtolower(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');
$uaLower = strtolower($ua);
foreach (FB_LIBRARY_PATTERNS['referers'] as $r) {
    if (strpos($referer, $r) !== false) { $isFb = true; break; }
}
if (!$isFb) {
    foreach (FB_LIBRARY_PATTERNS['agents'] as $a) {
        if (strpos($uaLower, strtolower($a)) !== false) { $isFb = true; break; }
    }
}
if (!$isFb) {
    foreach (FB_LIBRARY_PATTERNS['params'] as $p) {
        if (isset($_GET[$p])) { $isFb = true; break; }
    }
}
if ($isFb && $link['block_fb_library']) {
    try { $db->prepare("INSERT IGNORE INTO blocked_ips (ip, reason, domain_id) VALUES (?,?,?)")->execute([$ip, 'FB Ads Library', $domainId]); } catch (\Exception $e) {}
    asyncLog($code, $domainId, $ip, 'XX', 'unknown', 'other', true, false, 'fb_library', 'safe');
    fastRedirect($safeUrl);
}

// ── 4. BLOCKED REFERER ──
$blockedRefs = json_decode(isset($link['blocked_referers']) ? $link['blocked_referers'] : '[]', true);
if (!empty($blockedRefs) && is_array($blockedRefs)) {
    foreach ($blockedRefs as $pattern) {
        if (!empty($pattern) && strpos($referer, strtolower($pattern)) !== false) {
            try { $db->prepare("INSERT IGNORE INTO blocked_ips (ip, reason, domain_id) VALUES (?,?,?)")->execute([$ip, 'Blocked referer: ' . $referer, $domainId]); } catch (\Exception $e) {}
            asyncLog($code, $domainId, $ip, 'XX', 'unknown', 'other', false, false, 'blocked_referer', 'safe');
            fastRedirect($safeUrl);
        }
    }
}

// ── 5. OS/DEVICE DETECTION ──
$os = 'other'; $device = 'unknown';
if (stripos($ua, 'Android') !== false) {
    $os = 'android'; $device = 'mobile';
    if (stripos($ua, 'Tablet') !== false || stripos($ua, 'SM-T') !== false) $device = 'tablet';
} elseif (stripos($ua, 'iPhone') !== false) {
    $os = 'iphone'; $device = 'mobile';
} elseif (stripos($ua, 'iPad') !== false) {
    $os = 'ipad'; $device = 'tablet';
} elseif (stripos($ua, 'Windows Phone') !== false) {
    $os = 'windows'; $device = 'mobile';
} elseif (stripos($ua, 'Windows') !== false) {
    $os = 'windows'; $device = 'desktop';
} elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS X') !== false) {
    $os = 'mac'; $device = 'desktop';
} elseif (stripos($ua, 'CrOS') !== false) {
    $os = 'linux'; $device = 'desktop';
} elseif (stripos($ua, 'Linux') !== false) {
    $os = 'linux'; $device = 'desktop';
}

// ── 6. COUNTRY CHECK ──
$countryCode = 'XX';
if (in_array($ip, ['127.0.0.1','::1','0.0.0.0'])) {
    $countryCode = 'BR';
} elseif (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
    $cc = strtoupper(trim($_SERVER['HTTP_CF_IPCOUNTRY']));
    if (strlen($cc) === 2) $countryCode = $cc;
} else {
    $allowedCountries = json_decode(isset($link['allowed_countries']) ? $link['allowed_countries'] : '[]', true);
    if (!empty($allowedCountries) && is_array($allowedCountries)) {
        if (function_exists('curl_init')) {
            $ch = curl_init("http://ip-api.com/json/{$ip}?fields=countryCode");
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2, CURLOPT_CONNECTTIMEOUT => 1]);
            $res = curl_exec($ch); curl_close($ch);
            if ($res) { $data = json_decode($res, true); if (!empty($data['countryCode'])) $countryCode = strtoupper($data['countryCode']); }
        }
    }
}

$allowedCountries = json_decode(isset($link['allowed_countries']) ? $link['allowed_countries'] : '[]', true);
if (!empty($allowedCountries) && is_array($allowedCountries) && $countryCode !== 'XX') {
    if (!in_array(strtoupper($countryCode), array_map('strtoupper', $allowedCountries))) {
        asyncLog($code, $domainId, $ip, $countryCode, $device, $os, $isFb, false, 'country_blocked', 'safe');
        fastRedirect($safeUrl);
    }
}

// ── 7. DEVICE/OS FILTER ──
$blocked = false;
if ($device === 'mobile' || $device === 'tablet') {
    if (empty($link['allow_mobile'])) $blocked = true;
} elseif ($device === 'desktop') {
    if (empty($link['allow_desktop'])) $blocked = true;
}
if (!$blocked) {
    $osMap = ['android'=>'allow_android','iphone'=>'allow_iphone','ipad'=>'allow_ipad','windows'=>'allow_windows','mac'=>'allow_mac','linux'=>'allow_linux'];
    if (isset($osMap[$os]) && empty($link[$osMap[$os]])) $blocked = true;
}
if ($blocked) {
    try { $db->prepare("INSERT IGNORE INTO blocked_ips (ip, reason, domain_id) VALUES (?,?,?)")->execute([$ip, "OS/device blocked: {$os}/{$device}", $domainId]); } catch (\Exception $e) {}
    asyncLog($code, $domainId, $ip, $countryCode, $device, $os, $isFb, false, "os_blocked:{$os}", 'safe');
    fastRedirect($safeUrl);
}

// ✅ APROVADO
asyncLog($code, $domainId, $ip, $countryCode, $device, $os, $isFb, false, null, 'real');
fastRedirect($realUrl, true); // ✅ Preserva parâmetros UTM para URL real
