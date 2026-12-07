<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b3d4a">
    <title>{{ $heading }} · {{ \App\Constants\AppConstant::APP_NAME }}</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            font-family: "Segoe UI", sans-serif;
            color: #f0fdfa;
            background:
                radial-gradient(ellipse at top, rgba(11, 61, 74, 0.9), transparent 55%),
                #071a28;
        }
        main {
            width: min(100%, 32rem);
            text-align: center;
        }
        p.kicker {
            margin: 0;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: #fecaca;
        }
        h1 {
            margin: 12px 0 0;
            font-family: Georgia, serif;
            font-size: clamp(2rem, 8vw, 3.2rem);
            font-weight: 600;
            line-height: 1.1;
        }
        p.body {
            margin: 16px 0 0;
            color: #f0fdfa;
            line-height: 1.6;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 28px;
        }
        a, button {
            appearance: none;
            border: 0;
            border-radius: 0.85rem;
            padding: 12px 16px;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        a:focus-visible, button:focus-visible {
            outline: 2px solid #f0fdfa;
            outline-offset: 3px;
        }
        .primary { background: #d14332; color: #fff; }
        .ghost { background: transparent; color: #f0fdfa; box-shadow: inset 0 0 0 1px rgba(240, 253, 250, 0.45); }
        @media (prefers-reduced-motion: reduce) {
            * { scroll-behavior: auto; }
        }
    </style>
</head>
<body>
    <main>
        <p class="kicker">{{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p class="body">{{ $message }}</p>
        <div class="actions">
            <a class="primary" href="{{ url('/') }}">{{ \App\Constants\StatusPageConstant::LABEL_HOME }}</a>
            @if (! empty($showEvents))
                <a class="ghost" href="{{ url('/events') }}">{{ \App\Constants\StatusPageConstant::LABEL_EVENTS }}</a>
            @endif
            @if (! empty($showRetry))
                <button class="ghost" type="button" onclick="window.location.reload()">{{ \App\Constants\StatusPageConstant::LABEL_RETRY }}</button>
            @endif
        </div>
    </main>
</body>
</html>
