<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $appName }} Certificate</title>
    <style>
        @page { margin: 28px; size: A4 landscape; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            color: #f8fafc;
            background: #071a28;
        }
        table.pass {
            width: 100%;
            border-collapse: collapse;
            background: #071a28;
        }
        td.rail {
            width: 18px;
            background: #d14332;
        }
        td.card {
            background: #0b3d4a;
            padding: 36px 42px 28px 36px;
        }
        .brand {
            margin: 0;
            font-size: 12px;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #fecaca;
        }
        .chip {
            display: inline-block;
            margin: 14px 0 0;
            padding: 4px 10px;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .name {
            margin: 22px 0 0;
            font-size: 36px;
            line-height: 1.15;
            color: #ffffff;
        }
        .intro {
            margin: 8px 0 0;
            font-size: 13px;
            color: #f0fdfa;
        }
        .event {
            margin: 8px 0 0;
            font-size: 22px;
            color: #ffffff;
        }
        .meta {
            margin: 16px 0 0;
            font-size: 13px;
            color: #f0fdfa;
        }
        .perforation {
            margin: 22px 0 0;
            border-top: 2px dashed rgba(240, 253, 250, 0.45);
            padding-top: 14px;
        }
        .code {
            margin: 0;
            font-size: 12px;
            letter-spacing: 3px;
            color: #ffffff;
        }
        .seal {
            margin: 6px 0 0;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #fecaca;
        }
    </style>
</head>
<body>
    <table class="pass">
        <tr>
            <td class="rail"></td>
            <td class="card">
                <p class="brand">{{ $appName }}</p>
                <p class="chip">Certificate</p>
                <div class="name">{{ $participantName }}</div>
                <p class="intro">participated in</p>
                <div class="event">{{ $eventTitle }}</div>
                <p class="meta">
                    {{ $issuedAt }}
                    @if (! empty($venue))
                        · {{ $venue }}
                    @endif
                </p>
                <div class="perforation">
                    <p class="code">{{ $verificationCode }}</p>
                    <p class="seal">Gate pass · {{ $appName }}</p>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
