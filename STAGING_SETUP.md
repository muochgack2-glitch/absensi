# 🖥️ Panduan Setup Server Cadangan — Branch `staging`
> **Tujuan:** Menyiapkan Server Cadangan sebagai lingkungan testing AI face recognition, terpisah total dari Server Utama produksi.

---

## Prasyarat Server Cadangan

| Kebutuhan | Minimum | Rekomendasi |
|---|---|---|
| **RAM** | 4GB | 8GB (InsightFace ~1GB per worker × 2) |
| **CPU** | 4 core | 8 core |
| **Storage** | 20GB | 40GB (model InsightFace ~500MB + foto) |
| **OS** | Ubuntu 20.04+ | Ubuntu 22.04 LTS |
| **Panel** | aaPanel | aaPanel |
| **Python** | 3.10 | 3.10 (hindari 3.12 — conflict InsightFace) |
| **PHP** | 8.2 | 8.2 |
| **MySQL** | 8.0 | 8.0 |
| **Node.js** | 18 | 20 |

---

## Bagian 1 — Clone Project Laravel (Branch `staging`)

```bash
# Masuk ke folder web root aaPanel
cd /www/wwwroot

# Clone branch staging (bukan main!)
git clone -b staging https://github.com/muochgack2-glitch/absensi.git absensi_staging

# Masuk ke folder
cd absensi_staging

# Verifikasi branch
git branch
# Output: * staging
```

---

## Bagian 2 — Setup Laravel

```bash
cd /www/wwwroot/absensi_staging

# Install PHP dependencies
composer install --no-dev

# Salin file env
cp .env.example .env

# Generate app key
php artisan key:generate
```

### Edit `.env` Staging

Buka file `.env` dan sesuaikan bagian berikut:

```env
APP_NAME="Absensi Staging"
APP_ENV=staging
APP_DEBUG=true
APP_URL=http://absensi-staging.namadomain.com

# Database staging (TERPISAH dari produksi)
DB_DATABASE=absensi_staging
DB_USERNAME=absensi_staging_user
DB_PASSWORD=password_staging_aman

# WhatsApp Gateway — NONAKTIFKAN di staging
# Ganti dengan nomor test atau kosongkan
WA_GATEWAY_URL=
WA_GATEWAY_TOKEN=
WA_GATEWAY_2_URL=
WA_GATEWAY_2_TOKEN=

# Face Recognition Service
FACE_SERVICE_URL=http://127.0.0.1:8001
FACE_SERVICE_API_KEY=ganti-dengan-key-rahasia-acak

# Mode absensi: qr_only | qr_face | face_only
ATTENDANCE_MODE=qr_only
```

> ⚠️ **Pastikan WA Gateway nonaktif.** Jika tidak, notifikasi WA akan terkirim ke orang tua siswa saat testing.

```bash
# Jalankan migration
php artisan migrate --force

# Jalankan seeder dasar (opsional, jika ada seeder dummy)
php artisan db:seed --class=DummySeeder

# Build frontend assets
npm install
npm run build

# Set permission storage
chmod -R 775 storage bootstrap/cache
chown -R www:www storage bootstrap/cache
```

---

## Bagian 3 — Setup Database Staging di aaPanel

1. Buka **aaPanel → Database → Add Database**
2. Isi:
   - Database name: `absensi_staging`
   - Username: `absensi_staging_user`
   - Password: (buat password baru, jangan pakai password produksi)
3. Klik **Submit**

Jika ingin pakai data dummy dari produksi (tanpa data sensitif):
```bash
# Di Server Utama — export tanpa data WA logs
mysqldump absensi_produksi \
  --ignore-table=absensi_produksi.whatsapp_logs \
  --ignore-table=absensi_produksi.attendance_logs \
  > dump_staging.sql

# Transfer ke Server Cadangan lalu import
mysql absensi_staging < dump_staging.sql
```

---

## Bagian 4 — Setup Situs di aaPanel

1. Buka **aaPanel → Website → Add Site**
2. Isi:
   - Domain: `absensi-staging.namadomain.com` (atau pakai IP langsung)
   - Root path: `/www/wwwroot/absensi_staging/public`
   - PHP version: 8.2
3. Klik **Submit**
4. Set document root ke `/www/wwwroot/absensi_staging/public`
5. Aktifkan rewrite rule untuk Laravel (pilih template **Laravel** di aaPanel)

---

## Bagian 5 — Install Python & Dependency FastAPI

```bash
# Cek versi Python (harus 3.10)
python3 --version

# Jika belum ada Python 3.10, install via deadsnakes (Ubuntu)
sudo add-apt-repository ppa:deadsnakes/ppa
sudo apt update
sudo apt install python3.10 python3.10-venv python3.10-dev -y

# Buat folder service
mkdir -p /www/wwwroot/face-service
mkdir -p /www/wwwroot/face-service/logs
cd /www/wwwroot/face-service

# Buat virtual environment
python3.10 -m venv venv
source venv/bin/activate

# Install dependency (pin versi untuk stabilitas)
pip install fastapi==0.111.0
pip install uvicorn==0.30.0
pip install insightface==0.7.3
pip install onnxruntime==1.18.0
pip install scikit-learn==1.5.0
pip install numpy==1.26.4
pip install pillow==10.3.0
pip install python-multipart==0.0.9
pip install python-dotenv==1.0.1

# Simpan daftar dependency
pip freeze > requirements.txt
```

> InsightFace akan mendownload model `buffalo_l` (~500MB) pertama kali dijalankan. Pastikan server punya koneksi internet.

---

## Bagian 6 — Buat File `.env` untuk FastAPI

```bash
cd /www/wwwroot/face-service
nano .env
```

Isi:
```env
FACE_SERVICE_API_KEY=ganti-dengan-key-rahasia-acak
INSIGHTFACE_MODEL=buffalo_l
SIMILARITY_THRESHOLD=0.55
MAX_WORKERS=2
PORT=8001
```

> Gunakan API key yang **sama** dengan `FACE_SERVICE_API_KEY` di `.env` Laravel staging.

---

## Bagian 7 — Setup Supervisor di aaPanel

1. Buka **aaPanel → App Store → cari "Supervisor" → Install**
2. Setelah install, buka **Supervisor → Add**
3. Isi konfigurasi:

```ini
[program:face-service]
command=/www/wwwroot/face-service/venv/bin/uvicorn main:app --host 127.0.0.1 --port 8001 --workers 2
directory=/www/wwwroot/face-service
autostart=true
autorestart=true
user=www
stderr_logfile=/www/wwwroot/face-service/logs/error.log
stdout_logfile=/www/wwwroot/face-service/logs/access.log
stopasgroup=true
killasgroup=true
```

4. Klik **Save** lalu **Start**

### Verifikasi FastAPI berjalan

```bash
# Cek apakah port 8001 aktif (hanya di localhost)
curl http://127.0.0.1:8001/health

# Output yang diharapkan:
# {"status":"ok","model_loaded":true,"version":"1.0.0"}
```

---

## Bagian 8 — Verifikasi Koneksi Laravel → FastAPI

```bash
cd /www/wwwroot/absensi_staging

# Test koneksi dari Laravel ke FastAPI
php artisan tinker
# Lalu jalankan:
# Http::get('http://127.0.0.1:8001/health')->json()
```

---

## Bagian 9 — Firewall aaPanel

Pastikan port 8001 **tidak** terbuka ke publik:

1. Buka **aaPanel → Security → Firewall**
2. Pastikan port `8001` tidak ada di daftar rule yang terbuka
3. Hanya port `80`, `443`, `22` yang boleh terbuka ke luar

FastAPI hanya boleh diakses dari `127.0.0.1` (Laravel di server yang sama).

---

## Perintah Harian di Server Cadangan

```bash
# Update kode dari GitHub
cd /www/wwwroot/absensi_staging
git pull origin staging

# Restart FastAPI (setelah update kode face-service)
supervisorctl restart face-service

# Lihat log FastAPI
tail -f /www/wwwroot/face-service/logs/error.log

# Lihat log Laravel
tail -f /www/wwwroot/absensi_staging/storage/logs/laravel.log

# Jalankan migration baru
php artisan migrate --force
```

---

## Checklist Akhir Setup

- [ ] Laravel staging bisa diakses di browser
- [ ] Database `absensi_staging` terhubung (tidak ada error 500)
- [ ] WA Gateway nonaktif (tidak ada nilai di `.env`)
- [ ] FastAPI berjalan (`curl http://127.0.0.1:8001/health` → `{"status":"ok"}`)
- [ ] Port 8001 tidak terbuka ke publik (cek firewall aaPanel)
- [ ] Laravel bisa konek ke FastAPI (test via tinker)
