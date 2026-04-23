<?php
/**
 * ADMIN SUPER - Gerenciar Clientes (SaaS)
 */

require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/subscription_helper.php';

requireLogin();

// Só admin pode acessar
if (!isAdmin()) {
    die('Acesso negado. Apenas administradores.');
}

$pageTitle = 'Gerenciar Clientes';
$activePage = 'customers';

$db = getDB();

// Estatísticas gerais
$stats = [];

// Total de usuários
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$stats['total_users'] = $stmt->fetchColumn();

// Usuários ativos (com assinatura)
$stmt = $db->query("SELECT COUNT(DISTINCT user_id) FROM subscriptions WHERE status IN ('active', 'trialing')");
$stats['active_users'] = $stmt->fetchColumn();

// MRR (Monthly Recurring Revenue)
$stmt = $db->query("
    SELECT SUM(
        CASE 
            WHEN billing_cycle = 'yearly' THEN amount / 12
            ELSE amount
        END
    ) as mrr
    FROM subscriptions 
    WHERE status IN ('active', 'trialing')
");
$stats['mrr'] = $stmt->fetchColumn() ?? 0;

// Churn este mês
$stmt = $db->query("
    SELECT COUNT(*) 
    FROM subscriptions 
    WHERE status = 'canceled' 
    AND MONTH(canceled_at) = MONTH(NOW())
    AND YEAR(canceled_at) = YEAR(NOW())
");
$stats['churn_month'] = $stmt->fetchColumn();

// Lista de clientes
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$sql = "
    SELECT 
        u.id,
        u.email,
        u.name,
        u.created_at,
        u.last_login_at,
        s.id as subscription_id,
        s.status as subscription_status,
        s.current_period_end,
        s.amount,
        s.billing_cycle,
        p.name as plan_name
    FROM users u
    LEFT JOIN subscriptions s ON u.id = s.user_id AND s.status IN ('active', 'trialing', 'past_due')
    LEFT JOIN plans p ON s.plan_id = p.id
    WHERE u.role = 'user'
";

if (!empty($search)) {
    $sql .= " AND (u.email LIKE :search OR u.name LIKE :search)";
}

if (!empty($status)) {
    if ($status === 'active') {
        $sql .= " AND s.status IN ('active', 'trialing')";
    } elseif ($status === 'canceled') {
        $sql .= " AND (s.status = 'canceled' OR s.id IS NULL)";
    }
}

$sql .= " ORDER BY u.created_at DESC LIMIT 100";

$stmt = $db->prepare($sql);

if (!empty($search)) {
    $stmt->execute(['search' => "%{$search}%"]);
} else {
    $stmt->execute();
}

$customers = $stmt->fetchAll();

require_once __DIR__ . '/layout_top.php';
?>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.stat-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
}
.stat-value {
    font-size: 32px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 8px;
}
.stat-label {
    color: var(--muted);
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.filters {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.filters input, .filters select {
    padding: 10px 16px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--card-bg);
    color: var(--text);
}
.status-badge {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}
.status-active { background: #d1fae5; color: #065f46; }
.status-trialing { background: #dbeafe; color: #1e40af; }
.status-canceled { background: #fee2e2; color: #991b1b; }
.status-past_due { background: #fef3c7; color: #92400e; }
</style>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value"><?= number_format($stats['total_users']) ?></div>
        <div class="stat-label">Total de Clientes</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-value"><?= number_format($stats['active_users']) ?></div>
        <div class="stat-label">Assinaturas Ativas</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-value">R$ <?= number_format($stats['mrr'], 2, ',', '.') ?></div>
        <div class="stat-label">MRR (Receita Mensal)</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-value"><?= $stats['churn_month'] ?></div>
        <div class="stat-label">Cancelamentos (Mês)</div>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Clientes</span>
    </div>
    
    <div class="card-body">
        <form method="GET" class="filters">
            <input type="text" name="search" placeholder="Buscar por email ou nome..." 
                   value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:250px;">
            
            <select name="status">
                <option value="">Todos os status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Ativos</option>
                <option value="canceled" <?= $status === 'canceled' ? 'selected' : '' ?>>Cancelados</option>
            </select>
            
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <?php if ($search || $status): ?>
            <a href="/admin/customers.php" class="btn btn-secondary">Limpar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Lista -->
<div class="card" style="margin-top:20px;">
    <div class="card-body" style="padding:0;">
        <table class="table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Plano</th>
                    <th>Status</th>
                    <th>Valor</th>
                    <th>Próxima Cobrança</th>
                    <th>Cadastro</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                <tr>
                    <td colspan="7" style="text-align:center;padding:40px;color:var(--muted);">
                        Nenhum cliente encontrado
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($customers as $customer): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($customer['name'] ?: 'Sem nome') ?></strong><br>
                        <small style="color:var(--muted);"><?= htmlspecialchars($customer['email']) ?></small>
                    </td>
                    <td>
                        <?php if ($customer['plan_name']): ?>
                            <?= htmlspecialchars($customer['plan_name']) ?>
                        <?php else: ?>
                            <span style="color:var(--muted);">Sem plano</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($customer['subscription_status']): ?>
                            <span class="status-badge status-<?= $customer['subscription_status'] ?>">
                                <?= strtoupper($customer['subscription_status']) ?>
                            </span>
                        <?php else: ?>
                            <span class="status-badge status-canceled">SEM ASSINATURA</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($customer['amount']): ?>
                            R$ <?= number_format($customer['amount'], 2, ',', '.') ?>
                            <small style="color:var(--muted);">
                                /<?= $customer['billing_cycle'] === 'yearly' ? 'ano' : 'mês' ?>
                            </small>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($customer['current_period_end']): ?>
                            <?= date('d/m/Y', strtotime($customer['current_period_end'])) ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= date('d/m/Y', strtotime($customer['created_at'])) ?>
                    </td>
                    <td>
                        <a href="/admin/customer-detail.php?id=<?= $customer['id'] ?>" 
                           class="btn btn-sm btn-secondary">Ver Detalhes</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
