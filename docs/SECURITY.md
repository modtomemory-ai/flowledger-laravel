# Security review

| Boundary | Implementation and evidence |
|---|---|
| Browser session | Filament/Laravel authentication, CSRF middleware, session migration on login, encrypted database sessions, HTTP-only and SameSite cookies. Enable secure cookies behind HTTPS. |
| Tenant selection | Filament verifies membership. Panel reads additionally authorize the selected organization. API tenant identity comes from the stored token, then current membership is checked. |
| Membership changes | Owners manage non-owner roles. Administrators manage developers and viewers. Self-role changes and editing owners are denied. Role changes are audited in the same transaction. |
| Token issuance | Explicit tenant and scope, cryptographic randomness, SHA-256 database hash and 24-hour expiry. Current permissions cap a previously issued token. |
| Stripe | Only test secret keys accepted. Credentials use Laravel encryption. Signed events must be in test mode. Normalized payloads keep payment references, money and state only. |
| Webhook integrity | SDK timestamp and signature validation over original bytes. Composite uniqueness for delivery, row locks for projection, per-tenant monetary/reference checks. |
| Logs | Audit rows store operation, subject identifier and actor ID. Background activity has a null actor. Database/Stripe exceptions use a redacted reporting callback. Integration resources explicitly select safe columns. |
| Queue access | Horizon is global. A verified operator email explicitly configured in the environment must also hold an owner/admin role. Default access is closed in local and deployed environments. |
| Local exposure | Web and preview mail interfaces bind to loopback. The DB and Redis have no published ports. Local mock requests require a signed event/attempt pair. |

Treat the application key, database password, signing secret and API tokens as secrets. Keep local credentials in the ignored environment file or masked CLI prompt. Demo credentials are public fixtures and seeding is restricted to local/testing. Do not expose the seeded demo or Mailpit to the internet.

The security review comprised source review, dependency-advisory checks, and automated functional checks for membership isolation, invalid signatures, stale events, live events, replay and concurrency. Host hardening, an external penetration test, compliance certification, key rotation drills and production deployment review remain outside this release. Granting Horizon access is a platform-level operation. For real Stripe testing, create a separate empty test organization to keep provider evidence distinct from seeded history.
