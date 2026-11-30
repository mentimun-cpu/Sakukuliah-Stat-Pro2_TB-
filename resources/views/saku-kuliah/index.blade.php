<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SakuKuliah — Bedah Draf & Anti-Tabrakan Minggu Kuliah</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
<div class="max-w-5xl mx-auto px-4 py-8">
    <header class="mb-6 border-b border-slate-200 pb-4">
        <h1 class="text-2xl font-bold text-slate-900">SakuKuliah</h1>
        <p class="text-sm text-slate-600 mt-1">
            Asisten Bedah Celah Argumen Draf & Perencana Minggu Kuliah Anti-Tabrakan
        </p>
        <div class="mt-3 p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">
            <strong>Catatan Etika & Batas Peran:</strong> Hasil analisis draf dan jadwal merupakan rekomendasi awal berbantuan AI.
            Keputusan substansi akademik tetap berada pada mahasiswa dan dosen pembimbing, serta jangan mengunggah data pribadi sensitif orang lain.
        </div>
    </header>

    {{-- Ringkasan Telemetri Modul 10 & 13 --}}
    <section class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6 text-center">
        <div class="bg-white p-3 rounded-lg border border-slate-200">
            <div class="text-xs text-slate-500">Total Panggilan</div>
            <div class="text-lg font-semibold">{{ $metrics['total_calls'] }}</div>
        </div>
        <div class="bg-white p-3 rounded-lg border border-slate-200">
            <div class="text-xs text-slate-500">Valid Skema</div>
            <div class="text-lg font-semibold text-emerald-600">{{ $metrics['valid_rate'] }}%</div>
        </div>
        <div class="bg-white p-3 rounded-lg border border-slate-200">
            <div class="text-xs text-slate-500">Cache Hit</div>
            <div class="text-lg font-semibold text-indigo-600">{{ $metrics['cache_hits'] }}</div>
        </div>
        <div class="bg-white p-3 rounded-lg border border-slate-200">
            <div class="text-xs text-slate-500">Rata-rata Latensi</div>
            <div class="text-lg font-semibold">{{ $metrics['avg_latency_ms'] }} ms</div>
        </div>
        <div class="bg-white p-3 rounded-lg border border-slate-200">
            <div class="text-xs text-slate-500">Estimasi Biaya</div>
            <div class="text-lg font-semibold">${{ number_format($metrics['total_cost_usd'], 4) }}</div>
        </div>
    </section>

    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error') || $errors->any())
        <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-800">
            {{ session('error') ?? $errors->first() }}
        </div>
    @endif

    <div class="grid md:grid-cols-2 gap-6">
        {{-- KOLOM 1: BEDAH CELAH ARGUMEN --}}
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900 mb-3">1. Bedah Celah Argumen Draf</h2>
            <form action="{{ route('sakukuliah.draft') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Judul / Topik Draf</label>
                    <input type="text" name="judul_draf" required placeholder="Contoh: Bab 1 Proposal Sistem Informasi"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Paragraf / Bagian Draf Tulisan</label>
                    <textarea name="draf_tulisan" rows="7" required
                              placeholder="Tempelkan paragraf argumen atau latar belakang masalah di sini..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium py-2.5 rounded-lg">
                    Bedah Celah Argumen
                </button>
            </form>

            @php $draft = session('latest_draft') ?? $recentDrafts->first(); @endphp
            @if($draft && $draft->critique_json)
                <div class="mt-5 pt-4 border-t border-slate-200 space-y-3 text-sm">
                    <div class="font-semibold text-slate-900">Hasil Analisis: {{ $draft->judul_draf }}</div>
                    <div>
                        <span class="font-medium text-rose-700">Celah Logika Terdeteksi:</span>
                        <ul class="list-disc pl-5 text-slate-700 mt-1 space-y-1">
                            @foreach($draft->critique_json['celah_logika'] ?? [] as $celah)
                                <li>{{ $celah }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <span class="font-medium text-indigo-700">Simulasi Pertanyaan Bimbingan:</span>
                        <ul class="list-disc pl-5 text-slate-700 mt-1 space-y-1">
                            @foreach($draft->critique_json['pertanyaan_bimbingan'] ?? [] as $tanya)
                                <li>{{ $tanya }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <span class="font-medium text-emerald-700">Saran Perbaikan:</span>
                        <ul class="list-disc pl-5 text-slate-700 mt-1 space-y-1">
                            @foreach($draft->critique_json['saran_perbaikan'] ?? [] as $saran)
                                <li>{{ $saran }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM 2: ANTI-TABRAKAN MINGGU KULIAH --}}
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900 mb-3">2. Anti-Tabrakan Minggu Kuliah</h2>
            <form action="{{ route('sakukuliah.schedule') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Label Minggu</label>
                    <input type="text" name="nama_minggu" required placeholder="Contoh: Minggu ke-10 (Menjelang UTS)"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">
                        Jadwal Tetap (Format: <code>Kegiatan | Hari | HH:MM | HH:MM</code>)
                    </label>
                    <textarea name="jadwal_raw" rows="4" required
                              placeholder="Kuliah Pemrograman Web | Senin | 08:00 | 10:30&#10;Rapat Himpunan | Senin | 10:00 | 12:00"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">
                        Daftar Tugas (Format: <code>Nama Tugas | Tenggat | Estimasi Jam</code>)
                    </label>
                    <textarea name="tugas_raw" rows="3" required
                              placeholder="Laporan Praktikum | Rabu | 3&#10;Revisi Bab 1 Proposal | Jumat | 4"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono"></textarea>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2.5 rounded-lg">
                    Cek Bentrok & Susun Rencana
                </button>
            </form>

            @php $plan = session('latest_plan') ?? $recentPlans->first(); @endphp
            @if($plan && $plan->hasil_kalkulasi_json)
                <div class="mt-5 pt-4 border-t border-slate-200 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-900">{{ $plan->nama_minggu }}</span>
                        <span class="px-2 py-0.5 rounded text-xs font-medium {{ ($plan->hasil_kalkulasi_json['status_beban'] ?? '') === 'TERJANGKAU' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $plan->hasil_kalkulasi_json['status_beban'] ?? '-' }}
                        </span>
                    </div>

                    @if(!empty($plan->hasil_kalkulasi_json['daftar_bentrok']))
                        <div class="p-2.5 rounded bg-rose-50 border border-rose-200 text-xs text-rose-800">
                            <strong>Jadwal Bentrok Terdeteksi (Kalkulasi Sistem):</strong>
                            <ul class="list-disc pl-4 mt-1">
                                @foreach($plan->hasil_kalkulasi_json['daftar_bentrok'] as $b)
                                    <li>{{ $b['hari'] }}: {{ $b['item_1'] }} vs {{ $b['item_2'] }} ({{ $b['rentang_bentrok'] }})</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($plan->rencana_ai_json)
                        <div>
                            <span class="font-medium text-slate-800">Alokasi Blok Belajar Disarankan:</span>
                            <ul class="list-disc pl-5 text-slate-700 mt-1 space-y-1 text-xs">
                                @foreach($plan->rencana_ai_json['rencana_blok_belajar'] ?? [] as $blok)
                                    <li>
                                        <strong>{{ $blok['hari'] }} ({{ $blok['durasi_jam'] }} jam):</strong>
                                        {{ $blok['fokus_tugas'] }} — {{ $blok['catatan'] }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
