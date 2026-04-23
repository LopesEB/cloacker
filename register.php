<?php
/**
 * PÁGINA DE REGISTRO PÚBLICO
 */

session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/subscription_helper.php';
require_once __DIR__ . '/helpers/stripe_helper.php';

$db = getDB();

// Verifica se registro está habilitado
$stmt = $db->query("SELECT config_value FROM settings WHERE config_key = 'allow_registration'");
$allowRegistration = $stmt->fetchColumn();

if ($allowRegistration != '1') {
    die('Registro fechado no momento.');
}

$error = '';
$success = '';

// Pega planos
$plans = SubscriptionHelper::getAllPlans();
$selectedPlanId = (int)($_GET['plan'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $planId = (int)($_POST['plan_id'] ?? 0);
    
    // Validações
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Preencha todos os campos obrigatórios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido.';
    } elseif (strlen($password) < 6) {
        $error = 'Senha deve ter no mínimo 6 caracteres.';
    } else {
        // Verifica se email já existe
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetchColumn()) {
            $error = 'Este email já está cadastrado.';
        } else {
            // Cria usuário
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("
                INSERT INTO users (email, password, name, role, active, created_at)
                VALUES (?, ?, ?, 'user', 1, NOW())
            ");
            
            if ($stmt->execute([$email, $hashedPassword, $name])) {
                $userId = $db->lastInsertId();
                
                // Cria customer no Stripe
                $stripeCustomer = StripeHelper::createCustomer($email, $name, [
                    'user_id' => $userId
                ]);
                
                if ($stripeCustomer['success']) {
                    // Atualiza user com customer_id
                    $db->prepare("UPDATE users SET stripe_customer_id = ? WHERE id = ?")
                       ->execute([$stripeCustomer['customer_id'], $userId]);
                }
                
                // Faz login automático
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user';
                
                // Redireciona para checkout se selecionou plano
                if ($planId > 0) {
                    header('Location: /checkout.php?plan=' . $planId);
                    exit;
                } else {
                    header('Location: /admin/');
                    exit;
                }
            } else {
                $error = 'Erro ao criar conta. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - UpCloacker Pro</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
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
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        
        .left-side {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .left-side h1 {
            font-size: 32px;
            margin-bottom: 20px;
        }
        
        .left-side p {
            font-size: 16px;
            line-height: 1.6;
            opacity: 0.9;
            margin-bottom: 15px;
        }
        
        .features {
            margin-top: 30px;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }
        
        .feature-icon {
            font-size: 24px;
        }
        
        .right-side {
            padding: 60px 40px;
        }
        
        .right-side h2 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #1e293b;
        }
        
        .subtitle {
            color: #64748b;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            width: 100%;
            padding: 14px;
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
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #64748b;
            font-size: 14px;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .plan-selector {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .plan-selector.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .plan-selector input[type="radio"] {
            display: none;
        }
        
        .plan-name {
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 4px;
        }
        
        .plan-price {
            font-size: 24px;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 8px;
        }
        
        .plan-features {
            font-size: 13px;
            color: #64748b;
        }
        
        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
            }
            
            .left-side {
                padding: 40px 30px;
            }
            
            .right-side {
                padding: 40px 30px;
            }
        }
    </style>
</head>
<body>
    
    <div class="container">
        <div class="left-side">
            <h1>🚀 UpCloacker Pro</h1>
            <p>
                A plataforma profissional de cloaking mais avançada do Brasil.
                Aprove seus anúncios com taxa de 95%+ usando nossas táticas de 2026.
            </p>
            
            <div class="features">
                <div class="feature">
                    <div class="feature-icon">✅</div>
                    <div>Detecção avançada de bots</div>
                </div>
                <div class="feature">
                    <div class="feature-icon">✅</div>
                    <div>Fingerprinting WebGL/Canvas</div>
                </div>
                <div class="feature">
                    <div class="feature-icon">✅</div>
                    <div>No-Redirect (sem rastros)</div>
                </div>
                <div class="feature">
                    <div class="feature-icon">✅</div>
                    <div>White Page GDPR compliant</div>
                </div>
                <div class="feature">
                    <div class="feature-icon">✅</div>
                    <div>Proteção anti-clonagem</div>
                </div>
            </div>
        </div>
        
        <div class="right-side">
            <h2>Criar sua conta</h2>
            <p class="subtitle">Comece com 7 dias grátis</p>
            
            <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nome completo</label>
                    <input type="text" name="name" class="form-control" required 
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Seu nome">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="seu@email.com">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Senha</label>
                    <input type="password" name="password" class="form-control" required 
                           placeholder="Mínimo 6 caracteres">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Escolha seu plano</label>
                    
                    <?php foreach ($plans as $plan): ?>
                    <label class="plan-selector <?= $selectedPlanId == $plan['id'] ? 'selected' : '' ?>">
                        <input type="radio" name="plan_id" value="<?= $plan['id'] ?>" 
                               <?= $selectedPlanId == $plan['id'] ? 'checked' : '' ?>
                               onclick="this.parentElement.parentElement.querySelectorAll('.plan-selector').forEach(el => el.classList.remove('selected')); this.parentElement.classList.add('selected');">
                        <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
                        <div class="plan-price">
                            R$ <?= number_format($plan['price_monthly'], 2, ',', '.') ?>/mês
                        </div>
                        <div class="plan-features">
                            <?= $plan['max_campaigns'] ?> campanhas • 
                            <?= $plan['max_links'] ?> links • 
                            <?= number_format($plan['max_clicks_month']) ?> cliques/mês
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                
                <button type="submit" class="btn">
                    🚀 Começar agora grátis
                </button>
                
                <div class="login-link">
                    Já tem uma conta? <a href="/admin/login.php">Fazer login</a>
                </div>
            </form>
        </div>
    </div>
    
</body>
</html>
