<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/config.php';

// ── Compatibilidade PHP 7 ─────────────────────────────────────
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

// ── IP ────────────────────────────────────────────────────────
function getClientIP(): string {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'] as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = trim(explode(',', $_SERVER[$h])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

// ── COUNTRY ──────────────────────────────────────────────────
function getCountryCode(string $ip): string {
    if (in_array($ip, ['127.0.0.1','::1','0.0.0.0'])) return 'BR';
    if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
        $cc = strtoupper(trim($_SERVER['HTTP_CF_IPCOUNTRY']));
        if (strlen($cc) === 2) return $cc;
    }
    if (function_exists('curl_init')) {
        try {
            $ch = curl_init("http://ip-api.com/json/{$ip}?fields=countryCode");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
            ]);
            $res = curl_exec($ch);
            curl_close($ch);
            if ($res) {
                $data = json_decode($res, true);
                if (!empty($data['countryCode'])) return strtoupper($data['countryCode']);
            }
        } catch (Exception $e) {}
    }
    return 'XX';
}

// ── OS / DISPOSITIVO ─────────────────────────────────────────
function detectOsAndDevice(): array {
    $ua     = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $os     = 'other';
    $device = 'unknown';

    $bots = ['bot','crawl','spider','slurp','mediapartners','AdsBot','Googlebot','bingbot','facebookexternalhit','Facebot'];
    foreach ($bots as $b) {
        if (stripos($ua, $b) !== false) { return ['os' => 'other', 'device' => 'bot']; }
    }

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

    return ['os' => $os, 'device' => $device];
}

// ── FACEBOOK LIBRARY ─────────────────────────────────────────
function isFbLibrary(): bool {
    $referer = strtolower(isset($_SERVER['HTTP_REFERER'])    ? $_SERVER['HTTP_REFERER']    : '');
    $ua      = strtolower(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '');
    foreach (FB_LIBRARY_PATTERNS['referers'] as $r) {
        if (strpos($referer, $r) !== false) return true;
    }
    foreach (FB_LIBRARY_PATTERNS['agents'] as $a) {
        if (strpos($ua, strtolower($a)) !== false) return true;
    }
    foreach (FB_LIBRARY_PATTERNS['params'] as $p) {
        if (isset($_GET[$p])) return true;
    }
    return false;
}

// ── BLOCKED REFERER ──────────────────────────────────────────
function isBlockedReferer(array $domain): bool {
    $blocked = json_decode(isset($domain['blocked_referers']) ? $domain['blocked_referers'] : '[]', true);
    if (empty($blocked) || !is_array($blocked)) return false;
    $referer = strtolower(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');
    foreach ($blocked as $pattern) {
        if (!empty($pattern) && strpos($referer, strtolower($pattern)) !== false) return true;
    }
    return false;
}

// ── IP BLOCKED ───────────────────────────────────────────────
function isIpBlocked(string $ip, $domainId = null): bool {
    $db = getDB();
    $st = $db->prepare("SELECT id FROM blocked_ips WHERE ip = ? AND (domain_id IS NULL OR domain_id = ?) LIMIT 1");
    $st->execute([$ip, $domainId]);
    return (bool)$st->fetch();
}

// ── COUNTRY ALLOWED ─────────────────────────────────────────
function isCountryAllowed(string $countryCode, array $domain): bool {
    $allowed = json_decode(isset($domain['allowed_countries']) ? $domain['allowed_countries'] : '[]', true);
    if (empty($allowed) || !is_array($allowed)) return true;
    if ($countryCode === 'XX') return true;
    return in_array(strtoupper($countryCode), array_map('strtoupper', $allowed));
}

// ── OS ALLOWED ───────────────────────────────────────────────
function isOsAllowed(string $os, string $device, array $domain): bool {
    if ($device === 'mobile' || $device === 'tablet') {
        if (empty($domain['allow_mobile'])) return false;
    } elseif ($device === 'desktop') {
        if (empty($domain['allow_desktop'])) return false;
    }
    $osMap = [
        'android' => 'allow_android',
        'iphone'  => 'allow_iphone',
        'ipad'    => 'allow_ipad',
        'windows' => 'allow_windows',
        'mac'     => 'allow_mac',
        'linux'   => 'allow_linux',
    ];
    if (isset($osMap[$os])) {
        return !empty($domain[$osMap[$os]]);
    }
    return true;
}

// ── LOG ──────────────────────────────────────────────────────
function logAccess(array $data): void {
    try {
        $db = getDB();
        $db->prepare("INSERT INTO access_logs
            (link_code, domain_id, ip, country_code, user_agent, referer, device_type, os_type, is_fb_library, is_blocked, block_reason, destination)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([
            isset($data['link_code'])     ? $data['link_code']     : null,
            isset($data['domain_id'])     ? $data['domain_id']     : null,
            isset($data['ip'])            ? $data['ip']            : null,
            isset($data['country_code'])  ? $data['country_code']  : null,
            substr(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '', 0, 500),
            substr(isset($_SERVER['HTTP_REFERER'])    ? $_SERVER['HTTP_REFERER']    : '', 0, 500),
            isset($data['device_type'])   ? $data['device_type']   : 'unknown',
            isset($data['os_type'])       ? $data['os_type']       : 'other',
            !empty($data['is_fb_library']) ? 1 : 0,
            !empty($data['is_blocked'])    ? 1 : 0,
            isset($data['block_reason'])  ? $data['block_reason']  : null,
            isset($data['destination'])   ? $data['destination']   : 'safe',
        ]);
    } catch (Exception $e) {}
}

// ── BLOCK IP ────────────────────────────────────────────────
function blockIp(string $ip, string $reason = '', $domainId = null): void {
    try {
        $db = getDB();
        $db->prepare("INSERT IGNORE INTO blocked_ips (ip, reason, domain_id) VALUES (?,?,?)")
           ->execute([$ip, $reason, $domainId]);
    } catch (Exception $e) {}
}

// ── GENERATE CODE ───────────────────────────────────────────
function uniqueCode(): string {
    $chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $len   = strlen($chars);
    $db    = getDB();
    do {
        $code = '';
        for ($i = 0; $i < 12; $i++) $code .= $chars[random_int(0, $len - 1)];
        $st = $db->prepare("SELECT id FROM links WHERE code = ?");
        $st->execute([$code]);
    } while ($st->fetch());
    return $code;
}

// ── AUTH ─────────────────────────────────────────────────────
function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php'); exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: index.php'); exit;
    }
}

function isAdmin(): bool {
    return !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function currentUser(): array {
    return [
        'id'    => isset($_SESSION['user_id'])    ? $_SESSION['user_id']    : 0,
        'email' => isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '',
        'name'  => isset($_SESSION['user_name'])  ? $_SESSION['user_name']  : '',
        'role'  => isset($_SESSION['user_role'])  ? $_SESSION['user_role']  : 'user',
    ];
}

function getUserId(): int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
}

function checkLogin(string $email, string $pass): bool {
    $db = getDB();
    $st = $db->prepare("SELECT * FROM users WHERE email = ? AND active = 1 LIMIT 1");
    $st->execute([$email]);
    $user = $st->fetch();
    if (!$user) return false;
    if (!password_verify($pass, $user['password'])) return false;

    // Ensure session is started with the correct name
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['admin_logged'] = true;
    $_SESSION['admin_user']   = $user['name'] ? $user['name'] : $user['email'];
    return true;
}

// ── BASE URL (from DB settings, fallback to config) ─────────
function getBaseUrl(): string {
    try {
        $db = getDB();
        $st = $db->prepare("SELECT config_value FROM settings WHERE config_key = 'base_url'");
        $st->execute();
        $val = $st->fetchColumn();
        if ($val) return rtrim($val, '/');
    } catch (Exception $e) {}
    return rtrim(BASE_URL, '/');
}

// ── LOGO ────────────────────────────────────────────────────
function getSiteLogo(): string {
    try {
        $db = getDB();
        $st = $db->prepare("SELECT config_value FROM settings WHERE config_key = 'site_logo'");
        $st->execute();
        $val = $st->fetchColumn();
        if ($val && file_exists(__DIR__ . '/../uploads/' . $val)) {
            return '/uploads/' . $val;
        }
    } catch (Exception $e) {}
    return '';
}

// ── ENSURE UPLOADS DIR ──────────────────────────────────────
function ensureUploadsDir(): string {
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

// ── SAFE REDIRECT (stealth - for admin pages) ───────────────
function safeRedirect(string $url): void {
    if (!preg_match('/^https?:\/\//i', $url)) $url = 'https://' . $url;
    header('HTTP/1.1 302 Found');
    header('Location: ' . $url);
    header('Cache-Control: no-cache, no-store');
    echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"><script>window.location.replace("' . addslashes($url) . '");</script></head><body></body></html>';
    exit;
}
