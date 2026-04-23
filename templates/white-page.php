<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- TÁTICA 2: Referrer Cleaning -->
    <meta name="referrer" content="no-referrer">
    <meta name="referrer" content="no-referrer-when-downgrade">
    
    <!-- TÁTICA 6: Compliance Legal -->
    <meta name="description" content="Portal de informações educacionais e conteúdo de qualidade">
    <meta name="keywords" content="informação, educação, conteúdo">
    <meta name="author" content="Portal Educacional">
    
    <!-- Open Graph -->
    <meta property="og:title" content="Portal Educacional">
    <meta property="og:description" content="Conteúdo educacional de qualidade">
    <meta property="og:type" content="website">
    
    <title>Portal Educacional - Informações de Qualidade</title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
        }
        
        header {
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            padding: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .logo {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
        }
        
        nav {
            margin-top: 15px;
        }
        
        nav a {
            color: #555;
            text-decoration: none;
            margin-right: 25px;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        nav a:hover {
            color: #3498db;
        }
        
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 80px 20px;
            text-align: center;
        }
        
        .hero h1 {
            font-size: 42px;
            margin-bottom: 20px;
            font-weight: 700;
        }
        
        .hero p {
            font-size: 18px;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .content {
            background: #fff;
            padding: 60px 20px;
        }
        
        .content-box {
            background: #fff;
            border-radius: 12px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .content-box h2 {
            font-size: 28px;
            margin-bottom: 20px;
            color: #2c3e50;
        }
        
        .content-box p {
            font-size: 16px;
            line-height: 1.8;
            color: #555;
            margin-bottom: 15px;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        
        .feature {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            text-align: center;
        }
        
        .feature-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .feature h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .feature p {
            font-size: 14px;
            color: #666;
        }
        
        footer {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 40px 20px 20px;
            margin-top: 60px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section h4 {
            font-size: 16px;
            margin-bottom: 15px;
            color: #fff;
        }
        
        .footer-section a {
            display: block;
            color: #bdc3c7;
            text-decoration: none;
            margin-bottom: 8px;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .footer-section a:hover {
            color: #3498db;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #34495e;
            font-size: 14px;
            color: #95a5a6;
        }
        
        /* TÁTICA 6: Cookie Consent (GDPR/CCPA) */
        .cookie-consent {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #2c3e50;
            color: #fff;
            padding: 20px;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.2);
            z-index: 9999;
            animation: slideUp 0.3s ease-out;
        }
        
        @keyframes slideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }
        
        .cookie-consent-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .cookie-consent p {
            flex: 1;
            margin: 0;
            font-size: 14px;
            line-height: 1.4;
        }
        
        .cookie-consent button {
            background: #3498db;
            color: #fff;
            border: none;
            padding: 10px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .cookie-consent button:hover {
            background: #2980b9;
        }
        
        .cookie-consent a {
            color: #3498db;
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 32px;
            }
            
            .hero p {
                font-size: 16px;
            }
            
            .content-box {
                padding: 30px 20px;
            }
            
            .features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    
    <!-- Header -->
    <header>
        <div class="container">
            <div class="logo">📚 Portal Educacional</div>
            <nav>
                <a href="#sobre">Sobre</a>
                <a href="#conteudo">Conteúdo</a>
                <a href="#contato">Contato</a>
                <a href="#termos">Termos de Uso</a>
                <a href="#privacidade">Privacidade</a>
            </nav>
        </div>
    </header>
    
    <!-- Hero Section -->
    <div class="hero">
        <div class="container">
            <h1>Conteúdo Educacional de Qualidade</h1>
            <p>Aprenda com os melhores materiais educativos, cuidadosamente selecionados para seu desenvolvimento.</p>
        </div>
    </div>
    
    <!-- Content -->
    <div class="content">
        <div class="container">
            
            <div class="content-box" id="sobre">
                <h2>Sobre Nós</h2>
                <p>
                    Somos um portal dedicado a fornecer conteúdo educacional de alta qualidade, 
                    acessível e confiável para todos. Nossa missão é democratizar o acesso ao 
                    conhecimento e contribuir para o desenvolvimento pessoal e profissional de 
                    nossos visitantes.
                </p>
                <p>
                    Todo o nosso conteúdo é produzido seguindo rigorosos padrões de qualidade e 
                    conformidade com as melhores práticas educacionais e regulamentações vigentes.
                </p>
            </div>
            
            <div class="content-box" id="conteudo">
                <h2>Nosso Conteúdo</h2>
                
                <div class="features">
                    <div class="feature">
                        <div class="feature-icon">📖</div>
                        <h3>Artigos Educativos</h3>
                        <p>Conteúdo informativo e bem fundamentado sobre diversos temas relevantes.</p>
                    </div>
                    
                    <div class="feature">
                        <div class="feature-icon">🎓</div>
                        <h3>Materiais de Estudo</h3>
                        <p>Recursos didáticos para auxiliar no seu aprendizado e desenvolvimento.</p>
                    </div>
                    
                    <div class="feature">
                        <div class="feature-icon">💡</div>
                        <h3>Dicas e Tutoriais</h3>
                        <p>Orientações práticas para aplicar o conhecimento no dia a dia.</p>
                    </div>
                </div>
            </div>
            
            <div class="content-box">
                <h2>Compromisso com a Qualidade</h2>
                <p>
                    Estamos comprometidos em manter os mais altos padrões de qualidade e conformidade:
                </p>
                <ul style="margin-left: 20px; color: #555;">
                    <li style="margin-bottom: 10px;">✅ Conteúdo verificado e atualizado regularmente</li>
                    <li style="margin-bottom: 10px;">✅ Conformidade com LGPD, GDPR e CCPA</li>
                    <li style="margin-bottom: 10px;">✅ Respeito à privacidade dos usuários</li>
                    <li style="margin-bottom: 10px;">✅ Transparência em todas as nossas práticas</li>
                </ul>
            </div>
            
        </div>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                
                <div class="footer-section">
                    <h4>Portal Educacional</h4>
                    <p style="font-size: 14px; color: #bdc3c7; line-height: 1.6;">
                        Democratizando o acesso ao conhecimento de qualidade.
                    </p>
                </div>
                
                <div class="footer-section">
                    <h4>Navegação</h4>
                    <a href="#sobre">Sobre Nós</a>
                    <a href="#conteudo">Conteúdo</a>
                    <a href="#contato">Contato</a>
                </div>
                
                <div class="footer-section">
                    <h4>Legal</h4>
                    <a href="#termos" id="termos">Termos de Uso</a>
                    <a href="#privacidade" id="privacidade">Política de Privacidade</a>
                    <a href="#cookies">Política de Cookies</a>
                    <a href="#lgpd">Conformidade LGPD</a>
                </div>
                
                <div class="footer-section">
                    <h4>Contato</h4>
                    <a href="mailto:contato@exemplo.com">contato@exemplo.com</a>
                    <p style="font-size: 14px; color: #bdc3c7; margin-top: 10px;">
                        Seg-Sex: 9h às 18h
                    </p>
                </div>
                
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Portal Educacional. Todos os direitos reservados.</p>
                <p style="margin-top: 5px; font-size: 12px;">
                    Este site utiliza cookies para melhorar sua experiência de navegação.
                </p>
            </div>
        </div>
    </footer>
    
    <!-- TÁTICA 6: Cookie Consent Banner (GDPR/CCPA) -->
    <div class="cookie-consent" id="cookieConsent">
        <div class="cookie-consent-content">
            <p>
                🍪 Este site utiliza cookies para melhorar sua experiência de navegação e personalizar conteúdo. 
                Ao continuar navegando, você concorda com nossa 
                <a href="#cookies">Política de Cookies</a> e 
                <a href="#privacidade">Política de Privacidade</a>.
            </p>
            <button onclick="acceptCookies()">Aceitar e Continuar</button>
        </div>
    </div>
    
    <script>
        // Cookie Consent
        function acceptCookies() {
            localStorage.setItem('cookieConsent', 'true');
            document.getElementById('cookieConsent').style.display = 'none';
        }
        
        // Verifica se já aceitou
        if (localStorage.getItem('cookieConsent') === 'true') {
            document.getElementById('cookieConsent').style.display = 'none';
        }
        
        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    </script>
    
</body>
</html>
