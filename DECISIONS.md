# Architecture Decisions

## ADR-001: Laravel 13 + PHP 8.3

**Status:** Accepted  
**Context:** MVP plan targets Laravel 13.  
**Decision:** Use Laravel 13.x on PHP 8.3+ (XAMPP).

---

## ADR-002: Meta WhatsApp Cloud API

**Status:** Accepted (Sprint 4)  
**Decision:** Official Meta Cloud API only — no WhatsApp Web automation.

---

## ADR-003: Laravel Reverb for real-time Inbox

**Status:** Accepted  
**Decision:** Reverb + Echo for WebSocket broadcasting.  
**Note:** Installing Reverb required `composer require laravel/reverb -W`, which downgraded `guzzlehttp/guzzle` from 8.x to 7.x for compatibility.

---

## ADR-004: Livewire 4 single-file components

**Status:** Accepted  
**Decision:** Use Livewire 4 volt-style components in `resources/views/components/**/⚡*.blade.php` for Sprint 0 UI.

---

## ADR-005: mcamara/laravel-localization

**Status:** Accepted  
**Decision:** Arabic default (`ar`), English fallback (`en`), locale prefix required in URLs (`/ar/...`, `/en/...`).

---

## ADR-006: Shared DB multi-tenancy

**Status:** Accepted (Sprint 1)  
**Decision:** Single database with `tenant_id` column and global scopes.

---

## ADR-007: Dual dashboards

**Status:** Accepted  
**Decision:** Separate `/platform/*` and `/app/*` with distinct layouts and guards.

---

## ADR-008: Toastr for global notifications

**Status:** Accepted  
**Decision:** Livewire dispatches `notify` event; validation errors remain inline via `@error`.

---

## ADR-009: Onboarding wizard for new tenants

**Status:** Accepted (Sprint 10)  
**Decision:** Block tenant owners from `/app/*` until `tenants.onboarding_completed_at` is set. Demo seed marks the wizard complete.

---

## Open decisions (to resolve after MVP)

- Paymob live integration vs manual billing in MVP
- Grace period exact days for `past_due` subscriptions
- MySQL FULLTEXT vs Laravel Scout for global search
