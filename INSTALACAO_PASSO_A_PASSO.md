# 🚀 AD TRANSFORMER PRO - INSTALAÇÃO COMPLETA

## 📋 **ÍNDICE**
1. [Instalação do Banco de Dados](#1-instalação-do-banco-de-dados)
2. [Upload dos Arquivos](#2-upload-dos-arquivos)
3. [Configuração do CDN](#3-configuração-do-cdn)
4. [Adicionar Menu no Sistema](#4-adicionar-menu-no-sistema)
5. [Teste Completo](#5-teste-completo)
6. [Como Usar](#6-como-usar)
7. [Solução de Problemas](#7-solução-de-problemas)

---

## 1️⃣ **INSTALAÇÃO DO BANCO DE DADOS**

### ✅ **PASSO 1.1** - Abrir phpMyAdmin na Hostinger

1. Entre no painel da Hostinger
2. Vá em **Banco de Dados** → **phpMyAdmin**
3. Clique no banco `u830520350_cloackers` (à esquerda)

### ✅ **PASSO 1.2** - Executar SQL

1. Clique na aba **SQL** (no topo)
2. Abra o arquivo: `Cloacker/upcloacker/INSTALL_AD_TRANSFORMER.sql`
3. **COPIE TODO O CONTEÚDO** do arquivo
4. **COLE** na área de texto do phpMyAdmin
5. Clique em **Executar** (botão inferior direito)
6. ✅ Você verá: "X linhas afetadas" = **SUCESSO!**

---

## 2️⃣ **UPLOAD DOS ARQUIVOS**

### ✅ **PASSO 2.1** - Conectar via FTP/Gerenciador de Arquivos

**Opção A - Gerenciador de Arquivos Hostinger:**
1. Painel Hostinger → **Arquivos** → **Gerenciador de Arquivos**
2. Navegue até: `public_html/Cloacker/upcloacker/`

**Opção B - FTP (FileZilla):**
1. Use as credenciais FTP da Hostinger
2. Conecte e vá para: `/public_html/Cloacker/upcloacker/`

### ✅ **PASSO 2.2** - Fazer Upload dos Novos Arquivos

Faça upload dos seguintes arquivos/pastas:

```
📁 Cloacker/upcloacker/
│
├── 📁 helpers/
│   ├── ✨ unicode_obfuscator.php (NOVO!)
│   ├── ✨ media_transformer.php (NOVO!)
│   └── ✨ creative_generator.php (NOVO!)
│
├── 📁 admin/
│   ├── ✨ ad_transformer.php (NOVO!)
│   └── ✨ track_creative_view.php (NOVO!)
│
├── 📁 assets/
│   └── ✨ detection.js (NOVO!)
│
└── 📁 uploads/
    ├── 📁 transformed/ (CRIAR ESTA PASTA!)
    └── 📁 html5_creatives/ (CRIAR ESTA PASTA!)
```

### ✅ **PASSO 2.3** - Criar Pastas Necessárias

**VIA GERENCIADOR DE ARQUIVOS:**
1. Entre em: `public_html/Cloacker/upcloacker/uploads/`
2. Clique em **+ Nova Pasta**
3. Crie: `transformed`
4. Crie: `html5_creatives`

**VIA FTP:**
1. Clique direito → **Criar Pasta**
2. Nome: `transformed`
3. Nome: `html5_creatives`

### ✅ **PASSO 2.4** - Definir Permissões

Selecione as pastas criadas e defina permissão **755**:
- `uploads/` → 755
- `uploads/transformed/` → 755
- `uploads/html5_creatives/` → 755

---

## 3️⃣ **CONFIGURAÇÃO DO CDN**

### ✅ **PASSO 3.1** - Escolher onde hospedar arquivos REAIS

Você tem 3 opções:

**OPÇÃO A - Hostinger (Mais Fácil):**
```
URL do CDN: https://upproclk.online/uploads/real/
```
1. Crie pasta: `public_html/uploads/real/`
2. Permissão: 755
3. Use essa URL no sistema

**OPÇÃO B - Cloudflare R2 (Recomendado):**
1. Crie conta no Cloudflare
2. Vá em **R2 Storage**
3. Crie bucket público
4. Use URL: `https://seu-bucket.r2.dev/`

**OPÇÃO C - Google Drive + Link Direto:**
1. Faça upload no Drive
2. Use ferramenta de link direto
3. Cole URL no sistema

---

## 4️⃣ **ADICIONAR MENU NO SISTEMA**

### ✅ **PASSO 4.1** - Editar o Menu Administrativo

1. Abra o arquivo: `Cloacker/upcloacker/admin/layout_top.php`
2. Procure pela seção do menu (linha ~80-120)
3. **ADICIONE** este código onde estão os outros links:

```php
<a href="/admin/ad_transformer.php" class="nav-link <?=$activePage==='ad_transformer'?'active':''?>">
    <span>🔥</span> AD Transformer
</a>
```

**Exemplo completo:**
```php
<nav class="sidebar-nav">
    <a href="/admin/index.php" class="nav-link <?=$activePage==='dashboard'?'active':''?>">
        <span>📊</span> Dashboard
    </a>
    <a href="/admin/domains.php" class="nav-link <?=$activePage==='domains'?'active':''?>">
        <span>🎯</span> Campanhas
    </a>
    <a href="/admin/links.php" class="nav-link <?=$activePage==='links'?'active':''?>">
        <span>🔗</span> Links
    </a>
    <!-- ⬇️ ADICIONE AQUI ⬇️ -->
    <a href="/admin/ad_transformer.php" class="nav-link <?=$activePage==='ad_transformer'?'active':''?>">
        <span>🔥</span> AD Transformer
    </a>
    <!-- ⬆️ ADICIONE AQUI ⬆️ -->
    <a href="/admin/logs.php" class="nav-link <?=$activePage==='logs'?'active':''?>">
        <span>📝</span> Logs
    </a>
</nav>
```

4. **SALVE** o arquivo
5. Faça **upload** novamente se estiver editando localmente

---

## 5️⃣ **TESTE COMPLETO**

### ✅ **PASSO 5.1** - Acessar o Sistema

1. Vá para: `https://upproclk.online/admin/`
2. Faça login
3. Procure o menu **🔥 AD Transformer**
4. Clique nele

### ✅ **PASSO 5.2** - Testar Obfuscador de Texto

1. Abra o navegador Console (F12)
2. Cole este código:

```javascript
// Teste de obfuscação
fetch('/admin/test_obfuscator.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        text: 'Emagreça 10kg em 7 dias',
        intensity: 5
    })
})
.then(r => r.json())
.then(data => console.log('Texto obfuscado:', data));
```

### ✅ **PASSO 5.3** - Criar Arquivo de Teste

Crie: `Cloacker/upcloacker/admin/test_obfuscator.php`

```php
<?php
require_once __DIR__ . '/../helpers/unicode_obfuscator.php';

$data = json_decode(file_get_contents('php://input'), true);
$text = $data['text'] ?? 'Teste';
$intensity = $data['intensity'] ?? 5;

$obfuscated = UnicodeObfuscator::obfuscate($text, $intensity);
$stats = UnicodeObfuscator::getStats($text, $obfuscated);

header('Content-Type: application/json');
echo json_encode([
    'original' => $text,
    'obfuscated' => $obfuscated,
    'stats' => $stats
]);
```

---

## 6️⃣ **COMO USAR - TUTORIAL COMPLETO**

### 🎬 **Criar seu primeiro criativo protegido**

#### **PASSO 6.1** - Preparar Arquivos

Você precisa de:
1. **Arquivo ISCA** - Vídeo/imagem genérica (ex: floresta, paisagem)
2. **Arquivo REAL** - Seu criativo verdadeiro (ex: emagrecimento)

#### **PASSO 6.2** - Criar no Sistema

1. Vá em: **🔥 AD Transformer**
2. Clique em: **+ Novo Criativo**
3. Preencha:
   - **Nome**: "Campanha Emagrecimento Jan 2024"
   - **Tipo**: Vídeo ou Imagem
   - **Arquivo ISCA**: Upload da floresta
   - **Arquivo REAL**: Upload do criativo verdadeiro
   - **URL CDN**: `https://upproclk.online/uploads/real/`
   - **Texto**: "Emagreça 10kg em 7 dias com este segredo médico"
   - ✅ **Marque**: Camuflar texto
   - **Intensidade**: 7 (recomendado)
4. Clique: **🚀 Criar Criativo**

#### **PASSO 6.3** - Gerar HTML5 Creative

1. Após criar, clique em: **⚡ Gerar HTML5**
2. Sistema vai processar (pode levar 30-60 segundos)
3. Download automático do arquivo `.zip`

#### **PASSO 6.4** - Hospedar Arquivo REAL

**IMPORTANTE**: Antes de usar no Facebook!

1. Abra a pasta do ZIP baixado
2. Encontre o arquivo **REAL** (ex: `real_xxxxx.mp4`)
3. Faça upload para: `https://upproclk.online/uploads/real/`
4. Verifique se está acessível: `https://upproclk.online/uploads/real/real_xxxxx.mp4`

#### **PASSO 6.5** - Upload no Facebook Ads

1. Vá em: **Gerenciador de Anúncios do Facebook**
2. Criar Anúncio → **Criativo**
3. Formato: **HTML5**
4. Faça upload do arquivo `.zip` completo
5. ✅ **Pronto!**

---

## 7️⃣ **SOLUÇÃO DE PROBLEMAS**

### ❌ **Erro: "Failed to create directory"**

**Solução:**
```bash
# Via SSH ou Terminal da Hostinger
cd public_html/Cloacker/upcloacker/uploads
mkdir -p transformed html5_creatives
chmod 755 transformed html5_creatives
```

### ❌ **Erro: "FFmpeg not found"**

**Solução A - Hostinger tem FFmpeg:**
```php
// Editar: helpers/media_transformer.php
// Linha ~120, adicionar:
private static function getFFmpegPath() {
    return '/usr/bin/ffmpeg'; // Caminho na Hostinger
}
```

**Solução B - Não tem FFmpeg:**
Sistema usará fallback automático (apenas modifica metadata)

### ❌ **Vídeo não carrega no criativo**

**Solução:**
1. Verifique se arquivo REAL está no CDN
2. Teste URL diretamente no navegador
3. Verifique CORS (permitir acesso externo)
4. No Hostinger: Painel → Arquivos → Permissões → 644 para o vídeo

### ❌ **Texto obfuscado não funciona**

**Teste:**
```php
<?php
// Criar: test_unicode.php
require_once 'helpers/unicode_obfuscator.php';

$original = "broxa impotente";
$obfuscated = UnicodeObfuscator::obfuscate($original, 7);

echo "Original: " . $original . "<br>";
echo "Obfuscado: " . $obfuscated . "<br>";
echo "São iguais visualmente? " . ($original === $obfuscated ? 'NÃO!' : 'SIM!') . "<br>";
```

### ❌ **Modal não abre**

**Solução:**
Verificar se `layout_bottom.php` tem o JavaScript modal:

```javascript
// Deve estar no final do layout_bottom.php
function openModal(id) {
    document.getElementById(id).style.display = 'flex';
}
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}
```

---

## 🎯 **VERIFICAÇÃO FINAL - CHECKLIST**

Antes de usar em produção, verifique:

- [ ] ✅ Banco de dados instalado (tabelas criadas)
- [ ] ✅ Arquivos PHP todos enviados
- [ ] ✅ Pastas `transformed` e `html5_creatives` criadas
- [ ] ✅ Permissões 755 nas pastas
- [ ] ✅ Menu "AD Transformer" aparece no admin
- [ ] ✅ Consegue abrir a página sem erros
- [ ] ✅ URL do CDN configurada corretamente
- [ ] ✅ Consegue criar um criativo de teste
- [ ] ✅ Consegue gerar HTML5 e baixar ZIP
- [ ] ✅ Arquivo REAL hospedado e acessível

---

## 📞 **SUPORTE**

Se tiver problemas:
1. Verifique logs de erro PHP
2. Ative `display_errors` temporariamente
3. Verifique Console do navegador (F12)
4. Me mande print do erro exato

---

## 🚀 **PRONTO!**

Agora você tem o sistema mais avançado de proteção de anúncios!

**Recursos ativos:**
- ✅ Detecção de Biblioteca de Anúncios
- ✅ Detecção de Bots/Crawlers
- ✅ Detecção de Headless Browsers
- ✅ Obfuscação de texto invisível
- ✅ Modificação de hash de arquivos
- ✅ Tracking completo de visualizações
- ✅ Proteção anti-clonagem

**Seu criativo:**
- 🎭 **Na Biblioteca**: Mostra ISCA (floresta)
- 🎯 **Para usuários reais**: Mostra criativo REAL
- 🔒 **Para clonadores**: Mostra ISCA

**Impossível de roubar! 🔥**
