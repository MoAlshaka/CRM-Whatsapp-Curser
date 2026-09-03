# Testing

```bash
php artisan test
```

PHPUnit uses SQLite in-memory (`phpunit.xml`). Feature tests use `RefreshDatabase`.

## Suites

| Area | Examples |
|------|----------|
| Auth / tenancy | `AuthenticationTest`, `RegistrationTest`, `OwnerPermissionsTest` |
| Isolation | `ContactTenantIsolationTest` |
| CRM | `ContactTest`, `LeadTest`, `InboxTest`, `ProductTest`, `OrderTest` |
| Billing | `SubscriptionBillingTest`, `PlatformBillingTest` |
| Ops | `BackupTest`, `SecurityHeadersTest`, `ActivityLogTest`, `OnboardingTest`, `SupportTicketTest` |

## Manual demo flow

1. Register a company → onboarding wizard
2. Seeded demo: `owner@demo.local` / `password` (onboarding already complete)
3. Inbox webhook → contact/lead → reply within 24h → order → dashboard KPIs

## Isolation rule

A user from tenant B must not read tenant A records via UI or `/api/v1/*` (403 or 404).
