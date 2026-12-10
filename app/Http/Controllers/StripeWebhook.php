<?php

namespace App\Http\Controllers;

use App\Integrations\StripeSandbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

final class StripeWebhook
{
    public function __invoke(Request $request, string $integration, StripeSandbox $sandbox)
    {
        $row = DB::table('integrations')->where(['id' => $integration, 'provider' => 'stripe'])->firstOrFail();
        abort_if(strlen($request->getContent()) > 512000, 413);
        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature', ''), $sandbox->credentials($row)['signing']);
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            abort(400, 'Invalid event envelope.');
        }
        abort_unless($event->livemode === false, 400, 'Test events only.');
        if (! in_array($event->type, ['checkout.session.completed', 'payment_intent.succeeded', 'payment_intent.payment_failed', 'charge.refunded'], true)) {
            return response()->noContent();
        }
        $object = $event->data->object->toArray();
        $body = [
            'reference' => $object['metadata']['flowledger_payment'] ?? null,
            'intent' => $object['object'] === 'payment_intent' ? $object['id'] : $object['payment_intent'],
            'amount' => $object['amount_total'] ?? $object['amount'], 'currency' => $object['currency'],
            'paid' => ($object['payment_status'] ?? null) === 'paid', 'refunded' => $object['amount_refunded'] ?? 0,
        ];
        DB::table('webhook_events')->insertOrIgnore(['id' => (string) Str::uuid(), 'organization_id' => $row->organization_id, 'integration_id' => $row->id, 'provider_event' => $event->id, 'type' => $event->type, 'payload' => json_encode($body, JSON_THROW_ON_ERROR)]);

        return response()->json(['accepted' => true], 202);
    }
}
