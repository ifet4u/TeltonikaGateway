<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>TeltonikaGateway — {{ __('Agent documentation') }}</title>
    <style>
        :root {
            --bg: #0b1220;
            --card: #131f35;
            --border: #23334e;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --accent-soft: rgba(56, 189, 248, 0.14);
            --ok: #22c55e;
            --code-bg: #09101d;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.65;
            font-size: 14.5px;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(15, 23, 42, 0.94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            padding: 12px 20px;
        }
        .topbar-inner {
            max-width: 1080px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 15px;
        }
        .brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 99px;
            background: var(--ok);
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.18);
        }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 7px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text);
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
        }
        .btn:hover { border-color: var(--accent); background: #192842; }
        .btn-primary { background: #0284c7; border-color: #0ea5e9; color: #fff; }
        .btn-primary:hover { background: #0369a1; }

        .wrap {
            max-width: 1080px;
            margin: 0 auto;
            padding: 24px 20px 64px;
        }
        .links-bar {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 22px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
        }
        .link-item-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--muted); }
        .link-item-val {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            color: #bae6fd;
            word-break: break-all;
            margin-top: 2px;
        }

        article {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px 34px;
        }
        article h1 {
            margin: 0 0 14px;
            font-size: 1.7rem;
            letter-spacing: -0.02em;
            color: #f8fafc;
        }
        article h2 {
            margin: 30px 0 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border);
            font-size: 1.2rem;
            color: var(--accent);
        }
        article h3 {
            margin: 22px 0 8px;
            font-size: 1rem;
            color: #e0f2fe;
        }
        article p { margin: 8px 0 12px; }
        article a { color: var(--accent); }
        article blockquote {
            margin: 14px 0;
            padding: 11px 15px;
            border-left: 3px solid var(--accent);
            background: var(--accent-soft);
            border-radius: 0 8px 8px 0;
            color: #e0f2fe;
        }
        article blockquote p { margin: 0; }
        article hr {
            border: none;
            border-top: 1px solid var(--border);
            margin: 24px 0;
        }
        article code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: var(--code-bg);
            border: 1px solid var(--border);
            padding: 1.5px 6px;
            border-radius: 5px;
            font-size: 0.87em;
            color: #bae6fd;
        }
        .pre-wrap {
            position: relative;
            margin: 12px 0 16px;
        }
        article pre {
            background: var(--code-bg);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 14px 16px;
            overflow-x: auto;
            font-size: 12.5px;
            line-height: 1.55;
            margin: 0;
        }
        article pre code {
            background: none;
            border: none;
            padding: 0;
            color: #e2e8f0;
            font-size: inherit;
        }
        .copy-code {
            position: absolute;
            top: 8px;
            right: 8px;
            padding: 3px 9px;
            font-size: 11px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: rgba(19, 31, 53, 0.9);
            color: var(--muted);
            cursor: pointer;
        }
        .copy-code:hover { color: var(--text); border-color: var(--accent); }
        article table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 16px;
            font-size: 13px;
            display: block;
            overflow-x: auto;
        }
        article th, article td {
            text-align: left;
            padding: 9px 12px;
            border: 1px solid var(--border);
            vertical-align: top;
        }
        article th {
            background: var(--code-bg);
            color: var(--muted);
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        article ul, article ol { padding-left: 22px; }
        article li { margin: 4px 0; }
        footer {
            text-align: center;
            color: var(--muted);
            font-size: 12px;
            margin-top: 24px;
        }
        @media (max-width: 720px) {
            article { padding: 20px 16px; }
        }
        @media print {
            body { background: #fff; color: #111; }
            .topbar, .copy-code { display: none; }
            article, .links-bar { background: #fff; border-color: #cbd5e1; color: #111; }
            article pre, article code { background: #f8fafc; color: #111; border-color: #cbd5e1; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <span class="brand-dot"></span>
                <span>TeltonikaGateway • {{ __('Agent documentation') }}</span>
            </div>
            <div class="actions">
                <a class="btn" href="{{ route('docs.index', ['lang' => 'en']) }}" style="{{ $lang === 'en' ? 'border-color:var(--accent);color:#bae6fd;' : '' }}">EN</a>
                <a class="btn" href="{{ route('docs.index', ['lang' => 'sr']) }}" style="{{ $lang === 'sr' ? 'border-color:var(--accent);color:#bae6fd;' : '' }}">SR</a>
                <button type="button" class="btn" onclick="copyText('{{ $mdUrl }}', this)">{{ __('Copy MD link') }}</button>
                <a class="btn" href="{{ $mdUrl }}" target="_blank">Raw .md</a>
                <a class="btn" href="{{ $openApiUrl }}" target="_blank">OpenAPI JSON</a>
                <a class="btn btn-primary" href="{{ $mdDownloadUrl }}">{{ __('Download .md') }}</a>
                @auth
                    <a class="btn" href="{{ route('dashboard') }}">{{ __('Admin panel') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="wrap">
        <section class="links-bar">
            <div>
                <div class="link-item-label">API Base URL</div>
                <div class="link-item-val">{{ $apiBase }}</div>
            </div>
            <div>
                <div class="link-item-label">{{ __('Public link for agents (HTML)') }}</div>
                <div class="link-item-val">{{ $docsUrl }}</div>
            </div>
            <div>
                <div class="link-item-label">{{ __('Direct Markdown link') }}</div>
                <div class="link-item-val">{{ $mdUrl }}</div>
            </div>
            <div>
                <div class="link-item-label">OpenAPI 3.1</div>
                <div class="link-item-val">{{ $openApiUrl }}</div>
            </div>
        </section>

        <article id="guide">
            {!! $contentHtml !!}
        </article>

        <footer>
            {{ __('Public technical documentation (no passwords or tokens)') }} &bull; TeltonikaGateway SMS API
        </footer>
    </main>

    <script>
        function copyText(text, btn) {
            const orig = btn.innerText;
            const done = () => {
                btn.innerText = 'Kopirano!';
                setTimeout(() => { btn.innerText = orig; }, 1400);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(() => fallbackCopy(text, done));
            } else {
                fallbackCopy(text, done);
            }
        }
        function fallbackCopy(text, done) {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            done();
        }

        document.querySelectorAll('#guide pre').forEach((pre) => {
            const wrap = document.createElement('div');
            wrap.className = 'pre-wrap';
            pre.parentNode.insertBefore(wrap, pre);
            wrap.appendChild(pre);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'copy-code';
            btn.innerText = 'Kopiraj';
            btn.onclick = () => copyText(pre.innerText, btn);
            wrap.appendChild(btn);
        });
    </script>
</body>
</html>
