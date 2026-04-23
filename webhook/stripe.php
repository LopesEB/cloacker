<?php
/**
 * STRIPE WEBHOOK - Endpoint para webhooks do Stripe
 * Configure no Stripe Dashboard: https://dashboard.stripe.com/webhooks
 * URL: https://upproclk.online/webhook/stripe.php
 * 
 * Eventos importantes:
 * - customer.subscription.created
 * - customer.subscription.updated
 * - customer.subscription.deleted
 * - invoice.paid
 * - invoice.payment_failed
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/stripe_helper.php';

// Log webhook para debug
$logFile = __DIR__ . '/stripe_webhook.log';
$payload = @file_get_contents('php://input');
$logData = [
    'timestamp' => date('Y-m-d H:i:s'),
    'headers' => getallheaders(),
    'payload' => $payload
];
file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);

// Processa webhook
StripeHelper::handleWebhook();
