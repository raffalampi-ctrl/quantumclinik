<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Dichiarazione di Conformità MDR — {{ $order->order_code }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; max-width: 780px; margin: 32px auto; padding: 32px; border: 1px solid #cbd5e1; border-radius: 16px; }
        h1 { font-size: 20px; margin-bottom: 4px; color: #0f766e; }
        .sub { font-size: 12px; color: #475569; margin-bottom: 24px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 20px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; font-size: 13px; }
        .label { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
        .val { font-weight: 600; }
        .clause { font-size: 13px; line-height: 1.6; background: #f0fdfa; border-left: 4px solid #0d9488; padding: 14px 16px; border-radius: 8px; margin: 20px 0; }
        .footer { display: flex; justify-content: space-between; margin-top: 32px; font-size: 12px; color: #475569; }
        .print-btn { background: #0d9488; color: #fff; border: 0; border-radius: 999px; padding: 8px 18px; cursor: pointer; font-weight: 600; }
        @media print { .no-print { display: none; } body { border: none; margin: 0; } }
    </style>
</head>
<body>
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h1>Dichiarazione di Conformità — Dispositivo Medico su Misura</h1>
            <div class="sub">Ai sensi dell'Allegato XIII del Regolamento (UE) 2017/745 (MDR) · QuantumClinik Lab Bridge</div>
        </div>
        <button class="print-btn no-print" onclick="window.print()">Stampa / Salva PDF</button>
    </div>

    <div class="grid">
        <div class="box">
            <div class="label">Fabbricante / Laboratorio Odontotecnico</div>
            <div class="val">{{ $order->lab_name }}</div>
        </div>
        <div class="box">
            <div class="label">Prescrittore / Studio Dentistico</div>
            <div class="val">{{ $order->clinic->name }} ({{ $order->doctor?->name ?? 'Odontoiatra' }})</div>
        </div>
        <div class="box">
            <div class="label">Codice Commessa & Lotto UDI/MDR</div>
            <div class="val">{{ $order->order_code }} · {{ $order->mdr_udi_lot ?? 'IN EMISSIONE' }}</div>
        </div>
        <div class="box">
            <div class="label">Identificativo Paziente</div>
            <div class="val">{{ $order->patient->full_name }}</div>
        </div>
        <div class="box">
            <div class="label">Tipologia Lavorazione & Denti (FDI)</div>
            <div class="val">{{ $order->work_type }} · Denti: {{ $order->teeth_fdi ?? 'N/D' }}</div>
        </div>
        <div class="box">
            <div class="label">Materiale Certificato & Colore Scala Vita</div>
            <div class="val">{{ $order->material ?? 'Zirconia/Ceramica CE' }} · Colore {{ $order->shade_vita ?? 'Standard' }}</div>
        </div>
    </div>

    <div class="clause">
        Il fabbricante dichiara sotto la propria esclusiva responsabilità che il dispositivo medico su misura sopra identificato è destinato esclusivamente all'uso del paziente indicato, è stato progettato e fabbricato in conformità alla prescrizione scritta del medico odontoiatra e soddisfa i requisiti generali di sicurezza e prestazione di cui all'Allegato I del Regolamento (UE) 2017/745 (MDR).
    </div>

    <div class="footer">
        <div>Emessa il: <strong>{{ $order->mdr_conformity_issued_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}</strong></div>
        <div>Firma Digitale Fabbricante: <strong>{{ $order->lab_name }}</strong></div>
    </div>
</body>
</html>
