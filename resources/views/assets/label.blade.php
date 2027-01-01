<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label — {{ $asset->asset_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font-family: Arial, sans-serif; color: #0f172a; }
        .label { display: flex; align-items: center; gap: 4mm; width: 90mm; padding: 4mm; border: 1px solid #94a3b8; border-radius: 2mm; }
        .qr svg { display: block; width: 30mm; height: 30mm; }
        .text { min-width: 0; overflow-wrap: anywhere; font-size: 9pt; line-height: 1.35; }
        .code { font-size: 13pt; font-weight: bold; }
        button { margin-top: 20px; padding: 10px 18px; border: 0; border-radius: 8px; background: #0d9488; color: #fff; font-weight: bold; cursor: pointer; }
        @media print { body { padding: 0; } button { display: none; } }
    </style>
</head>
<body>
    <div class="label">
        <div class="qr">{!! $qrSvg !!}</div>
        <div class="text">
            <div>{{ $asset->facility?->name }}</div>
            <div class="code">{{ $asset->asset_code }}</div>
            <div>{{ $asset->name }}</div>
            @if ($asset->department)
                <div>{{ $asset->department->name }}</div>
            @endif
            @if ($asset->serial_number)
                <div>S/N: {{ $asset->serial_number }}</div>
            @endif
        </div>
    </div>
    <button type="button" onclick="window.print()">Print label</button>
</body>
</html>
