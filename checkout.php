<?php
/**
 * CHECKOUT - Página de checkout com Stripe
 */

session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/subscription_helper.php';
require_once __DIR__ . '/helpers/stripe_helper.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header('Location: /register.php');
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

// Pega dados do usuário
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Pega plano selecionado
$planId = (int)($_GET['plan'] ?? 0);
if ($planId === 0) {
    header('Location: /register.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM plans WHERE id = ? AND is_active = 1");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    die('Plano inválido');
}

// Billing cycle
$billingCycle = $_GET['billing'] ?? 'monthly';
$price = $billingCycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly'];

// Sucesso do checkout
if (isset($_GET['success'])) {
    $sessionId = $_GET['session_id'] ?? '';
    // TODO: Verificar sessão no Stripe e criar assinatura
    
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pagamento Confirmado!</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                background: #fff;
                border-radius: 16px;
                padding: 60px 40px;
                text-align: center;
                max-width: 500px;
            }
            .success-icon {
                font-size: 80px;
                margin-bottom: 20px;
            }
            h1 {
                font-size: 28px;
                color: #1e293b;
                margin-bottom: 10px;
            }
            p {
                color: #64748b;
                margin-bottom: 30px;
                line-height: 1.6;
            }
            .btn {
                display: inline-block;
                padding: 14px 32px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: #fff;
                text-decoration: none;
                border-radius: 8px;
                font-weight: 600;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="success-icon">🎉</div>
            <h1>Pagamento Confirmado!</h1>
            <p>
                Sua assinatura do plano <strong><?= htmlspecialchars($plan['name']) ?></strong> foi ativada com sucesso!
                <br><br>
                Bem-vindo ao UpCloacker Pro!
            </p>
            <a href="/admin/" class="btn">Acessar Painel</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($plan['name']) ?></title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.07);
            padding: 40px;
            margin-bottom: 20px;
        }
        
        h1 {
            font-size: 28px;
            color: #1e293b;
            margin-bottom: 30px;
        }
        
        .plan-summary {
            background: #f8fafc;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
        }
        
        .plan-name {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
        }
        
        .plan-price {
            font-size: 32px;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 16px;
        }
        
        .plan-features {
            list-style: none;
            margin-bottom: 20px;
        }
        
        .plan-features li {
            padding: 8px 0;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .billing-toggle {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
        }
        
        .billing-toggle label {
            flex: 1;
            background: #f8fafc;
            padding: 16px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        
        .billing-toggle input:checked + label {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .billing-toggle input {
            display: none;
        }
        
        .btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .trial-notice {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
            color: #065f46;
            text-align: center;
        }
        
        .secure-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #64748b;
            font-size: 13px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    
    <div class="container">
        <div class="card">
            <h1>Finalizar Assinatura</h1>
            
            <div class="trial-notice">
                🎉 <strong>7 dias grátis!</strong> Você só será cobrado após o período de teste.
            </div>
            
            <div class="plan-summary">
                <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
                <div class="plan-price">
                    R$ <?= number_format($price, 2, ',', '.') ?>
                    <span style="font-size:16px;color:#64748b;font-weight:400;">
                        /<?= $billingCycle === 'yearly' ? 'ano' : 'mês' ?>
                    </span>
                </div>
                
                <ul class="plan-features">
                    <li>✅ <?= $plan['max_campaigns'] ?> campanhas</li>
                    <li>✅ <?= $plan['max_links'] ?> links</li>
                    <li>✅ <?= number_format($plan['max_clicks_month']) ?> cliques/mês</li>
                    <li>✅ <?= $plan['logs_retention_days'] ?> dias de logs</li>
                    <?php if ($plan['has_api_access']): ?>
                    <li>✅ Acesso à API</li>
                    <?php endif; ?>
                    <?php if ($plan['has_priority_support']): ?>
                    <li>✅ Suporte prioritário</li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="billing-toggle">
                <input type="radio" name="billing" id="monthly" value="monthly" 
                       <?= $billingCycle === 'monthly' ? 'checked' : '' ?>
                       onchange="window.location.href='?plan=<?= $planId ?>&billing=monthly'">
                <label for="monthly">
                    <strong>Mensal</strong><br>
                    <span style="font-size:14px;color:#64748b;">
                        R$ <?= number_format($plan['price_monthly'], 2, ',', '.') ?>/mês
                    </span>
                </label>
                
                <input type="radio" name="billing" id="yearly" value="yearly"
                       <?= $billingCycle === 'yearly' ? 'checked' : '' ?>
                       onchange="window.location.href='?plan=<?= $planId ?>&billing=yearly'">
                <label for="yearly">
                    <strong>Anual</strong>
                    <span style="background:#10b981;color:#fff;padding:2px 8px;border-radius:4px;font-size:11px;margin-left:4px;">
                        -17%
                    </span><br>
                    <span style="font-size:14px;color:#64748b;">
                        R$ <?= number_format($plan['price_yearly'], 2, ',', '.') ?>/ano
                    </span>
                </label>
            </div>
            
            <button id="checkout-button" class="btn">
                🔒 Prosseguir para Pagamento Seguro
            </button>
            
            <div class="secure-badge">
                🔒 Pagamento 100% seguro via Stripe
            </div>
        </div>
    </div>
    
    <script>
        const stripe = Stripe('<?= StripeHelper::getPublicKey() ?>');
        const checkoutButton = document.getElementById('checkout-button');
        
        checkoutButton.addEventListener('click', function() {
            checkoutButton.disabled = true;
            checkoutButton.textContent = 'Processando...';
            
            // Cria sessão de checkout
            fetch('/api/create-checkout-session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    plan_id: <?= $planId ?>,
                    billing_cycle: '<?= $billingCycle ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.session_id) {
                    return stripe.redirectToCheckout({ sessionId: data.session_id });
                } else {
                    alert('Erro ao criar sessão de checkout');
                    checkoutButton.disabled = false;
                    checkoutButton.textContent = '🔒 Prosseguir para Pagamento Seguro';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erro ao processar pagamento');
                checkoutButton.disabled = false;
                checkoutButton.textContent = '🔒 Prosseguir para Pagamento Seguro';
            });
        });
    </script>
    
</body>
</html>
