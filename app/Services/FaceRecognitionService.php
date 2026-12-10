<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FaceRecognitionService
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('services.face.url', 'http://127.0.0.1:8001');
        $this->apiKey  = config('services.face.key', '');
    }

    // ──────────────────────────────────────────────
    // Public methods
    // ──────────────────────────────────────────────

    /**
     * Enrollment wajah dari 1–5 foto base64.
     * Return array hasil dari FastAPI, atau null jika service tidak tersedia.
     */
    public function enroll(array $imagesBase64): ?array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(30)
                ->post("{$this->baseUrl}/enroll", [
                    'images' => $imagesBase64,
                ]);

            if ($response->failed()) {
                Log::warning('[FaceService] Enroll HTTP error: ' . $response->status());
                return null;
            }

            return $response->json();

        } catch (\Throwable $e) {
            Log::error('[FaceService] Enroll exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Verifikasi wajah live vs embedding dari DB.
     * Jika service tidak tersedia atau error, return status 'service_unavailable'
     * sehingga alur absensi tetap berjalan (tidak diblokir).
     */
    public function verify(array $embeddingDb, string $imageBase64): array
    {
        // Siswa belum enrollment — skip verifikasi
        if (empty($embeddingDb)) {
            return [
                'match'          => false,
                'similarity'     => 0.0,
                'status'         => 'not_enrolled',
                'threshold_used' => 0.55,
                'message'        => 'Siswa belum enrollment wajah',
            ];
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->post("{$this->baseUrl}/verify", [
                    'embedding_db' => $embeddingDb,
                    'image'        => $imageBase64,
                ]);

            if ($response->failed()) {
                Log::warning('[FaceService] Verify HTTP error: ' . $response->status());
                return $this->serviceUnavailableResponse();
            }

            return $response->json();

        } catch (\Throwable $e) {
            Log::warning('[FaceService] Verify exception: ' . $e->getMessage());
            return $this->serviceUnavailableResponse();
        }
    }

    /**
     * Batch enrollment — dipanggil oleh Artisan command face:seed-embeddings.
     */
    public function seed(array $students): ?array
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(300) // 5 menit — batch bisa besar
                ->post("{$this->baseUrl}/seed", [
                    'students' => $students,
                ]);

            if ($response->failed()) {
                Log::error('[FaceService] Seed HTTP error: ' . $response->status());
                return null;
            }

            return $response->json();

        } catch (\Throwable $e) {
            Log::error('[FaceService] Seed exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Cek apakah FastAPI service aktif dan model sudah loaded.
     */
    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/health");
            return $response->successful() && $response->json('model_loaded') === true;
        } catch (\Throwable) {
            return false;
        }
    }

    // ──────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────

    private function headers(): array
    {
        return ['X-Internal-Key' => $this->apiKey];
    }

    private function serviceUnavailableResponse(): array
    {
        return [
            'match'          => false,
            'similarity'     => 0.0,
            'status'         => 'service_unavailable',
            'threshold_used' => 0.55,
            'message'        => 'Face service tidak tersedia',
        ];
    }
}
