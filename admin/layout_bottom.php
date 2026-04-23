  </div><!-- .page -->
</div><!-- .main -->
</div><!-- .layout -->

<!-- Toast notification -->
<div id="toast" style="
  display:none; position:fixed; top:20px; right:20px; z-index:9999;
  padding:12px 20px; border-radius:9px; font-size:13px; font-weight:600;
  color:#fff; box-shadow:0 8px 32px rgba(0,0,0,.35);
  transition:opacity .3s; font-family:'DM Sans',sans-serif;
  max-width: 340px; word-break: break-word;
"></div>

<script>
// ── Toast ──────────────────────────────────────────────────
var _toastTimer = null;
function showToast(msg, type) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.style.background = type === 'success' ? '#10b981'
                        : type === 'danger'  ? '#ef4444'
                        : type === 'warning' ? '#f59e0b'
                        : '#6d28d9';
    t.style.display  = 'block';
    t.style.opacity  = '1';
    if (_toastTimer) clearTimeout(_toastTimer);
    _toastTimer = setTimeout(function() {
        t.style.opacity = '0';
        setTimeout(function() { t.style.display = 'none'; }, 300);
    }, 3500);
}

// ── Copy text (Clipboard API + fallback) ───────────────────
function copyText(btn) {
    var box = btn.closest('.copy-box');
    var inp = box ? box.querySelector('input') : null;
    if (!inp) return;
    var val = inp.value;
    function markCopied() {
        var orig = btn.textContent;
        btn.textContent = '✓ Copiado!';
        btn.classList.add('copied');
        showToast('Link copiado!', 'success');
        setTimeout(function() { btn.textContent = orig; btn.classList.remove('copied'); }, 2000);
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(val).then(markCopied).catch(function() {
            inp.select(); document.execCommand('copy'); markCopied();
        });
    } else {
        inp.select(); document.execCommand('copy'); markCopied();
    }
}

// ── Modal ──────────────────────────────────────────────────
function openModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.add('open');
    document.body.style.overflow = 'hidden';
    // Focus first input inside modal
    setTimeout(function() {
        var fi = m.querySelector('input:not([type=hidden]):not([type=checkbox]):not([readonly]),select,textarea');
        if (fi) fi.focus();
    }, 180);
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.remove('open');
    // Only restore overflow if no other modals open
    if (!document.querySelector('.modal-backdrop.open')) {
        document.body.style.overflow = '';
    }
}

// Close modal on backdrop click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-backdrop') && e.target.classList.contains('open')) {
        e.target.classList.remove('open');
        if (!document.querySelector('.modal-backdrop.open')) {
            document.body.style.overflow = '';
        }
    }
});

// ESC closes topmost open modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var openModals = document.querySelectorAll('.modal-backdrop.open');
        if (openModals.length) {
            openModals[openModals.length - 1].classList.remove('open');
            if (!document.querySelector('.modal-backdrop.open')) {
                document.body.style.overflow = '';
            }
        }
    }
});

// ── Mobile sidebar ─────────────────────────────────────────
var sidebarToggle  = document.getElementById('sidebarToggle');
var sidebarEl      = document.querySelector('.sidebar');
var sidebarOverlay = document.getElementById('sidebarOverlay');

function openSidebar() {
    if (sidebarEl)      sidebarEl.classList.add('open');
    if (sidebarOverlay) sidebarOverlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    if (sidebarEl)      sidebarEl.classList.remove('open');
    if (sidebarOverlay) sidebarOverlay.classList.remove('open');
    document.body.style.overflow = '';
}
if (sidebarToggle)  sidebarToggle.addEventListener('click', openSidebar);
if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
</script>
</body>
</html>
