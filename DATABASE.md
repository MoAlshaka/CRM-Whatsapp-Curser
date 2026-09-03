# Database

Shared MySQL (or SQLite in tests) with `tenant_id` isolation. Eloquent models that belong to a tenant use `BelongsToTenant` (global scope + auto-fill on create).

## Core

| Table | Notes |
|-------|--------|
| `tenants` | Company record; `onboarding_completed_at` |
| `users` | Tenant users; `is_tenant_owner` |
| `platform_users` | Separate guard from tenant users |
| `tenant_settings` | Locale, currency, tax, WhatsApp automation flags |
| `plans` / `subscriptions` | Billing |
| `invoices` / `payments` | Sprint 8 billing |
| `roles` / `permissions` | Spatie teams; team FK is `tenant_id` |

## CRM

| Table | Notes |
|-------|--------|
| `contacts`, `tags`, `notes`, `tasks` | Contacts module |
| `pipelines`, `pipeline_stages`, `leads`, `lead_stage_histories` | Pipeline |
| `products`, `categories`, `orders`, `order_items`, `order_status_histories` | Catalog & orders |

## WhatsApp

| Table | Notes |
|-------|--------|
| `channels`, `channel_credentials` | Access token encrypted at rest |
| `conversations`, `messages` | Inbox |
| `webhook_events` | Idempotent inbound processing |

## Platform ops (Sprints 9–10)

| Table | Notes |
|-------|--------|
| `activity_logs` | Audit trail |
| `backups` | Backup metadata |
| `support_tickets` | Tenant → platform support |
| `failed_jobs` / `jobs` | Queue |

Indexes exist on `tenant_id`, statuses, and common list filters. See `database/migrations/`.
