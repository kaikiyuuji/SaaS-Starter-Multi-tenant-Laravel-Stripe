# Multi-Tenant SaaS Starter

Starter SaaS moderno e enxuto construido com Laravel, Livewire, Cashier Stripe e uma base multi-tenant por organizacao.

O objetivo deste projeto e entregar uma base previsivel para produtos B2B com autenticacao, organizacoes, membros, convites, permissoes, billing, webhooks, feature gating, audit logs e testes automatizados dos fluxos criticos.

## Stack

- PHP 8.3+
- Laravel 13
- Livewire 4
- Tailwind CSS 4 com Vite
- Laravel Cashier Stripe
- Pest
- Banco unico multi-tenant por `organization_id`
- Filas para emails, webhooks e trabalhos assincronos

## Funcionalidades

- Registro com criacao automatica de organizacao
- Login, logout e sessoes autenticadas
- Dashboard Livewire minimalista
- Troca de organizacao ativa
- Membros por organizacao
- Papeis: `owner`, `admin`, `member`, `billing`, `viewer`
- Convites com token salvo apenas como hash
- Policies e Gates nativos do Laravel
- Billing por organizacao com Stripe Checkout
- Webhooks Stripe idempotentes
- Feature gating por plano
- Audit logs para eventos sensiveis
- Protecao contra remocao do ultimo owner
- Testes feature para os principais fluxos

## Modelo multi-tenant

Tenant = `Organization`.

Usuarios nao pertencem diretamente a um tenant. A relacao acontece por `organization_members`, que conecta usuario, organizacao e papel.

Recursos tenant-aware devem sempre carregar `organization_id` e queries devem filtrar explicitamente pela organizacao ativa ou validada.

Entidades principais:

```txt
users
organizations
organization_members
organization_invitations
subscriptions
subscription_items
stripe_webhook_events
audit_logs
```

## Fluxos principais

### Autenticacao

Ao registrar uma conta, o sistema:

1. cria o usuario;
2. cria a organizacao padrao;
3. adiciona o usuario como `owner`;
4. define a organizacao ativa na sessao;
5. redireciona para o dashboard.

### Organizacoes e membros

Owners e admins podem gerenciar membros conforme as permissoes do papel. A regra de ultimo owner impede que uma organizacao fique sem dono.

### Convites

Convites pendentes sao unicos por organizacao e email. O token em texto puro e usado apenas no link enviado por email; no banco fica salvo somente o hash.

### Billing

Billing pertence a `Organization`, nao ao usuario. O checkout cria a assinatura no Stripe, mas o acesso premium deve depender do estado sincronizado via webhook.

Planos padrao:

```txt
free
starter
pro
business
```

### Feature gating

Features sao resolvidas por `PlanFeatureService`, evitando checks diretos de plano em controllers.

## Instalacao

Clone o projeto e instale as dependencias:

```bash
composer install
npm install
```

Crie o arquivo de ambiente:

```bash
cp .env.example .env
php artisan key:generate
```

Configure o banco em `.env`.  

Depois rode as migrations:

```bash
php artisan migrate
```

Compile os assets:

```bash
npm run build
```

Suba a aplicacao:

```bash
php artisan serve
```

URLs principais:

- `http://127.0.0.1:8000/register`
- `http://127.0.0.1:8000/login`
- `http://127.0.0.1:8000/dashboard`

## Desenvolvimento

Para rodar Laravel, fila e Vite juntos:

```bash
composer run dev
```

Ou rode os processos separadamente:

```bash
php artisan serve
php artisan queue:work
npm run dev
```

## Stripe

Configure as variaveis no `.env`:

```env
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
STRIPE_PRICE_STARTER=price_starter_monthly
STRIPE_PRICE_PRO=price_pro_monthly
STRIPE_PRICE_BUSINESS=price_business_monthly
```

Para desenvolvimento local com Stripe CLI:

```bash
stripe listen --forward-to http://127.0.0.1:8000/stripe/webhook
```

Copie o `whsec_...` retornado pelo comando para `STRIPE_WEBHOOK_SECRET`.

Eventos esperados:

```txt
checkout.session.completed
customer.subscription.created
customer.subscription.updated
customer.subscription.deleted
invoice.payment_succeeded
invoice.payment_failed
```

## Testes

Rode a suite completa:

```bash
php artisan test
```

Validacoes uteis antes de abrir um PR:

```bash
composer validate --no-check-publish
npm run build
php artisan test
```

## Estrutura

```txt
app/
  Actions/
    Auth/
    Billing/
    Invitations/
    Organizations/
  Http/
    Controllers/
    Middleware/
    Requests/
  Models/
  Policies/
  Services/
resources/
  views/
    auth/
    components/
    dashboard.blade.php
tests/
  Feature/
```

## Licenca

Este projeto usa a licenca MIT.
