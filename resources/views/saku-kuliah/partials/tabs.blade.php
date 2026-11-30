@php
    $tabItems = [
        ['key' => 'dashboard', 'route' => 'dashboard',       'label' => 'Dashboard'],
        ['key' => 'draft',     'route' => 'arguments.index', 'label' => 'Periksa Tugas'], // <-- Diubah
        ['key' => 'schedule',  'route' => 'tasks.index',     'label' => 'Jadwal'],        // <-- Diubah
        ['key' => 'expenses',  'route' => 'expenses.index',  'label' => 'Biaya'],
    ];
@endphp

<div class="flex gap-1 overflow-x-auto border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
    @foreach ($tabItems as $item)
        @php $isActive = $active === $item['key']; @endphp
        <a href="{{ route($item['route']) }}"
           class="px-4 py-2 text-sm whitespace-nowrap -mb-px border-b-2 transition-colors
                  {{ $isActive
                        ? 'border-[#F53003] dark:border-[#FF4433] text-[#F53003] dark:text-[#FF4433] font-medium'
                        : 'border-transparent text-[#706f6c] dark:text-[#A1A09A] hover:text-[#1b1b18] dark:hover:text-[#EDEDEC]' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</div>
