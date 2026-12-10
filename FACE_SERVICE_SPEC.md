# 📐 Spesifikasi Teknis — Face Recognition Service (FastAPI)
> **Service:** `face-service` — Python FastAPI
> **Base URL:** `http://127.0.0.1:8001` (hanya diakses dari localhost)
> **Auth:** Header `X-Internal-Key: <FACE_SERVICE_API_KEY>`

---

## Arsitektur Internal Service

```
face-service/
├── main.py               ← entry point FastAPI + middleware auth
├── routers/
│   ├── enroll.py         ← endpoint /enroll
│   └── verify.py         ← endpoint /verify
├── services/
│   ├── face_detector.py  ← InsightFace wrapper (detect + extract embedding)
│   └── matcher.py        ← scikit-learn cosine similarity
├── models/
│   └── schemas.py        ← Pydantic request/response models
├── .env                  ← config (API key, threshold, model name)
├── requirements.txt      ← dependency pinned
└── logs/
    ├── access.log
    └── error.log
```

---

## Autentikasi

Semua endpoint wajib menyertakan header:

```
X-Internal-Key: <nilai FACE_SERVICE_API_KEY di .env>
```

Jika header tidak ada atau salah → response `401 Unauthorized`:

```json
{
  "error": "Unauthorized",
  "message": "Missing or invalid API key"
}
```

---

## Endpoints

---

### `GET /health`

Cek apakah service berjalan dan model sudah ter-load.

**Auth:** Tidak diperlukan (publik di localhost)

**Response `200 OK`:**
```json
{
  "status": "ok",
  "model_loaded": true,
  "model_name": "buffalo_l",
  "version": "1.0.0"
}
```

**Response saat model belum siap:**
```json
{
  "status": "loading",
  "model_loaded": false,
  "model_name": "buffalo_l",
  "version": "1.0.0"
}
```

---

### `POST /enroll`

Mendaftarkan wajah siswa dari 1–5 foto. Mengembalikan embedding rata-rata yang siap disimpan ke database.

**Auth:** Wajib

**Request Body (JSON):**
```json
{
  "images": [
    "data:image/jpeg;base64,/9j/4AAQ...",
    "data:image/jpeg;base64,/9j/4AAQ...",
    "data:image/jpeg;base64,/9j/4AAQ..."
  ]
}
```

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `images` | `array<string>` | ✅ | 1–5 foto base64 (JPEG/PNG, maks 2MB per foto) |

**Response `200 OK` — Enrollment berhasil:**
```json
{
  "success": true,
  "embedding": [0.021, -0.134, 0.087, ...],
  "embedding_size": 512,
  "quality_score": 0.91,
  "faces_detected": 3,
  "faces_used": 3,
  "message": "Enrollment berhasil dari 3 foto"
}
```

| Field | Keterangan |
|---|---|
| `embedding` | Array 512 float — rata-rata dari semua foto valid |
| `quality_score` | 0.0–1.0, skor kualitas rata-rata deteksi wajah |
| `faces_detected` | Jumlah foto yang berhasil terdeteksi wajah |
| `faces_used` | Jumlah foto yang dipakai untuk hitung rata-rata |

**Response `200 OK` — Tidak ada wajah terdeteksi:**
```json
{
  "success": false,
  "embedding": null,
  "quality_score": 0.0,
  "faces_detected": 0,
  "faces_used": 0,
  "message": "Tidak ada wajah terdeteksi di semua foto"
}
```

**Response `422 Unprocessable Entity` — Input tidak valid:**
```json
{
  "error": "Validation error",
  "message": "Minimal 1 foto diperlukan. Maksimal 5 foto."
}
```

---

### `POST /verify`

Memverifikasi apakah wajah di foto live cocok dengan embedding yang tersimpan di database.

**Auth:** Wajib

**Request Body (JSON):**
```json
{
  "embedding_db": [0.021, -0.134, 0.087, ...],
  "image": "data:image/jpeg;base64,/9j/4AAQ..."
}
```

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `embedding_db` | `array<float>` | ✅ | 512 float dari kolom `face_embedding` di database |
| `image` | `string` | ✅ | Foto live base64 (JPEG/PNG, maks 2MB) |

**Response `200 OK` — Wajah cocok:**
```json
{
  "match": true,
  "similarity": 0.87,
  "status": "match",
  "threshold_used": 0.55,
  "message": "Wajah cocok"
}
```

**Response `200 OK` — Wajah tidak cocok:**
```json
{
  "match": false,
  "similarity": 0.31,
  "status": "mismatch",
  "threshold_used": 0.55,
  "message": "Wajah tidak cocok"
}
```

**Response `200 OK` — Wajah tidak terdeteksi di foto live:**
```json
{
  "match": false,
  "similarity": 0.0,
  "status": "no_face",
  "threshold_used": 0.55,
  "message": "Wajah tidak terdeteksi di foto"
}
```

**Response `200 OK` — Tidak ada embedding di database (siswa belum enrollment):**
```json
{
  "match": false,
  "similarity": 0.0,
  "status": "not_enrolled",
  "threshold_used": 0.55,
  "message": "Siswa belum enrollment wajah"
}
```

| Status | Arti | Tindakan di Laravel |
|---|---|---|
| `match` | Wajah cocok | Absen berhasil normal |
| `mismatch` | Wajah tidak cocok | Absen tetap berhasil (QR valid), catat warning di log |
| `no_face` | Kamera tidak dapat wajah | Absen tetap berhasil, catat di log |
| `not_enrolled` | Belum punya embedding | Absen tetap berhasil, skip verifikasi |

---

### `POST /seed`

Batch enrollment dari banyak siswa sekaligus. Digunakan oleh Artisan command `face:seed-embeddings`.

**Auth:** Wajib

**Request Body (JSON):**
```json
{
  "students": [
    {
      "student_id": 1,
      "image": "data:image/jpeg;base64,/9j/4AAQ..."
    },
    {
      "student_id": 2,
      "image": "data:image/jpeg;base64,/9j/4AAQ..."
    }
  ]
}
```

**Response `200 OK`:**
```json
{
  "success": true,
  "total": 50,
  "enrolled": 44,
  "failed": 6,
  "results": [
    {
      "student_id": 1,
      "success": true,
      "quality_score": 0.88,
      "message": "OK"
    },
    {
      "student_id": 2,
      "success": false,
      "quality_score": 0.0,
      "message": "Tidak ada wajah terdeteksi"
    }
  ]
}
```

> Endpoint ini memproses satu per satu secara sinkron. Untuk 200 siswa dengan CPU biasa estimasi ~1–2 menit total. Panggil dari Artisan command dengan timeout panjang.

---

## Threshold Similarity

Nilai default: **0.55** (bisa diubah via `.env` di face-service)

| Rentang Similarity | Interpretasi |
|---|---|
| `0.80 – 1.00` | Sangat yakin cocok |
| `0.65 – 0.79` | Cocok (normal) |
| `0.55 – 0.64` | Batas bawah — perlu observasi |
| `0.40 – 0.54` | Tidak cocok |
| `0.00 – 0.39` | Sangat tidak cocok / orang berbeda |

Tuning threshold dilakukan di Fase 4 berdasarkan hasil testing nyata dengan siswa.

---

## Error Codes

| HTTP Code | Kondisi |
|---|---|
| `200` | Semua request berhasil (termasuk `success: false`) |
| `401` | API key salah atau tidak ada |
| `422` | Input tidak valid (format base64 salah, array kosong, dll) |
| `500` | Error internal FastAPI (model crash, OOM, dll) |
| `503` | Model InsightFace belum selesai loading saat startup |

---

## Contoh Pemanggilan dari Laravel

```php
// app/Services/FaceRecognitionService.php

use Illuminate\Support\Facades\Http;

class FaceRecognitionService
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('services.face.url', 'http://127.0.0.1:8001');
        $this->apiKey  = config('services.face.key');
    }

    private function headers(): array
    {
        return ['X-Internal-Key' => $this->apiKey];
    }

    /**
     * Enroll wajah siswa dari array foto base64.
     */
    public function enroll(array $images): array
    {
        $response = Http::withHeaders($this->headers())
            ->timeout(30)
            ->post("{$this->baseUrl}/enroll", ['images' => $images]);

        return $response->json();
    }

    /**
     * Verifikasi wajah live vs embedding dari DB.
     */
    public function verify(array $embeddingDb, string $imageBase64): array
    {
        // Jika tidak ada embedding (belum enrollment), skip verifikasi
        if (empty($embeddingDb)) {
            return [
                'match'      => false,
                'similarity' => 0.0,
                'status'     => 'not_enrolled',
                'message'    => 'Siswa belum enrollment wajah',
            ];
        }

        $response = Http::withHeaders($this->headers())
            ->timeout(10)
            ->post("{$this->baseUrl}/verify", [
                'embedding_db' => $embeddingDb,
                'image'        => $imageBase64,
            ]);

        return $response->json();
    }

    /**
     * Cek apakah service aktif dan model loaded.
     */
    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/health");
            return $response->json('model_loaded') === true;
        } catch (\Throwable) {
            return false;
        }
    }
}
```

Tambahkan ke `config/services.php`:
```php
'face' => [
    'url' => env('FACE_SERVICE_URL', 'http://127.0.0.1:8001'),
    'key' => env('FACE_SERVICE_API_KEY'),
],
```

---

## Catatan Performa

- **Jangan** panggil `/verify` secara sinkron di dalam request HTTP yang sama dengan absen jika response time FastAPI > 500ms. Pertimbangkan dispatch job ke queue dan return response absen dulu, lalu update log verifikasi belakang.
- Model InsightFace di-load **satu kali** saat FastAPI startup, bukan per request. Startup pertama ~10–15 detik (download + load model). Request berikutnya langsung cepat.
- Setiap Supervisor worker punya instance model sendiri di RAM. Dengan `--workers 2` = ~2GB RAM terpakai untuk model saja.
