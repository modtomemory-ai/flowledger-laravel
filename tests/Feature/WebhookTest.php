<?php

use App\Services\Operations;
use App\Services\ProcessEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);
beforeEach(function () {
    $this->seed();
});

it('rejects invalid, stale and live envelopes before persistence', function () {
    [$id,$key,$event] = stripeFixture();
    deliverEvent($id, 'wrong', $event)->assertBadRequest();
    deliverEvent($id, $key, $event, -600)->assertBadRequest();
    $event['livemode'] = true;
    deliverEvent($id, $key, $event)->assertBadRequest();
    $this->assertDatabaseMissing('webhook_events', ['integration_id' => $id]);
});

it('retains one inbox row on duplicate delivery and never creates an extra payment', function () {
    [$id,$key,$event,$payment] = stripeFixture();
    $before = DB::table('payments')->count();
    deliverEvent($id, $key, $event)->assertAccepted();
    deliverEvent($id, $key, $event)->assertAccepted();
    $eventId = DB::table('webhook_events')->where('integration_id', $id)->sole()->id;
    app(ProcessEvent::class)->run($eventId);
    app(ProcessEvent::class)->run($eventId);
    expect(DB::table('payments')->count())->toBe($before)->and(DB::table('webhook_attempts')->where('webhook_event_id', $eventId)->count())->toBe(1);
    $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'succeeded']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'payment.succeeded', 'subject' => $payment->id]);
});

it('preserves full refunds across late success and failure events', function () {
    [$id,$key,$event,$payment] = stripeFixture();
    $intent = $event['data']['object'];
    foreach (['charge.refunded', 'payment_intent.succeeded', 'payment_intent.payment_failed'] as $type) {
        $event['type'] = $type;
        $event['id'] = 'evt_'.Str::random(16);
        $event['data']['object'] = $type === 'charge.refunded' ? array_merge($intent, ['object' => 'charge', 'id' => 'ch_fixture', 'payment_intent' => $intent['id'], 'amount_refunded' => $intent['amount']]) : $intent;
        deliverEvent($id, $key, $event)->assertAccepted();
        app(ProcessEvent::class)->run(DB::table('webhook_events')->where('provider_event', $event['id'])->value('id'));
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'refunded', 'refunded' => $payment->amount]);
    }
});

it('durably schedules backoff and recovers the mock sync', function () {
    Http::fakeSequence()->push([], 503)->push(['accepted' => true]);
    $id = app(Operations::class)->mock(demoOrg(), demoUser());
    app(ProcessEvent::class)->run($id);
    $this->assertDatabaseHas('webhook_events', ['id' => $id, 'tries' => 1, 'state' => 'pending']);
    app(ProcessEvent::class)->run($id);
    Http::assertSentCount(1);
    $this->travel(6)->seconds();
    app(ProcessEvent::class)->run($id);
    $this->assertDatabaseHas('webhook_events', ['id' => $id, 'tries' => 2, 'state' => 'processed']);
});

it('stops at five attempts for an uncorrelated signed event', function () {
    [$id,$key,$event] = stripeFixture();
    $event['data']['object']['metadata']['flowledger_payment'] = (string) Str::uuid();
    deliverEvent($id, $key, $event)->assertAccepted();
    $eventId = DB::table('webhook_events')->where('integration_id', $id)->value('id');
    for ($i = 0; $i < 6; $i++) {
        app(ProcessEvent::class)->run($eventId);
        $this->travel(3)->minutes();
    }
    $this->assertDatabaseHas('webhook_events', ['id' => $eventId, 'state' => 'failed', 'tries' => 5]);
});
