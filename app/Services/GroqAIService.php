<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqAIService
{
    const MAX_MATERIAL_CHARS = 8000;

    protected string $apiKey;
    protected string $baseUrl;
    protected string $textModel;
    protected string $visionModel;

    public function __construct()
    {
        $this->apiKey       = config('services.groq.api_key');
        $this->baseUrl      = config('services.groq.base_url', 'https://api.groq.com/openai/v1');
        $this->textModel    = config('services.groq.model', 'llama-3.3-70b-versatile');
        $this->visionModel  = config('services.groq.vision_model', 'llama-3.2-11b-vision-preview');
    }

    // ──────────────────────────────────────────────────────────────
    // PUBLIC API
    // ──────────────────────────────────────────────────────────────

    /**
     * Generate soal dari teks (PDF / PPTX).
     * Returns array of question objects.
     */
    public function generateFromText(
        string $materiText,
        array  $jenisSoal,
        int    $jumlahSoal       = 5,
        string $kesulitan        = 'sedang',
        string $instruksiTambahan = ''
    ): array {
        $userPrompt = $this->buildTextPrompt($materiText, $jenisSoal, $jumlahSoal, $kesulitan, $instruksiTambahan);
        $raw        = $this->callTextAPI($this->systemPrompt(), $userPrompt);

        return $this->parseJson($raw);
    }

    /**
     * Generate soal dari gambar (base64).
     * Returns array of question objects.
     */
    public function generateFromImage(
        string $mimeType,
        string $base64,
        array  $jenisSoal,
        int    $jumlahSoal       = 5,
        string $kesulitan        = 'sedang',
        string $instruksiTambahan = ''
    ): array {
        $userPrompt = $this->buildImagePrompt($jenisSoal, $jumlahSoal, $kesulitan, $instruksiTambahan);
        $raw        = $this->callVisionAPI($mimeType, $base64, $userPrompt);

        return $this->parseJson($raw);
    }

    /**
     * Regenerate satu soal — panggil via AJAX.
     * Returns single question object.
     */
    public function regenerateSingle(
        string $materiText,
        string $jenisSoal,
        string $kesulitan     = 'sedang',
        string $pertanyaanLama = ''
    ): array {
        $userPrompt = $this->buildRegeneratePrompt($materiText, $jenisSoal, $kesulitan, $pertanyaanLama);
        $raw        = $this->callTextAPI($this->systemPrompt(), $userPrompt);
        $list       = $this->parseJson($raw);

        return $list[0] ?? [];
    }

    // ──────────────────────────────────────────────────────────────
    // SYSTEM PROMPT
    // ──────────────────────────────────────────────────────────────

    protected function systemPrompt(): string
    {
        return <<<'SYSTEM'
You are an expert Indonesian exam question generator.
You MUST respond with ONLY a valid JSON object — no markdown, no code fences, no extra text.

Required JSON structure:
{
  "soal": [
    {
      "nomor": 1,
      "jenis": "pilihan_ganda",
      "pertanyaan": "Pertanyaan di sini?",
      "pilihan": {"A": "...", "B": "...", "C": "...", "D": "..."},
      "jawaban": "A",
      "penjelasan": "Penjelasan singkat mengapa A benar."
    }
  ]
}

TYPE RULES:
- pilihan_ganda : sertakan "pilihan" (A/B/C/D), "jawaban" = huruf yang benar.
- benar_salah   : TANPA "pilihan", "jawaban" = "Benar" atau "Salah".
- essay         : TANPA "pilihan", "jawaban" = kunci jawaban singkat (1-3 kalimat).

STRICT RULES:
1. Output HANYA JSON object. Tidak ada penjelasan lain.
2. Gunakan Bahasa Indonesia baku.
3. Soal harus berdasarkan MATERI yang diberikan saja.
4. "penjelasan" maksimal 2 kalimat.
5. Jangan ulangi pertanyaan yang sama.
SYSTEM;
    }

    // ──────────────────────────────────────────────────────────────
    // PROMPT BUILDERS
    // ──────────────────────────────────────────────────────────────

    protected function buildTextPrompt(
        string $materiText,
        array  $jenisSoal,
        int    $jumlahSoal,
        string $kesulitan,
        string $instruksiTambahan
    ): string {
        $jenis    = $this->labelJenis($jenisSoal);
        $level    = $this->labelKesulitan($kesulitan);
        $materi   = mb_substr($materiText, 0, self::MAX_MATERIAL_CHARS);
        $instruksi = $instruksiTambahan ? "\nINSTRUKSI KHUSUS: {$instruksiTambahan}" : '';

        return <<<PROMPT
Buat {$jumlahSoal} soal ujian dari materi berikut.

KONFIGURASI:
- Jenis soal    : {$jenis}
- Kesulitan     : {$level}
- Jumlah soal   : {$jumlahSoal}{$instruksi}

MATERI:
{$materi}

Kembalikan HANYA JSON. Distribusikan jenis soal merata jika lebih dari 1 jenis.
PROMPT;
    }

    protected function buildImagePrompt(
        array  $jenisSoal,
        int    $jumlahSoal,
        string $kesulitan,
        string $instruksiTambahan
    ): string {
        $jenis    = $this->labelJenis($jenisSoal);
        $level    = $this->labelKesulitan($kesulitan);
        $instruksi = $instruksiTambahan ? "\nINSTRUKSI KHUSUS: {$instruksiTambahan}" : '';

        return <<<PROMPT
Analisis gambar/materi di atas, lalu buat {$jumlahSoal} soal ujian.

KONFIGURASI:
- Jenis soal    : {$jenis}
- Kesulitan     : {$level}
- Jumlah soal   : {$jumlahSoal}{$instruksi}

Kembalikan HANYA JSON sesuai format yang ditentukan.
PROMPT;
    }

    protected function buildRegeneratePrompt(
        string $materiText,
        string $jenisSoal,
        string $kesulitan,
        string $pertanyaanLama
    ): string {
        $jenis  = $this->labelJenis([$jenisSoal]);
        $level  = $this->labelKesulitan($kesulitan);
        $materi = mb_substr($materiText, 0, self::MAX_MATERIAL_CHARS);
        $note   = $pertanyaanLama
            ? "\nSOAL LAMA (jangan buat yang sama/mirip):\n{$pertanyaanLama}"
            : '';

        return <<<PROMPT
Buat 1 soal BARU dari materi berikut.

KONFIGURASI:
- Jenis soal : {$jenis}
- Kesulitan  : {$level}
- Jumlah     : 1{$note}

MATERI:
{$materi}

Kembalikan HANYA JSON dengan array "soal" berisi tepat 1 soal.
PROMPT;
    }

    // ──────────────────────────────────────────────────────────────
    // API CALLERS
    // ──────────────────────────────────────────────────────────────

    protected function callTextAPI(string $system, string $user): string
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])
        ->timeout(120)
        ->retry(3, 5000, function (\Exception $e) {
            return $e instanceof \Illuminate\Http\Client\ConnectionException;
        })
        ->post("{$this->baseUrl}/chat/completions", [
            'model'    => $this->textModel,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user],
            ],
            'temperature'           => 0.4,
            'max_completion_tokens' => 4096,
            'response_format'       => ['type' => 'json_object'],
        ]);

        $this->assertSuccess($response, 'Text API');

        return $response->json('choices.0.message.content', '');
    }

    protected function callVisionAPI(string $mimeType, string $base64, string $user): string
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])
        ->timeout(120)
        ->retry(2, 5000)
        ->post("{$this->baseUrl}/chat/completions", [
            'model'    => $this->visionModel,
            'messages' => [
                ['role' => 'system', 'content' => $this->systemPrompt()],
                [
                    'role'    => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $user],
                        ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$base64}"]],
                    ],
                ],
            ],
            'temperature'           => 0.4,
            'max_completion_tokens' => 4096,
        ]);

        $this->assertSuccess($response, 'Vision API');

        return $response->json('choices.0.message.content', '');
    }

    protected function assertSuccess($response, string $label): void
    {
        if (!$response->successful()) {
            $msg = $response->json('error.message', 'Unknown error');
            Log::error("Groq {$label} failed", ['status' => $response->status(), 'error' => $msg]);
            throw new \RuntimeException("Groq {$label} gagal ({$response->status()}): {$msg}");
        }
    }

    // ──────────────────────────────────────────────────────────────
    // JSON PARSER
    // ──────────────────────────────────────────────────────────────

    protected function parseJson(string $raw): array
    {
        // Strip any accidental markdown fences
        $cleaned = preg_replace('/^```(?:json)?\s*/i', '', trim($raw));
        $cleaned = preg_replace('/\s*```$/', '', $cleaned);

        $data = json_decode(trim($cleaned), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Groq JSON parse error', [
                'error' => json_last_error_msg(),
                'raw'   => mb_substr($raw, 0, 500),
            ]);
            throw new \RuntimeException('AI menghasilkan format tidak valid. Silakan generate ulang.');
        }

        if (empty($data['soal']) || !is_array($data['soal'])) {
            Log::error('Groq response missing soal key', ['data' => $data]);
            throw new \RuntimeException('AI tidak menghasilkan soal yang valid. Silakan coba lagi.');
        }

        // Normalize each question
        return array_values(array_map(function ($q, $i) {
            return [
                'nomor'      => (int) ($q['nomor']      ?? $i + 1),
                'jenis'      => (string) ($q['jenis']   ?? 'pilihan_ganda'),
                'pertanyaan' => (string) ($q['pertanyaan'] ?? ''),
                'pilihan'    => $q['pilihan']    ?? null,
                'jawaban'    => (string) ($q['jawaban'] ?? ''),
                'penjelasan' => (string) ($q['penjelasan'] ?? ''),
            ];
        }, $data['soal'], array_keys($data['soal'])));
    }

    // ──────────────────────────────────────────────────────────────
    // HELPERS
    // ──────────────────────────────────────────────────────────────

    protected function labelJenis(array $jenis): string
    {
        $map = [
            'pilihan_ganda' => 'Pilihan Ganda (A/B/C/D)',
            'benar_salah'   => 'Benar/Salah',
            'essay'         => 'Essay (uraian singkat)',
        ];
        return implode(', ', array_map(fn($j) => $map[$j] ?? $j, $jenis));
    }

    protected function labelKesulitan(string $k): string
    {
        return match ($k) {
            'mudah' => 'Mudah (fakta dasar, ingatan)',
            'sulit' => 'Sulit (analisis, evaluasi, sintesis)',
            default => 'Sedang (pemahaman dan aplikasi)',
        };
    }
}
