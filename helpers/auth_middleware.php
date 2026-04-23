<?php
/**
 * AUTH MIDDLEWARE - Validações de autenticação e assinatura
 */

require_once __DIR__ . '/subscription_helper.php';

/**
 * Require login (já existe, mas vamos melhorar)
 */
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

/**
 * Require assinatura ativa
 */
function requireActiveSubscription($redirectUrl = '/admin/subscribe.php') {
    requireLogin();
    
    $userId = $_SESSION['user_id'];
    
    // Admin sempre tem acesso
    if (isAdmin()) {
        return true;
    }
    
    if (!SubscriptionHelper::hasActiveSubscription($userId)) {
        $_SESSION['error_msg'] = 'Você precisa de uma assinatura ativa para acessar esta página.';
        header('Location: ' . $redirectUrl);
        exit;
    }
    
    return true;
}

/**
 * Verifica se é admin
 */
function isAdmin() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Pega ID do usuário
 */
function getUserId() {
    return $_SESSION['user_id'] ?? 0;
}

/**
 * Verifica limite antes de criar campanha
 */
function checkCampaignLimit() {
    requireActiveSubscription();
    
    $userId = getUserId();
    
    // Admin sem limites
    if (isAdmin()) {
        return true;
    }
    
    $check = SubscriptionHelper::canCreateCampaign($userId);
    
    if (!$check['allowed']) {
        $_SESSION['error_msg'] = $check['reason'] . '. Faça upgrade do seu plano.';
        header('Location: /admin/domains.php?limit=reached');
        exit;
    }
    
    return true;
}

/**
 * Verifica limite antes de criar link
 */
function checkLinkLimit() {
    requireActiveSubscription();
    
    $userId = getUserId();
    
    // Admin sem limites
    if (isAdmin()) {
        return true;
    }
    
    $check = SubscriptionHelper::canCreateLink($userId);
    
    if (!$check['allowed']) {
        $_SESSION['error_msg'] = $check['reason'] . '. Faça upgrade do seu plano.';
        header('Location: /admin/links.php?limit=reached');
        exit;
    }
    
    return true;
}

/**
 * Middleware para API (verifica API key)
 */
function requireApiKey() {
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? null;
    
    if (empty($apiKey)) {
        http_response_code(401);
        die(json_encode(['error' => 'API key required']));
    }
    
    $db = getDB();
    $stmt = $db->prepare("
        SELECT ak.*, u.id as user_id, u.email 
        FROM api_keys ak
        INNER JOIN users u ON ak.user_id = u.id
        WHERE ak.key = ? AND ak.is_active = 1
    ");
    $stmt->execute([$apiKey]);
    $key = $stmt->fetch();
    
    if (!$key) {
        http_response_code(401);
        die(json_encode(['error' => 'Invalid API key']));
    }
    
    // Atualiza last_used_at
    $db->prepare("UPDATE api_keys SET last_used_at = NOW() WHERE id = ?")
       ->execute([$key['id']]);
    
    // Define variáveis globais
    $_SESSION['api_user_id'] = $key['user_id'];
    $_SESSION['api_key_id'] = $key['id'];
    
    return $key;
}

/**
 * Mostra widget de uso de recursos
 */
function showUsageWidget() {
    if (!isset($_SESSION['user_id']) || isAdmin()) {
        return '';
    }
    
    $stats = SubscriptionHelper::getUsageStats($_SESSION['user_id']);
    
    if (!$stats) {
        return '';
    }
    
    ob_start();
    ?>
    <div class="usage-widget" style="background:#1e293b;border-radius:12px;padding:20px;margin:20px 0;">
        <h3 style="margin:0 0 15px 0;color:#fff;font-size:16px;">
            📊 Uso do Plano: <?= htmlspecialchars($stats['plan_name']) ?>
        </h3>
        
        <div style="margin-bottom:15px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
                <span style="color:#94a3b8;font-size:13px;">Campanhas</span>
                <span style="color:#fff;font-size:13px;font-weight:600;">
                    <?= $stats['campaigns']['current'] ?> / <?= $stats['campaigns']['max'] ?>
                </span>
            </div>
            <div style="background:#0f172a;border-radius:6px;height:8px;overflow:hidden;">
                <div style="background:<?= $stats['campaigns']['percentage'] > 80 ? '#ef4444' : '#3b82f6' ?>;height:100%;width:<?= $stats['campaigns']['percentage'] ?>%;transition:width 0.3s;"></div>
            </div>
        </div>
        
        <div style="margin-bottom:15px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
                <span style="color:#94a3b8;font-size:13px;">Links</span>
                <span style="color:#fff;font-size:13px;font-weight:600;">
                    <?= $stats['links']['current'] ?> / <?= $stats['links']['max'] ?>
                </span>
            </div>
            <div style="background:#0f172a;border-radius:6px;height:8px;overflow:hidden;">
                <div style="background:<?= $stats['links']['percentage'] > 80 ? '#ef4444' : '#10b981' ?>;height:100%;width:<?= $stats['links']['percentage'] ?>%;transition:width 0.3s;"></div>
            </div>
        </div>
        
        <div style="margin-bottom:15px;">
            <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
                <span style="color:#94a3b8;font-size:13px;">Cliques (mês)</span>
                <span style="color:#fff;font-size:13px;font-weight:600;">
                    <?= number_format($stats['clicks']['current']) ?> / <?= number_format($stats['clicks']['max']) ?>
                </span>
            </div>
            <div style="background:#0f172a;border-radius:6px;height:8px;overflow:hidden;">
                <div style="background:<?= $stats['clicks']['percentage'] > 80 ? '#ef4444' : '#8b5cf6' ?>;height:100%;width:<?= $stats['clicks']['percentage'] ?>%;transition:width 0.3s;"></div>
            </div>
        </div>
        
        <div style="text-align:center;margin-top:15px;">
            <a href="/admin/subscription.php" style="color:#3b82f6;text-decoration:none;font-size:13px;">
                ⚡ Fazer Upgrade
            </a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
