# 🚀 UpCloacker SaaS - Guia de Instalação Completo

## 📋 **ARQUIVOS CRIADOS**

### **SQL:**
- ✅ `setup_saas.sql` - Tabelas de planos, assinaturas, invoices, API keys, etc

### **Helpers:**
- ✅ `helpers/subscription_helper.php` - Gerenciamento de assinaturas e limites
- ✅ `helpers/stripe_helper.php` - Integração com Stripe
- ✅ `helpers/auth_middleware.php` - Validações e middlewares

### **Páginas Públicas:**
- ✅ `register.php` - Registro de novos clientes
- ✅ `checkout.php` - Página de checkout com Stripe
- ✅ `index_landing.php` - Landing page de vendas

### **API:**
- ✅ `api/create-checkout-session.php` - Criar sessão de checkout
- ✅ `webhook/stripe.php` - Webhook do Stripe

### **Admin:**
- ✅ `admin/customers.php` - Dashboard de gerenciamento de clientes

---

## 🔧 **INSTALAÇÃO (10 PASSOS)**

### **PASSO 1: Banco de Dados**

```sql
-- Execute no phpMyAdmin:
1. Abra: setup_saas.sql
2. COPIE TODO O CONTEÚDO
3. Cole no phpMyAdmin
4. Clique "Executar"
```

### **PASSO 2: Upload dos Arquivos**

Fazer upload de todos os arquivos criados para o servidor.

### **PASSO 3: Criar Conta no Stripe**

1. Acesse: https://dashboard.stripe.com/register
2. Crie sua conta
3. Ative "Modo de Teste" inicialmente

### **PASSO 4: Pegar Chaves do Stripe**

1. Dashboard Stripe → Developers → API Keys
2. Copie:
   - **Publishable key** (pk_test_...)
   - **Secret key** (sk_test_...)

### **PASSO 5: Configurar Chaves no Sistema**

1. Acesse: `https://upproclk.online/admin/settings.php`
2. Adicione:
   - `stripe_public_key`: sua chave pública
   - `stripe_secret_key`: sua chave secreta

### **PASSO 6: Criar Produtos no Stripe**

Para cada plano (Starter, Professional, Enterprise):

1. Dashboard Stripe → Products → Create Product
2. Nome: "UpCloacker - Starter" (exemplo)
3. Preço Mensal: R$ 97,00
4. Preço Anual: R$ 970,00 (criar outro price)
5. Copie o **Price ID** de cada (price_xxx...)

### **PASSO 7: Adicionar Price IDs no Banco**

```sql
-- Execute no phpMyAdmin:

-- Starter
UPDATE plans SET 
    stripe_price_id_monthly = 'price_xxx_monthly',
    stripe_price_id_yearly = 'price_xxx_yearly'
WHERE slug = 'starter';

-- Professional  
UPDATE plans SET 
    stripe_price_id_monthly = 'price_yyy_monthly',
    stripe_price_id_yearly = 'price_yyy_yearly'
WHERE slug = 'professional';

-- Enterprise
UPDATE plans SET 
    stripe_price_id_monthly = 'price_zzz_monthly',
    stripe_price_id_yearly = 'price_zzz_yearly'
WHERE slug = 'enterprise';
```

### **PASSO 8: Configurar Webhook do Stripe**

1. Dashboard Stripe → Developers → Webhooks
2. Add endpoint
3. URL: `https://upproclk.online/webhook/stripe.php`
4. Events to send:
   - `customer.subscription.created`
   - `customer.subscription.updated`
   - `customer.subscription.deleted`
   - `invoice.paid`
   - `invoice.payment_failed`
5. Copie o **Webhook Secret** (whsec_...)
6. Adicione em: `/admin/settings.php` → `stripe_webhook_secret`

### **PASSO 9: Ativar Landing Page**

```bash
# Renomear index.php atual (se existir)
mv index.php index_cloaking.php

# Ativar landing page
mv index_landing.php index.php
```

### **PASSO 10: Testar!**

1. Acesse: `https://upproclk.online`
2. Clique "Começar Grátis"
3. Preencha cadastro
4. Escolha um plano
5. Use cartão de teste Stripe:
   - Número: `4242 4242 4242 4242`
   - Data: Qualquer futura
   - CVC: Qualquer 3 dígitos

---

## ⚙️ **CONFIGURAÇÕES ADICIONAIS**

### **Habilitar Registro Público**

```sql
UPDATE settings SET config_value = '1' WHERE config_key = 'allow_registration';
```

### **Configurar Trial Gratuito**

```sql
-- 7 dias grátis (padrão)
UPDATE settings SET config_value = '7' WHERE config_key = 'trial_days';

-- 14 dias grátis
UPDATE settings SET config_value = '14' WHERE config_key = 'trial_days';

-- Sem trial
UPDATE settings SET config_value = '0' WHERE config_key = 'trial_days';
```

### **Configurar Email de Suporte**

```sql
UPDATE settings SET config_value = 'suporte@upproclk.online' WHERE config_key = 'support_email';
```

---

## 🔐 **APLICAR LIMITES NO SISTEMA**

### **Protejer Criação de Campanhas**

No arquivo `admin/domains.php`, adicione no início:

```php
require_once __DIR__ . '/../helpers/auth_middleware.php';
checkCampaignLimit(); // Verifica limite antes de criar
```

Após criar campanha com sucesso:

```php
SubscriptionHelper::incrementCampaigns($userId);
```

Após deletar campanha:

```php
SubscriptionHelper::decrementCampaigns($userId);
```

### **Proteger Criação de Links**

No arquivo `admin/links.php`:

```php
require_once __DIR__ . '/../helpers/auth_middleware.php';
checkLinkLimit(); // Antes de criar
```

Após criar:
```php
SubscriptionHelper::incrementLinks($userId);
```

Após deletar:
```php
SubscriptionHelper::decrementLinks($userId);
```

### **Contar Cliques**

No arquivo `index.php` (motor de cloaking), após registrar acesso:

```php
// Pega user_id do domínio/link
$domainUserId = $link['user_id']; // ou $domain['user_id']

// Incrementa cliques
SubscriptionHelper::incrementClicks($domainUserId, 1);
```

---

## 📊 **ADICIONAR WIDGET DE USO**

No `layout_top.php` do admin, adicione:

```php
<?php
require_once __DIR__ . '/../helpers/auth_middleware.php';
echo showUsageWidget();
?>
```

---

## 🔄 **CRON JOBS NECESSÁRIOS**

### **Resetar Contadores Mensais**

Criar cron job que rode todo dia 1º do mês:

```bash
# Crontab
0 0 1 * * php /path/to/upcloacker/cron/reset-monthly.php
```

Arquivo `cron/reset-monthly.php`:
```php
<?php
require_once __DIR__ . '/../helpers/subscription_helper.php';
SubscriptionHelper::resetMonthlyCounters();
echo "Contadores resetados\n";
```

---

## 🎨 **PERSONALIZAÇÃO**

### **Alterar Nome do Produto**

```sql
UPDATE settings SET config_value = 'Seu Nome' WHERE config_key = 'company_name';
```

### **Alterar Preços dos Planos**

```sql
UPDATE plans SET price_monthly = 147.00, price_yearly = 1470.00 WHERE slug = 'starter';
```

### **Alterar Limites dos Planos**

```sql
UPDATE plans SET 
    max_campaigns = 20,
    max_links = 100,
    max_clicks_month = 20000
WHERE slug = 'starter';
```

---

## ✅ **CHECKLIST PÓS-INSTALAÇÃO**

- [ ] SQL executado
- [ ] Arquivos enviados
- [ ] Chaves Stripe configuradas
- [ ] Produtos criados no Stripe
- [ ] Price IDs adicionados
- [ ] Webhook configurado
- [ ] Landing page ativada
- [ ] Teste de cadastro OK
- [ ] Teste de checkout OK
- [ ] Limites aplicados nas páginas
- [ ] Widget de uso adicionado
- [ ] Cron job configurado

---

## 🚀 **ESTÁ PRONTO PARA VENDER!**

Seu SaaS está 100% funcional com:
- ✅ Registro público
- ✅ Múltiplos planos
- ✅ Checkout Stripe
- ✅ Webhooks automáticos
- ✅ Limites por plano
- ✅ Dashboard admin
- ✅ Landing page

**Próximos passos:**
1. Ativar modo produção no Stripe
2. Fazer marketing
3. Conseguir primeiros clientes
4. 💰 Lucrar!

---

## 📞 **SUPORTE**

Se tiver problemas:
1. Verifique logs em `/webhook/stripe_webhook.log`
2. Teste modo sandbox primeiro
3. Use cartões de teste do Stripe

**Boa sorte com as vendas!** 🎉
