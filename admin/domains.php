<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle  = 'Campanhas';
$activePage = 'domains';
$db  = getDB();
$msg = '';
$msgType = '';

// ── HANDLE POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    // Parse countries
    $countries = array();
    if (isset($_POST['allowed_countries']) && is_array($_POST['allowed_countries'])) {
        $countries = array_filter($_POST['allowed_countries']);
    }

    // Parse referers
    $refRaw = isset($_POST['blocked_referers']) ? $_POST['blocked_referers'] : '';
    $referers = array_filter(array_map('trim', explode("\n", $refRaw)));

    $name             = trim(isset($_POST['name'])     ? $_POST['name']     : '');
    $real_url         = trim(isset($_POST['real_url']) ? $_POST['real_url'] : '');
    $safe_url         = trim(isset($_POST['safe_url']) ? $_POST['safe_url'] : '');

    // Use hidden+checkbox pattern: hidden sends 0, checkbox sends 1 (overrides)
    $allow_mobile     = (int)(isset($_POST['allow_mobile'])      ? $_POST['allow_mobile']     : 0);
    $allow_desktop    = (int)(isset($_POST['allow_desktop'])     ? $_POST['allow_desktop']    : 0);
    $allow_android    = (int)(isset($_POST['allow_android'])     ? $_POST['allow_android']    : 0);
    $allow_iphone     = (int)(isset($_POST['allow_iphone'])      ? $_POST['allow_iphone']     : 0);
    $allow_ipad       = (int)(isset($_POST['allow_ipad'])        ? $_POST['allow_ipad']       : 0);
    $allow_windows    = (int)(isset($_POST['allow_windows'])     ? $_POST['allow_windows']    : 0);
    $allow_mac        = (int)(isset($_POST['allow_mac'])         ? $_POST['allow_mac']        : 0);
    $allow_linux      = (int)(isset($_POST['allow_linux'])       ? $_POST['allow_linux']      : 0);
    $block_fb_library = (int)(isset($_POST['block_fb_library'])  ? $_POST['block_fb_library'] : 0);

    $allowed_countries = empty($countries) ? null : json_encode(array_values($countries));
    $blocked_referers  = empty($referers)  ? null : json_encode(array_values($referers));

    if ($action === 'create') {
        if ($name && $real_url && $safe_url) {
            try {
                $userId = getUserId();
                $stmt = $db->prepare("INSERT INTO domains 
                    (name, real_url, safe_url, allow_mobile, allow_desktop, allow_android, allow_iphone, allow_ipad, allow_windows, allow_mac, allow_linux, allowed_countries, blocked_referers, block_fb_library, user_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $name, $real_url, $safe_url,
                    $allow_mobile, $allow_desktop,
                    $allow_android, $allow_iphone, $allow_ipad,
                    $allow_windows, $allow_mac, $allow_linux,
                    $allowed_countries, $blocked_referers,
                    $block_fb_library, $userId
                ]);
                $msg = 'Campanha criada com sucesso!';
                $msgType = 'success';
            } catch (Exception $e) {
                $msg = 'Erro ao criar: ' . $e->getMessage();
                $msgType = 'danger';
            }
        } else {
            $msg = 'Preencha o nome, URL real e URL isca.';
            $msgType = 'danger';
        }
    }

    if ($action === 'edit') {
        $id     = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $active = (int)(isset($_POST['active']) ? $_POST['active'] : 0);
        try {
            if (isAdmin()) {
                $stmt = $db->prepare("UPDATE domains SET 
                    name=?, real_url=?, safe_url=?,
                    allow_mobile=?, allow_desktop=?,
                    allow_android=?, allow_iphone=?, allow_ipad=?,
                    allow_windows=?, allow_mac=?, allow_linux=?,
                    allowed_countries=?, blocked_referers=?,
                    block_fb_library=?, active=?
                    WHERE id=?");
                $stmt->execute([
                    $name, $real_url, $safe_url,
                    $allow_mobile, $allow_desktop,
                    $allow_android, $allow_iphone, $allow_ipad,
                    $allow_windows, $allow_mac, $allow_linux,
                    $allowed_countries, $blocked_referers,
                    $block_fb_library, $active, $id
                ]);
            } else {
                $stmt = $db->prepare("UPDATE domains SET 
                    name=?, real_url=?, safe_url=?,
                    allow_mobile=?, allow_desktop=?,
                    allow_android=?, allow_iphone=?, allow_ipad=?,
                    allow_windows=?, allow_mac=?, allow_linux=?,
                    allowed_countries=?, blocked_referers=?,
                    block_fb_library=?, active=?
                    WHERE id=? AND user_id=?");
                $stmt->execute([
                    $name, $real_url, $safe_url,
                    $allow_mobile, $allow_desktop,
                    $allow_android, $allow_iphone, $allow_ipad,
                    $allow_windows, $allow_mac, $allow_linux,
                    $allowed_countries, $blocked_referers,
                    $block_fb_library, $active, $id, getUserId()
                ]);
            }
            $msg = 'Campanha atualizada com sucesso!';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao atualizar: ' . $e->getMessage();
            $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        try {
            if (isAdmin()) {
                $db->prepare("DELETE FROM domains WHERE id=?")->execute([$id]);
            } else {
                $db->prepare("DELETE FROM domains WHERE id=? AND user_id=?")->execute([$id, getUserId()]);
            }
            $msg = 'Campanha deletada!';
            $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao deletar: ' . $e->getMessage();
            $msgType = 'danger';
        }
    }

    // PRG pattern
    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $msgType;
    header('Location: /admin/domains.php');
    exit;
}

// Flash messages
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$domains = [];
try {
    if (isAdmin()) {
        $domains = $db->query("SELECT * FROM domains ORDER BY created_at DESC")->fetchAll();
    } else {
        $uid = getUserId();
        $st = $db->prepare("SELECT * FROM domains WHERE user_id = ? ORDER BY created_at DESC");
        $st->execute([$uid]);
        $domains = $st->fetchAll();
    }
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<style>
.campaign-section{margin-bottom:20px;background:rgba(13,13,20,.5);border:1px solid var(--border);border-radius:12px;overflow:hidden;}
.campaign-section-header{display:flex;align-items:center;gap:10px;padding:14px 18px;background:rgba(139,92,246,.04);border-bottom:1px solid var(--border);font-size:13px;font-weight:700;color:var(--accent3);letter-spacing:.3px;}
.campaign-section-header .section-icon{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;}
.campaign-section-header .section-icon.purple{background:rgba(139,92,246,.15);}
.campaign-section-header .section-icon.green{background:rgba(16,185,129,.15);}
.campaign-section-header .section-icon.blue{background:rgba(59,130,246,.15);}
.campaign-section-header .section-icon.red{background:rgba(239,68,68,.15);}
.campaign-section-body{padding:16px 18px;}
.campaign-section-hint{font-size:11px;color:var(--muted);margin-bottom:12px;line-height:1.5;}
.device-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.device-card{position:relative;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:14px 14px 12px;cursor:pointer;transition:all .15s;user-select:none;}
.device-card:hover{border-color:rgba(139,92,246,.3);}
.device-card.active{border-color:var(--accent2);background:rgba(139,92,246,.06);box-shadow:0 0 0 1px rgba(139,92,246,.1);}
.device-card .dc-icon{font-size:20px;margin-bottom:6px;}
.device-card .dc-name{font-size:13px;font-weight:600;color:var(--text);}
.device-card .dc-desc{font-size:10px;color:var(--muted);margin-top:2px;line-height:1.4;}
.device-card .dc-check{position:absolute;top:10px;right:10px;width:18px;height:18px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:10px;color:transparent;transition:all .15s;}
.device-card.active .dc-check{background:var(--accent);border-color:var(--accent);color:#fff;}
.country-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;max-height:180px;overflow-y:auto;padding:4px;scrollbar-width:thin;scrollbar-color:var(--accent) var(--bg);}
.country-chip{display:flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;background:var(--bg);border:1px solid var(--border);font-size:11px;cursor:pointer;transition:all .12s;user-select:none;}
.country-chip:hover{border-color:rgba(139,92,246,.3);}
.country-chip.active{background:rgba(139,92,246,.1);border-color:var(--accent2);color:var(--accent3);}
.master-toggle{display:flex;align-items:center;gap:10px;padding:10px 14px;background:var(--bg);border:1px solid var(--border);border-radius:10px;margin-bottom:12px;cursor:pointer;user-select:none;transition:all .15s;}
.master-toggle:hover{border-color:rgba(139,92,246,.3);}
.master-toggle.active{border-color:var(--success);background:rgba(16,185,129,.06);}
.master-toggle .mt-switch{width:36px;height:20px;border-radius:10px;background:var(--border);position:relative;transition:background .2s;flex-shrink:0;}
.master-toggle.active .mt-switch{background:var(--success);}
.master-toggle .mt-switch::after{content:'';position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;background:#fff;transition:transform .2s;}
.master-toggle.active .mt-switch::after{transform:translateX(16px);}
.master-toggle .mt-label{font-size:13px;font-weight:600;}
.master-toggle .mt-desc{font-size:11px;color:var(--muted);}
.modal-input{width:100%;padding:11px 14px;background:var(--bg);border:1px solid var(--border);border-radius:9px;color:var(--text);font-size:13px;font-family:'DM Sans',sans-serif;outline:none;transition:all .15s;}
.modal-input:focus{border-color:var(--accent2);box-shadow:0 0 0 3px rgba(139,92,246,.08);}
.modal-input::placeholder{color:#4b5563;}
.modal-label{display:block;font-size:11px;font-weight:600;letter-spacing:.6px;text-transform:uppercase;color:var(--muted);margin-bottom:7px;}
.modal-field{margin-bottom:14px;}
.fb-toggle{display:flex;align-items:center;gap:12px;padding:12px 16px;background:rgba(239,68,68,.04);border:1px solid rgba(239,68,68,.15);border-radius:10px;cursor:pointer;user-select:none;transition:all .15s;}
.fb-toggle.active{background:rgba(239,68,68,.08);border-color:rgba(239,68,68,.3);}
</style>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<!-- Aviso importante sobre Facebook Ads -->
<div class="alert alert-info mb-4" style="align-items:flex-start;">
  <span style="font-size:18px;flex-shrink:0;">ℹ️</span>
  <div>
    <strong>Sobre Facebook Ads:</strong> O sistema bloqueia apenas os <strong>crawlers automáticos</strong> do FB Ads Library (robôs revisores) — não bloqueia cliques reais de usuários vindos dos seus anúncios.
    Para que seus anúncios funcionem corretamente, certifique-se de que o <strong>dispositivo dos seus clientes está habilitado</strong> na campanha (mobile/desktop conforme seu público).
    Se sua campanha é só para mobile, desabilite Desktop. Se for mista, habilite os dois.
  </div>
</div>

<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Campanhas</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalCreate')">+ Nova Campanha</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nome</th><th>URL Real</th><th>URL Isca</th><th>Mobile</th><th>Desktop</th><th>FB Block</th><th>Status</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach($domains as $d): ?>
        <tr>
          <td class="font-bold"><?=htmlspecialchars($d['name'])?></td>
          <td class="mono text-xs truncate" style="max-width:180px;"><?=htmlspecialchars($d['real_url'])?></td>
          <td class="mono text-xs truncate" style="max-width:180px;"><?=htmlspecialchars($d['safe_url'])?></td>
          <td><?=$d['allow_mobile']?'<span class="badge badge-green">✓</span>':'<span class="badge badge-red">✗</span>'?></td>
          <td><?=$d['allow_desktop']?'<span class="badge badge-green">✓</span>':'<span class="badge badge-red">✗</span>'?></td>
          <td><?=$d['block_fb_library']?'<span class="badge badge-green">✓</span>':'<span class="badge badge-red">✗</span>'?></td>
          <td><?=$d['active']?'<span class="badge badge-green">Ativo</span>':'<span class="badge badge-red">Inativo</span>'?></td>
          <td style="white-space:nowrap;">
            <a href="domain_stats.php?id=<?=$d['id']?>" class="btn btn-secondary btn-sm">📈</a>
            <button class="btn btn-secondary btn-sm" onclick='editDomain(<?=json_encode($d, JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>Editar</button>
            <form method="POST" action="domains.php" style="display:inline" onsubmit="return confirm('Deletar campanha?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?=$d['id']?>">
              <button class="btn btn-danger btn-sm" type="submit">🗑</button>
            </form>
          </td>
        </tr>
        <?php endforeach;?>
        <?php if(empty($domains)):?><tr><td colspan="8" style="text-align:center;color:var(--muted);padding:24px;">Nenhuma campanha criada ainda.</td></tr><?php endif;?>
      </tbody>
    </table>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════ -->
<!-- MODAL CRIAR CAMPANHA -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div class="modal-backdrop" id="modalCreate">
  <div class="modal-box modal-lg" style="max-width:680px;">
    <div class="modal-header">
      <span class="modal-title">✨ Nova Campanha</span>
      <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
    </div>
    <form method="POST" action="domains.php" id="formCreate">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">

      <!-- SEÇÃO 1: Informações Básicas -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon purple">📝</div>
          Informações da Campanha
        </div>
        <div class="campaign-section-body">
          <div class="modal-field">
            <label class="modal-label">Nome da Campanha</label>
            <input type="text" name="name" required class="modal-input" placeholder="Ex: Produto X - Facebook">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="modal-field">
              <label class="modal-label">🎯 URL Real (página de vendas)</label>
              <input type="url" name="real_url" required class="modal-input" placeholder="https://suapagina.com/vendas">
            </div>
            <div class="modal-field">
              <label class="modal-label">🎭 URL Isca (safe page)</label>
              <input type="url" name="safe_url" required class="modal-input" placeholder="https://site-seguro.com">
            </div>
          </div>
          <p class="campaign-section-hint">A <strong>URL Real</strong> é onde visitantes aprovados serão direcionados. A <strong>URL Isca</strong> é exibida para bots, revisores e visitantes bloqueados.</p>
        </div>
      </div>

      <!-- SEÇÃO 2: Dispositivos -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon green">📱</div>
          Dispositivos Permitidos
        </div>
        <div class="campaign-section-body">
          <p class="campaign-section-hint">Escolha quais tipos de dispositivos podem acessar a página real.</p>

          <!-- Mobile Master Toggle -->
          <label class="master-toggle active" id="c-mt-mobile">
            <input type="hidden" name="allow_mobile" value="0">
            <input type="checkbox" name="allow_mobile" value="1" checked onchange="toggleMasterCb(this,'c-mobile-devices')">
            <div class="mt-switch"></div>
            <div>
              <div class="mt-label">📱 Dispositivos Móveis</div>
              <div class="mt-desc">Permitir acesso de celulares e tablets</div>
            </div>
          </label>
          <div class="device-grid mb-3" id="c-mobile-devices">
            <label class="device-card active">
              <input type="hidden" name="allow_android" value="0">
              <input type="checkbox" name="allow_android" value="1" checked onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🤖</div>
              <div class="dc-name">Android</div>
              <div class="dc-desc">Samsung, Xiaomi, Motorola...</div>
            </label>
            <label class="device-card active">
              <input type="hidden" name="allow_iphone" value="0">
              <input type="checkbox" name="allow_iphone" value="1" checked onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">📱</div>
              <div class="dc-name">iPhone</div>
              <div class="dc-desc">Todos os modelos de iPhone</div>
            </label>
            <label class="device-card active">
              <input type="hidden" name="allow_ipad" value="0">
              <input type="checkbox" name="allow_ipad" value="1" checked onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">📋</div>
              <div class="dc-name">iPad</div>
              <div class="dc-desc">Todos os modelos de iPad</div>
            </label>
          </div>

          <!-- Desktop Master Toggle -->
          <label class="master-toggle" id="c-mt-desktop">
            <input type="hidden" name="allow_desktop" value="0">
            <input type="checkbox" name="allow_desktop" value="1" onchange="toggleMasterCb(this,'c-desktop-devices')">
            <div class="mt-switch"></div>
            <div>
              <div class="mt-label">💻 Dispositivos Desktop</div>
              <div class="mt-desc">Permitir acesso de computadores</div>
            </div>
          </label>
          <div class="device-grid" id="c-desktop-devices" style="opacity:.4;pointer-events:none;">
            <label class="device-card">
              <input type="hidden" name="allow_windows" value="0">
              <input type="checkbox" name="allow_windows" value="1" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🪟</div>
              <div class="dc-name">Windows</div>
              <div class="dc-desc">Windows 10, 11...</div>
            </label>
            <label class="device-card">
              <input type="hidden" name="allow_mac" value="0">
              <input type="checkbox" name="allow_mac" value="1" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🍎</div>
              <div class="dc-name">macOS</div>
              <div class="dc-desc">MacBook, iMac...</div>
            </label>
            <label class="device-card">
              <input type="hidden" name="allow_linux" value="0">
              <input type="checkbox" name="allow_linux" value="1" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🐧</div>
              <div class="dc-name">Linux</div>
              <div class="dc-desc">Ubuntu, Fedora...</div>
            </label>
          </div>
        </div>
      </div>

      <!-- SEÇÃO 3: Países -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon blue">🌍</div>
          Países Permitidos
        </div>
        <div class="campaign-section-body">
          <p class="campaign-section-hint">Selecione os países que podem acessar a página real. Se nenhum for selecionado, todos os países são permitidos.</p>
          <div class="country-grid">
            <?php foreach(COUNTRIES as $code => $name): ?>
            <div class="country-chip">
              <input type="checkbox" name="allowed_countries[]" value="<?=$code?>" style="display:none">
              <?=htmlspecialchars($name)?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- SEÇÃO 4: Proteção -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon red">🛡</div>
          Proteção & Segurança
        </div>
        <div class="campaign-section-body">
          <div class="modal-field">
            <label class="modal-label">Referers Bloqueados (um por linha)</label>
            <textarea name="blocked_referers" class="modal-input" rows="3" placeholder="facebook.com/ads/library&#10;adsmanager" style="resize:vertical;"></textarea>
          </div>
          <label class="fb-toggle active">
            <input type="hidden" name="block_fb_library" value="0">
            <input type="checkbox" name="block_fb_library" value="1" checked onchange="this.closest('.fb-toggle').classList.toggle('active',this.checked)">
            <div>
              <div style="font-size:13px;font-weight:600;">🔒 Bloquear Facebook Ads Library</div>
              <div style="font-size:11px;color:var(--muted);">Detecta e bloqueia crawlers da biblioteca de anúncios</div>
            </div>
          </label>
        </div>
      </div>

      </div><!-- /.modal-body -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
        <button type="submit" class="btn btn-primary">🚀 Criar Campanha</button>
      </div>
    </form>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════ -->
<!-- MODAL EDITAR CAMPANHA -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div class="modal-backdrop" id="modalEdit">
  <div class="modal-box modal-lg" style="max-width:680px;">
    <div class="modal-header">
      <span class="modal-title">✏️ Editar Campanha</span>
      <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
    </div>
    <form method="POST" action="domains.php" id="formEdit">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="e-id">
      <input type="hidden" name="active" id="e-active" value="1">
      <div class="modal-body">

      <!-- SEÇÃO 1 -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon purple">📝</div>
          Informações da Campanha
        </div>
        <div class="campaign-section-body">
          <div class="modal-field">
            <label class="modal-label">Nome da Campanha</label>
            <input type="text" name="name" id="e-name" required class="modal-input">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="modal-field">
              <label class="modal-label">🎯 URL Real</label>
              <input type="url" name="real_url" id="e-real_url" required class="modal-input">
            </div>
            <div class="modal-field">
              <label class="modal-label">🎭 URL Isca</label>
              <input type="url" name="safe_url" id="e-safe_url" required class="modal-input">
            </div>
          </div>
        </div>
      </div>

      <!-- SEÇÃO 2: Dispositivos -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon green">📱</div>
          Dispositivos Permitidos
        </div>
        <div class="campaign-section-body">
          <label class="master-toggle" id="e-mt-mobile">
            <input type="hidden" name="allow_mobile" value="0">
            <input type="checkbox" name="allow_mobile" value="1" id="e-allow_mobile" onchange="toggleMasterCb(this,'e-mobile-devices')">
            <div class="mt-switch"></div>
            <div>
              <div class="mt-label">📱 Dispositivos Móveis</div>
              <div class="mt-desc">Permitir acesso de celulares e tablets</div>
            </div>
          </label>
          <div class="device-grid mb-3" id="e-mobile-devices">
            <label class="device-card">
              <input type="hidden" name="allow_android" value="0">
              <input type="checkbox" name="allow_android" value="1" id="e-allow_android" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🤖</div>
              <div class="dc-name">Android</div>
              <div class="dc-desc">Samsung, Xiaomi, Motorola...</div>
            </label>
            <label class="device-card">
              <input type="hidden" name="allow_iphone" value="0">
              <input type="checkbox" name="allow_iphone" value="1" id="e-allow_iphone" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">📱</div>
              <div class="dc-name">iPhone</div>
              <div class="dc-desc">Todos os modelos de iPhone</div>
            </label>
            <label class="device-card">
              <input type="hidden" name="allow_ipad" value="0">
              <input type="checkbox" name="allow_ipad" value="1" id="e-allow_ipad" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">📋</div>
              <div class="dc-name">iPad</div>
              <div class="dc-desc">Todos os modelos de iPad</div>
            </label>
          </div>

          <label class="master-toggle" id="e-mt-desktop">
            <input type="hidden" name="allow_desktop" value="0">
            <input type="checkbox" name="allow_desktop" value="1" id="e-allow_desktop" onchange="toggleMasterCb(this,'e-desktop-devices')">
            <div class="mt-switch"></div>
            <div>
              <div class="mt-label">💻 Dispositivos Desktop</div>
              <div class="mt-desc">Permitir acesso de computadores</div>
            </div>
          </label>
          <div class="device-grid" id="e-desktop-devices" style="opacity:.4;pointer-events:none;">
            <label class="device-card">
              <input type="hidden" name="allow_windows" value="0">
              <input type="checkbox" name="allow_windows" value="1" id="e-allow_windows" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🪟</div>
              <div class="dc-name">Windows</div>
              <div class="dc-desc">Windows 10, 11...</div>
            </label>
            <label class="device-card">
              <input type="hidden" name="allow_mac" value="0">
              <input type="checkbox" name="allow_mac" value="1" id="e-allow_mac" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🍎</div>
              <div class="dc-name">macOS</div>
              <div class="dc-desc">MacBook, iMac...</div>
            </label>
            <label class="device-card">
              <input type="hidden" name="allow_linux" value="0">
              <input type="checkbox" name="allow_linux" value="1" id="e-allow_linux" onchange="toggleDeviceCb(this)">
              <div class="dc-check">✓</div>
              <div class="dc-icon">🐧</div>
              <div class="dc-name">Linux</div>
              <div class="dc-desc">Ubuntu, Fedora...</div>
            </label>
          </div>
        </div>
      </div>

      <!-- SEÇÃO 3: Países -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon blue">🌍</div>
          Países Permitidos
        </div>
        <div class="campaign-section-body">
          <p class="campaign-section-hint">Se nenhum for selecionado, todos os países são permitidos.</p>
          <div class="country-grid" id="e-countries">
            <?php foreach(COUNTRIES as $code => $name): ?>
            <div class="country-chip" data-country="<?=$code?>">
              <input type="checkbox" name="allowed_countries[]" value="<?=$code?>" style="display:none">
              <?=htmlspecialchars($name)?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- SEÇÃO 4: Proteção -->
      <div class="campaign-section">
        <div class="campaign-section-header">
          <div class="section-icon red">🛡</div>
          Proteção & Segurança
        </div>
        <div class="campaign-section-body">
          <div class="modal-field">
            <label class="modal-label">Referers Bloqueados (um por linha)</label>
            <textarea name="blocked_referers" id="e-blocked_referers" class="modal-input" rows="3" style="resize:vertical;"></textarea>
          </div>
          <label class="fb-toggle" id="e-fb-toggle">
            <input type="hidden" name="block_fb_library" value="0">
            <input type="checkbox" name="block_fb_library" value="1" id="e-block_fb_library" onchange="this.closest('.fb-toggle').classList.toggle('active',this.checked)">
            <div>
              <div style="font-size:13px;font-weight:600;">🔒 Bloquear Facebook Ads Library</div>
              <div style="font-size:11px;color:var(--muted);">Detecta e bloqueia crawlers da biblioteca de anúncios</div>
            </div>
          </label>
        </div>
      </div>

      </div><!-- /.modal-body -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalEdit')">Cancelar</button>
        <button type="submit" class="btn btn-primary">💾 Salvar Alterações</button>
      </div>
    </form>
  </div>
</div>

<script>
// Toggle master checkbox
function toggleMasterCb(cb, gridId) {
    var mt = cb.closest('.master-toggle');
    var grid = document.getElementById(gridId);
    if (cb.checked) {
        mt.classList.add('active');
        grid.style.opacity = '1';
        grid.style.pointerEvents = 'auto';
    } else {
        mt.classList.remove('active');
        grid.style.opacity = '.4';
        grid.style.pointerEvents = 'none';
    }
}

// Toggle device card
function toggleDeviceCb(cb) {
    var card = cb.closest('.device-card');
    if (cb.checked) {
        card.classList.add('active');
    } else {
        card.classList.remove('active');
    }
}

// Set checkbox + visual state
function setCheck(id, val) {
    var el = document.getElementById(id);
    if (!el) return;
    el.checked = !!val;
    // Update device card
    var card = el.closest('.device-card');
    if (card) {
        if (val) card.classList.add('active');
        else card.classList.remove('active');
    }
    // Update master toggle
    var mt = el.closest('.master-toggle');
    if (mt) {
        if (val) mt.classList.add('active');
        else mt.classList.remove('active');
    }
}

function editDomain(d) {
    document.getElementById('e-id').value = d.id;
    document.getElementById('e-active').value = d.active;
    document.getElementById('e-name').value = d.name || '';
    document.getElementById('e-real_url').value = d.real_url || '';
    document.getElementById('e-safe_url').value = d.safe_url || '';

    // Devices
    setCheck('e-allow_mobile', d.allow_mobile == 1);
    setCheck('e-allow_desktop', d.allow_desktop == 1);
    setCheck('e-allow_android', d.allow_android == 1);
    setCheck('e-allow_iphone', d.allow_iphone == 1);
    setCheck('e-allow_ipad', d.allow_ipad == 1);
    setCheck('e-allow_windows', d.allow_windows == 1);
    setCheck('e-allow_mac', d.allow_mac == 1);
    setCheck('e-allow_linux', d.allow_linux == 1);

    // Master toggle grids
    var mobileGrid = document.getElementById('e-mobile-devices');
    var desktopGrid = document.getElementById('e-desktop-devices');
    if (d.allow_mobile == 1) {
        mobileGrid.style.opacity = '1'; mobileGrid.style.pointerEvents = 'auto';
    } else {
        mobileGrid.style.opacity = '.4'; mobileGrid.style.pointerEvents = 'none';
    }
    if (d.allow_desktop == 1) {
        desktopGrid.style.opacity = '1'; desktopGrid.style.pointerEvents = 'auto';
    } else {
        desktopGrid.style.opacity = '.4'; desktopGrid.style.pointerEvents = 'none';
    }

    // Countries
    var countries = [];
    try { countries = JSON.parse(d.allowed_countries || '[]'); } catch(e) {}
    var chips = document.querySelectorAll('#e-countries .country-chip');
    chips.forEach(function(chip) {
        var cb = chip.querySelector('input');
        var code = chip.getAttribute('data-country');
        if (countries.indexOf(code) !== -1) {
            chip.classList.add('active');
            if (cb) cb.checked = true;
        } else {
            chip.classList.remove('active');
            if (cb) cb.checked = false;
        }
    });

    // Referers
    var refs = [];
    try { refs = JSON.parse(d.blocked_referers || '[]'); } catch(e) {}
    document.getElementById('e-blocked_referers').value = refs.join('\n');

    // FB Library
    setCheck('e-block_fb_library', d.block_fb_library == 1);
    var fbToggle = document.getElementById('e-fb-toggle');
    if (d.block_fb_library == 1) fbToggle.classList.add('active');
    else fbToggle.classList.remove('active');

    openModal('modalEdit');
}

// Fix country chips in ALL modals (create + edit)
document.querySelectorAll('.country-chip').forEach(function(chip) {
    chip.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        this.classList.toggle('active');
        var cb = this.querySelector('input');
        if (cb) { cb.checked = this.classList.contains('active'); }
    });
});
</script>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
