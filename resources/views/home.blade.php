@extends('layouts.guest')

@section('title', 'Smart Campus Reporting')

@section('content')
<div class="relative min-h-screen overflow-hidden bg-slate-950 text-white">
    <div class="pointer-events-none absolute -left-40 top-0 h-[32rem] w-[32rem] rounded-full bg-indigo-600/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-32 bottom-0 h-[28rem] w-[28rem] rounded-full bg-sky-500/20 blur-3xl"></div>

    <header class="relative mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-500 text-lg font-black">SC</span>
            <span class="leading-tight">
                <span class="block text-sm font-bold tracking-wide">Smart Campus</span>
                <span class="block text-[11px] uppercase tracking-[0.2em] text-slate-400">Reporting</span>
            </span>
        </a>
        <a href="{{ route('login') }}" class="btn-primary">Masuk ke Sistem</a>
    </header>

    <main class="relative mx-auto max-w-6xl px-6 pb-20">
        <section class="grid items-center gap-12 py-14 lg:grid-cols-[1.1fr_0.9fr] lg:py-20">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-500/10 px-3 py-1 text-xs font-semibold text-indigo-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    Deteksi duplikat berbantuan AI + verifikasi manusia
                </span>
                <h1 class="mt-5 text-4xl font-black leading-tight tracking-tight sm:text-5xl">
                    Lapor kerusakan fasilitas kampus,
                    <span class="bg-gradient-to-r from-indigo-400 to-sky-300 bg-clip-text text-transparent">tanpa laporan ganda.</span>
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300">
                    Smart Campus Reporting membantu mahasiswa dan staf melaporkan fasilitas rusak. Setiap laporan
                    diperiksa kemiripannya dengan laporan aktif lain, lalu Petugas Sarpras memverifikasi sebelum
                    laporan digabung atau diproses.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="btn-primary !px-6 !py-3">
                        Mulai Melapor <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                    <a href="#alur" class="btn-secondary !border-white/20 !bg-white/5 !px-6 !py-3 !text-white hover:!bg-white/10">
                        Lihat alur kerja
                    </a>
                </div>

                <dl class="mt-10 grid max-w-lg grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs text-slate-400">Peran</dt>
                        <dd class="mt-1 text-2xl font-bold">3</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs text-slate-400">Ambang konfirmasi</dt>
                        <dd class="mt-1 text-2xl font-bold">0,85</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-xs text-slate-400">Mode gagal AI</dt>
                        <dd class="mt-1 text-2xl font-bold">Fail-open</dd>
                    </div>
                </dl>
            </div>

            <div class="relative">
                <div class="absolute -inset-4 rounded-[2rem] bg-gradient-to-tr from-indigo-500/20 to-sky-400/10 blur-2xl"></div>
                <div class="relative rounded-[1.75rem] border border-white/10 bg-slate-900/80 p-5 shadow-2xl backdrop-blur">
                    <div class="flex items-center justify-between border-b border-white/10 pb-4">
                        <div>
                            <p class="text-xs uppercase tracking-widest text-slate-400">Contoh pemeriksaan</p>
                            <p class="mt-1 font-semibold">AC bocor — Ruang 3.2</p>
                        </div>
                        <span class="badge bg-amber-400/15 text-amber-200 ring-amber-400/30">Dugaan Duplikat</span>
                    </div>
                    <div class="space-y-4 pt-4 text-sm">
                        <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Laporan baru</p>
                            <p class="mt-1 text-slate-200">“Air menetes dari AC dekat meja dosen, lantai jadi licin.”</p>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-400">
                            <span class="h-px flex-1 bg-white/10"></span>
                            <span class="rounded-full border border-white/10 px-3 py-1">Gemini menganalisis 3 kandidat</span>
                            <span class="h-px flex-1 bg-white/10"></span>
                        </div>
                        <div class="rounded-xl border border-amber-400/20 bg-amber-400/5 p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-300">Laporan aktif mirip</p>
                            <p class="mt-1 text-slate-200">LPR-2026-000001 · “AC bocor, air menetes ke lantai dekat meja dosen.”</p>
                            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/10">
                                <div class="h-full w-[72%] rounded-full bg-amber-400"></div>
                            </div>
                            <p class="mt-1.5 text-[11px] text-amber-200">Kemiripan 0,72 · di bawah ambang konfirmasi 0,85</p>
                        </div>
                        <div class="flex items-center gap-2 rounded-xl bg-emerald-400/10 p-3 text-xs text-emerald-200">
                            <x-icon name="shield" class="h-4 w-4" />
                            Keputusan akhir tetap di Petugas Sarpras.
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="alur" class="pt-6">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-300">Alur kerja</p>
            <h2 class="mt-2 text-2xl font-bold sm:text-3xl">Empat lapisan yang menjaga data tetap bersih</h2>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['01', 'Cek pasti', 'Foto dengan SHA-256 identik dan pelapor yang sama langsung dikenali tanpa AI.'],
                    ['02', 'Penilaian AI', 'Gemini membandingkan deskripsi dengan maksimal 10 laporan aktif pada fasilitas yang sama.'],
                    ['03', 'Ambang keputusan', '≥ 0,85 duplikat terkonfirmasi, ≥ 0,5 dugaan duplikat. Di bawahnya dianggap unik.'],
                    ['04', 'Tinjauan Sarpras', 'Petugas memutuskan gabungkan atau nyatakan bukan duplikat. Semua keputusan tercatat.'],
                ] as [$no, $title, $body])
                    <article class="rounded-2xl border border-white/10 bg-white/5 p-5">
                        <span class="text-xs font-black tracking-widest text-indigo-300">{{ $no }}</span>
                        <h3 class="mt-3 font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ $body }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="mt-14 grid gap-4 sm:grid-cols-3">
            @foreach([
                ['Pelapor', 'Membuat laporan dengan foto, memantau status, menjadi pendukung laporan yang sama, dan memberi feedback setelah selesai.'],
                ['Petugas Sarpras', 'Meninjau dugaan duplikat, menetapkan prioritas, memproses perbaikan, dan menutup laporan.'],
                ['Superadmin', 'Mengelola akun, master data fasilitas, statistik, serta mengaudit hasil pemeriksaan AI.'],
            ] as [$role, $body])
                <div class="rounded-2xl border border-white/10 bg-slate-900/60 p-5">
                    <h3 class="font-semibold text-white">{{ $role }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ $body }}</p>
                </div>
            @endforeach
        </section>

        <p class="mt-14 text-center text-xs text-slate-500">
            Dibangun dengan Laravel, Blade, Tailwind CSS, Chart.js, Gemini API, dan Supabase.
        </p>
    </main>
</div>
@endsection
