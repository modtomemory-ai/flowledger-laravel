<?php

namespace App\Jobs;

use App\Services\ProcessEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public string $eventId) {}

    public function backoff(): array
    {
        return [5, 10, 20, 40];
    }

    public function handle(ProcessEvent $processor): void
    {
        $processor->run($this->eventId);
    }
}
