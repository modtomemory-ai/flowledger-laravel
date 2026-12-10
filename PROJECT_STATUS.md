# FlowLedger delivery record

## Local release verification · 9 December 2026

| Phase | Evidence |
|---|---|
| Foundation | Laravel 13.46.0, Filament 5.12.5 and PHP 8.4.27. A clean source export installed with Composer and npm lockfiles, generated its application key, migrated and seeded an empty PostgreSQL database. Rebuilt CSS matched the tracked asset byte for byte. |
| Tenant architecture | Four-role policy matrix, account registration, organization onboarding, membership updates, tenant-bound tokens, forbidden global monitoring and cross-tenant record denial covered by tests. |
| Stripe and webhooks | SDK transport tests exercised customer, hosted Checkout and refund request construction. Signed local payloads exercised ingestion, duplication, status projection and late events. Genuine Stripe execution is pending. |
| API and operations | PostgreSQL 17.12 and Redis 8.0.2 ran locally. A real Horizon worker called the signed mock HTTP endpoint and persisted a temporary failure followed by success. The tests used independent PHP processes and separate PostgreSQL connections to observe two workers waiting on one event. |
| Quality | Final clean install passed 24 Pest tests and 91 assertions, Larastan level 5 with zero errors, and Pint. Composer validation passed. Composer audit returned no known advisories at review time. |
| Portfolio release | Chromium signed in through Filament, loaded nine tenant pages, opened event history, and started a mock sync. Desktop, dark-mode, payment-table and 390px mobile screenshots were captured from the application. No horizontal document overflow was observed on the mobile overview. |

## Issues found during validation

- Early retry tests exposed a mismatch between the database session timezone and the application clock. The PostgreSQL session now uses UTC. The outage test advances to the due dispatch time before exercising Redis failure.
- A clean checkout exposed three residual Pint differences that a cached run missed. Fresh-cache formatting checks passed on the corrected source.
- Visual review found that default avatar images required an external service. All operator and organization avatars are now served locally. The browser smoke run checked that visible images loaded.
- The success-rate metric excludes mock integration requests. Seeded webhook fixtures use a specifically identified fixture integration. External Stripe operations belong in a separate empty test organization.

## Public GitHub release · 10 December 2026

Published for client review with the author's approval. GitHub commit `af4fdd6` contains all 97 reviewed project files. A fresh fetch independently matched the contents of every file against local release `1da6661`. GitHub's file uploader stored the Artisan entry point with mode 0644. All documented commands invoke it with `php artisan`.

| Hosted verification | Observed result |
|---|---|
| Engineering checks | Both jobs succeeded. [View the recorded GitHub Actions run](https://github.com/modtomemory-ai/flowledger-laravel/actions/runs/48481912166). |
| PHP quality job | 24 Pest tests passed with 91 assertions. Pint and Larastan passed. Composer audit reported no known advisories. |
| Fresh Docker Compose | The clean build, dependency install, database migrations, demo seeding, application health check and Horizon status check passed. |
| Provider-hosted Stripe | Pending. A genuine Checkout session, declined test payment, forwarded CLI event and sandbox refund require Stripe sandbox credentials. |

GitHub's publication commits record the file uploads. The root `flowledger-laravel.bundle` retains the original seven implementation commits and their hashes. To inspect them after cloning the public repository:

```bash
git bundle verify flowledger-laravel.bundle
git clone flowledger-laravel.bundle ../flowledger-development-history
```
