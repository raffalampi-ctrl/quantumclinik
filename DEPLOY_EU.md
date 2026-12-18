# QuantumClinik — Checklist Deploy Produzione UE & GDPR Sanitario

## 1. Infrastruttura UE (Francoforte / Milano)

- **Database:** PostgreSQL 16+ in regione UE con backup giornalieri cifrati (`pg_dump` / snapshot managed).
    - Alla prima migrazione viene attivata automaticamente l'estensione `btree_gist` e i vincoli `EXCLUDE USING gist` su `appointments` (anti-overlap atomico per `doctor_id` e `chair_id`).
- **Cache, Code & Real-Time:** Redis 7+ (`QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `BROADCAST_CONNECTION=reverb`).
- **Processi Supervisor / Forge / Laravel Cloud:**
    - `php artisan queue:work redis --sleep=3 --tries=3`
    - `php artisan reverb:start --host=0.0.0.0 --port=8080`
    - Cron scheduler (`* * * * * php artisan schedule:run`) per eseguire:
        - `quantumclinik:purge-expired-recordings` (ogni notte alle 03:00)
        - `quantumclinik:send-reminders` (ogni ora)
- **Storage Allegati & Audio:** Bucket S3 UE privato (SSE-KMS / AES256, blocco accesso pubblico attivo). Tutti i download passano da URL firmati temporanei (15 min) con audit trail.

## 2. Configurazione Assistente Vocale AI (Retell AI + ElevenLabs IT + Telnyx/Twilio)

Impostare nel `.env` di produzione:

```dotenv
QUANTUM_VOICE_PROVIDER=retell
QUANTUM_VOICE_TOOL_SECRET="<chiave-casuale-64-char>"
RETELL_API_KEY="<retell-api-key>"
RETELL_WEBHOOK_SECRET="<retell-webhook-secret>"
ELEVENLABS_IT_VOICE_ID="<voice-id-italiano>"
```

- Configurare su Retell i 6 Custom Tool verso `https://app.quantumclinik.it/api/v1/voice/*` con header `X-Voice-Secret` e `X-Clinic-Id`.
- Configurare il Post-Call Webhook su `https://app.quantumclinik.it/api/v1/voice/webhooks/retell` (verifica HMAC SHA-256 attiva).
- Per ciascuna sede, attivare il numero virtuale Telnyx/Twilio e impostare sul fisso dello studio la deviazione di chiamata ibrida (su occupato, mancata risposta dopo 4 squilli e fuori orario).

## 3. Messaggistica WhatsApp Business & AI Scribe

```dotenv
QUANTUM_MESSAGING_DRIVER=meta_whatsapp
META_WHATSAPP_PHONE_ID="<phone-number-id>"
META_WHATSAPP_ACCESS_TOKEN="<permanent-system-token>"

QUANTUM_AI_SCRIBE_PROVIDER=openai
OPENAI_API_KEY="<openai-api-key>"
QUANTUM_AI_SCRIBE_MODEL=gpt-4o-mini
```

## 4. Billing SaaS (Stripe)

```dotenv
STRIPE_KEY="pk_live_..."
STRIPE_SECRET="sk_live_..."
STRIPE_WEBHOOK_SECRET="whsec_..."
STRIPE_PRICE_STARTER="price_..."
STRIPE_PRICE_PRO="price_..."
STRIPE_PRICE_GROUP="price_..."
```

## 5. Verifiche GDPR Art. 9 Pre-Go-Live

- `APP_KEY` gestito in secret manager UE (necessario per decifrare `clinical_notes.body`, `anamnesis_submissions.answers` e `voice_calls.transcript`).
- `SESSION_ENCRYPT=true`, HTTPS obbligatorio (`HSTS`), 2FA/Passkey abilitabili per tutti i clinici.
- DPA firmati con provider infrastrutturale UE, Telnyx/Twilio, Retell AI, ElevenLabs e OpenAI (Zero Data Retention abilitata).
- Controllo periodico della tabella immutabile `audit_logs`.
