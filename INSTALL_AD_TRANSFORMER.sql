-- ══════════════════════════════════════════════════════════════
-- AD TRANSFORMER PRO - INSTALAÇÃO DO BANCO DE DADOS
-- ══════════════════════════════════════════════════════════════
-- INSTRUÇÕES:
-- 1. Abra seu phpMyAdmin na Hostinger
-- 2. Selecione o banco "u830520350_cloackers"
-- 3. Clique em "SQL"
-- 4. Cole todo este arquivo e clique em "Executar"
-- ══════════════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── TABELA: Criativos (Isca + Real) ──────────────────────────
CREATE TABLE IF NOT EXISTS `ad_creatives` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL COMMENT 'Nome da campanha criativa',
  `type` ENUM('video','image','html5') NOT NULL DEFAULT 'image',
  
  -- Arquivos ISCA (para biblioteca do Facebook)
  `fake_file` VARCHAR(500) DEFAULT NULL COMMENT 'Caminho do arquivo isca',
  `fake_thumbnail` VARCHAR(500) DEFAULT NULL COMMENT 'Thumbnail da isca',
  
  -- Arquivos REAIS (para usuários verdadeiros)
  `real_file` VARCHAR(500) DEFAULT NULL COMMENT 'Caminho do arquivo real',
  `real_thumbnail` VARCHAR(500) DEFAULT NULL COMMENT 'Thumbnail real',
  
  -- Texto do anúncio
  `ad_text_original` TEXT DEFAULT NULL COMMENT 'Texto original',
  `ad_text_obfuscated` TEXT DEFAULT NULL COMMENT 'Texto camuflado',
  
  -- Configurações de proteção
  `protect_library` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Proteger na biblioteca',
  `detect_cloners` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Detectar clonadores',
  `modify_hash` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Modificar hash arquivo',
  `inject_pixels` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Injetar pixels invisíveis',
  
  -- HTML5 Creative gerado
  `html5_package` VARCHAR(500) DEFAULT NULL COMMENT 'Caminho do ZIP gerado',
  `cdn_url` VARCHAR(500) DEFAULT NULL COMMENT 'URL do CDN para arquivos reais',
  
  -- Estatísticas
  `views_total` INT UNSIGNED NOT NULL DEFAULT 0,
  `views_library` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Visualizações da biblioteca',
  `views_real` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Visualizações de usuários reais',
  `downloads` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Downloads do criativo',
  
  -- Controle
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type` (`type`),
  KEY `idx_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABELA: Logs de visualização de criativos ────────────────
CREATE TABLE IF NOT EXISTS `ad_creative_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `creative_id` INT UNSIGNED NOT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `referer` VARCHAR(500) DEFAULT NULL,
  `view_type` ENUM('library','real','cloner','unknown') NOT NULL DEFAULT 'unknown',
  `is_bot` TINYINT(1) NOT NULL DEFAULT 0,
  `fingerprint` VARCHAR(100) DEFAULT NULL COMMENT 'Fingerprint único do visualizador',
  `country_code` VARCHAR(5) DEFAULT NULL,
  `accessed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_creative_id` (`creative_id`),
  KEY `idx_view_type` (`view_type`),
  KEY `idx_accessed_at` (`accessed_at`),
  KEY `idx_fingerprint` (`fingerprint`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABELA: Templates de texto obfuscado ─────────────────────
CREATE TABLE IF NOT EXISTS `text_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `original_text` TEXT NOT NULL,
  `obfuscated_text` TEXT NOT NULL,
  `obfuscation_method` VARCHAR(50) DEFAULT 'unicode_mixed' COMMENT 'Método usado',
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABELA: Configurações do AD Transformer ──────────────────
INSERT IGNORE INTO `settings` (`config_key`, `config_value`) VALUES
('ad_transformer_enabled', '1'),
('ad_transformer_cdn_url', 'https://cdn.seudominio.com'),
('ad_transformer_max_file_size', '100'),
('ad_transformer_allow_video', '1'),
('ad_transformer_allow_image', '1'),
('ad_transformer_allow_html5', '1');

-- ── Índices adicionais para performance ───────────────────────
ALTER TABLE `ad_creative_logs` ADD INDEX `idx_creative_date` (`creative_id`, `accessed_at`);
ALTER TABLE `ad_creative_logs` ADD INDEX `idx_ip` (`ip`);

SET FOREIGN_KEY_CHECKS = 1;

-- ══════════════════════════════════════════════════════════════
-- ✅ INSTALAÇÃO CONCLUÍDA!
-- ══════════════════════════════════════════════════════════════
-- Próximo passo: Fazer upload dos arquivos PHP
-- ══════════════════════════════════════════════════════════════
