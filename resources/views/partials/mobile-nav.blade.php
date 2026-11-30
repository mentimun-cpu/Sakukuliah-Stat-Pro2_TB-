<nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 h-16 flex items-center justify-around
            bg-white/95 dark:bg-[#161615]/95 backdrop-blur
            border-t border-[#e3e3e0] dark:border-[#3E3E3A]">
    @php
        $tabs = [
            ['route' => 'dashboard',       'label' => 'Dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['route' => 'arguments.index', 'label' => 'Argumen',   'icon' => 'M8 10h8M8 14h5M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['route' => 'tasks.index',     'label' => 'Tugas',     'icon' => 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['route' => 'expenses.index',  'label' => 'Biaya',     'icon' => 'M12 8c-2.21 0-4 1.34-4 3s1.79 3 4 3 4 1.34 4 3-1.79 3-4 3m0-15v18'],
        ];
    @endphp
    @foreach ($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a href="{{ route($tab['route']) }}"
           class="flex flex-col items-center gap-0.5 px-3 py-1 text-[11px]
                  {{ $active ? 'text-[#F53003] dark:text-[#FF4433] font-medium' : 'text-[#706f6c] dark:text-[#A1A09A]' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <path d="{{ $tab['icon'] }}"/>
            </svg>
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>