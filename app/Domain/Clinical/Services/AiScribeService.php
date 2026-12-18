<?php

namespace App\Domain\Clinical\Services;

use Illuminate\Support\Facades\Http;

final class AiScribeService
{
    /**
     * Trasforma una dettatura clinica vocale/testuale del dentista in:
     * - diario clinico strutturato (SOAP odontoiatrico)
     * - eventuale dente FDI rilevato
     * - passaggio consegne strutturato per la segreteria
     *
     * @return array{structured_body: string, detected_tooth_fdi: string|null, handover_task: string|null}
     */
    public function structureDictation(string $rawDictation): array
    {
        $provider = (string) config('quantumclinik.ai_scribe.provider', 'mock');
        $apiKey = (string) config('quantumclinik.ai_scribe.openai_api_key', '');

        if ($provider === 'openai' && $apiKey !== '') {
            $remote = $this->structureViaOpenAi($rawDictation, $apiKey);
            if ($remote !== null) {
                return $remote;
            }
        }

        return $this->structureDeterministically($rawDictation);
    }

    /**
     * @return array{structured_body: string, detected_tooth_fdi: string|null, handover_task: string|null}|null
     */
    private function structureViaOpenAi(string $rawDictation, string $apiKey): ?array
    {
        $response = Http::withToken($apiKey)
            ->timeout(15)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => (string) config('quantumclinik.ai_scribe.model', 'gpt-4o-mini'),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Sei un assistente clinico odontoiatrico italiano. Restituisci JSON con chiavi: structured_body (string), detected_tooth_fdi (string|null, es. "36"), handover_task (string|null per la segreteria sul prossimo appuntamento o preventivo).',
                    ],
                    [
                        'role' => 'user',
                        'content' => $rawDictation,
                    ],
                ],
            ]);

        if (! $response->successful()) {
            return null;
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content)) {
            return null;
        }

        $decoded = json_decode($content, true);
        if (! is_array($decoded) || ! is_string($decoded['structured_body'] ?? null)) {
            return null;
        }

        return [
            'structured_body' => trim($decoded['structured_body']),
            'detected_tooth_fdi' => is_string($decoded['detected_tooth_fdi'] ?? null) ? $decoded['detected_tooth_fdi'] : null,
            'handover_task' => is_string($decoded['handover_task'] ?? null) ? $decoded['handover_task'] : null,
        ];
    }

    /**
     * Parser italiano deterministico per sviluppo locale/offline e fallback affidabile.
     *
     * @return array{structured_body: string, detected_tooth_fdi: string|null, handover_task: string|null}
     */
    private function structureDeterministically(string $rawDictation): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $rawDictation) ?? $rawDictation);

        $toothFdi = null;
        if (preg_match('/\b([1-4][1-8]|[5-8][1-5])\b/', $clean, $matches) === 1) {
            $toothFdi = $matches[1];
        }

        $handover = null;
        if (preg_match('/((?:riveder\w*|fissar\w*|controllo|prossim\w*\s+(?:sedut\w*|appuntament\w*)|preventiv\w*).+)$/iu', $clean, $hMatches) === 1) {
            $handover = ucfirst(trim($hMatches[1]));
        }

        $lines = [
            '• Referto dettato (AI Scribe): '.$clean,
        ];

        if ($toothFdi !== null) {
            $lines[] = "• Elemento dentario rilevato: FDI #{$toothFdi}";
        }

        if ($handover !== null) {
            $lines[] = "• Follow-up / Consegna segreteria: {$handover}";
        }

        return [
            'structured_body' => implode("\n", $lines),
            'detected_tooth_fdi' => $toothFdi,
            'handover_task' => $handover,
        ];
    }
}
