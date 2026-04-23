<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle  = 'Métricas';
$activePage = 'stats';
$db = getDB();

$uid = getUserId();
$admin = isAdmin();

$domainId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$domain = null;
$stats = [];

// Load domains for selector (filtered by user)
$allDomains = [];
try {
    if ($admin) {
        $allDomains = $db->query("SELECT id, name FROM domains WHERE active=1 ORDER BY name")->fetchAll();
    } else {
        $st = $db->prepare("SELECT id, name FROM domains WHERE active=1 AND user_id = ? ORDER BY name");
        $st->execute([$uid]);
        $allDomains = $st->fetchAll();
    }
} catch (Exception $e) {}

if ($domainId > 0) {
    try {
        if ($admin) {
            $st = $db->prepare("SELECT * FROM domains WHERE id = ?");
            $st->execute([$domainId]);
        } else {
            $st = $db->prepare("SELECT * FROM domains WHERE id = ? AND user_id = ?");
            $st->execute([$domainId, $uid]);
        }
        $domain = $st->fetch();
    } catch (Exception $e) {}
}

// Stats
$totalAccess = $realCount = $safeCount = $blockedCount = $fbCount = 0;
$byDevice = $byOs = $byCountry = $daily = [];

if ($domain) {
    try {
        $st = $db->prepare("SELECT COUNT(*) FROM access_logs WHERE domain_id = ?");
        $st->execute([$domainId]);
        $totalAccess = (int)$st->fetchColumn();
    } catch (Exception $e) {}

    try {
        $st = $db->prepare("SELECT 
            SUM(CASE WHEN destination='real' THEN 1 ELSE 0 END) AS real_c,
            SUM(CASE WHEN destination='safe' THEN 1 ELSE 0 END) AS safe_c,
            SUM(CASE WHEN destination='blocked' THEN 1 ELSE 0 END) AS blocked_c,
            SUM(CASE WHEN is_fb_library=1 THEN 1 ELSE 0 END) AS fb_c
            FROM access_logs WHERE domain_id = ?");
        $st->execute([$domainId]);
        $row = $st->fetch();
        if ($row) {
            $realCount    = (int)($row['real_c'] ?: 0);
            $safeCount    = (int)($row['safe_c'] ?: 0);
            $blockedCount = (int)($row['blocked_c'] ?: 0);
            $fbCount      = (int)($row['fb_c'] ?: 0);
        }
    } catch (Exception $e) {}

    try {
        $st = $db->prepare("SELECT device_type, COUNT(*) AS total FROM access_logs WHERE domain_id = ? GROUP BY device_type ORDER BY total DESC");
        $st->execute([$domainId]);
        $byDevice = $st->fetchAll();
    } catch (Exception $e) { $byDevice = []; }

    try {
        $st = $db->prepare("SELECT os_type, COUNT(*) AS total FROM access_logs WHERE domain_id = ? GROUP BY os_type ORDER BY total DESC");
        $st->execute([$domainId]);
        $byOs = $st->fetchAll();
    } catch (Exception $e) { $byOs = []; }

    try {
        $st = $db->prepare("SELECT country_code, COUNT(*) AS total FROM access_logs WHERE domain_id = ? GROUP BY country_code ORDER BY total DESC LIMIT 10");
        $st->execute([$domainId]);
        $byCountry = $st->fetchAll();
    } catch (Exception $e) { $byCountry = []; }

    try {
        $st = $db->prepare("SELECT DATE(accessed_at) AS day, 
            SUM(CASE WHEN destination='real' THEN 1 ELSE 0 END) AS real_c,
            SUM(CASE WHEN destination='safe' THEN 1 ELSE 0 END) AS safe_c,
            COUNT(*) AS total
            FROM access_logs WHERE domain_id = ? AND accessed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(accessed_at) ORDER BY day");
        $st->execute([$domainId]);
        $daily = $st->fetchAll();
    } catch (Exception $e) { $daily = []; }
}

require_once __DIR__ . '/layout_top.php';
?>

<!-- Domain selector -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" action="domain_stats.php" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <label style="margin:0;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);white-space:nowrap;">Campanha:</label>
      <select name="id" class="form-select" style="max-width:320px;" onchange="this.form.submit()">
        <option value="">— Selecione uma campanha —</option>
        <?php foreach($allDomains as $d): ?>
          <option value="<?=$d['id']?>" <?=$d['id']==$domainId?'selected':''?>><?=htmlspecialchars($d['name'])?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>

<?php if(!$domain && $domainId > 0): ?>
<div class="alert alert-danger mb-3">Campanha não encontrada ou sem permissão.</div>
<?php elseif(!$domain): ?>
<div class="card"><div class="card-body" style="text-align:center;padding:40px;color:var(--muted);">Selecione uma campanha para ver as métricas.</div></div>
<?php else: ?>

<div class="stat-grid stat-grid-4 mb-4">
  <div class="stat-card">
    <div class="sc-label">Total Acessos</div>
    <div class="sc-value c-purple"><?=number_format($totalAccess)?></div>
  </div>
  <div class="stat-card">
    <div class="sc-label">Funil Real</div>
    <div class="sc-value c-green"><?=number_format($realCount)?></div>
  </div>
  <div class="stat-card">
    <div class="sc-label">Isca (Safe)</div>
    <div class="sc-value c-yellow"><?=number_format($safeCount)?></div>
  </div>
  <div class="stat-card">
    <div class="sc-label">FB Library</div>
    <div class="sc-value c-red"><?=number_format($fbCount)?></div>
  </div>
</div>

<div class="grid-2 mb-4">
  <div class="card">
    <div class="card-header"><span class="card-title">Por Dispositivo</span></div>
    <div class="card-body" style="padding-top:0">
      <table>
        <?php foreach($byDevice as $bd): ?>
        <tr>
          <td class="text-sm"><?=htmlspecialchars($bd['device_type'])?></td>
          <td><span class="badge badge-blue"><?=number_format($bd['total'])?></span></td>
          <td class="text-xs text-muted"><?=$totalAccess>0?round(($bd['total']/$totalAccess)*100):0?>%</td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($byDevice)): ?><tr><td colspan="3" class="text-muted" style="text-align:center;padding:16px;">Sem dados</td></tr><?php endif; ?>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title">Por Sistema Operacional</span></div>
    <div class="card-body" style="padding-top:0">
      <table>
        <?php foreach($byOs as $bo): ?>
        <tr>
          <td class="text-sm"><?=htmlspecialchars($bo['os_type'])?></td>
          <td><span class="badge badge-purple"><?=number_format($bo['total'])?></span></td>
          <td class="text-xs text-muted"><?=$totalAccess>0?round(($bo['total']/$totalAccess)*100):0?>%</td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($byOs)): ?><tr><td colspan="3" class="text-muted" style="text-align:center;padding:16px;">Sem dados</td></tr><?php endif; ?>
      </table>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header"><span class="card-title">Top Países</span></div>
  <div class="card-body" style="padding-top:0">
    <table>
      <thead><tr><th>País</th><th>Acessos</th><th>%</th></tr></thead>
      <tbody>
        <?php foreach($byCountry as $bc): ?>
        <tr>
          <td class="font-bold"><?=htmlspecialchars($bc['country_code'])?></td>
          <td><?=number_format($bc['total'])?></td>
          <td class="text-muted"><?=$totalAccess>0?round(($bc['total']/$totalAccess)*100):0?>%</td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($byCountry)): ?><tr><td colspan="3" class="text-muted" style="text-align:center;padding:16px;">Sem dados</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if(!empty($daily)): ?>
<div class="card mb-4">
  <div class="card-header"><span class="card-title">Últimos 7 dias</span></div>
  <div class="card-body" style="padding-top:0">
    <?php $maxD = max(array_column($daily, 'total')); $maxD = $maxD > 0 ? $maxD : 1; ?>
    <div class="bar-chart">
      <?php foreach($daily as $dd):
        $h = max(4, round(($dd['total']/$maxD)*100)); ?>
        <div class="bar-col">
          <div class="bar-val"><?=$dd['total']?></div>
          <div class="bar" style="height:<?=$h?>px;"></div>
          <div class="bar-label"><?=date('d/m', strtotime($dd['day']))?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
