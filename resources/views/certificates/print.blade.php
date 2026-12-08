<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $appName }} — Certificate {{ $verificationCode }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy: #071a28;
            --teal: #0b3d4a;
            --coral: #e85d4c;
            --paper: #fffdf9;
            --ink: #1a2f38;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "DM Sans", system-ui, sans-serif;
            background:
                radial-gradient(ellipse at 15% 20%, rgba(20,120,120,0.35), transparent 45%),
                radial-gradient(ellipse at 85% 10%, rgba(232,93,76,0.18), transparent 40%),
                linear-gradient(160deg, #071a28 0%, #0b3d4a 45%, #0a2a38 100%);
            color: var(--ink);
            padding: 24px;
        }
        .toolbar {
            max-width: 1100px;
            margin: 0 auto 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: flex-end;
        }
        .btn {
            appearance: none;
            border: 0;
            border-radius: 10px;
            padding: 10px 16px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-coral { background: var(--coral); color: #fff; box-shadow: 0 10px 24px rgba(232,93,76,.35); }
        .btn-teal { background: #14b8a6; color: #06252c; }
        .btn-ghost { background: rgba(255,255,255,.12); color: #fff; border: 1px solid rgba(255,255,255,.2); }
        .stage {
            max-width: 1100px;
            margin: 0 auto;
            animation: rise .7s ease both;
        }
        @keyframes rise {
            from { opacity: 0; transform: translateY(16px) scale(.98); }
            to { opacity: 1; transform: none; }
        }
        .certificate {
            position: relative;
            background: var(--paper);
            border: 16px solid var(--teal);
            outline: 2px solid var(--coral);
            outline-offset: -28px;
            border-radius: 8px;
            min-height: 620px;
            padding: 56px 48px;
            text-align: center;
            box-shadow: 0 30px 80px rgba(0,0,0,.35);
            overflow: hidden;
        }
        .certificate::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(11,61,74,.08) 1px, transparent 1px);
            background-size: 18px 18px;
            pointer-events: none;
        }
        .corner {
            position: absolute;
            width: 64px;
            height: 64px;
            border: 3px solid var(--coral);
            z-index: 1;
        }
        .tl { top: 22px; left: 22px; border-right: 0; border-bottom: 0; }
        .tr { top: 22px; right: 22px; border-left: 0; border-bottom: 0; }
        .bl { bottom: 22px; left: 22px; border-right: 0; border-top: 0; }
        .br { bottom: 22px; right: 22px; border-left: 0; border-top: 0; }
        .content { position: relative; z-index: 2; }
        .brand {
            font-family: Fraunces, Georgia, serif;
            letter-spacing: .22em;
            text-transform: uppercase;
            font-size: 14px;
            color: var(--teal);
        }
        .title {
            font-family: Fraunces, Georgia, serif;
            font-size: clamp(2rem, 4vw, 3rem);
            margin: 10px 0 0;
            color: var(--navy);
        }
        .divider {
            width: 120px;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--coral), transparent);
            margin: 18px auto 28px;
        }
        .name {
            font-family: Fraunces, Georgia, serif;
            font-size: clamp(2.2rem, 5vw, 3.4rem);
            color: var(--coral);
            margin: 12px 0;
            animation: shine 3s linear infinite;
            background: linear-gradient(90deg, #e85d4c, #f59e0b, #e85d4c);
            background-size: 200% auto;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        @keyframes shine {
            to { background-position: 200% center; }
        }
        .event {
            font-family: Fraunces, Georgia, serif;
            font-size: 1.5rem;
            color: var(--teal);
            margin: 10px 0 4px;
        }
        .meta {
            margin-top: 36px;
            color: #5c7580;
            font-size: 14px;
            line-height: 1.7;
        }
        .code {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 14px;
            border: 1px solid rgba(11,61,74,.35);
            border-radius: 999px;
            letter-spacing: .18em;
            font-size: 12px;
            color: var(--teal);
            background: rgba(11,61,74,.04);
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar { display: none !important; }
            .certificate {
                box-shadow: none;
                border-width: 12px;
                min-height: 100vh;
            }
            .name {
                color: var(--coral);
                background: none;
                -webkit-background-clip: initial;
                background-clip: initial;
                animation: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a class="btn btn-ghost" href="{{ url()->previous() }}">Back</a>
        <a class="btn btn-teal" href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_DOWNLOAD, $certificate) }}">Download PDF</a>
        <a class="btn btn-ghost" href="{{ $linkedinUrl }}" target="_blank" rel="noopener">{{ __('Add to LinkedIn') }}</a>
        <button class="btn btn-coral" type="button" onclick="window.print()">Print certificate</button>
    </div>

    <div class="stage">
        <article class="certificate" aria-label="Certificate of participation">
            <div class="corner tl"></div>
            <div class="corner tr"></div>
            <div class="corner bl"></div>
            <div class="corner br"></div>
            <div class="content">
                <div class="brand">{{ $appName }}</div>
                <h1 class="title">Certificate of Participation</h1>
                <div class="divider"></div>
                <p>This is to certify that</p>
                <div class="name">{{ $participantName }}</div>
                <p>has successfully participated in</p>
                <div class="event">{{ $eventTitle }}</div>
                @if ($venue !== '')
                    <p style="color:#5c7580;margin:0;">{{ $venue }}</p>
                @endif
                <div class="meta">
                    Issued on {{ $issuedAt }}<br>
                    <span class="code">{{ $verificationCode }}</span>
                    <div style="margin-top:18px;letter-spacing:.18em;text-transform:uppercase;font-size:11px;color:var(--teal);">
                        Official Campus Credential
                    </div>
                </div>
            </div>
        </article>
    </div>
</body>
</html>
