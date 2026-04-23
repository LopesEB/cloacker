<?php
/**
 * GERADOR DE HTML5 CREATIVE COM VIDEO PROXY
 * Gera HTML5 ad que usa video_proxy.php
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/helpers/functions.php';

requireLogin();

if (isset($_GET['creative_id'])) {
    $creativeId = (int)$_GET['creative_id'];
    $userId = getUserId();
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM ad_creatives WHERE id = ? AND user_id = ?");
    $stmt->execute([$creativeId, $userId]);
    $creative = $stmt->fetch();
    
    if (!$creative) {
        die('Criativo não encontrado');
    }
    
    // URL base do site
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") 
               . "://" . $_SERVER['HTTP_HOST'];
    
    // URL do proxy
    $proxyUrl = $baseUrl . '/video_proxy.php?id=' . $creativeId;
    
    // Gera HTML5
    $html = <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="ad.size" content="width=1080,height=1080">
    <title>Ad Creative</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: #000; 
            overflow: hidden;
            width: 1080px;
            height: 1080px;
        }
        video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <video autoplay muted playsinline loop>
        <source src="{$proxyUrl}" type="video/mp4">
    </video>
</body>
</html>
HTML;
    
    // Cria ZIP
    $zipPath = __DIR__ . '/uploads/html5_creatives/creative_' . $creativeId . '_' . time() . '.zip';
    
    if (!is_dir(dirname($zipPath))) {
        mkdir(dirname($zipPath), 0755, true);
    }
    
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $zip->addFromString('index.html', $html);
        $zip->close();
        
        // Atualiza banco
        $db->prepare("UPDATE ad_creatives SET html5_package = ? WHERE id = ?")
           ->execute([$zipPath, $creativeId]);
        
        // Download
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="creative_proxy_' . $creativeId . '.zip"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerar HTML5 com Proxy</title>
    <style>
        body {
            font-family: system-ui;
            padding: 40px;
            background: #0f172a;
            color: #fff;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #1e293b;
            padding: 30px;
            border-radius: 12px;
        }
        h1 { margin-bottom: 20px; }
        .info {
            background: #0f172a;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            line-height: 1.6;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #3b82f6;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            margin: 10px 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎬 Gerar HTML5 com Video Proxy</h1>
        
        <div class="info">
            <strong>⚠️ Como usar:</strong><br><br>
            1. Escolha um criativo que você criou no AD Transformer<br>
            2. Clique em "Gerar HTML5"<br>
            3. Baixe o ZIP<br>
            4. Faça upload no Facebook Ads (formato HTML5)<br>
            5. O vídeo será servido dinamicamente via proxy!
        </div>
        
        <p>Digite o ID do criativo:</p>
        <form method="GET">
            <input type="number" name="creative_id" required placeholder="ID" style="padding:12px;width:200px;border-radius:6px;border:1px solid #334155;background:#0f172a;color:#fff;">
            <button type="submit" class="btn">Gerar HTML5</button>
        </form>
        
        <p style="margin-top:20px;">
            <a href="/admin/ad_transformer.php" class="btn" style="background:#64748b;">← Voltar</a>
        </p>
    </div>
</body>
</html>
