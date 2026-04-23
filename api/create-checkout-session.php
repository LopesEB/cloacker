<?php
/**
 * API: Criar sessão de checkout no Stripe
 */

header('Content-Type: application/json');

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/stripe_helper.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized']));
}

$data = json_decode(file_get_contents('php://input'), true);
$planId = (int)($data['plan_id'] ?? 0);
$billingCycle = $data['billing_cycle'] ?? 'monthly';

if ($planId === 0) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid plan']));
}

$db = getDB();
$userId = $_SESSION['user_id'];

// Pega dados do plano
$stmt = $db->prepare("SELECT * FROM plans WHERE id = ?");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    http_response_code(404);
    die(json_encode(['error' => 'Plan not found']));
}

// Pega dados do usuário
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Pega Stripe customer ID ou cria
$customerId = $user['stripe_customer_id'];

if (empty($customerId)) {
    $customer = StripeHelper::createCustomer($user['email'], $user['name'], [
        'user_id' => $userId
    ]);
    
    if ($customer['success']) {
        $customerId = $customer['customer_id'];
        $db->prepare("UPDATE users SET stripe_customer_id = ? WHERE id = ?")
           ->execute([$customerId, $userId]);
    } else {
        http_response_code(500);
        die(json_encode(['error' => 'Failed to create customer']));
    }
}

// Pega price ID do Stripe
$priceId = $billingCycle === 'yearly' 
    ? $plan['stripe_price_id_yearly'] 
    : $plan['stripe_price_id_monthly'];

// Se não tiver price ID configurado, usa mock
if (empty($priceId)) {
    // Mock para desenvolvimento
    echo json_encode([
        'success' => true,
        'session_id' => 'mock_' . uniqid(),
        'url' => '/checkout.php?plan=' . $planId . '&success=1&session_id=mock_' . uniqid()
    ]);
    exit;
}

// Cria sessão de checkout
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") 
           . "://" . $_SERVER['HTTP_HOST'];

$session = StripeHelper::createCheckoutSession(
    $customerId,
    $priceId,
    $baseUrl . '/checkout.php?plan=' . $planId . '&success=1&session_id={CHECKOUT_SESSION_ID}',
    $baseUrl . '/checkout.php?plan=' . $planId . '&canceled=1',
    [
        'user_id' => $userId,
        'plan_id' => $planId,
        'billing_cycle' => $billingCycle
    ]
);

if ($session['success']) {
    echo json_encode([
        'success' => true,
        'session_id' => $session['session_id']
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'error' => $session['error'] ?? 'Failed to create checkout session'
    ]);
}
