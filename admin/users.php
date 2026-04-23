<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();
$pageTitle  = 'Usuários';
$activePage = 'users';
$db  = getDB();
$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'create') {
        $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $name  = trim(isset($_POST['name']) ? $_POST['name'] : '');
        $pass  = trim(isset($_POST['password']) ? $_POST['password'] : '');
        $role  = isset($_POST['role']) && $_POST['role'] === 'admin' ? 'admin' : 'user';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'E-mail inválido.'; $msgType = 'danger';
        } elseif (strlen($pass) < 8) {
            $msg = 'Senha mínimo 8 caracteres.'; $msgType = 'danger';
        } else {
            try {
                $check = $db->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    $msg = 'E-mail já cadastrado.'; $msgType = 'danger';
                } else {
                    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
                    $st = $db->prepare("INSERT INTO users (email, password, name, role) VALUES (?,?,?,?)");
                    $st->execute([$email, $hash, $name, $role]);
                    $msg = 'Usuário criado com sucesso!'; $msgType = 'success';
                }
            } catch (Exception $e) {
                $msg = 'Erro ao criar: ' . $e->getMessage(); $msgType = 'danger';
            }
        }
    }

    if ($action === 'edit') {
        $id    = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $name  = trim(isset($_POST['name']) ? $_POST['name'] : '');
        $role  = isset($_POST['role']) && $_POST['role'] === 'admin' ? 'admin' : 'user';
        $active = isset($_POST['active']) ? 1 : 0;
        $pass  = trim(isset($_POST['password']) ? $_POST['password'] : '');

        try {
            if ($pass && strlen($pass) >= 8) {
                $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
                $st = $db->prepare("UPDATE users SET email=?, name=?, role=?, active=?, password=? WHERE id=?");
                $st->execute([$email, $name, $role, $active, $hash, $id]);
            } else {
                $st = $db->prepare("UPDATE users SET email=?, name=?, role=?, active=? WHERE id=?");
                $st->execute([$email, $name, $role, $active, $id]);
            }
            $msg = 'Usuário atualizado!'; $msgType = 'success';
        } catch (Exception $e) {
            $msg = 'Erro ao atualizar: ' . $e->getMessage(); $msgType = 'danger';
        }
    }

    if ($action === 'delete') {
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $user = currentUser();
        if ($id == $user['id']) {
            $msg = 'Você não pode deletar a si mesmo.'; $msgType = 'danger';
        } else {
            try {
                $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
                $msg = 'Usuário deletado!'; $msgType = 'success';
            } catch (Exception $e) {
                $msg = 'Erro ao deletar: ' . $e->getMessage(); $msgType = 'danger';
            }
        }
    }

    // PRG pattern
    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $msgType;
    header('Location: /admin/users.php');
    exit;
}

// Flash messages
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$users = [];
try {
    $users = $db->query("SELECT * FROM users ORDER BY role DESC, name ASC")->fetchAll();
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<div class="card mb-4">
  <div class="card-header">
    <span class="card-title">Gerenciar Usuários</span>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalCreateUser')">+ Novo Usuário</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nome</th><th>E-mail</th><th>Tipo</th><th>Status</th><th>Criado em</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach($users as $u): ?>
        <tr>
          <td class="font-bold"><?=htmlspecialchars($u['name'])?></td>
          <td class="mono text-sm"><?=htmlspecialchars($u['email'])?></td>
          <td>
            <?php if($u['role']==='admin'): ?>
              <span class="badge badge-purple">Admin</span>
            <?php else: ?>
              <span class="badge badge-blue">Usuário</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if($u['active']): ?>
              <span class="badge badge-green">Ativo</span>
            <?php else: ?>
              <span class="badge badge-red">Inativo</span>
            <?php endif; ?>
          </td>
          <td class="text-sm text-muted"><?=date('d/m/Y H:i', strtotime($u['created_at']))?></td>
          <td>
            <button class="btn btn-secondary btn-sm" onclick='editUser(<?=json_encode($u, JSON_HEX_APOS|JSON_HEX_QUOT)?>)'>Editar</button>
            <?php if($u['id'] != currentUser()['id']): ?>
            <form method="POST" action="users.php" style="display:inline" onsubmit="return confirm('Deletar este usuário?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?=$u['id']?>">
              <button class="btn btn-danger btn-sm" type="submit">Deletar</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($users)):?><tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">Nenhum usuário.</td></tr><?php endif;?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Criar -->
<div class="modal-backdrop" id="modalCreateUser">
  <div class="modal-box">
    <div class="modal-header"><span class="modal-title">Novo Usuário</span><button class="modal-close" onclick="closeModal('modalCreateUser')">✕</button></div>
    <form method="POST" action="users.php">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Nome</label>
          <input type="text" name="name" required class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">E-mail</label>
          <input type="email" name="email" required class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Senha (mín 8 chars)</label>
          <input type="password" name="password" required minlength="8" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Tipo</label>
          <select name="role" class="form-control">
            <option value="user">Usuário Normal</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary" type="submit">Criar Usuário</button></div>
    </form>
  </div>
</div>

<!-- Modal Editar -->
<div class="modal-backdrop" id="modalEditUser">
  <div class="modal-box">
    <div class="modal-header"><span class="modal-title">Editar Usuário</span><button class="modal-close" onclick="closeModal('modalEditUser')">✕</button></div>
    <form method="POST" action="users.php">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="euId">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Nome</label>
          <input type="text" name="name" id="euName" required class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">E-mail</label>
          <input type="email" name="email" id="euEmail" required class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Nova Senha (deixe vazio para manter)</label>
          <input type="password" name="password" minlength="8" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Tipo</label>
          <select name="role" id="euRole" class="form-control">
            <option value="user">Usuário Normal</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" style="display:flex;align-items:center;gap:8px;cursor:pointer;">
            <input type="checkbox" name="active" id="euActive" value="1" style="width:16px;height:16px;accent-color:var(--accent);"> Ativo
          </label>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-primary" type="submit">Salvar</button></div>
    </form>
  </div>
</div>

<script>
function editUser(u) {
    document.getElementById('euId').value = u.id;
    document.getElementById('euName').value = u.name || '';
    document.getElementById('euEmail').value = u.email || '';
    document.getElementById('euRole').value = u.role || 'user';
    document.getElementById('euActive').checked = (u.active == 1);
    openModal('modalEditUser');
}
</script>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
