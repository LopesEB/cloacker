<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
$siteLogo = getSiteLogo();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CloakerPro — <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/assets/style.css?v=9">
</head>
<body>

<!-- Mobile hamburger -->
<button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir menu">☰</button>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <?php if($siteLogo): ?>
      <img src="<?=htmlspecialchars($siteLogo)?>" alt="Logo" style="width:32px;height:32px;border-radius:8px;object-fit:cover;" loading="eager">
    <?php else: ?>
      <div class="logo-mark">🛡</div>
    <?php endif; ?>
    <div class="logo-name">Cloaker<span>Pro</span></div>
  </div>

  <nav id="mainNav">
    <div class="nav-group-label">Principal</div>
    <a href="/admin/index.php" class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>">
      <span class="ni">📊</span> Dashboard
    </a>

    <div class="nav-group-label">Gestão</div>
    <a href="/admin/domains.php" class="nav-item <?= ($activePage??'')==='domains'?'active':'' ?>">
      <span class="ni">🌐</span> Campanhas
    </a>
    <a href="/admin/links.php" class="nav-item <?= ($activePage??'')==='links'?'active':'' ?>">
      <span class="ni">🔗</span> Links
    </a>
    <a href="/admin/blocked.php" class="nav-item <?= ($activePage??'')==='blocked'?'active':'' ?>">
      <span class="ni">🚫</span> IPs Bloqueados
    </a>

    <div class="nav-group-label">Análise</div>
    <a href="/admin/logs.php" class="nav-item <?= ($activePage??'')==='logs'?'active':'' ?>">
      <span class="ni">📋</span> Logs
    </a>
    <a href="/admin/domain_stats.php" class="nav-item <?= ($activePage??'')==='stats'?'active':'' ?>">
      <span class="ni">📈</span> Métricas
    </a>

    <div class="nav-group-label">Ferramentas</div>
    <a href="/admin/ad_transformer.php" class="nav-item <?= ($activePage??'')==='ad_transformer'?'active':'' ?>">
      <span class="ni">🔥</span> AD Transformer
    </a>

    <?php if(!isAdmin()): ?>
    <div class="nav-group-label">Minha Conta</div>
    <a href="/admin/subscription.php" class="nav-item <?= ($activePage??'')==='subscription'?'active':'' ?>">
      <span class="ni">💳</span> Assinatura
    </a>
    <a href="/admin/invoices.php" class="nav-item <?= ($activePage??'')==='invoices'?'active':'' ?>">
      <span class="ni">📄</span> Faturas
    </a>
    <?php endif; ?>
    
    <div class="nav-group-label">Sistema</div>
    <a href="/admin/settings.php" class="nav-item <?= ($activePage??'')==='settings'?'active':'' ?>">
      <span class="ni">⚙️</span> Configurações
    </a>
    
    <?php if(isAdmin()): ?>
    <div class="nav-group-label">SaaS Admin</div>
    <a href="/admin/customers.php" class="nav-item <?= ($activePage??'')==='customers'?'active':'' ?>">
      <span class="ni">👥</span> Clientes
    </a>
    <a href="/admin/plans.php" class="nav-item <?= ($activePage??'')==='plans'?'active':'' ?>">
      <span class="ni">📦</span> Planos
    </a>
    <a href="/admin/invoices-admin.php" class="nav-item <?= ($activePage??'')==='invoices-admin'?'active':'' ?>">
      <span class="ni">💰</span> Faturamento
    </a>
    <a href="/admin/users.php" class="nav-item <?= ($activePage??'')==='users'?'active':'' ?>">
      <span class="ni">👤</span> Usuários
    </a>
    <a href="/admin/tokens.php" class="nav-item <?= ($activePage??'')==='tokens'?'active':'' ?>">
      <span class="ni">🔑</span> Tokens
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="/admin/logout.php" onclick="return confirm('Deseja sair do sistema?')">
      <span>↩</span>
      <span><?=htmlspecialchars($user['name'] ? $user['name'] : $user['email'])?></span>
    </a>
  </div>
</aside>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <span class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></span>
      <span class="topbar-sub">// cloakerpro v8</span>
    </div>
    <div class="topbar-right">
      <div class="topbar-user">
        <div class="avatar"><?= strtoupper(substr($user['name'] ? $user['name'] : $user['email'], 0, 1)) ?></div>
        <span><?= htmlspecialchars($user['name'] ? $user['name'] : $user['email']) ?></span>
        <?php if(isAdmin()): ?>
          <span style="background:rgba(109,40,217,.25);color:var(--accent3);padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700;letter-spacing:.5px;">ADMIN</span>
        <?php endif; ?>
      </div>
      <a href="/admin/logout.php" class="btn btn-secondary btn-sm" onclick="return confirm('Deseja sair?')">Sair</a>
    </div>
  </header>
  <div class="page">
