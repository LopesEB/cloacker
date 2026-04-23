<?php
/**
 * SUBSCRIPTION HELPER - Gerenciamento de Assinaturas e Limites
 */

class SubscriptionHelper {
    
    private static $db = null;
    
    private static function getDB() {
        if (self::$db === null) {
            self::$db = getDB();
        }
        return self::$db;
    }
    
    /**
     * Pega assinatura ativa do usuário
     */
    public static function getActiveSubscription($userId) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            SELECT s.*, p.* 
            FROM subscriptions s
            INNER JOIN plans p ON s.plan_id = p.id
            WHERE s.user_id = ? 
            AND s.status IN ('active', 'trialing')
            AND (s.ends_at IS NULL OR s.ends_at > NOW())
            ORDER BY s.id DESC
            LIMIT 1
        ");
        
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    /**
     * Verifica se usuário tem assinatura ativa
     */
    public static function hasActiveSubscription($userId) {
        $sub = self::getActiveSubscription($userId);
        return !empty($sub);
    }
    
    /**
     * Verifica se está em trial
     */
    public static function isOnTrial($userId) {
        $sub = self::getActiveSubscription($userId);
        return $sub && $sub['status'] === 'trialing';
    }
    
    /**
     * Dias restantes do trial
     */
    public static function trialDaysLeft($userId) {
        $sub = self::getActiveSubscription($userId);
        
        if (!$sub || $sub['status'] !== 'trialing' || !$sub['trial_ends_at']) {
            return 0;
        }
        
        $now = new DateTime();
        $trialEnd = new DateTime($sub['trial_ends_at']);
        $diff = $now->diff($trialEnd);
        
        return max(0, $diff->days);
    }
    
    /**
     * Verifica se pode criar mais campanhas
     */
    public static function canCreateCampaign($userId) {
        $sub = self::getActiveSubscription($userId);
        
        if (!$sub) {
            return ['allowed' => false, 'reason' => 'Assinatura inativa'];
        }
        
        $current = (int)$sub['current_campaigns'];
        $max = (int)$sub['max_campaigns'];
        
        if ($current >= $max) {
            return [
                'allowed' => false, 
                'reason' => "Limite atingido: {$current}/{$max} campanhas",
                'current' => $current,
                'max' => $max
            ];
        }
        
        return [
            'allowed' => true,
            'current' => $current,
            'max' => $max,
            'remaining' => $max - $current
        ];
    }
    
    /**
     * Verifica se pode criar mais links
     */
    public static function canCreateLink($userId) {
        $sub = self::getActiveSubscription($userId);
        
        if (!$sub) {
            return ['allowed' => false, 'reason' => 'Assinatura inativa'];
        }
        
        $current = (int)$sub['current_links'];
        $max = (int)$sub['max_links'];
        
        if ($current >= $max) {
            return [
                'allowed' => false, 
                'reason' => "Limite atingido: {$current}/{$max} links",
                'current' => $current,
                'max' => $max
            ];
        }
        
        return [
            'allowed' => true,
            'current' => $current,
            'max' => $max,
            'remaining' => $max - $current
        ];
    }
    
    /**
     * Verifica se pode registrar mais cliques
     */
    public static function canRegisterClick($userId) {
        $sub = self::getActiveSubscription($userId);
        
        if (!$sub) {
            return ['allowed' => false, 'reason' => 'Assinatura inativa'];
        }
        
        $current = (int)$sub['current_clicks'];
        $max = (int)$sub['max_clicks_month'];
        
        if ($current >= $max) {
            return [
                'allowed' => false, 
                'reason' => "Limite mensal atingido: {$current}/{$max} cliques",
                'current' => $current,
                'max' => $max
            ];
        }
        
        return [
            'allowed' => true,
            'current' => $current,
            'max' => $max,
            'remaining' => $max - $current
        ];
    }
    
    /**
     * Incrementa contador de campanhas
     */
    public static function incrementCampaigns($userId) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET current_campaigns = current_campaigns + 1
            WHERE user_id = ? 
            AND status IN ('active', 'trialing')
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Decrementa contador de campanhas
     */
    public static function decrementCampaigns($userId) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET current_campaigns = GREATEST(0, current_campaigns - 1)
            WHERE user_id = ? 
            AND status IN ('active', 'trialing')
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Incrementa contador de links
     */
    public static function incrementLinks($userId) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET current_links = current_links + 1
            WHERE user_id = ? 
            AND status IN ('active', 'trialing')
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Decrementa contador de links
     */
    public static function decrementLinks($userId) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET current_links = GREATEST(0, current_links - 1)
            WHERE user_id = ? 
            AND status IN ('active', 'trialing')
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Incrementa contador de cliques
     */
    public static function incrementClicks($userId, $count = 1) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET current_clicks = current_clicks + ?
            WHERE user_id = ? 
            AND status IN ('active', 'trialing')
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$count, $userId]);
    }
    
    /**
     * Reseta contadores mensais (cron job)
     */
    public static function resetMonthlyCounters() {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET current_clicks = 0,
                clicks_reset_at = NOW()
            WHERE (clicks_reset_at IS NULL OR clicks_reset_at < DATE_SUB(NOW(), INTERVAL 1 MONTH))
            AND status IN ('active', 'trialing')
        ");
        
        return $stmt->execute();
    }
    
    /**
     * Pega estatísticas de uso
     */
    public static function getUsageStats($userId) {
        $sub = self::getActiveSubscription($userId);
        
        if (!$sub) {
            return null;
        }
        
        return [
            'campaigns' => [
                'current' => (int)$sub['current_campaigns'],
                'max' => (int)$sub['max_campaigns'],
                'percentage' => $sub['max_campaigns'] > 0 
                    ? round(($sub['current_campaigns'] / $sub['max_campaigns']) * 100, 1) 
                    : 0
            ],
            'links' => [
                'current' => (int)$sub['current_links'],
                'max' => (int)$sub['max_links'],
                'percentage' => $sub['max_links'] > 0 
                    ? round(($sub['current_links'] / $sub['max_links']) * 100, 1) 
                    : 0
            ],
            'clicks' => [
                'current' => (int)$sub['current_clicks'],
                'max' => (int)$sub['max_clicks_month'],
                'percentage' => $sub['max_clicks_month'] > 0 
                    ? round(($sub['current_clicks'] / $sub['max_clicks_month']) * 100, 1) 
                    : 0
            ],
            'plan_name' => $sub['name'],
            'status' => $sub['status'],
            'billing_cycle' => $sub['billing_cycle'],
            'next_billing_date' => $sub['current_period_end']
        ];
    }
    
    /**
     * Verifica se assinatura está próxima de vencer
     */
    public static function isDueForRenewal($userId, $daysThreshold = 7) {
        $sub = self::getActiveSubscription($userId);
        
        if (!$sub || !$sub['current_period_end']) {
            return false;
        }
        
        $now = new DateTime();
        $end = new DateTime($sub['current_period_end']);
        $diff = $now->diff($end);
        
        return $diff->days <= $daysThreshold && $diff->invert === 0;
    }
    
    /**
     * Cancela assinatura
     */
    public static function cancelSubscription($userId, $immediately = false) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET status = 'canceled',
                canceled_at = NOW(),
                ends_at = " . ($immediately ? 'NOW()' : 'current_period_end') . "
            WHERE user_id = ? 
            AND status IN ('active', 'trialing')
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Reativa assinatura
     */
    public static function resumeSubscription($userId) {
        $db = self::getDB();
        
        $stmt = $db->prepare("
            UPDATE subscriptions 
            SET status = 'active',
                canceled_at = NULL,
                ends_at = NULL
            WHERE user_id = ? 
            AND status = 'canceled'
            ORDER BY id DESC
            LIMIT 1
        ");
        
        return $stmt->execute([$userId]);
    }
    
    /**
     * Cria nova assinatura
     */
    public static function createSubscription($userId, $planId, $stripeData = []) {
        $db = self::getDB();
        
        // Pega dados do plano
        $stmt = $db->prepare("SELECT * FROM plans WHERE id = ?");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        
        if (!$plan) {
            return false;
        }
        
        $billingCycle = $stripeData['billing_cycle'] ?? 'monthly';
        $amount = $billingCycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly'];
        
        // Cria assinatura
        $stmt = $db->prepare("
            INSERT INTO subscriptions (
                user_id, plan_id, 
                stripe_subscription_id, stripe_customer_id, stripe_status,
                billing_cycle, amount, currency,
                current_period_start, current_period_end,
                trial_ends_at, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $userId,
            $planId,
            $stripeData['subscription_id'] ?? null,
            $stripeData['customer_id'] ?? null,
            $stripeData['status'] ?? 'active',
            $billingCycle,
            $amount,
            $plan['currency'],
            $stripeData['current_period_start'] ?? date('Y-m-d H:i:s'),
            $stripeData['current_period_end'] ?? date('Y-m-d H:i:s', strtotime('+1 month')),
            $stripeData['trial_end'] ?? null,
            $stripeData['status'] ?? 'active'
        ]);
    }
    
    /**
     * Pega todos os planos disponíveis
     */
    public static function getAllPlans($activeOnly = true) {
        $db = self::getDB();
        
        $sql = "SELECT * FROM plans";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order ASC, price_monthly ASC";
        
        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Pega plano por slug
     */
    public static function getPlanBySlug($slug) {
        $db = self::getDB();
        
        $stmt = $db->prepare("SELECT * FROM plans WHERE slug = ? AND is_active = 1");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }
}
