# MVP status (Sprint 12)

## Shipped

- Multi-tenant workspace + platform admin
- Contacts, leads/pipeline, WhatsApp inbox, products, orders
- Billing (simulated provider), team, reports, settings
- Audit logs, backups, security headers, API rate limits
- Onboarding wizard, support tickets, production readiness checks
- In-app notifications, password reset, email verification, customer timeline
- Domain events + MVP automation (follow-up tasks, lead/order notifications)
- Platform ops: usage, system logs, failed jobs, WhatsApp channels, platform users
- Docs: README, ARCHITECTURE, API, DATABASE, SECURITY, DEPLOYMENT, TESTING, BACKUP, DECISIONS

## Tests

`php artisan test` — 90+ feature/unit tests including tenant isolation, automation, and email verification.

## Deferred (post-MVP)

- Live Paymob (or other) payment provider
- Support impersonation into a tenant inbox
- Horizon, object storage, Scout/FULLTEXT search
- Phase 2+ channels (Instagram, email) and AI features

## Local run

See README. After `db:seed`, use `owner@demo.local` / `password` and `admin@platform.local` / `password`.
