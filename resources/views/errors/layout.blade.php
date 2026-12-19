<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Notice') | St. Cecilia Catholic Church Youth Council</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at 50% 35%, #FFFFFF 0%, #FAF6EC 58%, #F2EBDC 100%);
            color: #0F2D59;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
            position: relative;
        }
        .frame {
            position: relative;
            width: 100%;
            max-width: 960px;
            min-height: min(540px, 88vh);
            border: 1.5px solid #C9A66B;
            background: rgba(255, 253, 248, 0.78);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 44px 24px;
            overflow: hidden;
            box-shadow: 0 24px 60px -28px rgba(15, 45, 89, 0.16);
        }
        .frame::before {
            content: '';
            position: absolute;
            inset: 10px;
            border: 1px solid rgba(201, 166, 107, 0.55);
            pointer-events: none;
        }
        .corner {
            position: absolute;
            width: 22px;
            height: 22px;
            border-color: #B88B44;
            border-style: solid;
            pointer-events: none;
        }
        .corner-tl { top: 6px; left: 6px; border-width: 2px 0 0 2px; }
        .corner-tr { top: 6px; right: 6px; border-width: 2px 2px 0 0; }
        .corner-bl { bottom: 6px; left: 6px; border-width: 0 0 2px 2px; }
        .corner-br { bottom: 6px; right: 6px; border-width: 0 2px 2px 0; }

        .crest {
            width: 96px;
            height: 96px;
            border-radius: 9999px;
            object-fit: contain;
            background: #FFFFFF;
            padding: 4px;
            border: 2px solid #0F2D59;
            box-shadow: 0 10px 24px -10px rgba(15, 45, 89, 0.25);
            margin-bottom: 18px;
            position: relative;
            z-index: 2;
        }
        .eyebrow {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #B08A48;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
        }
        .code-pill {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 9999px;
            background: #0F2D59;
            color: #F5C542;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            margin-bottom: 12px;
            position: relative;
            z-index: 2;
        }
        h1 {
            font-size: clamp(1.65rem, 4vw, 2.65rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0B2545;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
            max-width: 680px;
        }
        .subtitle {
            font-size: 15px;
            font-weight: 500;
            line-height: 1.6;
            color: #475569;
            margin-bottom: 24px;
            position: relative;
            z-index: 2;
            max-width: 560px;
        }
        .extra-slot {
            position: relative;
            z-index: 2;
            margin-bottom: 22px;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            z-index: 2;
        }
        .home-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 24px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #1E4D9B 0%, #163C7E 100%);
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            box-shadow: 0 10px 24px -8px rgba(22, 60, 126, 0.45);
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .home-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 14px 28px -8px rgba(22, 60, 126, 0.6);
        }
        .home-btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .outline-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 9999px;
            background: #FFFFFF;
            border: 1.5px solid rgba(15, 45, 89, 0.25);
            color: #0F2D59;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .outline-btn:hover {
            background: #F1F5F9;
        }
        .rosary-loader {
            position: relative;
            width: 78px;
            height: 88px;
            margin: 0 auto 20px;
            z-index: 2;
        }
        .rosary-loader svg { width: 100%; height: 100%; overflow: visible; }
        .rosary-bead {
            fill: #CBD5E1;
            transform-box: fill-box;
            transform-origin: center;
            animation: beadGlow 1.5s ease-in-out infinite;
        }
        .rosary-bead.b1  { animation-delay: 0.00s; }
        .rosary-bead.b2  { animation-delay: 0.15s; }
        .rosary-bead.b3  { animation-delay: 0.30s; }
        .rosary-bead.b4  { animation-delay: 0.45s; }
        .rosary-bead.b5  { animation-delay: 0.60s; }
        .rosary-bead.b6  { animation-delay: 0.75s; }
        .rosary-bead.b7  { animation-delay: 0.90s; }
        .rosary-bead.b8  { animation-delay: 1.05s; }
        .rosary-bead.b9  { animation-delay: 1.20s; }
        .rosary-bead.b10 { animation-delay: 1.35s; }
        @keyframes beadGlow {
            0%, 100% { fill: #CBD5E1; transform: scale(1); }
            20%, 35% { fill: #F5C542; transform: scale(1.38); }
            50% { fill: #1E4D9B; transform: scale(1.12); }
        }
        .rosary-cross { animation: crossPulse 1.5s ease-in-out infinite; transform-box: fill-box; transform-origin: center; }
        @keyframes crossPulse { 0%, 100% { opacity: 0.75; } 50% { opacity: 1; } }
        .rosary-left, .rosary-right {
            position: absolute;
            pointer-events: none;
            opacity: 0.72;
            z-index: 1;
        }
        .rosary-left { left: -24px; bottom: -18px; width: 220px; height: 220px; }
        .rosary-right { right: -18px; bottom: -16px; width: 240px; height: 240px; }
        @media (max-width: 640px) {
            .rosary-left, .rosary-right { width: 135px; height: 135px; opacity: 0.42; }
            .frame { padding: 34px 16px; }
        }
    </style>
</head>
<body>
    <main class="frame" role="main">
        <span class="corner corner-tl"></span>
        <span class="corner corner-tr"></span>
        <span class="corner corner-bl"></span>
        <span class="corner corner-br"></span>

        <svg class="rosary-left" viewBox="0 0 220 220" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M12 10 C 40 90, 95 140, 185 205" stroke="#CBD5E1" stroke-width="2.5" stroke-dasharray="4 4"/>
            <circle cx="24" cy="40" r="8" fill="#991B1B" stroke="#7F1D1D" stroke-width="1.5"/>
            <circle cx="42" cy="76" r="8" fill="#B91C1C" stroke="#7F1D1D" stroke-width="1.5"/>
            <circle cx="65" cy="108" r="8" fill="#1E40AF" stroke="#1E3A8A" stroke-width="1.5"/>
            <circle cx="94" cy="138" r="9" fill="#B45309" stroke="#78350F" stroke-width="1.5"/>
            <circle cx="128" cy="164" r="8" fill="#991B1B" stroke="#7F1D1D" stroke-width="1.5"/>
            <circle cx="164" cy="190" r="8" fill="#B91C1C" stroke="#7F1D1D" stroke-width="1.5"/>
        </svg>

        <svg class="rosary-right" viewBox="0 0 240 240" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M225 18 C 195 85, 155 130, 105 160 L 68 205" stroke="#CBD5E1" stroke-width="2.5" stroke-dasharray="4 4"/>
            <circle cx="210" cy="48" r="8" fill="#991B1B" stroke="#7F1D1D" stroke-width="1.5"/>
            <circle cx="192" cy="82" r="8" fill="#B45309" stroke="#78350F" stroke-width="1.5"/>
            <circle cx="168" cy="112" r="8" fill="#1E40AF" stroke="#1E3A8A" stroke-width="1.5"/>
            <circle cx="138" cy="138" r="9" fill="#991B1B" stroke="#7F1D1D" stroke-width="1.5"/>
            <circle cx="105" cy="160" r="10" fill="#E2E8F0" stroke="#94A3B8" stroke-width="1.5"/>
            <rect x="64" y="182" width="6" height="44" rx="2" fill="#94A3B8" transform="rotate(-12 67 204)"/>
            <rect x="52" y="194" width="30" height="6" rx="2" fill="#94A3B8" transform="rotate(-12 67 197)"/>
        </svg>

        <img src="{{ asset('images/st-cecilia-pyc-logo.png') }}" alt="St. Cecilia Catholic Church Youth Council Crest" class="crest">
        <p class="eyebrow">St. Cecilia Catholic Church Youth Council</p>

        @hasSection('code')
            <span class="code-pill">@yield('code')</span>
        @endif

        <h1>@yield('heading')</h1>
        <p class="subtitle">@yield('message')</p>

        @hasSection('extra')
            <div class="extra-slot">
                @yield('extra')
            </div>
        @endif

        <div class="actions">
            @yield('actions')
        </div>
    </main>
</body>
</html>
