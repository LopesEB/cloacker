<?php
/**
 * MINHA ASSINATURA - Página do cliente para gerenciar assinatura
 */

require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/subscription_helper.php';
require_once __DIR__ . '/../helpers/stripe_helper.php';

requireLogin();

$pageTitle = 'Minha Assinatura';
$activePage = 'subscription';

$userId = getUserId();
$subscription = SubscriptionHelper::getActiveSubscription($userId);
$stats = SubscriptionHelper::getUsageStats($userId);

// Ação: Cancelar
if (isset($_POST['cancel'])) {
    SubscriptionHelper::cancelSubscription($userId, false);
    $_SESSION['success_msg'] = 'Assinatura cancelada. Você ainda terá acesso até o fim do período.';
    header('Location: /admin/subscription.php');
    exit;
}

// Ação: Portal do cliente (Stripe)
if (isset($_GET['portal'])) {
    $db = getDB();
    $stmt = $db->prepare("SELECT stripe_customer_id FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $customerId = $stmt->fetchColumn();
    
    if ($customerId) {
        $portal = StripeHelper::createCustomerPortal(
            $customerId,
            'https://' . $_SERVER['HTTP_HOST'] . '/admin/subscription.php'
        );
        
        if ($portal['success']) {
            header('Location: ' . $portal['url']);
            exit;
        }
    }
}

require_once __DIR__ . '/layout_top.php';
?>

<style>
.plan-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border-radius: 16px;
    padding: 40px;
    margin-bottom: 30px;
}
.plan-name {
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 8px;
}
.plan-price {
    font-size: 48px;
    font-weight: 800;
    margin-bottom: 20px;
}
.plan-status {
    display: inline-block;
    padding: 8px 16px;
    background: rgba(255,255,255,0.2);
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
}
.usage-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin: 30px 0;
}
.usage-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
}
.usage-label {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.usage-bar-container {
    background: var(--bg);
    border-radius: 8px;
    height: 12px;
    overflow: hidden;
    margin-bottom: 8px;
}
.usage-bar {
    height: 100%;
    border-radius: 8px;
    transition: width 0.3s;
}
.usage-text {
    display: flex;
    justify-content: space-between;
    font-size: 14px;
    color: var(--text);
    font-weight: 600;
}
</style>

<?php if (!$subscription): ?>
<!-- Sem assinatura -->
<div class="card">
    <div class="card-body" style="text-align:center;padding:60px 20px;">
        <div style="font-size:64px;margin-bottom:20px;">📦</div>
        <h2 style="margin-bottom:15px;">Você não tem uma assinatura ativa</h2>
        <p style="color:var(--muted);margin-bottom:30px;">
            Escolha um plano para começar a usar o UpCloacker Pro
        </p>
        <a href="/register.php" class="btn btn-primary">Ver Planos</a>
    </div>
</div>

<?php else: ?>

<!-- Card do Plano -->
<div class="plan-card">
    <div style="display:flex;justify-content:space-between;align-items:start;margin-bottom:20px;">
        <div>
            <div class="plan-name"><?= htmlspecialchars($subscription['name']) ?></div>
            <div class="plan-price">
                R$ <?= number_format($subscription['amount'], 2, ',', '.') ?>
                <span style="font-size:18px;opacity:0.8;">
                    /<?= $subscription['billing_cycle'] === 'yearly' ? 'ano' : 'mês' ?>
                </span>
            </div>
        </div>
        <div class="plan-status">
            <?= strtoupper($subscription['status']) ?>
        </div>
    </div>
    
    <?php if ($subscription['current_period_end']): ?>
    <p style="opacity:0.9;">
        <?php if ($subscription['status'] === 'canceled'): ?>
            ⚠️ Assinatura cancelada. Acesso até: <strong><?= date('d/m/Y', strtotime($subscription['current_period_end'])) ?></strong>
        <?php else: ?>
            📅 Próxima cobrança: <strong><?= date('d/m/Y', strtotime($subscription['current_period_end'])) ?></strong>
        <?php endif; ?>
    </p>
    <?php endif; ?>
</div>

<!-- Uso de Recursos -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Uso de Recursos</span>
    </div>
    <div class="card-body">
        <div class="usage-grid">
            <!-- Campanhas -->
            <div class="usage-card">
                <div class="usage-label">Campanhas</div>
                <div class="usage-bar-container">
                    <div class="usage-bar" style="width:<?= $stats['campaigns']['percentage'] ?>%;background:<?= $stats['campaigns']['percentage'] > 80 ? '#ef4444' : '#3b82f6' ?>;"></div>
                </div>
                <div class="usage-text">
                    <span><?= $stats['campaigns']['current'] ?> / <?= $stats['campaigns']['max'] ?></span>
                    <span><?= $stats['campaigns']['percentage'] ?>%</span>
                </div>
            </div>
            
            <!-- Links -->
            <div class="usage-card">
                <div class="usage-label">Links</div>
                <div class="usage-bar-container">
                    <div class="usage-bar" style="width:<?= $stats['links']['percentage'] ?>%;background:<?= $stats['links']['percentage'] > 80 ? '#ef4444' : '#10b981' ?>;"></div>
                </div>
                <div class="usage-text">
                    <span><?= $stats['links']['current'] ?> / <?= $stats['links']['max'] ?></span>
                    <span><?= $stats['links']['percentage'] ?>%</span>
                </div>
            </div>
            
            <!-- Cliques -->
            <div class="usage-card">
                <div class="usage-label">Cliques (mês)</div>
                <div class="usage-bar-container">
                    <div class="usage-bar" style="width:<?= $stats['clicks']['percentage'] ?>%;background:<?= $stats['clicks']['percentage'] > 80 ? '#ef4444' : '#8b5cf6' ?>;"></div>
                </div>
                <div class="usage-text">
                    <span><?= number_format($stats['clicks']['current']) ?> / <?= number_format($stats['clicks']['max']) ?></span>
                    <span><?= $stats['clicks']['percentage'] ?>%</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ações -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Gerenciar Assinatura</span>
    </div>
    <div class="card-body">
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="/admin/subscription.php?portal=1" class="btn btn-primary">
                💳 Gerenciar Pagamento
            </a>
            
            <a href="/register.php" class="btn btn-secondary">
                ⚡ Upgrade de Plano
            </a>
            
            <?php if ($subscription['status'] !== 'canceled'): ?>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Tem certeza? Você ainda terá acesso até o fim do período.');">
                <button type="submit" name="cancel" class="btn btn-danger">
                    ❌ Cancelar Assinatura
                </button>
            </form>
            <?php endif; ?>
        </div>
        
        <p style="margin-top:20px;color:var(--muted);font-size:14px;">
            ℹ️ Use o portal de cliente para atualizar forma de pagamento, ver faturas e gerenciar sua assinatura.
        </p>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
