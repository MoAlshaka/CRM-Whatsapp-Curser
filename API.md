# API

Base URL: `/api/v1`

Authenticated routes use Laravel Sanctum (`Authorization: Bearer {token}`) plus tenant scoping from the authenticated user. Rate limit: 60 requests/minute (`throttle:api`).

## Response shape

Laravel API Resources wrap payloads in `data`. Errors use standard Laravel JSON (`message`, `errors`) with HTTP status 401, 403, 404, 422, or 429.

## Public

| Method | Path | Notes |
|--------|------|--------|
| GET | `/webhooks/whatsapp/{channel}` | Meta webhook verification |
| POST | `/webhooks/whatsapp/{channel}` | Incoming WhatsApp events |

## Contacts

| Method | Path |
|--------|------|
| GET | `/contacts` |
| POST | `/contacts` |
| GET | `/contacts/{contact}` |
| PUT/PATCH | `/contacts/{contact}` |
| DELETE | `/contacts/{contact}` |

Query: `search`, `status`.

## Leads

| Method | Path |
|--------|------|
| GET | `/leads` |
| POST | `/leads` |
| GET | `/leads/{lead}` |
| POST | `/leads/{lead}/assign` |
| POST | `/leads/{lead}/stage` |

## Conversations

| Method | Path |
|--------|------|
| GET | `/conversations` |
| GET | `/conversations/{conversation}` |
| GET | `/conversations/{conversation}/messages` |
| POST | `/conversations/{conversation}/messages` |
| POST | `/conversations/{conversation}/assign` |
| POST | `/conversations/{conversation}/close` |
| POST | `/conversations/{conversation}/read` |

Outbound replies respect the 24-hour messaging window.

## Products & orders

| Method | Path |
|--------|------|
| GET/POST | `/products` |
| GET/PUT/PATCH/DELETE | `/products/{product}` |
| GET/POST | `/orders` |
| GET/PUT/PATCH | `/orders/{order}` |
| POST | `/orders/{order}/status` |
| POST | `/orders/{order}/cancel` |

## Auth

Web login/register live at `/{locale}/login` and `/{locale}/register`. Sanctum tokens are issued from the `users` table (tenant users).
