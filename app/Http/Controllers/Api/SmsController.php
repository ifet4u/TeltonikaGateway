<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendTeltonikaSmsJob;
use App\Models\SmsIncoming;
use App\Models\SmsOutgoing;
use App\Services\SmsEncoding;
use App\Services\TeltonikaSmsClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SmsController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'string', 'max:32'],
            'message' => ['required', 'string', 'min:1', 'max:670'],
        ]);

        $recipient = SmsEncoding::normalizePhone($validated['to']);
        if (! SmsEncoding::isValidE164($recipient)) {
            return response()->json([
                'message' => __('Invalid phone number format. Use E.164 (e.g. +15551234567).'),
                'errors' => ['to' => [__('Invalid phone number format. Use E.164 (e.g. +15551234567).')]],
            ], 422);
        }

        $idempotencyKey = $request->header('Idempotency-Key');
        $idempotencyKey = is_string($idempotencyKey) && trim($idempotencyKey) !== ''
            ? substr(trim($idempotencyKey), 0, 128)
            : null;

        if ($idempotencyKey !== null) {
            $existing = SmsOutgoing::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return response()->json([
                    'id' => $existing->id,
                    'status' => $existing->status,
                    'encoding' => $existing->encoding,
                    'segments' => $existing->segments,
                    'duplicate' => true,
                ], 202);
            }
        }

        $analysis = SmsEncoding::analyze($validated['message']);
        $token = $request->user()?->currentAccessToken();
        $clientApp = $token?->name ?? 'api';

        $sms = SmsOutgoing::query()->create([
            'idempotency_key' => $idempotencyKey,
            'client_app' => $clientApp,
            'recipient' => $recipient,
            'body' => $validated['message'],
            'encoding' => $analysis['encoding'],
            'segments' => $analysis['segments'],
            'status' => SmsOutgoing::STATUS_PENDING,
            'attempts' => 0,
        ]);

        SendTeltonikaSmsJob::dispatch($sms->id);

        return response()->json([
            'id' => $sms->id,
            'status' => $sms->status,
            'recipient' => $sms->recipient,
            'encoding' => $sms->encoding,
            'segments' => $sms->segments,
        ], 202);
    }

    public function outgoing(Request $request, int $id): JsonResponse
    {
        $sms = SmsOutgoing::query()->find($id);
        if (! $sms) {
            return response()->json(['message' => __('Message not found.')], 404);
        }

        $user = $request->user();
        $tokenName = $user?->currentAccessToken()?->name;
        $isAdmin = $user?->tokenCan('sms:admin') ?? false;

        if (! $isAdmin && $tokenName !== $sms->client_app) {
            return response()->json(['message' => __('Forbidden.')], 403);
        }

        return response()->json([
            'id' => $sms->id,
            'client_app' => $sms->client_app,
            'recipient' => $sms->recipient,
            'status' => $sms->status,
            'encoding' => $sms->encoding,
            'segments' => $sms->segments,
            'attempts' => $sms->attempts,
            'error' => $sms->error,
            'sent_at' => $sms->sent_at?->toIso8601String(),
            'created_at' => $sms->created_at?->toIso8601String(),
        ]);
    }

    public function incoming(Request $request): JsonResponse
    {
        $afterId = max(0, (int) $request->query('after_id', 0));
        $limit = min(100, max(1, (int) $request->query('limit', 50)));
        $sender = trim((string) $request->query('sender', ''));

        $query = SmsIncoming::query()
            ->where('id', '>', $afterId)
            ->orderBy('id', 'asc');

        if ($sender !== '') {
            $query->where('sender', $sender);
        }

        $items = $query->limit($limit + 1)->get();
        $hasMore = $items->count() > $limit;
        $rows = $items->take($limit);

        $data = $rows->map(fn (SmsIncoming $m): array => [
            'id' => $m->id,
            'sender' => $m->sender,
            'body' => $m->body,
            'modem_id' => $m->modem_id,
            'received_at' => $m->received_at?->toIso8601String(),
            'created_at' => $m->created_at?->toIso8601String(),
        ])->values();

        $nextAfterId = $rows->last()?->id ?? $afterId;

        return response()->json([
            'data' => $data,
            'next_after_id' => $nextAfterId,
            'has_more' => $hasMore,
        ]);
    }

    public function health(): JsonResponse
    {
        $snapshot = Cache::get(TeltonikaSmsClient::CACHE_HEALTH_KEY);
        $lastPoll = Cache::get(TeltonikaSmsClient::CACHE_LAST_POLL_KEY);

        return response()->json([
            'gateway' => 'ok',
            'teltonika_reachable' => (bool) ($snapshot['reachable'] ?? false),
            'modem_state' => $snapshot['modem']['netstate'] ?? null,
            'network_type' => $snapshot['modem']['band'] ?? ($snapshot['modem']['conntype'] ?? null),
            'operator' => $snapshot['modem']['operator'] ?? null,
            'signal_dbm' => $snapshot['modem']['signal'] ?? null,
            'outgoing_pending' => SmsOutgoing::query()->whereIn('status', [SmsOutgoing::STATUS_PENDING, SmsOutgoing::STATUS_SENDING])->count(),
            'outgoing_uncertain' => SmsOutgoing::query()->where('status', SmsOutgoing::STATUS_UNCERTAIN)->count(),
            'outgoing_failed' => SmsOutgoing::query()->where('status', SmsOutgoing::STATUS_FAILED)->count(),
            'last_poll_at' => $lastPoll,
            'checked_at' => $snapshot['checked_at'] ?? null,
        ]);
    }
}
