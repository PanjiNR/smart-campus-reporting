# Smart Campus Reporting

Aplikasi pelaporan kerusakan fasilitas kampus dengan **deteksi duplikat berbasis makna (Gemini AI)**, **katalog laporan publik** untuk pemeriksaan awal, **notifikasi saat laporan selesai**, serta **tiga peran** pengguna: Pelapor, Sarpras, dan Superadmin.

Dibangun dengan **Laravel 13 + Blade + Tailwind CSS 4 + Chart.js**, disiapkan untuk berjalan di **localhost memakai SQLite**, lalu dideploy ke **Vercel** dengan **Supabase PostgreSQL + Supabase Storage** dan **Gemini API**.

---

## Daftar Isi

1. [Fitur yang sudah jadi](#1-fitur-yang-sudah-jadi)
2. [Arsitektur singkat](#2-arsitektur-singkat)
3. [Aturan bisnis inti](#3-aturan-bisnis-inti)
4. [Persyaratan](#4-persyaratan)
5. [Menjalankan di localhost](#5-menjalankan-di-localhost)
6. [Akun demo](#6-akun-demo)
7. [Konfigurasi API key](#7-konfigurasi-api-key)
8. [Struktur folder dan penjelasan file](#8-struktur-folder-dan-penjelasan-file)
9. [Alur kerja tiap peran](#9-alur-kerja-tiap-peran)
10. [Cron dan notifikasi](#10-cron-dan-notifikasi)
11. [Checklist uji manual](#11-checklist-uji-manual)
12. [Push proyek ke GitHub](#12-push-proyek-ke-github)
13. [Deploy ke Supabase](#13-deploy-ke-supabase)
14. [Deploy ke Vercel](#14-deploy-ke-vercel)
15. [Menjalankan migrasi ke database produksi](#15-menjalankan-migrasi-ke-database-produksi)
16. [Troubleshooting](#16-troubleshooting)
17. [Catatan keamanan produksi](#17-catatan-keamanan-produksi)
18. [Lisensi](#18-lisensi)

---

## 1. Fitur yang sudah jadi

### Pelapor
- Login memakai **username** (bukan email).
- Melihat dashboard ringkasan: laporan aktif, selesai, digabung, dukungan.
- Membuat laporan dengan **foto bukti wajib**, detail lokasi, dan deskripsi.
- Mendapat **idempotency key** agar klik ganda tidak membuat laporan ganda.
- Melihat katalog **Laporan Publik** (tanpa identitas pelapor dan tanpa foto) untuk memeriksa laporan serupa sebelum mengirim.
- Melihat hasil pemeriksaan duplikat:
  - **Duplikat** → tidak membuat tiket baru, pelapor diberi notifikasi dan dapat meminta notifikasi saat laporan induk selesai.
  - **Unik** → tiket baru dibuat seperti biasa.
- Menjadi pendukung laporan lain yang sama.
- Menerima notifikasi in-app, termasuk saat laporan yang dipantau selesai.
- Memberi **rating 1–5 + ulasan** setelah laporan berstatus Selesai; laporan otomatis menjadi Closed.
- Melihat riwayat status lengkap.

### Petugas Sarpras
- Dashboard antrean: Pending, Diproses, Perlu Tinjauan, Belum Prioritas, Selesai bulan ini.
- Melihat dan memfilter semua laporan.
- Menetapkan prioritas (hanya saat Pending).
- Mengubah status sesuai state machine: Pending → Diproses → Selesai → Closed.
- **Antrean tinjauan duplikat** (cadangan bila cek AI gagal): membandingkan laporan baru dengan laporan induk, lalu memilih **Gabungkan** atau **Bukan Duplikat**.
- Melihat pendukung, jejak pemeriksaan AI, dan feedback pelapor.

### Superadmin
- Dashboard statistik dengan Chart.js: tren 6 bulan, distribusi status, per kategori, per lokasi, prioritas.
- Filter statistik berdasarkan tanggal, kategori, dan lokasi.
- Metrik: duplikat dicegah, dugaan duplikat, AI gagal, pendukung, akurasi tinjauan, rata-rata waktu penyelesaian, rata-rata rating.
- Kelola akun: tambah, edit, ganti kata sandi, aktif/nonaktif.
- Kelola master data: kategori, lokasi/gedung, fasilitas.
- **Audit Cek AI**: seluruh log pemeriksaan duplikat, termasuk error dan latensi.

### Sistem
- RBAC tiga peran dengan middleware `role`.
- Policy laporan: pemilik, pendukung, Sarpras, Superadmin.
- Fail-open: bila Gemini gagal atau API key kosong, laporan **tetap disimpan** dengan status `CEK_AI_GAGAL` dan dicek ulang oleh cron.
- Audit trail status (`report_status_logs`) dan pemeriksaan (`duplicate_checks`).
- Notifikasi in-app + antrean email dengan retry.
- Foto disimpan privat dan disajikan lewat route ber-otorisasi (bukan URL publik).
- Endpoint cron terlindungi `Authorization: Bearer CRON_SECRET`.

---

## 2. Arsitektur singkat

```
Browser (Blade + Tailwind + Chart.js)
        │
        ▼
Laravel 13 (routes/web.php)
        │
        ├── Middleware role:pelapor | sarpras | superadmin
        ├── Controller → FormRequest → Service → Model (Eloquent)
        │
        ├── ReportService
        │      ├── DuplicateDetectionService
        │      │      ├── cek pasti: SHA-256 foto + pelapor/pendukung
        │      │      ├── cache 10 menit
        │      │      └── GeminiClient (REST API)
        │      ├── state machine StatusLaporan
        │      └── NotificationService
        │
        ├── Database: SQLite (localhost) / Supabase PostgreSQL (produksi)
        └── Storage: local private (localhost) / Supabase S3 (produksi)
```

---

## 3. Aturan bisnis inti

### Status laporan

| Status | Arti | Transisi yang sah |
|---|---|---|
| `pending` | Baru masuk, menunggu Sarpras | `diproses`, `digabung` |
| `diproses` | Sedang diperbaiki | `selesai` |
| `selesai` | Perbaikan selesai, menunggu feedback | `closed` (otomatis setelah feedback) |
| `closed` | Ditutup setelah pelapor memberi feedback | — |
| `digabung` | Duplikat yang digabung ke laporan induk | — |

Aturan tambahan:
- `pending → diproses` hanya boleh bila **prioritas sudah ditetapkan** dan **tidak sedang menunggu tinjauan duplikat**.
- `Digabung` **hanya** dapat dicapai lewat keputusan Sarpras di antrean tinjauan, bukan lewat form ubah status.
- `Closed` **hanya** otomatis setelah pelapor asli mengirim feedback.
- Laporan `Digabung` tidak dihitung sebagai laporan aktif.

### Deteksi duplikat berbasis AI

Kandidat: laporan dengan **fasilitas yang sama**, status `pending` atau `diproses`, maksimal **10** laporan terbaru.

Pemeriksaan **sepenuhnya** memakai Gemini dan menilai **makna/parafrase**, bukan kesamaan kata, hash foto, atau kesamaan akun pelapor.

1. **Tidak ada kandidat** → `UNIK`, AI dilewati (`ai_check_status = dilewati`).
2. **Gemini** membandingkan laporan baru dengan kandidat:
   - `duplicate` atau `possible_duplicate` dengan confidence ≥ `0.70` → `DUPLIKAT_TERKONFIRMASI`.
   - Selain itu → `UNIK`.
3. **Duplikat** → laporan baru **ditolak** (tidak membuat tiket), pelapor menerima notifikasi berisi tiket laporan induk dan dapat berlangganan notifikasi saat laporan itu selesai.
4. **AI gagal / API key kosong / timeout** → `CEK_AI_GAGAL` (fail-open). Laporan tetap disimpan dan dijadwalkan cek ulang (maksimal 3 kali). Bila cek ulang menemukan duplikat, laporan masuk antrean tinjauan Sarpras sebagai cadangan.

Contoh parafrase yang dikenali sebagai duplikat:

- "Tiga lampu PJU di pertigaan padam dua malam."
- "Dua hari lampu jalan di pertigaan tidak menyala, jalan jadi gelap."

Ambang dapat diubah lewat `.env`:

```env
DUP_THRESHOLD_CONFIRMED=0.70
DUP_MAX_CANDIDATES=10
```

### Format tiket

```
LPR-2026-000123
```

Dibuat berurutan berdasarkan ID terakhir dan tahun berjalan, dengan pengecekan bentrok.

---

## 4. Persyaratan

### Localhost
- PHP **8.3+** dengan ekstensi: `pdo_sqlite`, `gd`, `mbstring`, `openssl`, `fileinfo`, `curl`.
- Composer 2.
- Node.js **20+** dan npm.
- Tidak perlu PostgreSQL untuk localhost.

> Di mesin ini, PHP Laragon berada di:
> `C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe`
> Node berada di:
> `C:\laragon\bin\nodejs\node-v22\node.exe`
>
> Jika `php` atau `npm` tidak dikenali di PowerShell, panggil path lengkapnya atau tambahkan foldernya ke `PATH`.

### Produksi
- Akun GitHub.
- Akun Vercel.
- Proyek Supabase (PostgreSQL + Storage).
- Gemini API key dari Google AI Studio.

---

## 5. Menjalankan di localhost

### 5.1 Masuk ke folder proyek

```powershell
cd "C:\Users\Muhammad  Zirly\.gemini\antigravity\scratch\smart-campus-reporting"
```

### 5.2 Install dependensi

```powershell
composer install
npm install
```

### 5.3 Siapkan file environment

Jika `.env` belum ada:

```powershell
Copy-Item .env.example .env
```

Buat application key:

```powershell
php artisan key:generate
```

Pastikan bagian penting `.env` berisi:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
FILESYSTEM_DISK=local
GEMINI_API_KEY=
APP_DEMO_DATA=true
```

### 5.4 Buat file SQLite

```powershell
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
```

### 5.5 Migrasi + data awal

```powershell
php artisan migrate:fresh --seed
```

Perintah ini membuat:
- 3 peran, 4 prioritas.
- 5 kategori, 6 lokasi, 30 fasilitas.
- 4 akun (superadmin, sarpras, pelapor1, pelapor2).
- 7 laporan demo + pendukung + feedback + log pemeriksaan + 7 foto demo.

Jika tidak ingin data demo, set `APP_DEMO_DATA=false` sebelum seeding.

### 5.6 Build aset frontend

```powershell
npm run build
```

Untuk pengembangan dengan hot reload, gunakan dua terminal:

```powershell
npm run dev
```

```powershell
php artisan serve
```

### 5.7 Jalankan server

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Buka: **http://127.0.0.1:8000**

### 5.8 Jika PHP bukan dari PATH

```powershell
& "C:\laragon\bin\php\php-8.3.28-Win32-vs16-x64\php.exe" artisan serve --host=127.0.0.1 --port=8000
```

### 5.9 Mengulang dari nol

```powershell
php artisan migrate:fresh --seed
php artisan optimize:clear
npm run build
```

Hapus juga folder `storage/app/private/reports` dan `storage/app/private/pending` bila ingin membersihkan foto unggahan lama:

```powershell
Remove-Item storage/app/private/reports -Recurse -Force -ErrorAction SilentlyContinue
Remove-Item storage/app/private/pending -Recurse -Force -ErrorAction SilentlyContinue
```

---

## 6. Akun demo

Dibuat oleh `UserSeeder` saat menjalankan `migrate:fresh --seed`.

| Peran | Username | Kata sandi | Halaman awal |
|---|---|---|---|
| Superadmin | `superadmin` | `Superadmin123!` | `/superadmin/dashboard` |
| Petugas Sarpras | `sarpras` | `Password123!` | `/sarpras/dashboard` |
| Pelapor | `pelapor1` | `Password123!` | `/pelapor/dashboard` |
| Pelapor | `pelapor2` | `Password123!` | `/pelapor/dashboard` |

Kata sandi dapat diubah lewat `.env`:

```env
SUPERADMIN_INITIAL_PASSWORD=Superadmin123!
DEMO_PASSWORD=Password123!
```

**Ganti kata sandi ini sebelum aplikasi dipublikasikan.**

---

## 7. Konfigurasi API key

### 7.1 Gemini API

1. Buka <https://aistudio.google.com/apikey>.
2. Buat API key.
3. Isi di `.env`:

```env
GEMINI_API_KEY=isi_api_key_anda
GEMINI_MODEL=gemini-3.5-flash-lite
GEMINI_TIMEOUT_SECONDS=8
```

Jika dikosongkan:
- Semua laporan dengan kandidat akan menghasilkan `CEK_AI_GAGAL`.
- Laporan tetap disimpan (fail-open).
- Cek pasti (foto identik, pelapor sama) tetap berjalan tanpa API key.

### 7.2 Supabase (produksi)

Isi hanya saat deploy:

```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.namaproject
DB_PASSWORD=password_database
DB_SSLMODE=require

FILESYSTEM_DISK=supabase
SUPABASE_S3_KEY=
SUPABASE_S3_SECRET=
SUPABASE_S3_ENDPOINT=https://namaproject.supabase.co/storage/v1/s3
SUPABASE_S3_REGION=ap-southeast-1
SUPABASE_S3_BUCKET=laporan-foto
```

### 7.3 Cron secret

```env
CRON_SECRET=string-acak-panjang
```

Endpoint cron:

```
GET /internal/cron/run
Authorization: Bearer <CRON_SECRET>
```

---

## 8. Struktur folder dan penjelasan file

Berikut hanya file penting yang membentuk aplikasi. File bawaan Laravel lain tetap diperlukan (misalnya `vendor/`, `bootstrap/cache/`).

### 8.1 Root proyek

| Path | Fungsi |
|---|---|
| `artisan` | CLI Laravel: migrate, seed, serve, route:list, dll. |
| `composer.json` | Dependensi PHP. Sudah memuat `league/flysystem-aws-s3-v3` untuk Supabase S3. |
| `composer.lock` | Versi dependensi terkunci. Commit ke Git. |
| `package.json` | Dependensi frontend: Tailwind 4, Vite 8, Chart.js 4. |
| `package-lock.json` | Versi npm terkunci. Commit ke Git. |
| `vite.config.js` | Konfigurasi Vite + Laravel plugin + Tailwind + font Instrument Sans. |
| `vercel.json` | Konfigurasi runtime PHP Vercel, routing aset, dan cron tiap 5 menit. |
| `api/index.php` | Entry point Vercel; mengarahkan storage dan cache ke `/tmp` karena filesystem serverless read-only. |
| `.env` | Rahasia lokal. **Tidak di-commit.** |
| `.env.example` | Template localhost (SQLite, storage lokal, key kosong). |
| `.env.production.example` | Template produksi (Supabase PostgreSQL, Supabase Storage, Vercel). |
| `.gitignore` | Mengecualikan `.env`, `vendor`, `node_modules`, `public/build`, SQLite, log, upload privat. |
| `README.md` | Dokumentasi ini. |
| `phpunit.xml` | Konfigurasi PHPUnit. |
| `.github/workflows/cron.yml` | Alternatif cron lewat GitHub Actions bila cron Vercel dibatasi. |

### 8.2 `app/Enums/`

Sumber kebenaran nilai enum dan aturan transisi.

| File | Isi |
|---|---|
| `StatusLaporan.php` | Enum status + `allowedNextStatuses()`, `canTransitionTo()`, `isActive()`, `isTerminal()`, label, dan kelas badge. |
| `HasilCek.php` | `UNIK`, `DUPLIKAT_DUGAAN`, `DUPLIKAT_TERKONFIRMASI`, `CEK_AI_GAGAL`. |
| `StatusCekAI.php` | `selesai`, `gagal`, `dilewati`. |
| `RoleNama.php` | `pelapor`, `sarpras`, `superadmin` + label + route dashboard. |

### 8.3 `app/Models/`

| File | Fungsi |
|---|---|
| `User.php` | Autentikasi, relasi role/laporan/dukungan/notifikasi, helper `isPelapor()`, `isSarpras()`, `isSuperadmin()`, `supports()`, `initials()`. |
| `Role.php` | Peran pengguna. |
| `Priority.php` | Prioritas laporan (Rendah, Sedang, Tinggi, Darurat). |
| `FacilityCategory.php` | Kategori fasilitas. |
| `Location.php` | Lokasi/ruangan + gedung. |
| `Facility.php` | Fasilitas spesifik pada lokasi; `fullLabel()` dan `shortLabel()`. |
| `Report.php` | Inti laporan: status cast, relasi pelapor/fasilitas/prioritas/pendukung/feedback/log/induk, scope `active()`, `forFacility()`, `photoUrl()`. |
| `ReportSupporter.php` | Tabel pivot pendukung laporan (unik per laporan + user). |
| `DuplicateCheck.php` | Audit setiap pemeriksaan: kandidat, keputusan, confidence, model, latensi, error, `matched_report_id`. |
| `Feedback.php` | Rating + ulasan, satu per laporan. |
| `ReportStatusLog.php` | Audit trail perubahan status. |
| `Notification.php` | Notifikasi in-app + status kirim email + retry. |

### 8.4 `app/Services/` — logika bisnis

| File | Fungsi |
|---|---|
| `GeminiClient.php` | Memanggil REST `generateContent` Gemini dengan system instruction anti-prompt-injection, response schema JSON, timeout, dan satu kali retry untuk 429/5xx. |
| `GeminiException.php` | Exception khusus Gemini agar mudah ditangani. |
| `DuplicateDetectionService.php` | Orkestrasi berlapis: kandidat → hash foto → pelapor/pendukung → cache → Gemini → ambang → simpan audit. |
| `DuplicateCheckResult.php` | DTO hasil pemeriksaan (keputusan, kandidat, confidence, alasan, model, error, check id). |
| `ReportService.php` | Membuat laporan, idempotensi, rate limit, simpan foto, transaksi, tiket, dukung, prioritas, ubah status, merge, reject duplikat, feedback, cek ulang AI, bersihkan foto pending. |
| `CreateReportResult.php` | DTO hasil pembuatan laporan (`saved`, `idempotent`, `duplicate_confirmed`, `duplicate_suspected`, `linked`). |
| `NotificationService.php` | Membuat notifikasi, kirim ke peran, notifikasi perubahan status, kirim email terjadwal, polling, tandai dibaca. |
| `StatisticsService.php` | Agregasi statistik untuk dashboard Superadmin. |
| `MasterDataService.php` | CRUD kategori/lokasi/fasilitas + validasi relasi sebelum hapus. |
| `AccountService.php` | CRUD akun + proteksi agar admin tidak menonaktifkan/mengubah peran sendiri. |

### 8.5 `app/Http/Controllers/`

| File | Fungsi |
|---|---|
| `Controller.php` | Base controller dengan `AuthorizesRequests` dan `ValidatesRequests`. |
| `AuthController.php` | Login username, rate limit 5 percobaan/menit, logout, redirect sesuai peran. |
| `HomeController.php` | Landing page publik; pengguna login diarahkan ke dashboard. |
| `ReportPhotoController.php` | Menyajikan foto laporan secara privat; memakai signed URL sementara untuk Supabase/S3. |
| `NotificationController.php` | Daftar notifikasi, polling JSON, tandai dibaca. |
| `CronController.php` | Endpoint cron: kirim notifikasi, cek ulang AI gagal, bersihkan foto pending. |
| `Pelapor/DashboardController.php` | Statistik ringkas pelapor. |
| `Pelapor/ReportController.php` | CRUD laporan pelapor, halaman duplikat, dukung, feedback, filter. |
| `Sarpras/DashboardController.php` | Antrean kerja Sarpras. |
| `Sarpras/ReportController.php` | Daftar/kelola laporan, prioritas, ubah status. |
| `Sarpras/ReviewController.php` | Antrean tinjauan duplikat + keputusan merge/reject. |
| `Superadmin/DashboardController.php` | Statistik + filter + data chart. |
| `Superadmin/AccountController.php` | Kelola akun. |
| `Superadmin/MasterDataController.php` | Kelola kategori, lokasi, fasilitas. |
| `Superadmin/DuplicateCheckController.php` | Audit log pemeriksaan AI. |

### 8.6 `app/Http/Requests/` — validasi

| File | Aturan utama |
|---|---|
| `StoreReportRequest.php` | Fasilitas valid, detail lokasi 3–255, deskripsi 15–1000, foto gambar ≤ 5 MB, idempotency key aman. |
| `ConfirmDuplicateRequest.php` | Aksi `link`/`keep`, token, parent opsional. |
| `SupportReportRequest.php` | Catatan maksimal 500 karakter. |
| `FeedbackRequest.php` | Rating 1–5, ulasan ≤ 2000. |
| `UpdatePriorityRequest.php` | Prioritas valid. |
| `UpdateStatusRequest.php` | Hanya `diproses`, `selesai`, `closed` lewat form biasa. |
| `ReviewDecisionRequest.php` | Aksi `merge`/`reject`. |
| `StoreAccountRequest.php` / `UpdateAccountRequest.php` | Username unik, email unik, password minimal 8 + konfirmasi. |
| `StoreCategoryRequest.php` / `StoreLocationRequest.php` / `StoreFacilityRequest.php` | Validasi master data dan keunikan per lokasi. |

### 8.7 Middleware, policy, provider

| File | Fungsi |
|---|---|
| `app/Http/Middleware/EnsureRole.php` | Menolak akun nonaktif dan peran yang tidak sesuai; alias `role` didaftarkan di `bootstrap/app.php`. |
| `app/Policies/ReportPolicy.php` | Aturan `view`, `create`, `support`, `feedback`. |
| `app/Providers/AppServiceProvider.php` | Registrasi policy + paksa HTTPS di produksi. |

### 8.8 `bootstrap/app.php`

Mendaftarkan:
- alias middleware `role`,
- trust proxy (agar HTTPS Vercel terdeteksi),
- rendering JSON untuk request API.

### 8.9 `routes/web.php`

Semua route web:

| Prefix | Middleware | Keterangan |
|---|---|---|
| `/` | publik | Landing page. |
| `/login`, `/logout` | guest/auth | Autentikasi username. |
| `/internal/cron/run` | tanpa auth, Bearer secret | Cron. |
| `/notifications/*` | auth | Notifikasi semua peran. |
| `/reports/{report}/photo` | auth + policy | Foto privat. |
| `/pelapor/*` | `auth` + `role:pelapor` | Dashboard, laporan, duplikat, dukungan, feedback. |
| `/sarpras/*` | `auth` + `role:sarpras` | Dashboard, semua laporan, prioritas, status, tinjauan. |
| `/superadmin/*` | `auth` + `role:superadmin` | Statistik, akun, master data, audit AI. |

### 8.10 `config/`

| File | Fungsi |
|---|---|
| `smart_campus.php` | Konfigurasi Gemini, ambang duplikat, rate limit, ukuran foto, cron secret, kata sandi seeder, demo data. |
| `filesystems.php` | Disk `local` (privat) dan `supabase` (S3, visibility private). |
| `database.php` | Koneksi SQLite, PostgreSQL, dll. |
| `app.php` | Timezone `Asia/Jakarta`, locale `id`, nama aplikasi. |

### 8.11 `database/`

| Path | Fungsi |
|---|---|
| `migrations/0001_01_01_000000_create_users_table.php` | Users (termasuk `username` dan `role_id`), password reset, sessions. |
| `migrations/0001_01_01_000001_create_cache_table.php` | Cache database. |
| `migrations/0001_01_01_000002_create_jobs_table.php` | Queue database. |
| `migrations/2026_01_01_000001_create_master_data_tables.php` | Kategori, lokasi, fasilitas, prioritas. |
| `migrations/2026_01_01_000002_create_reports_table.php` | Laporan + index parsial laporan aktif + constraint status PostgreSQL. |
| `migrations/2026_01_01_000003_create_report_workflow_tables.php` | Pendukung, pemeriksaan duplikat, feedback, log status, notifikasi. |
| `migrations/2026_01_01_000004_add_matched_report_to_duplicate_checks.php` | Kolom `matched_report_id` untuk cache dan audit. |
| `seeders/RoleSeeder.php` | 3 peran. |
| `seeders/PrioritySeeder.php` | 4 prioritas. |
| `seeders/MasterDataSeeder.php` | 5 kategori, 6 lokasi, 30 fasilitas. |
| `seeders/UserSeeder.php` | 4 akun demo. |
| `seeders/DemoDataSeeder.php` | 7 laporan + foto demo + pendukung + feedback + log + notifikasi (hanya bila `APP_DEMO_DATA=true` dan disk lokal). |
| `seeders/DatabaseSeeder.php` | Menjalankan semua seeder berurutan. |
| `factories/*.php` | Factory untuk testing: User, Report, Facility, Location, Category, Role. |

### 8.12 `resources/`

| Path | Fungsi |
|---|---|
| `css/app.css` | Tailwind 4 + komponen `.card`, `.btn-*`, `.input`, `.badge`, `.table-*`, `.alert-*`, `.nav-link`. |
| `js/app.js` | Sidebar mobile, dropdown notifikasi + polling 30 detik, inisialisasi Chart.js dari `data-chart`, preview foto, tombol salin. |
| `views/layouts/app.blade.php` | Layout utama: sidebar per peran, topbar, notifikasi, footer. |
| `views/layouts/guest.blade.php` | Layout halaman publik/login. |
| `views/home.blade.php` | Landing page. |
| `views/auth/login.blade.php` | Form login username + info akun demo. |
| `views/partials/flash.blade.php` | Pesan sukses/error/validasi. |
| `views/components/icon.blade.php` | Ikon SVG inline. |
| `views/components/status-badge.blade.php` | Badge status laporan. |
| `views/components/result-badge.blade.php` | Badge hasil cek duplikat. |
| `views/pelapor/*` | Dashboard, daftar, form, halaman duplikat, detail laporan. |
| `views/sarpras/*` | Dashboard, daftar, kelola laporan, antrean + keputusan tinjauan. |
| `views/superadmin/*` | Statistik, akun, master data, audit cek AI. |
| `views/notifications/index.blade.php` | Kotak masuk notifikasi. |
| `views/errors/403.blade.php`, `404.blade.php` | Halaman error kustom. |

### 8.13 `public/`

| Path | Fungsi |
|---|---|
| `public/index.php` | Entry point web Laravel. |
| `public/build/` | Hasil `npm run build`. **Tidak di-commit** (dibangun ulang saat deploy). |
| `public/.htaccess` | Rewrite Apache. |

### 8.14 `storage/`

| Path | Fungsi |
|---|---|
| `storage/app/private/demo/` | 7 foto demo yang ikut di-commit agar UI langsung hidup. |
| `storage/app/private/reports/` | Foto laporan asli (dibuat saat runtime, diabaikan Git). |
| `storage/app/private/pending/` | Foto sementara sebelum laporan diputuskan. |
| `storage/logs/laravel.log` | Log aplikasi. |

### 8.15 Yang tidak perlu di-commit

`.env`, `vendor/`, `node_modules/`, `public/build/`, `database/*.sqlite`, `storage/logs/*.log`, dan isi `storage/app/private/reports|pending`.

---

## 9. Alur kerja tiap peran

### 9.1 Pelapor membuat laporan

```
Isi form + foto
   → validasi
   → cek idempotency (kirim ulang?)
   → rate limit 5/jam
   → simpan foto ke pending
   → Deteksi duplikat
        ├─ UNIK              → simpan laporan + tiket → detail laporan
        ├─ DUPLIKAT_TERKONFIRMASI → hapus foto pending → halaman duplikat (tanpa tiket baru)
        ├─ DUPLIKAT_DUGAAN   → tahan di session → pelapor pilih link/keep
        └─ CEK_AI_GAGAL      → simpan laporan + tiket, tandai AI gagal
   → notifikasi ke pelapor + seluruh Sarpras
```

### 9.2 Dugaan duplikat

- **Gabung sebagai pendukung** → pelapor masuk `report_supporters`, foto pending dihapus, diarahkan ke laporan induk.
- **Tetap kirim** → laporan disimpan dengan `needs_review = true` dan `suspected_parent_id`, status tetap Pending. Sarpras wajib meninjau sebelum boleh Diproses.

### 9.3 Sarpras meninjau duplikat

- **Gabungkan** → laporan baru menjadi `Digabung`, `parent_id` diisi, pelapor otomatis menjadi pendukung laporan induk, notifikasi terkirim.
- **Bukan duplikat** → `needs_review` dimatikan, laporan lanjut diproses normal.

### 9.4 Penyelesaian

1. Sarpras menetapkan prioritas.
2. Sarpras ubah Pending → Diproses.
3. Setelah perbaikan, Sarpras ubah Diproses → Selesai (`completed_at` diisi).
4. Pelapor asli mengirim rating + ulasan.
5. Status otomatis menjadi Closed.

---

## 10. Cron dan notifikasi

### Endpoint

```
GET /internal/cron/run
Authorization: Bearer <CRON_SECRET>
```

Pekerjaan yang dijalankan:
1. Kirim notifikasi yang jatuh tempo (maksimal 25).
2. Cek ulang AI untuk laporan `pending` dengan `ai_check_status = gagal` (maksimal 5, maksimal 3 percobaan).
3. Hapus foto pending yang lebih tua dari 1 hari.

Contoh manual:

```powershell
curl.exe -H "Authorization: Bearer local-dev-cron-secret-ubah-di-produksi" http://127.0.0.1:8000/internal/cron/run
```

### Vercel

`vercel.json` sudah menjadwalkan:

```json
{ "path": "/internal/cron/run", "schedule": "*/5 * * * *" }
```

Vercel akan mengirim header `Authorization: Bearer <CRON_SECRET>` otomatis bila environment variable `CRON_SECRET` diisi.

### GitHub Actions (alternatif)

`.github/workflows/cron.yml` memanggil endpoint tiap 15 menit. Tambahkan repository secrets:
- `APP_URL` → `https://domain-anda.vercel.app`
- `CRON_SECRET` → sama dengan env Vercel

### Notifikasi in-app

- Badge dan dropdown diperbarui lewat `/notifications/poll` setiap 30 detik.
- Email hanya dikirim bila `MAIL_MAILER` bukan `log`.
- Retry: 5 menit → 15 menit → 60 menit; setelah 3 kegagalan status `failed`.

---

## 11. Checklist uji manual

Gunakan akun demo setelah `migrate:fresh --seed`.

### Pelapor
- [ ] Login `pelapor1` → diarahkan ke dashboard.
- [ ] Buat laporan baru pada fasilitas tanpa laporan aktif → tiket baru muncul.
- [ ] Klik kirim dua kali cepat → tidak terjadi duplikasi (idempotency).
- [ ] Unggah foto yang sama dengan laporan `LPR-2026-000001` pada fasilitas AC Ruang 3.2 → muncul halaman **Duplikat terkonfirmasi**, tidak ada tiket baru.
- [ ] Buka laporan aktif milik pelapor lain → tombol **Saya juga mengalami ini** berfungsi.
- [ ] Pada laporan `LPR-2026-000004` (Closed) → feedback tidak bisa dikirim lagi.
- [ ] Filter daftar laporan berdasarkan status/fasilitas/tanggal.
- [ ] Buka notifikasi → badge berkurang setelah dibaca.

### Sarpras
- [ ] Login `sarpras`.
- [ ] Dashboard menampilkan jumlah Pending, Diproses, Perlu Tinjauan.
- [ ] Buka `LPR-2026-000002` di antrean tinjauan → pilih **Gabungkan** → status menjadi Digabung dan pelapornya menjadi pendukung induk.
- [ ] Coba ubah status laporan yang masih `needs_review` ke Diproses → ditolak dengan pesan jelas.
- [ ] Tetapkan prioritas pada laporan Pending → berhasil.
- [ ] Ubah Pending → Diproses → Selesai.
- [ ] Pastikan form status tidak menawarkan `Digabung`/`Closed` secara manual.

### Superadmin
- [ ] Login `superadmin` → chart tampil.
- [ ] Filter statistik berdasarkan kategori/lokasi/tanggal.
- [ ] Tambah akun baru, login dengan akun tersebut.
- [ ] Nonaktifkan akun → login ditolak.
- [ ] Tambah/edit/nonaktifkan fasilitas.
- [ ] Hapus kategori yang masih dipakai → ditolak dengan pesan.
- [ ] Audit Cek AI menampilkan keputusan, confidence, model, latensi, dan error.

### Lintas peran
- [ ] Pelapor membuka `/sarpras/dashboard` → 403.
- [ ] Sarpras membuka `/superadmin/dashboard` → 403.
- [ ] Foto laporan tidak bisa diakses tanpa login (diarahkan ke login).
- [ ] Cron tanpa secret → 401.
- [ ] Cron dengan secret benar → JSON `ok: true`.

---

## 12. Push proyek ke GitHub

### 12.1 Pastikan Git terpasang

```powershell
git --version
```

Jika `git` tidak dikenali di PowerShell, Laragon biasanya menyediakan Git di:

```powershell
$env:PATH = "C:\laragon\bin\git\cmd;$env:PATH"
git --version
```

Atau pasang Git for Windows dari <https://git-scm.com/download/win> lalu buka terminal baru.

### 12.2 Inisialisasi repository (jika belum)

> Di mesin ini repository sudah di-`git init`, branch sudah `main`, dan commit pertama sudah dibuat. Langkah ini hanya perlu diulang bila Anda menyalin proyek ke folder baru.

```powershell
cd "C:\Users\Muhammad  Zirly\.gemini\antigravity\scratch\smart-campus-reporting"
git init
git branch -M main
```

Atur identitas commit (sekali saja, ganti dengan nama dan email Anda):

```powershell
git config user.name "Nama Anda"
git config user.email "email@anda.com"
```

### 12.3 Periksa file yang akan masuk

```powershell
git status
```

Pastikan **tidak ada**:
- `.env`
- `vendor/`
- `node_modules/`
- `database/database.sqlite`
- `public/build/`

Semua sudah diatur oleh `.gitignore`.

### 12.4 Commit pertama

```powershell
git add .
git commit -m "feat: aplikasi Smart Campus Reporting dengan deteksi duplikat AI"
```

### 12.5 Buat repository di GitHub

1. Buka <https://github.com/new>.
2. Nama: `smart-campus-reporting`.
3. **Jangan** centang "Add a README" / `.gitignore` / license (repository harus kosong).
4. Klik **Create repository**.

### 12.6 Hubungkan dan push

Ganti `USERNAME` dengan username GitHub Anda:

```powershell
git remote add origin https://github.com/USERNAME/smart-campus-reporting.git
git push -u origin main
```

Jika memakai SSH:

```powershell
git remote add origin git@github.com:USERNAME/smart-campus-reporting.git
git push -u origin main
```

### 12.7 Update berikutnya

```powershell
git add .
git commit -m "fix: perbaikan validasi laporan"
git push
```

### 12.8 Jika `.env` tidak sengaja ter-commit

```powershell
git rm --cached .env
git commit -m "chore: hapus .env dari repository"
git push
```

Segera **rotate** semua kunci yang bocor (Gemini, Supabase, cron secret).

---

## 13. Deploy ke Supabase

### 13.1 Buat proyek

1. Masuk <https://supabase.com/dashboard>.
2. **New project** → pilih organisasi, nama, region (mis. `Southeast Asia (Singapore)`), dan password database.
3. Tunggu provisioning.

### 13.2 Ambil kredensial database

**Project Settings → Database → Connection string → URI/Parameters.**

Ada dua mode:

| Mode | Port | Dipakai untuk |
|---|---|---|
| Session | `5432` | `php artisan migrate` dari lokal/CI |
| Transaction | `6543` | runtime aplikasi di Vercel |

Catat:
- Host (mis. `aws-0-ap-southeast-1.pooler.supabase.com`)
- Username (mis. `postgres.abcdefghijklm`)
- Password
- Database: `postgres`

### 13.3 Buat bucket storage

1. **Storage → New bucket**.
2. Nama: `laporan-foto`.
3. **Public bucket: OFF** (foto harus privat).
4. Simpan.

### 13.4 Buat S3 access keys

1. **Storage → S3 access keys** (atau Project Settings → Storage).
2. **Create new access key**.
3. Simpan `Access key ID` dan `Secret access key` — secret hanya tampil sekali.
4. Endpoint: `https://<project-ref>.supabase.co/storage/v1/s3`
5. Region: sesuai region proyek (mis. `ap-southeast-1`).

### 13.5 Isi environment produksi

Gunakan `.env.production.example` sebagai panduan. Nilai minimum:

```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.namaproject
DB_PASSWORD=...
DB_SSLMODE=require

FILESYSTEM_DISK=supabase
SUPABASE_S3_KEY=...
SUPABASE_S3_SECRET=...
SUPABASE_S3_ENDPOINT=https://namaproject.supabase.co/storage/v1/s3
SUPABASE_S3_REGION=ap-southeast-1
SUPABASE_S3_BUCKET=laporan-foto
```

---

## 14. Deploy ke Vercel

### 14.1 Import repository

1. Masuk <https://vercel.com/new>.
2. Import repository GitHub `smart-campus-reporting`.
3. Framework preset: **Other**.
4. Root directory: `.` (root proyek).
5. Build command:

```bash
npm ci && npm run build
```

6. Install command:

```bash
composer install --no-dev --optimize-autoloader
```

7. Output directory: kosongkan.

> Proyek sudah memiliki `vercel.json` dengan runtime `vercel-php@0.7.1` dan entry point `api/index.php`, sehingga seluruh request diarahkan ke Laravel.

### 14.2 Tambahkan Environment Variables

Di **Settings → Environment Variables**, tambahkan (Production + Preview sesuai kebutuhan):

| Nama | Nilai |
|---|---|
| `APP_NAME` | `Smart Campus Reporting` |
| `APP_ENV` | `production` |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://nama-app.vercel.app` |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `APP_LOCALE` | `id` |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | host pooler Supabase |
| `DB_PORT` | `6543` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | `postgres.<ref>` |
| `DB_PASSWORD` | password database |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `FILESYSTEM_DISK` | `supabase` |
| `SUPABASE_S3_KEY` | access key |
| `SUPABASE_S3_SECRET` | secret key |
| `SUPABASE_S3_ENDPOINT` | `https://<ref>.supabase.co/storage/v1/s3` |
| `SUPABASE_S3_REGION` | region proyek |
| `SUPABASE_S3_BUCKET` | `laporan-foto` |
| `GEMINI_API_KEY` | API key Gemini |
| `GEMINI_MODEL` | `gemini-3.5-flash-lite` |
| `DUP_THRESHOLD_CONFIRMED` | `0.85` |
| `DUP_THRESHOLD_SUSPECTED` | `0.5` |
| `CRON_SECRET` | string acak panjang |
| `SUPERADMIN_INITIAL_PASSWORD` | kata sandi kuat |
| `APP_DEMO_DATA` | `false` |
| `MAIL_MAILER` | `log` (atau SMTP) |

Generate `APP_KEY`:

```powershell
php artisan key:generate --show
```

### 14.3 Deploy

Klik **Deploy**. Setelah selesai:

1. Buka domain Vercel.
2. Lakukan migrasi database (lihat bagian 15).
3. Login dengan `superadmin` dan kata sandi dari `SUPERADMIN_INITIAL_PASSWORD`.
4. **Segera ganti kata sandi.**

### 14.4 Cron

`vercel.json` sudah mengatur cron 5 menit. Pastikan `CRON_SECRET` terisi; Vercel otomatis mengirim Bearer token.

Jika paket Vercel membatasi frekuensi cron, gunakan GitHub Actions:

1. GitHub repo → **Settings → Secrets and variables → Actions**.
2. Tambah `APP_URL` dan `CRON_SECRET`.
3. Workflow `.github/workflows/cron.yml` berjalan tiap 15 menit.

### 14.5 Catatan filesystem Vercel

- Filesystem Vercel **read-only** kecuali `/tmp`.
- `api/index.php` sudah mengarahkan storage, cache config, route, view, dan session file ke `/tmp`.
- Karena itu **wajib** memakai Supabase PostgreSQL untuk data dan Supabase Storage untuk foto di produksi. Jangan memakai SQLite atau disk lokal di Vercel.

---

## 15. Menjalankan migrasi ke database produksi

### 15.1 Cara termudah: Supabase SQL Editor

Tidak perlu PHP atau Composer di komputer. Semua tabel, index, relasi, data
awal (peran, prioritas, kategori, lokasi, fasilitas, akun), dan RLS sudah
disediakan dalam satu file:

```
database/supabase_setup.sql
```

Langkahnya:

1. Buka **Supabase Dashboard → SQL Editor → New query**.
2. Copy seluruh isi `database/supabase_setup.sql`.
3. Klik **RUN**. File ini aman dijalankan ulang (idempotent).
4. Selesai. Lanjut mengisi Environment Variables di Vercel (bagian 14.2).

Akun awal yang dibuat:

| Peran | Username | Kata sandi |
|---|---|---|
| Superadmin | `superadmin` | `Superadmin123!` |
| Petugas Sarpras | `sarpras` | `Password123!` |
| Pelapor | `pelapor1` | `Password123!` |
| Pelapor | `pelapor2` | `Password123!` |

> **Penting:** segera ganti kata sandi setelah login pertama. Gunakan menu
> **Superadmin → Kelola Akun → Ganti Kata Sandi**. Seeder memakai
> `firstOrCreate`, jadi menjalankan ulang `UserSeeder` tidak akan mengubah
> akun yang sudah ada.

File SQL ini juga mengisi tabel `migrations`, sehingga bila nanti Anda
menjalankan `php artisan migrate`, Laravel tidak mencoba membuat tabel yang
sudah ada.

### 15.2 Cara alternatif: `php artisan migrate`

Jalankan dari lokal dengan kredensial Supabase **Session Mode (port 5432)**:

```powershell
$env:DB_CONNECTION="pgsql"
$env:DB_HOST="aws-0-ap-southeast-1.pooler.supabase.com"
$env:DB_PORT="5432"
$env:DB_DATABASE="postgres"
$env:DB_USERNAME="postgres.namaproject"
$env:DB_PASSWORD="password"
$env:DB_SSLMODE="require"

php artisan migrate --force
```

Lalu buat akun awal:

```powershell
$env:APP_DEMO_DATA="false"
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=PrioritySeeder --force
php artisan db:seed --class=MasterDataSeeder --force
php artisan db:seed --class=UserSeeder --force
```

Alternatif: isi sementara `.env` dengan kredensial Supabase, jalankan `php artisan migrate --seed --force`, lalu kembalikan `.env` ke SQLite.

> Jangan menjalankan `migrate:fresh` di database produksi yang sudah berisi data.

---

## 16. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| `could not find driver` | `pdo_sqlite`/`pdo_pgsql` tidak aktif | Aktifkan ekstensi di `php.ini`, restart server. Localhost gunakan SQLite. |
| `NOT NULL constraint failed: users.username` | Seeder lama / factory lama | Jalankan `php artisan migrate:fresh --seed`. |
| `419 Page Expired` | CSRF token kedaluwarsa / session berubah | Muat ulang halaman, pastikan `SESSION_DRIVER=database` dan cookie domain benar. |
| `500` saat unggah laporan | Ukuran melebihi `upload_max_filesize`/`post_max_size` | Naikkan di `php.ini` atau turunkan `REPORT_MAX_PHOTO_KB`. |
| `Vite manifest not found` | Belum build | `npm run build`. |
| Aset tidak muncul di Vercel | Build command salah | Pastikan `npm ci && npm run build` dan `public/build` dihasilkan saat build. |
| `The s3 driver requires ...` | Paket S3 belum terpasang | `composer require league/flysystem-aws-s3-v3:"^3.0"`. |
| Foto 404 di produksi | Bucket/endpoint/key salah | Periksa `SUPABASE_S3_*`; pastikan bucket privat dan kredensial S3 valid. |
| `SQLSTATE[08006]` Supabase | Port/host salah | Runtime pakai `6543`, migrasi pakai `5432`. |
| Cron 401 | Header tidak cocok | Pastikan `Authorization: Bearer <CRON_SECRET>` persis dan env terisi. |
| Grafik kosong | Chart.js belum termuat | Jalankan `npm run build`, cek console browser. |
| Data demo tidak muncul | `APP_DEMO_DATA=false` atau database sudah berisi laporan | Set `true` lalu `migrate:fresh --seed`. |
| Login selalu gagal | Akun nonaktif / peran tidak valid | Cek `users.is_active` dan `role_id`. |
| `Trying to access array offset` di seeder | Data master belum lengkap | Pastikan urutan seeder: Role → Priority → MasterData → User → Demo. |
| `column ... does not exist` setelah deploy | Database Supabase masih memakai skema lama (`ticket_code`, `feedbacks`, `report_followers`) | Jalankan `database/supabase_setup.sql`; bila perlu gunakan blok reset di bagian bawah file itu. |

Membersihkan cache saat perilaku aneh:

```powershell
php artisan optimize:clear
php artisan route:clear
php artisan view:clear
php artisan config:clear
```

---

## 17. Catatan keamanan produksi

1. **Ganti semua kata sandi demo** dan `SUPERADMIN_INITIAL_PASSWORD` sebelum go-live.
2. Jangan commit `.env`. Simpan rahasia di Vercel Environment Variables.
3. Gunakan `APP_DEBUG=false` di produksi.
4. Foto disimpan privat; akses hanya lewat `ReportPhotoController` yang memeriksa policy.
5. Signed URL Supabase hanya berlaku 10 menit.
6. Prompt Gemini memisahkan data pengguna dengan penanda dan melarang instruksi di dalam laporan (anti prompt injection).
7. Rate limit login: 5 percobaan per menit per username + IP.
8. Rate limit laporan: 5 per jam per akun (dapat diubah).
9. `CRON_SECRET` harus string acak panjang dan berbeda dari contoh.
10. Backup database Supabase secara berkala (Database → Backups).
11. Pertimbangkan menambahkan `Content-Security-Policy` dan pemantauan error (Sentry) untuk produksi.
12. Jika memakai SMTP, gunakan app password, bukan kata sandi utama.

---

## 18. Lisensi

Proyek ini dibangun di atas Laravel (MIT). Kode aplikasi Smart Campus Reporting bebas digunakan untuk kebutuhan tugas, skripsi, dan pengembangan kampus.

---

## Ringkasan perintah harian

```powershell
# mulai server
php artisan serve

# frontend dev
npm run dev

# reset data demo
php artisan migrate:fresh --seed

# build produksi
npm run build

# cek route
php artisan route:list --except-vendor

# cron manual
curl.exe -H "Authorization: Bearer local-dev-cron-secret-ubah-di-produksi" http://127.0.0.1:8000/internal/cron/run
```

Selamat menggunakan **Smart Campus Reporting**.
