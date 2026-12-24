<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'TeltonikaGateway' }} — SMS Admin</title>
    <style>
        :root {
            --bg: #0b1220;
            --sidebar: #0f172a;
            --card: #131f35;
            --card-hover: #192842;
            --border: #23334e;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --accent-soft: rgba(56, 189, 248, 0.14);
            --ok: #22c55e;
            --ok-soft: rgba(34, 197, 94, 0.14);
            --warn: #f59e0b;
            --warn-soft: rgba(245, 158, 11, 0.14);
            --danger: #ef4444;
            --danger-soft: rgba(239, 68, 68, 0.14);
            --purple: #a78bfa;
            --purple-soft: rgba(167, 139, 250, 0.15);
            --code-bg: #09101d;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            line-height: 1.5;
        }
        .shell {
            display: grid;
            grid-template-columns: 240px 1fr;
            min-height: 100vh;
        }
        aside {
            background: var(--sidebar);
            border-right: 1px solid var(--border);
            padding: 20px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 10px 18px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 12px;
        }
        .brand-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, #0ea5e9, #6366f1);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .brand-title { font-weight: 700; font-size: 15px; letter-spacing: -0.01em; }
        .brand-sub { font-size: 11px; color: var(--muted); }
        nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            color: var(--muted);
            text-decoration: none;
            font-weight: 500;
            transition: background 0.15s, color 0.15s;
        }
        nav a:hover { background: var(--card); color: var(--text); }
        nav a.active {
            background: var(--accent-soft);
            color: #bae6fd;
            border: 1px solid rgba(56, 189, 248, 0.3);
        }
        .sidebar-footer {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .user-chip {
            font-size: 12px;
            color: var(--muted);
            padding: 0 8px;
            word-break: break-all;
        }
        main {
            padding: 24px 28px 48px;
            max-width: 1320px;
            width: 100%;
        }
        .page-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }
        .page-head h1 { margin: 0; font-size: 22px; letter-spacing: -0.02em; }
        .page-head p { margin: 2px 0 0; color: var(--muted); font-size: 13px; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 13px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s, border-color 0.15s;
        }
        .btn:hover { background: var(--card-hover); border-color: var(--accent); }
        .btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .btn-primary {
            background: #0284c7;
            border-color: #0ea5e9;
            color: #fff;
        }
        .btn-primary:hover { background: #0369a1; }
        .btn-danger {
            background: var(--danger-soft);
            border-color: rgba(239, 68, 68, 0.4);
            color: #fecaca;
        }
        .btn-danger:hover { background: rgba(239, 68, 68, 0.25); }
        .btn-warn {
            background: var(--warn-soft);
            border-color: rgba(245, 158, 11, 0.4);
            color: #fde68a;
        }
        .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .kpi {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px 18px;
        }
        .kpi-label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
        .kpi-value { font-size: 26px; font-weight: 700; margin: 6px 0 4px; letter-spacing: -0.02em; }
        .kpi-sub { font-size: 12px; color: var(--muted); }

        .grid-2 {
            display: grid;
            grid-template-columns: 1.45fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }
        .grid-even {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 16px;
        }
        .card h2 {
            margin: 0 0 14px;
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .card h3 { margin: 0 0 10px; font-size: 14px; color: var(--accent); }

        table { width: 100%; border-collapse: collapse; }
        th, td {
            padding: 10px 10px;
            border-bottom: 1px solid rgba(35, 51, 78, 0.8);
            text-align: left;
            vertical-align: top;
            font-size: 13px;
        }
        th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            font-weight: 600;
        }
        tr:last-child td { border-bottom: none; }
        .table-wrap { overflow-x: auto; }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .badge-ok { background: var(--ok-soft); color: #86efac; border-color: rgba(34, 197, 94, 0.35); }
        .badge-warn { background: var(--warn-soft); color: #fde68a; border-color: rgba(245, 158, 11, 0.35); }
        .badge-danger { background: var(--danger-soft); color: #fecaca; border-color: rgba(239, 68, 68, 0.35); }
        .badge-info { background: var(--accent-soft); color: #bae6fd; border-color: rgba(56, 189, 248, 0.35); }
        .badge-purple { background: var(--purple-soft); color: #ddd6fe; border-color: rgba(167, 139, 250, 0.35); }
        .badge-muted { background: rgba(148, 163, 184, 0.14); color: #cbd5e1; border-color: rgba(148, 163, 184, 0.3); }

        .alert {
            padding: 11px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 16px;
            border: 1px solid;
        }
        .alert-ok { background: var(--ok-soft); border-color: rgba(34, 197, 94, 0.35); color: #bbf7d0; }
        .alert-danger { background: var(--danger-soft); border-color: rgba(239, 68, 68, 0.35); color: #fecaca; }
        .alert-warn { background: var(--warn-soft); border-color: rgba(245, 158, 11, 0.35); color: #fde68a; }
        .alert-info { background: var(--accent-soft); border-color: rgba(56, 189, 248, 0.35); color: #bae6fd; }

        .tabs {
            display: flex;
            gap: 6px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .tab {
            padding: 9px 14px;
            border: none;
            background: transparent;
            color: var(--muted);
            font-weight: 500;
            font-size: 13px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
        }
        .tab.active { color: var(--accent); border-bottom-color: var(--accent); }

        label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 5px; font-weight: 500; }
        input[type="text"], input[type="email"], input[type="password"], input[type="url"], input[type="number"], textarea, select {
            width: 100%;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--code-bg);
            color: var(--text);
            font-size: 13px;
            font-family: inherit;
        }
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--accent);
        }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px; }
        .field-error { color: #fca5a5; font-size: 12px; margin-top: 4px; }

        .meter {
            height: 8px;
            border-radius: 99px;
            background: var(--code-bg);
            border: 1px solid var(--border);
            overflow: hidden;
            margin-top: 6px;
        }
        .meter > span { display: block; height: 100%; transition: width 0.3s ease; }

        code, pre { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        code {
            background: var(--code-bg);
            border: 1px solid var(--border);
            padding: 2px 6px;
            border-radius: 5px;
            font-size: 12px;
            color: #bae6fd;
        }
        pre {
            background: var(--code-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px 14px;
            overflow-x: auto;
            font-size: 12px;
            margin: 8px 0 0;
        }
        .muted { color: var(--muted); }
        .small { font-size: 12px; }
        .truncate {
            max-width: 340px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .msg-body { white-space: pre-wrap; word-break: break-word; max-width: 420px; }
        .legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: var(--muted); margin-top: 10px; }
        .dot { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; }
        .checkbox-group { display: flex; flex-wrap: wrap; gap: 14px; padding: 8px 0; }
        .checkbox-item { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text); cursor: pointer; }
        .checkbox-item input { width: auto; }
        .pagination { display: flex; gap: 6px; align-items: center; justify-content: flex-end; margin-top: 14px; }

        @media (max-width: 960px) {
            .shell { grid-template-columns: 1fr; }
            aside { border-right: none; border-bottom: 1px solid var(--border); }
            .grid-2, .grid-even { grid-template-columns: 1fr; }
            main { padding: 18px 14px 36px; }
        }
    </style>
    @livewireStyles
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand">
            <div class="brand-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
            </div>
            <div>
                <div class="brand-title">TeltonikaGateway</div>
                <div class="brand-sub">SMS Proxy • RUT240</div>
            </div>
        </div>

        <nav>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                {{ __('Dashboard') }}
            </a>
            <a href="{{ route('messages') }}" class="{{ request()->routeIs('messages') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v12H5.17L4 17.17V4z"/><path d="M8 9h8M8 13h5"/></svg>
                {{ __('Messages') }}
            </a>
            <a href="{{ route('tokens') }}" class="{{ request()->routeIs('tokens') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                {{ __('Tokens & Webhooks') }}
            </a>
            <a href="{{ route('system') }}" class="{{ request()->routeIs('system') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                {{ __('System') }}
            </a>
            <a href="{{ route('docs.index') }}" target="_blank">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                {{ __('Agent Guide') }}
            </a>
        </nav>

        <div class="sidebar-footer">
            <div style="display:flex; gap:6px; padding:0 6px;">
                <a href="{{ route('locale.switch', 'en') }}" class="btn btn-sm" style="flex:1; justify-content:center; {{ app()->getLocale() === 'en' ? 'border-color:var(--accent); color:#bae6fd;' : '' }}">EN</a>
                <a href="{{ route('locale.switch', 'sr') }}" class="btn btn-sm" style="flex:1; justify-content:center; {{ app()->getLocale() === 'sr' ? 'border-color:var(--accent); color:#bae6fd;' : '' }}">SR</a>
            </div>
            <a href="{{ route('profile') }}" class="user-chip" style="text-decoration:none; color:{{ request()->routeIs('profile') ? '#bae6fd' : 'var(--muted)' }}; display:block; padding:6px 8px; border-radius:6px; {{ request()->routeIs('profile') ? 'background:var(--accent-soft);' : '' }}">
                <div style="font-weight:600; color:var(--text);">{{ auth()->user()?->name }}</div>
                <div>{{ auth()->user()?->email }}</div>
                <div style="font-size:11px; color:var(--accent); margin-top:2px;">{{ __('Account / password') }}</div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm" style="width:100%; justify-content:center;">{{ __('Log out') }}</button>
            </form>
        </div>
    </aside>

    <main>
        {{ $slot }}
    </main>
</div>

<script>
    function copyToClipboard(text, btn) {
        const prev = btn.innerText;
        const done = () => {
            btn.innerText = 'Kopirano!';
            setTimeout(() => { btn.innerText = prev; }, 1400);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(() => fallback(text, done));
        } else {
            fallback(text, done);
        }
    }
    function fallback(text, done) {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        done();
    }
</script>
@livewireScripts
</body>
</html>
