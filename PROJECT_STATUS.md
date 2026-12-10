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

## External verification

- The Docker CLI/daemon was unavailable here. Native installation was verified. The GitHub workflow includes a separate clean Compose boot check.
- The hosted GitHub Actions run and private remote upload require repository creation/access. Check the actual GitHub run before citing remote CI.
- No Stripe sandbox credentials were supplied. Real hosted Checkout, failed test payment, CLI delivery and sandbox refund verification remain pending.
- This is an independent AI-assisted engineering showcase awaiting author review. The public portfolio release requires separate approval.
