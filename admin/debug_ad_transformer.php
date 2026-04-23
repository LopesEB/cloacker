<?php
/**
 * DEBUG - Ver erros do AD Transformer
 */

// Ativa exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>🔍 Testando dependências...</h2>";

// Testa cada arquivo individualmente
$files = [
    'functions.php' => __DIR__ . '/../helpers/functions.php',
    'unicode_obfuscator.php' => __DIR__ . '/../helpers/unicode_obfuscator.php',
    'media_transformer.php' => __DIR__ . '/../helpers/media_transformer.php',
    'creative_generator.php' => __DIR__ . '/../helpers/creative_generator.php',
];

echo "<pre>";

foreach ($files as $name => $path) {
    echo "Verificando: $name ... ";
    
    if (!file_exists($path)) {
        echo "<span style='color:red;'>❌ ARQUIVO NÃO EXISTE!</span>\n";
        echo "   Caminho esperado: $path\n";
        continue;
    }
    
    echo "<span style='color:green;'>✅ Existe</span> ... ";
    
    // Tenta incluir
    try {
        require_once $path;
        echo "<span style='color:green;'>✅ Carregado com sucesso!</span>\n";
    } catch (Exception $e) {
        echo "<span style='color:red;'>❌ ERRO: " . $e->getMessage() . "</span>\n";
    }
}

echo "\n--- Testando funções ---\n";

// Testa se funções existem
$functions = ['requireLogin', 'getUserId', 'getDB', 'ensureUploadsDir'];
foreach ($functions as $func) {
    echo "Função $func(): ";
    if (function_exists($func)) {
        echo "<span style='color:green;'>✅ OK</span>\n";
    } else {
        echo "<span style='color:red;'>❌ NÃO EXISTE</span>\n";
    }
}

echo "\n--- Testando classes ---\n";

// Testa se classes existem
$classes = ['UnicodeObfuscator', 'MediaTransformer', 'CreativeGenerator'];
foreach ($classes as $class) {
    echo "Classe $class: ";
    if (class_exists($class)) {
        echo "<span style='color:green;'>✅ OK</span>\n";
    } else {
        echo "<span style='color:red;'>❌ NÃO EXISTE</span>\n";
    }
}

echo "\n--- Testando conexão com banco ---\n";

try {
    require_once __DIR__ . '/../config/db.php';
    $db = getDB();
    echo "Conexão com banco: <span style='color:green;'>✅ OK</span>\n";
    
    // Verifica se tabela existe
    $stmt = $db->query("SHOW TABLES LIKE 'ad_creatives'");
    if ($stmt->rowCount() > 0) {
        echo "Tabela ad_creatives: <span style='color:green;'>✅ EXISTE</span>\n";
    } else {
        echo "Tabela ad_creatives: <span style='color:red;'>❌ NÃO EXISTE - Execute o SQL!</span>\n";
    }
} catch (Exception $e) {
    echo "Erro no banco: <span style='color:red;'>❌ " . $e->getMessage() . "</span>\n";
}

echo "\n--- Testando diretórios ---\n";

$dirs = [
    'uploads' => __DIR__ . '/../uploads/',
    'transformed' => __DIR__ . '/../uploads/transformed/',
    'html5_creatives' => __DIR__ . '/../uploads/html5_creatives/',
];

foreach ($dirs as $name => $path) {
    echo "Diretório $name: ";
    if (is_dir($path)) {
        echo "<span style='color:green;'>✅ Existe</span>";
        if (is_writable($path)) {
            echo " <span style='color:green;'>✅ Gravável</span>\n";
        } else {
            echo " <span style='color:red;'>❌ SEM PERMISSÃO DE ESCRITA!</span>\n";
        }
    } else {
        echo "<span style='color:red;'>❌ NÃO EXISTE!</span>\n";
    }
}

echo "</pre>";

echo "<hr>";
echo "<h3>Se tudo estiver OK acima, tente acessar novamente:</h3>";
echo "<a href='/admin/ad_transformer.php' style='display:inline-block;padding:10px 20px;background:#3b82f6;color:#fff;text-decoration:none;border-radius:6px;'>🔥 AD Transformer</a>";
