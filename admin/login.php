<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/../helpers/functions.php';
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
if (!empty($_SESSION['user_id'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $pass  = trim(isset($_POST['password']) ? $_POST['password'] : '');
    if (checkLogin($email, $pass)) {
        header('Location: index.php'); exit;
    }
    $error = 'E-mail ou senha incorretos.';
    sleep(1);
}
$logo = getSiteLogo();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CloakerPro — Login</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{
  background:#0a0a12;
  color:#e2e8f0;
  font-family:'DM Sans',sans-serif;
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  position:relative;
  overflow-x:hidden;
  padding:16px;
}
/* Animated background */
body::before{
  content:'';position:fixed;inset:0;
  background:
    radial-gradient(ellipse 600px 400px at 20% 50%, rgba(109,40,217,.12) 0%, transparent 70%),
    radial-gradient(ellipse 500px 350px at 80% 30%, rgba(139,92,246,.08) 0%, transparent 70%),
    radial-gradient(ellipse 400px 300px at 50% 80%, rgba(59,130,246,.06) 0%, transparent 70%);
  z-index:0;
  animation:bgPulse 8s ease-in-out infinite alternate;
}
@keyframes bgPulse{
  0%{opacity:.6;transform:scale(1)}
  100%{opacity:1;transform:scale(1.05)}
}
/* Grid pattern */
body::after{
  content:'';position:fixed;inset:0;
  background-image:
    linear-gradient(rgba(139,92,246,.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(139,92,246,.03) 1px, transparent 1px);
  background-size:40px 40px;
  z-index:0;
}
.login-container{
  position:relative;z-index:1;
  width:100%;max-width:420px;padding:20px;
}
.login-card{
  background:rgba(19,19,30,.85);
  backdrop-filter:blur(20px);
  border:1px solid rgba(139,92,246,.15);
  border-radius:20px;
  padding:44px 36px 36px;
  box-shadow:
    0 0 0 1px rgba(139,92,246,.05),
    0 20px 60px rgba(0,0,0,.4),
    0 0 100px rgba(109,40,217,.05);
}
.login-logo{
  display:flex;align-items:center;justify-content:center;gap:12px;
  margin-bottom:8px;
}
.login-logo .logo-icon{
  width:44px;height:44px;border-radius:12px;
  background:linear-gradient(135deg,#6d28d9,#8b5cf6);
  display:flex;align-items:center;justify-content:center;
  font-size:20px;
  box-shadow:0 4px 20px rgba(109,40,217,.3);
}
.login-logo .logo-icon img{width:44px;height:44px;border-radius:12px;object-fit:cover;}
.login-logo .logo-text{
  font-family:'Space Grotesk',sans-serif;
  font-size:24px;font-weight:700;letter-spacing:-0.5px;
}
.login-logo .logo-text span{color:#c4b5fd;}
.login-sub{
  text-align:center;font-size:13px;color:#6b7280;
  font-family:'Space Grotesk',monospace;
  margin-bottom:32px;
}
.login-sub::before{content:'// ';}
.form-group{margin-bottom:18px;}
.form-group label{
  display:block;font-size:11px;font-weight:600;
  letter-spacing:1px;text-transform:uppercase;
  color:#8b5cf6;margin-bottom:8px;
}
.form-group input{
  width:100%;padding:12px 16px;
  background:rgba(13,13,20,.8);
  border:1px solid rgba(34,34,58,.8);
  border-radius:10px;color:#e2e8f0;
  font-size:14px;font-family:'DM Sans',sans-serif;
  outline:none;transition:all .2s;
}
.form-group input:focus{
  border-color:#8b5cf6;
  box-shadow:0 0 0 3px rgba(139,92,246,.1);
}
.form-group input::placeholder{color:#4b5563;}
.login-btn{
  width:100%;padding:13px;margin-top:6px;
  background:linear-gradient(135deg,#6d28d9,#7c3aed);
  color:#fff;border:none;border-radius:10px;
  font-size:15px;font-weight:700;cursor:pointer;
  font-family:'DM Sans',sans-serif;
  transition:all .2s;
  box-shadow:0 4px 15px rgba(109,40,217,.3);
}
.login-btn:hover{
  transform:translateY(-1px);
  box-shadow:0 6px 25px rgba(109,40,217,.4);
  background:linear-gradient(135deg,#7c3aed,#8b5cf6);
}
.login-btn:active{transform:translateY(0);}
.login-error{
  background:rgba(239,68,68,.06);
  border:1px solid rgba(239,68,68,.2);
  color:#f87171;padding:12px 16px;
  border-radius:10px;font-size:13px;
  margin-bottom:18px;
  display:flex;align-items:center;gap:8px;
}
.login-footer{
  text-align:center;margin-top:24px;
  font-size:11px;color:#4b5563;
  font-family:'Space Grotesk',monospace;
}
.login-footer a{color:#8b5cf6;text-decoration:none;}
.login-footer a:hover{color:#c4b5fd;}
/* Floating particles */
.particle{
  position:fixed;border-radius:50%;
  background:rgba(139,92,246,.15);
  animation:float linear infinite;
  z-index:0;
}
@keyframes float{
  0%{transform:translateY(100vh) rotate(0deg);opacity:0}
  10%{opacity:1}
  90%{opacity:1}
  100%{transform:translateY(-100vh) rotate(720deg);opacity:0}
}
</style>
</head>
<body>
<!-- Floating particles -->
<div class="particle" style="width:4px;height:4px;left:10%;animation-duration:12s;animation-delay:0s;"></div>
<div class="particle" style="width:6px;height:6px;left:25%;animation-duration:15s;animation-delay:2s;"></div>
<div class="particle" style="width:3px;height:3px;left:45%;animation-duration:10s;animation-delay:4s;"></div>
<div class="particle" style="width:5px;height:5px;left:65%;animation-duration:14s;animation-delay:1s;"></div>
<div class="particle" style="width:4px;height:4px;left:80%;animation-duration:11s;animation-delay:3s;"></div>
<div class="particle" style="width:3px;height:3px;left:90%;animation-duration:13s;animation-delay:5s;"></div>

<div class="login-container">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-icon"><?php if($logo): ?><img src="<?=htmlspecialchars($logo)?>" alt="Logo"><?php else: ?>🛡<?php endif; ?></div>
      <div class="logo-text">Cloaker<span>Pro</span></div>
    </div>
    <div class="login-sub">acesso restrito</div>

    <?php if($error):?>
    <div class="login-error">⚠️ <?=htmlspecialchars($error)?></div>
    <?php endif;?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label>E-mail</label>
        <input type="email" name="email" placeholder="seu@email.com" autocomplete="off" required>
      </div>
      <div class="form-group">
        <label>Senha</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button class="login-btn" type="submit">Entrar →</button>
    </form>

    <div class="login-footer">
      Protegido por <a href="#">CloakerPro</a> v8
    </div>
  </div>
</div>
</body>
</html>
