# Version 1 REST API

Base URL: `http://localhost:8000/api/v1`. In Settings choose an allowed token scope. Read tokens work for all members, write tokens for developers and above, administrative tokens for owners and administrators. Tokens expire after 24 hours. Membership and role checks run again on every call. Supply the token via an environment variable in your shell.

| Method | Path | Permission | Result |
|---|---|---|---|
| GET | /customers, /payments, /integrations, /webhook-events | read | Paginated collection, 25 per page |
| GET | Any of those collections followed by /{uuid} | read | One tenant-owned record |
| POST | /customers | write | 201, local customer ID |
| POST | /payments | write | 201, local ID, hosted Checkout URL and current status |
| POST | /payments/{uuid}/refund | admin | 202, full refund requested |
| POST | /integrations/mock/sync | write | 202, durable work item ID |
| POST | /webhook-events/{uuid}/replay | write | 202, failed item requeued |

```bash
BASE=http://localhost:8000/api/v1
read -rs -p 'Tenant token: ' TOKEN; echo
curl -sS -H "Authorization: Bearer $TOKEN" "$BASE/customers?page=1"
curl -sS -X POST -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"name":"Example Studio","email":"studio@example.test"}' "$BASE/customers"
```

Use the returned customer UUID. The request key identifies a single payment operation. Reuse it after a transport interruption. Use a new key only for a new intended payment.

```bash
CUSTOMER_ID='<returned UUID>'
KEY=$(uuidgen)
curl -sS -X POST -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d "{\"customer_id\":\"$CUSTOMER_ID\",\"request_key\":\"$KEY\",\"amount\":12500,\"currency\":\"usd\"}" "$BASE/payments"
curl -sS -X POST -H "Authorization: Bearer $TOKEN" "$BASE/integrations/mock/sync"
```

The payment request above needs a configured Stripe sandbox. Amounts are integer minor units, 50 through 99,999,999. Currencies are lowercase USD, GBP or EUR codes. Opening the returned URL starts hosted Checkout. Integration credentials and raw webhook bodies are excluded from API resources.

A collection response contains `data`, `links` and `meta`. A detail or creation response contains `data`. Accepted refunds and replays have an empty body. Validation errors use Laravel's `message` and `errors` structure. Statuses include 401 for missing credentials, 403 for disallowed roles or scopes, 404 for absent or inaccessible records, 409 for conflicting operations, 422 for invalid fields and 429 for rate limiting. API traffic is limited to 90 requests per minute per authenticated user. Provider ingestion is a separate signed POST to `/api/webhooks/stripe/{integration-uuid}`.
