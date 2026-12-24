<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function index(Request $request): View
    {
        $lang = $this->resolveLang($request);
        App::setLocale($lang);

        $markdown = $this->renderMarkdown($lang);

        $html = Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        return view('docs.guide', [
            'lang' => $lang,
            'contentHtml' => $html,
            'apiBase' => url('/api/v1'),
            'docsUrl' => route('docs.index', ['lang' => $lang]),
            'mdUrl' => route('docs.markdown', ['lang' => $lang]),
            'mdDownloadUrl' => route('docs.markdown', ['lang' => $lang, 'download' => 1]),
            'openApiUrl' => route('docs.openapi'),
        ]);
    }

    public function markdown(Request $request): Response
    {
        $lang = $this->resolveLang($request);
        $markdown = $this->renderMarkdown($lang);

        $headers = [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ];

        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="teltonika-gateway-agents-'.$lang.'.md"';
        }

        return response($markdown, 200, $headers);
    }

    public function openapi(): JsonResponse
    {
        $spec = [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'TeltonikaGateway SMS API',
                'version' => '1.0.0',
                'description' => 'Simple async SMS gateway API (queue-based) for Teltonika RutOS routers. Single-worker modem serialization for safe multi-app access.',
            ],
            'servers' => [
                ['url' => url('/api/v1'), 'description' => 'Active gateway server'],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum Token',
                    ],
                ],
                'schemas' => [
                    'SendSmsRequest' => [
                        'type' => 'object',
                        'required' => ['to', 'message'],
                        'properties' => [
                            'to' => ['type' => 'string', 'example' => '+15551234567', 'description' => 'E.164 phone number (or local format when TELTONIKA_DEFAULT_COUNTRY_CODE is set)'],
                            'message' => ['type' => 'string', 'maxLength' => 670, 'example' => 'Order #1024 is ready.'],
                        ],
                    ],
                    'SendSmsAccepted' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer', 'example' => 42],
                            'status' => ['type' => 'string', 'example' => 'pending'],
                            'recipient' => ['type' => 'string', 'example' => '+15551234567'],
                            'encoding' => ['type' => 'string', 'enum' => ['gsm7', 'ucs2']],
                            'segments' => ['type' => 'integer', 'example' => 1],
                            'duplicate' => ['type' => 'boolean'],
                        ],
                    ],
                    'OutgoingSms' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer'],
                            'client_app' => ['type' => 'string'],
                            'recipient' => ['type' => 'string'],
                            'status' => ['type' => 'string', 'enum' => ['pending', 'sending', 'sent', 'failed', 'uncertain']],
                            'encoding' => ['type' => 'string', 'enum' => ['gsm7', 'ucs2']],
                            'segments' => ['type' => 'integer'],
                            'attempts' => ['type' => 'integer'],
                            'error' => ['type' => ['string', 'null']],
                            'sent_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                            'created_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                        ],
                    ],
                    'IncomingSmsPage' => [
                        'type' => 'object',
                        'properties' => [
                            'data' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'id' => ['type' => 'integer'],
                                        'sender' => ['type' => 'string'],
                                        'body' => ['type' => 'string'],
                                        'modem_id' => ['type' => 'string'],
                                        'received_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                                        'created_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                                    ],
                                ],
                            ],
                            'next_after_id' => ['type' => 'integer'],
                            'has_more' => ['type' => 'boolean'],
                        ],
                    ],
                    'HealthResponse' => [
                        'type' => 'object',
                        'properties' => [
                            'gateway' => ['type' => 'string', 'example' => 'ok'],
                            'teltonika_reachable' => ['type' => 'boolean'],
                            'modem_state' => ['type' => ['string', 'null']],
                            'network_type' => ['type' => ['string', 'null']],
                            'operator' => ['type' => ['string', 'null']],
                            'signal_dbm' => ['type' => ['integer', 'null']],
                            'outgoing_pending' => ['type' => 'integer'],
                            'outgoing_uncertain' => ['type' => 'integer'],
                            'outgoing_failed' => ['type' => 'integer'],
                            'last_poll_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                            'checked_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
                        ],
                    ],
                ],
            ],
            'security' => [['bearerAuth' => []]],
            'paths' => [
                '/sms/send' => [
                    'post' => [
                        'summary' => 'Queue an outgoing SMS',
                        'description' => 'Requires `sms:send` ability. Returns HTTP 202 Accepted.',
                        'parameters' => [
                            [
                                'name' => 'Idempotency-Key',
                                'in' => 'header',
                                'required' => false,
                                'schema' => ['type' => 'string', 'maxLength' => 128],
                            ],
                        ],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => ['$ref' => '#/components/schemas/SendSmsRequest'],
                                ],
                            ],
                        ],
                        'responses' => [
                            '202' => [
                                'description' => 'Queued',
                                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/SendSmsAccepted']]],
                            ],
                            '401' => ['description' => 'Unauthorized'],
                            '403' => ['description' => 'Missing sms:send ability'],
                            '422' => ['description' => 'Validation error'],
                            '429' => ['description' => 'Rate limit exceeded (60/min)'],
                        ],
                    ],
                ],
                '/sms/outgoing/{id}' => [
                    'get' => [
                        'summary' => 'Check outgoing SMS status',
                        'description' => 'Requires `sms:read` ability. Scoped to token owner (unless `sms:admin`).',
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'OK',
                                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/OutgoingSms']]],
                            ],
                            '403' => ['description' => 'Forbidden'],
                            '404' => ['description' => 'Not found'],
                        ],
                    ],
                ],
                '/sms/incoming' => [
                    'get' => [
                        'summary' => 'List incoming SMS (cursor pagination)',
                        'description' => 'Requires `sms:read` ability. Clients never delete messages — each app keeps its own `next_after_id`.',
                        'parameters' => [
                            ['name' => 'after_id', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'default' => 0]],
                            ['name' => 'limit', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'default' => 50, 'minimum' => 1, 'maximum' => 100]],
                            ['name' => 'sender', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string']],
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'OK',
                                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/IncomingSmsPage']]],
                            ],
                        ],
                    ],
                ],
                '/health' => [
                    'get' => [
                        'summary' => 'Cached gateway & modem health',
                        'description' => 'Requires `sms:health` ability.',
                        'responses' => [
                            '200' => [
                                'description' => 'OK',
                                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/HealthResponse']]],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($spec, 200, ['X-Robots-Tag' => 'noindex'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function resolveLang(Request $request): string
    {
        $requested = (string) $request->query('lang', '');
        if (in_array($requested, ['en', 'sr'], true)) {
            return $requested;
        }

        $current = App::getLocale();

        return in_array($current, ['en', 'sr'], true) ? $current : 'en';
    }

    private function renderMarkdown(string $lang): string
    {
        $file = resource_path("docs/agent-guide.{$lang}.md");
        if (! is_file($file)) {
            $file = resource_path('docs/agent-guide.en.md');
        }

        $template = (string) file_get_contents($file);

        return strtr($template, [
            '{{API_BASE}}' => url('/api/v1'),
            '{{DOCS_URL}}' => route('docs.index', ['lang' => $lang]),
            '{{MD_URL}}' => route('docs.markdown', ['lang' => $lang]),
            '{{OPENAPI_URL}}' => route('docs.openapi'),
        ]);
    }
}
