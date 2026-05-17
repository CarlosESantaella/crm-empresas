<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Compañías') · {{ config('app.name', 'Laravel') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>

    {{-- Preserva la posición del scroll cuando un formulario marcado con
         data-preserve-scroll redirige de vuelta a la misma vista (eliminar,
         marcar contactado, marcar callback realizado, etc.). --}}
    <script>
        (function () {
            var KEY = '__preserveScrollY';
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            var saved = sessionStorage.getItem(KEY);
            if (saved !== null) {
                sessionStorage.removeItem(KEY);
                var y = parseInt(saved, 10);
                if (!isNaN(y)) {
                    var restore = function () { window.scrollTo(0, y); };
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', restore);
                    } else {
                        restore();
                    }
                    window.addEventListener('load', restore, { once: true });
                }
            }
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (form && form.matches && form.matches('form[data-preserve-scroll]')) {
                    sessionStorage.setItem(KEY, String(window.scrollY));
                }
            }, true);
        })();
    </script>
</head>
<body class="min-h-screen bg-[#FDFDFC] text-[#1b1b18] antialiased dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-8 flex items-center justify-between">
            <a href="{{ route('companies.index') }}" class="text-xl font-semibold tracking-tight">
                Lista de llamadas
            </a>
            <nav class="flex items-center gap-1 text-sm">
                @php
                    $navLinkBase = 'rounded-md px-3 py-1.5 transition';
                    $navLinkActive = 'bg-[#1b1b18] text-white dark:bg-[#eeeeec] dark:text-[#1c1c1a]';
                    $navLinkInactive = 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800';
                @endphp
                <a href="{{ route('companies.index') }}"
                    class="{{ $navLinkBase }} {{ request()->routeIs('companies.*') ? $navLinkActive : $navLinkInactive }}">
                    Compañías
                </a>
                <a href="{{ route('sectors.index') }}"
                    class="{{ $navLinkBase }} {{ request()->routeIs('sectors.*') ? $navLinkActive : $navLinkInactive }}">
                    Sectores
                </a>
                <a href="{{ route('callbacks.index') }}"
                    class="{{ $navLinkBase }} {{ request()->routeIs('callbacks.*') ? $navLinkActive : $navLinkInactive }}">
                    Callbacks
                </a>

                <div x-data="callbacksBell()" x-init="init()" @click.outside="open = false" class="relative">
                    <button type="button" @click="open = !open"
                        class="relative inline-flex h-9 w-9 items-center justify-center rounded-md border border-gray-300 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                        aria-label="Notificaciones">
                        <span aria-hidden="true">🔔</span>
                        <span x-show="count > 0" x-text="count > 99 ? '99+' : count" x-cloak
                            class="absolute -top-1 -right-1 inline-flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-none text-white"></span>
                    </button>

                    <div x-show="open" x-cloak x-transition.opacity
                        class="absolute right-0 z-30 mt-2 w-80 overflow-hidden rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-800 dark:bg-[#161615]">
                        <div class="flex items-center justify-between border-b border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 dark:border-gray-800 dark:text-gray-300">
                            <span>Pendientes (<span x-text="count"></span>)</span>
                        </div>
                        <ul class="max-h-96 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                            <template x-for="cb in next" :key="cb.id">
                                <li :class="cb.is_overdue ? 'bg-red-50 dark:bg-red-950' : ''" class="px-3 py-2 text-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1">
                                                <span x-text="cb.label_when"
                                                    :class="cb.is_overdue ? 'text-red-700 dark:text-red-300 font-semibold' : 'text-gray-900 dark:text-gray-100 font-medium'"></span>
                                            </div>
                                            <div class="truncate text-gray-700 dark:text-gray-300" x-text="cb.contact_name ? cb.contact_name + ' · ' + cb.company_name : cb.company_name"></div>
                                            <div class="truncate font-mono text-gray-500 dark:text-gray-400" x-text="cb.phone_number"></div>
                                            <div x-show="cb.notes" class="mt-1 truncate text-gray-500 dark:text-gray-400" x-text="cb.notes"></div>
                                        </div>
                                        <button type="button" @click="markDone(cb.id)"
                                            class="shrink-0 rounded-md border border-emerald-300 bg-white px-2 py-0.5 text-[11px] font-medium text-emerald-800 hover:bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800"
                                            title="Marcar como realizado">
                                            ✓
                                        </button>
                                    </div>
                                </li>
                            </template>
                            <li x-show="next.length === 0" class="px-3 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No hay callbacks pendientes.
                            </li>
                        </ul>
                        <a href="{{ route('callbacks.index') }}"
                            class="block border-t border-gray-200 px-3 py-2 text-center text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-200 dark:hover:bg-gray-800">
                            Ver todos →
                        </a>
                    </div>
                </div>

                <button
                    type="button"
                    data-callbacks-enable
                    class="hidden rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                ></button>
                <button
                    type="button"
                    data-callbacks-test
                    class="hidden rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                    title="Disparar una notificación de prueba ahora mismo"
                >
                    🧪 Probar aviso
                </button>
            </nav>
        </header>

        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div x-data="callbacksBanner()" x-init="init()" x-show="active.length > 0" x-cloak class="mb-4 space-y-2">
            <template x-for="cb in active" :key="cb.id">
                <div :class="cb.is_overdue
                        ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-100'
                        : 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100'"
                    class="flex flex-col gap-2 rounded-md border-l-4 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex-1">
                        <div class="text-sm font-semibold">
                            <span x-text="cb.is_overdue ? '⏰ Vencido' : '🔔 Próximo callback'"></span>
                            ·
                            <span x-text="cb.label_when"></span>
                        </div>
                        <div class="mt-0.5 text-sm">
                            <span x-text="cb.contact_name ? cb.contact_name + ' · ' + cb.company_name : cb.company_name" class="font-medium"></span>
                            <span class="font-mono text-xs opacity-80" x-text="' · ' + cb.phone_number"></span>
                        </div>
                        <div x-show="cb.notes" class="mt-0.5 text-xs opacity-80" x-text="cb.notes"></div>
                    </div>
                    <button type="button" @click="markDone(cb.id)"
                        class="shrink-0 rounded-md border border-current bg-white/70 px-3 py-1.5 text-xs font-medium hover:bg-white dark:bg-black/30 dark:hover:bg-black/50">
                        ✓ Realizado
                    </button>
                </div>
            </template>
        </div>

        <div data-callbacks-feedback class="mb-4 hidden rounded-md border px-4 py-3 text-sm"></div>

        <main>
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
