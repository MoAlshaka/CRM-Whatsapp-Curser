# Architecture

## Pattern

Laravel 13 **Modular Monolith** with domain-oriented folders under `app/Domain/`.

## Route namespaces

| Prefix | Purpose | Layout |
|--------|---------|--------|
| `/{locale}/login` | Guest auth | `layouts.guest` |
| `/{locale}/app/*` | Tenant workspace | `layouts.app` |
| `/{locale}/platform/*` | Platform admin | `layouts.platform` |
| `/api/v1/*` | REST API (Sprint 1+) | JSON |

## Frontend

- **Livewire 4** single-file components (`resources/views/components/**/⚡*.blade.php`)
- **Toastr** via global `notify` Livewire event
- **Dark Design System** — tokens in `resources/css/app.css`

## Real-time

- **Laravel Reverb** + **Laravel Echo** (configured in `resources/js/app.js`)
- Used for Inbox updates from Sprint 4

## Tenancy (Sprint 1)

- Shared database + `tenant_id`
- Global scopes + policies for isolation

## Key packages

- `mcamara/laravel-localization` — AR/EN, locale prefix
- `spatie/laravel-permission` — RBAC per tenant
- `laravel/sanctum` — API auth

## Folder structure (target)

```text
app/
├── Domain/
├── Actions/
├── Services/
├── Livewire/          # class-based components (later)
├── Policies/
└── Http/

resources/views/
├── layouts/
├── components/
│   ├── ui/
│   ├── layout/
│   ├── auth/
│   ├── app/
│   └── platform/
└── pages/
```
