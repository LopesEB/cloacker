/**
 * TÁTICA 4: Fingerprinting Avançado
 * WebGL, Canvas, Mouse Movement, Touch Events
 */

(function() {
    'use strict';
    
    // Configuração
    const CONFIG = {
        MIN_SCORE: 50,           // Score mínimo para validar
        MOUSE_MOVEMENTS: 10,     // Movimentos mínimos
        DWELL_TIME: 2000,        // 2 segundos na página
        LOG_ENDPOINT: '/track_validation.php'
    };
    
    let validationScore = 0;
    let isValidated = false;
    let mouseMovements = 0;
    let lastX = 0, lastY = 0;
    
    // ═══════════════════════════════════════════════════════════════
    // 1. WEBGL VALIDATION (Detecta GPU real)
    // ═══════════════════════════════════════════════════════════════
    
    function validateWebGL() {
        try {
            const canvas = document.createElement('canvas');
            const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            
            if (!gl || !(gl instanceof WebGLRenderingContext)) {
                console.warn('❌ WebGL not supported');
                return 0;
            }
            
            const debugInfo = gl.getExtension('WEBGL_debug_renderer_info');
            if (!debugInfo) {
                console.warn('⚠️ WebGL debug info not available');
                return 10;
            }
            
            const vendor = gl.getParameter(debugInfo.UNMASKED_VENDOR_WEBGL);
            const renderer = gl.getParameter(debugInfo.UNMASKED_RENDERER_WEBGL);
            
            // SwiftShader = emulação (bot)
            if (renderer && renderer.includes('SwiftShader')) {
                console.warn('❌ SwiftShader detected (emulation)');
                return 0;
            }
            
            // GPU real detectada
            if (vendor && renderer && 
                (vendor.includes('NVIDIA') || 
                 vendor.includes('AMD') || 
                 vendor.includes('Intel') ||
                 vendor.includes('Apple'))) {
                console.log('✅ Real GPU detected:', vendor, renderer);
                return 30;
            }
            
            console.log('⚠️ Unknown GPU:', vendor, renderer);
            return 15;
            
        } catch (e) {
            console.error('❌ WebGL validation error:', e);
            return 0;
        }
    }
    
    // ═══════════════════════════════════════════════════════════════
    // 2. CANVAS FINGERPRINTING
    // ═══════════════════════════════════════════════════════════════
    
    function validateCanvas() {
        try {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            
            if (!ctx) {
                console.warn('❌ Canvas not supported');
                return 0;
            }
            
            // Desenha texto
            ctx.textBaseline = 'top';
            ctx.font = '14px Arial';
            ctx.fillStyle = '#f60';
            ctx.fillRect(0, 0, 100, 20);
            ctx.fillStyle = '#069';
            ctx.fillText('Fingerprint🔒', 2, 2);
            
            const dataURL = canvas.toDataURL();
            
            if (!dataURL || dataURL.length < 100) {
                console.warn('❌ Canvas fingerprint failed');
                return 0;
            }
            
            // Gera hash simples
            let hash = 0;
            for (let i = 0; i < dataURL.length; i++) {
                hash = ((hash << 5) - hash) + dataURL.charCodeAt(i);
                hash = hash & hash;
            }
            
            console.log('✅ Canvas fingerprint:', Math.abs(hash).toString(36));
            return 20;
            
        } catch (e) {
            console.error('❌ Canvas validation error:', e);
            return 0;
        }
    }
    
    // ═══════════════════════════════════════════════════════════════
    // 3. MOUSE MOVEMENT VALIDATION (Não-linear = humano)
    // ═══════════════════════════════════════════════════════════════
    
    function validateMouseMovement(e) {
        const deltaX = Math.abs(e.clientX - lastX);
        const deltaY = Math.abs(e.clientY - lastY);
        
        // Movimento não-linear (curvas) = humano
        if (deltaX > 0 && deltaY > 0 && deltaX !== deltaY) {
            mouseMovements++;
            
            if (mouseMovements === CONFIG.MOUSE_MOVEMENTS && validationScore < 100) {
                validationScore += 20;
                console.log('✅ Mouse movement validated:', mouseMovements);
            }
        }
        
        lastX = e.clientX;
        lastY = e.clientY;
    }
    
    // ═══════════════════════════════════════════════════════════════
    // 4. TOUCH EVENTS (Mobile)
    // ═══════════════════════════════════════════════════════════════
    
    let touchCount = 0;
    
    function validateTouch() {
        touchCount++;
        
        if (touchCount >= 2 && validationScore < 100) {
            validationScore += 15;
            console.log('✅ Touch events validated');
        }
    }
    
    // ═══════════════════════════════════════════════════════════════
    // 5. SCROLL VALIDATION
    // ═══════════════════════════════════════════════════════════════
    
    let scrollCount = 0;
    
    function validateScroll() {
        scrollCount++;
        
        if (scrollCount >= 3 && validationScore < 100) {
            validationScore += 10;
            console.log('✅ Scroll validated');
        }
    }
    
    // ═══════════════════════════════════════════════════════════════
    // 6. DWELL TIME (Tempo na página)
    // ═══════════════════════════════════════════════════════════════
    
    function validateDwellTime() {
        setTimeout(() => {
            if (validationScore < 100) {
                validationScore += 15;
                console.log('✅ Dwell time validated (2s)');
                checkValidation();
            }
        }, CONFIG.DWELL_TIME);
    }
    
    // ═══════════════════════════════════════════════════════════════
    // 7. BROWSER FEATURES
    // ═══════════════════════════════════════════════════════════════
    
    function validateBrowserFeatures() {
        let score = 0;
        
        // LocalStorage
        if (typeof(Storage) !== 'undefined') {
            score += 5;
        }
        
        // Cookies
        if (navigator.cookieEnabled) {
            score += 5;
        }
        
        // Plugins (exceto headless)
        if (navigator.plugins && navigator.plugins.length > 0) {
            score += 5;
        }
        
        // Languages
        if (navigator.languages && navigator.languages.length > 0) {
            score += 5;
        }
        
        // Screen
        if (screen.width > 0 && screen.height > 0) {
            score += 5;
        }
        
        console.log('✅ Browser features:', score + ' points');
        return score;
    }
    
    // ═══════════════════════════════════════════════════════════════
    // VALIDAÇÃO FINAL
    // ═══════════════════════════════════════════════════════════════
    
    function checkValidation() {
        if (validationScore >= CONFIG.MIN_SCORE && !isValidated) {
            isValidated = true;
            console.log('🎉 USER VALIDATED! Score:', validationScore);
            
            // Dispara evento customizado
            window.dispatchEvent(new CustomEvent('userValidated', {
                detail: { score: validationScore }
            }));
            
            // Log no servidor
            logValidation(true);
            
            // Mostra conteúdo protegido (se existir)
            showProtectedContent();
        }
    }
    
    function showProtectedContent() {
        const protectedElements = document.querySelectorAll('[data-protected]');
        protectedElements.forEach(el => {
            el.style.display = 'block';
            el.style.opacity = '0';
            setTimeout(() => {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '1';
            }, 100);
        });
    }
    
    function logValidation(isValid) {
        if (!CONFIG.LOG_ENDPOINT) return;
        
        const data = {
            validated: isValid,
            score: validationScore,
            webgl: validateWebGL() > 0,
            canvas: validateCanvas() > 0,
            mouse: mouseMovements,
            timestamp: Date.now()
        };
        
        // Envia via beacon (não bloqueia)
        if (navigator.sendBeacon) {
            navigator.sendBeacon(CONFIG.LOG_ENDPOINT, JSON.stringify(data));
        }
    }
    
    // ═══════════════════════════════════════════════════════════════
    // INICIALIZAÇÃO
    // ═══════════════════════════════════════════════════════════════
    
    function init() {
        console.log('🔍 Fingerprint validation started...');
        
        // Validações imediatas
        validationScore += validateWebGL();
        validationScore += validateCanvas();
        validationScore += validateBrowserFeatures();
        
        // Event listeners
        document.addEventListener('mousemove', validateMouseMovement, { passive: true });
        document.addEventListener('touchstart', validateTouch, { passive: true });
        document.addEventListener('scroll', validateScroll, { passive: true });
        
        // Dwell time
        validateDwellTime();
        
        // Check inicial
        checkValidation();
        
        // Re-check periódico
        setInterval(checkValidation, 1000);
        
        console.log('✅ Fingerprint validator initialized');
    }
    
    // Auto-init
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    // Exporta para window (para uso externo)
    window.FingerprintValidator = {
        getScore: () => validationScore,
        isValidated: () => isValidated,
        forceValidation: () => {
            validationScore = 100;
            checkValidation();
        }
    };
    
})();
