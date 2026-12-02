-- ============================================================================
-- SMART CAMPUS REPORTING - SETUP DATABASE SUPABASE
-- ============================================================================
-- Cara pakai:
--   1. Buka Supabase Dashboard -> SQL Editor -> New query.
--   2. Copy seluruh isi file ini, lalu klik RUN.
--   3. Selesai. Semua tabel, index, relasi, data awal, dan RLS sudah dibuat.
--
-- File ini idempotent: aman dijalankan ulang tanpa menghapus data yang sudah ada.
-- Skema ini identik dengan hasil `php artisan migrate` + seeder Role, Priority,
-- MasterData, dan User. Baris tabel `migrations` juga diisi agar nanti
-- `php artisan migrate` tidak mencoba membuat ulang tabel.
--
-- Akun awal (ganti kata sandi setelah login pertama):
--   superadmin / Superadmin123!   (Superadmin)
--   sarpras    / Password123!     (Petugas Sarpras)
--   pelapor1   / Password123!     (Pelapor)
--   pelapor2   / Password123!     (Pelapor)
-- ============================================================================

BEGIN;

-- ----------------------------------------------------------------------------
-- 1. TABEL BAWAAN LARAVEL: ROLES, USERS, SESSION
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.roles (
    id          bigserial PRIMARY KEY,
    name        varchar(50) NOT NULL UNIQUE,
    level       smallint NOT NULL DEFAULT 1,
    created_at  timestamp(0) without time zone NULL,
    updated_at  timestamp(0) without time zone NULL
);

CREATE TABLE IF NOT EXISTS public.users (
    id                bigserial PRIMARY KEY,
    username          varchar(60) NOT NULL UNIQUE,
    name              varchar(255) NOT NULL,
    email             varchar(255) NOT NULL UNIQUE,
    email_verified_at timestamp(0) without time zone NULL,
    password          varchar(255) NOT NULL,
    role_id           bigint NOT NULL REFERENCES public.roles (id) ON DELETE RESTRICT,
    is_active         boolean NOT NULL DEFAULT true,
    remember_token    varchar(100) NULL,
    created_at        timestamp(0) without time zone NULL,
    updated_at        timestamp(0) without time zone NULL
);

CREATE TABLE IF NOT EXISTS public.password_reset_tokens (
    email      varchar(255) PRIMARY KEY,
    token      varchar(255) NOT NULL,
    created_at timestamp(0) without time zone NULL
);

CREATE TABLE IF NOT EXISTS public.sessions (
    id            varchar(255) PRIMARY KEY,
    user_id       bigint NULL,
    ip_address    varchar(45) NULL,
    user_agent    text NULL,
    payload       text NOT NULL,
    last_activity integer NOT NULL
);
CREATE INDEX IF NOT EXISTS sessions_user_id_index ON public.sessions (user_id);
CREATE INDEX IF NOT EXISTS sessions_last_activity_index ON public.sessions (last_activity);

-- ----------------------------------------------------------------------------
-- 2. TABEL CACHE
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.cache (
    key        varchar(255) PRIMARY KEY,
    value      text NOT NULL,
    expiration bigint NOT NULL
);
CREATE INDEX IF NOT EXISTS cache_expiration_index ON public.cache (expiration);

CREATE TABLE IF NOT EXISTS public.cache_locks (
    key        varchar(255) PRIMARY KEY,
    owner      varchar(255) NOT NULL,
    expiration bigint NOT NULL
);
CREATE INDEX IF NOT EXISTS cache_locks_expiration_index ON public.cache_locks (expiration);

-- ----------------------------------------------------------------------------
-- 3. TABEL QUEUE / JOBS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.jobs (
    id           bigserial PRIMARY KEY,
    queue        varchar(255) NOT NULL,
    payload      text NOT NULL,
    attempts     smallint NOT NULL,
    reserved_at  integer NULL,
    available_at integer NOT NULL,
    created_at   integer NOT NULL
);
CREATE INDEX IF NOT EXISTS jobs_queue_index ON public.jobs (queue);

CREATE TABLE IF NOT EXISTS public.job_batches (
    id             varchar(255) PRIMARY KEY,
    name           varchar(255) NOT NULL,
    total_jobs     integer NOT NULL,
    pending_jobs   integer NOT NULL,
    failed_jobs    integer NOT NULL,
    failed_job_ids text NOT NULL,
    options        text NULL,
    cancelled_at   integer NULL,
    created_at     integer NOT NULL,
    finished_at    integer NULL
);

CREATE TABLE IF NOT EXISTS public.failed_jobs (
    id         bigserial PRIMARY KEY,
    uuid       varchar(255) NOT NULL UNIQUE,
    connection varchar(255) NOT NULL,
    queue      varchar(255) NOT NULL,
    payload    text NOT NULL,
    exception  text NOT NULL,
    failed_at  timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS failed_jobs_connection_queue_failed_at_index
    ON public.failed_jobs (connection, queue, failed_at);

-- ----------------------------------------------------------------------------
-- 4. MASTER DATA: KATEGORI, LOKASI, FASILITAS, PRIORITAS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.facility_categories (
    id         bigserial PRIMARY KEY,
    name       varchar(100) NOT NULL UNIQUE,
    created_at timestamp(0) without time zone NULL,
    updated_at timestamp(0) without time zone NULL
);

CREATE TABLE IF NOT EXISTS public.locations (
    id         bigserial PRIMARY KEY,
    name       varchar(120) NOT NULL UNIQUE,
    building   varchar(120) NOT NULL,
    created_at timestamp(0) without time zone NULL,
    updated_at timestamp(0) without time zone NULL
);

CREATE TABLE IF NOT EXISTS public.facilities (
    id          bigserial PRIMARY KEY,
    category_id bigint NOT NULL REFERENCES public.facility_categories (id) ON DELETE RESTRICT,
    location_id bigint NOT NULL REFERENCES public.locations (id) ON DELETE RESTRICT,
    name        varchar(150) NOT NULL,
    is_active   boolean NOT NULL DEFAULT true,
    created_at  timestamp(0) without time zone NULL,
    updated_at  timestamp(0) without time zone NULL,
    CONSTRAINT facilities_location_id_name_unique UNIQUE (location_id, name)
);

CREATE TABLE IF NOT EXISTS public.priorities (
    id         bigserial PRIMARY KEY,
    name       varchar(50) NOT NULL UNIQUE,
    weight     smallint NOT NULL,
    created_at timestamp(0) without time zone NULL,
    updated_at timestamp(0) without time zone NULL
);

-- ----------------------------------------------------------------------------
-- 5. LAPORAN
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.reports (
    id                  bigserial PRIMARY KEY,
    ticket_no           varchar(30) NOT NULL UNIQUE,
    reporter_id         bigint NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
    facility_id         bigint NOT NULL REFERENCES public.facilities (id) ON DELETE RESTRICT,
    priority_id         bigint NULL REFERENCES public.priorities (id) ON DELETE RESTRICT,
    location_detail     varchar(255) NOT NULL,
    description         text NOT NULL,
    photo_path          varchar(500) NOT NULL,
    photo_sha256        varchar(64) NOT NULL,
    status              varchar(20) NOT NULL DEFAULT 'pending',
    idempotency_key     varchar(100) NOT NULL,
    ai_check_status     varchar(20) NOT NULL DEFAULT 'dilewati',
    ai_retry_count      smallint NOT NULL DEFAULT 0,
    needs_review        boolean NOT NULL DEFAULT false,
    suspected_parent_id bigint NULL REFERENCES public.reports (id) ON DELETE SET NULL,
    parent_id           bigint NULL REFERENCES public.reports (id) ON DELETE SET NULL,
    reviewed_by         bigint NULL REFERENCES public.users (id) ON DELETE SET NULL,
    reviewed_at         timestamp(0) without time zone NULL,
    completed_at        timestamp(0) without time zone NULL,
    created_at          timestamp(0) without time zone NULL,
    updated_at          timestamp(0) without time zone NULL,
    CONSTRAINT reports_reporter_id_idempotency_key_unique UNIQUE (reporter_id, idempotency_key),
    CONSTRAINT reports_status_check CHECK (status IN ('pending', 'diproses', 'selesai', 'closed', 'digabung'))
);
CREATE INDEX IF NOT EXISTS reports_photo_sha256_index ON public.reports (photo_sha256);
CREATE INDEX IF NOT EXISTS reports_needs_review_index ON public.reports (needs_review);
CREATE INDEX IF NOT EXISTS reports_active_facility_idx
    ON public.reports (facility_id) WHERE status IN ('pending', 'diproses');

-- ----------------------------------------------------------------------------
-- 6. ALUR KERJA LAPORAN
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.report_supporters (
    id         bigserial PRIMARY KEY,
    report_id  bigint NOT NULL REFERENCES public.reports (id) ON DELETE CASCADE,
    user_id    bigint NOT NULL REFERENCES public.users (id) ON DELETE CASCADE,
    note       varchar(500) NULL,
    created_at timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT report_supporters_report_id_user_id_unique UNIQUE (report_id, user_id)
);

CREATE TABLE IF NOT EXISTS public.duplicate_checks (
    id                bigserial PRIMARY KEY,
    user_id           bigint NOT NULL REFERENCES public.users (id) ON DELETE CASCADE,
    facility_id       bigint NOT NULL REFERENCES public.facilities (id) ON DELETE CASCADE,
    report_id         bigint NULL REFERENCES public.reports (id) ON DELETE SET NULL,
    matched_report_id bigint NULL REFERENCES public.reports (id) ON DELETE SET NULL,
    candidate_ids     jsonb NOT NULL,
    decision          varchar(30) NOT NULL,
    confidence        numeric(5, 4) NOT NULL DEFAULT 0,
    reason            text NULL,
    model             varchar(100) NULL,
    latency_ms        integer NOT NULL DEFAULT 0,
    request_hash      varchar(64) NOT NULL,
    ai_error          text NULL,
    created_at        timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS duplicate_checks_request_hash_index ON public.duplicate_checks (request_hash);
CREATE INDEX IF NOT EXISTS duplicate_checks_facility_id_created_at_index
    ON public.duplicate_checks (facility_id, created_at);

CREATE TABLE IF NOT EXISTS public.feedback (
    id         bigserial PRIMARY KEY,
    report_id  bigint NOT NULL UNIQUE REFERENCES public.reports (id) ON DELETE CASCADE,
    user_id    bigint NOT NULL REFERENCES public.users (id) ON DELETE CASCADE,
    rating     smallint NOT NULL,
    review     text NULL,
    created_at timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT feedback_rating_check CHECK (rating BETWEEN 1 AND 5)
);

CREATE TABLE IF NOT EXISTS public.report_status_logs (
    id          bigserial PRIMARY KEY,
    report_id   bigint NOT NULL REFERENCES public.reports (id) ON DELETE CASCADE,
    from_status varchar(20) NULL,
    to_status   varchar(20) NOT NULL,
    changed_by  bigint NOT NULL REFERENCES public.users (id) ON DELETE RESTRICT,
    note        text NULL,
    created_at  timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS report_status_logs_report_id_index ON public.report_status_logs (report_id);

CREATE TABLE IF NOT EXISTS public.notifications (
    id            bigserial PRIMARY KEY,
    user_id       bigint NOT NULL REFERENCES public.users (id) ON DELETE CASCADE,
    report_id     bigint NULL REFERENCES public.reports (id) ON DELETE SET NULL,
    type          varchar(60) NOT NULL,
    title         varchar(200) NOT NULL,
    body          text NOT NULL,
    status        varchar(20) NOT NULL DEFAULT 'pending',
    attempts      smallint NOT NULL DEFAULT 0,
    last_error    text NULL,
    next_retry_at timestamp(0) without time zone NULL,
    sent_at       timestamp(0) without time zone NULL,
    read_at       timestamp(0) without time zone NULL,
    created_at    timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS notifications_status_next_retry_at_index
    ON public.notifications (status, next_retry_at);
CREATE INDEX IF NOT EXISTS notifications_user_id_read_at_index
    ON public.notifications (user_id, read_at);

CREATE TABLE IF NOT EXISTS public.report_subscriptions (
    id          bigserial PRIMARY KEY,
    report_id   bigint NOT NULL REFERENCES public.reports (id) ON DELETE CASCADE,
    user_id     bigint NOT NULL REFERENCES public.users (id) ON DELETE CASCADE,
    notified_at timestamp(0) without time zone NULL,
    created_at  timestamp(0) without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT report_subscriptions_report_id_user_id_unique UNIQUE (report_id, user_id)
);
CREATE INDEX IF NOT EXISTS report_subscriptions_user_id_notified_at_index
    ON public.report_subscriptions (user_id, notified_at);

-- ----------------------------------------------------------------------------
-- 7. DATA AWAL: PERAN
-- ----------------------------------------------------------------------------
INSERT INTO public.roles (name, level, created_at, updated_at)
VALUES
    ('pelapor',    1, now(), now()),
    ('sarpras',    2, now(), now()),
    ('superadmin', 3, now(), now())
ON CONFLICT (name) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 8. DATA AWAL: PRIORITAS
-- ----------------------------------------------------------------------------
INSERT INTO public.priorities (name, weight, created_at, updated_at)
VALUES
    ('Rendah', 1, now(), now()),
    ('Sedang', 2, now(), now()),
    ('Tinggi', 3, now(), now()),
    ('Darurat', 4, now(), now())
ON CONFLICT (name) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 9. DATA AWAL: KATEGORI FASILITAS
-- ----------------------------------------------------------------------------
INSERT INTO public.facility_categories (name, created_at, updated_at)
VALUES
    ('Pendingin Ruangan', now(), now()),
    ('Elektronik',        now(), now()),
    ('Furnitur',          now(), now()),
    ('Penerangan',        now(), now()),
    ('Sanitasi',          now(), now())
ON CONFLICT (name) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 10. DATA AWAL: LOKASI
-- ----------------------------------------------------------------------------
INSERT INTO public.locations (name, building, created_at, updated_at)
VALUES
    ('Ruang 2.3',      'Gedung A', now(), now()),
    ('Ruang 3.2',      'Gedung A', now(), now()),
    ('Ruang 4.1',      'Gedung B', now(), now()),
    ('Lab Komputer 1', 'Gedung B', now(), now()),
    ('Aula Serbaguna', 'Gedung C', now(), now()),
    ('Perpustakaan',   'Gedung C', now(), now())
ON CONFLICT (name) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 11. DATA AWAL: FASILITAS (30 item)
-- ----------------------------------------------------------------------------
INSERT INTO public.facilities (category_id, location_id, name, is_active, created_at, updated_at)
SELECT c.id, l.id, v.facility_name, true, now(), now()
FROM (
    VALUES
        ('Ruang 2.3',      'Pendingin Ruangan', 'AC'),
        ('Ruang 2.3',      'Elektronik',        'Proyektor'),
        ('Ruang 2.3',      'Furnitur',          'Kursi Kuliah'),
        ('Ruang 2.3',      'Penerangan',        'Lampu TL'),
        ('Ruang 2.3',      'Furnitur',          'Pintu Ruang'),

        ('Ruang 3.2',      'Pendingin Ruangan', 'AC'),
        ('Ruang 3.2',      'Elektronik',        'Proyektor'),
        ('Ruang 3.2',      'Furnitur',          'Meja Dosen'),
        ('Ruang 3.2',      'Penerangan',        'Lampu TL'),
        ('Ruang 3.2',      'Elektronik',        'Colokan Listrik'),

        ('Ruang 4.1',      'Pendingin Ruangan', 'AC'),
        ('Ruang 4.1',      'Elektronik',        'Proyektor'),
        ('Ruang 4.1',      'Furnitur',          'Kursi Kuliah'),
        ('Ruang 4.1',      'Penerangan',        'Lampu TL'),
        ('Ruang 4.1',      'Furnitur',          'Papan Tulis'),

        ('Lab Komputer 1', 'Pendingin Ruangan', 'AC'),
        ('Lab Komputer 1', 'Elektronik',        'Komputer Praktikum'),
        ('Lab Komputer 1', 'Elektronik',        'Proyektor'),
        ('Lab Komputer 1', 'Penerangan',        'Lampu TL'),
        ('Lab Komputer 1', 'Elektronik',        'Switch Jaringan'),

        ('Aula Serbaguna', 'Pendingin Ruangan', 'AC'),
        ('Aula Serbaguna', 'Elektronik',        'Sound System'),
        ('Aula Serbaguna', 'Furnitur',          'Kursi Lipat'),
        ('Aula Serbaguna', 'Penerangan',        'Lampu Sorot'),
        ('Aula Serbaguna', 'Sanitasi',          'Kran Air'),

        ('Perpustakaan',   'Pendingin Ruangan', 'AC'),
        ('Perpustakaan',   'Furnitur',          'Rak Buku'),
        ('Perpustakaan',   'Penerangan',        'Lampu TL'),
        ('Perpustakaan',   'Elektronik',        'Komputer Katalog'),
        ('Perpustakaan',   'Sanitasi',          'Wastafel')
) AS v (location_name, category_name, facility_name)
JOIN public.locations l            ON l.name = v.location_name
JOIN public.facility_categories c  ON c.name = v.category_name
ON CONFLICT (location_id, name) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 12. DATA AWAL: AKUN
-- Hash bcrypt (cost 12) untuk kata sandi di atas.
-- ----------------------------------------------------------------------------
INSERT INTO public.users (username, name, email, email_verified_at, password, role_id, is_active, created_at, updated_at)
SELECT v.username, v.name, v.email, now(), v.password, r.id, true, now(), now()
FROM (
    VALUES
        ('superadmin', 'Superadmin Kampus',   'superadmin@smartcampus.test',
         '$2y$12$Md2uOQhun9He94VJTILfX.yAFxvyoyG9.5U5wmW9z3aFN95gTXpSe', 'superadmin'),
        ('sarpras',    'Pak Andri - Sarpras', 'sarpras@smartcampus.test',
         '$2y$12$jiuRip1xPEjxwmczG2zV2uNdaIB36INzAdoF/mH3pcLEFMzzt0uA6', 'sarpras'),
        ('pelapor1',   'Rina Mahasiswa',      'rina@smartcampus.test',
         '$2y$12$jiuRip1xPEjxwmczG2zV2uNdaIB36INzAdoF/mH3pcLEFMzzt0uA6', 'pelapor'),
        ('pelapor2',   'Budi Mahasiswa',      'budi@smartcampus.test',
         '$2y$12$jiuRip1xPEjxwmczG2zV2uNdaIB36INzAdoF/mH3pcLEFMzzt0uA6', 'pelapor')
) AS v (username, name, email, password, role_name)
JOIN public.roles r ON r.name = v.role_name
ON CONFLICT (username) DO NOTHING;

-- ----------------------------------------------------------------------------
-- 13. TABEL MIGRATIONS
-- Diisi supaya `php artisan migrate` di Vercel/lokal menganggap skema ini
-- sudah lengkap dan tidak mencoba membuat tabel dua kali.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.migrations (
    id        serial PRIMARY KEY,
    migration varchar(255) NOT NULL,
    batch     integer NOT NULL
);

INSERT INTO public.migrations (migration, batch)
SELECT v.migration, 1
FROM (
    VALUES
        ('0001_01_01_000000_create_users_table'),
        ('0001_01_01_000001_create_cache_table'),
        ('0001_01_01_000002_create_jobs_table'),
        ('2026_01_01_000001_create_master_data_tables'),
        ('2026_01_01_000002_create_reports_table'),
        ('2026_01_01_000003_create_report_workflow_tables'),
        ('2026_01_01_000004_add_matched_report_to_duplicate_checks'),
        ('2026_01_01_000005_create_report_subscriptions'),
        ('2026_11_25_212811_add_role_and_username_to_users_table'),
        ('2026_11_25_212812_create_locations_table'),
        ('2026_11_25_212813_create_facilities_table'),
        ('2026_11_25_212814_create_reports_table'),
        ('2026_11_25_212815_create_report_followers_table'),
        ('2026_11_25_212816_create_feedback_table'),
        ('2026_11_25_212817_create_notifications_table')
) AS v (migration)
WHERE NOT EXISTS (
    SELECT 1 FROM public.migrations m WHERE m.migration = v.migration
);

-- ----------------------------------------------------------------------------
-- 14. ROW LEVEL SECURITY
-- Laravel terhubung langsung sebagai role `postgres` (pemilik tabel), sehingga
-- tetap bisa membaca/menulis. Data API Supabase (anon/authenticated) diblokir
-- karena tidak ada policy.
-- ----------------------------------------------------------------------------
ALTER TABLE public.roles                  ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.users                  ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.facility_categories    ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.locations              ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.facilities             ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.priorities             ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.reports                ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.report_supporters      ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.duplicate_checks       ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.feedback               ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.report_status_logs     ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.notifications          ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.report_subscriptions   ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.sessions               ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.cache                  ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.cache_locks            ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.jobs                   ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.job_batches            ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.failed_jobs            ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.password_reset_tokens  ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.migrations             ENABLE ROW LEVEL SECURITY;

COMMIT;

-- ============================================================================
-- OPSIONAL: buat bucket storage privat `laporan-foto`.
-- Jalankan bagian ini hanya bila bucket belum dibuat lewat menu Storage.
-- ============================================================================
INSERT INTO storage.buckets (id, name, public)
VALUES ('laporan-foto', 'laporan-foto', false)
ON CONFLICT DO NOTHING;

-- ============================================================================
-- OPSIONAL & BERBAHAYA: reset total (hapus semua tabel aplikasi).
-- Jalankan HANYA jika database berisi skema lama/rusak dan Anda siap
-- kehilangan seluruh data. Hapus tanda komentar (--) di bawah untuk memakai.
-- ============================================================================
-- DROP TABLE IF EXISTS
--     public.report_subscriptions,
--     public.notifications,
--     public.report_status_logs,
--     public.feedback,
--     public.duplicate_checks,
--     public.report_supporters,
--     public.reports,
--     public.facilities,
--     public.locations,
--     public.facility_categories,
--     public.priorities,
--     public.sessions,
--     public.password_reset_tokens,
--     public.users,
--     public.roles,
--     public.cache,
--     public.cache_locks,
--     public.jobs,
--     public.job_batches,
--     public.failed_jobs,
--     public.migrations
-- CASCADE;
