# FlowLedger

**Payment & Integration Operations Platform**

An independent Laravel engineering showcase by **Gurwinder Singh, Senior Full-Stack & Applied AI Engineer**. Follow one sandbox payment from a tenant-scoped API request through hosted Checkout, signed event ingestion, asynchronous processing and an auditable state change.

![FlowLedger overview with synthetic Northstar Studio records](docs/screenshots/overview-desktop.png)

[Mobile dashboard](docs/screenshots/overview-mobile.png) · [Dark dashboard](docs/screenshots/overview-dark.png) · [Payment history](docs/screenshots/payments.png)

## Engineering highlights

- PostgreSQL accepts a verified webhook before Redis enters the path. A scheduler leases due events and workers serialize processing per event and payment.
- Sanctum tokens bind to one organization. Each request rechecks membership, role and token scope. Composite foreign keys enforce ownership of related records.
- The Stripe PHP SDK creates customers, hosted Checkout sessions and full sandbox refunds. Monetary fields are integer minor units with explicit currencies.
- Filament provides registration, login, password reset, tenant selection, membership management, searchable operational tables and controlled replay. Dashboard totals come from the selected tenant's records.
- A signed local mock HTTP provider returns a temporary failure on its first attempt. Horizon retries through the durable inbox. Operators can inspect individual attempts in Webhook Events.
- Pest exercises concurrent PostgreSQL clients, a real Redis outage path, Stripe signature verification, and independent tenant boundaries.

| Layer | Implementation |
|---|---|
| Runtime | PHP 8.4, Laravel 13, PostgreSQL 17 |
| Operator console | Filament 5, Livewire 4, Tailwind CSS 4 |
| Payments and API | Stripe PHP 20, Checkout, Sanctum 4 |
| Operations | Redis, Horizon 5, Laravel Scheduler |
| Quality | Pest 4, Larastan level 5, Pint, Composer audit, GitHub Actions |

## Run the local demo

Requires Docker with Compose v2. From the repository root on Linux, macOS or WSL:

```bash
cp .env.example .env
flowledger_db_secret=$(openssl rand -hex 24)
sed "s/^DB_PASSWORD=$/DB_PASSWORD=$flowledger_db_secret/" .env.example > .env
unset flowledger_db_secret
docker compose build
docker compose run --rm app composer install --no-interaction --prefer-dist
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose up -d
```

Open [the dashboard](http://localhost:8000/ops). Use `owner@northstar.example` and `FlowLedger-demo-only!`. The same local password works for `viewer@tideway.example`. Accounts exist for each of the four roles at both fictional organizations. Password-reset messages go to [local Mailpit](http://localhost:8025). PostgreSQL and Redis stay on the Compose network.

The compiled application stylesheet is tracked. To change it, run `npm ci && npm run build`. Composer publishes Filament's version-matched assets. For a native install, use the same locked dependencies with PHP 8.4, PostgreSQL, Redis and SMTP, then configure the service hosts in your local environment.

## Technical review

| Topic | Guide |
|---|---|
| System, entity relationships and webhook sequencing | [Architecture](docs/ARCHITECTURE.md) |
| Authentication, request examples and response codes | [REST API](docs/API.md) |
| Stripe CLI setup and five-minute presentation | [Demo guide](docs/DEMO-GUIDE.md) |
| Local tests, concurrency and CI | [Testing](docs/TESTING.md) |
| Trust boundaries, operator access and limitations | [Security](docs/SECURITY.md) |
| Actual verification record | [Project status](PROJECT_STATUS.md) |

```mermaid
flowchart TD
    A["Filament console"] --> D["Laravel policies and actions"]
    B["Sanctum API"] --> D
    C["Signed Stripe webhook"] --> P[("PostgreSQL")]
    D --> P
    D --> S["Stripe sandbox"]
    P --> L["Scheduled dispatcher"]
    L --> R[("Redis")]
    R --> H["Horizon worker"]
    H --> P
    H --> M["Mock HTTP provider"]
```


<details>
<summary>Database relationships and webhook delivery</summary>

```mermaid
erDiagram
    USERS ||--o{ ORGANIZATION_MEMBERSHIPS : holds
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERSHIPS : grants
    ORGANIZATIONS ||--o{ CUSTOMERS : owns
    CUSTOMERS ||--o{ PAYMENTS : billed
    ORGANIZATIONS ||--o{ INTEGRATIONS : configures
    INTEGRATIONS ||--o{ WEBHOOK_EVENTS : delivers
    WEBHOOK_EVENTS ||--o{ WEBHOOK_ATTEMPTS : records
    ORGANIZATIONS ||--o{ AUDIT_LOGS : records
    USERS o|--o{ AUDIT_LOGS : performs
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : holds
    ORGANIZATIONS ||--o{ PERSONAL_ACCESS_TOKENS : scopes
```

```mermaid
sequenceDiagram
    participant S as Stripe
    participant A as Laravel
    participant P as PostgreSQL
    participant Q as Redis
    participant H as Horizon
    S->>A: Signed test event
    A->>A: Verify raw body and mode
    A->>P: Insert normalized event on conflict ignore
    A-->>S: 202 after durable write
    loop Scheduler scans due rows
        A->>P: Claim up to 100 using skip locked
        A->>Q: Dispatch event ID
    end
    Q->>H: Process ID
    H->>P: Lock event and tenant payment
    H->>P: Commit projection, attempt and audit
```

</details>

From Settings, issue a short-lived tenant token, then query `GET /api/v1/payments` with `Authorization: Bearer <token>`. To run the suite after the initial setup:

```bash
docker compose exec db createdb -U flowledger flowledger_test   # once
docker compose exec app vendor/bin/pest
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app vendor/bin/pint --test
```

## Boundaries

Synthetic fixtures and the local mock run without an external account. Genuine Stripe Checkout and refund verification require test-mode credentials and Stripe CLI forwarding. Demo checkout supports USD, EUR and GBP, card payments and full refund requests. Pending dispatch is polled every ten seconds. Compose is a local development setup. Deployment, production observability and external security certification are outside this showcase.

Developed using AI-assisted engineering workflows, subject to Gurwinder's review and validation. FlowLedger is independent portfolio work. The sample organizations, payments and operational metrics are fictional.

[LinkedIn](https://www.linkedin.com/in/gurwinder-singh-developer/) · [DineOwn](https://dineown.com/) · [ModMemory AI](https://modmemory.com/) · BizSaha, Business Management and GST Billing SaaS
