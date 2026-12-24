<?php

namespace App\Services;

use App\Exceptions\TeltonikaException;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TeltonikaSmsClient
{
    public const CACHE_TOKEN_KEY = 'teltonika:bearer_token';
    public const CACHE_TOKEN_SOURCE_KEY = 'teltonika:token_source';
    public const CACHE_HEALTH_KEY = 'teltonika:health';
    public const CACHE_LAST_POLL_KEY = 'teltonika:last_poll_at';
    public const LOCK_MODEM_KEY = 'teltonika:modem';

    private string $baseUrl;
    private string $modemId;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('teltonika.base_url'), '/');
        $this->modemId = (string) config('teltonika.modem_id', '1-1');
    }

    public function modemId(): string
    {
        return $this->modemId;
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Izvršava blok pod globalnim lock-om kako polling i send ne bi udarali modem istovremeno.
     */
    public function withModemLock(callable $callback, int $lockSeconds = 30, int $waitSeconds = 15): mixed
    {
        return Cache::lock(self::LOCK_MODEM_KEY, $lockSeconds)->block($waitSeconds, $callback);
    }

    /**
     * Vraća listu SMS poruka sa modema.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listMessages(?string $modemId = null): array
    {
        $target = $modemId ?: $this->modemId;
        $json = $this->request('GET', "/api/messages/status/{$target}");

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * Šalje SMS poruku.
     * PAŽNJA (quirk firmvera RUT2_R_00.07.06.21): ključ je 'modem' (NE 'modem_id').
     *
     * @return array<string, mixed>
     */
    public function sendMessage(string $number, string $message, ?string $modemId = null): array
    {
        $target = $modemId ?: $this->modemId;

        return $this->request(
            method: 'POST',
            path: '/api/messages/actions/send',
            payload: [
                'data' => [
                    'modem' => $target,
                    'number' => $number,
                    'message' => $message,
                ],
            ],
            markTimeoutAsUncertain: true,
        );
    }

    /**
     * Briše SMS poruke u jednom batch pozivu.
     * PAŽNJA (quirk firmvera RUT2_R_00.07.06.21): ključ je 'modem_id', a 'sms_id' MORA biti niz stringova.
     *
     * @param  array<int, string|int>  $smsIds
     * @return array<string, mixed>
     */
    public function deleteMessages(array $smsIds, ?string $modemId = null): array
    {
        $ids = array_values(array_map('strval', $smsIds));
        if ($ids === []) {
            return ['success' => true, 'data' => ['response' => 'Nothing to delete']];
        }

        $target = $modemId ?: $this->modemId;

        return $this->request('POST', '/api/messages/actions/remove_messages', [
            'data' => [
                'modem_id' => $target,
                'sms_id' => $ids,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function modemStatus(): array
    {
        $json = $this->request('GET', '/api/modems/status');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function deviceStatus(): array
    {
        $json = $this->request('GET', '/api/system/device/status');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function deviceUsage(): array
    {
        $json = $this->request('GET', '/api/system/device/usage/status');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function interfacesStatus(): array
    {
        $json = $this->request('GET', '/api/interfaces/status');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function storageConfig(): array
    {
        $json = $this->request('GET', '/api/messages/storage/config');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * Prijava preko /api/login i keširanje tokena (240s, pre isteka na 299s).
     */
    public function login(): string
    {
        $username = (string) config('teltonika.username');
        $password = (string) config('teltonika.password');

        if ($username === '' || $password === '') {
            throw TeltonikaException::auth('Teltonika username/password nisu podešeni u .env fajlu.');
        }

        try {
            $response = $this->http()->post($this->baseUrl.'/api/login', [
                'username' => $username,
                'password' => $password,
            ]);
        } catch (ConnectionException $e) {
            throw TeltonikaException::connection('Neuspešna konekcija na '.$this->baseUrl.': '.$e->getMessage(), $e);
        }

        $json = $response->json() ?? [];

        if (! $response->successful() || ! ($json['success'] ?? false) || empty($json['data']['token'])) {
            throw TeltonikaException::auth(
                $this->extractError($json, 'Neuspešna prijava na Teltonika REST API.'),
                $response->status(),
                $this->extractErrorCode($json),
            );
        }

        $token = (string) $json['data']['token'];
        $deviceExpires = (int) ($json['data']['expires'] ?? 299);
        $configuredTtl = max(30, (int) config('teltonika.token_ttl', 240));
        $ttl = min($configuredTtl, max(30, $deviceExpires - 60));

        Cache::put(self::CACHE_TOKEN_KEY, $token, $ttl);
        Cache::put(self::CACHE_TOKEN_SOURCE_KEY, 'login_cache', $ttl);

        return $token;
    }

    /**
     * Očisti keširani token kako bi sledeći poziv zatražio novi (ili .env token).
     */
    public function clearTokenCache(): void
    {
        Cache::forget(self::CACHE_TOKEN_KEY);
        Cache::forget(self::CACHE_TOKEN_SOURCE_KEY);
    }

    /**
     * Vraća informaciju odakle potiče trenutni aktivni token.
     */
    public function tokenSource(): string
    {
        $cachedSource = Cache::get(self::CACHE_TOKEN_SOURCE_KEY);
        if (is_string($cachedSource) && Cache::has(self::CACHE_TOKEN_KEY)) {
            return $cachedSource;
        }

        if (filled(config('teltonika.bearer_token'))) {
            return 'env';
        }

        if (filled(config('teltonika.username')) && filled(config('teltonika.password'))) {
            return 'auto_login';
        }

        return 'none';
    }

    /**
     * Osvežava keširani health snapshot rutera (da klijenti ne bombarduju RUT240).
     *
     * @return array<string, mixed>
     */
    public function refreshHealthCache(): array
    {
        try {
            $snapshot = $this->withModemLock(function (): array {
                $modems = $this->modemStatus();
                $modem = collect($modems)->firstWhere('id', $this->modemId) ?? ($modems[0] ?? []);
                $usage = $this->deviceUsage();
                $device = $this->deviceStatus();
                $ifaces = $this->interfacesStatus();
                $storage = $this->storageConfig();

                return [
                    'reachable' => true,
                    'error' => null,
                    'base_url' => $this->baseUrl,
                    'modem_id' => $this->modemId,
                    'modem' => [
                        'model' => $modem['model'] ?? null,
                        'operator' => $modem['oper'] ?? ($modem['provider'] ?? null),
                        'netstate' => $modem['netstate'] ?? null,
                        'conntype' => $modem['conntype'] ?? null,
                        'band' => $modem['band'] ?? null,
                        'signal' => $modem['signal'] ?? null,
                        'simstate' => $modem['simstate'] ?? null,
                        'temperature' => $modem['temperature'] ?? null,
                        'imei' => $modem['imei'] ?? null,
                    ],
                    'device' => [
                        'hostname' => $device['static']['hostname'] ?? null,
                        'model' => $device['static']['device_name'] ?? null,
                        'fw_version' => $device['static']['fw_version'] ?? null,
                        'serial' => $device['mnfinfo']['serial'] ?? null,
                        'mac_eth' => $device['mnfinfo']['macEth'] ?? null,
                    ],
                    'usage' => [
                        'ram_total' => $usage['memory']['ram_total'] ?? null,
                        'ram_used' => $usage['memory']['ram_used'] ?? null,
                        'ram_percentage' => $usage['memory']['ram_percentage'] ?? null,
                        'flash_total' => $usage['memory']['flash_total'] ?? null,
                        'flash_used' => $usage['memory']['flash_used'] ?? null,
                        'flash_free' => $usage['memory']['flash_free'] ?? null,
                        'flash_percentage' => $usage['memory']['flash_percentage'] ?? null,
                        'uptime' => $usage['uptime'] ?? null,
                        'load_min1' => $usage['load']['min1'] ?? null,
                    ],
                    'interfaces' => collect($ifaces)
                        ->whereIn('id', ['wan', 'lan', 'mob1s1a1'])
                        ->map(fn (array $i): array => [
                            'id' => $i['id'] ?? null,
                            'up' => (bool) ($i['up'] ?? false),
                            'ipaddrs' => $i['ipaddrs'] ?? [],
                            'proto' => $i['proto'] ?? null,
                        ])
                        ->values()
                        ->all(),
                    'storage' => $storage[0] ?? null,
                    'token_source' => $this->tokenSource(),
                    'checked_at' => now()->toIso8601String(),
                ];
            }, 30, 15);
        } catch (\Throwable $e) {
            Log::channel('teltonika_stack')->warning('Teltonika health check failed', ['error' => $e->getMessage()]);

            $snapshot = [
                'reachable' => false,
                'error' => $e->getMessage(),
                'base_url' => $this->baseUrl,
                'modem_id' => $this->modemId,
                'modem' => [],
                'device' => [],
                'usage' => [],
                'interfaces' => [],
                'storage' => null,
                'token_source' => $this->tokenSource(),
                'checked_at' => now()->toIso8601String(),
            ];
        }

        Cache::put(self::CACHE_HEALTH_KEY, $snapshot, 120);

        return $snapshot;
    }

    /**
     * Parsira RutOS datum tipa "Thu Jul 23 09:44:44 2026".
     */
    public static function parseDeviceDate(?string $raw): ?Carbon
    {
        if (! $raw) {
            return null;
        }

        $tz = (string) config('app.timezone', 'Europe/Belgrade');
        $normalized = preg_replace('/\s+/', ' ', trim($raw)) ?? '';

        try {
            $parsed = Carbon::createFromFormat('D M j H:i:s Y', $normalized, $tz);
            if ($parsed instanceof Carbon) {
                return $parsed;
            }
        } catch (\Throwable) {
            // fallback ispod
        }

        try {
            return Carbon::parse($normalized, $tz);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Vraća aktuelni Bearer token:
     * 1. keširani token iz prethodnog /api/login
     * 2. statički token iz .env (TELTONIKA_BEARER_TOKEN) ako nije preskočen
     * 3. novi /api/login poziv
     */
    private function resolveToken(bool $forceLogin = false): string
    {
        if ($forceLogin) {
            $this->clearTokenCache();

            return $this->login();
        }

        $cached = Cache::get(self::CACHE_TOKEN_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $envToken = trim((string) config('teltonika.bearer_token', ''));
        if ($envToken !== '') {
            Cache::put(self::CACHE_TOKEN_SOURCE_KEY, 'env', 300);

            return $envToken;
        }

        return $this->login();
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    private function request(
        string $method,
        string $path,
        ?array $payload = null,
        bool $markTimeoutAsUncertain = false,
        bool $retryingAuth = false,
    ): array {
        $token = $this->resolveToken($retryingAuth);
        $url = $this->baseUrl.$path;

        try {
            $response = $this->sendHttp($method, $url, $token, $payload);
        } catch (ConnectionException $e) {
            $msg = $e->getMessage();
            if ($markTimeoutAsUncertain && $this->looksLikeReadTimeout($msg)) {
                throw TeltonikaException::uncertain(
                    'Timeout posle slanja zahteva ka Teltoniki — SMS je možda već poslat. Proveri ručno pre ponovnog slanja: '.$msg,
                    $e,
                );
            }

            throw TeltonikaException::connection('Konekcija ka Teltoniki nije uspela: '.$msg, $e);
        }

        $json = $response->json() ?? [];
        $apiCode = $this->extractErrorCode($json);

        // Ako token istekne (401 ili RutOS code 120), jednom se ponovo uloguj i ponovi zahtev.
        if (! $retryingAuth && ($response->status() === 401 || $apiCode === 120)) {
            if (filled(config('teltonika.username')) && filled(config('teltonika.password'))) {
                return $this->request($method, $path, $payload, $markTimeoutAsUncertain, true);
            }

            throw TeltonikaException::auth(
                $this->extractError($json, 'Bearer token je istekao ili je nevažeći.'),
                $response->status(),
                $apiCode,
            );
        }

        if (! $response->successful() || ($json['success'] ?? null) === false) {
            $error = $this->extractError($json, 'Teltonika API greška (HTTP '.$response->status().')');

            if (in_array($apiCode, [103, 113, 122], true) || ($response->status() >= 400 && $response->status() < 500)) {
                throw TeltonikaException::validation($error, $apiCode, $response->status());
            }

            if ($markTimeoutAsUncertain) {
                throw TeltonikaException::uncertain($error);
            }

            throw TeltonikaException::connection($error);
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function sendHttp(string $method, string $url, string $token, ?array $payload): Response
    {
        $client = $this->http()->withToken($token);

        return match (strtoupper($method)) {
            'GET' => $client->get($url),
            'POST' => $client->post($url, $payload ?? []),
            'PUT' => $client->put($url, $payload ?? []),
            'DELETE' => $client->delete($url, $payload ?? []),
            default => throw new \InvalidArgumentException("Nepodržan HTTP metod: {$method}"),
        };
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()
            ->connectTimeout((int) config('teltonika.connect_timeout', 5))
            ->timeout((int) config('teltonika.timeout', 15))
            ->withOptions([
                'verify' => (bool) config('teltonika.verify_ssl', false),
            ]);
    }

    private function looksLikeReadTimeout(string $message): bool
    {
        $m = strtolower($message);

        return str_contains($m, 'timed out')
            && ! str_contains($m, 'connection timed out')
            && ! str_contains($m, 'failed to connect');
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function extractError(array $json, string $fallback): string
    {
        $first = $json['errors'][0]['error'] ?? null;

        return is_string($first) && $first !== '' ? $first : $fallback;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function extractErrorCode(array $json): ?int
    {
        $code = $json['errors'][0]['code'] ?? null;

        return is_numeric($code) ? (int) $code : null;
    }
}
