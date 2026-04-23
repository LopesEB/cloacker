<?php
// Desativa erros em produção (depois de corrigir)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verifica se todos os arquivos necessários existem
$requiredFiles = [
    __DIR__ . '/../helpers/functions.php',
    __DIR__ . '/../helpers/unicode_obfuscator.php',
    __DIR__ . '/../helpers/media_transformer.php',
    __DIR__ . '/../helpers/creative_generator.php',
];

foreach ($requiredFiles as $file) {
    if (!file_exists($file)) {
        die("Erro: Arquivo não encontrado: " . basename($file) . "<br>Caminho: $file");
    }
}

require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/../helpers/unicode_obfuscator.php';
require_once __DIR__ . '/../helpers/media_transformer.php';
require_once __DIR__ . '/../helpers/creative_generator.php';
require_once __DIR__ . '/../helpers/storage_helper.php';

requireLogin();
$pageTitle = 'AD Transformer Pro';
$activePage = 'ad_transformer';

try {
    $db = getDB();
} catch (Exception $e) {
    die("Erro de conexão com banco de dados: " . $e->getMessage());
}

$msg = '';
$msgType = '';
$userId = getUserId();

// ══════════════════════════════════════════════════════════════
// HANDLE ACTIONS
// ══════════════════════════════════════════════════════════════

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // ── ACTION: Criar novo criativo ──
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $type = $_POST['type'] ?? 'image';
        $cdnUrl = trim($_POST['cdn_url'] ?? '');
        $adText = trim($_POST['ad_text'] ?? '');
        $obfuscateText = isset($_POST['obfuscate_text']);
        $intensity = (int)($_POST['intensity'] ?? 5);
        
        // Validações
        if (empty($name) || empty($cdnUrl)) {
            $msg = 'Nome e URL do CDN são obrigatórios!';
            $msgType = 'danger';
        } elseif (empty($_FILES['fake_file']['tmp_name']) || empty($_FILES['real_file']['tmp_name'])) {
            $msg = 'Você precisa fazer upload dos dois arquivos (isca e real)!';
            $msgType = 'danger';
        } else {
            try {
                // Garante que pastas existem
                StorageHelper::ensureDirectories();
                
                // Upload arquivo ISCA (vai para uploads/fake/)
                $fakePath = StorageHelper::saveFakeFile(
                    $_FILES['fake_file']['tmp_name'],
                    $_FILES['fake_file']['name']
                );
                
                if (!$fakePath) {
                    throw new Exception('Erro ao salvar arquivo ISCA');
                }
                
                // Upload arquivo REAL (vai para uploads/real/)
                $realOriginalPath = StorageHelper::saveRealFile(
                    $_FILES['real_file']['tmp_name'],
                    $_FILES['real_file']['name']
                );
                
                if (!$realOriginalPath) {
                    throw new Exception('Erro ao salvar arquivo REAL');
                }
                
                // Transforma arquivo REAL (modifica hash)
                if ($type === 'video') {
                    $realPath = MediaTransformer::transformVideo($realOriginalPath, $intensity);
                } else {
                    $realPath = MediaTransformer::transformImage($realOriginalPath, $intensity);
                }
                
                if (!$realPath) {
                    $realPath = $realOriginalPath; // Fallback
                }
                
                // Move arquivo transformado para pasta real (se não estiver lá)
                $realPath = StorageHelper::moveToRealDir($realPath);
                
                // Obfusca texto se solicitado
                $adTextObfuscated = null;
                if ($obfuscateText && !empty($adText)) {
                    $adTextObfuscated = UnicodeObfuscator::obfuscate($adText, $intensity);
                }
                
                // Salva no banco
                $stmt = $db->prepare("
                    INSERT INTO ad_creatives 
                    (user_id, name, type, fake_file, real_file, ad_text_original, ad_text_obfuscated, cdn_url)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $userId,
                    $name,
                    $type,
                    $fakePath,
                    $realPath,
                    $adText ?: null,
                    $adTextObfuscated,
                    $cdnUrl
                ]);
                
                $creativeId = $db->lastInsertId();
                
                $msg = "Criativo '{$name}' criado com sucesso! ID: {$creativeId}";
                $msgType = 'success';
                
            } catch (Exception $e) {
                $msg = 'Erro ao criar criativo: ' . $e->getMessage();
                $msgType = 'danger';
            }
        }
    }
    
    // ── ACTION: Gerar HTML5 Creative ──
    if ($action === 'generate') {
        $creativeId = (int)($_POST['creative_id'] ?? 0);
        
        try {
            // Busca criativo
            $stmt = $db->prepare("SELECT * FROM ad_creatives WHERE id = ? AND user_id = ?");
            $stmt->execute([$creativeId, $userId]);
            $creative = $stmt->fetch();
            
            if (!$creative) {
                throw new Exception('Criativo não encontrado');
            }
            
            // Gera pacote HTML5
            $result = CreativeGenerator::generate([
                'type' => $creative['type'],
                'fake_file' => $creative['fake_file'],
                'real_file' => $creative['real_file'],
                'cdn_url' => $creative['cdn_url'],
                'ad_text_original' => $creative['ad_text_original'],
                'ad_text_obfuscated' => $creative['ad_text_obfuscated'],
                'creative_id' => $creative['id'],
                'width' => 1080,
                'height' => 1080,
            ]);
            
            if (isset($result['error'])) {
                throw new Exception($result['error']);
            }
            
            // Atualiza banco com caminho do ZIP
            $db->prepare("UPDATE ad_creatives SET html5_package = ? WHERE id = ?")
               ->execute([$result['zip_path'], $creativeId]);
            
            // Redireciona para download
            header('Location: ad_transformer.php?download=' . $creativeId);
            exit;
            
        } catch (Exception $e) {
            $msg = 'Erro ao gerar: ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
    
    // ── ACTION: Deletar ──
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            // Busca arquivos para deletar
            $stmt = $db->prepare("SELECT fake_file, real_file, html5_package FROM ad_creatives WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            $creative = $stmt->fetch();
            
            if ($creative) {
                // Deleta arquivos físicos
                if (file_exists($creative['fake_file'])) unlink($creative['fake_file']);
                if (file_exists($creative['real_file'])) unlink($creative['real_file']);
                if (!empty($creative['html5_package']) && file_exists($creative['html5_package'])) {
                    unlink($creative['html5_package']);
                }
                
                // Deleta do banco
                $db->prepare("DELETE FROM ad_creatives WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
                $db->prepare("DELETE FROM ad_creative_logs WHERE creative_id = ?")->execute([$id]);
                
                $msg = 'Criativo deletado!';
                $msgType = 'success';
            }
        } catch (Exception $e) {
            $msg = 'Erro ao deletar.';
            $msgType = 'danger';
        }
    }
    
    $_SESSION['flash_msg'] = $msg;
    $_SESSION['flash_type'] = $msgType;
    header('Location: ad_transformer.php');
    exit;
}

// ══════════════════════════════════════════════════════════════
// HANDLE DOWNLOAD
// ══════════════════════════════════════════════════════════════

if (isset($_GET['download'])) {
    $id = (int)$_GET['download'];
    $stmt = $db->prepare("SELECT name, html5_package FROM ad_creatives WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    $creative = $stmt->fetch();
    
    if ($creative && !empty($creative['html5_package']) && file_exists($creative['html5_package'])) {
        // Incrementa contador
        $db->prepare("UPDATE ad_creatives SET downloads = downloads + 1 WHERE id = ?")->execute([$id]);
        
        // Download
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $creative['name'] . '_protected.zip"');
        header('Content-Length: ' . filesize($creative['html5_package']));
        readfile($creative['html5_package']);
        exit;
    }
}

// ══════════════════════════════════════════════════════════════
// LOAD DATA
// ══════════════════════════════════════════════════════════════

if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Busca criativos do usuário
$creatives = [];
try {
    $stmt = $db->prepare("
        SELECT * FROM ad_creatives 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userId]);
    $creatives = $stmt->fetchAll();
} catch (Exception $e) {}

require_once __DIR__ . '/layout_top.php';
?>

<style>
.card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}
.creative-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 8px;
    overflow: hidden;
    transition: transform 0.2s;
}
.creative-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.creative-preview {
    width: 100%;
    height: 200px;
    background: #000;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.creative-preview img,
.creative-preview video {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}
.creative-info {
    padding: 15px;
}
.creative-title {
    font-weight: 600;
    font-size: 16px;
    margin-bottom: 8px;
    color: var(--text);
}
.creative-meta {
    font-size: 13px;
    color: var(--muted);
    margin-bottom: 5px;
}
.creative-stats {
    display: flex;
    gap: 15px;
    margin: 10px 0;
    padding: 10px;
    background: var(--bg);
    border-radius: 6px;
}
.stat-item {
    text-align: center;
}
.stat-value {
    font-size: 18px;
    font-weight: 700;
    color: var(--primary);
}
.stat-label {
    font-size: 11px;
    color: var(--muted);
    text-transform: uppercase;
}
.creative-actions {
    display: flex;
    gap: 8px;
    padding: 15px;
    border-top: 1px solid var(--border);
}
.upload-zone {
    border: 2px dashed var(--border);
    border-radius: 8px;
    padding: 30px;
    text-align: center;
    background: var(--bg);
    cursor: pointer;
    transition: all 0.3s;
}
.upload-zone:hover {
    border-color: var(--primary);
    background: var(--card-bg);
}
.upload-zone.dragover {
    border-color: var(--primary);
    background: rgba(59, 130, 246, 0.1);
}
</style>

<?php if($msg):?>
<div class="alert alert-<?=htmlspecialchars($msgType)?> mb-3"><?=htmlspecialchars($msg)?></div>
<?php endif;?>

<!-- HEADER -->
<div class="card mb-4">
    <div class="card-header">
        <span class="card-title">🔥 AD Transformer Pro</span>
        <button class="btn btn-primary btn-sm" onclick="openModal('modalCreate')">+ Novo Criativo</button>
    </div>
    <div class="card-body" style="padding:15px 20px;">
        <p style="margin:0;color:var(--muted);font-size:14px;">
            Crie criativos protegidos que mostram conteúdo diferente para a Biblioteca de Anúncios e para usuários reais.
            <strong>Proteção total contra clonadores!</strong>
        </p>
    </div>
</div>

<!-- GRID DE CRIATIVOS -->
<?php if(empty($creatives)): ?>
<div class="card">
    <div class="card-body" style="text-align:center;padding:60px 20px;">
        <div style="font-size:64px;margin-bottom:15px;">🎬</div>
        <h3 style="margin-bottom:10px;color:var(--text);">Nenhum criativo ainda</h3>
        <p style="color:var(--muted);margin-bottom:20px;">Comece criando seu primeiro criativo protegido!</p>
        <button class="btn btn-primary" onclick="openModal('modalCreate')">+ Criar Primeiro Criativo</button>
    </div>
</div>
<?php else: ?>
<div class="card-grid">
    <?php foreach($creatives as $c): ?>
    <div class="creative-card">
        <div class="creative-preview">
            <?php if($c['type'] === 'video'): ?>
                <video src="<?=htmlspecialchars($c['fake_file'])?>" muted></video>
            <?php else: ?>
                <img src="<?=htmlspecialchars($c['fake_file'])?>" alt="">
            <?php endif; ?>
        </div>
        
        <div class="creative-info">
            <div class="creative-title"><?=htmlspecialchars($c['name'])?></div>
            <div class="creative-meta">
                <span class="badge badge-<?=$c['type']==='video'?'purple':'blue'?>"><?=strtoupper($c['type'])?></span>
                Criado: <?=date('d/m/Y', strtotime($c['created_at']))?>
            </div>
            
            <div class="creative-stats">
                <div class="stat-item">
                    <div class="stat-value"><?=number_format($c['views_total'])?></div>
                    <div class="stat-label">Total</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color:#10b981;"><?=number_format($c['views_real'])?></div>
                    <div class="stat-label">Reais</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color:#f59e0b;"><?=number_format($c['views_library'])?></div>
                    <div class="stat-label">Biblioteca</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value" style="color:#8b5cf6;"><?=number_format($c['downloads'])?></div>
                    <div class="stat-label">Downloads</div>
                </div>
            </div>
        </div>
        
        <div class="creative-actions">
            <?php if(!empty($c['html5_package'])): ?>
                <a href="?download=<?=$c['id']?>" class="btn btn-success btn-sm" style="flex:1;">📥 Download ZIP</a>
            <?php else: ?>
                <form method="POST" style="flex:1;">
                    <input type="hidden" name="action" value="generate">
                    <input type="hidden" name="creative_id" value="<?=$c['id']?>">
                    <button class="btn btn-primary btn-sm" style="width:100%;">⚡ Gerar HTML5</button>
                </form>
            <?php endif; ?>
            
            <form method="POST" onsubmit="return confirm('Deletar criativo?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?=$c['id']?>">
                <button class="btn btn-danger btn-sm">🗑️</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- MODAL: Criar Criativo -->
<div class="modal-backdrop" id="modalCreate">
    <div class="modal-box" style="max-width:700px;">
        <div class="modal-header">
            <span class="modal-title">🎬 Criar Novo Criativo Protegido</span>
            <button class="modal-close" onclick="closeModal('modalCreate')">✕</button>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nome da Campanha *</label>
                    <input type="text" name="name" required class="form-control" placeholder="Ex: Campanha Emagrecimento 2024">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tipo de Criativo *</label>
                    <select name="type" required class="form-control" id="creativeType">
                        <option value="image">🖼️ Imagem</option>
                        <option value="video">🎬 Vídeo</option>
                    </select>
                </div>
                
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div class="form-group">
                        <label class="form-label">📁 Arquivo ISCA (Biblioteca) *</label>
                        <div class="upload-zone" onclick="document.getElementById('fakeFile').click()">
                            <div>📤 Clique para upload</div>
                            <small style="color:var(--muted);">Floresta, paisagem, etc</small>
                        </div>
                        <input type="file" id="fakeFile" name="fake_file" required style="display:none;" accept="image/*,video/*">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">🎯 Arquivo REAL (Usuários) *</label>
                        <div class="upload-zone" onclick="document.getElementById('realFile').click()">
                            <div>📤 Clique para upload</div>
                            <small style="color:var(--muted);">Seu criativo verdadeiro</small>
                        </div>
                        <input type="file" id="realFile" name="real_file" required style="display:none;" accept="image/*,video/*">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">🌐 URL do CDN (onde o arquivo REAL será hospedado) *</label>
                    <input type="url" name="cdn_url" required class="form-control" 
                           placeholder="https://cdn.seudominio.com ou https://seusite.com/uploads">
                    <small style="color:var(--muted);">Exemplo: https://cdn.hostinger.com/uploads</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">📝 Texto do Anúncio (opcional)</label>
                    <textarea name="ad_text" class="form-control" rows="3" 
                              placeholder="Ex: Emagreça 10kg em 7 dias com este método comprovado!"></textarea>
                </div>
                
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="obfuscate_text" checked>
                        <span>🔒 Camuflar texto (proteção contra bots)</span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label class="form-label">⚡ Intensidade de Proteção</label>
                    <input type="range" name="intensity" min="1" max="10" value="5" class="form-control" 
                           oninput="document.getElementById('intensityValue').textContent = this.value">
                    <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--muted);margin-top:5px;">
                        <span>Leve (1)</span>
                        <span id="intensityValue" style="font-weight:700;color:var(--primary);">5</span>
                        <span>Máxima (10)</span>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalCreate')">Cancelar</button>
                <button type="submit" class="btn btn-primary">🚀 Criar Criativo</button>
            </div>
        </form>
    </div>
</div>

<script>
// Preview de arquivos
document.getElementById('fakeFile')?.addEventListener('change', function(e) {
    if (e.target.files[0]) {
        e.target.parentElement.querySelector('div').textContent = '✅ ' + e.target.files[0].name;
    }
});

document.getElementById('realFile')?.addEventListener('change', function(e) {
    if (e.target.files[0]) {
        e.target.parentElement.querySelector('div').textContent = '✅ ' + e.target.files[0].name;
    }
});

// Drag & drop
document.querySelectorAll('.upload-zone').forEach(zone => {
    zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.classList.add('dragover');
    });
    
    zone.addEventListener('dragleave', () => {
        zone.classList.remove('dragover');
    });
    
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.classList.remove('dragover');
        const input = zone.parentElement.querySelector('input[type="file"]');
        if (input && e.dataTransfer.files[0]) {
            input.files = e.dataTransfer.files;
            zone.querySelector('div').textContent = '✅ ' + e.dataTransfer.files[0].name;
        }
    });
});
</script>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
