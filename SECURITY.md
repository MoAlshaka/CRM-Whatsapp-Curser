# Security

## Tenancy

- Tenant users cannot access `/platform/*`.
- Platform admins are redirected away from `/app/*`.
- Policies check Spatie permissions **and** `tenant_id` on the model.
- Owners (`is_tenant_owner`) are allowed tenant permissions after the permissions team ID is set.
- Cross-tenant API access must return 403 or 404 (see `ContactTenantIsolationTest`).

## Auth & abuse

- Login throttled (5 attempts / minute per email+IP).
- API throttled (`throttle:api`, default 60/min).
- WhatsApp credentials stored encrypted (`Crypt`).
- Channel credentials must not appear in API resources.

## HTTP headers

`SecurityHeaders` middleware on the `web` group:

- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=()`

## Production

- `APP_DEBUG=false`, `APP_ENV=production`
- Do not commit `.env`
- Run `php artisan production:check` before go-live
- Audit log must not store access tokens (only action names and non-secret metadata)
