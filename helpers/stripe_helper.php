<?php
/**
 * STRIPE HELPER - Integração com Stripe
 * Requer: composer require stripe/stripe-php
 * Ou baixar manualmente de: https://github.com/stripe/stripe-php
 */

class StripeHelper {
    
    private static $stripe = null;
    private static $publicKey = null;
    private static $secretKey = null;
    
    /**
     * Inicializa Stripe
     */
    private static function init() {
        if (self::$stripe !== null) {
            return;
        }
        
        $db = getDB();
        $stmt = $db->query("SELECT config_key, config_value FROM settings WHERE config_key LIKE 'stripe_%'");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        self::$publicKey = $settings['stripe_public_key'] ?? '';
        self::$secretKey = $settings['stripe_secret_key'] ?? '';
        
        // Se tiver Stripe PHP SDK instalado
        if (class_exists('\Stripe\Stripe')) {
            \Stripe\Stripe::setApiKey(self::$secretKey);
            self::$stripe = true;
        }
    }
    
    /**
     * Pega chave pública
     */
    public static function getPublicKey() {
        self::init();
        return self::$publicKey;
    }
    
    /**
     * Cria customer no Stripe
     */
    public static function createCustomer($email, $name = null, $metadata = []) {
        self::init();
        
        if (!class_exists('\Stripe\Customer')) {
            return self::mockCustomer($email);
        }
        
        try {
            $customer = \Stripe\Customer::create([
                'email' => $email,
                'name' => $name,
                'metadata' => $metadata
            ]);
            
            return [
                'success' => true,
                'customer_id' => $customer->id,
                'customer' => $customer
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Cria sessão de checkout
     */
    public static function createCheckoutSession($customerId, $priceId, $successUrl, $cancelUrl, $metadata = []) {
        self::init();
        
        if (!class_exists('\Stripe\Checkout\Session')) {
            return self::mockCheckoutSession();
        }
        
        try {
            $session = \Stripe\Checkout\Session::create([
                'customer' => $customerId,
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price' => $priceId,
                    'quantity' => 1,
                ]],
                'mode' => 'subscription',
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata,
                'allow_promotion_codes' => true,
            ]);
            
            return [
                'success' => true,
                'session_id' => $session->id,
                'url' => $session->url
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Cria portal do cliente
     */
    public static function createCustomerPortal($customerId, $returnUrl) {
        self::init();
        
        if (!class_exists('\Stripe\BillingPortal\Session')) {
            return ['success' => false, 'error' => 'Stripe não configurado'];
        }
        
        try {
            $session = \Stripe\BillingPortal\Session::create([
                'customer' => $customerId,
                'return_url' => $returnUrl,
            ]);
            
            return [
                'success' => true,
                'url' => $session->url
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Cancela assinatura
     */
    public static function cancelSubscription($subscriptionId, $immediately = false) {
        self::init();
        
        if (!class_exists('\Stripe\Subscription')) {
            return ['success' => true]; // Mock
        }
        
        try {
            if ($immediately) {
                $subscription = \Stripe\Subscription::retrieve($subscriptionId);
                $subscription->cancel();
            } else {
                \Stripe\Subscription::update($subscriptionId, [
                    'cancel_at_period_end' => true
                ]);
            }
            
            return ['success' => true];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Processa webhook do Stripe
     */
    public static function handleWebhook() {
        self::init();
        
        $payload = @file_get_contents('php://input');
        $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        
        $db = getDB();
        $stmt = $db->query("SELECT config_value FROM settings WHERE config_key = 'stripe_webhook_secret'");
        $webhookSecret = $stmt->fetchColumn();
        
        if (!class_exists('\Stripe\Webhook')) {
            // Mock para desenvolvimento
            $event = json_decode($payload, true);
        } else {
            try {
                $event = \Stripe\Webhook::constructEvent(
                    $payload, $sigHeader, $webhookSecret
                );
            } catch (Exception $e) {
                http_response_code(400);
                die('Webhook error: ' . $e->getMessage());
            }
        }
        
        // Processa evento
        switch ($event['type']) {
            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                self::handleSubscriptionUpdate($event['data']['object']);
                break;
                
            case 'customer.subscription.deleted':
                self::handleSubscriptionDeleted($event['data']['object']);
                break;
                
            case 'invoice.paid':
                self::handleInvoicePaid($event['data']['object']);
                break;
                
            case 'invoice.payment_failed':
                self::handleInvoiceFailed($event['data']['object']);
                break;
        }
        
        http_response_code(200);
        echo json_encode(['received' => true]);
    }
    
    /**
     * Atualiza assinatura no banco
     */
    private static function handleSubscriptionUpdate($subscription) {
        $db = getDB();
        
        $customerId = $subscription['customer'];
        
        // Pega user_id pelo customer_id
        $stmt = $db->prepare("SELECT id FROM users WHERE stripe_customer_id = ?");
        $stmt->execute([$customerId]);
        $userId = $stmt->fetchColumn();
        
        if (!$userId) return;
        
        // Atualiza assinatura
        $stmt = $db->prepare("
            UPDATE subscriptions SET
                stripe_status = ?,
                status = ?,
                current_period_start = FROM_UNIXTIME(?),
                current_period_end = FROM_UNIXTIME(?),
                trial_ends_at = ?,
                canceled_at = ?,
                updated_at = NOW()
            WHERE stripe_subscription_id = ?
        ");
        
        $status = self::mapStripeStatus($subscription['status']);
        $trialEnd = $subscription['trial_end'] ? date('Y-m-d H:i:s', $subscription['trial_end']) : null;
        $canceledAt = $subscription['canceled_at'] ? date('Y-m-d H:i:s', $subscription['canceled_at']) : null;
        
        $stmt->execute([
            $subscription['status'],
            $status,
            $subscription['current_period_start'],
            $subscription['current_period_end'],
            $trialEnd,
            $canceledAt,
            $subscription['id']
        ]);
    }
    
    /**
     * Marca assinatura como cancelada
     */
    private static function handleSubscriptionDeleted($subscription) {
        $db = getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions SET
                status = 'canceled',
                stripe_status = 'canceled',
                ends_at = NOW(),
                updated_at = NOW()
            WHERE stripe_subscription_id = ?
        ");
        
        $stmt->execute([$subscription['id']]);
    }
    
    /**
     * Registra fatura paga
     */
    private static function handleInvoicePaid($invoice) {
        $db = getDB();
        
        $customerId = $invoice['customer'];
        
        // Pega user_id
        $stmt = $db->prepare("SELECT id FROM users WHERE stripe_customer_id = ?");
        $stmt->execute([$customerId]);
        $userId = $stmt->fetchColumn();
        
        if (!$userId) return;
        
        // Pega subscription_id
        $stmt = $db->prepare("
            SELECT id FROM subscriptions 
            WHERE stripe_subscription_id = ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$invoice['subscription']]);
        $subscriptionId = $stmt->fetchColumn();
        
        // Registra fatura
        $stmt = $db->prepare("
            INSERT INTO invoices (
                user_id, subscription_id,
                stripe_invoice_id, stripe_payment_intent_id,
                invoice_number, amount, total, currency,
                status, invoice_date, paid_at,
                invoice_pdf_url, hosted_invoice_url
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                paid_at = VALUES(paid_at)
        ");
        
        $stmt->execute([
            $userId,
            $subscriptionId,
            $invoice['id'],
            $invoice['payment_intent'],
            $invoice['number'],
            $invoice['amount_paid'] / 100,
            $invoice['total'] / 100,
            strtoupper($invoice['currency']),
            'paid',
            date('Y-m-d H:i:s', $invoice['created']),
            date('Y-m-d H:i:s', $invoice['status_transitions']['paid_at']),
            $invoice['invoice_pdf'],
            $invoice['hosted_invoice_url']
        ]);
    }
    
    /**
     * Trata falha de pagamento
     */
    private static function handleInvoiceFailed($invoice) {
        $db = getDB();
        
        // Atualiza status da assinatura
        $stmt = $db->prepare("
            UPDATE subscriptions SET
                status = 'past_due',
                updated_at = NOW()
            WHERE stripe_subscription_id = ?
        ");
        
        $stmt->execute([$invoice['subscription']]);
        
        // TODO: Enviar email notificando falha
    }
    
    /**
     * Mapeia status do Stripe para nosso sistema
     */
    private static function mapStripeStatus($stripeStatus) {
        $map = [
            'trialing' => 'trialing',
            'active' => 'active',
            'past_due' => 'past_due',
            'canceled' => 'canceled',
            'unpaid' => 'unpaid',
            'incomplete' => 'incomplete',
            'incomplete_expired' => 'incomplete_expired'
        ];
        
        return $map[$stripeStatus] ?? 'active';
    }
    
    /**
     * Mock customer (desenvolvimento sem Stripe)
     */
    private static function mockCustomer($email) {
        return [
            'success' => true,
            'customer_id' => 'cus_mock_' . uniqid(),
            'customer' => (object)[
                'id' => 'cus_mock_' . uniqid(),
                'email' => $email
            ]
        ];
    }
    
    /**
     * Mock checkout session (desenvolvimento sem Stripe)
     */
    private static function mockCheckoutSession() {
        return [
            'success' => true,
            'session_id' => 'cs_mock_' . uniqid(),
            'url' => '/admin/?checkout=success'
        ];
    }
}
