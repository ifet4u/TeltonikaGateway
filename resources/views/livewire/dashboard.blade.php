<div>
    <div class="page-head">
        <div>
            <h1>{{ __('System overview') }}</h1>
            <p>{{ __('Central SMS proxy for') }} Teltonika {{ $health['device']['model'] ?? 'RUT240' }} &bull; {{ config('teltonika.base_url') }}</p>
        </div>
        <div class="actions">
            <button type="button" class="btn" wire:click="refreshHealth" wire:loading.attr="disabled">
                {{ __('Refresh status') }}
            </button>
            <button type="button" class="btn btn-primary" wire:click="pollNow" wire:loading.attr="disabled">
                {{ __('Poll SMS now') }}
            </button>
        </div>
    </div>

    @if ($flashMessage)
        <div class="alert alert-{{ $flashType }}">{{ $flashMessage }}</div>
    @endif

    @if (($statusCounts['uncertain'] ?? 0) > 0)
        <div class="alert alert-warn">
            <strong>{{ __('Attention:') }}</strong> {{ $statusCounts['uncertain'] }}
            {{ __('messages marked uncertain (read timeout after send). Check manually before retrying in') }}
            <a href="{{ route('messages', ['tab' => 'outgoing']) }}" style="color:#fef08a;text-decoration:underline;">{{ __('Messages') }}</a>.
        </div>
    @endif

    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-label">{{ __('Router status') }}</div>
            <div class="kpi-value">
                @if (!empty($health['reachable']))
                    <span style="color:var(--ok);">{{ __('Online') }}</span>
                @else
                    <span style="color:var(--danger);">{{ __('Offline') }}</span>
                @endif
            </div>
            <div class="kpi-sub">
                @if (!empty($health['modem']['operator']))
                    {{ $health['modem']['operator'] }} &bull; {{ $health['modem']['conntype'] ?? '' }}
                @else
                    {{ __('Click "Refresh status"') }}
                @endif
            </div>
        </div>

        <div class="kpi">
            <div class="kpi-label">{{ __('Modem signal') }}</div>
            <div class="kpi-value" style="color: {{ $signalDbm !== null && $signalDbm >= -85 ? 'var(--ok)' : 'var(--warn)' }};">
                {{ $signalDbm !== null ? $signalDbm.' dBm' : 'N/A' }}
            </div>
            <div class="meter"><span style="width:{{ $signalPct }}%; background:{{ $signalDbm !== null && $signalDbm >= -85 ? 'var(--ok)' : 'var(--warn)' }};"></span></div>
        </div>

        <div class="kpi">
            <div class="kpi-label">{{ __('Received SMS') }}</div>
            <div class="kpi-value">{{ $incomingTotal }}</div>
            <div class="kpi-sub">{{ __('Today') }}: {{ $incomingToday }} &bull; {{ __('Last poll') }}: {{ $lastPoll ? $lastPoll->diffForHumans() : __('Never') }}</div>
        </div>

        <div class="kpi">
            <div class="kpi-label">{{ __('Sent SMS') }}</div>
            <div class="kpi-value">{{ $statusCounts['sent'] }}</div>
            <div class="kpi-sub">{{ __('Today') }}: {{ $outgoingToday }} &bull; {{ __('Pending') }}: {{ $statusCounts['pending'] }}</div>
        </div>

        <div class="kpi">
            <div class="kpi-label">{{ __('Errors / Uncertain') }}</div>
            <div class="kpi-value" style="color: {{ ($statusCounts['failed'] + $statusCounts['uncertain']) > 0 ? 'var(--warn)' : 'var(--text)' }};">
                {{ $statusCounts['failed'] + $statusCounts['uncertain'] }}
            </div>
            <div class="kpi-sub">{{ __('Failed') }}: {{ $statusCounts['failed'] }} &bull; {{ __('Uncertain') }}: {{ $statusCounts['uncertain'] }}</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h2>
                <span>{{ __('SMS traffic (last 14 days)') }}</span>
                <span class="badge badge-info">14d</span>
            </h2>
            @php
                $svgW = 680;
                $svgH = 220;
                $padL = 34;
                $padR = 12;
                $padT = 14;
                $padB = 28;
                $plotW = $svgW - $padL - $padR;
                $plotH = $svgH - $padT - $padB;
                $groupW = $plotW / count($dailyChart);
                $barW = max(5, min(14, ($groupW - 8) / 2));
            @endphp
            <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" style="width:100%; height:auto; display:block;">
                @for ($g = 0; $g <= 4; $g++)
                    @php
                        $gy = $padT + ($plotH * $g / 4);
                        $gVal = (int) round($maxDaily * (4 - $g) / 4);
                    @endphp
                    <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" stroke="#23334e" stroke-dasharray="3,3" stroke-width="1"/>
                    <text x="{{ $padL - 6 }}" y="{{ $gy + 4 }}" text-anchor="end" fill="#64748b" font-size="10">{{ $gVal }}</text>
                @endfor

                @foreach ($dailyChart as $idx => $d)
                    @php
                        $cx = $padL + ($idx * $groupW) + ($groupW / 2);
                        $hIn = ($d['in'] / $maxDaily) * $plotH;
                        $hOut = ($d['out'] / $maxDaily) * $plotH;
                        $yIn = $padT + $plotH - $hIn;
                        $yOut = $padT + $plotH - $hOut;
                    @endphp
                    <rect x="{{ $cx - $barW - 1 }}" y="{{ $yIn }}" width="{{ $barW }}" height="{{ max(0, $hIn) }}" rx="2" fill="#38bdf8">
                        <title>{{ $d['label'] }} — {{ __('Received') }}: {{ $d['in'] }}</title>
                    </rect>
                    <rect x="{{ $cx + 1 }}" y="{{ $yOut }}" width="{{ $barW }}" height="{{ max(0, $hOut) }}" rx="2" fill="#22c55e">
                        <title>{{ $d['label'] }} — {{ __('Sent') }}: {{ $d['out'] }}</title>
                    </rect>
                    @if ($idx % 2 === 0 || $idx === count($dailyChart) - 1)
                        <text x="{{ $cx }}" y="{{ $svgH - 8 }}" text-anchor="middle" fill="#94a3b8" font-size="10">{{ $d['label'] }}</text>
                    @endif
                @endforeach
            </svg>
            <div class="legend">
                <span><span class="dot" style="background:#38bdf8;"></span>{{ __('Received SMS') }}</span>
                <span><span class="dot" style="background:#22c55e;"></span>{{ __('Sent SMS') }}</span>
            </div>
        </div>

        <div class="card">
            <h2>
                <span>{{ __('Outgoing status') }}</span>
                <span class="badge badge-muted">{{ __('Total') }}: {{ $statusTotal }}</span>
            </h2>
            @php
                $r = 62;
                $c = 2 * M_PI * $r;
                $segments = [
                    ['key' => 'sent', 'label' => __('Sent'), 'color' => '#22c55e', 'val' => $statusCounts['sent']],
                    ['key' => 'pending', 'label' => __('Pending'), 'color' => '#38bdf8', 'val' => $statusCounts['pending']],
                    ['key' => 'uncertain', 'label' => __('Uncertain'), 'color' => '#f59e0b', 'val' => $statusCounts['uncertain']],
                    ['key' => 'failed', 'label' => __('Failed'), 'color' => '#ef4444', 'val' => $statusCounts['failed']],
                ];
                $offset = 0;
            @endphp
            <div style="display:flex; align-items:center; justify-content:center; gap:22px; flex-wrap:wrap; padding-top:6px;">
                <svg width="166" height="166" viewBox="0 0 166 166">
                    <circle cx="83" cy="83" r="{{ $r }}" fill="none" stroke="#1e293b" stroke-width="20"/>
                    @if ($statusTotal > 0)
                        @foreach ($segments as $seg)
                            @if ($seg['val'] > 0)
                                @php $len = ($seg['val'] / $statusTotal) * $c; @endphp
                                <circle cx="83" cy="83" r="{{ $r }}" fill="none"
                                    stroke="{{ $seg['color'] }}"
                                    stroke-width="20"
                                    stroke-dasharray="{{ $len }} {{ $c - $len }}"
                                    stroke-dashoffset="{{ -$offset }}"
                                    transform="rotate(-90 83 83)"/>
                                @php $offset += $len; @endphp
                            @endif
                        @endforeach
                    @endif
                    <text x="83" y="80" text-anchor="middle" fill="#e2e8f0" font-size="24" font-weight="700">{{ $statusTotal }}</text>
                    <text x="83" y="98" text-anchor="middle" fill="#94a3b8" font-size="11">{{ strtolower(__('Total')) }}</text>
                </svg>

                <div style="display:flex; flex-direction:column; gap:8px; min-width:130px;">
                    @foreach ($segments as $seg)
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:14px; font-size:13px;">
                            <span><span class="dot" style="background:{{ $seg['color'] }};"></span>{{ $seg['label'] }}</span>
                            <strong>{{ $seg['val'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if (!empty($health['usage']))
        <div class="card">
            <h2>
                <span>{{ __('Router resources') }}</span>
                <span class="badge badge-info">Uptime: {{ $health['usage']['uptime'] ?? 'N/A' }}</span>
            </h2>
            <div class="grid-even" style="margin-bottom:0;">
                <div>
                    <div style="display:flex; justify-content:space-between; font-size:13px;">
                        <span class="muted">{{ __('RAM usage') }}</span>
                        <strong>{{ number_format((float) ($health['usage']['ram_percentage'] ?? 0), 1) }}% ({{ number_format((float) ($health['usage']['ram_used'] ?? 0), 1) }} / {{ number_format((float) ($health['usage']['ram_total'] ?? 0), 1) }} MB)</strong>
                    </div>
                    <div class="meter"><span style="width:{{ min(100, (float) ($health['usage']['ram_percentage'] ?? 0)) }}%; background:{{ ($health['usage']['ram_percentage'] ?? 0) > 85 ? 'var(--warn)' : 'var(--accent)' }};"></span></div>
                </div>
                <div>
                    <div style="display:flex; justify-content:space-between; font-size:13px;">
                        <span class="muted">Flash (/overlay)</span>
                        <strong>{{ number_format((float) ($health['usage']['flash_percentage'] ?? 0), 1) }}% ({{ __('Free') }} {{ number_format((float) ($health['usage']['flash_free'] ?? 0), 2) }} MB)</strong>
                    </div>
                    <div class="meter"><span style="width:{{ min(100, (float) ($health['usage']['flash_percentage'] ?? 0)) }}%; background:var(--ok);"></span></div>
                </div>
            </div>
        </div>
    @endif

    <div class="grid-even">
        <div class="card">
            <h2>
                <span>{{ __('Latest received') }}</span>
                <a href="{{ route('messages', ['tab' => 'incoming']) }}" class="btn btn-sm">{{ __('All messages') }}</a>
            </h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('Sender') }}</th><th>{{ __('Message') }}</th><th>{{ __('Time') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentIncoming as $m)
                            <tr>
                                <td><code>{{ $m->sender }}</code></td>
                                <td class="truncate">{{ $m->body }}</td>
                                <td class="muted small">{{ $m->received_at?->format('d.m H:i') ?? $m->created_at->format('d.m H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">{{ __('No received messages.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>
                <span>{{ __('Latest sent') }}</span>
                <a href="{{ route('messages', ['tab' => 'outgoing']) }}" class="btn btn-sm">{{ __('All messages') }}</a>
            </h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>{{ __('Recipient') }}</th><th>{{ __('Client') }}</th><th>{{ __('Status') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentOutgoing as $m)
                            <tr>
                                <td><code>{{ $m->recipient }}</code></td>
                                <td class="muted small">{{ $m->client_app }}</td>
                                <td>
                                    @php
                                        $badge = match ($m->status) {
                                            'sent' => 'badge-ok',
                                            'pending', 'sending' => 'badge-info',
                                            'uncertain' => 'badge-warn',
                                            default => 'badge-danger',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ $m->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">{{ __('No sent messages.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
