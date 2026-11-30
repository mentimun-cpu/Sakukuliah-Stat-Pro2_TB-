<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'SakuKuliah') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media (prefers-color-scheme: dark) {
            input[type="time"],
            input[type="date"] {
                color-scheme: dark;
            }
        }
        .dark input[type="time"],
        .dark input[type="date"] {
            color-scheme: dark;
        }
    </style>
</head>
<body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] min-h-screen lg:flex">

    {{-- Sidebar Desktop --}}
    <aside class="hidden lg:flex flex-col w-64 shrink-0 h-screen sticky top-0
                  bg-white dark:bg-[#161615] border-r border-[#e3e3e0] dark:border-[#3E3E3A] z-30">
        @include('partials.sidebar')
    </aside>

    {{-- Sidebar Mobile (drawer) --}}
    <div id="sidebar-backdrop" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>
    <aside id="sidebar-mobile"
           class="fixed inset-y-0 left-0 w-72 -translate-x-full transition-transform duration-300
                  bg-white dark:bg-[#161615] z-50 lg:hidden flex flex-col">
        @include('partials.sidebar')
    </aside>

    {{-- Konten utama --}}
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        @include('partials.topbar')

        <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-28 lg:pb-16">
            <div class="max-w-5xl mx-auto w-full">
                @yield('content')
            </div>
        </main>
    </div>

    @include('partials.mobile-nav')

    <script>
        window.SakuKuliahStore = {
            KEY: 'sakukuliah_store_v1',
            read() {
                try {
                    const raw = localStorage.getItem(this.KEY);
                    const parsed = raw ? JSON.parse(raw) : {};
                    return {
                        schedules: Array.isArray(parsed.schedules) ? parsed.schedules : [],
                        deadlines: Array.isArray(parsed.deadlines) ? parsed.deadlines : [],
                        calendarEvents: Array.isArray(parsed.calendarEvents) ? parsed.calendarEvents : [],
                        drafts: Array.isArray(parsed.drafts) ? parsed.drafts : [],
                        completedIds: Array.isArray(parsed.completedIds) ? parsed.completedIds : [],
                        dismissedIds: Array.isArray(parsed.dismissedIds) ? parsed.dismissedIds : [],
                    };
                } catch (e) {
                    return { schedules: [], deadlines: [], calendarEvents: [], drafts: [], completedIds: [], dismissedIds: [] };
                }
            },
            write(partial) {
                const current = this.read();
                const merged = { ...current, ...partial, updatedAt: new Date().toISOString() };
                try {
                    localStorage.setItem(this.KEY, JSON.stringify(merged));
                } catch (e) {}
                window.dispatchEvent(new CustomEvent('sakukuliah:updated', { detail: merged }));
                return merged;
            },
            toggleComplete(id) {
                const current = this.read();
                const set = new Set(current.completedIds);
                if (set.has(id)) {
                    set.delete(id);
                } else {
                    set.add(id);
                }
                return this.write({ completedIds: Array.from(set) });
            },
            dismissItem(id) {
                const current = this.read();
                const set = new Set(current.dismissedIds);
                set.add(id);
                return this.write({ dismissedIds: Array.from(set) });
            },
            removeDraft(id) {
                const current = this.read();
                return this.write({
                    drafts: (current.drafts || []).filter(d => String(d.id) !== String(id))
                });
            },
            mergeServer(payload) {
                if (!payload || typeof payload !== 'object') return this.read();
                const current = this.read();
                const next = { ...current };
                if (Array.isArray(payload.schedules)) {
                    next.schedules = payload.schedules;
                }
                if (Array.isArray(payload.deadlines)) {
                    next.deadlines = payload.deadlines;
                }
                if (Array.isArray(payload.calendarEvents)) {
                    next.calendarEvents = payload.calendarEvents;
                }
                if (Array.isArray(payload.drafts)) {
                    next.drafts = payload.drafts;
                }
                return this.write(next);
            }
        };

        const bd = document.getElementById('sidebar-backdrop');
        const sb = document.getElementById('sidebar-mobile');
        document.getElementById('menu-toggle')?.addEventListener('click', () => {
            sb.classList.toggle('-translate-x-full');
            bd.classList.toggle('hidden');
        });
        bd?.addEventListener('click', () => {
            sb.classList.add('-translate-x-full');
            bd.classList.add('hidden');
        });
    </script>
</body>
</html>
