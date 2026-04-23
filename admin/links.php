<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle  = 'Links';
$activePage = 'links';
$db  = getDB();
$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'create') {
        $domainId = (int)(isset($_POST['domain_id']) ? $_POST['domain_id'] : 0);
        $label    = trim(isset($_POST['label']) ? $_POST['label'] : '');
        if ($domainId > 0) {
            try {
                $code = uniqueCode();
                $userId = getUserId();
                $db->prepare("INSERT INTO links (domain_id, code, label, user_id) VALUES (?,?,?,?)")
                   ->execute([$domainId, $code, $label ?: null, $userId]);
                $baseUrl = getBaseUrl();
                $msg = 'Link criado: ' . $baseUrl . '/' . $code;
                $msgType = 'success';
            } catch (Exception $e) {
                $msg = 'Erro ao criar: ' . $e->getMessage(); $msgType = 'danger';
            }
        } else {
            $msg = 'Selecione uma campanha.'; $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        try {
            if (isAdmin()) {
                $db->prepare("DELETE FROM links WHERE id=?")->execute([$id]);
            } else {
                $db->prepare("DELETE FROM links WHERE id=? AND user_id=?")->execute([$id, getUserId()]);
            }
            $msg = 'Link deletado!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao deletar.'; $msgType = 'danger';
        }
    }

    if ($action === 'toggle') {
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        try {
            if (isAdmin()) {
                $db->prepare("UPDATE links SET active = NOT active WHERE id=?")->execute([$id]);
            } else {
                $db->prepare("UPDATE links SET active = NOT active WHERE id=? AND user_id=?")->execute([$id, getUserId()]);
            }
            $msg = 'Status alterado!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao alterar.'; $msgType = 'danger';
        }
    }

    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $msgType;
    header('Location: /admin/links.php');
    exit;
}

if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$links = [];
try {
    if (isAdmin()) {
        $links = $db->query("SELECT l.*, d.name AS domain_name FROM links l LEFT JOIN domains d ON d.id=l.domain_id ORDER BY l.created_at DESC")->fetchAll();
    } else {
        $uid = getUserId();
        $st = $db->prepare("SELECT l.*, d.name AS domain_name FROM links l LEFT JOIN domains d ON d.id=l.domain_id WHERE l.user_id = ? ORDER BY l.created_at DESC");
        $st->execute([$uid]);
        $links = $st->fetchAll();
    }
} catch (Exception $e) {}

$domains = [];
try {
    if (isAdmin()) {
        $domains = $db->query("SELECT id, name FROM domains WHERE active=1 ORDER BY name")->fetchAll();
    } else {
        $uid = getUserId();
        $st = $db->prepare("SELECT id, name FROM domains WHERE active=1 AND user_id = ? ORDER BY name");
        $st->execute([$uid]);
        $domains = $st->fetchAll();
    }
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
$baseUrl = getBaseUrl();
?>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Links</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalLink')">+ Novo Link</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Código</th><th>URL Completa</th><th>Campanha</th><th>Label</th><th>Status</th><th>Criado</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach($links as $l): ?>
        <tr>
          <td class="mono font-bold"><?=htmlspecialchars($l['code'])?></td>
          <td>
            <div class="copy-box" style="max-width:300px;">
              <input type="text" value="<?=$baseUrl . '/' . htmlspecialchars($l['code'])?>" readonly>
              <button onclick="copyText(this)">Copiar</button>
            </div>
          </td>
          <td class="text-sm"><?=htmlspecialchars(isset($l['domain_name']) ? $l['domain_name'] : '-')?></td>
          <td class="text-sm text-muted"><?=htmlspecialchars($l['label'] ? $l['label'] : '—')?></td>
          <td>
            <?php if($l['active']): ?>
              <span class="badge badge-green">Ativo</span>
            <?php else: ?>
              <span class="badge badge-red">Inativo</span>
            <?php endif; ?>
          </td>
          <td class="text-sm text-muted"><?=date('d/m/Y', strtotime($l['created_at']))?></td>
          <td style="white-space:nowrap;">
            <form method="POST" action="links.php" style="display:inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?=$l['id']?>">
              <button class="btn btn-secondary btn-sm" type="submit"><?=$l['active']?'Desativar':'Ativar'?></button>
            </form>
            <form method="POST" action="links.php" style="display:inline" onsubmit="return confirm('Deletar link?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?=$l['id']?>">
              <button class="btn btn-danger btn-sm" type="submit">Deletar</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($links)):?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">Nenhum link.</td></tr><?php endif;?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal -->
<div class="modal-backdrop" id="modalLink">
  <div class="modal-box">
    <div class="modal-header"><span class="modal-title">Novo Link</span><button class="modal-close" onclick="closeModal('modalLink')">✕</button></div>
    <form method="POST" action="links.php">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Campanha</label>
          <select name="domain_id" required class="form-control">
            <option value="">— Selecione —</option>
            <?php foreach($domains as $d): ?>
            <option value="<?=$d['id']?>"><?=htmlspecialchars($d['name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Label (opcional)</label>
          <input type="text" name="label" class="form-control" placeholder="Ex: Facebook Ads 1">
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary" type="submit">Gerar Link</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
