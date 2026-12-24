<div>
    <div class="page-head">
        <div>
            <h1>{{ __('API Tokens & Webhooks') }}</h1>
            <p>{{ __('Manage client access for your apps (Sanctum tokens).') }}</p>
        </div>
        <div class="actions">
            <button type="button" class="btn" onclick="copyToClipboard('{{ route('docs.markdown') }}', this)">{{ __('Copy agent link (.md)') }}</button>
            <a href="{{ route('docs.markdown', ['download' => 1]) }}" class="btn">{{ __('Download .md') }}</a>
            <a href="{{ route('docs.openapi') }}" target="_blank" class="btn">OpenAPI JSON</a>
            <a href="{{ route('docs.index') }}" target="_blank" class="btn btn-primary">{{ __('Open HTML guide') }}</a>
        </div>
    </div>

    @if ($flashMessage)
        <div class="alert alert-{{ $flashType }}">{{ $flashMessage }}</div>
    @endif

    @if ($plainTextToken)
        <div class="card" style="border-color: rgba(34, 197, 94, 0.5);">
            <h2>
                <span style="color:var(--ok);">{{ $createdTokenName }}</span>
                <button type="button" class="btn btn-primary btn-sm" onclick="copyToClipboard('{{ $plainTextToken }}', this)">{{ __('Copy token') }}</button>
            </h2>
            <pre style="color:#86efac;">{{ $plainTextToken }}</pre>
            <div class="muted small" style="margin-top:8px;">{{ __('Sample send request:') }}</div>
            <pre>curl -X POST {{ $apiBase }}/sms/send \
  -H "Authorization: Bearer {{ $plainTextToken }}" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: test-001" \
  -d '{"to":"+15551234567","message":"Hello from API"}'</pre>
        </div>
    @endif

    <div class="grid-even">
        <div class="card">
            <h2>{{ __('Create API token') }}</h2>
            <form wire:submit="createToken">
                <div style="margin-bottom:12px;">
                    <label for="tokenName">{{ __('Client app name') }}</label>
                    <input id="tokenName" type="text" wire:model="tokenName" placeholder="dotnet, android, app-1">
                    @error('tokenName') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-bottom:12px;">
                    <label>{{ __('Abilities') }}</label>
                    <div class="checkbox-group">
                        <label class="checkbox-item"><input type="checkbox" wire:model="selectedAbilities" value="sms:send"> sms:send</label>
                        <label class="checkbox-item"><input type="checkbox" wire:model="selectedAbilities" value="sms:read"> sms:read</label>
                        <label class="checkbox-item"><input type="checkbox" wire:model="selectedAbilities" value="sms:health"> sms:health</label>
                        <label class="checkbox-item"><input type="checkbox" wire:model="selectedAbilities" value="sms:admin"> sms:admin</label>
                    </div>
                    @error('selectedAbilities') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary">{{ __('Generate token') }}</button>
            </form>
        </div>

        <div class="card">
            <h2>{{ __('Add internal webhook (optional)') }}</h2>
            <form wire:submit="addWebhook">
                <div style="margin-bottom:12px;">
                    <label for="whClient">{{ __('Client') }}</label>
                    <input id="whClient" type="text" wire:model="webhookClient" placeholder="app-1">
                    @error('webhookClient') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div style="margin-bottom:12px;">
                    <label for="whUrl">{{ __('Webhook URL') }}</label>
                    <input id="whUrl" type="url" wire:model="webhookUrl" placeholder="https://app.example.com/api/sms-webhook">
                    @error('webhookUrl') <div class="field-error">{{ $message }}</div> @enderror
                </div>

                <div class="muted small" style="margin-bottom:12px;">
                    {{ __('Signed with') }} <code>X-Webhook-Signature</code> (HMAC-SHA256 / <code>SMS_WEBHOOK_SECRET</code>).
                </div>

                <button type="submit" class="btn btn-primary">{{ __('Save webhook') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('Active API tokens') }}</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>{{ __('Application') }}</th>
                        <th>{{ __('Abilities') }}</th>
                        <th>{{ __('Last used') }}</th>
                        <th>{{ __('Created') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tokens as $t)
                        <tr>
                            <td class="muted">#{{ $t->id }}</td>
                            <td><strong>{{ $t->name }}</strong></td>
                            <td>
                                @foreach (($t->abilities ?? []) as $ab)
                                    <span class="badge badge-info">{{ $ab }}</span>
                                @endforeach
                            </td>
                            <td class="muted small">{{ $t->last_used_at?->diffForHumans() ?? __('Never') }}</td>
                            <td class="muted small">{{ $t->created_at?->format('d.m.Y H:i') }}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-danger" wire:click="revokeToken({{ $t->id }})" wire:confirm="{{ __('Revoke') }} '{{ $t->name }}'?">{{ __('Revoke') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">{{ __('No tokens created yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('Registered webhooks') }}</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Client') }}</th>
                        <th>URL</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Last response') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($webhooks as $wh)
                        <tr>
                            <td><strong>{{ $wh->client_app }}</strong></td>
                            <td><code>{{ $wh->url }}</code></td>
                            <td>
                                <span class="badge {{ $wh->is_active ? 'badge-ok' : 'badge-muted' }}">
                                    {{ $wh->is_active ? __('Active') : __('Paused') }}
                                </span>
                            </td>
                            <td class="small">
                                @if ($wh->last_status !== null)
                                    <span class="badge {{ $wh->last_status >= 200 && $wh->last_status < 300 ? 'badge-ok' : 'badge-danger' }}">HTTP {{ $wh->last_status }}</span>
                                    <div class="muted">{{ $wh->last_sent_at?->diffForHumans() }}</div>
                                    @if ($wh->last_error)
                                        <div style="color:#fca5a5;">{{ $wh->last_error }}</div>
                                    @endif
                                @else
                                    <span class="muted">{{ __('Never called') }}</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="btn btn-sm" wire:click="toggleWebhook({{ $wh->id }})">{{ $wh->is_active ? __('Pause') : __('Activate') }}</button>
                                <button type="button" class="btn btn-sm btn-danger" wire:click="deleteWebhook({{ $wh->id }})" wire:confirm="{{ __('Delete') }}?">{{ __('Delete') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">{{ __('No webhooks registered.') }} {{ __('Clients can poll messages via') }} <code>GET /api/v1/sms/incoming?after_id=0</code>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>{{ __('API Reference') }}</h2>
        <table>
            <thead><tr><th>{{ __('Method') }}</th><th>{{ __('Endpoint') }}</th><th>{{ __('Ability') }}</th><th>{{ __('Description') }}</th></tr></thead>
            <tbody>
                <tr><td><span class="badge badge-info">POST</span></td><td><code>/api/v1/sms/send</code></td><td><code>sms:send</code></td><td>{{ __('Queue SMS for sending (202 Accepted, supports Idempotency-Key)') }}</td></tr>
                <tr><td><span class="badge badge-ok">GET</span></td><td><code>/api/v1/sms/outgoing/{id}</code></td><td><code>sms:read</code></td><td>{{ __('Check outgoing SMS status (owner or sms:admin)') }}</td></tr>
                <tr><td><span class="badge badge-ok">GET</span></td><td><code>/api/v1/sms/incoming?after_id=0&amp;limit=50</code></td><td><code>sms:read</code></td><td>{{ __('Read incoming SMS without deleting (each app stores next_after_id)') }}</td></tr>
                <tr><td><span class="badge badge-ok">GET</span></td><td><code>/api/v1/health</code></td><td><code>sms:health</code></td><td>{{ __('Cached router, signal, and queue health') }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
