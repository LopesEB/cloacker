<?php
// ══════════════════════════════════════════════════════════
// CONFIGURAÇÃO PRINCIPAL — edite as linhas marcadas com <--
// ══════════════════════════════════════════════════════════
define('BASE_URL',        'https://upproclk.online');  // <-- URL do seu site (sem / no final)
define('ADMIN_PATH',      BASE_URL . '/admin');
define('TIMEZONE',        'America/Sao_Paulo');
define('SESSION_NAME',    'clk_session');
define('SESSION_LIFETIME', 3600 * 8); // 8 horas

date_default_timezone_set(TIMEZONE);

// MUST be called before any session_start()
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly'  => true,
        'samesite' => 'Lax',
    ]);
}

define('FB_LIBRARY_PATTERNS', [
    'referers' => [
        'facebook.com/ads/library',
        'facebook.com/adsmanager',
        'facebook.com/ads/manager',
        'fb.com/ads',
        'adsarchive',
        'facebook.com/ad_library',
    ],
    'agents' => [
        'facebookexternalhit',
        'Facebot',
        'FacebookBot',
    ],
    'params' => ['ad_id','adset_id','campaign_id','fb_action_ids'],
]);

define('COUNTRIES', [
    'BR' => 'Brasil',
    'US' => 'Estados Unidos',
    'PT' => 'Portugal',
    'AR' => 'Argentina',
    'MX' => 'México',
    'CO' => 'Colômbia',
    'CL' => 'Chile',
    'PE' => 'Peru',
    'UY' => 'Uruguai',
    'PY' => 'Paraguai',
    'BO' => 'Bolívia',
    'VE' => 'Venezuela',
    'EC' => 'Equador',
    'ES' => 'Espanha',
    'DE' => 'Alemanha',
    'FR' => 'França',
    'IT' => 'Itália',
    'GB' => 'Reino Unido',
    'CA' => 'Canadá',
    'AU' => 'Austrália',
    'JP' => 'Japão',
    'CN' => 'China',
    'IN' => 'Índia',
    'AF' => 'Afeganistão',
    'OTHER' => 'Outros',
]);
