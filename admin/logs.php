<?php
ini_set('display_errors', 0);
error_reporting(0);
require_once __DIR__ . '/../helpers/functions.php';
requireLogin();
$pageTitle  = 'Logs de Acesso';
$activePage = 'logs';
$db  = getDB();

$uid   = getUserId();
$admin = isAdmin();

$page    = max(1, (int)(isset($_GET['p']) ? $_GET['p'] : 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;

// Filters
$filterDest    = isset($_GET['dest'])    ? $_GET['dest']    : '';
$filterDate    = isset($_GET['date'])    ? $_GET['date']    : '';
$filterDomain  = isset($_GET['domain'])  ? (int)$_GET['domain']  : 0;

$total = 0;
$logs  = [];

// Build extra WHERE
$extraWhere  = '';
$extraParams = [];

if (in_array($filterDest, ['real','safe','blocked'])) {
    $extraWhere  .= " AND l.destination = ?";
    $extraParams[] = $filterDest;
}
if ($filterDate) {
    $extraWhere  .= " AND DATE(l.accessed_at) = ?";
    $extraParams[] = $filterDate;
}

try {
    if ($admin) {
        $domainWhere = $filterDomain > 0 ? " AND l.domain_id = {$filterDomain}" : '';
        $where = "WHERE 1=1{$domainWhere}{$extraWhere}";
        $total = (int)$db->query("SELECT COUNT(*) FROM access_logs l {$where}", $extraParams)->fetchColumn();

        // Use prepared for safety
        $stC = $db->prepare("SELECT COUNT(*) FROM access_logs l {$where}");
        $stC->execute($extraParams);
        $total = (int)$stC->fetchColumn();

        $stL = $db->prepare("SELECT l.*, d.name AS dn FROM access_logs l LEFT JOIN domains d ON d.id=l.domain_id {$where} ORDER BY l.accessed_at DESC LIMIT ? OFFSET ?");
        $stL->execute(array_merge($extraParams, [$perPage, $offset]));
        $logs = $stL->fetchAll();
    } else {
        $stD = $db->prepare("SELECT id FROM domains WHERE user_id = ?");
        $stD->execute([$uid]);
        $domainIds = array_column($stD->fetchAll(), 'id');

        if (!empty($domainIds)) {
            $ids = implode(',', array_map('intval', $domainIds));
            $domainWhere = ($filterDomain > 0 && in_array($filterDomain, $domainIds))
                ? " AND l.domain_id = {$filterDomain}"
                : " AND l.domain_id IN ({$ids})";
            $where = "WHERE 1=1{$domainWhere}{$extraWhere}";

            $stC = $db->prepare("SELECT COUNT(*) FROM access_logs l {$where}");
            $stC->execute($extraParams);
            $total = (int)$stC->fetchColumn();

            $stL = $db->prepare("SELECT l.*, d.name AS dn FROM access_logs l LEFT JOIN domains d ON d.id=l.domain_id {$where} ORDER BY l.accessed_at DESC LIMIT ? OFFSET ?");
            $stL->execute(array_merge($extraParams, [$perPage, $offset]));
            $logs = $stL->fetchAll();
        }
    }
} catch (Exception $e) {}

$totalPages = max(1, ceil($total / $perPage));

// Domains for filter
$filterDomains = [];
try {
    if ($admin) {
        $filterDomains = $db->query("SELECT id, name FROM domains ORDER BY name")->fetchAll();
    } else {
        $st = $db->prepare("SELECT id, name FROM domains WHERE user_id = ? ORDER BY name");
        $st->execute([$uid]);
        $filterDomains = $st->fetchAll();
    }
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" action="logs.php" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <select name="domain" class="form-select" style="max-width:200px;">
        <option value="0">Todas campanhas</option>
        <?php foreach($filterDomains as $fd): ?>
          <option value="<?=$fd['id']?>" <?=$filterDomain==$fd['id']?'selected':''?>><?=htmlspecialchars($fd['name'])?></option>
        <?php endforeach; ?>
      </select>
      <select name="dest" class="form-select" style="max-width:160px;">
        <option value="">Todos destinos</option>
        <option value="real"    <?=$filterDest==='real'?'selected':''?>>✅ Funil Real</option>
        <option value="safe"    <?=$filterDest==='safe'?'selected':''?>>🎭 Isca</option>
        <option value="blocked" <?=$filterDest==='blocked'?'selected':''?>>🚫 Bloqueado</option>
      </select>
      <input type="date" name="date" value="<?=htmlspecialchars($filterDate)?>" class="form-control" style="max-width:160px;">
      <button class="btn btn-primary btn-sm" type="submit">Filtrar</button>
      <?php if($filterDest||$filterDate||$filterDomain): ?>
        <a href="logs.php" class="btn btn-secondary btn-sm">Limpar</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">Logs — <?=number_format($total)?> registros</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Data/Hora</th>
          <th>IP</th>
          <th>País</th>
          <th>Campanha</th>
          <th>OS</th>
          <th>Device</th>
          <th>FB</th>
          <th>Destino</th>
          <th>Motivo</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($logs as $l): ?>
        <tr>
          <td class="mono text-xs text-muted" style="white-space:nowrap;"><?=date('d/m H:i:s', strtotime($l['accessed_at']))?></td>
          <td class="mono text-xs" style="white-space:nowrap;"><?=htmlspecialchars(isset($l['ip']) ? $l['ip'] : '-')?></td>
          <td class="text-xs font-bold"><?=htmlspecialchars(isset($l['country_code']) ? $l['country_code'] : '-')?></td>
          <td class="text-sm"><?=htmlspecialchars(isset($l['dn']) ? $l['dn'] : '-')?></td>
          <td><span class="badge badge-gray"><?=htmlspecialchars(isset($l['os_type']) ? $l['os_type'] : '-')?></span></td>
          <td class="text-xs">
            <?php $dt = isset($l['device_type']) ? $l['device_type'] : ''; ?>
            <?php if($dt==='mobile'):?>    <span class="badge badge-blue">mobile</span>
            <?php elseif($dt==='tablet'):?><span class="badge badge-purple">tablet</span>
            <?php elseif($dt==='desktop'):?><span class="badge badge-gray">desktop</span>
            <?php elseif($dt==='bot'):?>   <span class="badge badge-yellow">bot</span>
            <?php else:?>                  <span class="text-muted">—</span><?php endif;?>
          </td>
          <td><?=(!empty($l['is_fb_library']))?'<span class="badge badge-red">FB</span>':'<span class="text-muted">—</span>'?></td>
          <td>
            <?php $dest = isset($l['destination']) ? $l['destination'] : ''; ?>
            <?php if($dest==='real'):?>    <span class="badge badge-green">real</span>
            <?php elseif($dest==='blocked'):?><span class="badge badge-red">bloqueado</span>
            <?php else:?>                 <span class="badge badge-yellow">isca</span><?php endif;?>
          </td>
          <td class="text-xs text-muted"><?=htmlspecialchars(isset($l['block_reason']) ? $l['block_reason'] : '—')?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($logs)):?>
          <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:32px;">Nenhum log encontrado.</td></tr>
        <?php endif;?>
      </tbody>
    </table>
  </div>

  <?php if($totalPages > 1): ?>
  <div style="padding:16px 20px;display:flex;gap:6px;justify-content:center;align-items:center;border-top:1px solid var(--border);">
    <?php if($page > 1): ?>
      <a href="?p=<?=$page-1?>&dest=<?=urlencode($filterDest)?>&date=<?=urlencode($filterDate)?>&domain=<?=$filterDomain?>" class="btn btn-secondary btn-sm">← Anterior</a>
    <?php endif; ?>
    <span style="padding:5px 12px;color:var(--muted);font-size:13px;">Página <?=$page?> / <?=$totalPages?></span>
    <?php if($page < $totalPages): ?>
      <a href="?p=<?=$page+1?>&dest=<?=urlencode($filterDest)?>&date=<?=urlencode($filterDate)?>&domain=<?=$filterDomain?>" class="btn btn-secondary btn-sm">Próxima →</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
