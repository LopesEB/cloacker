<?php
// ══════════════════════════════════════════════════
// CONFIGURAÇÃO DO BANCO DE DADOS
// Edite apenas as 3 linhas abaixo:
// ══════════════════════════════════════════════════
define('DB_HOST',    'localhost');
define('DB_NAME',    'u830520350_cloackers');   // <- coloque o nome do seu banco aqui
define('DB_USER',    'u830520350_cloackers');   // <- coloque o usuário do banco aqui
define('DB_PASS',    'Br@sil157752');   // <- coloque a senha do banco aqui
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false,
            ]);
            $pdo->exec("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");
        } catch (PDOException $e) {
            // Não expor detalhes do erro em produção
            error_log('DB Connection Error: ' . $e->getMessage());
            die('Erro de conexão com o banco de dados. Verifique config/db.php');
        }
    }
    return $pdo;
}
