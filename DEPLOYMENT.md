# Deployment

## Stack

Nginx (or Apache/XAMPP for local), PHP 8.3-FPM, Laravel 13, MySQL, Redis (optional), queue worker, scheduler, Laravel Reverb for Inbox.

Document root: `public/`.

## CI

GitHub Actions (`.github/workflows/tests.yml`): Composer install → `php artisan test` → `npm ci && npm run build`.

## Release steps

```text
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan production:check
```

Scheduler (`crontab`):

```text
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled jobs: `backup:run` (02:00 UTC), `backup:prune` (02:30 UTC).

Queue:

```bash
php artisan queue:work --tries=3
```

Reverb:

```bash
php artisan reverb:start
```

## Environment

See `.env.example`. Production must set:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain
```

Webhook URL per channel: `{APP_URL}/api/v1/webhooks/whatsapp/{channel}`.

## Rollback

1. `php artisan down`
2. Deploy previous git tag
3. Restore DB from `php artisan backup:run` artifact if a migration is unsafe to reverse
4. `php artisan up`

RTO target < 4h, RPO < 24h (see [BACKUP.md](BACKUP.md)).
