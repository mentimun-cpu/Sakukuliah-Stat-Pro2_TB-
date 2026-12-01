# LINK laporan dan Video
: https://drive.google.com/drive/folders/1QXikE_AvY4dMXcTJXuXqzekWSv-Gm_k7?usp=drive_link
# SakuKuliah Asisten Cerdas Analisis Argumen & Perencana Minggu Kuliah

**SakuKuliah** adalah aplikasi web berbasis **Laravel** dan **SQLite** yang dirancang untuk membantu mahasiswa mengatasi dua permasalahan akademik utama:

1. **Periksa Tugas (Analisis Celah Argumen Draf)** — Mengekstrak struktur argumen (`klaim_utama`, `alur_premis`, `bukti_disebutkan`, `kesimpulan`) lalu mendiagnosis celah logika, menyusun simulasi pertanyaan bimbingan, dan memberikan saran perbaikan konkret sebelum sesi bimbingan.
2. **Jadwal Kuliah & Dashboard (Perencana Minggu Anti-Tabrakan)** — Menghitung bentrok jadwal, sisa jam luang, dan status beban mingguan (`TERJANGKAU` / `OVERLOAD`) secara deterministik di sisi *host*, sekaligus menyusun rekomendasi blok belajar dan menyinkronkan tenggat tugas ke kalender interaktif.

> **Catatan Etika & Privasi (*Human-in-the-Loop*):** Seluruh data pengujian menggunakan data sintetis/anonim tanpa memuat data pribadi sensitif (PII). Keluaran analisis AI bersifat saran pendamping; keputusan akademik dan verifikasi jadwal akhir tetap berada pada mahasiswa dan dosen pembimbing.

---

## Fitur Utama & Arsitektur Teknis

* **Dual AI Backend (Lokal Ollama & Cloud Fallback):** Mendukung inferensi model lokal **Ollama** (`llama3.2:3b` dengan fallback `llama3.2:1b`) secara luring/tanpa kuota API cloud, serta kompatibel dengan endpoint API eksternal.
* **Kalkulasi Deterministik (`ScheduleCalculatorService`):** Deteksi tumpang tindih jam, perhitungan kapasitas waktu luang, dan penentuan status beban dihitung langsung di PHP agar akurat tanpa mengandalkan aritmetika LLM.
* **Guardrail & Keamanan Berlapis:**
  * Validasi input ketat (panjang minimum draf, format waktu `HH:MM`, tanggal valid).
  * Pembatas eksplisit (`<DRAF_MAHASISWA>`, `<HASIL_KALKULASI_SISTEM>`) untuk mencegah *prompt injection*.
  * Validasi skema JSON dengan *auto-retry* bila format keluaran tidak sesuai.
* **Caching & Evaluasi (`EvaluationLog`):** *Caching* 12 jam untuk menekan latensi (hingga `0–26 ms` pada *cache hit*) dan biaya menjadi `Rp 0,00`, lengkap dengan pencatatan log metrik per tahap dan perintah evaluasi batch (`php artisan eval:run-30`).

---

## Prasyarat Sistem

Pastikan perangkat Anda sudah terpasang komponen berikut sebelum memulai instalasi:

1. **PHP 8.2+** (dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `json`).
2. **Composer** (versi 2.x).
3. **Node.js & NPM** (opsional, jika ingin melakukan kompilasi aset frontend secara lokal).
4. **Ollama** (untuk menjalankan model AI lokal secara gratis tanpa kuota internet/API).

---

## Panduan Instalasi dari Nol (Lokal)

Ikuti langkah-langkah berikut secara berurutan melalui terminal (PowerShell / Command Prompt / Bash):

### 1. Clone Repositori & Masuk ke Direktori Proyek
```bash
git clone <url-repositori-github-anda>
cd Sakukuliah
```

### 2. Instal Dependensi PHP
```bash
composer install
```

### 3. Siapkan Konfigurasi Environment (`.env`)
Salin file `.env.example` menjadi `.env` lalu buat *application key*:

* **Windows (PowerShell):**
  ```powershell
  Copy-Item .env.example .env
  php artisan key:generate
  ```
* **macOS / Linux / Git Bash:**
  ```bash
  cp .env.example .env
  php artisan key:generate
  ```

Buka file **`.env`**, pastikan konfigurasi database menggunakan `sqlite` dan atur konfigurasi **Ollama** sebagai berikut:
```env
APP_NAME="SakuKuliah"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
# Pastikan DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD diberi tanda komentar (#)

AI_PROVIDER=ollama
OLLAMA_URL=http://127.0.0.1:11434
OLLAMA_MODEL=llama3.2:3b
OLLAMA_FALLBACK_MODEL=llama3.2:1b
OLLAMA_TIMEOUT=90
```

### 4. Buat Database SQLite & Jalankan Migrasi
* **Windows (PowerShell):**
  ```powershell
  New-Item database/database.sqlite -ItemType File -Force
  php artisan migrate
  ```
* **macOS / Linux / Git Bash:**
  ```bash
  touch database/database.sqlite
  php artisan migrate
  ```

### 5. Instal & Siapkan Model AI Lokal (Ollama)
1. Unduh dan pasang **Ollama** dari [ollama.com](https://ollama.com).
2. Buka terminal baru dan unduh model utama (dan model cadangan jika diperlukan):
   ```bash
   ollama pull llama3.2:3b
   ollama pull llama3.2:1b
   ```
3. Pastikan model sudah terpasang dan layanan Ollama aktif di latar belakang (`http://127.0.0.1:11434`):
   ```bash
   ollama list
   ```

### 6. Bersihkan Cache & Jalankan Server Aplikasi
```bash
php artisan optimize:clear
php artisan serve
```

### 7. Akses Aplikasi di Browser
Buka browser dan kunjungi:
* **Dashboard Utama:** `http://127.0.0.1:8000`
* **Periksa Tugas (Bedah Draf):** `http://127.0.0.1:8000/arguments`
* **Perencana Jadwal Kuliah:** `http://127.0.0.1:8000/schedule`
* **Biaya & Evaluasi Log:** `http://127.0.0.1:8000/costs`

---

## Menjalankan Pengujian Otomatis & Evaluasi Batch

### 1. Pengujian Unit & Regresi (`php artisan test`)
Memverifikasi deteksi bentrok jadwal, status beban, penolakan format jam tidak valid, ketersediaan dataset evaluasi, dan pembatas *anti-injection*:
```bash
php artisan test
```

### 2. Pengujian Batch 30 Kasus (`eval:run-30`)
Menjalankan 30 skenario uji sintetis (`storage/app/eval/test_cases_30.json`) dan menyimpan ringkasan metrik ke `eval/results/batch_30_summary.json`:
```bash
php artisan eval:run-30
```
*(Jalankan perintah di atas untuk kedua kalinya guna menguji performa **Cache Hit** dengan latensi mendekati `0 ms` dan biaya `Rp 0,00`).*

---

## Struktur Direktori Penting

```text
Sakukuliah/
├── app/
│   ├── Console/Commands/RunEvalBatch30.php   # Command evaluasi batch 30 kasus
│   ├── Http/Controllers/                     # Controller aplikasi
│   ├── Models/                               # AcademicSession & EvaluationLog
│   └── Services/
│       ├── SakuKuliahService.php             # Orkestrasi AI (Ollama/API, Guardrail, Cache)
│       └── ScheduleCalculatorService.php     # Kalkulasi deterministik bentrok & jam luang
├── config/services.php                       # Konfigurasi provider AI & timeout
├── resources/
│   ├── prompts/v1/                           # Template prompt berversi (extract, critique, schedule)
│   └── views/saku-kuliah/                    # Antarmuka Blade & Alpine.js
├── storage/app/eval/test_cases_30.json       # Dataset uji sintetis 30 kasus
├── tests/Feature/SakuKuliahRegressionTest.php# Pengujian otomatis & regresi
└── README.md
```

---

## Troubleshooting Singkat

* **Koneksi ke Ollama gagal / Connection Refused:** Pastikan aplikasi Ollama sedang berjalan di *system tray* atau jalankan `ollama serve` di terminal terpisah.
* **Proses AI terlalu lama atau *timeout* di CPU lokal:** Naikkan nilai `OLLAMA_TIMEOUT=120` pada file `.env`, lalu jalankan `php artisan optimize:clear`.
* **Perubahan konfigurasi `.env` belum terbaca:** Selalu jalankan `php artisan optimize:clear` setiap kali mengubah `.env` atau `config/services.php`.
