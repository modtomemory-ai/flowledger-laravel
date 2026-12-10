<?php

namespace App\Integrations;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class MockProvider
{
    public function synchronize(string $event, int $attempt): void
    {
        try {
            $result = Http::asJson()->timeout(3)->withOptions(['allow_redirects' => false])
                ->withToken($this->signature($event, $attempt))->post(config('app.mock_url'), ['id' => $event, 'attempt' => $attempt]);
        } catch (ConnectionException) {
            throw new \DomainException('mock_unreachable');
        }
        if (! $result->successful()) {
            throw new \DomainException('mock_unavailable');
        }
    }

    public function signature(string $event, int $attempt): string
    {
        return hash_hmac('sha256', "mock:$event:$attempt", config('app.key'));
    }
}
