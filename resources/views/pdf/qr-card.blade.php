<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $restaurant->name }} — {{ $qr->label }}</title>
    <style>
        @page { margin: 0; size: A5 portrait; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #1c1917; }
        .card {
            width: 100%;
            height: 100%;
            padding: 28mm 16mm;
            text-align: center;
            background: #ffffff;
            border: 2px solid #d97706;
            position: relative;
        }
        .eyebrow {
            font-size: 9pt;
            letter-spacing: 3pt;
            text-transform: uppercase;
            color: #b45309;
            font-weight: 700;
            margin-bottom: 6mm;
        }
        .name {
            font-size: 20pt;
            font-weight: 700;
            color: #1c1917;
            margin-bottom: 3mm;
            line-height: 1.15;
        }
        .tagline {
            font-size: 10pt;
            color: #78716c;
            margin-bottom: 10mm;
        }
        .qr-wrap {
            background: #ffffff;
            padding: 8mm;
            margin: 0 auto 8mm auto;
            width: 70mm;
            height: 70mm;
            display: block;
            border: 1px solid #e7e5e4;
        }
        .qr-wrap img { width: 54mm; height: 54mm; display: block; margin: 0 auto; }
        .scan-text {
            font-size: 16pt;
            font-weight: 700;
            color: #1c1917;
            margin-bottom: 2mm;
        }
        .scan-sub {
            font-size: 10pt;
            color: #78716c;
            margin-bottom: 12mm;
        }
        .footer {
            position: absolute;
            bottom: 14mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8pt;
            color: #a8a29e;
            letter-spacing: 1pt;
        }
        .label-pill {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            padding: 2mm 5mm;
            border-radius: 999px;
            font-size: 9pt;
            font-weight: 700;
            letter-spacing: 1pt;
            text-transform: uppercase;
            margin-bottom: 6mm;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="eyebrow">{{ $restaurant->city ?? 'Menu' }}</div>
        <div class="name">{{ $restaurant->name }}</div>
        @if($restaurant->description)
            <div class="tagline">{{ \Illuminate\Support\Str::limit($restaurant->description, 80) }}</div>
        @endif

        <div class="qr-wrap">
            <img src="{{ $qrDataUri }}" alt="Scan to view menu" />
        </div>

        <div class="scan-text">Scan for menu</div>
        <div class="scan-sub">Point your phone camera at the code</div>

        <div class="label-pill">{{ $qr->label }}</div>

        <div class="footer">{{ config('app.name') }} · {{ parse_url(route('qr.scan', $qr), PHP_URL_HOST) }}</div>
    </div>
</body>
</html>
