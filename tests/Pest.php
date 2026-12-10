<?php

use App\Models\Organization;
use App\Models\User;
use App\Services\Operations;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Integration');

function demoOrg(string $name = 'Northstar Studio'): Organization
{
    return Organization::where('name', $name)->firstOrFail();
}
function demoUser(string $email = 'owner@northstar.example'): User
{
    return User::where('email', $email)->firstOrFail();
}
function apiKey(string $email = 'owner@northstar.example', string $scope = 'read'): string
{
    $user = demoUser($email);

    return app(Operations::class)->token($user->organizations()->firstOrFail(), $user, $scope);
}
function stripeFixture(): array
{
    $org = demoOrg();
    $integration = (string) Str::uuid();
    $signing = 'whsec_'.Str::random(32);
    $secret = 'sk_test_'.Str::random(32);
    DB::table('integrations')->insert(['id' => $integration, 'organization_id' => $org->id, 'provider' => 'stripe', 'credentials' => Crypt::encryptString(json_encode(compact('signing', 'secret')))]);
    $payment = DB::table('payments')->where(['organization_id' => $org->id, 'status' => 'pending'])->firstOrFail();
    $event = ['id' => 'evt_'.Str::random(16), 'object' => 'event', 'livemode' => false, 'type' => 'payment_intent.succeeded', 'data' => ['object' => [
        'id' => 'pi_'.Str::random(16), 'object' => 'payment_intent', 'metadata' => ['flowledger_payment' => $payment->id], 'currency' => $payment->currency, 'amount' => (int) $payment->amount,
    ]]];

    return [$integration, $signing, $event, $payment];
}
function deliverEvent(string $integration, string $signing, array $event, int $offset = 0)
{
    $body = json_encode($event, JSON_THROW_ON_ERROR);
    $time = time() + $offset;

    return test()->call('POST', '/api/webhooks/stripe/'.$integration, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t=$time,v1=".hash_hmac('sha256', $time.'.'.$body, $signing)], $body);
}
