<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- TÁTICA 2: Referrer Cleaning -->
    <meta name="referrer" content="no-referrer">
    <meta name="referrer" content="no-referrer-when-downgrade">
    
    <title>Oferta Exclusiva</title>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #000;
            color: #fff;
            overflow-x: hidden;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .loading {
            text-align: center;
            padding: 100px 20px;
        }
        
        .spinner {
            border: 4px solid #333;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .content {
            display: none;
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .content.show {
            display: block;
        }
        
        h1 {
            font-size: 32px;
            text-align: center;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .video-container {
            background: #000;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        video {
            width: 100%;
            height: auto;
            display: block;
        }
        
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
        
        .benefits {
            background: #1e293b;
            padding: 30px;
            border-radius: 12px;
            margin: 30px 0;
        }
        
        .benefit-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 15px 0;
            font-size: 18px;
        }
        
        .guarantee {
            text-align: center;
            color: #10b981;
            font-weight: 600;
            margin: 20px 0;
        }
        
        .urgency {
            text-align: center;
            color: #ef4444;
            font-weight: 600;
            margin: 20px 0;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
    </style>
</head>
<body>
    
    <!-- Loading Screen (enquanto valida fingerprint) -->
    <div class="loading" id="loadingScreen">
        <div class="spinner"></div>
        <p style="color: #64748b;">Verificando acesso...</p>
    </div>
    
    <!-- Content (mostra após validação) -->
    <div class="container content" id="mainContent" data-protected>
        
        <h1>🔥 OFERTA EXCLUSIVA!</h1>
        
        <div class="video-container">
            <video id="mainVideo" controls autoplay muted playsinline>
                <!-- URL será injetada via JavaScript -->
            </video>
        </div>
        
        <div class="urgency">
            ⏰ Oferta válida apenas para os próximos 100 clientes!
        </div>
        
        <a href="<?= htmlspecialchars($realUrl ?? '#') ?>" class="cta-button" id="ctaButton">
            🚀 APROVEITAR OFERTA AGORA
        </a>
        
        <div class="benefits">
            <h2 style="margin-bottom:20px;text-align:center;">✅ O que você vai receber:</h2>
            <div class="benefit-item">
                <span>✅</span>
                <span>Acesso imediato ao produto</span>
            </div>
            <div class="benefit-item">
                <span>✅</span>
                <span>Bônus exclusivos por tempo limitado</span>
            </div>
            <div class="benefit-item">
                <span>✅</span>
                <span>Suporte completo</span>
            </div>
            <div class="benefit-item">
                <span>✅</span>
                <span>Garantia de 7 dias</span>
            </div>
        </div>
        
        <div class="guarantee">
            🛡️ Garantia de 7 dias - Risco Zero!
        </div>
        
        <a href="<?= htmlspecialchars($realUrl ?? '#') ?>" class="cta-button">
            💳 COMPRAR COM DESCONTO
        </a>
        
        <p style="text-align:center;color:#64748b;margin-top:30px;font-size:14px;">
            Compra 100% segura e protegida
        </p>
        
    </div>
    
    <!-- TÁTICA 4: Fingerprinting Validator -->
    <script src="/assets/fingerprint-validator.js"></script>
    
    <script>
        // Aguarda validação do fingerprint
        window.addEventListener('userValidated', function(e) {
            console.log('✅ Usuário validado! Score:', e.detail.score);
            
            // Esconde loading
            document.getElementById('loadingScreen').style.display = 'none';
            
            // Mostra conteúdo
            document.getElementById('mainContent').classList.add('show');
            
            // Carrega vídeo (se houver URL)
            const videoUrl = '<?= htmlspecialchars($videoUrl ?? '') ?>';
            if (videoUrl) {
                const video = document.getElementById('mainVideo');
                const source = document.createElement('source');
                source.src = videoUrl;
                source.type = 'video/mp4';
                video.appendChild(source);
                video.load();
            }
        });
        
        // Fallback: se não validar em 5 segundos, mostra mesmo assim
        setTimeout(function() {
            if (document.getElementById('loadingScreen').style.display !== 'none') {
                console.log('⚠️ Validation timeout - showing content anyway');
                window.dispatchEvent(new CustomEvent('userValidated', { 
                    detail: { score: 0 } 
                }));
            }
        }, 5000);
        
        // TÁTICA 2: Pixel do Facebook via iframe (no-referrer)
        const fbPixelId = new URLSearchParams(window.location.search).get('fbp');
        if (fbPixelId) {
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.referrerPolicy = 'no-referrer';
            iframe.src = `https://www.facebook.com/tr?id=${fbPixelId}&ev=PageView&noscript=1`;
            document.body.appendChild(iframe);
        }
    </script>
    
</body>
</html>
