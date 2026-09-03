# Backup & Restore Strategy

> Implemented in **Sprint 9**. Restore drills remain a production go-live requirement.

## Production backup policy

| Asset | Method | Frequency | Retention |
|-------|--------|-----------|-----------|
| MySQL | `mysqldump` + gzip + encryption | Daily 02:00 UTC | 30 daily + 12 monthly |
| Redis RDB | snapshot | Daily | 7 days |
| Storage/uploads | sync to S3-compatible offsite | Daily | 30 days |
| Secrets | environment / secret manager | N/A | manual |

## Target commands (Sprint 9)

```bash
php artisan backup:run
php artisan backup:prune
```

## Restore drill (required before production)

1. Restore latest backup to staging
2. Verify row counts (`tenants`, `users`, `messages`)
3. Run `php artisan test`
4. Verify WhatsApp webhook channel resolution
5. Document RTO (< 4h) and RPO (< 24h)

## Local development (XAMPP)

Manual backup only:

```bash
mysqldump -u root whatsapp_crm > backup.sql
```

## Monitoring

Platform dashboard widget: **Last backup** — alert if older than 26 hours.
