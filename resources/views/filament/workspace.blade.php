<x-filament-panels::page>
    <div class="ledger">
        @if ($org->synthetic)
            <p class="sample"><span></span> Synthetic demonstration data · {{ $org->name }}</p>
        @endif
        @if ($area === 'overview')
            <section class="balance">
                <div><small>PAYMENT OPERATIONS</small>
                    <h2>Net settled volume</h2>
                    <p>Successful payments less recorded refunds</p>
                </div>
                <div>
                    @forelse($totals as $total)
                        <strong>{{ strtoupper($total->currency) }}
                        {{ number_format($total->net / 100, 2) }}</strong>@empty<strong>—</strong>
                    @endforelse
                </div>
            </section>
            <div class="metric-grid">
                @foreach ($metrics as $label => $value)
                    <article><span>{{ $label }}</span><b>{{ $value }}</b></article>
                @endforeach
            </div>
            <div class="ledger-grid">
                <section class="box">
                    <h2>Payment outcomes</h2>
                    @forelse($counts as $state=>$count)
                        <div class="bar-row">
                            <div>{{ ucfirst(str_replace('_', ' ', $state)) }} <b>{{ $count }}</b></div><progress
                                value="{{ $count }}" max="{{ max(1, $counts->sum()) }}"
                                aria-label="{{ $state }}"></progress>
                    </div>@empty<p>No payment activity yet.</p>
                    @endforelse
                </section>
                <section class="box">
                    <h2>Recent activity</h2>
                    @forelse($activity as $log)
                        <div class="activity">
                            <span>{{ $log->action }}</span><time>{{ substr($log->created_at, 0, 16) }}</time></div>
                    @empty<p>No operations recorded yet.</p>
                    @endforelse
                </section>
            </div>
        @elseif($area === 'organizations')
            <section class="box">
                <h2>{{ $org->name }}</h2>
                @foreach ($members as $member)
                    <div class="activity"><span>{{ $member->name }}</span><b>{{ ucfirst($member->pivot->role) }}</b>
                    </div>
                @endforeach
            </section>
            @can('manage', $org)
                <section class="box">
                    <h2>Manage membership</h2>
                    <form wire:submit="saveMember"><label>Registered email <input required type="email"
                                wire:model="email"></label><label>Role <select wire:model="role">
                                <option value="viewer">Viewer</option>
                                <option value="developer">Developer</option>
                                @if ($members->firstWhere('id', auth()->id())?->pivot->role === 'owner')
                                    <option value="administrator">Administrator</option>
                                @endif
                            </select>
                        </label><x-filament::button type="submit">Save membership</x-filament::button></form>
                    @error('email')
                        <p role="alert">{{ $message }}</p>
                    @enderror
                </section>
            @endcan
        @elseif($area === 'settings')
            <section class="box">
                <h2>Organization API token</h2>
                <p>Tokens expire after 24 hours and apply to {{ $org->name }}.</p>
                <form wire:submit="issueToken"><label>Permissions <select wire:model="scope">
                            <option value="read">Read only</option>
                            @can('operate', $org)
                                <option value="write">Read and operate</option>
                                @endcan @can('manage', $org)
                                <option value="admin">Administrative operations</option>
                            @endcan
                        </select>
                    </label><x-filament::button type="submit">Generate token</x-filament::button></form>
                @if (session('issued_token'))
                    <p role="status">Copy this token now.</p><code class="token">{{ session('issued_token') }}</code>
                @endif
            </section>
        @else
            <div class="controls"><label>Search records <input wire:model.live.debounce.350ms="search" maxlength="120"
                        type="search"></label>
                @if ($area === 'integrations')
                    @can('operate', $org)
                        <x-filament::button wire:click="syncMock" wire:loading.attr="disabled">Run mock
                            sync</x-filament::button>
                    @endcan
                @endif
            </div>
            <div wire:loading.delay role="status">Loading records…</div>
            <div class="scroll">
                <table>
                    <thead>
                        <tr>
                            @foreach ($columns as $col)
                                <th scope="col">{{ ucfirst(str_replace('_', ' ', $col)) }}</th>
                                @endforeach @if ($area === 'failed-jobs')
                                    <th>Recovery</th>
                                @elseif($area === 'webhook-events')
                                    <th>Attempts</th>
                                @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                @foreach ($columns as $col)
                                    <td>{{ $row->$col ?? '—' }}</td>
                                    @endforeach @if ($area === 'failed-jobs')
                                        <td>
                                            @can('operate', $org)
                                                <x-filament::button
                                                    wire:click="replay('{{ $row->id }}')">Replay</x-filament::button>
                                            @endcan
                                        </td>
                                    @elseif($area === 'webhook-events')
                                        <td><x-filament::button
                                                wire:click="history('{{ $row->id }}')">History</x-filament::button>
                                        </td>
                                    @endif
                            </tr>
                        @empty<tr>
                                <td colspan="{{ count($columns) + 1 }}">No matching records.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>{{ $rows->links() }}
            @if ($area === 'webhook-events' && $this->selectedEvent)
                <section class="box">
                    <h2>Processing history</h2>
                    @forelse($attempts as $attempt)
                        <div class="activity">
                        <span>{{ $attempt->outcome }}</span><time>{{ $attempt->created_at }}</time></div>@empty<p>
                            Awaiting first attempt.</p>
                    @endforelse
                </section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
