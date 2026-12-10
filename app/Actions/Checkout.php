<?php

namespace App\Actions;

use App\Integrations\StripeSandbox;
use App\Services\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Checkout
{
    public function __construct(private StripeSandbox $stripe) {}

    public function start(int $org, int $actor, array $data): array
    {
        $customer = DB::table('customers')->where('organization_id', $org)->where('id', $data['customer_id'])->firstOrFail();
        $client = $this->stripe->client($org);
        $payment = DB::transaction(function () use ($org, $actor, $data, $customer) {
            $id = (string) Str::uuid();
            $created = DB::table('payments')->insertOrIgnore(['id' => $id, 'organization_id' => $org, 'customer_id' => $customer->id, 'amount' => $data['amount'], 'currency' => $data['currency'], 'request_key' => $data['request_key']]);
            $row = DB::table('payments')->where(['organization_id' => $org, 'request_key' => $data['request_key']])->lockForUpdate()->firstOrFail();
            abort_unless($row->customer_id === $customer->id && (int) $row->amount === $data['amount'] && $row->currency === $data['currency'], 409, 'Idempotency key already used with different parameters.');
            if ($created) {
                Audit::record($org, 'payment.created', $id, $actor);
            }

            return $row;
        });
        if ($payment->checkout) {
            $session = $client->checkout->sessions->retrieve($payment->checkout);

            return ['id' => $payment->id, 'url' => $session->url, 'status' => $payment->status];
        }
        abort_if(now()->diffInHours($payment->created_at, true) >= 23, 409, 'Review expired checkout operation.');
        $stripeCustomer = $customer->stripe_id;
        if (! $stripeCustomer) {
            $remote = $client->customers->create(['email' => $customer->email, 'name' => $customer->name], ['idempotency_key' => 'customer-'.$customer->id]);
            $stripeCustomer = $remote->id;
            DB::table('customers')->where('id', $customer->id)->update(['stripe_id' => $stripeCustomer]);
        }
        $metadata = ['flowledger_payment' => $payment->id];
        $session = $client->checkout->sessions->create([
            'mode' => 'payment', 'payment_method_types' => ['card'], 'customer' => $stripeCustomer,
            'metadata' => $metadata, 'payment_intent_data' => ['metadata' => $metadata],
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => $payment->currency, 'unit_amount' => $payment->amount, 'product_data' => ['name' => 'FlowLedger sandbox payment']]]],
            'success_url' => url('/ops'), 'cancel_url' => url('/ops'),
        ], ['idempotency_key' => 'checkout-'.$payment->id]);
        throw_if($session->livemode, \DomainException::class, 'Unexpected live session.');
        DB::table('payments')->where('id', $payment->id)->update(['checkout' => $session->id]);

        return ['id' => $payment->id, 'url' => $session->url, 'status' => $payment->status];
    }

    public function refund(int $org, int $actor, string $id): void
    {
        $payment = DB::table('payments')->where(['organization_id' => $org, 'id' => $id])->firstOrFail();
        abort_unless($payment->status === 'succeeded' && $payment->intent, 409, 'Only a settled payment can be refunded.');
        $this->stripe->client($org)->refunds->create(['payment_intent' => $payment->intent], ['idempotency_key' => 'refund-full-'.$id]);
        Audit::record($org, 'payment.refund_requested', $id, $actor);
    }
}
