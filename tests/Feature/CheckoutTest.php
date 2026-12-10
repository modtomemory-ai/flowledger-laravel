<?php

use App\Services\ProcessEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;

uses(RefreshDatabase::class);

it('persists a sandbox checkout once and requests a refund through the SDK transport', function () {
    $this->seed();
    [$integration,$signing,$fixture,$payment] = stripeFixture();
    $transport = new class implements ClientInterface
    {
        public array $calls = [];

        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
        {
            $path = parse_url($absUrl, PHP_URL_PATH);
            $this->calls[] = [$method, $path, $headers, $params];
            $body = match ($path) {
                '/v1/customers' => ['object' => 'customer', 'id' => 'cus_fixture'],
                '/v1/checkout/sessions','/v1/checkout/sessions/cs_test_fixture' => ['object' => 'checkout.session', 'id' => 'cs_test_fixture', 'livemode' => false, 'url' => 'https://example.test/checkout'],
                '/v1/refunds' => ['object' => 'refund', 'id' => 're_fixture', 'status' => 'succeeded'],
                default => throw new LogicException('Unexpected transport call.')
            };

            return [json_encode($body), 200, []];
        }
    };
    ApiRequestor::setHttpClient($transport);
    try {
        $request = ['request_key' => (string) Str::uuid(), 'amount' => 12500, 'currency' => 'usd', 'customer_id' => $payment->customer_id];
        $r = $this->withToken(apiKey(scope: 'admin'))->postJson('/api/v1/payments', $request)->assertCreated();
        $id = $r->json('data.id');
        $this->postJson('/api/v1/payments', $request)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson('/api/v1/payments', array_merge($request, ['amount' => 999]))->assertConflict();
        $params = $transport->calls[1][3];
        expect($params['payment_intent_data']['metadata']['flowledger_payment'])->toBe($id)
            ->and($params['line_items'][0]['price_data']['unit_amount'])->toBe(12500)
            ->and(implode(' ', $transport->calls[1][2]))->toContain('checkout-'.$id);
        $fixture['data']['object']['metadata']['flowledger_payment'] = $id;
        $fixture['data']['object']['amount'] = 12500;
        deliverEvent($integration, $signing, $fixture)->assertAccepted();
        app(ProcessEvent::class)->run(DB::table('webhook_events')->where('integration_id', $integration)->value('id'));
        $this->postJson('/api/v1/payments/'.$id.'/refund')->assertStatus(202);
        expect($transport->calls[3][1])->toBe('/v1/refunds');
        $this->assertDatabaseHas('payments', ['id' => $id, 'status' => 'succeeded']);
    } finally {
        ApiRequestor::setHttpClient(CurlClient::instance());
    }
});
