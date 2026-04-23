<?php
/**
 * TRACK CREATIVE VIEW - Endpoint para tracking de visualizações
 */

ini_set('display_errors', 0);
error_reporting(0);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// Recebe dados
$data = json_decode(file_get_contents('php://input'), true);

// Se não vier como JSON, tenta POST
if (!$data) {
    $data = $_POST;
}

// Validação básica
if (empty($data['creative_id']) || empty($data['view_type'])) {
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

$creativeId = (int)$data['creative_id'];
$viewType = in_array($data['view_type'], ['library', 'real', 'cloner', 'bot', 'headless', 'unknown']) 
    ? $data['view_type'] 
    : 'unknown';

$ip = getClientIP();
$userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
$fingerprint = isset($data['fingerprint']) ? $data['fingerprint'] : '';
$countryCode = getCountryCode($ip);

// Determina se é bot
$isBot = ($viewType === 'bot' || $viewType === 'headless') ? 1 : 0;

try {
    $db = getDB();
    
    // Insere log
    $stmt = $db->prepare("
        INSERT INTO ad_creative_logs 
        (creative_id, ip, user_agent, referer, view_type, is_bot, fingerprint, country_code)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $creativeId,
        $ip,
        substr($userAgent, 0, 500),
        substr($referer, 0, 500),
        $viewType,
        $isBot,
        $fingerprint,
        $countryCode
    ]);
    
    // Atualiza contadores no criativo
    if ($viewType === 'library') {
        $db->prepare("UPDATE ad_creatives SET views_library = views_library + 1, views_total = views_total + 1 WHERE id = ?")
           ->execute([$creativeId]);
    } elseif ($viewType === 'real') {
        $db->prepare("UPDATE ad_creatives SET views_real = views_real + 1, views_total = views_total + 1 WHERE id = ?")
           ->execute([$creativeId]);
    } else {
        $db->prepare("UPDATE ad_creatives SET views_total = views_total + 1 WHERE id = ?")
           ->execute([$creativeId]);
    }
    
    echo json_encode(['success' => true, 'view_type' => $viewType]);
    
} catch (Exception $e) {
    error_log('Track Creative View Error: ' . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
