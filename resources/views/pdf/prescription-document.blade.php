<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Ricetta & Istruzioni — {{ $prescription->patient->full_name }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; max-width: 760px; margin: 32px auto; padding: 32px; border: 1px solid #cbd5e1; border-radius: 16px; }
        h1 { font-size: 20px; color: #0f766e; margin: 0 0 4px; }
        .meta { font-size: 12px; color: #475569; margin-bottom: 20px; }
        .med { border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; background: #f8fafc; }
        .med-title { font-weight: 700; font-size: 14px; }
        .med-sub { font-size: 12px; color: #475569; margin-top: 2px; }
        .postop { background: #f0fdfa; border-left: 4px solid #0d9488; padding: 14px 16px; border-radius: 8px; margin-top: 20px; font-size: 13px; line-height: 1.6; }
        .print-btn { background: #0d9488; color: #fff; border: 0; border-radius: 999px; padding: 8px 18px; cursor: pointer; font-weight: 600; }
        @media print { .no-print { display: none; } body { border: none; margin: 0; } }
    </style>
</head>
<body>
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h1>{{ $prescription->title }}</h1>
            <div class="meta">{{ $clinic->name }} · Dott. {{ $prescription->doctor?->name ?? 'Odontoiatra' }} · Data: {{ $prescription->issued_at->format('d/m/Y') }}</div>
        </div>
        <button class="print-btn no-print" onclick="window.print()">Stampa / Salva PDF</button>
    </div>

    <p style="font-size:13px;">Paziente: <strong>{{ $prescription->patient->full_name }}</strong> @if($prescription->patient->fiscal_code) · CF: {{ $prescription->patient->fiscal_code }} @endif</p>

    @foreach($prescription->medications as $med)
        <div class="med">
            <div class="med-title">Rx · {{ $med['drug'] }}</div>
            <div class="med-sub">Posologia: {{ $med['dosage'] }} · Durata: {{ $med['duration'] }}</div>
        </div>
    @endforeach

    @if($prescription->post_op_instructions)
        <div class="postop">
            <strong>Istruzioni Post-Intervento:</strong><br/>
            {{ $prescription->post_op_instructions }}
        </div>
    @endif
</body>
</html>
