<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();
$pageTitle  = 'Tokens de Setup';
$activePage = 'tokens';
$db  = getDB();
$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'create') {
        $token = trim(isset($_POST['token']) ? $_POST['token'] : '');
        if (empty($token)) {
            $token = strtoupper(bin2hex(random_bytes(8)));
        }
        try {
            $user = currentUser();
            $st = $db->prepare("INSERT INTO setup_tokens (token, created_by) VALUES (?, ?)");
            $st->execute([$token, $user['id']]);
            $msg = 'Token criado: ' . $token; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Token já existe ou erro: ' . $e->getMessage(); $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        try {
            $db->prepare("DELETE FROM setup_tokens WHERE id=?")->execute([$id]);
            $msg = 'Token deletado!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao deletar.'; $msgType = 'danger';
        }
    }

    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $msgType;
    header('Location: /admin/tokens.php');
    exit;
}

if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$tokens = [];
try {
    $tokens = $db->query("SELECT t.*, u.email AS creator_email, u2.email AS used_by_email 
        FROM setup_tokens t 
        LEFT JOIN users u ON u.id = t.created_by 
        LEFT JOIN users u2 ON u2.id = t.used_by 
        ORDER BY t.created_at DESC")->fetchAll();
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Tokens de Setup</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalToken')">+ Novo Token</button>
  </div>
  <p style="color:var(--muted);font-size:13px;padding:0 20px 10px;">Tokens são usados na página <code>/admin/setup.php</code> para criar novos administradores.</p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Token</th><th>Status</th><th>Criado por</th><th>Usado por</th><th>Data</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach($tokens as $t): ?>
        <tr>
          <td class="mono font-bold"><?=htmlspecialchars($t['token'])?></td>
          <td>
            <?php if($t['used']): ?>
              <span class="badge badge-red">Usado</span>
            <?php else: ?>
              <span class="badge badge-green">Disponível</span>
            <?php endif; ?>
          </td>
          <td class="text-sm"><?=htmlspecialchars($t['creator_email'] ? $t['creator_email'] : 'Sistema')?></td>
          <td class="text-sm"><?=htmlspecialchars($t['used_by_email'] ? $t['used_by_email'] : '—')?></td>
          <td class="text-sm text-muted"><?=date('d/m/Y H:i', strtotime($t['created_at']))?></td>
          <td>
            <form method="POST" action="tokens.php" style="display:inline" onsubmit="return confirm('Deletar este token?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?=$t['id']?>">
              <button class="btn btn-danger btn-sm" type="submit">Deletar</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($tokens)): ?>
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">Nenhum token criado.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Criar Token -->
<div class="modal-backdrop" id="modalToken">
  <div class="modal-box">
    <div class="modal-header"><span class="modal-title">Novo Token</span><button class="modal-close" onclick="closeModal('modalToken')">✕</button></div>
    <form method="POST" action="tokens.php">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Token (deixe vazio para gerar automaticamente)</label>
          <input type="text" name="token" class="form-control" placeholder="Ex: MEU_TOKEN_2024">
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary" type="submit">Criar Token</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
