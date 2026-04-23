<?php
/**
 * LANDING PAGE - Página inicial pública (SaaS)
 * Renomeie para index.php para ativar
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/subscription_helper.php';

$plans = SubscriptionHelper::getAllPlans();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UpCloacker Pro - Plataforma Profissional de Cloaking</title>
    <meta name="description" content="A plataforma de cloaking mais avançada do Brasil. Aprove seus anúncios com taxa de 95%+ usando táticas de 2026.">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #1e293b;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 100px 20px;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
            font-weight: 800;
        }
        
        .hero p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.95;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .cta-button {
            display: inline-block;
            padding: 16px 40px;
            background: #fff;
            color: #667eea;
            text-decoration: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 700;
            transition: transform 0.2s;
        }
        
        .cta-button:hover {
            transform: scale(1.05);
        }
        
        /* Features */
        .features {
            padding: 80px 20px;
            background: #fff;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-title {
            text-align: center;
            font-size: 36px;
            margin-bottom: 60px;
            font-weight: 800;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }
        
        .feature {
            text-align: center;
        }
        
        .feature-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .feature h3 {
            font-size: 20px;
            margin-bottom: 12px;
        }
        
        .feature p {
            color: #64748b;
            line-height: 1.6;
        }
        
        /* Pricing */
        .pricing {
            padding: 80px 20px;
            background: #f8fafc;
        }
        
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 60px;
        }
        
        .pricing-card {
            background: #fff;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.07);
            transition: transform 0.3s;
        }
        
        .pricing-card:hover {
            transform: translateY(-8px);
        }
        
        .pricing-card.featured {
            border: 3px solid #667eea;
            transform: scale(1.05);
        }
        
        .plan-name {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        
        .plan-price {
            font-size: 48px;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 8px;
        }
        
        .plan-price small {
            font-size: 16px;
            color: #64748b;
            font-weight: 400;
        }
        
        .plan-features {
            list-style: none;
            margin: 30px 0;
        }
        
        .plan-features li {
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .plan-cta {
            display: block;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            text-decoration: none;
            text-align: center;
            border-radius: 8px;
            font-weight: 600;
        }
        
        /* Footer */
        .footer {
            background: #1e293b;
            color: #94a3b8;
            padding: 40px 20px;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 32px; }
            .section-title { font-size: 28px; }
        }
    </style>
</head>
<body>
    
    <!-- Hero -->
    <div class="hero">
        <h1>🚀 Aprove 95% dos seus anúncios</h1>
        <p>
            A plataforma profissional de cloaking mais avançada do Brasil.
            Táticas comprovadas de 2026 para burlar moderação do Facebook e Instagram.
        </p>
        <a href="/register.php" class="cta-button">
            Começar Grátis por 7 Dias
        </a>
    </div>
    
    <!-- Features -->
    <div class="features">
        <div class="container">
            <h2 class="section-title">Recursos Avançados</h2>
            
            <div class="feature-grid">
                <div class="feature">
                    <div class="feature-icon">🛡️</div>
                    <h3>Detecção Avançada de Bots</h3>
                    <p>TLS Fingerprinting, análise de headers, IP ranges do Facebook. 99% de precisão.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">🎯</div>
                    <h3>Fingerprinting WebGL/Canvas</h3>
                    <p>Valida GPU real, movimentos de mouse, touch events. Impossível de burlar.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">⚡</div>
                    <h3>No-Redirect (Sem Rastros)</h3>
                    <p>Elimina redirecionamentos 301/302. Tudo na mesma requisição via proxy reverso.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">🔒</div>
                    <h3>Referrer Cleaning</h3>
                    <p>Bloqueia vazamento de URL real. Pixel do Facebook via iframe seguro.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">📄</div>
                    <h3>White Page GDPR</h3>
                    <p>Página segura profissional com cookie consent, termos e privacidade.</p>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">🕵️</div>
                    <h3>Anti-Clonagem</h3>
                    <p>Impossível roubar seus criativos. Biblioteca mostra apenas isca.</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Pricing -->
    <div class="pricing">
        <div class="container">
            <h2 class="section-title">Planos e Preços</h2>
            <p style="text-align:center;color:#64748b;margin-top:-40px;margin-bottom:20px;">
                7 dias grátis em todos os planos • Cancele quando quiser
            </p>
            
            <div class="pricing-grid">
                <?php foreach ($plans as $plan): ?>
                <div class="pricing-card <?= $plan['is_featured'] ? 'featured' : '' ?>">
                    <?php if ($plan['is_featured']): ?>
                    <div style="background:#667eea;color:#fff;text-align:center;padding:8px;border-radius:6px;font-size:12px;font-weight:700;margin-bottom:20px;">
                        MAIS POPULAR
                    </div>
                    <?php endif; ?>
                    
                    <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>
                    <div class="plan-price">
                        R$ <?= number_format($plan['price_monthly'], 0) ?>
                        <small>/mês</small>
                    </div>
                    <p style="color:#64748b;font-size:14px;">
                        ou R$ <?= number_format($plan['price_yearly'], 0) ?>/ano (economize 17%)
                    </p>
                    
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
                        <?php if ($plan['has_white_label']): ?>
                        <li>✅ White-label</li>
                        <?php endif; ?>
                    </ul>
                    
                    <a href="/register.php?plan=<?= $plan['id'] ?>" class="plan-cta">
                        Começar Grátis
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <div class="footer">
        <div class="container">
            <p>&copy; 2026 UpCloacker Pro. Todos os direitos reservados.</p>
            <p style="margin-top:10px;">
                <a href="/register.php" style="color:#667eea;text-decoration:none;">Cadastrar</a> •
                <a href="/admin/login.php" style="color:#667eea;text-decoration:none;">Login</a>
            </p>
        </div>
    </div>
    
</body>
</html>
