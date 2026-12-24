<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Sign in') }} — TeltonikaGateway</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: radial-gradient(circle at top, #172554 0%, #0b1220 60%);
            color: #e2e8f0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
            padding: 20px;
        }
        .box {
            width: 100%;
            max-width: 390px;
            background: #131f35;
            border: 1px solid #23334e;
            border-radius: 14px;
            padding: 28px 26px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, #0ea5e9, #6366f1);
            display: grid;
            place-items: center;
        }
        h1 { margin: 0; font-size: 19px; }
        p { margin: 2px 0 0; font-size: 12px; color: #94a3b8; }
        label { display: block; font-size: 12px; color: #94a3b8; margin: 14px 0 5px; }
        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #23334e;
            background: #09101d;
            color: #e2e8f0;
            font-size: 14px;
        }
        input:focus { outline: none; border-color: #38bdf8; }
        .check { display: flex; align-items: center; gap: 8px; margin-top: 14px; font-size: 13px; color: #cbd5e1; }
        button {
            width: 100%;
            margin-top: 20px;
            padding: 11px;
            border-radius: 8px;
            border: none;
            background: #0284c7;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #0369a1; }
        .err {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fecaca;
            padding: 9px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
    <div class="box">
        <div class="logo">
            <div class="icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </div>
            <div>
                <h1>TeltonikaGateway</h1>
                <p>{{ __('SMS proxy administration') }}</p>
            </div>
        </div>

        <div style="display:flex; gap:6px; margin-bottom:14px;">
            <a href="{{ route('locale.switch', 'en') }}" style="flex:1; text-align:center; padding:5px; border-radius:6px; font-size:12px; text-decoration:none; border:1px solid {{ app()->getLocale() === 'en' ? '#38bdf8' : '#23334e' }}; color:{{ app()->getLocale() === 'en' ? '#bae6fd' : '#94a3b8' }};">EN</a>
            <a href="{{ route('locale.switch', 'sr') }}" style="flex:1; text-align:center; padding:5px; border-radius:6px; font-size:12px; text-decoration:none; border:1px solid {{ app()->getLocale() === 'sr' ? '#38bdf8' : '#23334e' }}; color:{{ app()->getLocale() === 'sr' ? '#bae6fd' : '#94a3b8' }};">SR</a>
        </div>

        @if ($errors->any())
            <div class="err">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label for="email">{{ __('Email address') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email" required autofocus>

            <label for="password">{{ __('Password') }}</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>

            <label class="check">
                <input type="checkbox" name="remember" value="1">
                {{ __('Remember me') }}
            </label>

            <button type="submit">{{ __('Sign in') }}</button>
        </form>
    </div>
</body>
</html>
