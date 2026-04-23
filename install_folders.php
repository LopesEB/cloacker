<?php
/**
 * INSTALADOR AUTOMÁTICO DE PASTAS
 * Execute apenas UMA VEZ: https://upproclk.online/install_folders.php
 * Depois APAGUE este arquivo por segurança!
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador Automático - AD Transformer</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 40px 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: rgba(255,255,255,0.95);
            color: #1e293b;
            border-radius: 16px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            font-size: 32px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .subtitle {
            color: #64748b;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .log {
            background: #0f172a;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 13px;
            line-height: 1.8;
            max-height: 400px;
            overflow-y: auto;
            margin: 20px 0;
        }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        .info { color: #3b82f6; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .btn-danger {
            background: #ef4444;
        }
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 14px;
            line-height: 1.6;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Instalador Automático</h1>
        <p class="subtitle">AD Transformer Pro - Criação de Pastas</p>

<?php
if (isset($_POST['install'])) {
    echo '<div class="log">';
    
    $baseDir = __DIR__ . '/uploads/';
    $folders = [
        'fake' => 'Arquivos ISCA (para biblioteca)',
        'real' => 'Arquivos REAIS (para usuários)',
        'transformed' => 'Arquivos transformados',
        'html5_creatives' => 'ZIPs HTML5 gerados',
    ];
    
    $created = 0;
    $existed = 0;
    $errors = 0;
    
    echo "<span class='info'>📁 Base: $baseDir</span>\n\n";
    
    // Garante que pasta uploads existe
    if (!is_dir($baseDir)) {
        if (mkdir($baseDir, 0755, true)) {
            echo "<span class='success'>✅ Criada pasta: uploads/</span>\n";
        } else {
            echo "<span class='error'>❌ Erro ao criar: uploads/</span>\n";
            $errors++;
        }
    }
    
    // Cria subpastas
    foreach ($folders as $folder => $description) {
        $path = $baseDir . $folder;
        
        echo "\n<span class='info'>Processando: $folder/</span>\n";
        echo "  Descrição: $description\n";
        
        if (is_dir($path)) {
            echo "  <span class='warning'>⚠️  Já existe</span>\n";
            $existed++;
        } else {
            if (mkdir($path, 0755, true)) {
                echo "  <span class='success'>✅ Criada com sucesso!</span>\n";
                $created++;
            } else {
                echo "  <span class='error'>❌ ERRO ao criar pasta!</span>\n";
                $errors++;
            }
        }
        
        // Verifica permissões
        if (is_dir($path)) {
            $perms = substr(sprintf('%o', fileperms($path)), -4);
            echo "  Permissões: $perms\n";
            
            if (is_writable($path)) {
                echo "  <span class='success'>✅ Gravável</span>\n";
            } else {
                echo "  <span class='error'>❌ SEM permissão de escrita!</span>\n";
                // Tenta corrigir
                if (chmod($path, 0755)) {
                    echo "  <span class='success'>✅ Permissões corrigidas!</span>\n";
                }
            }
        }
    }
    
    echo "\n" . str_repeat('═', 60) . "\n";
    echo "<span class='success'>✅ Criadas: $created</span>\n";
    echo "<span class='warning'>⚠️  Já existiam: $existed</span>\n";
    
    if ($errors > 0) {
        echo "<span class='error'>❌ Erros: $errors</span>\n";
    }
    
    echo str_repeat('═', 60) . "\n";
    echo '</div>';
    
    if ($errors === 0) {
        echo '<div class="alert alert-success">';
        echo '<strong>🎉 Instalação Concluída com Sucesso!</strong><br><br>';
        echo '<strong>Próximos passos:</strong><br>';
        echo '1. <strong>APAGUE</strong> este arquivo (install_folders.php) por segurança<br>';
        echo '2. Acesse o AD Transformer e crie seu primeiro criativo<br>';
        echo '3. Os arquivos agora serão salvos nas pastas corretas automaticamente!<br><br>';
        echo '<a href="/admin/ad_transformer.php" class="btn">🔥 Ir para AD Transformer</a> ';
        echo '<a href="#" onclick="if(confirm(\'Tem certeza que quer apagar este instalador?\')) { fetch(\'?delete_me=1\').then(() => location.href=\'/admin/\'); }" class="btn btn-danger">🗑️ Apagar Instalador</a>';
        echo '</div>';
    } else {
        echo '<div class="alert alert-warning">';
        echo '<strong>⚠️ Instalação com Erros</strong><br><br>';
        echo 'Algumas pastas não puderam ser criadas. Verifique as permissões do servidor.<br>';
        echo 'Entre em contato com o suporte da Hostinger se o problema persistir.';
        echo '</div>';
    }
    
} elseif (isset($_GET['delete_me'])) {
    // Auto-delete
    if (unlink(__FILE__)) {
        echo '<div class="alert alert-success">';
        echo '✅ Instalador apagado com sucesso!<br>';
        echo '<a href="/admin/" class="btn">Ir para Admin</a>';
        echo '</div>';
    } else {
        echo '<div class="alert alert-warning">';
        echo '⚠️ Não foi possível apagar o arquivo automaticamente.<br>';
        echo 'Por favor, apague manualmente: <code>install_folders.php</code>';
        echo '</div>';
    }
    
} else {
    ?>
    
    <div class="alert alert-warning">
        <strong>⚠️ Atenção!</strong><br><br>
        Este script vai criar automaticamente todas as pastas necessárias para o AD Transformer:<br><br>
        <strong>Pastas que serão criadas:</strong><br>
        • <code>uploads/fake/</code> - Arquivos ISCA (biblioteca)<br>
        • <code>uploads/real/</code> - Arquivos REAIS (usuários)<br>
        • <code>uploads/transformed/</code> - Arquivos processados<br>
        • <code>uploads/html5_creatives/</code> - ZIPs gerados<br><br>
        <strong>Permissões:</strong> 755 (drwxr-xr-x)
    </div>
    
    <form method="POST">
        <button type="submit" name="install" class="btn">🚀 Instalar Pastas Automaticamente</button>
    </form>
    
    <?php
}
?>

    </div>
</body>
</html>
