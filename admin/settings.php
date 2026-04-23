<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle  = 'Configurações';
$activePage = 'settings';
$db  = getDB();
$msg = '';
$msgType = '';

// Flash from change_password
if (!empty($_SESSION['settings_msg'])) {
    $msg = $_SESSION['settings_msg'];
    $msgType = $_SESSION['settings_msg_type'];
    unset($_SESSION['settings_msg'], $_SESSION['settings_msg_type']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'upload_logo' && isAdmin()) {
        if (!empty($_FILES['logo']['tmp_name'])) {
            $allowed = ['image/png','image/jpeg','image/gif','image/svg+xml','image/webp'];
            if (in_array($_FILES['logo']['type'], $allowed)) {
                $uploadsDir = ensureUploadsDir();
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                $filename = 'logo_' . time() . '.' . $ext;
                $dest = $uploadsDir . '/' . $filename;

                // Remove old logo
                try {
                    $old = $db->prepare("SELECT config_value FROM settings WHERE config_key='site_logo'");
                    $old->execute();
                    $oldFile = $old->fetchColumn();
                    if ($oldFile && file_exists($uploadsDir . '/' . $oldFile)) {
                        unlink($uploadsDir . '/' . $oldFile);
                    }
                } catch (Exception $e) {}

                if (move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
                    try {
                        $db->prepare("INSERT INTO settings (config_key, config_value) VALUES ('site_logo', ?) ON DUPLICATE KEY UPDATE config_value = ?")
                           ->execute([$filename, $filename]);
                        $msg = 'Logo atualizada!'; $msgType = 'success';
                    } catch (Exception $e) {
                        $msg = 'Erro ao salvar no banco: ' . $e->getMessage(); $msgType = 'danger';
                    }
                } else {
                    $msg = 'Erro ao salvar arquivo.'; $msgType = 'danger';
                }
            } else {
                $msg = 'Formato não suportado. Use PNG, JPG, GIF, SVG ou WebP.'; $msgType = 'danger';
            }
        } else {
            $msg = 'Selecione um arquivo.'; $msgType = 'danger';
        }
    }

    if ($action === 'remove_logo' && isAdmin()) {
        try {
            $uploadsDir = ensureUploadsDir();
            $old = $db->prepare("SELECT config_value FROM settings WHERE config_key='site_logo'");
            $old->execute();
            $oldFile = $old->fetchColumn();
            if ($oldFile && file_exists($uploadsDir . '/' . $oldFile)) {
                unlink($uploadsDir . '/' . $oldFile);
            }
            $db->prepare("UPDATE settings SET config_value = '' WHERE config_key = 'site_logo'")->execute();
            $msg = 'Logo removida!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao remover: ' . $e->getMessage(); $msgType = 'danger';
        }
    }

    if ($action === 'save_settings') {
        try {
            $keys = ['default_safe_url', 'timezone', 'base_url'];
            foreach ($keys as $k) {
                if (isset($_POST[$k])) {
                    $val = trim($_POST[$k]);
                    // Clean base_url: remove trailing slash
                    if ($k === 'base_url') $val = rtrim($val, '/');
                    $db->prepare("INSERT INTO settings (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?")
                       ->execute([$k, $val, $val]);
                }
            }
            $msg = 'Configurações salvas!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao salvar: ' . $e->getMessage(); $msgType = 'danger';
        }
    }

    // PRG for non-file uploads
    if ($action !== 'upload_logo') {
        $_SESSION['flash_msg'] = $msg;
        $_SESSION['flash_type'] = $msgType;
        header('Location: /admin/settings.php');
        exit;
    }
}

// Flash messages
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Load settings
$settings = [];
try {
    $rows = $db->query("SELECT config_key, config_value FROM settings")->fetchAll();
    foreach ($rows as $r) $settings[$r['config_key']] = $r['config_value'];
} catch (Exception $e) {}

$currentLogo = getSiteLogo();

require_once __DIR__ . '/layout_top.php';
?>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<?php if(isAdmin()): ?>
<!-- Logo Section -->
<div class="card mb-4">
  <div class="card-header"><span class="card-title">🖼 Logo do Sistema</span></div>
  <div class="card-body">
    <p style="color:var(--muted);font-size:13px;margin-bottom:16px;">
      A logo aparece no canto superior esquerdo do painel. <strong>Tamanho recomendado: 64x64px</strong> (quadrada). Formatos: PNG, JPG, GIF, SVG, WebP.
    </p>

    <?php if($currentLogo): ?>
    <div style="margin-bottom:16px;display:flex;align-items:center;gap:16px;">
      <img src="<?=htmlspecialchars($currentLogo)?>" alt="Logo atual" style="width:64px;height:64px;border-radius:10px;object-fit:cover;border:2px solid var(--border);">
      <div>
        <span style="color:var(--text);font-size:13px;">Logo atual</span><br>
        <form method="POST" action="settings.php" style="display:inline;margin-top:4px;">
          <input type="hidden" name="action" value="remove_logo">
          <button class="btn btn-danger btn-sm" type="submit" onclick="return confirm('Remover logo?')">Remover</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="settings.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload_logo">
      <div style="display:flex;gap:10px;align-items:center;">
        <input type="file" name="logo" accept="image/*" style="color:var(--text);font-size:13px;">
        <button class="btn btn-primary btn-sm" type="submit">Upload Logo</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- General Settings -->
<div class="card mb-4">
  <div class="card-header"><span class="card-title">⚙️ Configurações Gerais</span></div>
  <form method="POST" action="settings.php">
    <input type="hidden" name="action" value="save_settings">
    <div class="card-body">
      <div class="form-group">
        <label class="form-label">URL Base do Sistema</label>
        <input type="url" name="base_url" value="<?=htmlspecialchars(isset($settings['base_url']) ? $settings['base_url'] : BASE_URL)?>" class="form-control" placeholder="https://seudominio.com">
        <div class="form-hint">URL raiz do seu site (sem barra no final). Usada para montar os links gerados.</div>
      </div>
      <div class="form-group">
        <label class="form-label">URL Safe Padrão</label>
        <input type="url" name="default_safe_url" value="<?=htmlspecialchars(isset($settings['default_safe_url']) ? $settings['default_safe_url'] : 'https://www.google.com')?>" class="form-control">
        <div class="form-hint">URL para onde visitantes sem link válido serão redirecionados.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Timezone</label>
        <input type="text" name="timezone" value="<?=htmlspecialchars(isset($settings['timezone']) ? $settings['timezone'] : 'America/Sao_Paulo')?>" class="form-control">
      </div>
    </div>
    <div style="padding:0 20px 16px;">
      <button class="btn btn-primary" type="submit">Salvar Configurações</button>
    </div>
  </form>
</div>

<!-- Change Password -->
<div class="card mb-4">
  <div class="card-header"><span class="card-title">🔒 Alterar Minha Senha</span></div>
  <form method="POST" action="change_password.php">
    <div class="card-body">
      <div class="form-group">
        <label class="form-label">Senha Atual</label>
        <input type="password" name="current_password" required class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Nova Senha (mín 8 chars)</label>
        <input type="password" name="new_password" required minlength="8" class="form-control">
      </div>
    </div>
    <div style="padding:0 20px 16px;">
      <button class="btn btn-primary" type="submit">Alterar Senha</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
