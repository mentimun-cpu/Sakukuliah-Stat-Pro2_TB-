<!-- FORM 2: ANTI-TABRAKAN MINGGU KULIAH (MULTI-INPUT + DATE PICKER) -->
<div x-data="scheduleFormApp()" class="bg-white dark:bg-[#161615] p-6 rounded-xl shadow-sm border border-[#e3e3e0] dark:border-[#3E3E3A] mb-6">
    <h2 class="text-lg font-semibold text-[#F53003] dark:text-[#FF4433] mb-1">Perencana Minggu Anti-Tabrakan</h2>
    <p class="text-xs text-[#706f6c] dark:text-[#A1A09A] mb-5">Tambahkan beberapa jadwal kuliah &amp; tenggat tugas untuk mendeteksi bentrok secara otomatis.</p>

    <form action="{{ route('sakukuliah.jadwal') }}" method="POST" @submit="syncToLocalStorage()" class="space-y-6">
        @csrf

        <!-- Nama Minggu -->
        <div>
            <label class="block text-xs font-medium text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Nama Minggu / Rencana</label>
            <input type="text" name="judul_sesi" x-model="judulSesi" required
                   class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#F53003]/40 focus:border-[#F53003]">
        </div>

        <!-- MULTI-INPUT JADWAL TETAP -->
        <div class="p-4 rounded-xl bg-[#FDFDFC] dark:bg-[#0a0a0a] border border-[#e3e3e0] dark:border-[#3E3E3A] space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Jadwal Tetap (Kuliah / Praktikum / Rapat)</h3>
                <button type="button" @click="addJadwal()"
                        class="text-xs font-medium px-3 py-1.5 rounded-lg border border-[#F53003]/40 text-[#F53003] dark:text-[#FF4433] hover:bg-[#F53003]/10 transition cursor-pointer">
                    + Tambah Jadwal
                </button>
            </div>

            <template x-for="(item, index) in jadwals" :key="item.uid">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end p-3 rounded-lg bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Nama Mata Kuliah / Kegiatan</label>
                        <input type="text" :name="`jadwal[${index}][nama]`" x-model="item.nama" required
                               placeholder="Contoh: Pemrograman Web"
                               class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Kategori</label>
                        <select :name="`jadwal[${index}][aktivitas]`" x-model="item.aktivitas"
                                class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                            <option value="Kuliah">Kuliah</option>
                            <option value="Praktikum">Praktikum</option>
                            <option value="Rapat">Rapat</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Hari</label>
                        <select :name="`jadwal[${index}][hari]`" x-model="item.hari"
                                class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                            <option value="Minggu">Minggu</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Jam Mulai</label>
                        <input type="time" :name="`jadwal[${index}][mulai]`" x-model="item.mulai" required
                               class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Jam Selesai</label>
                        <input type="time" :name="`jadwal[${index}][selesai]`" x-model="item.selesai" required
                               class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                    </div>
                    <div class="md:col-span-1 flex justify-end">
                        <button type="button" @click="removeJadwal(index)" x-show="jadwals.length > 1"
                                title="Hapus baris jadwal"
                                class="p-2 rounded-lg text-rose-500 hover:bg-rose-500/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <!-- MULTI-INPUT DAFTAR TUGAS (DEADLINE DATE PICKER) -->
        <div class="p-4 rounded-xl bg-[#FDFDFC] dark:bg-[#0a0a0a] border border-[#e3e3e0] dark:border-[#3E3E3A] space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Daftar Tugas &amp; Deadline</h3>
                <button type="button" @click="addTugas()"
                        class="text-xs font-medium px-3 py-1.5 rounded-lg border border-[#F53003]/40 text-[#F53003] dark:text-[#FF4433] hover:bg-[#F53003]/10 transition cursor-pointer">
                    + Tambah Tugas
                </button>
            </div>

            <template x-for="(tugas, index) in tugass" :key="tugas.uid">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end p-3 rounded-lg bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                    <div class="md:col-span-5">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Nama Tugas</label>
                        <input type="text" :name="`tugas[${index}][nama]`" x-model="tugas.nama" required
                               placeholder="Contoh: Laporan Praktikum Basis Data"
                               class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Tanggal Deadline</label>
                        <input type="date" :name="`tugas[${index}][deadline]`" x-model="tugas.deadline" required
                               class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-[#706f6c] dark:text-[#A1A09A] mb-1">Estimasi Jam</label>
                        <input type="number" step="0.5" min="0.5" max="40" :name="`tugas[${index}][estimasi_jam]`" x-model="tugas.estimasi_jam" required
                               class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-2.5 py-2 text-xs focus:outline-none focus:border-[#F53003]">
                    </div>
                    <div class="md:col-span-1 flex justify-end">
                        <button type="button" @click="removeTugas(index)" x-show="tugass.length > 1"
                                title="Hapus baris tugas"
                                class="p-2 rounded-lg text-rose-500 hover:bg-rose-500/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <template x-if="detectedConflicts.length > 0">
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 space-y-1.5">
                <p class="font-semibold flex items-center gap-1.5">
                    <span>Peringatan Bentrok Jadwal Terdeteksi (<span x-text="detectedConflicts.length"></span>):</span>
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <template x-for="(c, idx) in detectedConflicts" :key="idx">
                        <li>
                            <strong x-text="c.hari"></strong>:
                            <span x-text="c.item1"></span> bertabrakan dengan <span x-text="c.item2"></span>
                            (<span class="font-mono" x-text="c.rentang"></span>)
                        </li>
                    </template>
                </ul>
            </div>
        </template>

        <button type="submit"
                class="w-full bg-[#F53003] hover:bg-[#d32a02] dark:bg-[#F61500] dark:hover:bg-[#d91400] text-white font-medium py-2.5 px-4 rounded-lg text-sm transition cursor-pointer">
            Cek Bentrok &amp; Susun Jadwal
        </button>
    </form>
</div>

<!-- RIWAYAT HASIL ANALISIS JADWAL (Kalender sudah dipindahkan ke Dashboard) -->
@if(isset($riwayat) && $riwayat->isNotEmpty())
<section class="bg-white dark:bg-[#161615] p-6 rounded-xl shadow-sm border border-[#e3e3e0] dark:border-[#3E3E3A]">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Riwayat Analisis Jadwal Mingguan</h2>
        <a href="{{ route('dashboard') }}" class="text-xs text-[#F53003] dark:text-[#FF4433] hover:underline">
            Lihat di Kalender Dashboard &rarr;
        </a>
    </div>

    @foreach ($riwayat as $item)
        @php
            $isError = strtoupper((string) $item->status) === 'ERROR';
            $kalkulasi = is_array($item->hasil_terstruktur) ? ($item->hasil_terstruktur['kalkulasi'] ?? null) : null;
        @endphp

        <div class="border rounded-lg p-4 mb-4
                    {{ $isError ? 'border-rose-300 dark:border-rose-900/60 bg-rose-50/40 dark:bg-rose-950/15' : 'border-[#e3e3e0] dark:border-[#3E3E3A]' }}
                    {{ session('active_session') == $item->id ? 'ring-2 ring-[#F53003]' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full
                                 {{ $isError ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                        {{ $isError ? 'ERROR' : 'VALID' }}
                    </span>
                    <span class="font-semibold text-sm">{{ $item->judul_sesi }}</span>
                </div>
                <span class="text-xs text-[#706f6c] dark:text-[#A1A09A]">{{ $item->created_at?->format('d M Y H:i') }}</span>
            </div>

            @if(is_array($kalkulasi) && !empty($kalkulasi['daftar_bentrok']))
                <div class="mb-3 p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 text-xs text-amber-800 dark:text-amber-300">
                    <strong>Bentrok Terdeteksi ({{ count($kalkulasi['daftar_bentrok']) }}):</strong>
                    <ul class="list-disc pl-4 mt-1 space-y-0.5">
                        @foreach($kalkulasi['daftar_bentrok'] as $b)
                            <li>{{ $b['hari'] }}: {{ $b['item_1'] }} vs {{ $b['item_2'] }} ({{ $b['rentang_bentrok'] }})</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($isError)
                <div class="p-3.5 rounded-lg bg-rose-100/70 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 text-xs text-rose-800 dark:text-rose-200">
                    <strong>Pesan Kesalahan:</strong> {{ $item->hasil_akhir }}
                </div>
            @else
                <pre class="whitespace-pre-wrap text-xs bg-[#0f172a] text-slate-100 p-4 rounded-lg font-mono leading-relaxed">{{ $item->hasil_akhir }}</pre>
            @endif
        </div>
    @endforeach
</section>
@endif

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('scheduleFormApp', () => ({
        judulSesi: @js(old('judul_sesi', 'Minggu ke-' . date('W') . ' (' . date('M Y') . ')')),
        jadwals: [
            { uid: 1, nama: '', aktivitas: 'Kuliah', hari: 'Senin', mulai: '08:00', selesai: '10:00' }
        ],
        tugass: [
            { uid: 1, nama: '', deadline: new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10), estimasi_jam: 2 }
        ],

        init() {
            const synced = @json(session('synced_schedule_payload'));
            if (synced && window.SakuKuliahStore) {
                window.SakuKuliahStore.mergeServer(synced);
            }
        },

        addJadwal() {
            this.jadwals.push({
                uid: Date.now() + Math.random(),
                nama: '',
                aktivitas: 'Kuliah',
                hari: 'Senin',
                mulai: '10:00',
                selesai: '12:00'
            });
        },

        removeJadwal(idx) {
            if (this.jadwals.length > 1) this.jadwals.splice(idx, 1);
        },

        addTugas() {
            this.tugass.push({
                uid: Date.now() + Math.random(),
                nama: '',
                deadline: new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10),
                estimasi_jam: 2
            });
        },

        removeTugas(idx) {
            if (this.tugass.length > 1) this.tugass.splice(idx, 1);
        },

        toMinutes(hhmm) {
            if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
            const [h, m] = hhmm.split(':').map(Number);
            return (h * 60) + m;
        },

        toHHMM(mins) {
            const h = String(Math.floor(mins / 60)).padStart(2, '0');
            const m = String(mins % 60).padStart(2, '0');
            return `${h}:${m}`;
        },

        get detectedConflicts() {
            const conflicts = [];
            const existing = (window.SakuKuliahStore ? window.SakuKuliahStore.read().schedules : []) || [];

            const activeNew = this.jadwals
                .map((j, i) => {
                    const start = this.toMinutes(j.mulai);
                    const end = this.toMinutes(j.selesai);
                    return {
                        label: (j.nama && j.nama.trim() !== '') ? `[${j.aktivitas}] ${j.nama.trim()}` : `Jadwal Baru #${i + 1}`,
                        hari: j.hari,
                        start,
                        end,
                        raw: `${j.mulai || '--:--'}-${j.selesai || '--:--'}`
                    };
                })
                .filter(item => item.start !== null && item.end !== null && item.end > item.start);

            // 1. Cek bentrok antar jadwal baru di form
            for (let i = 0; i < activeNew.length; i++) {
                for (let j = i + 1; j < activeNew.length; j++) {
                    if (activeNew[i].hari === activeNew[j].hari &&
                        activeNew[j].start < activeNew[i].end &&
                        activeNew[i].start < activeNew[j].end) {
                        const ovStart = Math.max(activeNew[i].start, activeNew[j].start);
                        const ovEnd = Math.min(activeNew[i].end, activeNew[j].end);
                        conflicts.push({
                            hari: activeNew[i].hari,
                            item1: `${activeNew[i].label} (${activeNew[i].raw})`,
                            item2: `${activeNew[j].label} (${activeNew[j].raw})`,
                            rentang: `${this.toHHMM(ovStart)}-${this.toHHMM(ovEnd)}`
                        });
                    }
                }
            }

            // 2. Cek bentrok jadwal baru terhadap jadwal yang sudah tersimpan
            existing.forEach((oldItem) => {
                const oStart = this.toMinutes(oldItem.mulai);
                const oEnd = this.toMinutes(oldItem.selesai);
                if (oStart === null || oEnd === null || oEnd <= oStart) return;

                activeNew.forEach((newItem) => {
                    if ((oldItem.hari || '').toLowerCase() === (newItem.hari || '').toLowerCase() &&
                        newItem.start < oEnd &&
                        oStart < newItem.end) {
                        const ovStart = Math.max(oStart, newItem.start);
                        const ovEnd = Math.min(oEnd, newItem.end);
                        conflicts.push({
                            hari: newItem.hari,
                            item1: `${newItem.label} (${newItem.raw})`,
                            item2: `${oldItem.nama} (${oldItem.mulai}-${oldItem.selesai})`,
                            rentang: `${this.toHHMM(ovStart)}-${this.toHHMM(ovEnd)}`
                        });
                    }
                });
            });

            return conflicts;
        },

        syncToLocalStorage() {
            if (!window.SakuKuliahStore) return;
            const current = window.SakuKuliahStore.read();

            const newSchedules = this.jadwals
                .filter(j => j.nama.trim() !== '')
                .map((j, i) => ({
                    id: 'local-sch-' + Date.now() + '-' + i,
                    nama: `[${j.aktivitas}] ${j.nama.trim()}`,
                    aktivitas: j.aktivitas,
                    hari: j.hari,
                    mulai: j.mulai,
                    selesai: j.selesai,
                    sesi: this.judulSesi,
                }));

            const newDeadlines = this.tugass
                .filter(t => t.nama.trim() !== '' && t.deadline)
                .map((t, i) => ({
                    id: 'local-tgs-' + Date.now() + '-' + i,
                    title: t.nama.trim(),
                    date: t.deadline,
                    estimasi_jam: t.estimasi_jam,
                    type: 'deadline',
                    sesi: this.judulSesi,
                }));

            window.SakuKuliahStore.write({
                schedules: [...newSchedules, ...current.schedules].slice(0, 50),
                deadlines: [...newDeadlines, ...current.deadlines].slice(0, 50),
            });
        }
    }));
});
</script>