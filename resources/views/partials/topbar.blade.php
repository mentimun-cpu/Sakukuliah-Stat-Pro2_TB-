<header class="sticky top-0 z-20 h-16 flex items-center gap-3 px-4 sm:px-6 lg:px-8
               bg-[#FDFDFC]/80 dark:bg-[#0a0a0a]/80 backdrop-blur
               border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
    <button id="menu-toggle"
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-md
                   border border-[#e3e3e0] dark:border-[#3E3E3A]">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>

    <div class="flex-1 min-w-0">
        <h1 class="text-sm font-semibold truncate">@yield('title', 'Dashboard')</h1>
        @hasSection('subtitle')
            <p class="text-[11px] text-[#706f6c] dark:text-[#A1A09A] truncate">@yield('subtitle')</p>
        @endif
    </div>

    <div class="flex items-center gap-2">
        <span class="hidden sm:inline-flex items-center px-2.5 py-1 text-[11px] rounded-md
                     border border-[#e3e3e0] dark:border-[#3E3E3A] text-[#706f6c] dark:text-[#A1A09A]">
            {{ strtoupper(config('services.gemini.model', 'gemini')) }}
        </span>
    </div>
</header>
