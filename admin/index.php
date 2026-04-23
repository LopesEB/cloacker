<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$db = getDB();

$uid = getUserId();
$admin = isAdmin();
$today = date('Y-m-d');

// Helper: add user filter to queries
// For admin: no filter. For user: filter by domains.user_id via subquery
function userDomainIds($db, $uid, $admin) {
    if ($admin) return null; // no filter needed
    $st = $db->prepare("SELECT id FROM domains WHERE user_id = ?");
    $st->execute([$uid]);
    return array_column($st->fetchAll(), 'id');
}

$domainIds = userDomainIds($db, $uid, $admin);
$hasDomains = $admin || !empty($domainIds);

// Build WHERE clause for access_logs
function domainFilter($domainIds, $admin, $prefix = '') {
    if ($admin) return '';
    if (empty($domainIds)) return " AND {$prefix}domain_id = -1"; // no results
    $ids = implode(',', array_map('intval', $domainIds));
    return " AND {$prefix}domain_id IN ({$ids})";
}

$df = domainFilter($domainIds, $admin);

// Stats
try {
    if ($admin) {
        $totalLinks = (int)$db->query("SELECT COUNT(*) FROM links WHERE active=1")->fetchColumn();
    } else {
        $st = $db->prepare("SELECT COUNT(*) FROM links WHERE active=1 AND user_id = ?");
        $st->execute([$uid]);
        $totalLinks = (int)$st->fetchColumn();
    }
} catch (Exception $e) { $totalLinks = 0; }

try {
    if ($admin) {
        $totalDomains = (int)$db->query("SELECT COUNT(*) FROM domains WHERE active=1")->fetchColumn();
    } else {
        $st = $db->prepare("SELECT COUNT(*) FROM domains WHERE active=1 AND user_id = ?");
        $st->execute([$uid]);
        $totalDomains = (int)$st->fetchColumn();
    }
} catch (Exception $e) { $totalDomains = 0; }

try {
    if ($admin) {
        $totalBlocked = (int)$db->query("SELECT COUNT(*) FROM blocked_ips")->fetchColumn();
    } else {
        if (!empty($domainIds)) {
            $ids = implode(',', array_map('intval', $domainIds));
            $totalBlocked = (int)$db->query("SELECT COUNT(*) FROM blocked_ips WHERE domain_id IN ({$ids}) OR domain_id IS NULL")->fetchColumn();
        } else {
            $totalBlocked = 0;
        }
    }
} catch (Exception $e) { $totalBlocked = 0; }

try {
    $totalToday = (int)$db->query("SELECT COUNT(*) FROM access_logs WHERE DATE(accessed_at)='{$today}'{$df}")->fetchColumn();
    $realToday  = (int)$db->query("SELECT COUNT(*) FROM access_logs WHERE destination='real' AND DATE(accessed_at)='{$today}'{$df}")->fetchColumn();
    $safeToday  = (int)$db->query("SELECT COUNT(*) FROM access_logs WHERE destination='safe' AND DATE(accessed_at)='{$today}'{$df}")->fetchColumn();
    $fbToday    = (int)$db->query("SELECT COUNT(*) FROM access_logs WHERE is_fb_library=1 AND DATE(accessed_at)='{$today}'{$df}")->fetchColumn();
} catch (Exception $e) {
    $totalToday = $realToday = $safeToday = $fbToday = 0;
}

// 7 dias gráfico
$days = [];
try {
    for ($i=6;$i>=0;$i--) {
        $dateStr = date('Y-m-d', strtotime("-{$i} days"));
        $count = (int)$db->query("SELECT COUNT(*) FROM access_logs WHERE DATE(accessed_at)='{$dateStr}' AND destination='real'{$df}")->fetchColumn();
        $days[] = ['label' => date('d/m', strtotime("-{$i} days")), 'v' => $count];
    }
} catch (Exception $e) {
    for ($i=6;$i>=0;$i--) {
        $days[] = ['label' => date('d/m', strtotime("-{$i} days")), 'v' => 0];
    }
}
$vals = array_column($days, 'v');
$maxV = !empty($vals) ? max(max($vals), 1) : 1;

// Top campanhas hoje
$topDomains = [];
try {
    if ($admin) {
        $topDomains = $db->query("
          SELECT d.name, COUNT(a.id) AS total,
            SUM(CASE WHEN a.destination='real' THEN 1 ELSE 0 END) AS real_c,
            SUM(CASE WHEN a.destination='safe' THEN 1 ELSE 0 END) AS safe_c
          FROM access_logs a JOIN domains d ON d.id=a.domain_id
          WHERE DATE(a.accessed_at)='{$today}'
          GROUP BY a.domain_id ORDER BY total DESC LIMIT 5
        ")->fetchAll();
    } else {
        $ids = !empty($domainIds) ? implode(',', array_map('intval', $domainIds)) : '-1';
        $topDomains = $db->query("
          SELECT d.name, COUNT(a.id) AS total,
            SUM(CASE WHEN a.destination='real' THEN 1 ELSE 0 END) AS real_c,
            SUM(CASE WHEN a.destination='safe' THEN 1 ELSE 0 END) AS safe_c
          FROM access_logs a JOIN domains d ON d.id=a.domain_id
          WHERE DATE(a.accessed_at)='{$today}' AND a.domain_id IN ({$ids})
          GROUP BY a.domain_id ORDER BY total DESC LIMIT 5
        ")->fetchAll();
    }
} catch (Exception $e) {}

// Últimos logs
$logs = [];
try {
    if ($admin) {
        $logs = $db->query("SELECT l.*, d.name AS dn FROM access_logs l LEFT JOIN domains d ON d.id=l.domain_id ORDER BY l.accessed_at DESC LIMIT 8")->fetchAll();
    } else {
        $ids = !empty($domainIds) ? implode(',', array_map('intval', $domainIds)) : '-1';
        $logs = $db->query("SELECT l.*, d.name AS dn FROM access_logs l LEFT JOIN domains d ON d.id=l.domain_id WHERE l.domain_id IN ({$ids}) ORDER BY l.accessed_at DESC LIMIT 8")->fetchAll();
    }
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<div class="stat-grid stat-grid-4 mb-4">
  <div class="stat-card">
    <div class="sc-label">Acessos Hoje</div>
    <div class="sc-value c-purple"><?=number_format($totalToday)?></div>
    <div class="sc-sub">total de visitas</div>
  </div>
  <div class="stat-card">
    <div class="sc-label">Chegaram ao Funil</div>
    <div class="sc-value c-green"><?=number_format($realToday)?></div>
    <div class="sc-sub">visitantes aprovados</div>
  </div>
  <div class="stat-card">
    <div class="sc-label">Interceptados</div>
    <div class="sc-value c-red"><?=number_format($safeToday)?></div>
    <div class="sc-sub">mandados para isca</div>
  </div>
  <div class="stat-card">
    <div class="sc-label">FB Library</div>
    <div class="sc-value c-red"><?=number_format($fbToday)?></div>
    <div class="sc-sub">tentativas hoje</div>
  </div>
</div>

<div class="grid-2 mb-4">
  <div class="card">
    <div class="card-header mb-3"><span class="card-title">Funil Real — 7 dias</span></div>
    <div class="card-body" style="padding-top:0">
      <div class="bar-chart">
        <?php foreach($days as $d):
          $h=max(4,round(($d['v']/$maxV)*100));?>
          <div class="bar-col">
            <div class="bar-val"><?=$d['v']?></div>
            <div class="bar" style="height:<?=$h?>px;"></div>
            <div class="bar-label"><?=$d['label']?></div>
          </div>
        <?php endforeach;?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header mb-3"><span class="card-title">Status do Sistema</span></div>
    <div class="card-body" style="padding-top:0">
      <table>
        <tr><td class="text-muted text-sm">Links ativos</td><td><span class="badge badge-purple"><?=$totalLinks?></span></td></tr>
        <tr><td class="text-muted text-sm">Campanhas ativas</td><td><span class="badge badge-blue"><?=$totalDomains?></span></td></tr>
        <tr><td class="text-muted text-sm">IPs bloqueados</td><td><span class="badge badge-red"><?=$totalBlocked?></span></td></tr>
        <tr><td class="text-muted text-sm">Taxa de proteção hoje</td>
          <td><span class="badge badge-yellow"><?=$totalToday>0?round(($safeToday/$totalToday)*100):0?>%</span></td></tr>
      </table>
    </div>
  </div>
</div>

<?php if(!empty($topDomains)):?>
<div class="card mb-4">
  <div class="card-header mb-3"><span class="card-title">Top Campanhas Hoje</span></div>
  <div class="card-body" style="padding-top:0">
    <table>
      <thead><tr><th>Campanha</th><th>Acessos</th><th>Funil Real</th><th>Isca</th><th>Taxa aprovação</th></tr></thead>
      <tbody>
        <?php foreach($topDomains as $td):
          $taxa=$td['total']>0?round(($td['real_c']/$td['total'])*100):0;?>
          <tr>
            <td class="font-bold"><?=htmlspecialchars($td['name'])?></td>
            <td><?=number_format($td['total'])?></td>
            <td><span class="badge badge-green"><?=number_format($td['real_c'])?></span></td>
            <td><span class="badge badge-red"><?=number_format($td['safe_c'])?></span></td>
            <td>
              <div style="display:flex;align-items:center;gap:8px;">
                <div class="progress" style="width:80px;"><div class="progress-bar <?=$taxa>50?'green':'red'?>" style="width:<?=$taxa?>%"></div></div>
                <span class="text-xs text-muted"><?=$taxa?>%</span>
              </div>
            </td>
          </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div>
<?php endif;?>

<div class="card">
  <div class="card-header" style="padding-bottom:12px;">
    <span class="card-title">Últimos Acessos</span>
    <a href="logs.php" class="btn btn-secondary btn-sm">Ver todos</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Hora</th><th>IP</th><th>Campanha</th><th>OS</th><th>Device</th><th>FB</th><th>Destino</th></tr></thead>
      <tbody>
        <?php foreach($logs as $l):?>
        <tr>
          <td class="mono text-xs text-muted"><?=date('H:i:s',strtotime($l['accessed_at']))?></td>
          <td class="mono text-xs"><?=htmlspecialchars(isset($l['ip']) ? $l['ip'] : '-')?></td>
          <td class="text-sm"><?=htmlspecialchars(isset($l['dn']) ? $l['dn'] : '-')?></td>
          <td><span class="badge badge-gray text-xs"><?=htmlspecialchars(isset($l['os_type']) ? $l['os_type'] : '-')?></span></td>
          <td>
            <?php $dt = isset($l['device_type']) ? $l['device_type'] : ''; ?>
            <?php if($dt==='mobile'):?><span class="badge badge-green">📱</span>
            <?php elseif($dt==='desktop'):?><span class="badge badge-red">💻</span>
            <?php else:?><span class="badge badge-gray">❓</span><?php endif;?>
          </td>
          <td><?=(!empty($l['is_fb_library']))?'<span class="badge badge-red">FB</span>':'<span class="text-muted text-xs">—</span>'?></td>
          <td>
            <?php $dest = isset($l['destination']) ? $l['destination'] : ''; ?>
            <?php if($dest==='real'):?><span class="badge badge-green">✅ real</span>
            <?php elseif($dest==='blocked'):?><span class="badge badge-red">🚫</span>
            <?php else:?><span class="badge badge-yellow">🎭 isca</span><?php endif;?>
          </td>
        </tr>
        <?php endforeach;?>
        <?php if(empty($logs)):?><tr><td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">Nenhum acesso ainda.</td></tr><?php endif;?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
