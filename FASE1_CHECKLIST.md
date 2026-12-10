# ✅ Checklist Progress — Face Recognition Fase 1
> **Fase:** 1 — Setup Infrastruktur
> **Branch:** `staging`
> **Target:** FastAPI service berjalan di Server Cadangan dan terhubung ke Laravel staging

---

## Status Keseluruhan

| Fase | Nama | Status |
|---|---|---|
| **Fase 1** | Setup Infrastruktur | ✅ Selesai — 10 Desember 2026 |
| Fase 2 | Database & Enrollment | 🔄 Berikutnya |
| Fase 3 | Integrasi Verifikasi ke Absensi | ⏳ Belum |
| Fase 4 | Liveness Check & Tuning | ⏳ Belum |
| Fase 5 | Merge & Rollout ke Server Utama | ⏳ Belum |

---

## Fase 1 — Setup Infrastruktur

### 1.1 Git & Branch

- [x] Branch `staging` dibuat dari `main`
- [x] Branch `staging` sudah push ke `origin/staging`
- [x] `face_detector_plan.md` direvisi dan di-commit ke `main`
- [x] Skeleton kode face-service (FastAPI) dibuat dan push ke `staging`
- [x] Skeleton kode Laravel (Service, Command, Controller, View, Migration) dibuat dan push ke `staging`
- [x] Server Cadangan sudah clone branch `staging`
      ```bash
      git clone -b staging https://github.com/muochgack2-glitch/absensi.git absensi_staging
      ```
- [x] Verifikasi branch di Server Cadangan: `git branch` → output `* staging`

### 1.2 Laravel Staging

- [x] `.env` staging sudah dibuat (salin dari `.env.example`)
- [x] `APP_ENV=staging` di `.env`
- [x] Database `absensi_staging` sudah dibuat di aaPanel
- [x] `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sudah diisi di `.env`
- [x] `WA_GATEWAY_URL` dikosongkan di `.env`
- [x] `FACE_SERVICE_URL=http://127.0.0.1:8001` sudah diisi di `.env`
- [x] `FACE_SERVICE_API_KEY` sudah diisi
- [x] `composer install --no-dev` berhasil (pakai PHP 8.2)
- [x] `php artisan key:generate` berhasil
- [x] `php artisan migrate --force` berhasil
- [x] `npm install && npm run build` berhasil
- [x] Permission storage sudah benar
- [x] Situs bisa diakses di browser ✅

### 1.3 Python & FastAPI

- [x] Python 3.12 sudah terinstall di Server Cadangan ✅
- [x] Folder `/www/wwwroot/face-service` sudah dibuat ✅
- [x] Virtual environment sudah dibuat ✅
- [x] Semua dependency sudah terinstall ✅
- [x] `requirements.txt` sudah ada ✅
- [x] File `.env` face-service sudah dibuat ✅
- [x] `FACE_SERVICE_API_KEY` di face-service `.env` sama dengan Laravel `.env` ✅

### 1.4 Kode FastAPI (`main.py` dan struktur folder)

- [x] File `main.py` sudah dibuat di `face-service/`
- [x] Struktur folder sesuai spesifikasi:
  ```
  face-service/
  ├── main.py
  ├── routers/
  │   ├── enroll.py
  │   └── verify.py
  ├── services/
  │   ├── face_detector.py
  │   └── matcher.py
  ├── models/
  │   └── schemas.py
  ├── .env.example
  └── requirements.txt
  ```
- [ ] Endpoint `GET /health` sudah berjalan (di server)
- [ ] Endpoint `POST /enroll` sudah berjalan (di server)
- [ ] Endpoint `POST /verify` sudah berjalan (di server)
- [ ] Endpoint `POST /seed` sudah berjalan (di server)
- [ ] Auth middleware (`X-Internal-Key`) sudah berjalan (di server)
- [ ] Model InsightFace `buffalo_l` berhasil di-load (cek log startup)

### 1.5 Supervisor aaPanel

- [x] Supervisor sudah terinstall di server
- [x] Program `face-service` sudah ditambahkan di Supervisor
- [x] Command menggunakan `--host 127.0.0.1` (BUKAN `0.0.0.0`)
- [x] `--workers 2` sudah diset
- [x] Supervisor status `face-service` = **RUNNING**
- [x] Log file tersedia di `/www/wwwroot/face-service/logs/`

### 1.6 Firewall & Keamanan

- [ ] Port `8001` **tidak** terbuka ke publik (cek firewall aaPanel)
- [ ] Test dari luar server: `curl http://IP_SERVER:8001/health` → **harus gagal / timeout**
- [x] Test dari dalam server: `curl http://127.0.0.1:8001/health` → **berhasil** ✅

### 1.7 Verifikasi Koneksi End-to-End

- [x] FastAPI `/health` response: `{"status":"ok","model_loaded":true,"model_name":"buffalo_l","version":"1.0.0"}` ✅
- [x] Response time `/health` < 500ms ✅
- [ ] Laravel bisa memanggil FastAPI `/health` via tinker

---

## Fase 2 — Database & Enrollment ⏳

> Dikerjakan setelah Fase 1 selesai 100%.

- [ ] Migration: tambah kolom `face_embedding` (JSON), `face_enrolled_at`, `face_quality`
- [ ] Artisan command `face:seed-embeddings` dibuat
- [ ] Seed dari foto profil berhasil dijalankan
- [ ] Catat siswa yang gagal enrollment (tidak ada foto / wajah tidak terdeteksi)
- [ ] Halaman enrollment manual dibuat (untuk re-enrollment siswa bermasalah)
- [ ] Endpoint Laravel `POST /api/face-enroll` dibuat dan terhubung ke FastAPI
- [ ] Test enrollment manual dari browser berhasil

---

## Fase 3 — Integrasi Verifikasi ke Absensi ⏳

> Dikerjakan setelah Fase 2 selesai 100%.

- [ ] Kolom `attendance_mode` ditambahkan ke `attendance_settings`
- [ ] Setting mode absen tersedia di halaman Settings UI: `qr_only` / `qr_face` / `face_only`
- [ ] `AttendanceService::processScan()` dimodifikasi untuk memanggil FastAPI `/verify` jika mode `qr_face`
- [ ] Jika verify status `mismatch` / `no_face`: absen tetap berhasil, warning dicatat di log
- [ ] Badge "⚠️ Wajah tidak cocok" muncul di popup scanner jika status bukan `match`
- [ ] Test scan QR + verifikasi wajah berhasil di Server Cadangan

---

## Fase 4 — Liveness Check & Tuning ⏳

> Dikerjakan setelah Fase 3 selesai 100%.

- [ ] Blink detection (MediaPipe FaceMesh) diimplementasikan di browser
- [ ] Threshold similarity di-tuning berdasarkan hasil testing nyata
- [ ] Model Silent-Face-Anti-Spoofing diinstall di FastAPI
- [ ] Liveness check diintegrasikan ke endpoint `/verify`
- [ ] Uji dengan kondisi cahaya berbeda (pagi, siang, backlight)
- [ ] Load testing: simulasi 20 scan bersamaan tanpa error

---

## Fase 5 — Merge & Rollout ke Server Utama ⏳

> Dikerjakan setelah Fase 4 selesai dan sign-off.

- [ ] Review lengkap kode di Server Cadangan
- [ ] Semua checklist Fase 1–4 selesai ✅
- [ ] Merge `staging` → `main` di lokal
- [ ] Push `main` ke `origin/main`
- [ ] Install Python + FastAPI di Server Utama
- [ ] `git pull origin main` di Server Utama
- [ ] `composer install --no-dev` di Server Utama
- [ ] `npm run build` di Server Utama
- [ ] `php artisan migrate --force` di Server Utama
- [ ] Mode `qr_face` diaktifkan dari Settings UI
- [ ] Pantau log selama 1 minggu sebelum pertimbangkan `face_only`

---

## Catatan & Kendala

> Catat di sini setiap kendala yang ditemui selama setup:

| Tanggal | Fase | Kendala | Solusi |
|---|---|---|---|
| | | | |

---

## Referensi Dokumen

| Dokumen | Isi |
|---|---|
| `face_detector_plan.md` | Arsitektur, stack, workflow, roadmap lengkap |
| `STAGING_SETUP.md` | Panduan step-by-step setup Server Cadangan |
| `FACE_SERVICE_SPEC.md` | Spesifikasi endpoint FastAPI (request/response) |
| `FASE1_CHECKLIST.md` | File ini — progress tracker |
