<div class="flex items-center gap-3 px-5 h-16 border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-[#F53003] dark:bg-[#F61500] text-white font-semibold">S</span>
    <span class="font-semibold text-sm">SakuKuliah</span>
</div>

<nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
    @php
        $links = [
            ['route' => 'dashboard',       'label' => 'Dashboard',           'desc' => 'Ringkasan & metrik AI',
             'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['route' => 'arguments.index', 'label' => 'Periksa Tugas', 'desc' => 'Analisis argumen draf',
             'icon' => 'M8 10h8M8 14h5M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['route' => 'tasks.index',     'label' => 'Jadwal',      'desc' => 'Anti-tabrakan mingguan',
             'icon' => 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['route' => 'expenses.index',  'label' => 'Biaya & Pengeluaran', 'desc' => 'Estimasi biaya AI',
             'icon' => 'M12 8c-2.21 0-4 1.34-4 3s1.79 3 4 3 4 1.34 4 3-1.79 3-4 3m0-15v18'],
        ];
    @endphp

    @foreach ($links as $link)
        @php $active = request()->routeIs($link['route']); @endphp
        <a href="{{ route($link['route']) }}"
           class="group flex items-start gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors
                  {{ $active
                        ? 'bg-[#F53003]/10 text-[#F53003] dark:bg-[#FF4433]/15 dark:text-[#FF4433] font-medium'
                        : 'text-[#706f6c] dark:text-[#A1A09A] hover:bg-[#FDFDFC] dark:hover:bg-[#1D1D1B] hover:text-[#1b1b18] dark:hover:text-[#EDEDEC]' }}">
            <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <path d="{{ $link['icon'] }}"/>
            </svg>
            <span class="flex flex-col">
                <span>{{ $link['label'] }}</span>
                <span class="text-[11px] font-normal text-[#A1A09A] dark:text-[#706f6c]">{{ $link['desc'] }}</span>
            </span>
        </a>
    @endforeach
</nav>

<div class="border-t border-[#e3e3e0] dark:border-[#3E3E3A] p-3 text-[11px] text-[#A1A09A]">
    Prompt v1 • <a href="{{ route('sakukuliah.index') }}" class="underline hover:text-[#F53003]">SakuKuliah</a>
</div>