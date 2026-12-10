# Testing and reproducibility

Use the dedicated PostgreSQL database `flowledger_test`. The suite rebuilds its schema. A guard checks the database name before Laravel's refresh/migration traits run. Tests select Redis database 14 and a dedicated key prefix. Use a disposable local Redis instance.

```bash
docker compose exec db createdb -U flowledger flowledger_test   # once
docker compose exec app vendor/bin/pest
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec app composer validate --strict
docker compose exec app composer audit
npm ci && npm run build
```

| Test group | Behavior checked |
|---|---|
| Account | Actual Filament registration, organization onboarding, password reset token issue and consumption, session login/logout |
| Authorization and membership | Four-role matrix, API scope, tenant detail and list access, revocation, membership changes, unauthorized global Horizon access |
| Stripe Checkout | Official SDK with an in-process HTTP transport fixture, stable request keys, payment projection and refund request |
| Webhooks | Correct, stale and invalid signatures, live rejection, repeated delivery, refund ordering, capped domain failures |
| Durability | Two independent PHP processes blocked on the same PostgreSQL row, real Redis connection failure and recovery, subsequent worker processing |
| Operations | Mock 503 followed by success, retry backoff, operator replay, audit records |

The transport fixture tests SDK request/response wiring without external credentials. The separate manual sandbox run in the demo guide verifies the real service. A separate native Horizon smoke run used the actual HTTP mock endpoint and observed 503 followed by 200. Database timing is UTC regardless of host timezone.

The GitHub Actions workflow installs locked PHP and frontend dependencies, builds CSS, runs tests, Pint and Larastan, and boots a disposable Compose stack in a second job. It defines no deployment step. See PROJECT_STATUS.md for observed results and pending external checks.
