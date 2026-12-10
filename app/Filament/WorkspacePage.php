<?php

namespace App\Filament;

use App\Domain\Ledger;
use App\Models\Organization;
use App\Services\Operations;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\WithPagination;

abstract class WorkspacePage extends Page
{
    use WithPagination;

    protected string $view = 'filament.workspace';

    public const AREA = '';

    public string $search = '';

    public string $scope = 'read';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function organization(): Organization
    {
        $org = Filament::getTenant();
        abort_unless($org instanceof Organization, 404);
        Gate::authorize('view', $org);

        return $org;
    }

    public function syncMock(Operations $ops): void
    {
        $ops->mock($this->organization(), auth()->user());
        Notification::make()->title('Mock sync queued')->success()->send();
    }

    public function replay(string $id, Operations $ops): void
    {
        $ops->replay($this->organization(), auth()->user(), $id);
        Notification::make()->title('Event queued for replay')->success()->send();
    }

    public function issueToken(Operations $ops): void
    {
        session()->flash('issued_token', $ops->token($this->organization(), auth()->user(), $this->scope));
    }

    protected function getViewData(): array
    {
        $org = $this->organization();
        $area = static::AREA;
        $data = compact('org', 'area');
        if (isset(Ledger::VIEWS[$area])) {
            return $data + ['rows' => Ledger::rows($org->id, $area, mb_substr($this->search, 0, 120))->paginate(12), 'columns' => Ledger::VIEWS[$area]];
        }
        if ($area === 'organizations') {
            return $data + ['members' => $org->members()->orderBy('name')->get()];
        }
        if ($area !== 'overview') {
            return $data;
        }
        $payments = DB::table('payments')->where('organization_id', $org->id);
        $events = DB::table('webhook_events')->where('organization_id', $org->id);
        $states = (clone $events)->where('type', '!=', 'mock.sync')->selectRaw('state, count(*) AS total')->groupBy('state')->pluck('total', 'state');
        $counts = (clone $payments)->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status');
        $settled = $counts->only(['succeeded', 'partially_refunded', 'refunded'])->sum();
        $terminal = $states->get('processed', 0) + $states->get('failed', 0);

        return $data + [
            'metrics' => ['Successful payments' => $settled, 'Failed payments' => $counts->get('failed', 0), 'Webhook success rate' => $terminal ? round(100 * $states->get('processed', 0) / $terminal).'%' : '—', 'Pending jobs' => $events->where('state', 'pending')->count()],
            'totals' => (clone $payments)->whereIn('status', ['succeeded', 'partially_refunded', 'refunded'])->selectRaw('currency, sum(amount-refunded) AS net')->groupBy('currency')->orderBy('currency')->get(),
            'counts' => $counts, 'activity' => Ledger::rows($org->id, 'audit-logs')->limit(6)->get(),
        ];
    }
}
