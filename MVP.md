# MVP status (Sprint 10)

## Shipped

- Multi-tenant workspace + platform admin
- Contacts, leads/pipeline, WhatsApp inbox, products, orders
- Billing (simulated provider), team, reports
- Audit logs, backups, security headers, API rate limits
- Onboarding wizard, support tickets, production readiness checks
- Docs: README, ARCHITECTURE, API, DATABASE, SECURITY, DEPLOYMENT, TESTING, BACKUP, DECISIONS

## Tests

`php artisan test` — 83+ feature/unit tests including tenant isolation.

## Deferred (post-MVP)

- Live Paymob (or other) payment provider
- Forgot/reset password + email verification UI
- Support impersonation into a tenant inbox
- Horizon, object storage, Scout/FULLTEXT search
- Phase 2+ channels (Instagram, email) and AI features

## Local run

See README. After `db:seed`, use `owner@demo.local` / `password` and `admin@platform.local` / `password`.
