/**
 * DETECTION.JS - Sistema de Detecção de Contexto
 * Detecta se visualizador é:
 * - Biblioteca de Anúncios do Facebook
 * - Bot/Crawler
 * - Clonador de anúncios
 * - Usuário real
 */

(function() {
    'use strict';
    
    const AdDetector = {
        
        /**
         * Detecta se está na Biblioteca de Anúncios
         */
        isAdLibrary: function() {
            const referer = document.referrer.toLowerCase();
            const url = window.location.href.toLowerCase();
            const ua = navigator.userAgent.toLowerCase();
            
            // Verifica referrer
            const libraryPatterns = [
                'facebook.com/ads/library',
                'facebook.com/adsmanager',
                'facebook.com/ads/manager',
                'fb.com/ads',
                'adsarchive',
                'facebook.com/ad_library',
                'transparency.fb.com',
            ];
            
            for (let pattern of libraryPatterns) {
                if (referer.includes(pattern) || url.includes(pattern)) {
                    return true;
                }
            }
            
            // Verifica user agent
            const botPatterns = [
                'facebookexternalhit',
                'facebot',
                'facebookbot',
                'ia_archiver',
            ];
            
            for (let pattern of botPatterns) {
                if (ua.includes(pattern)) {
                    return true;
                }
            }
            
            return false;
        },
        
        /**
         * Detecta se é um bot genérico
         */
        isBot: function() {
            const ua = navigator.userAgent.toLowerCase();
            
            const botPatterns = [
                'bot', 'crawl', 'spider', 'slurp',
                'mediapartners', 'adsbot', 'googlebot',
                'bingbot', 'yandex', 'baidu',
                'headless', 'phantom', 'selenium',
                'puppeteer', 'chromium',
            ];
            
            for (let pattern of botPatterns) {
                if (ua.includes(pattern)) {
                    return true;
                }
            }
            
            // Testes adicionais de bot
            return (
                navigator.webdriver === true ||
                !navigator.languages ||
                navigator.languages.length === 0 ||
                !window.chrome && !window.safari && !window.opr
            );
        },
        
        /**
         * Detecta navegadores headless (Puppeteer, Selenium)
         */
        isHeadless: function() {
            // WebDriver
            if (navigator.webdriver) return true;
            
            // Chrome headless
            if (window.chrome && !window.chrome.runtime) return true;
            
            // Plugins vazios
            if (navigator.plugins.length === 0) return true;
            
            // User agent suspeito
            if (/HeadlessChrome|PhantomJS|Puppeteer/i.test(navigator.userAgent)) {
                return true;
            }
            
            // Testa se tem dimensões de tela
            if (screen.width === 0 || screen.height === 0) return true;
            
            return false;
        },
        
        /**
         * Detecta DevTools aberto (possível clonador)
         */
        isDevToolsOpen: function() {
            const threshold = 160;
            const widthThreshold = window.outerWidth - window.innerWidth > threshold;
            const heightThreshold = window.outerHeight - window.innerHeight > threshold;
            
            return widthThreshold || heightThreshold;
        },
        
        /**
         * Gera fingerprint único do visitante
         */
        generateFingerprint: function() {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            ctx.textBaseline = 'top';
            ctx.font = '14px Arial';
            ctx.fillText('fingerprint', 2, 2);
            
            const canvasData = canvas.toDataURL();
            
            const data = {
                userAgent: navigator.userAgent,
                language: navigator.language,
                languages: navigator.languages ? navigator.languages.join(',') : '',
                platform: navigator.platform,
                screen: `${screen.width}x${screen.height}x${screen.colorDepth}`,
                timezone: new Date().getTimezoneOffset(),
                canvas: canvasData,
                plugins: Array.from(navigator.plugins).map(p => p.name).join(','),
            };
            
            return this.hashString(JSON.stringify(data));
        },
        
        /**
         * Hash simples de string
         */
        hashString: function(str) {
            let hash = 0;
            for (let i = 0; i < str.length; i++) {
                const char = str.charCodeAt(i);
                hash = ((hash << 5) - hash) + char;
                hash = hash & hash;
            }
            return Math.abs(hash).toString(36);
        },
        
        /**
         * Detecta se é usuário real (passou em todos os testes)
         */
        isRealUser: function() {
            return !this.isAdLibrary() && 
                   !this.isBot() && 
                   !this.isHeadless() &&
                   window.innerWidth > 0;
        },
        
        /**
         * Log para tracking
         */
        logView: function(viewType, creativeId) {
            const data = {
                creative_id: creativeId,
                view_type: viewType,
                fingerprint: this.generateFingerprint(),
                user_agent: navigator.userAgent,
                referer: document.referrer,
                screen: `${screen.width}x${screen.height}`,
                timestamp: Date.now(),
            };
            
            // Envia via beacon (não bloqueia navegação)
            if (navigator.sendBeacon) {
                const formData = new FormData();
                for (let key in data) {
                    formData.append(key, data[key]);
                }
                navigator.sendBeacon('/admin/track_creative_view.php', formData);
            } else {
                // Fallback: AJAX
                fetch('/admin/track_creative_view.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data),
                    keepalive: true,
                });
            }
        },
        
        /**
         * Inicializa detecção e retorna tipo de visualizador
         */
        detect: function() {
            if (this.isAdLibrary()) return 'library';
            if (this.isBot()) return 'bot';
            if (this.isHeadless()) return 'headless';
            if (this.isDevToolsOpen()) return 'cloner';
            return 'real';
        }
    };
    
    // Exporta globalmente
    window.AdDetector = AdDetector;
    
})();
