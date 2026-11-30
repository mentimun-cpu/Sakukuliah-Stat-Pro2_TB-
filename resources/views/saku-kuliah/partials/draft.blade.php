<!-- FORM 1: BEDAH DRAF -->
<div class="bg-white dark:bg-[#161615] p-6 rounded-xl shadow-sm border border-[#e3e3e0] dark:border-[#3E3E3A]">
    <h2 class="text-lg font-semibold text-[#F53003] dark:text-[#FF4433] mb-1">Bedah Celah Argumen Draf</h2>
    <p class="text-xs text-[#706f6c] dark:text-[#A1A09A] mb-4">Temukan lompatan logika dan pertanyaan kritis sebelum bimbingan.</p>

    <form action="{{ route('sakukuliah.draf') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Judul Sesi / Bab</label>
            <input type="text" name="judul_sesi" value="{{ old('judul_sesi') }}" required placeholder="Contoh: Bab 1 Latar Belakang Skripsi"
                   class="w-full rounded-lg border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#F53003]/40 focus:border-[#F53003]">
        </div>
        <div>
            <label class="block text-xs font-medium text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Jenis Dokumen</label>
            <select name="jenis_dokumen"
                    class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#F53003]/40 focus:border-[#F53003]">
                <option value="Esai" @selected(old('jenis_dokumen') === 'Esai')>Esai</option>
                <option value="Makalah" @selected(old('jenis_dokumen') === 'Makalah')>Makalah</option>
                <option value="Proposal Skripsi" @selected(old('jenis_dokumen') === 'Proposal Skripsi')>Proposal Skripsi</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-[#1b1b18] dark:text-[#EDEDEC] mb-1">Tempel Paragraf / Draf Tulisan</label>
            <textarea name="draf_teks" rows="6" required
                      placeholder="Tempel draf argumenmu di sini (minimal 40 karakter)..."
                      class="w-full rounded-lg border-[#e3e3e0] dark:border-[#3E3E3A] bg-white dark:bg-[#0a0a0a] border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#F53003]/40 focus:border-[#F53003]">{{ old('draf_teks') }}</textarea>
        </div>
        <button type="submit"
                class="w-full bg-[#F53003] hover:bg-[#d32a02] dark:bg-[#F61500] dark:hover:bg-[#d91400] text-white font-medium py-2.5 px-4 rounded-lg text-sm transition cursor-pointer">
            Bedah Draf Sekarang
        </button>
    </form>
</div>

<!-- RIWAYAT BEDAH DRAF -->
@if(isset($riwayat) && $riwayat->isNotEmpty())
<section class="bg-white dark:bg-[#161615] p-6 rounded-xl shadow-sm border border-[#e3e3e0] dark:border-[#3E3E3A] mt-6">
    <h2 class="text-base font-semibold mb-4 text-[#1b1b18] dark:text-[#EDEDEC]">Hasil Bedah Draf Sebelumnya</h2>

    @foreach ($riwayat as $item)
        @php
            $isError = strtoupper((string) $item->status) === 'ERROR';
            $critique = is_array($item->hasil_terstruktur) ? ($item->hasil_terstruktur['critique'] ?? null) : null;
            $errorText = ($item->hasil_akhir && trim($item->hasil_akhir) !== 'Analisis selesai.')
                ? $item->hasil_akhir
                : 'Terjadi kesalahan saat memproses analisis AI. Silakan periksa API Key, nama model Gemini di .env, atau coba kirim ulang draf.';
        @endphp

        <div class="border rounded-lg p-4 mb-4
                    {{ $isError ? 'border-rose-300 dark:border-rose-900/60 bg-rose-50/40 dark:bg-rose-950/15' : 'border-[#e3e3e0] dark:border-[#3E3E3A]' }}
                    {{ session('active_session') == $item->id ? 'ring-2 ring-[#F53003]' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-block text-[11px] font-semibold px-2.5 py-0.5 rounded-full
                                 {{ $isError ? 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                        {{ $isError ? 'ERROR' : 'VALID' }}
                    </span>
                    <span class="font-semibold text-sm">{{ $item->judul_sesi }}</span>
                    @if($item->input_sekunder)
                        <span class="text-[11px] text-[#706f6c] dark:text-[#A1A09A]">({{ $item->input_sekunder }})</span>
                    @endif
                </div>
                <div class="flex items-center gap-3 text-xs text-[#706f6c] dark:text-[#A1A09A] flex-wrap">
                    <span>Latensi: <strong>{{ $item->latency_ms }} ms</strong></span>
                    <span>Token: <strong>{{ $item->estimasi_token }}</strong></span>
                    @if ($item->dari_cache)
                        <span class="bg-sky-100 dark:bg-sky-900/40 text-sky-800 dark:text-sky-300 px-2 py-0.5 rounded font-medium">CACHE HIT</span>
                    @endif

                    <form action="{{ route('sakukuliah.session.destroy', $item->id) }}" method="POST"
                          onsubmit="if (window.SakuKuliahStore) { window.SakuKuliahStore.removeDraft({{ $item->id }}); } return confirm('Hapus riwayat analisis draf ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-2.5 py-1 rounded-md text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 border border-rose-200 dark:border-rose-900/50 transition cursor-pointer">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>

            @if ($isError)
                <div class="p-3.5 rounded-lg bg-rose-100/70 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 text-xs text-rose-800 dark:text-rose-200 leading-relaxed">
                    <strong>Pesan Kesalahan:</strong> {{ $errorText }}
                </div>
            @elseif (is_array($critique))
                <div class="space-y-3 text-xs leading-relaxed">
                    <div>
                        <p class="font-semibold text-rose-600 dark:text-rose-400 mb-1">Celah Logika Terdeteksi</p>
                        <ul class="list-disc pl-5 space-y-1 text-[#1b1b18] dark:text-[#EDEDEC]">
                            @foreach ($critique['celah_logika'] ?? [] as $celah)
                                <li>{{ $celah }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="font-semibold text-[#F53003] dark:text-[#FF4433] mb-1">Simulasi Pertanyaan Bimbingan</p>
                        <ul class="list-disc pl-5 space-y-1 text-[#1b1b18] dark:text-[#EDEDEC]">
                            @foreach ($critique['pertanyaan_bimbingan'] ?? [] as $tanya)
                                <li>{{ $tanya }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="font-semibold text-emerald-600 dark:text-emerald-400 mb-1">Saran Perbaikan</p>
                        <ul class="list-disc pl-5 space-y-1 text-[#1b1b18] dark:text-[#EDEDEC]">
                            @foreach ($critique['saran_perbaikan'] ?? [] as $saran)
                                <li>{{ $saran }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @else
                <pre class="whitespace-pre-wrap text-xs bg-[#0f172a] text-slate-100 p-4 rounded-lg font-mono leading-relaxed">{{ $item->hasil_akhir }}</pre>
            @endif
        </div>
    @endforeach
</section>
@endif

@if(isset($draftSync))
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.SakuKuliahStore) {
        window.SakuKuliahStore.mergeServer({ drafts: @json($draftSync) });
    }
});
</script>
@endif
