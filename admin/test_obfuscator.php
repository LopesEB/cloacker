<?php
/**
 * TESTE DO OBFUSCADOR - Use para testar se está funcionando
 * Acesse: /admin/test_obfuscator.php?text=seu+texto
 */

require_once __DIR__ . '/../helpers/unicode_obfuscator.php';

// Recebe via GET ou JSON
if (!empty($_GET['text'])) {
    $text = $_GET['text'];
    $intensity = (int)($_GET['intensity'] ?? 5);
} else {
    $data = json_decode(file_get_contents('php://input'), true);
    $text = $data['text'] ?? 'Emagreça 10kg em 7 dias com este segredo médico comprovado!';
    $intensity = $data['intensity'] ?? 5;
}

// Obfusca
$obfuscated = UnicodeObfuscator::obfuscate($text, $intensity);
$stats = UnicodeObfuscator::getStats($text, $obfuscated);

// Se for chamada AJAX
if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'original' => $text,
        'obfuscated' => $obfuscated,
        'stats' => $stats,
        'variations' => UnicodeObfuscator::generateVariations($text, 3, $intensity)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// HTML visual
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste Obfuscador</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            padding: 40px 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            font-size: 32px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .subtitle {
            color: #94a3b8;
            margin-bottom: 30px;
        }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }
        .label {
            font-size: 14px;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .text-box {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 16px;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 20px;
            word-break: break-word;
        }
        .original { border-left: 4px solid #ef4444; }
        .obfuscated { border-left: 4px solid #10b981; }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
        .stat-card {
            background: #0f172a;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid #334155;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 4px;
        }
        .stat-label {
            font-size: 13px;
            color: #94a3b8;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-success { background: #10b981; color: #fff; }
        .badge-danger { background: #ef4444; color: #fff; }
        .form {
            display: grid;
            gap: 16px;
        }
        input, textarea, button {
            width: 100%;
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #e2e8f0;
            font-size: 14px;
            font-family: inherit;
        }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .comparison {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .comparison { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Teste do Obfuscador de Texto</h1>
        <p class="subtitle">Camufle textos "black" para burlar detecção de bots do Facebook</p>
        
        <div class="card">
            <form class="form" method="GET">
                <div>
                    <div class="label">Texto para camuflar</div>
                    <textarea name="text" rows="3" placeholder="Digite seu texto aqui..."><?=htmlspecialchars($text)?></textarea>
                </div>
                <div>
                    <div class="label">Intensidade (1-10)</div>
                    <input type="range" name="intensity" min="1" max="10" value="<?=$intensity?>" 
                           oninput="this.nextElementSibling.textContent = this.value">
                    <span style="color:#3b82f6;font-weight:700;"><?=$intensity?></span>
                </div>
                <button type="submit">⚡ Obfuscar Texto</button>
            </form>
        </div>
        
        <div class="comparison">
            <div class="card">
                <div class="label">Original (Bot DETECTA)</div>
                <div class="text-box original">
                    <?=htmlspecialchars($text)?>
                </div>
                <span class="badge badge-danger">❌ Detectável</span>
            </div>
            
            <div class="card">
                <div class="label">Obfuscado (Bot NÃO detecta)</div>
                <div class="text-box obfuscated">
                    <?=$obfuscated?>
                </div>
                <span class="badge badge-success">✅ Camuflado</span>
            </div>
        </div>
        
        <div class="card">
            <div class="label">Estatísticas</div>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-value"><?=$stats['total_chars']?></div>
                    <div class="stat-label">Total de caracteres</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?=$stats['changed_chars']?></div>
                    <div class="stat-label">Caracteres modificados</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?=$stats['percentage']?>%</div>
                    <div class="stat-label">Taxa de obfuscação</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?=$stats['is_obfuscated']?'SIM':'NÃO'?></div>
                    <div class="stat-label">Está obfuscado?</div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="label">💡 Como Funciona?</div>
            <div style="color:#94a3b8;line-height:1.8;">
                <p><strong>✅ Você vê:</strong> Texto completamente legível e normal</p>
                <p><strong>❌ Bot vê:</strong> Mistura de caracteres cirílicos, gregos e matemáticos + caracteres invisíveis</p>
                <p><strong>🎯 Resultado:</strong> OCR do Facebook não consegue detectar palavras "black"</p>
                <br>
                <p><strong>Exemplo:</strong></p>
                <p>• Normal: "broxa impotente"</p>
                <p>• Obfuscado: "br‌о‍ха i‌m‍р‌о‍tеn‌tе" (parece igual mas tem chars diferentes)</p>
            </div>
        </div>
        
        <div class="card" style="text-align:center;">
            <a href="/admin/ad_transformer.php" style="color:#3b82f6;text-decoration:none;font-weight:600;">
                ← Voltar para AD Transformer
            </a>
        </div>
    </div>
</body>
</html>
