<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label QR {{ $barang->kode }} | StokKita UMKM</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, Helvetica, sans-serif;
            background: #F1F5F9;
            color: #0F172A;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }
        .qr-label {
            width: 320px;
            max-width: 100%;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 16px;
            text-align: center;
        }
        .qr-label__brand {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #059669;
            margin-bottom: 8px;
        }
        .qr-label__svg {
            width: 240px;
            height: 240px;
            margin: 0 auto 8px;
        }
        .qr-label__svg svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .qr-label__kode {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 16px;
            font-weight: 700;
            margin: 0;
        }
        .qr-label__nama {
            font-size: 13px;
            color: #475569;
            margin: 4px 0 0;
            line-height: 1.35;
        }
        .qr-label__hint {
            font-size: 10px;
            color: #64748B;
            margin-top: 8px;
        }
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .btn {
            display: inline-block;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            color: #0F172A;
            background: #FFFFFF;
            cursor: pointer;
        }
        .btn-primary {
            background: #059669;
            border-color: #059669;
            color: #FFFFFF;
        }
        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
                display: block;
            }
            .actions {
                display: none !important;
            }
            .qr-label {
                margin: 0;
                border: 1px solid #94A3B8;
                border-radius: 0;
                width: 320px;
            }
        }
    </style>
</head>
<body>
    <div class="qr-label" id="qr-label-print">
        <div class="qr-label__brand">StokKita UMKM</div>
        <div class="qr-label__svg">{!! preg_replace('/^<\?xml[^>]*\?>\s*/', '', $qrSvg) !!}</div>
        <p class="qr-label__kode">{{ $barang->kode }}</p>
        <p class="qr-label__nama">{{ $barang->nama }}</p>
        <div class="qr-label__hint">Scan QR untuk membuka detail barang</div>
    </div>

    <div class="actions">
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Label</button>
        <a href="{{ route('admin.barang.qr', ['barang' => $barang, 'download' => 1]) }}" class="btn" download>Unduh SVG</a>
        <a href="{{ route('admin.barang') }}" class="btn">Kembali</a>
    </div>
</body>
</html>
