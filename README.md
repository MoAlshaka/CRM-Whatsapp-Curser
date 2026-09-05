# WhatsApp CRM & Orders SaaS

Multi-tenant B2B SaaS for WhatsApp sales, CRM, orders, and platform administration.

## Stack

- PHP 8.3+ / Laravel 13
- Livewire 4 + Tailwind CSS 4 + Toastr
- MySQL (XAMPP) + Redis (queues/cache — Sprint 1+)
- Laravel Reverb (real-time Inbox)
- mcamara/laravel-localization (AR default, EN)
- spatie/laravel-permission

## Local setup (XAMPP)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create MySQL database `whatsapp_crm`, then:

```bash
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

Open:

- Login: `http://127.0.0.1:8000/ar/login`
- Tenant dashboard: `http://127.0.0.1:8000/ar/app/dashboard`
- Platform dashboard: `http://127.0.0.1:8000/ar/platform/dashboard`

For XAMPP Apache, point the vhost/document root to `/public`.

### Backups (Sprint 9)

```bash
php artisan backup:run
php artisan backup:prune
```

Scheduled daily at 02:00 / 02:30 UTC via `routes/console.php`. Platform dashboard shows last backup and stale alert (>26h).

## Demo accounts (after `db:seed`)

| Role | Email | Password |
|------|-------|----------|
| Platform Admin | `admin@platform.local` | `password` |
| Tenant Owner (Demo) | `owner@demo.local` | `password` |

Register a new company at `/ar/register` — creates tenant, default settings (EGP, Cairo, VAT 14%), trial subscription, and Owner role, then opens the onboarding wizard.

## Reverb (WebSockets)

```bash
php artisan reverb:start
```

## Development

```bash
composer dev
```

Runs server, queue, logs, and Vite concurrently.

## Documentation

- [ARCHITECTURE.md](ARCHITECTURE.md)
- [API.md](API.md)
- [DATABASE.md](DATABASE.md)
- [SECURITY.md](SECURITY.md)
- [DEPLOYMENT.md](DEPLOYMENT.md)
- [TESTING.md](TESTING.md)
- [BACKUP.md](BACKUP.md)
- [DECISIONS.md](DECISIONS.md)
- [MVP.md](MVP.md)
- [WhatsApp CRM & Orders SaaS (1).md](WhatsApp%20CRM%20&%20Orders%20SaaS%20(1).md) — full spec

## Sprint status

- **Sprint 0:** Foundation — layouts, design system, i18n, login UI
- **Sprint 1:** Auth, multi-tenancy, RBAC (tenant-scoped), tenant settings, register flow, seeders
- **Sprint 3:** Leads, Pipeline board, stage history, GlobalSearch for leads, REST API
- **Sprint 4:** WhatsApp webhook, Inbox, Reverb, 24h messaging window
- **Sprint 5:** Products, Categories, Orders, Inventory, Status workflow
- **Sprint 6:** Dashboard KPIs (tenant + platform), Billing overview, plan usage limits
- **Sprint 7:** Team management, Tenant reports, Platform tenants list + suspend/activate
- **Sprint 8:** Subscription invoices, online payment flow (simulated provider), plan upgrade/cancel, platform subscriptions & invoices
- **Sprint 9:** Activity audit logs, security headers, API rate limiting, backup commands, system health monitoring
- **Sprint 10:** Onboarding wizard, support tickets, production readiness checks, CI, documentation
- **Sprint 11:** Tenant settings, in-app notifications, password reset, customer timeline
- **Sprint 12:** Domain events + automation, platform ops pages, email verification
