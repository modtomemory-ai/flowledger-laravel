<?php

namespace App\Filament\Pages;

use App\Domain\Ledger;
use App\Filament\WorkspacePage;
use Illuminate\Support\Facades\DB;

class WebhookEvents extends WorkspacePage
{
    public const AREA = 'webhook-events';

    protected static ?int $navigationSort = 5;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $title = 'Webhook Events';

    public ?string $selectedEvent = null;

    public function history(string $id): void
    {
        $row = Ledger::rows($this->organization()->id, 'webhook-events')->where('id', $id)->firstOrFail();
        $this->selectedEvent = $row->id;
    }

    protected function getViewData(): array
    {
        return parent::getViewData() + ['attempts' => DB::table('webhook_attempts')
            ->join('webhook_events', 'webhook_events.id', '=', 'webhook_attempts.webhook_event_id')
            ->where('webhook_events.organization_id', $this->organization()->id)->where('webhook_events.id', $this->selectedEvent)
            ->orderByDesc('webhook_attempts.id')->limit(25)->get(['webhook_attempts.created_at', 'outcome'])];
    }
}
