# Architecture

One Laravel application serves Filament and the API. Horizon and the scheduler run the same codebase in separate processes. The README shows system topology.

## Database relationships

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

Tenant plus foreign ID keys prevent a payment from referencing a customer in another tenant and an event from referencing a foreign integration. Unique intent, Checkout, organization/request and integration/event keys protect financial identities. A customer email is unique within an organization. Payment queries and audit records have organization/time indexes.

## Signed delivery and recovery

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

The dispatcher claims a two-minute lease before queue publication. A failed publication or lost Redis message leaves the database row recoverable after lease expiry. A worker checks state and due time under lock. Re-delivery after commit is harmless. Terminal rows do not re-enter scheduling. Domain failures receive up to five attempts with 5, 10, 20 and 40 seconds between attempts, plus polling latency. Infrastructure exceptions use Laravel job retries, with durable recovery after a lost worker. A sustained infrastructure outage needs operator attention. Manual replay resets the retry budget for failed rows and preserves prior attempts.

## Payment projection

The Checkout action first persists a local request identity. A repeated key must match customer, amount and currency. Stable SDK idempotency keys cover customer, Checkout and refund creation. The worker correlates signed provider data to the stored tenant and payment, checking intent, amount and currency. A late failure cannot downgrade a success. Cumulative refunded minor units only increase. Checkout browser redirects have no authority over payment status. Unknown or conflicting references are retried and eventually become reviewable failures.

## Code map

| Responsibility | Source |
|---|---|
| Tenant resolution and scope | `app/Http/Middleware/TokenTenant.php`, `app/Policies/OrganizationPolicy.php` |
| Checkout and membership actions | `app/Actions/` |
| Payment projection and operational commands | `app/Services/`, `routes/console.php` |
| Provider clients and signature verification | `app/Integrations/`, `app/Http/Controllers/StripeWebhook.php` |
| Read model and UI | `app/Domain/Ledger.php`, `app/Filament/`, `resources/views/filament/` |
| Schema, constraints and fixtures | `database/migrations/`, `database/seeders/` |
