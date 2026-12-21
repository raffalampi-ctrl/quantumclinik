<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>{{ $consent->title }} — {{ $consent->patient->full_name }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; max-width: 760px; margin: 32px auto; padding: 32px; border: 1px solid #cbd5e1; border-radius: 16px; }
        h1 { font-size: 20px; color: #0f766e; margin: 0 0 4px; }
        .meta { font-size: 12px; color: #475569; margin-bottom: 20px; }
        .body-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; line-height: 1.65; font-size: 14px; margin-bottom: 24px; }
        .sig-box { border: 1px solid #99f6e4; background: #f0fdfa; border-radius: 12px; padding: 16px; }
        .sig-img { max-height: 110px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px; margin-top: 8px; }
        .hash { font-family: monospace; font-size: 11px; color: #475569; word-break: break-all; margin-top: 8px; }
        .print-btn { background: #0d9488; color: #fff; border: 0; border-radius: 999px; padding: 8px 18px; cursor: pointer; font-weight: 600; }
        @media print { .no-print { display: none; } body { border: none; margin: 0; } }
    </style>
</head>
<body>
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h1>{{ $consent->title }}</h1>
            <div class="meta">{{ $clinic->name }} · Paziente: <strong>{{ $consent->patient->full_name }}</strong> @if($consent->patient->fiscal_code) (CF: {{ $consent->patient->fiscal_code }}) @endif</div>
        </div>
        <button class="print-btn no-print" onclick="window.print()">Stampa / Salva PDF</button>
    </div>

    <div class="body-box">{{ $consent->body_text }}</div>

    @if($consent->status === 'signed' && $consent->signature_data)
        <div class="sig-box">
            <div><strong>Firmato digitalmente da:</strong> {{ $consent->signer_name }}</div>
            <div style="font-size:12px;color:#475569;">Data e ora firma: {{ $consent->signed_at?->format('d/m/Y H:i:s') }} · IP: {{ $consent->signed_ip ?? 'locale' }}</div>
            <img src="{{ $consent->signature_data }}" alt="Firma digitale" class="sig-img" />
            <div class="hash">Impronta integrità SHA-256: {{ $consent->document_hash }}</div>
        </div>
    @else
        <div class="sig-box">Documento in attesa di firma del paziente.</div>
    @endif
</body>
</html>
