<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle  = 'IPs Bloqueados';
$activePage = 'blocked';
$db  = getDB();
$msg = '';
$msgType = '';

$uid = getUserId();
$admin = isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'add') {
        $ip     = trim(isset($_POST['ip']) ? $_POST['ip'] : '');
        $reason = trim(isset($_POST['reason']) ? $_POST['reason'] : '');
        $domainId = isset($_POST['domain_id']) ? (int)$_POST['domain_id'] : null;
        if ($domainId === 0) $domainId = null;

        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            try {
                // Verify domain belongs to user (if not admin)
                if ($domainId && !$admin) {
                    $chk = $db->prepare("SELECT id FROM domains WHERE id = ? AND user_id = ?");
                    $chk->execute([$domainId, $uid]);
                    if (!$chk->fetch()) {
                        $msg = 'Campanha não encontrada.'; $msgType = 'danger';
                        goto redirect;
                    }
                }
                $st = $db->prepare("INSERT IGNORE INTO blocked_ips (ip, reason, domain_id) VALUES (?,?,?)");
                $st->execute([$ip, $reason, $domainId]);
                if ($st->rowCount() > 0) {
                    $msg = 'IP bloqueado com sucesso!'; $msgType = 'success';
                } else {
                    $msg = 'IP já está bloqueado.'; $msgType = 'warning';
                }
            } catch (Exception $e) {
                $msg = 'Erro ao bloquear: ' . $e->getMessage(); $msgType = 'danger';
            }
        } else {
            $msg = 'IP inválido.'; $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        try {
            if ($admin) {
                $db->prepare("DELETE FROM blocked_ips WHERE id=?")->execute([$id]);
            } else {
                // Only delete if IP belongs to user's domain
                $db->prepare("DELETE FROM blocked_ips WHERE id=? AND (domain_id IN (SELECT id FROM domains WHERE user_id = ?) OR domain_id IS NULL)")->execute([$id, $uid]);
            }
            $msg = 'IP desbloqueado com sucesso!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao desbloquear.'; $msgType = 'danger';
        }
    }

    if ($action === 'clear_all') {
        try {
            if ($admin) {
                $db->exec("DELETE FROM blocked_ips");
            } else {
                $db->prepare("DELETE FROM blocked_ips WHERE domain_id IN (SELECT id FROM domains WHERE user_id = ?)")->execute([$uid]);
            }
            $msg = 'IPs desbloqueados!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao limpar: ' . $e->getMessage(); $msgType = 'danger';
        }
    }

    redirect:
    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $msgType;
    header('Location: /admin/blocked.php');
    exit;
}

// Flash messages
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$blocked = [];
try {
    if ($admin) {
        $blocked = $db->query("SELECT b.*, d.name AS domain_name FROM blocked_ips b LEFT JOIN domains d ON d.id=b.domain_id ORDER BY b.blocked_at DESC LIMIT 200")->fetchAll();
    } else {
        $st = $db->prepare("SELECT b.*, d.name AS domain_name FROM blocked_ips b LEFT JOIN domains d ON d.id=b.domain_id WHERE b.domain_id IN (SELECT id FROM domains WHERE user_id = ?) ORDER BY b.blocked_at DESC LIMIT 200");
        $st->execute([$uid]);
        $blocked = $st->fetchAll();
    }
} catch (Exception $e) {}

// User's domains for the add modal
$userDomains = [];
try {
    if ($admin) {
        $userDomains = $db->query("SELECT id, name FROM domains WHERE active=1 ORDER BY name")->fetchAll();
    } else {
        $st = $db->prepare("SELECT id, name FROM domains WHERE active=1 AND user_id = ? ORDER BY name");
        $st->execute([$uid]);
        $userDomains = $st->fetchAll();
    }
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">IPs Bloqueados (<?=count($blocked)?>)</span>
    <div style="display:flex;gap:8px;">
      <button class="btn btn-primary btn-sm" onclick="openModal('modalBlock')">+ Bloquear IP</button>
      <form method="POST" action="blocked.php" style="display:inline" onsubmit="return confirm('Limpar TODOS os IPs bloqueados?')">
        <input type="hidden" name="action" value="clear_all">
        <button class="btn btn-danger btn-sm" type="submit">Limpar Todos</button>
      </form>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>IP</th><th>Campanha</th><th>Motivo</th><th>Data</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach($blocked as $b): ?>
        <tr>
          <td class="mono font-bold"><?=htmlspecialchars($b['ip'])?></td>
          <td class="text-sm"><?=htmlspecialchars(isset($b['domain_name']) ? $b['domain_name'] : 'Global')?></td>
          <td class="text-sm"><?=htmlspecialchars(isset($b['reason']) ? $b['reason'] : '—')?></td>
          <td class="text-sm text-muted"><?=date('d/m/Y H:i', strtotime($b['blocked_at']))?></td>
          <td>
            <form method="POST" action="blocked.php" style="display:inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?=$b['id']?>">
              <button class="btn btn-secondary btn-sm" type="submit">Desbloquear</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($blocked)):?><tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px;">Nenhum IP bloqueado.</td></tr><?php endif;?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal -->
<div class="modal-backdrop" id="modalBlock">
  <div class="modal-box">
    <div class="modal-header"><span class="modal-title">Bloquear IP</span><button class="modal-close" onclick="closeModal('modalBlock')">✕</button></div>
    <form method="POST" action="blocked.php">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Endereço IP</label>
          <input type="text" name="ip" required class="form-control" placeholder="Ex: 192.168.1.1">
        </div>
        <div class="form-group">
          <label class="form-label">Campanha (opcional)</label>
          <select name="domain_id" class="form-control">
            <option value="0">— Global (todas) —</option>
            <?php foreach($userDomains as $d): ?>
            <option value="<?=$d['id']?>"><?=htmlspecialchars($d['name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Motivo (opcional)</label>
          <input type="text" name="reason" class="form-control" placeholder="Ex: Suspeito de bot">
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary" type="submit">Bloquear</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
