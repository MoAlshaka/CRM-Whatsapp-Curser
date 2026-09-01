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
npm install
npm run build
php artisan serve
```

Open:

- Login: `http://127.0.0.1:8000/ar/login`
- Tenant dashboard: `http://127.0.0.1:8000/ar/app/dashboard`
- Platform dashboard: `http://127.0.0.1:8000/ar/platform/dashboard`

For XAMPP Apache, point the vhost/document root to `/public`.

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
- [DECISIONS.md](DECISIONS.md)
- [BACKUP.md](BACKUP.md)
- [WhatsApp CRM & Orders SaaS (1).md](WhatsApp%20CRM%20&%20Orders%20SaaS%20(1).md) — full spec

## Sprint status

- **Sprint 0:** Foundation (this commit) — layouts, design system, i18n, login UI
- **Sprint 1+:** Auth, tenancy, CRM, WhatsApp, billing — see plan
