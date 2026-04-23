<?php
/**
 * CREATIVE GENERATOR - Gerador de HTML5 Creative Protegido
 * Gera pacote completo para upload no Facebook Ads
 */

require_once __DIR__ . '/unicode_obfuscator.php';

class CreativeGenerator {
    
    private static $templatesDir = __DIR__ . '/../templates/';
    private static $outputDir = __DIR__ . '/../uploads/html5_creatives/';
    
    /**
     * Inicializa diretórios
     */
    private static function init() {
        if (!file_exists(self::$outputDir)) {
            mkdir(self::$outputDir, 0755, true);
        }
    }
    
    /**
     * Gera HTML5 Creative completo
     * 
     * @param array $config Configurações do creative
     * @return array|false
     */
    public static function generate($config) {
        self::init();
        
        // Validação
        $required = ['type', 'fake_file', 'real_file', 'cdn_url'];
        foreach ($required as $field) {
            if (empty($config[$field])) {
                return ['error' => "Campo obrigatório: {$field}"];
            }
        }
        
        $type = $config['type']; // 'video' ou 'image'
        $uniqueId = uniqid('creative_');
        $timestamp = time();
        
        // Cria diretório do projeto
        $projectDir = self::$outputDir . $uniqueId . '/';
        mkdir($projectDir, 0755, true);
        
        // Copia arquivos
        $fakeFileName = basename($config['fake_file']);
        $realFileName = basename($config['real_file']);
        
        copy($config['fake_file'], $projectDir . $fakeFileName);
        
        // Gera index.html
        $html = self::generateHTML($config, $fakeFileName, $realFileName);
        file_put_contents($projectDir . 'index.html', $html);
        
        // Gera detection.js
        $detectionJS = file_get_contents(__DIR__ . '/../assets/detection.js');
        file_put_contents($projectDir . 'detection.js', $detectionJS);
        
        // Gera main.js (lógica principal)
        $mainJS = self::generateMainJS($config, $fakeFileName, $realFileName);
        file_put_contents($projectDir . 'main.js', $mainJS);
        
        // Gera style.css
        $css = self::generateCSS($type);
        file_put_contents($projectDir . 'style.css', $css);
        
        // Gera README
        $readme = self::generateReadme($config);
        file_put_contents($projectDir . 'README.txt', $readme);
        
        // Cria ZIP
        $zipPath = self::$outputDir . $uniqueId . '.zip';
        if (!self::createZip($projectDir, $zipPath)) {
            return ['error' => 'Erro ao criar ZIP'];
        }
        
        // Remove diretório temporário
        self::deleteDirectory($projectDir);
        
        return [
            'success' => true,
            'zip_path' => $zipPath,
            'zip_url' => str_replace(__DIR__ . '/../', '/', $zipPath),
            'creative_id' => $uniqueId,
        ];
    }
    
    /**
     * Gera HTML principal
     */
    private static function generateHTML($config, $fakeFileName, $realFileName) {
        $type = $config['type'];
        $width = $config['width'] ?? 1080;
        $height = $config['height'] ?? 1080;
        
        $adText = !empty($config['ad_text_obfuscated']) 
            ? $config['ad_text_obfuscated'] 
            : (!empty($config['ad_text_original']) ? $config['ad_text_original'] : '');
        
        $html = <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:title" content="Discover Amazing Content">
    <meta property="og:description" content="Explore our latest updates">
    <meta property="og:image" content="{$fakeFileName}">
    <title>Ad Creative</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div id="ad-container" style="width:{$width}px;height:{$height}px;position:relative;overflow:hidden;background:#000;">
        
        <!-- CONTEÚDO ISCA (Biblioteca) -->
        <div id="fake-content" class="content-layer">
HTML;
        
        if ($type === 'video') {
            $html .= <<<HTML
            <video id="fake-video" class="media-element" autoplay muted loop playsinline>
                <source src="{$fakeFileName}" type="video/mp4">
            </video>
HTML;
        } else {
            $html .= <<<HTML
            <img id="fake-image" class="media-element" src="{$fakeFileName}" alt="Ad">
HTML;
        }
        
        $html .= <<<HTML
        </div>
        
        <!-- CONTEÚDO REAL (Usuários) -->
        <div id="real-content" class="content-layer" style="display:none;">
HTML;
        
        $cdnUrl = rtrim($config['cdn_url'], '/');
        $realUrl = $cdnUrl . '/' . $realFileName;
        
        if ($type === 'video') {
            $html .= <<<HTML
            <video id="real-video" class="media-element" autoplay muted loop playsinline data-src="{$realUrl}">
            </video>
HTML;
        } else {
            $html .= <<<HTML
            <img id="real-image" class="media-element" data-src="{$realUrl}" alt="Ad">
HTML;
        }
        
        $html .= <<<HTML
        </div>
        
        <!-- TEXTO DO ANÚNCIO -->
HTML;
        
        if (!empty($adText)) {
            $html .= <<<HTML
        <div id="ad-text" class="ad-text-overlay">
            <p>{$adText}</p>
        </div>
HTML;
        }
        
        $html .= <<<HTML
        
    </div>
    
    <script src="detection.js"></script>
    <script src="main.js"></script>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Gera JavaScript principal
     */
    private static function generateMainJS($config, $fakeFileName, $realFileName) {
        $cdnUrl = rtrim($config['cdn_url'], '/');
        $realUrl = $cdnUrl . '/' . $realFileName;
        $type = $config['type'];
        $creativeId = $config['creative_id'] ?? 0;
        
        $js = <<<JS
(function() {
    'use strict';
    
    const CREATIVE_ID = {$creativeId};
    const CREATIVE_TYPE = '{$type}';
    const REAL_MEDIA_URL = '{$realUrl}';
    
    // Detecta tipo de visualizador
    const viewerType = AdDetector.detect();
    
    console.log('Viewer Type:', viewerType);
    
    // Log da visualização
    AdDetector.logView(viewerType, CREATIVE_ID);
    
    // Decide qual conteúdo mostrar
    if (viewerType === 'real') {
        // USUÁRIO REAL - Mostra criativo verdadeiro
        showRealContent();
    } else {
        // BOT/BIBLIOTECA - Mantém isca
        showFakeContent();
    }
    
    function showRealContent() {
        // Aguarda um pouco para parecer natural
        setTimeout(() => {
            const fakeContent = document.getElementById('fake-content');
            const realContent = document.getElementById('real-content');
            
            if (CREATIVE_TYPE === 'video') {
                const realVideo = document.getElementById('real-video');
                const videoSrc = realVideo.getAttribute('data-src');
                
                // Carrega vídeo real
                const source = document.createElement('source');
                source.src = videoSrc;
                source.type = 'video/mp4';
                realVideo.appendChild(source);
                realVideo.load();
                
                // Quando carregar, troca
                realVideo.addEventListener('loadeddata', () => {
                    fakeContent.style.display = 'none';
                    realContent.style.display = 'block';
                    realVideo.play();
                });
                
            } else {
                const realImage = document.getElementById('real-image');
                const imgSrc = realImage.getAttribute('data-src');
                
                // Carrega imagem real
                realImage.src = imgSrc;
                
                realImage.addEventListener('load', () => {
                    fakeContent.style.display = 'none';
                    realContent.style.display = 'block';
                });
            }
        }, 300); // Delay de 300ms
    }
    
    function showFakeContent() {
        // Mantém conteúdo isca visível
        const fakeContent = document.getElementById('fake-content');
        fakeContent.style.display = 'block';
        
        if (CREATIVE_TYPE === 'video') {
            const fakeVideo = document.getElementById('fake-video');
            fakeVideo.play();
        }
    }
    
    // Proteção anti-screenshot (opcional)
    document.addEventListener('keyup', function(e) {
        if (e.key === 'PrintScreen') {
            // Temporariamente esconde conteúdo
            const container = document.getElementById('ad-container');
            const originalContent = container.innerHTML;
            container.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#fff;">Loading...</div>';
            
            setTimeout(() => {
                container.innerHTML = originalContent;
            }, 500);
        }
    });
    
    // Proteção contra DevTools
    setInterval(() => {
        if (AdDetector.isDevToolsOpen()) {
            console.log('DevTools detected');
            // Opcional: mostrar conteúdo fake
        }
    }, 1000);
    
})();
JS;
        
        return $js;
    }
    
    /**
     * Gera CSS
     */
    private static function generateCSS($type) {
        return <<<CSS
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
}

#ad-container {
    position: relative;
    overflow: hidden;
    background: #000;
}

.content-layer {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.media-element {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.ad-text-overlay {
    position: absolute;
    bottom: 20px;
    left: 20px;
    right: 20px;
    background: rgba(0,0,0,0.7);
    color: #fff;
    padding: 15px 20px;
    border-radius: 8px;
    font-size: 16px;
    line-height: 1.4;
    z-index: 10;
}

.ad-text-overlay p {
    margin: 0;
}
CSS;
    }
    
    /**
     * Gera README
     */
    private static function generateReadme($config) {
        $cdnUrl = $config['cdn_url'];
        
        return <<<TXT
════════════════════════════════════════════════════════════════
  AD TRANSFORMER PRO - HTML5 CREATIVE PROTEGIDO
════════════════════════════════════════════════════════════════

📦 CONTEÚDO DO PACOTE:
  • index.html - Página principal do criativo
  • detection.js - Sistema de detecção
  • main.js - Lógica de troca de conteúdo
  • style.css - Estilos
  • [arquivo_isca] - Vídeo/imagem para biblioteca

🚀 INSTRUÇÕES DE USO:

1. HOSPEDAR ARQUIVO REAL:
   - Faça upload do arquivo REAL para: {$cdnUrl}
   - Certifique-se que o arquivo está acessível publicamente
   
2. UPLOAD NO FACEBOOK ADS:
   - Vá em Gerenciador de Anúncios
   - Crie novo anúncio
   - Escolha formato "HTML5"
   - Faça upload deste ZIP completo
   
3. TESTE:
   - Visualize o anúncio no Gerenciador (verá a ISCA)
   - Visualize no feed do Facebook (verá o REAL)
   - Verifique a Biblioteca de Anúncios (verá a ISCA)

⚠️ IMPORTANTE:
   - Mantenha o arquivo REAL sempre disponível no CDN
   - Não altere os nomes dos arquivos
   - Teste antes de publicar

🔐 PROTEÇÕES ATIVAS:
   ✅ Detecção de Biblioteca de Anúncios
   ✅ Detecção de Bots
   ✅ Detecção de Headless Browsers
   ✅ Proteção anti-screenshot
   ✅ Tracking de visualizações

════════════════════════════════════════════════════════════════
TXT;
    }
    
    /**
     * Cria arquivo ZIP
     */
    private static function createZip($sourceDir, $zipPath) {
        if (!extension_loaded('zip')) {
            return false;
        }
        
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        
        foreach ($files as $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($sourceDir));
                $zip->addFile($filePath, $relativePath);
            }
        }
        
        $zip->close();
        return true;
    }
    
    /**
     * Remove diretório recursivamente
     */
    private static function deleteDirectory($dir) {
        if (!file_exists($dir)) return;
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
