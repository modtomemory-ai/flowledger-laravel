<?php

namespace App\Services;

use App\Integrations\MockProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProcessEvent
{
    public function run(string $id): void
    {
        DB::transaction(function () use ($id) {
            $event = DB::table('webhook_events')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($event->state !== 'pending' || now()->lt($event->available_at)) {
                return;
            }
            $tries = $event->tries + 1;
            try {
                DB::transaction(function () use ($event, $tries) {
                    if ($event->type === 'mock.sync') {
                        app(MockProvider::class)->synchronize($event->id, $tries);
                        Audit::record($event->organization_id, 'mock.recovered', $event->id);
                    } else {
                        $this->applyPayment($event);
                    }
                });
                $state = 'processed';
                $outcome = 'processed';
            } catch (\DomainException $failure) {
                $state = $tries >= 5 ? 'failed' : 'pending';
                $outcome = $failure->getMessage();
            }
            DB::table('webhook_events')->where('id', $id)->update(['state' => $state, 'tries' => $tries, 'dispatch_after' => now(), 'available_at' => now()->addSeconds(5 * 2 ** ($tries - 1))]);
            DB::table('webhook_attempts')->insert(['webhook_event_id' => $id, 'outcome' => $outcome]);
            Audit::record($event->organization_id, 'event.'.($state === 'pending' ? 'retry_scheduled' : $state), $id);
        }, 3);
    }

    private function applyPayment(object $event): void
    {
        $data = json_decode($event->payload, true, flags: JSON_THROW_ON_ERROR);
        $query = DB::table('payments')->where('organization_id', $event->organization_id);
        if (Str::isUuid($data['reference'] ?? null)) {
            $query->where('id', $data['reference']);
        } elseif (! empty($data['intent'])) {
            $query->where('intent', $data['intent']);
        } else {
            throw new \DomainException('missing_reference');
        }
        $row = $query->lockForUpdate()->first();
        if (! $row) {
            throw new \DomainException('unknown_payment');
        }
        if ($row->currency !== $data['currency'] || (int) $row->amount !== $data['amount'] || empty($data['intent']) || ($row->intent && $row->intent !== $data['intent'])) {
            throw new \DomainException('payment_mismatch');
        }
        $refunded = (int) $row->refunded;
        if ($event->type === 'charge.refunded') {
            if (! is_int($data['refunded']) || $data['refunded'] <= 0 || $data['refunded'] > $row->amount) {
                throw new \DomainException('refund_mismatch');
            }
            $refunded = max($refunded, $data['refunded']);
        }
        $status = match (true) {
            $refunded === (int) $row->amount => 'refunded',
            $refunded > 0 => 'partially_refunded',
            $row->status === 'succeeded', $event->type === 'payment_intent.succeeded', $event->type === 'checkout.session.completed' && $data['paid'] => 'succeeded',
            $event->type === 'payment_intent.payment_failed' => 'failed',
            default => $row->status
        };
        DB::table('payments')->where('id', $row->id)->update(['intent' => $data['intent'], 'status' => $status, 'refunded' => $refunded]);
        if ($row->status !== $status || (int) $row->refunded !== $refunded) {
            Audit::record($event->organization_id, 'payment.'.$status, $row->id);
        }
    }
}
