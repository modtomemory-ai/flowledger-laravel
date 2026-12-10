# Five-minute engineering demonstration

Use the seeded Northstar owner for minutes 1–4. Open a private browser window for the Tideway viewer. Prepare a separate empty organization with Stripe configured if you intend to demonstrate a genuine sandbox payment.

| Time | What to show | What to say |
|---|---|---|
| 0:00–0:40 | Overview, tenant selector and payment outcomes | “These figures come from PostgreSQL. Northstar is explicitly seeded. Net settled volume subtracts recorded refunds, grouped by currency. Pending jobs count durable work items for this tenant.” |
| 0:40–1:25 | Northstar payment list, then Tideway viewer | “The API binds each token to an organization. Even a member with access to two organizations needs a separate token for each. A foreign detail URL returns 404. The viewer has read-only privileges.” |
| 1:25–2:20 | Checkout action, signature endpoint and duplicate-delivery test | “The server creates the payment identity and attaches it to the Stripe intent and Checkout session. A signed event is accepted after PostgreSQL commits it. Repeated delivery and repeated workers converge on one payment projection.” If genuine credentials are configured, show the resulting test payment. Otherwise identify the SDK transport fixture as local verification. |
| 2:20–3:20 | Integrations → Run mock sync → Webhook Events → History | “This provider is deliberately local. It returns HTTP 503 on the first request. The database schedules another attempt and Horizon delivers it. The second request succeeds.” Allow two scheduler sweeps. |
| 3:20–4:10 | Failed Jobs → Replay, then Audit Logs | “Only failed events can be manually replayed. The retry budget resets and the previous attempts remain visible. Privileged actions include the authenticated actor ID.” |
| 4:10–5:00 | DurabilityTest, architecture diagram and project status | “The concurrency test observes both independent connections waiting on the same row. The outage test disables the Redis connection after ingestion. Expired dispatch leases make the pending event recoverable.” Close with verified results and pending external verification. |

## Genuine Stripe sandbox

1. Register a fresh organization and create a customer through the API. Use a Stripe test account exclusively.
2. Authenticate Stripe CLI locally with `stripe login`. Run `stripe listen` to obtain the CLI signing secret, then stop that listener.
3. Run `docker compose exec app php artisan stripe:configure <organization-id>`. Enter the test key and signing secret at the masked prompts. The command prints the integration UUID. Configure a separate Stripe sandbox account for each independent Stripe tenant.
4. Start forwarding with the command below. If the listener displays a different signing secret, re-run configuration for the same organization. The integration UUID remains stable.

```bash
stripe listen --events checkout.session.completed,payment_intent.succeeded,payment_intent.payment_failed,charge.refunded \
  --forward-to http://localhost:8000/api/webhooks/stripe/<integration-uuid>
```

5. From Settings create an administrative token in the new organization. Use the checkout request in API.md and open its returned URL. Use Stripe's documented test payment methods. Observe the accepted events, settled payment and audit activity. A browser redirect alone is insufficient evidence.
6. Submit `POST /api/v1/payments/{id}/refund` with the admin token. Wait for the signed charge event and inspect refunded minor units. Record only sanitized IDs and timestamps in a private verification note.
7. For a declined payment, start another Checkout with a fresh request UUID and a Stripe test decline method. Inspect the failure event and payment state. Generic CLI-generated fixture events lack the FlowLedger reference and cannot prove an end-to-end payment.

[Stripe CLI forwarding](https://docs.stripe.com/webhooks/test) · [Stripe test methods](https://docs.stripe.com/testing)
