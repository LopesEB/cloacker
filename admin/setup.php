<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/../helpers/functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
$done = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $pass  = trim(isset($_POST['password']) ? $_POST['password'] : '');
    $token = trim(isset($_POST['token']) ? $_POST['token'] : '');

    if (empty($token)) {
        $error = 'Token obrigatório.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'E-mail inválido.';
    } elseif (strlen($pass) < 8) {
        $error = 'Senha mínimo 8 caracteres.';
    } else {
        try {
            $db = getDB();
            // Check token
            $st = $db->prepare("SELECT * FROM setup_tokens WHERE token = ? AND used = 0 LIMIT 1");
            $st->execute([$token]);
            $tokenRow = $st->fetch();

            if (!$tokenRow) {
                $error = 'Token inválido ou já utilizado.';
            } else {
                // Check if email already exists
                $st2 = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $st2->execute([$email]);
                if ($st2->fetch()) {
                    $error = 'Este e-mail já está cadastrado.';
                } else {
                    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
                    $db->prepare("INSERT INTO users (email, password, name, role, active) VALUES (?, ?, ?, 'admin', 1)")
                       ->execute([$email, $hash, explode('@', $email)[0]]);
                    $newUserId = $db->lastInsertId();

                    // Mark token as used
                    $db->prepare("UPDATE setup_tokens SET used = 1, used_by = ? WHERE id = ?")
                       ->execute([$newUserId, $tokenRow['id']]);

                    $done = true;
                }
            }
        } catch (Exception $e) {
            $error = 'Erro no banco de dados: ' . $e->getMessage();
        }
    }
}
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup — CloakerPro</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
<style>*{box-sizing:border-box;margin:0;padding:0}body{background:#0d0d14;color:#e2e8f0;font-family:'DM Sans',sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh}.card{background:#13131e;border:1px solid #22223a;border-radius:14px;padding:36px 32px;width:100%;max-width:400px}h1{font-size:20px;font-weight:700;margin-bottom:8px}p{color:#6b7280;font-size:13px;margin-bottom:24px}label{display:block;font-size:11px;font-weight:600;letter-spacing:.8px;text-transform:uppercase;color:#6b7280;margin-bottom:6px}input{width:100%;padding:10px 13px;background:#0d0d14;border:1px solid #22223a;border-radius:7px;color:#e2e8f0;font-size:14px;outline:none;margin-bottom:14px}input:focus{border-color:#8b5cf6}.btn{width:100%;padding:11px;background:#6d28d9;color:#fff;border:none;border-radius:7px;font-size:14px;font-weight:700;cursor:pointer}.err{background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.25);color:#ef4444;padding:10px;border-radius:7px;margin-bottom:14px;font-size:13px}.ok{background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.25);color:#10b981;padding:16px;border-radius:7px;text-align:center}</style>
</head><body><div class="card">
<?php if($done):?>
<div class="ok">✅ Admin criado com sucesso!<br><br><a href="login.php" style="color:#a78bfa;">Ir para o login →</a></div>
<?php else:?>
<h1>🛡 Setup Inicial</h1><p>// crie um usuário administrador</p>
<?php if($error):?><div class="err">⚠ <?=htmlspecialchars($error)?></div><?php endif;?>
<form method="POST" action="setup.php">
<label>Token</label><input type="text" name="token" placeholder="Cole o token de setup">
<label>E-mail</label><input type="email" name="email" placeholder="admin@exemplo.com">
<label>Senha</label><input type="password" name="password" placeholder="Mínimo 8 caracteres">
<button class="btn" type="submit">Configurar →</button>
</form>
<?php endif;?>
</div></body></html>
