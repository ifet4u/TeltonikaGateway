<div>
    <div class="page-head">
        <div>
            <h1>{{ __('Messages') }}</h1>
            <p>{{ __('View received/sent SMS, retry failures, and send test messages.') }}</p>
        </div>
        <div class="actions">
            <button type="button" class="btn btn-primary" wire:click="pollNow" wire:loading.attr="disabled">
                {{ __('Poll SMS now') }}
            </button>
        </div>
    </div>

    @if ($flashMessage)
        <div class="alert alert-{{ $flashType }}">{{ $flashMessage }}</div>
    @endif

    <div class="tabs">
        <button type="button" class="tab {{ $tab === 'incoming' ? 'active' : '' }}" wire:click="setTab('incoming')">{{ __('Incoming') }}</button>
        <button type="button" class="tab {{ $tab === 'outgoing' ? 'active' : '' }}" wire:click="setTab('outgoing')">{{ __('Outgoing') }}</button>
        <button type="button" class="tab {{ $tab === 'send' ? 'active' : '' }}" wire:click="setTab('send')">{{ __('+ Send SMS') }}</button>
    </div>

    @if ($tab === 'incoming')
        <div class="card">
            <div class="form-row" style="grid-template-columns: 1fr auto;">
                <div>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by sender or message text...') }}">
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>{{ __('Sender') }}</th>
                            <th>{{ __('Message') }}</th>
                            <th>{{ __('Time') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($incoming as $m)
                            <tr>
                                <td class="muted">#{{ $m->id }}</td>
                                <td><code>{{ $m->sender }}</code></td>
                                <td class="msg-body">{{ $m->body }}</td>
                                <td class="muted small">{{ $m->received_at?->format('d.m.Y H:i:s') ?? $m->created_at->format('d.m.Y H:i:s') }}</td>
                                <td style="white-space:nowrap;">
                                    <button type="button" class="btn btn-sm" wire:click="inspectIncoming({{ $m->id }})">JSON</button>
                                    <button type="button" class="btn btn-sm btn-danger" wire:click="deleteIncoming({{ $m->id }})" wire:confirm="{{ __('Delete this message from the database?') }}">{{ __('Delete') }}</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">{{ __('No incoming messages match the filter.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                {{ $incoming->links() }}
            </div>
        </div>
    @elseif ($tab === 'outgoing')
        <div class="card">
            <div class="form-row" style="grid-template-columns: 1.5fr 1fr 1fr;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by recipient or text...') }}">
                <select wire:model.live="statusFilter">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="pending">pending</option>
                    <option value="sending">sending</option>
                    <option value="sent">sent</option>
                    <option value="uncertain">uncertain</option>
                    <option value="failed">failed</option>
                </select>
                <select wire:model.live="clientFilter">
                    <option value="">{{ __('All clients') }}</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client }}">{{ $client }}</option>
                    @endforeach
                </select>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Recipient') }}</th>
                            <th>{{ __('Message') }}</th>
                            <th>Seg.</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Time') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($outgoing as $m)
                            @php
                                $badge = match ($m->status) {
                                    'sent' => 'badge-ok',
                                    'pending', 'sending' => 'badge-info',
                                    'uncertain' => 'badge-warn',
                                    default => 'badge-danger',
                                };
                            @endphp
                            <tr>
                                <td class="muted">#{{ $m->id }}</td>
                                <td><span class="badge badge-purple">{{ $m->client_app }}</span></td>
                                <td><code>{{ $m->recipient }}</code></td>
                                <td class="msg-body">
                                    {{ $m->body }}
                                    @if ($m->error)
                                        <div class="small" style="color:#fca5a5; margin-top:4px;">{{ $m->error }}</div>
                                    @endif
                                </td>
                                <td class="muted small">{{ $m->encoding }}<br>{{ $m->segments }}×</td>
                                <td>
                                    <span class="badge {{ $badge }}">{{ $m->status }}</span>
                                    <div class="muted small">#{{ $m->attempts }}</div>
                                </td>
                                <td class="muted small">{{ $m->sent_at?->format('d.m.Y H:i:s') ?? '—' }}</td>
                                <td style="white-space:nowrap;">
                                    @if (in_array($m->status, ['failed', 'uncertain'], true))
                                        <button type="button" class="btn btn-sm btn-warn" wire:click="retryOutgoing({{ $m->id }})"
                                            wire:confirm="{{ $m->status === 'uncertain' ? __('This message is marked uncertain (it may already have been sent). Send again anyway?') : __('Retry sending this message?') }}">
                                            {{ __('Retry') }}
                                        </button>
                                    @endif
                                    <button type="button" class="btn btn-sm" wire:click="inspectOutgoing({{ $m->id }})">{{ __('Details') }}</button>
                                    <button type="button" class="btn btn-sm btn-danger" wire:click="deleteOutgoing({{ $m->id }})" wire:confirm="{{ __('Delete this message from the database?') }}">{{ __('Delete') }}</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="muted">{{ __('No outgoing messages match the filter.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                {{ $outgoing->links() }}
            </div>
        </div>
    @else
        <div class="card" style="max-width:700px;">
            <h2>{{ __('Send a new SMS') }}</h2>
            <form wire:submit="sendSms">
                <div style="margin-bottom:14px;">
                    <label for="sendTo">{{ __('Recipient phone number (E.164)') }}</label>
                    <input id="sendTo" type="text" wire:model="sendTo" placeholder="+15551234567">
                    @error('sendTo') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-bottom:14px;">
                    <label for="sendBody">{{ __('Message text') }}</label>
                    <textarea id="sendBody" rows="5" wire:model.live.debounce.150ms="sendBody" placeholder="{{ __('Enter message text...') }}"></textarea>
                    @error('sendBody') <div class="field-error">{{ $message }}</div> @enderror
                    <div class="muted small" style="margin-top:6px;">
                        {{ __('Encoding') }}: <code>{{ strtoupper($encodingPreview['encoding']) }}</code>
                        &bull; {{ __('Length') }}: <strong>{{ $encodingPreview['length'] }}</strong> {{ __('chars') }}
                        &bull; {{ __('Segments') }}: <strong>{{ $encodingPreview['segments'] }}</strong>
                        @if ($encodingPreview['encoding'] === 'ucs2')
                            <span style="color:var(--warn);"> ({{ __('Non-GSM characters reduce limit to 70/67 chars per SMS') }})</span>
                        @endif
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Queue message') }}</button>
            </form>
        </div>
    @endif

    @if ($inspectPayload)
        <div class="card">
            <h2>
                <span>{{ $inspectPayload['title'] }}</span>
                <button type="button" class="btn btn-sm" wire:click="closeInspect">{{ __('Close') }}</button>
            </h2>
            <pre>{{ json_encode($inspectPayload['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    @endif
</div>
