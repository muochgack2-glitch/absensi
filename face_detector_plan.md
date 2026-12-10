# 📋 Plan Pengembangan — Face Recognition Attendance
> **Proyek:** Sistem Absensi SMK PGRI Blora
> **Repo:** https://github.com/muochgack2-glitch/Absensi.git
> **Target:** Absensi wajah sebagai verifikasi tambahan atas QR (hybrid) + opsional face-only di masa depan
> **Infrastruktur:** 2 Server Terpisah (Server Utama Produksi & Server Cadangan Testing AI — sama-sama aaPanel)

---

## 🌿 Strategi Branch & Isolasi 2 Server

```
GitHub Repo (muochgack2-glitch/Absensi)
├── main     ──► git pull origin main     ──► 🟢 SERVER UTAMA (aaPanel Produksi — QR live)
│      │
│      └── (opsional: merge bugfix searah main → staging bila dibutuhkan)
│
└── staging  ──► git pull origin staging  ──► 🔵 SERVER CADANGAN (aaPanel Terpisah — Testing AI)
```

> ⚠️ **Branch `staging` belum ada di repo.** Harus dibuat sebelum memulai development AI apapun.

```bash
# Di komputer lokal — buat branch staging dari main
git checkout main
git pull origin main
git checkout -b staging
git push -u origin staging

# Di Server Cadangan (aaPanel terpisah) — clone branch staging
cd /www/wwwroot
git clone -b staging https://github.com/muochgack2-glitch/Absensi.git absensi_staging
```

| Aspek | Branch `main` (Server Utama) | Branch `staging` (Server Cadangan) |
|---|---|---|
| **Server** | aaPanel Utama (Produksi live) | aaPanel Cadangan (VPS/mesin terpisah) |
| **Folder App** | `/www/wwwroot/absensi` | `/www/wwwroot/absensi_staging` |
| **Database** | MySQL produksi | MySQL lokal `absensi_staging` (data dummy) |
| **WA Gateway** | Aktif (notifikasi ke ortu & guru) | **Nonaktif / nomor test** |
| **Boleh error?** | ❌ Tidak | ✅ Ya |
| **Pengguna** | Siswa + guru + petugas | Developer + admin (testing) |

### 🔄 Alur Kerja Paralel

1. Semua kode Face Recognition hanya di-commit ke `staging` — Server Utama tidak terpengaruh.
2. Bug fix di `main` → push → `git pull origin main` di Server Utama saja.
3. Sinkronisasi bug fix dari `main` ke `staging` jika diperlukan:
   ```bash
   git checkout staging
   git merge main
   git push origin staging
   ```
4. Jangan pernah merge `staging` → `main` sebelum Fase 5 lolos testing penuh.
5. Selalu edit dari lokal → commit → push → pull di server tujuan. Jangan edit langsung di server.

---

## 🏆 Stack Teknologi

```
Stack:
├── Laravel (PHP)         ← sudah ada — web, absensi, notifikasi WA
├── FastAPI (Python)      ← SERVICE BARU — face recognition engine
│   ├── InsightFace       ← model AI pengenalan wajah (akurasi 99%+)
│   └── scikit-learn      ← cosine similarity search (ganti FAISS)
└── MySQL                 ← simpan face embedding per siswa
```

### Kenapa scikit-learn, bukan FAISS?

FAISS dirancang untuk jutaan vector. Untuk 200–500 siswa, FAISS adalah overkill — setup lebih rumit, dependency lebih berat, tanpa keuntungan performa berarti.

| | scikit-learn cosine_similarity | FAISS IndexFlatIP |
|---|---|---|
| **Kecepatan (200 siswa)** | ~2ms | ~1ms |
| **Install** | `pip install scikit-learn` | Butuh build tools, sering conflict |
| **Debug** | Mudah, numpy biasa | Perlu API khusus |
| **Worth it di** | < 5.000 siswa | > 10.000 vector |

> Jika suatu saat siswa berkembang ke puluhan ribu (multi-cabang/yayasan), migrasi ke FAISS bisa dilakukan tanpa ubah API — cukup ganti implementasi di dalam FastAPI.

### Versi Dependency yang Direkomendasikan

```bash
# Pin versi untuk menghindari conflict InsightFace di Python 3.11+
pip install fastapi==0.111.0
pip install uvicorn==0.30.0
pip install insightface==0.7.3
pip install onnxruntime==1.18.0      # CPU — ganti onnxruntime-gpu jika ada Nvidia GPU
pip install scikit-learn==1.5.0
pip install numpy==1.26.4
pip install pillow==10.3.0
pip install python-multipart==0.0.9
```

> InsightFace `buffalo_l` (~500MB) didownload otomatis saat pertama kali dijalankan. Pastikan server punya koneksi internet saat setup awal.

---

## ⚡ Estimasi Kecepatan Realistis

Angka di bawah adalah untuk **CPU biasa tanpa GPU** (kondisi server sekolah umum):

```
Capture foto dari kamera browser    50ms  ████
Kirim foto ke Laravel (LAN/lokal)   80ms  ██████
Laravel → FastAPI (localhost)       10ms  █
InsightFace detect + extract        250ms ████████████████████
scikit-learn cosine search          2ms   ▌
Return + render popup               20ms  ██
                                   ─────
TOTAL (CPU biasa)                  412ms  ✅ acceptable (~0.4 detik)
```

> Jika pakai **GPU Nvidia** → InsightFace turun ke ~30ms → total **~190ms**.
> Angka 135ms di plan lama hanya realistis dengan GPU. Jangan jadikan benchmark untuk CPU.

Untuk absensi gerbang sekolah, 400ms masih sangat acceptable — siswa tidak akan merasa lambat.

---

## 🔐 Mode Operasi yang Direkomendasikan

```
Mode Absensi            [Pengaturan di halaman Settings]
─────────────────────────────────────────────────────────
○ QR Only          ← mode sekarang (tidak berubah)
● QR + Face        ← REKOMENDASI untuk produksi
○ Face Only        ← HANYA aktifkan setelah semua siswa enrollment
                      DAN liveness check sudah diimplementasikan
```

### Kenapa QR + Face sebagai default produksi?

| Risiko | QR Only | QR + Face | Face Only |
|---|---|---|---|
| Titip absen (pinjam kartu) | ✅ Bisa terjadi | ❌ Dicegah | ❌ Dicegah |
| Siswa pakai masker | ✅ Aman | ✅ Fallback ke QR | ⚠️ Gagal absen |
| Backlight/cahaya buruk | ✅ Aman | ✅ Fallback ke QR | ⚠️ Gagal absen |
| Siswa kembar | ✅ Aman | ✅ QR tetap valid | ⚠️ Bisa salah kenali |
| Belum semua enrollment | ✅ Aman | ✅ Skip verifikasi wajah | ⚠️ Gagal absen |

Pada mode **QR + Face**: QR dipakai untuk **identifikasi** (siapa siswa ini), wajah dipakai untuk **verifikasi** (apakah yang pegang kartu adalah orang yang benar). Jika wajah gagal terdeteksi, scan tetap berhasil dengan warning di log.

---

## 📸 Workflow 1 — Enrollment Wajah Siswa

### Strategi Enrollment Bertahap

Daripada memanggil 200+ siswa satu per satu ke depan komputer, gunakan pendekatan bertahap:

**Tahap A — Seed dari foto profil yang sudah ada (otomatis)**
```
Jalankan artisan command:
php artisan face:seed-embeddings

  → Ambil semua foto_profil dari attendance_students
  → Kirim ke FastAPI /enroll satu per satu
  → Simpan embedding ke face_embedding
  → Log siswa yang gagal (foto tidak ada / wajah tidak terdeteksi)
```
Kelebihan: tidak perlu koordinasi, bisa jalan malam hari.
Kekurangan: kualitas embedding tergantung kualitas foto profil.

**Tahap B — Re-enrollment manual untuk siswa bermasalah**
```
Admin buka halaman profil siswa → klik "Daftarkan Wajah"
  → Kamera aktif → siswa hadap kamera
  → Ambil 5 foto dari sudut sedikit berbeda
  → FastAPI rata-rata 5 embedding → 1 embedding final
  → Simpan/update face_embedding
```
Hanya untuk siswa yang gagal di Tahap A atau foto profilnya kurang jelas.

### Alur Teknis Enrollment

```
[Browser Admin]
      │ POST /api/face-enroll  { student_id, photos: ["base64"×5] }
      ▼
[Laravel FaceEnrollController]
      │ HTTP POST http://127.0.0.1:8001/enroll
      │           { images: ["base64"×5] }
      ▼
[FastAPI]
      ├─ InsightFace detect wajah di setiap foto
      ├─ Ekstrak embedding [512 float] per foto
      ├─ Rata-rata semua embedding → 1 embedding final
      └─ return { embedding: [...512 float...], quality_score: 0.92 }
      ▼
[Laravel]
      └─ Simpan ke attendance_students.face_embedding (JSON kolom MySQL)
```

---

## 🚪 Workflow 2 — Absensi Harian (Mode QR + Face)

```
Siswa tempelkan kartu QR ke scanner
        ↓
QR berhasil dibaca → dapat NIS siswa
        ↓
Kamera 2 capture wajah siswa
        ↓
POST /api/attendance/scan  { nis, photo_base64, action: "check_in" }
        ↓
AttendanceService::processScan()
        ↓
   [Mode QR+Face aktif?]
        │
       YA → kirim foto ke FastAPI /verify
        │       { embedding_db: [...], image: "base64" }
        │
        │   FastAPI: ekstrak embedding foto live
        │             cosine_similarity(live, db) → score
        │
        │   score > 0.55?
        │   ├── YA  → lanjut proses absen normal
        │   └── TIDAK → catat warning di log, tetap proses absen
        │               (QR sudah valid, wajah hanya verifikasi tambahan)
        │
       TIDAK → proses absen normal (QR Only)
        ↓
Tentukan status: hadir / terlambat
        ↓
Simpan record + foto sebagai bukti
        ↓
Kirim notifikasi WA ke orang tua
        ↓
Popup: "✅ Selamat datang, NAMA SISWA!"
       (+ badge "⚠️ Wajah tidak cocok" jika score rendah)
```

---

## 🔄 Data Flow Detail FastAPI

```
[FastAPI endpoints]

POST /enroll
  Input : { images: ["base64", ...] }
  Output: { embedding: [...512 float], quality_score: float, face_count: int }

POST /verify
  Input : { embedding_db: [...512 float], image: "base64" }
  Output: { match: bool, similarity: float, status: "match"|"mismatch"|"no_face" }

GET  /health
  Output: { status: "ok", model_loaded: bool, version: str }
```

---

## 🛡️ Liveness Check (Anti-Spoofing)

> ⚠️ **Ini wajib diimplementasikan sebelum Face Only mode diaktifkan ke produksi.**
> Tanpa liveness check, siswa bisa tunjukkan foto teman ke kamera.

### Implementasi Bertahap

**Fase awal (QR+Face mode) — Blink Detection di Browser**
```javascript
// Pakai MediaPipe FaceMesh di browser
// Hitung EAR (Eye Aspect Ratio) dari landmark mata
// Minta siswa kedip 1x sebelum foto diambil
// Jika tidak kedip dalam 3 detik → foto tidak dikirim
```
Ringan, jalan di browser tanpa beban server tambahan.

**Fase lanjut (sebelum Face Only) — Model Anti-Spoofing**
```bash
# Tambahkan ke FastAPI
pip install onnxruntime  # sudah ada
# Model: Silent-Face-Anti-Spoofing (open source, ~1MB)
# Jalankan setelah InsightFace detect wajah
# Return: { is_real: bool, confidence: float }
```
Deteksi apakah wajah di depan kamera adalah orang nyata atau foto/layar.

---

## 🔒 Keamanan FastAPI

> ⚠️ **Wajib:** FastAPI harus di-bind ke `127.0.0.1`, BUKAN `0.0.0.0`.

```bash
# BENAR — hanya bisa diakses dari localhost (Laravel di server yang sama)
uvicorn main:app --host 127.0.0.1 --port 8001 --workers 2

# SALAH — terbuka ke publik, siapapun bisa akses /recognize langsung
uvicorn main:app --host 0.0.0.0 --port 8001  ← JANGAN
```

Tambahkan juga validasi API key sederhana di FastAPI:
```python
# FastAPI middleware
INTERNAL_API_KEY = os.getenv("FACE_SERVICE_API_KEY")

@app.middleware("http")
async def validate_api_key(request: Request, call_next):
    if request.headers.get("X-Internal-Key") != INTERNAL_API_KEY:
        return JSONResponse({"error": "Unauthorized"}, status_code=401)
    return await call_next(request)
```
Laravel kirim header `X-Internal-Key` setiap request ke FastAPI.

---

## 🗃️ Perubahan Database

```sql
-- Migration baru (staging saja dulu)
-- Gunakan kolom JSON (bukan LONGTEXT) agar MySQL bisa validasi format
ALTER TABLE attendance_students
ADD COLUMN face_embedding    JSON NULL     COMMENT 'Array 512 float InsightFace embedding',
ADD COLUMN face_enrolled_at  TIMESTAMP NULL COMMENT 'Waktu enrollment wajah terakhir',
ADD COLUMN face_quality      FLOAT NULL    COMMENT 'Quality score saat enrollment (0.0-1.0)';
```

> Kolom `JSON` di MySQL 5.7+ melakukan validasi format otomatis dan lebih efisien di-parse dibanding `LONGTEXT`.

---

## 🏗️ Arsitektur di aaPanel (Server Cadangan)

```
Server Cadangan — aaPanel (terpisah dari Server Utama)
│
├── Port 80/443   Nginx + PHP-FPM → Laravel        ← branch staging
│                 /www/wwwroot/absensi_staging
│
├── Port 8001     FastAPI (Python)                  ← BIND ke 127.0.0.1 SAJA
│                 /www/wwwroot/face-service
│                 (dimanage Supervisor di aaPanel)
│
├── MySQL Lokal   absensi_staging                   ← DB testing + face_embedding
│
├── .env Staging  WA_GATEWAY disabled / nomor test  ← wajib terpisah
│                 FACE_SERVICE_URL=http://127.0.0.1:8001
│                 FACE_SERVICE_API_KEY=xxx-secret-key
│
└── Storage       /www/wwwroot/absensi_staging/storage/
                  ├── qr_codes/
                  ├── attendance/photos/
                  └── face_enrollment/     ← foto referensi wajah (opsional)
```

### Setup FastAPI di aaPanel (Supervisor)

```ini
[program:face-service]
command   = /usr/bin/python3 -m uvicorn main:app --host 127.0.0.1 --port 8001 --workers 2
directory = /www/wwwroot/face-service
autostart = true
autorestart = true
stderr_logfile = /www/wwwroot/face-service/logs/error.log
stdout_logfile = /www/wwwroot/face-service/logs/access.log
```

> `--workers 2` cukup untuk server sekolah. Lebih dari 2 workers dengan InsightFace bisa habiskan RAM karena setiap worker load model sendiri (~1GB RAM per worker).

---

## 🔨 Komponen yang Perlu Dibangun

| Status | Komponen | Keterangan |
|---|---|---|
| ✅ | Kamera 2 (foto wajah) | Sudah ada |
| ✅ | Dual webcam setup + settings | Sudah ada |
| ✅ | Laravel API + notifikasi WA | Sudah ada |
| ✅ | Popup absen + settings page | Sudah ada |
| ✅ | Foto profil siswa di DB | Dipakai untuk seed enrollment |
| 🔨 | Branch `staging` | Belum dibuat |
| 🔨 | FastAPI service Python | `/enroll`, `/verify`, `/health` |
| 🔨 | InsightFace + scikit-learn setup | Ganti FAISS dengan scikit-learn |
| 🔨 | Artisan command `face:seed-embeddings` | Seed dari foto profil existing |
| 🔨 | Halaman enrollment manual (re-enrollment) | Untuk siswa foto profilnya kurang jelas |
| 🔨 | Migration kolom `face_embedding` (JSON) | Bukan LONGTEXT |
| 🔨 | Laravel endpoint `/api/face-enroll` | Forward ke FastAPI /enroll |
| 🔨 | Integrasi verify di `AttendanceService` | Panggil FastAPI /verify saat scan |
| 🔨 | Setting mode absen di UI | QR Only / QR+Face / Face Only |
| 🔨 | Blink detection di browser (JS) | Anti-spoofing ringan fase awal |
| 🔨 | Model Silent-Face-Anti-Spoofing | Wajib sebelum Face Only ke produksi |
| 🔨 | API key validation di FastAPI | Header `X-Internal-Key` |
| 🔨 | Supervisor config FastAPI | Bind 127.0.0.1, 2 workers |

---

## 📅 Roadmap Per Fase

### Fase 1 — Setup Infrastruktur (Server Cadangan)
- [ ] Buat branch `staging` dari `main` → push ke GitHub
- [ ] Clone branch `staging` ke Server Cadangan, setup `.env` terpisah
- [ ] Pastikan WA Gateway nonaktif / pakai nomor test di `.env` staging
- [ ] Install Python + dependency (pin versi seperti di atas)
- [ ] Buat FastAPI service dasar dengan 3 endpoint: `/enroll`, `/verify`, `/health`
- [ ] Setup Supervisor aaPanel (bind `127.0.0.1`, 2 workers)
- [ ] Test `/health` endpoint dari Laravel staging

### Fase 2 — Database & Enrollment
- [ ] Migration: tambah `face_embedding` (JSON), `face_enrolled_at`, `face_quality`
- [ ] Artisan command `face:seed-embeddings` — seed dari foto profil existing
- [ ] Jalankan seed, catat siswa yang gagal (tidak ada foto / wajah tidak terdeteksi)
- [ ] Halaman enrollment manual untuk re-enrollment siswa bermasalah
- [ ] Laravel endpoint `/api/face-enroll`

### Fase 3 — Integrasi Verifikasi ke Alur Absensi
- [ ] Tambah setting `attendance_mode`: `qr_only` / `qr_face` / `face_only`
- [ ] Modifikasi `AttendanceService::processScan()` — panggil FastAPI `/verify` jika mode `qr_face`
- [ ] Jika verify gagal: catat warning di log, absen tetap berhasil (QR sudah valid)
- [ ] Tampilkan badge "⚠️ Wajah tidak cocok" di popup scanner jika score rendah
- [ ] Test dengan data siswa dummy di Server Cadangan

### Fase 4 — Liveness Check & Tuning
- [ ] Implementasi blink detection di browser (MediaPipe FaceMesh)
- [ ] Tuning threshold similarity berdasarkan hasil testing nyata
- [ ] Implementasi Silent-Face-Anti-Spoofing di FastAPI (wajib sebelum Face Only)
- [ ] Uji akurasi dengan siswa/kondisi cahaya berbeda di Server Cadangan
- [ ] Load testing: simulasi 50 scan bersamaan

### Fase 5 — Merge & Rollout ke Server Utama
- [ ] Review lengkap + sign-off di Server Cadangan
- [ ] Merge `staging` → `main` → push ke `origin/main`
- [ ] Install Python + FastAPI di Server Utama (atau hubungkan via private network)
- [ ] Di Server Utama: `git pull origin main`, `composer install --no-dev`, `npm run build`, `php artisan migrate --force`
- [ ] Aktifkan mode `qr_face` dari Settings UI — pantau 1 minggu sebelum pertimbangkan `face_only`

---

## 📌 Catatan Penting

> **Isolasi Total:**
> Server Utama tidak boleh menyentuh branch `staging`. Server Cadangan tidak boleh memakai `.env`, database, atau WA Gateway milik produksi.

> **Urutan Prioritas Mode:**
> Rilis ke produksi dalam urutan: `qr_only` (sekarang) → `qr_face` (Fase 5) → `face_only` (opsional, hanya setelah liveness check siap dan 100% siswa enrollment).

> **RAM FastAPI:**
> InsightFace `buffalo_l` butuh ~1GB RAM per worker. Dengan `--workers 2` berarti butuh ~2GB RAM tersedia. Cek spek RAM server cadangan sebelum setup.

> **Mulai Enrollment Bertahap:**
> Seed dari foto profil dulu (otomatis) → lihat hasilnya → re-enrollment manual hanya untuk yang gagal. Jangan langsung panggil semua siswa ke lab komputer.
