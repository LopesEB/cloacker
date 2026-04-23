<?php
/**
 * CLOAKING PAGE - Implementação das Táticas Avançadas
 * Baseado no documento "taticas2.txt"
 * 
 * TÁTICA 1: No-Redirect (tudo na mesma requisição)
 * TÁTICA 2: Referrer Cleaning
 * TÁTICA 5: Fingerprinting avançado
 */

// Desabilita cache
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// CORS para pixel
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/config/db.php';

// Pega ID da campanha
$campaignId = (int)($_GET['id'] ?? 0);

if ($campaignId === 0) {
    http_response_code(404);
    die('Campaign not found');
}

// Busca campanha
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM ad_creatives WHERE id = ? AND active = 1");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();
    
    if (!$campaign) {
        http_response_code(404);
        die('Campaign not found');
    }
} catch (Exception $e) {
    http_response_code(500);
    die('Server error');
}

// ═══════════════════════════════════════════════════════════════
// DETECÇÃO AVANÇADA (Baseada nas táticas)
// ═══════════════════════════════════════════════════════════════

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
$acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';

$isBot = false;
$reason = '';

// 1. User-Agent suspeito
$botPatterns = [
    'bot', 'crawler', 'spider', 'facebook', 'instagram', 
    'facebot', 'ia_archiver', 'headless', 'phantom', 
    'selenium', 'webdriver', 'puppeteer'
];

foreach ($botPatterns as $pattern) {
    if (stripos($userAgent, $pattern) !== false) {
        $isBot = true;
        $reason = 'bot_ua';
        break;
    }
}

// 2. Sem referer = crawler
if (empty($referer) && !$isBot) {
    $isBot = true;
    $reason = 'no_referer';
}

// 3. IP do Facebook
$fbRanges = [
    '31.13.', '66.220.', '69.63.', '69.171.', '74.119.', 
    '173.252.', '204.15.', '157.240.', '185.60.', '129.134.'
];

foreach ($fbRanges as $range) {
    if (strpos($ip, $range) === 0) {
        $isBot = true;
        $reason = 'fb_ip';
        break;
    }
}

// 4. Headers suspeitos (bots geralmente não enviam)
if (empty($acceptLanguage) || empty($acceptEncoding)) {
    $isBot = true;
    $reason = 'missing_headers';
}

// Override para testes (parâmetro secreto)
if (isset($_GET['override']) && $_GET['override'] === 'minhaSenha123') {
    $isBot = false;
    $reason = 'override';
}

// Log da visita
try {
    $logStmt = $db->prepare("
        INSERT INTO ad_creative_logs 
        (creative_id, ip, user_agent, referer, view_type, is_bot)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $logStmt->execute([
        $campaignId,
        $ip,
        substr($userAgent, 0, 500),
        substr($referer, 0, 500),
        $isBot ? 'library' : 'real',
        $isBot ? 1 : 0
    ]);
    
    // Atualiza contadores
    if ($isBot) {
        $db->prepare("UPDATE ad_creatives SET views_library = views_library + 1 WHERE id = ?")
           ->execute([$campaignId]);
    } else {
        $db->prepare("UPDATE ad_creatives SET views_real = views_real + 1 WHERE id = ?")
           ->execute([$campaignId]);
    }
} catch (Exception $e) {
    // Continua mesmo se log falhar
}

// ═══════════════════════════════════════════════════════════════
// RENDERIZA A PÁGINA (NO-REDIRECT - tudo na mesma requisição)
// ═══════════════════════════════════════════════════════════════

$pageType = $isBot ? 'white' : 'black';
$videoUrl = $isBot ? $campaign['fake_file'] : $campaign['real_file'];
$cdnUrl = $campaign['cdn_url'] ?? '';

// Converte path local para URL
if (strpos($videoUrl, '/') === 0 || strpos($videoUrl, ':\\') !== false) {
    $videoUrl = str_replace(__DIR__, '', $videoUrl);
    $videoUrl = str_replace('\\', '/', $videoUrl);
    if ($pageType === 'black' && !empty($cdnUrl)) {
        $videoUrl = rtrim($cdnUrl, '/') . '/' . basename($videoUrl);
    } else {
        $videoUrl = '/' . ltrim($videoUrl, '/');
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- TÁTICA 2: REFERRER CLEANING -->
    <meta name="referrer" content="no-referrer">
    <meta name="referrer" content="no-referrer-when-downgrade">
    
    <!-- Meta tags para SEO (White Page) -->
    <?php if ($isBot): ?>
    <meta name="description" content="Conteúdo educacional e informativo">
    <meta property="og:title" content="Informações Úteis">
    <meta property="og:description" content="Conteúdo de qualidade">
    <meta property="og:image" content="<?= htmlspecialchars($videoUrl) ?>">
    <?php endif; ?>
    
    <title><?= $isBot ? 'Informações' : $campaign['name'] ?></title>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: <?= $isBot ? '#f5f5f5' : '#000' ?>;
            color: <?= $isBot ? '#333' : '#fff' ?>;
            overflow-x: hidden;
        }
        .container {
            max-width: <?= $isBot ? '1200px' : '600px' ?>;
            margin: 0 auto;
            padding: 20px;
        }
        .video-container {
            position: relative;
            width: 100%;
            background: #000;
            border-radius: <?= $isBot ? '8px' : '0' ?>;
            overflow: hidden;
            margin-bottom: 30px;
        }
        video {
            width: 100%;
            height: auto;
            display: block;
        }
        <?php if (!$isBot): ?>
        .cta-button {
            display: block;
            width: 100%;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            text-align: center;
            text-decoration: none;
            border-radius: 12px;
            font-size: 20px;
            font-weight: 700;
            margin: 20px 0;
            border: none;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .cta-button:hover {
            transform: scale(1.05);
        }
        <?php endif; ?>
        
        /* White Page Styling */
        <?php if ($isBot): ?>
        .white-content {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: 20px 0;
        }
        .white-content h1 {
            font-size: 28px;
            margin-bottom: 20px;
            color: #2c3e50;
        }
        .white-content p {
            line-height: 1.8;
            color: #555;
            margin-bottom: 15px;
        }
        footer {
            background: #2c3e50;
            color: #fff;
            padding: 40px 20px;
            margin-top: 60px;
            text-align: center;
        }
        footer a {
            color: #3498db;
            text-decoration: none;
            margin: 0 15px;
        }
        <?php endif; ?>
    </style>
</head>
<body>

<?php if ($isBot): ?>
    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- WHITE PAGE (Página Segura para Moderadores)              -->
    <!-- ═══════════════════════════════════════════════════════ -->
    
    <div class="container">
        <div class="white-content">
            <h1>Conteúdo Educacional</h1>
            
            <div class="video-container">
                <video controls autoplay muted playsinline>
                    <source src="<?= htmlspecialchars($videoUrl) ?>" type="video/mp4">
                </video>
            </div>
            
            <p>
                Bem-vindo ao nosso portal de conteúdo educacional. Aqui você encontra
                informações relevantes e de qualidade sobre diversos temas.
            </p>
            
            <p>
                Nosso objetivo é fornecer conhecimento acessível e confiável para todos.
                Todo o conteúdo é produzido seguindo as melhores práticas e diretrizes.
            </p>
            
            <p>
                Explore nossos materiais e aprenda mais sobre os temas que te interessam.
            </p>
        </div>
    </div>
    
    <!-- TÁTICA 6: Simulação Legal (GDPR/CCPA) -->
    <footer>
        <p>&copy; 2026 Portal Educacional. Todos os direitos reservados.</p>
        <div style="margin-top:20px;">
            <a href="#termos">Termos de Uso</a>
            <a href="#privacidade">Política de Privacidade</a>
            <a href="#cookies">Política de Cookies</a>
        </div>
    </footer>
    
    <!-- Cookie Consent (simulação GDPR) -->
    <div id="cookieConsent" style="position:fixed;bottom:0;left:0;right:0;background:#2c3e50;color:#fff;padding:20px;text-align:center;z-index:9999;">
        <p style="margin-bottom:10px;">
            Este site usa cookies para melhorar sua experiência. Ao continuar navegando, você concorda com nossa política de cookies.
        </p>
        <button onclick="document.getElementById('cookieConsent').style.display='none'" style="background:#3498db;color:#fff;border:none;padding:10px 30px;border-radius:6px;cursor:pointer;">
            Aceitar
        </button>
    </div>

<?php else: ?>
    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- BLACK PAGE (Página Real para Usuários)                   -->
    <!-- ═══════════════════════════════════════════════════════ -->
    
    <div class="container">
        <div class="video-container">
            <video id="mainVideo" controls autoplay muted playsinline>
                <source src="<?= htmlspecialchars($videoUrl) ?>" type="video/mp4">
            </video>
        </div>
        
        <h1 style="text-align:center;font-size:32px;margin-bottom:20px;">
            <?= htmlspecialchars($campaign['name']) ?>
        </h1>
        
        <?php if (!empty($campaign['ad_text_obfuscated'])): ?>
        <div style="text-align:center;font-size:18px;line-height:1.6;margin-bottom:30px;">
            <?= $campaign['ad_text_obfuscated'] ?>
        </div>
        <?php endif; ?>
        
        <a href="https://checkout.seudominio.com" class="cta-button" id="ctaButton">
            🚀 APROVEITAR OFERTA AGORA
        </a>
        
        <div style="text-align:center;color:#64748b;margin-top:20px;">
            ⏰ Oferta por tempo limitado!
        </div>
    </div>
    
<?php endif; ?>

<!-- TÁTICA 4: Fingerprinting Avançado (somente para Black Page) -->
<?php if (!$isBot): ?>
<script>
// ═══════════════════════════════════════════════════════════════
// FINGERPRINTING VALIDATION
// Valida WebGL, Canvas, Mouse Movement
// ═══════════════════════════════════════════════════════════════

(function() {
    'use strict';
    
    let validationScore = 0;
    let isValid = false;
    
    // 1. WebGL Validation (detecta se tem GPU real)
    function checkWebGL() {
        const canvas = document.createElement('canvas');
        const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
        
        if (gl && gl instanceof WebGLRenderingContext) {
            const debugInfo = gl.getExtension('WEBGL_debug_renderer_info');
            if (debugInfo) {
                const vendor = gl.getParameter(debugInfo.UNMASKED_VENDOR_WEBGL);
                const renderer = gl.getParameter(debugInfo.UNMASKED_RENDERER_WEBGL);
                
                // Se tem GPU real
                if (vendor && renderer && !renderer.includes('SwiftShader')) {
                    validationScore += 30;
                    console.log('✅ WebGL validation passed');
                    return true;
                }
            }
        }
        console.log('❌ WebGL validation failed');
        return false;
    }
    
    // 2. Canvas Fingerprinting
    function checkCanvas() {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        ctx.textBaseline = 'top';
        ctx.font = '14px Arial';
        ctx.fillText('fingerprint', 2, 2);
        
        const data = canvas.toDataURL();
        if (data && data.length > 100) {
            validationScore += 20;
            console.log('✅ Canvas validation passed');
            return true;
        }
        console.log('❌ Canvas validation failed');
        return false;
    }
    
    // 3. Mouse Movement Validation
    let mouseMovements = 0;
    let lastX = 0, lastY = 0;
    
    document.addEventListener('mousemove', function(e) {
        // Verifica se movimento não é linear (humanos fazem curvas)
        const deltaX = Math.abs(e.clientX - lastX);
        const deltaY = Math.abs(e.clientY - lastY);
        
        if (deltaX > 0 && deltaY > 0 && (deltaX !== deltaY)) {
            mouseMovements++;
        }
        
        lastX = e.clientX;
        lastY = e.clientY;
        
        if (mouseMovements > 10 && validationScore < 100) {
            validationScore += 20;
            console.log('✅ Mouse movement validation passed');
        }
    });
    
    // 4. Touch/Scroll Validation (mobile)
    let touchEvents = 0;
    document.addEventListener('touchstart', () => {
        touchEvents++;
        if (touchEvents > 2 && validationScore < 100) {
            validationScore += 15;
            console.log('✅ Touch validation passed');
        }
    });
    
    // 5. Dwell Time (tempo na página)
    setTimeout(() => {
        validationScore += 15;
        console.log('✅ Dwell time validation passed');
    }, 3000);
    
    // Executa validações
    checkWebGL();
    checkCanvas();
    
    // Monitora score
    setInterval(() => {
        if (validationScore >= 50 && !isValid) {
            isValid = true;
            console.log('🎉 User validated! Score:', validationScore);
            document.getElementById('ctaButton').style.display = 'block';
        }
    }, 1000);
    
    // Esconde CTA inicialmente (só mostra após validação)
    // document.getElementById('ctaButton').style.display = 'none';
    
})();
</script>
<?php endif; ?>

<!-- TÁTICA 2: Pixel com No-Referrer (iframe) -->
<?php if (!$isBot && !empty($_GET['fbp'])): ?>
<iframe src="about:blank" id="pixelFrame" style="display:none;" referrerpolicy="no-referrer"></iframe>
<script>
// Dispara pixel via iframe sem vazar referer
const frame = document.getElementById('pixelFrame');
const pixelId = '<?= htmlspecialchars($_GET['fbp']) ?>';
frame.src = `https://www.facebook.com/tr?id=${pixelId}&ev=PageView&noscript=1`;
</script>
<?php endif; ?>

</body>
</html>
