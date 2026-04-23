-- ═══════════════════════════════════════════════════════════════
-- UPCLOACKER SAAS - NOVAS TABELAS
-- Execute este SQL para adicionar funcionalidades SaaS
-- ═══════════════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ══════════════════════════════════════════════════════════════
-- TABELA: PLANOS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(50) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price_monthly` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `price_yearly` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'BRL',
  
  -- Limites do plano
  `max_campaigns` INT NOT NULL DEFAULT 10,
  `max_links` INT NOT NULL DEFAULT 50,
  `max_clicks_month` INT NOT NULL DEFAULT 10000,
  `max_users` INT NOT NULL DEFAULT 1,
  `logs_retention_days` INT NOT NULL DEFAULT 30,
  
  -- Features
  `features` JSON DEFAULT NULL,
  `has_api_access` TINYINT(1) NOT NULL DEFAULT 0,
  `has_white_label` TINYINT(1) NOT NULL DEFAULT 0,
  `has_priority_support` TINYINT(1) NOT NULL DEFAULT 0,
  `has_custom_domain` TINYINT(1) NOT NULL DEFAULT 0,
  
  -- Stripe
  `stripe_price_id_monthly` VARCHAR(100) DEFAULT NULL,
  `stripe_price_id_yearly` VARCHAR(100) DEFAULT NULL,
  `stripe_product_id` VARCHAR(100) DEFAULT NULL,
  
  -- Status
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`),
  KEY `idx_active` (`is_active`),
  KEY `idx_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- TABELA: ASSINATURAS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  
  -- Stripe
  `stripe_subscription_id` VARCHAR(100) DEFAULT NULL,
  `stripe_customer_id` VARCHAR(100) DEFAULT NULL,
  `stripe_status` VARCHAR(50) DEFAULT NULL,
  
  -- Datas
  `trial_ends_at` TIMESTAMP NULL DEFAULT NULL,
  `current_period_start` TIMESTAMP NULL DEFAULT NULL,
  `current_period_end` TIMESTAMP NULL DEFAULT NULL,
  `canceled_at` TIMESTAMP NULL DEFAULT NULL,
  `ends_at` TIMESTAMP NULL DEFAULT NULL,
  
  -- Billing
  `billing_cycle` ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'BRL',
  
  -- Status
  `status` ENUM('trialing','active','past_due','canceled','incomplete','incomplete_expired','unpaid') NOT NULL DEFAULT 'active',
  
  -- Contadores (resetam mensalmente)
  `current_campaigns` INT NOT NULL DEFAULT 0,
  `current_links` INT NOT NULL DEFAULT 0,
  `current_clicks` INT NOT NULL DEFAULT 0,
  `clicks_reset_at` TIMESTAMP NULL DEFAULT NULL,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_stripe_subscription_id` (`stripe_subscription_id`),
  KEY `idx_stripe_customer_id` (`stripe_customer_id`),
  KEY `idx_status` (`status`),
  KEY `idx_ends_at` (`ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- TABELA: INVOICES (Faturas)
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `subscription_id` INT UNSIGNED DEFAULT NULL,
  
  -- Stripe
  `stripe_invoice_id` VARCHAR(100) DEFAULT NULL,
  `stripe_payment_intent_id` VARCHAR(100) DEFAULT NULL,
  
  -- Dados da fatura
  `invoice_number` VARCHAR(50) DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(3) NOT NULL DEFAULT 'BRL',
  
  -- Status
  `status` ENUM('draft','open','paid','void','uncollectible') NOT NULL DEFAULT 'open',
  
  -- Datas
  `invoice_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `due_date` TIMESTAMP NULL DEFAULT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  
  -- URLs
  `invoice_pdf_url` VARCHAR(500) DEFAULT NULL,
  `hosted_invoice_url` VARCHAR(500) DEFAULT NULL,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_subscription_id` (`subscription_id`),
  KEY `idx_stripe_invoice_id` (`stripe_invoice_id`),
  KEY `idx_status` (`status`),
  KEY `idx_invoice_date` (`invoice_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- TABELA: API KEYS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `api_keys` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `key` VARCHAR(64) NOT NULL,
  `secret` VARCHAR(128) NOT NULL,
  
  -- Permissões
  `scopes` JSON DEFAULT NULL,
  
  -- Rate limiting
  `requests_per_minute` INT NOT NULL DEFAULT 60,
  `requests_per_day` INT NOT NULL DEFAULT 1000,
  
  -- Status
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_used_at` TIMESTAMP NULL DEFAULT NULL,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`key`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- TABELA: NOTIFICAÇÕES
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  
  -- Conteúdo
  `type` VARCHAR(50) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `action_url` VARCHAR(500) DEFAULT NULL,
  
  -- Metadata
  `data` JSON DEFAULT NULL,
  
  -- Status
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- TABELA: TICKETS DE SUPORTE
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `ticket_number` VARCHAR(20) NOT NULL,
  
  -- Dados
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `category` VARCHAR(50) DEFAULT NULL,
  `priority` ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  
  -- Status
  `status` ENUM('open','in_progress','waiting_customer','resolved','closed') NOT NULL DEFAULT 'open',
  
  -- Datas
  `closed_at` TIMESTAMP NULL DEFAULT NULL,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ticket_number` (`ticket_number`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_priority` (`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- TABELA: RESPOSTAS DE TICKETS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS `support_ticket_replies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  
  `message` TEXT NOT NULL,
  
  -- Anexos
  `attachments` JSON DEFAULT NULL,
  
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_ticket_id` (`ticket_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_admin_id` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════
-- ALTERAÇÕES NAS TABELAS EXISTENTES
-- ══════════════════════════════════════════════════════════════

-- Adiciona campos em users
ALTER TABLE `users` 
ADD COLUMN `stripe_customer_id` VARCHAR(100) DEFAULT NULL AFTER `role`,
ADD COLUMN `trial_ends_at` TIMESTAMP NULL DEFAULT NULL AFTER `stripe_customer_id`,
ADD COLUMN `company_name` VARCHAR(255) DEFAULT NULL AFTER `name`,
ADD COLUMN `phone` VARCHAR(50) DEFAULT NULL AFTER `company_name`,
ADD COLUMN `avatar` VARCHAR(500) DEFAULT NULL AFTER `phone`,
ADD COLUMN `timezone` VARCHAR(50) DEFAULT 'America/Sao_Paulo' AFTER `avatar`,
ADD COLUMN `language` VARCHAR(5) DEFAULT 'pt' AFTER `timezone`,
ADD COLUMN `email_verified_at` TIMESTAMP NULL DEFAULT NULL AFTER `language`,
ADD COLUMN `last_login_at` TIMESTAMP NULL DEFAULT NULL AFTER `email_verified_at`,
ADD KEY `idx_stripe_customer_id` (`stripe_customer_id`);

-- ══════════════════════════════════════════════════════════════
-- PLANOS PADRÃO
-- ══════════════════════════════════════════════════════════════

INSERT INTO `plans` (
  `name`, `slug`, `description`, 
  `price_monthly`, `price_yearly`, 
  `max_campaigns`, `max_links`, `max_clicks_month`, 
  `logs_retention_days`, `sort_order`, `is_featured`
) VALUES
-- STARTER
(
  'Starter', 
  'starter', 
  'Perfeito para começar com cloaking profissional',
  97.00, 
  970.00,
  10,
  50,
  10000,
  30,
  1,
  0
),

-- PROFESSIONAL
(
  'Professional', 
  'professional', 
  'Para profissionais que precisam de mais recursos',
  197.00,
  1970.00,
  50,
  500,
  100000,
  90,
  2,
  1
),

-- ENTERPRISE
(
  'Enterprise', 
  'enterprise', 
  'Solução completa sem limites',
  497.00,
  4970.00,
  999999,
  999999,
  999999999,
  365,
  3,
  0
);

-- Atualiza features dos planos
UPDATE `plans` SET `features` = JSON_ARRAY(
  'Detecção avançada de bots',
  'Fingerprinting (WebGL, Canvas)',
  'White/Black pages',
  'Filtros de país e device',
  'Suporte via email'
) WHERE `slug` = 'starter';

UPDATE `plans` SET `features` = JSON_ARRAY(
  'Tudo do Starter',
  'API de integração',
  'Webhooks personalizados',
  'Logs avançados',
  'Suporte prioritário',
  'Relatórios detalhados'
), `has_api_access` = 1, `has_priority_support` = 1 
WHERE `slug` = 'professional';

UPDATE `plans` SET `features` = JSON_ARRAY(
  'Tudo do Professional',
  'White-label completo',
  'Domínio customizado',
  'Suporte 24/7',
  'Gerente de conta dedicado',
  'SLA garantido'
), `has_api_access` = 1, `has_white_label` = 1, 
   `has_priority_support` = 1, `has_custom_domain` = 1 
WHERE `slug` = 'enterprise';

-- ══════════════════════════════════════════════════════════════
-- CONFIGURAÇÕES SAAS
-- ══════════════════════════════════════════════════════════════

INSERT INTO `settings` (`config_key`, `config_value`) VALUES
('saas_mode', '1'),
('stripe_public_key', ''),
('stripe_secret_key', ''),
('stripe_webhook_secret', ''),
('trial_days', '7'),
('default_plan_id', '1'),
('allow_registration', '1'),
('require_email_verification', '0'),
('support_email', 'suporte@upproclk.online'),
('company_name', 'UpCloacker Pro'),
('company_address', ''),
('tax_rate', '0'),
('currency_symbol', 'R$')
ON DUPLICATE KEY UPDATE `config_value` = VALUES(`config_value`);

SET FOREIGN_KEY_CHECKS = 1;

-- ═══════════════════════════════════════════════════════════════
-- ✅ INSTALAÇÃO CONCLUÍDA!
-- ═══════════════════════════════════════════════════════════════
-- Próximos passos:
-- 1. Configurar chaves Stripe em admin/settings.php
-- 2. Criar produtos no Stripe
-- 3. Adicionar Stripe Price IDs nos planos
-- ═══════════════════════════════════════════════════════════════
