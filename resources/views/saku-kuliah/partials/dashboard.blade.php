@php
    $syncPayload = $syncPayload ?? [
        'schedules' => [],
        'deadlines' => [],
        'calendarEvents' => [],
        'drafts' => [],
        'weeklyAnalyses' => [],
    ];
    $weeklyAnalyses = $weeklyAnalyses ?? ($syncPayload['weeklyAnalyses'] ?? []);
@endphp

<div x-data="dashboardApp(@js($syncPayload))" class="space-y-6">
    {{-- Kartu Ringkasan Mahasiswa --}}
    <div class="grid gap-4 sm:grid-cols-3">
        {{-- Kartu 1: Tugas Mendekati Tenggat --}}
        <div class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
            <div class="flex items-center justify-between">
                <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">Tugas Mendekati Tenggat</p>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#F53003]/10 text-[#F53003] dark:text-[#FF4433] font-medium">
                    7 Hari
                </span>
            </div>
            <p class="mt-2 text-2xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]" x-text="upcomingDeadlines.length + ' Tugas'"></p>
            <p class="mt-1.5 text-[11px] text-[#706f6c] dark:text-[#A1A09A] truncate"
               x-text="upcomingDeadlines.length > 0 ? ('Terdekat: ' + upcomingDeadlines[0].title + ' (' + upcomingDeadlines[0].date + ')') : 'Belum ada tenggat dalam 7 hari ke depan'"></p>
        </div>

        {{-- Kartu 2: Jadwal Kuliah Hari Ini --}}
        <div class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
            <div class="flex items-center justify-between">
                <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">Jadwal Kuliah Hari Ini</p>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#e3e3e0]/60 dark:bg-[#2a2a28] text-[#706f6c] dark:text-[#A1A09A] font-medium"
                      x-text="todayDayName"></span>
            </div>
            <p class="mt-2 text-2xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]" x-text="todaySchedules.length + ' Kegiatan'"></p>
            <p class="mt-1.5 text-[11px] text-[#706f6c] dark:text-[#A1A09A] truncate"
               x-text="todaySchedules.length > 0 ? (todaySchedules[0].mulai + ' — ' + todaySchedules[0].nama) : 'Tidak ada jadwal tetap hari ini'"></p>
        </div>

        {{-- Kartu 3: Draf Tugas Diperiksa --}}
        <div class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
            <div class="flex items-center justify-between">
                <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">Riwayat Periksa Tugas</p>
                <a href="{{ route('arguments.index') }}" class="text-[11px] text-[#F53003] dark:text-[#FF4433] hover:underline font-medium">
                    Periksa &rarr;
                </a>
            </div>
            <p class="mt-2 text-2xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]" x-text="store.drafts.length + ' Draf'"></p>
            <p class="mt-1.5 text-[11px] text-[#706f6c] dark:text-[#A1A09A]"
               x-text="validDraftCount + ' valid · ' + errorDraftCount + ' perlu ulang'"></p>
        </div>
    </div>

    {{-- Kalender Bulanan & Daftar Agenda + Mark Complete + Delete --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- KOLOM KIRI: Daftar Agenda & Jadwal Hari Ini --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Daftar Agenda &amp; Tenggat Tugas</h2>
                <div class="flex items-center gap-2">
                    <span class="text-xs px-2.5 py-1 bg-[#e3e3e0]/70 dark:bg-[#2a2a28] rounded-md text-[#706f6c] dark:text-[#A1A09A]"
                          x-text="selectedDate ? 'Tanggal: ' + selectedDate : 'Semua Agenda'"></span>
                    <button type="button"
                            x-show="selectedDate"
                            @click="selectedDate = null"
                            class="text-xs text-[#F53003] dark:text-[#FF4433] hover:underline cursor-pointer">
                        Tampilkan Semua
                    </button>
                </div>
            </div>

            <div class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                <template x-if="filteredEvents.length === 0">
                    <div class="text-center py-6">
                        <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">Belum ada agenda atau deadline pada tanggal ini.</p>
                        <a href="{{ route('tasks.index') }}"
                           class="inline-block mt-3 text-xs font-medium px-3.5 py-2 rounded-lg bg-[#F53003] hover:bg-[#d32a02] text-white transition">
                            + Tambah Jadwal &amp; Tugas
                        </a>
                    </div>
                </template>

                <ul class="divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]" x-show="filteredEvents.length > 0">
                    <template x-for="ev in filteredEvents" :key="ev.id">
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <button type="button"
                                        @click="toggleComplete(ev.id)"
                                        :title="isCompleted(ev.id) ? 'Tandai belum selesai' : 'Tandai selesai (Mark Complete)'"
                                        class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition cursor-pointer"
                                        :class="isCompleted(ev.id)
                                            ? 'bg-emerald-600 border-emerald-600 text-white'
                                            : 'border-[#cbd5e1] dark:border-[#52524c] hover:border-[#F53003]'">
                                    <svg x-show="isCompleted(ev.id)" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>

                                <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                      :class="ev.type === 'deadline' ? 'bg-[#F53003]' : 'bg-sky-500'"></span>

                                <div class="min-w-0">
                                    <p class="text-sm font-medium truncate"
                                       :class="isCompleted(ev.id) ? 'line-through text-[#706f6c] dark:text-[#A1A09A]' : ''"
                                       x-text="ev.title"></p>
                                    <p class="text-[11px] text-[#706f6c] dark:text-[#A1A09A]" x-text="ev.date"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span x-show="isCompleted(ev.id)"
                                      class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-semibold">
                                    Selesai
                                </span>
                                <span class="text-[11px] px-2 py-0.5 rounded-full"
                                      :class="ev.type === 'deadline'
                                            ? 'bg-[#F53003]/10 text-[#F53003] dark:text-[#FF4433]'
                                            : 'bg-sky-500/10 text-sky-600 dark:text-sky-400'"
                                      x-text="ev.type === 'deadline' ? 'Deadline' : 'Rencana'"></span>
                                <button type="button"
                                        @click="deleteAgendaItem(ev)"
                                        title="Hapus agenda"
                                        class="p-1.5 rounded-md text-[#706f6c] hover:text-rose-600 hover:bg-rose-500/10 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Jadwal Kuliah Hari Ini --}}
            <div class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]" x-text="'Jadwal Tetap — ' + todayDayName"></h3>
                    <a href="{{ route('tasks.index') }}" class="text-xs text-[#F53003] dark:text-[#FF4433] hover:underline">+ Kelola Jadwal</a>
                </div>
                <template x-if="todaySchedules.length === 0">
                    <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">Tidak ada jadwal tetap tercatat untuk hari ini.</p>
                </template>
                <ul class="divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]" x-show="todaySchedules.length > 0">
                    <template x-for="item in todaySchedules" :key="item.id">
                        <li class="py-2.5 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <button type="button"
                                        @click="toggleComplete(item.id)"
                                        :title="isCompleted(item.id) ? 'Tandai belum selesai' : 'Tandai selesai'"
                                        class="w-4 h-4 rounded border flex items-center justify-center shrink-0 transition cursor-pointer"
                                        :class="isCompleted(item.id)
                                            ? 'bg-emerald-600 border-emerald-600 text-white'
                                            : 'border-[#cbd5e1] dark:border-[#52524c] hover:border-[#F53003]'">
                                    <svg x-show="isCompleted(item.id)" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                                <span class="font-medium truncate text-[#1b1b18] dark:text-[#EDEDEC]"
                                      :class="isCompleted(item.id) ? 'line-through text-[#706f6c] dark:text-[#A1A09A]' : ''"
                                      x-text="item.nama"></span>
                            </div>
                            <span class="font-mono text-[#706f6c] dark:text-[#A1A09A] shrink-0" x-text="item.mulai + ' - ' + item.selesai"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        {{-- KOLOM KANAN: Kalender Bulanan --}}
        <div class="lg:col-span-1">
            <div class="p-4 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A] sticky top-24">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-1">
                        <button type="button" @click="prevMonth()" class="p-1 rounded-md hover:bg-gray-100 dark:hover:bg-[#3E3E3A] text-[#706f6c] dark:text-[#A1A09A] transition-colors cursor-pointer" title="Bulan Sebelumnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </button>
                        <span class="font-semibold text-sm text-[#1b1b18] dark:text-[#EDEDEC] w-28 text-center" x-text="monthNames[currentMonth] + ' ' + currentYear"></span>
                        <button type="button" @click="nextMonth()" class="p-1 rounded-md hover:bg-gray-100 dark:hover:bg-[#3E3E3A] text-[#706f6c] dark:text-[#A1A09A] transition-colors cursor-pointer" title="Bulan Selanjutnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </button>
                    </div>
                    <button type="button" @click="goToToday()" class="text-xs px-2.5 py-1 bg-[#F53003] hover:bg-[#d32a02] text-white rounded-md transition-colors cursor-pointer">
                        Hari Ini
                    </button>
                </div>

                {{-- Mobile Weekly Strip --}}
                <div class="flex justify-between gap-1 mb-4 lg:hidden overflow-x-auto pb-2">
                    <template x-for="day in getWeekDays()" :key="day.date">
                        <button type="button" @click="selectDate(day.date)"
                                class="flex flex-col items-center p-2 rounded-md min-w-[40px]"
                                :class="selectedDate === day.date ? 'bg-[#F53003] text-white' : 'text-[#706f6c] dark:text-[#A1A09A] hover:bg-gray-200 dark:hover:bg-[#3E3E3A]'">
                            <span class="text-[10px] uppercase" x-text="day.dayName"></span>
                            <span class="text-sm font-bold" x-text="day.dayNumber"></span>
                            <div class="flex gap-0.5 mt-1">
                                <template x-if="hasEvent(day.date, 'deadline')"><span class="w-1.5 h-1.5 rounded-full bg-[#F53003]" :class="selectedDate === day.date ? '!bg-white' : ''"></span></template>
                                <template x-if="hasEvent(day.date, 'schedule')"><span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span></template>
                            </div>
                        </button>
                    </template>
                </div>

                {{-- Desktop Grid --}}
                <div class="hidden lg:grid grid-cols-7 gap-1 text-center text-xs">
                    <template x-for="dayName in ['Sen','Sel','Rab','Kam','Jum','Sab','Min']">
                        <div class="text-[#A1A09A] font-medium mb-2" x-text="dayName"></div>
                    </template>
                    <template x-for="i in firstDayOffset">
                        <div></div>
                    </template>
                    <template x-for="day in daysInMonth">
                        <button type="button" @click="selectDate(day.date)"
                                class="relative flex flex-col items-center justify-center p-2 rounded-md transition-colors cursor-pointer"
                                :class="{
                                    'bg-[#F53003] text-white': selectedDate === day.date,
                                    'ring-1 ring-[#F53003] text-[#F53003]': isToday(day.date) && selectedDate !== day.date,
                                    'hover:bg-gray-100 dark:hover:bg-[#2a2a28] text-[#1b1b18] dark:text-[#EDEDEC]': selectedDate !== day.date
                                }">
                            <span x-text="day.dayNumber"></span>
                            <div class="absolute bottom-1 flex gap-0.5">
                                <template x-if="hasEvent(day.date, 'deadline')"><span class="w-1.5 h-1.5 rounded-full bg-[#F53003]" :class="selectedDate === day.date ? '!bg-white' : ''"></span></template>
                                <template x-if="hasEvent(day.date, 'schedule')"><span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span></template>
                            </div>
                        </button>
                    </template>
                </div>

                <div class="mt-4 pt-3 border-t border-[#e3e3e0] dark:border-[#3E3E3A] flex items-center justify-between text-[11px] text-[#706f6c] dark:text-[#A1A09A]">
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#F53003]"></span> Deadline Tugas</span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-sky-500"></span> Rencana Mingguan</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Hasil Analisis Rencana Mingguan Langsung di Dashboard --}}
    <section class="p-5 rounded-xl bg-white dark:bg-[#161615] border border-[#e3e3e0] dark:border-[#3E3E3A] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Hasil Analisis Rencana Mingguan</h2>
                <p class="text-xs text-[#706f6c] dark:text-[#A1A09A]">Ringkasan kalkulasi bentrok, jam luang, dan blok belajar langsung tanpa perlu pindah halaman.</p>
            </div>
            <a href="{{ route('tasks.index') }}"
               class="text-xs font-medium px-3.5 py-2 rounded-lg bg-[#F53003] hover:bg-[#d32a02] text-white transition">
                + Buat Rencana Baru
            </a>
        </div>

        @if (empty($weeklyAnalyses))
            <p class="text-xs text-[#706f6c] dark:text-[#A1A09A] py-2">
                Belum ada analisis rencana mingguan. Klik <strong>+ Buat Rencana Baru</strong> untuk mengecek bentrok dan menyusun blok belajar.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($weeklyAnalyses as $analysis)
                    @php
                        $isError = strtoupper((string) ($analysis['status'] ?? '')) === 'ERROR';
                        $kalkulasi = is_array($analysis['kalkulasi'] ?? null) ? $analysis['kalkulasi'] : null;
                        $rencana = is_array($analysis['rencana'] ?? null) ? $analysis['rencana'] : null;
                    @endphp
                    <div class="border rounded-xl p-4 {{ $isError ? 'border-rose-300 dark:border-rose-900/60 bg-rose-50/30 dark:bg-rose-950/10' : 'border-[#e3e3e0] dark:border-[#3E3E3A]' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $isError ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                                    {{ $analysis['status'] ?? 'VALID' }}
                                </span>
                                <span class="font-semibold text-sm text-[#1b1b18] dark:text-[#EDEDEC]">{{ $analysis['judul_sesi'] }}</span>
                                @if (!empty($kalkulasi['status_beban']))
                                    <span class="text-[11px] px-2 py-0.5 rounded-md font-medium bg-[#e3e3e0]/70 dark:bg-[#2a2a28] text-[#1b1b18] dark:text-[#EDEDEC]">
                                        Beban: {{ $kalkulasi['status_beban'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="text-xs text-[#706f6c] dark:text-[#A1A09A]">{{ $analysis['created_at'] ?? '' }}</span>
                                <form action="{{ $analysis['delete_url'] }}" method="POST"
                                      onsubmit="return confirm('Hapus riwayat rencana mingguan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-md text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 border border-rose-200 dark:border-rose-900/50 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>

                        @if (is_array($kalkulasi))
                            <div class="grid grid-cols-3 gap-2 mb-3 text-xs">
                                <div class="p-2.5 rounded-lg bg-[#FDFDFC] dark:bg-[#0a0a0a] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                                    <span class="text-[#706f6c] dark:text-[#A1A09A] block text-[11px]">Bentrok Jadwal</span>
                                    <strong class="text-sm">{{ $kalkulasi['jumlah_bentrok'] ?? 0 }}</strong>
                                </div>
                                <div class="p-2.5 rounded-lg bg-[#FDFDFC] dark:bg-[#0a0a0a] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                                    <span class="text-[#706f6c] dark:text-[#A1A09A] block text-[11px]">Sisa Jam Luang</span>
                                    <strong class="text-sm">{{ $kalkulasi['total_sisa_jam_luang_mingguan'] ?? 0 }} jam</strong>
                                </div>
                                <div class="p-2.5 rounded-lg bg-[#FDFDFC] dark:bg-[#0a0a0a] border border-[#e3e3e0] dark:border-[#3E3E3A]">
                                    <span class="text-[#706f6c] dark:text-[#A1A09A] block text-[11px]">Estimasi Tugas</span>
                                    <strong class="text-sm">{{ $kalkulasi['total_estimasi_jam_tugas'] ?? 0 }} jam</strong>
                                </div>
                            </div>
                        @endif

                        @if (is_array($rencana) && !empty($rencana['rencana_blok_belajar']))
                            <div class="mb-3 space-y-1.5">
                                <p class="text-xs font-semibold text-[#1b1b18] dark:text-[#EDEDEC]">Blok Belajar Disarankan:</p>
                                <ul class="list-disc pl-5 text-xs space-y-1 text-[#1b1b18] dark:text-[#EDEDEC]">
                                    @foreach ($rencana['rencana_blok_belajar'] as $blok)
                                        <li>
                                            <strong>{{ $blok['hari'] ?? '-' }} ({{ $blok['durasi_jam'] ?? '-' }} jam):</strong>
                                            {{ $blok['fokus_tugas'] ?? '-' }}
                                            @if (!empty($blok['catatan']))
                                                <span class="text-[#706f6c] dark:text-[#A1A09A]">— {{ $blok['catatan'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <pre class="whitespace-pre-wrap text-xs bg-[#0f172a] text-slate-100 p-3.5 rounded-lg font-mono leading-relaxed">{{ $analysis['hasil_akhir'] }}</pre>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('dashboardApp', (serverPayload) => ({
        store: { schedules: [], deadlines: [], calendarEvents: [], drafts: [], completedIds: [], dismissedIds: [] },
        selectedDate: null,
        currentMonth: new Date().getMonth(),
        currentYear: new Date().getFullYear(),
        monthNames: ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"],
        dayNamesId: ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"],

        init() {
            this.store = window.SakuKuliahStore.mergeServer(serverPayload);
            this.selectedDate = this.formatDate(new Date());

            window.addEventListener('sakukuliah:updated', (e) => {
                if (e.detail) this.store = e.detail;
            });
            window.addEventListener('storage', () => {
                this.store = window.SakuKuliahStore.read();
            });
        },

        get todayDayName() {
            return this.dayNamesId[new Date().getDay()];
        },

        get todaySchedules() {
            const dismissed = new Set(this.store.dismissedIds || []);
            return (this.store.schedules || [])
                .filter(s => !dismissed.has(s.id))
                .filter(s => (s.hari || '').toLowerCase() === this.todayDayName.toLowerCase());
        },

        get upcomingDeadlines() {
            const dismissed = new Set(this.store.dismissedIds || []);
            const completed = new Set(this.store.completedIds || []);
            const todayStr = this.formatDate(new Date());
            const limitDate = new Date();
            limitDate.setDate(limitDate.getDate() + 7);
            const limitStr = this.formatDate(limitDate);

            return (this.store.deadlines || [])
                .filter(d => !dismissed.has(d.id) && !completed.has(d.id))
                .filter(d => d.date && d.date >= todayStr && d.date <= limitStr)
                .sort((a, b) => a.date.localeCompare(b.date));
        },

        get validDraftCount() {
            return (this.store.drafts || []).filter(d => d.status === 'VALID').length;
        },

        get errorDraftCount() {
            return (this.store.drafts || []).filter(d => d.status === 'ERROR').length;
        },

        get allCalendarEvents() {
            const dismissed = new Set(this.store.dismissedIds || []);
            const events = [...(this.store.calendarEvents || [])];
            const existingKeys = new Set(events.map(e => e.date + '|' + e.title));

            (this.store.deadlines || []).forEach(d => {
                const title = 'Deadline: ' + d.title + (d.estimasi_jam ? ' (' + d.estimasi_jam + ' jam)' : '');
                if (!existingKeys.has(d.date + '|' + title)) {
                    events.push({ id: d.id, session_id: d.session_id, title, date: d.date, type: 'deadline' });
                    existingKeys.add(d.date + '|' + title);
                }
            });

            return events
                .filter(e => !dismissed.has(e.id))
                .sort((a, b) => (a.date || '').localeCompare(b.date || ''));
        },

        get filteredEvents() {
            if (!this.selectedDate) return this.allCalendarEvents;
            return this.allCalendarEvents.filter(e => e.date === this.selectedDate);
        },

        isCompleted(id) {
            return (this.store.completedIds || []).includes(id);
        },

        toggleComplete(id) {
            this.store = window.SakuKuliahStore.toggleComplete(id);
        },

        deleteAgendaItem(ev) {
            if (!confirm('Hapus agenda ini dari daftar?')) return;
            this.store = window.SakuKuliahStore.dismissItem(ev.id);
        },

        formatDate(date) {
            const d = new Date(date);
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${d.getFullYear()}-${month}-${day}`;
        },

        isToday(dateStr) {
            return dateStr === this.formatDate(new Date());
        },

        hasEvent(dateStr, type) {
            return this.allCalendarEvents.some(t => t.date === dateStr && t.type === type);
        },

        selectDate(dateStr) {
            this.selectedDate = dateStr;
        },

        goToToday() {
            const today = new Date();
            this.currentMonth = today.getMonth();
            this.currentYear = today.getFullYear();
            this.selectedDate = this.formatDate(today);
        },

        prevMonth() {
            if (this.currentMonth === 0) {
                this.currentMonth = 11;
                this.currentYear--;
            } else {
                this.currentMonth--;
            }
        },

        nextMonth() {
            if (this.currentMonth === 11) {
                this.currentMonth = 0;
                this.currentYear++;
            } else {
                this.currentMonth++;
            }
        },

        get firstDayOffset() {
            const firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();
            return firstDay === 0 ? 6 : firstDay - 1;
        },

        get daysInMonth() {
            const date = new Date(this.currentYear, this.currentMonth, 1);
            const days = [];
            while (date.getMonth() === this.currentMonth) {
                days.push({ date: this.formatDate(date), dayNumber: date.getDate() });
                date.setDate(date.getDate() + 1);
            }
            return days;
        },

        getWeekDays() {
            const today = new Date();
            const days = [];
            const shortDays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            for (let i = -3; i <= 3; i++) {
                const d = new Date(today);
                d.setDate(today.getDate() + i);
                days.push({ date: this.formatDate(d), dayName: shortDays[d.getDay()], dayNumber: d.getDate() });
            }
            return days;
        }
    }));
});
</script>
