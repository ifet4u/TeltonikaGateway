<?php

namespace Tests\Feature;

use App\Jobs\DispatchSmsWebhookJob;
use App\Jobs\PollTeltonikaSmsJob;
use App\Jobs\SendTeltonikaSmsJob;
use App\Livewire\Profile;
use App\Models\SmsIncoming;
use App\Models\SmsOutgoing;
use App\Models\SmsWebhook;
use App\Models\User;
use App\Services\SmsEncoding;
use App\Services\TeltonikaSmsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.locale' => 'en',
            'teltonika.base_url' => 'http://teltonika.local',
            'teltonika.bearer_token' => null,
            'teltonika.username' => 'admin',
            'teltonika.password' => 'secret-test-pw',
            'teltonika.modem_id' => '1-1',
            'teltonika.default_country_code' => '+381',
        ]);
        Cache::flush();
    }

    public function test_sms_encoding_and_phone_normalization(): void
    {
        $this->assertSame('+381600000001', SmsEncoding::normalizePhone('060 000-0001'));
        $this->assertSame('+15551234567', SmsEncoding::normalizePhone('0015551234567'));
        $this->assertSame('+491701234567', SmsEncoding::normalizePhone('01701234567', '+49'));
        $this->assertSame('01701234567', SmsEncoding::normalizePhone('01701234567', ''));
        $this->assertTrue(SmsEncoding::isValidE164('+15551234567'));
        $this->assertFalse(SmsEncoding::isValidE164('abc123'));

        $gsm = SmsEncoding::analyze('Hello world');
        $this->assertSame('gsm7', $gsm['encoding']);
        $this->assertSame(1, $gsm['segments']);

        $gsmMulti = SmsEncoding::analyze(str_repeat('A', 161));
        $this->assertSame('gsm7', $gsmMulti['encoding']);
        $this->assertSame(2, $gsmMulti['segments']);

        $ucs = SmsEncoding::analyze('Text with šđčćž');
        $this->assertSame('ucs2', $ucs['encoding']);
        $this->assertSame(1, $ucs['segments']);
    }

    public function test_api_v1_requires_authentication(): void
    {
        $this->postJson('/api/v1/sms/send', ['to' => '+15551234567', 'message' => 'Test'])
            ->assertUnauthorized();
        $this->getJson('/api/v1/sms/incoming')->assertUnauthorized();
        $this->getJson('/api/v1/health')->assertUnauthorized();
    }

    public function test_api_v1_send_idempotency_and_owner_scoping(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $tokenDotnet = $user->createToken('dotnet', ['sms:send', 'sms:read', 'sms:health']);
        $tokenAndroid = $user->createToken('android', ['sms:send', 'sms:read']);
        $tokenAdmin = $user->createToken('ops', ['sms:read', 'sms:admin']);

        $first = $this->withToken($tokenDotnet->plainTextToken)
            ->withHeader('Idempotency-Key', 'key-123')
            ->postJson('/api/v1/sms/send', [
                'to' => '+15551234567',
                'message' => 'Hello from dotnet',
            ])
            ->assertStatus(202)
            ->assertJsonPath('recipient', '+15551234567')
            ->assertJsonPath('status', 'pending');

        $smsId = $first->json('id');
        Queue::assertPushed(SendTeltonikaSmsJob::class, 1);

        $this->withToken($tokenDotnet->plainTextToken)
            ->withHeader('Idempotency-Key', 'key-123')
            ->postJson('/api/v1/sms/send', [
                'to' => '+15551234567',
                'message' => 'Hello from dotnet',
            ])
            ->assertStatus(202)
            ->assertJsonPath('id', $smsId)
            ->assertJsonPath('duplicate', true);

        Queue::assertPushed(SendTeltonikaSmsJob::class, 1);

        $this->withToken($tokenDotnet->plainTextToken)
            ->getJson("/api/v1/sms/outgoing/{$smsId}")
            ->assertOk()
            ->assertJsonPath('client_app', 'dotnet');

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenAndroid->plainTextToken)
            ->getJson("/api/v1/sms/outgoing/{$smsId}")
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenAdmin->plainTextToken)
            ->getJson("/api/v1/sms/outgoing/{$smsId}")
            ->assertOk();
    }

    public function test_api_v1_incoming_cursor_pagination(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['sms:read', 'sms:health']);

        foreach (['First', 'Second', 'Third'] as $i => $text) {
            SmsIncoming::query()->create([
                'dedupe_hash' => hash('sha256', "test-{$i}"),
                'modem_id' => '1-1',
                'sender' => '+15550000001',
                'body' => $text,
                'received_at' => now(),
            ]);
        }

        $page1 = $this->getJson('/api/v1/sms/incoming?after_id=0&limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('has_more', true);

        $cursor = $page1->json('next_after_id');

        $this->getJson("/api/v1/sms/incoming?after_id={$cursor}&limit=2")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('has_more', false);

        Cache::put(TeltonikaSmsClient::CACHE_HEALTH_KEY, [
            'reachable' => true,
            'modem' => ['netstate' => 'Registered, home', 'band' => 'WCDMA 900', 'operator' => 'Example Mobile', 'signal' => -65],
            'checked_at' => now()->toIso8601String(),
        ], 60);

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('teltonika_reachable', true)
            ->assertJsonPath('signal_dbm', -65);
    }

    public function test_client_uses_env_bearer_token_and_falls_back_to_login_on_401(): void
    {
        config(['teltonika.bearer_token' => 'env-expired-token']);

        Http::fake([
            'http://teltonika.local/api/messages/status/1-1' => Http::sequence()
                ->push(['success' => false, 'errors' => [['code' => 120, 'error' => 'Unauthorized']]], 401)
                ->push(['success' => true, 'data' => [['id' => '0', 'sender' => '+15550000001', 'message' => 'OK', 'date' => 'Thu Jul 23 09:44:44 2026']]], 200),
            'http://teltonika.local/api/login' => Http::response([
                'success' => true,
                'data' => ['username' => 'admin', 'token' => 'fresh-login-token', 'expires' => 299],
            ], 200),
        ]);

        $client = app(TeltonikaSmsClient::class);
        $messages = $client->listMessages();

        $this->assertCount(1, $messages);
        $this->assertSame('login_cache', $client->tokenSource());

        Http::assertSent(fn (Request $r) => $r->url() === 'http://teltonika.local/api/login');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer fresh-login-token'));
    }

    public function test_poll_job_deduplicates_deletes_batch_and_dispatches_webhook(): void
    {
        Queue::fake();

        SmsWebhook::query()->create([
            'client_app' => 'app-1',
            'url' => 'http://example.test/hook',
            'is_active' => true,
        ]);

        Http::fake([
            'http://teltonika.local/api/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'tok', 'expires' => 299],
            ]),
            'http://teltonika.local/api/messages/status/1-1' => Http::response([
                'success' => true,
                'data' => [
                    ['id' => '0', 'modem_id' => '1-1', 'sender' => '+15550000001', 'message' => 'Reading 1', 'date' => 'Thu Jul 23 09:44:44 2026'],
                    ['id' => '1', 'modem_id' => '1-1', 'sender' => '+15550000001', 'message' => 'Reading 2', 'date' => 'Thu Jul 23 09:45:44 2026'],
                ],
            ]),
            'http://teltonika.local/api/messages/actions/remove_messages' => Http::response([
                'success' => true,
                'data' => ['response' => 'SMS deleted successfully'],
            ]),
        ]);

        $stats = (new PollTeltonikaSmsJob())->handle(app(TeltonikaSmsClient::class));

        $this->assertSame(['fetched' => 2, 'stored' => 2, 'deleted' => 2], $stats);
        $this->assertDatabaseCount('sms_incoming', 2);

        Http::assertSent(function (Request $r): bool {
            return $r->url() === 'http://teltonika.local/api/messages/actions/remove_messages'
                && $r['data']['modem_id'] === '1-1'
                && $r['data']['sms_id'] === ['0', '1'];
        });

        Queue::assertPushed(DispatchSmsWebhookJob::class, 2);

        Queue::fake();
        $stats2 = (new PollTeltonikaSmsJob())->handle(app(TeltonikaSmsClient::class));
        $this->assertSame(0, $stats2['stored']);
        Queue::assertNothingPushed();
    }

    public function test_send_job_uses_modem_key_and_marks_uncertain_on_read_timeout(): void
    {
        $sms = SmsOutgoing::query()->create([
            'client_app' => 'dotnet',
            'recipient' => '+15551234567',
            'body' => 'Test message',
            'encoding' => 'gsm7',
            'segments' => 1,
            'status' => SmsOutgoing::STATUS_PENDING,
        ]);

        Http::fake([
            'http://teltonika.local/api/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'tok', 'expires' => 299],
            ]),
            'http://teltonika.local/api/messages/actions/send' => Http::response([
                'success' => true,
                'data' => ['response' => 'SMS sent'],
            ]),
        ]);

        (new SendTeltonikaSmsJob($sms->id))->handle(app(TeltonikaSmsClient::class));
        $this->assertSame('sent', $sms->fresh()->status);

        Http::assertSent(function (Request $r): bool {
            return $r->url() === 'http://teltonika.local/api/messages/actions/send'
                && $r['data']['modem'] === '1-1'
                && $r['data']['number'] === '+15551234567'
                && $r['data']['message'] === 'Test message';
        });

        $sms2 = SmsOutgoing::query()->create([
            'client_app' => 'dotnet',
            'recipient' => '+15551234568',
            'body' => 'Timeout test',
            'encoding' => 'gsm7',
            'segments' => 1,
            'status' => SmsOutgoing::STATUS_PENDING,
        ]);

        Http::fake([
            'http://teltonika.local/api/messages/actions/send' => function (): never {
                throw new ConnectionException('cURL error 28: Operation timed out after 15000 milliseconds');
            },
        ]);

        (new SendTeltonikaSmsJob($sms2->id))->handle(app(TeltonikaSmsClient::class));
        $this->assertSame('uncertain', $sms2->fresh()->status);
    }

    public function test_admin_livewire_pages_and_locale_switch(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('admin@teltonika.local')
            ->assertSee('Sign in');

        $this->from('/login')->get('/locale/sr')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Prijavi se');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('SMS saobraćaj');
        $this->actingAs($user)->get('/messages')->assertOk()->assertSee('Poruke');
        $this->actingAs($user)->get('/tokens')->assertOk()->assertSee('Tokeni');
        $this->actingAs($user)->get('/system')->assertOk()->assertSee('TELTONIKA_BASE_URL');
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Promena lozinke');
    }

    public function test_profile_and_password_update(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.test',
            'password' => Hash::make('OldPass123'),
        ]);

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('name', 'New Name')
            ->set('email', 'new@example.test')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertSame('new@example.test', $user->fresh()->email);

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('currentPassword', 'WrongPass123')
            ->set('newPassword', 'NewPass456')
            ->set('newPasswordConfirmation', 'NewPass456')
            ->call('updatePassword')
            ->assertHasErrors(['currentPassword']);

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('currentPassword', 'OldPass123')
            ->set('newPassword', 'NewPass456')
            ->set('newPasswordConfirmation', 'NewPass456')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->password));
    }

    public function test_public_agent_docs_markdown_and_openapi_endpoints(): void
    {
        $this->get('/docs?lang=en')
            ->assertOk()
            ->assertSee('Agent Integration Guide')
            ->assertSee('Idempotency-Key')
            ->assertSee('uncertain')
            ->assertDontSee((string) config('teltonika.password'));

        $this->get('/docs?lang=sr')
            ->assertOk()
            ->assertSee('Uputstvo za agente');

        $this->get('/docs/agents.md?lang=en')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('/api/v1/sms/send')
            ->assertDontSee((string) config('teltonika.password'));

        $this->get('/docs/agents.md?lang=sr&download=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="teltonika-gateway-agents-sr.md"');

        $this->getJson('/docs/openapi.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.1.0')
            ->assertJsonPath('paths./sms/send.post.responses.202.description', 'Queued');
    }
}
