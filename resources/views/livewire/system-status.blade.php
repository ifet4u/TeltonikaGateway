<div>
    <div class="page-head">
        <div>
            <h1>{{ __('System & Settings') }}</h1>
            <p>{{ __('Inspect .env configuration, modem health, queue stats, and database maintenance.') }}</p>
        </div>
        <div class="actions">
            <button type="button" class="btn" wire:click="clearTokenCache">{{ __('Clear token cache') }}</button>
            <button type="button" class="btn" wire:click="pollNow">{{ __('Poll SMS now') }}</button>
            <button type="button" class="btn btn-primary" wire:click="refreshHealth">{{ __('Test connection') }}</button>
        </div>
    </div>

    @if ($flashMessage)
        <div class="alert alert-{{ $flashType }}">{{ $flashMessage }}</div>
    @endif

    <div class="grid-even">
        <div class="card">
            <h2>{{ __('Configuration (.env)') }}</h2>
            <table>
                <tr><td class="muted">TELTONIKA_BASE_URL</td><td><code>{{ config('teltonika.base_url') }}</code></td></tr>
                <tr><td class="muted">TELTONIKA_MODEM_ID</td><td><code>{{ config('teltonika.modem_id') }}</code></td></tr>
                <tr><td class="muted">TELTONIKA_BEARER_TOKEN</td><td><code>{{ $maskedEnvToken }}</code></td></tr>
                <tr><td class="muted">{{ __('Active token source') }}</td><td><span class="badge badge-info">{{ $tokenSource }}</span></td></tr>
                <tr><td class="muted">TELTONIKA_USERNAME</td><td><code>{{ config('teltonika.username') }}</code></td></tr>
                <tr><td class="muted">TELTONIKA_POLL_SECONDS</td><td><code>{{ config('teltonika.poll_seconds') }}s</code></td></tr>
                <tr><td class="muted">TELTONIKA_TOKEN_TTL</td><td><code>{{ config('teltonika.token_ttl') }}s</code></td></tr>
                <tr><td class="muted">{{ __('Queue name') }}</td><td><code>{{ config('teltonika.queue') }}</code></td></tr>
                <tr><td class="muted">{{ __('Timezone') }}</td><td><code>{{ config('app.timezone') }}</code></td></tr>
            </table>
        </div>

        <div class="card">
            <h2>{{ __('Gateway & Queue stats') }}</h2>
            <table>
                <tr><td class="muted">{{ __('Incoming stored') }}</td><td><strong>{{ $incomingCount }}</strong></td></tr>
                <tr><td class="muted">{{ __('Outgoing stored') }}</td><td><strong>{{ $outgoingCount }}</strong></td></tr>
                <tr><td class="muted">{{ __('Queued jobs') }}</td><td><strong>{{ $pendingJobs }}</strong></td></tr>
                <tr><td class="muted">{{ __('Failed jobs') }}</td><td><strong style="color: {{ $failedJobs > 0 ? 'var(--danger)' : 'var(--ok)' }};">{{ $failedJobs }}</strong></td></tr>
                <tr><td class="muted">{{ __('Last successful poll') }}</td><td><code>{{ $lastPoll ?? __('Never') }}</code></td></tr>
                <tr><td class="muted">{{ __('Last health check') }}</td><td><code>{{ $health['checked_at'] ?? __('Never') }}</code></td></tr>
            </table>

            <h3 style="margin-top:18px;">{{ __('Retention cleanup') }}</h3>
            <div style="display:flex; gap:10px; align-items:center;">
                <input type="number" wire:model="pruneDays" min="1" max="3650" style="max-width:120px;">
                <span class="muted small">{{ __('days') }}</span>
                <button type="button" class="btn btn-danger btn-sm" wire:click="pruneOld" wire:confirm="{{ __('Delete old messages from the database?') }}">{{ __('Run prune') }}</button>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('Teltonika device status') }}</h2>
        @if (!empty($health['reachable']))
            <div class="grid-even" style="margin-bottom:0;">
                <table>
                    <tr><td class="muted">{{ __('Model / Hostname') }}</td><td><code>{{ $health['device']['model'] ?? '—' }}</code> / <code>{{ $health['device']['hostname'] ?? '—' }}</code></td></tr>
                    <tr><td class="muted">{{ __('Firmware') }}</td><td><code>{{ $health['device']['fw_version'] ?? '—' }}</code></td></tr>
                    <tr><td class="muted">{{ __('Serial number') }}</td><td><code>{{ $health['device']['serial'] ?? '—' }}</code></td></tr>
                    <tr><td class="muted">MAC (eth1)</td><td><code>{{ $health['device']['mac_eth'] ?? '—' }}</code></td></tr>
                    <tr><td class="muted">Uptime</td><td>{{ $health['usage']['uptime'] ?? '—' }}</td></tr>
                </table>
                <table>
                    <tr><td class="muted">{{ __('Modem / Operator') }}</td><td>{{ $health['modem']['model'] ?? '—' }} &bull; <strong>{{ $health['modem']['operator'] ?? '—' }}</strong></td></tr>
                    <tr><td class="muted">{{ __('Network / Band') }}</td><td>{{ $health['modem']['conntype'] ?? '—' }} ({{ $health['modem']['band'] ?? '—' }})</td></tr>
                    <tr><td class="muted">{{ __('Signal / Temp') }}</td><td>{{ $health['modem']['signal'] ?? '—' }} dBm &bull; {{ $health['modem']['temperature'] ?? '—' }} °C</td></tr>
                    <tr><td class="muted">SIM / Netstate</td><td>{{ $health['modem']['simstate'] ?? '—' }} / {{ $health['modem']['netstate'] ?? '—' }}</td></tr>
                    <tr><td class="muted">{{ __('SMS storage') }}</td><td><code>{{ $health['storage']['msg_storage'] ?? '—' }}</code> (free: {{ $health['storage']['free'] ?? '—' }})</td></tr>
                </table>
            </div>
        @else
            <div class="alert alert-danger" style="margin-bottom:0;">
                {{ $health['error'] ?? __('Status not fetched yet. Click "Test connection".') }}
            </div>
        @endif
    </div>

    <div class="card">
        <h2>{{ __('Running worker & scheduler') }}</h2>
        <div class="muted small">{{ __('Run exactly 1 worker process for queue') }} <code>{{ config('teltonika.queue') }}</code>:</div>
        <pre>php artisan queue:work --queue={{ config('teltonika.queue') }} --tries=3 --timeout=30 --sleep=2</pre>
        <div class="muted small" style="margin-top:10px;">Scheduler:</div>
        <pre>php artisan schedule:work</pre>
    </div>
</div>
