@extends('layouts.app')

@section('title', 'Listado de compañías')

@section('content')
    @php($filtersActive = $search !== '' || ! empty($selectedStatuses) || ! empty($selectedSectorIds) || $phonesFilter !== '')

    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
        <form method="GET" action="{{ route('companies.index') }}" class="grid w-full max-w-3xl grid-cols-1 gap-3 sm:grid-cols-12">
            <div class="sm:col-span-12">
                <label for="search" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Buscar</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Nombre de compañía…"
                    autofocus
                    class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                >
            </div>
            <div class="sm:col-span-4">
                <label for="statuses" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                    Estado <span class="text-gray-400">(múltiple)</span>
                </label>
                <select
                    id="statuses"
                    name="statuses[]"
                    multiple
                    size="{{ count($statuses) }}"
                    class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                >
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected(in_array($s->value, $selectedStatuses, true))>
                            {{ $s->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label for="phones" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                    Teléfonos
                </label>
                <select
                    id="phones"
                    name="phones"
                    class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                >
                    <option value="" @selected($phonesFilter === '')>Todas</option>
                    <option value="with" @selected($phonesFilter === 'with')>Con teléfono</option>
                    <option value="without" @selected($phonesFilter === 'without')>Sin teléfono</option>
                </select>
            </div>
            <div class="sm:col-span-5">
                <label for="sectors" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">
                    Sector <span class="text-gray-400">(múltiple)</span>
                </label>
                @if ($sectors->isEmpty())
                    <p class="rounded-md border border-dashed border-gray-300 px-3 py-2 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        Sin sectores creados.
                    </p>
                @else
                    <select
                        id="sectors"
                        name="sectors[]"
                        multiple
                        size="{{ min(6, max(3, $sectors->count())) }}"
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        @foreach ($sectors as $sector)
                            <option value="{{ $sector->id }}" @selected(in_array($sector->id, $selectedSectorIds, true))>
                                {{ $sector->name }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="flex items-center gap-2 sm:col-span-12">
                <button type="submit"
                    class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:hover:bg-gray-800">
                    Filtrar
                </button>
                @if ($filtersActive)
                    <a href="{{ route('companies.index') }}"
                        class="rounded-md px-3 py-2 text-sm text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200">
                        Limpiar
                    </a>
                @endif
                <p class="ml-auto text-xs text-gray-500 dark:text-gray-400">
                    Ctrl/Cmd + clic para seleccionar varios.
                </p>
            </div>
        </form>

        <a href="{{ route('companies.create') }}"
            class="inline-flex shrink-0 items-center justify-center rounded-md bg-[#1b1b18] px-4 py-2 text-sm font-medium text-white hover:bg-black dark:bg-[#eeeeec] dark:text-[#1c1c1a] dark:hover:bg-white">
            Nueva compañía
        </a>
    </div>

    <div class="space-y-3">
        @forelse ($companies as $company)
            <div class="rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-[#161615]">
                <div class="flex flex-col gap-3 border-b border-gray-200 px-4 py-3 sm:flex-row sm:items-start sm:justify-between dark:border-gray-800">
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-semibold">{{ $company->name }}</h2>
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $company->status->badgeClasses() }}">
                                {{ $company->status->label() }}
                            </span>
                        </div>
                        @if ($company->sectors->isNotEmpty())
                            <div class="mt-1 flex flex-wrap gap-1">
                                @foreach ($company->sectors as $sector)
                                    <span class="inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-xs text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                                        {{ $sector->name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('companies.edit', $company) }}"
                            class="rounded-md border border-gray-300 px-3 py-1 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                            Editar
                        </a>
                        <form method="POST" action="{{ route('companies.destroy', $company) }}"
                            data-preserve-scroll
                            onsubmit="return confirm('¿Eliminar la compañía «{{ $company->name }}»?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="rounded-md border border-red-300 px-3 py-1 text-xs font-medium text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>

                <div class="px-4 py-3">
                    @if ($company->phones->isEmpty())
                        <p class="text-xs text-gray-500 dark:text-gray-400">Sin teléfonos cargados.</p>
                    @else
                        <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($company->phones as $phone)
                                <li class="py-2" x-data="{ schedulerOpen: false }">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="text-sm">
                                            <span class="font-mono">{{ $phone->number }}</span>
                                            @if ($phone->contact_name || $phone->position)
                                                <span class="text-gray-500 dark:text-gray-400">
                                                    ·
                                                    @if ($phone->contact_name)
                                                        {{ $phone->contact_name }}@if ($phone->position),@endif
                                                    @endif
                                                    @if ($phone->position)
                                                        {{ $phone->position }}
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $phone->status->badgeClasses() }}">
                                                {{ $phone->status->label() }}
                                            </span>
                                            <form method="POST" action="{{ route('phones.toggle', $phone) }}" data-preserve-scroll>
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="rounded-md border border-gray-300 px-2 py-1 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                                                    Marcar {{ $phone->status->opposite()->label() }}
                                                </button>
                                            </form>
                                            <button type="button" @click="schedulerOpen = !schedulerOpen"
                                                class="rounded-md border border-gray-300 px-2 py-1 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                                                <span x-show="!schedulerOpen">📅 Programar callback</span>
                                                <span x-show="schedulerOpen" x-cloak>Cancelar</span>
                                            </button>
                                        </div>
                                    </div>

                                    @foreach ($phone->pendingCallbacks as $cb)
                                        <div class="mt-2 flex flex-wrap items-center gap-2 rounded-md border border-amber-200 bg-amber-50 px-2 py-1.5 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                                            <span class="font-medium">📅 {{ $cb->scheduled_at->isToday() ? 'Hoy' : ($cb->scheduled_at->isTomorrow() ? 'Mañana' : $cb->scheduled_at->isoFormat('ddd D MMM')) }} {{ $cb->scheduled_at->format('H:i') }}</span>
                                            @if ($cb->notes)
                                                <span class="text-amber-800 dark:text-amber-300">· {{ $cb->notes }}</span>
                                            @endif
                                            <form method="POST" action="{{ route('callbacks.complete', $cb) }}" class="ml-auto" data-preserve-scroll>
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="rounded-md border border-amber-300 bg-white px-2 py-0.5 text-[11px] font-medium text-amber-900 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900 dark:text-amber-100 dark:hover:bg-amber-800">
                                                    ✓ Realizado
                                                </button>
                                            </form>
                                        </div>
                                    @endforeach

                                    <form method="POST" action="{{ route('callbacks.store', $phone) }}"
                                        x-show="schedulerOpen" x-cloak
                                        data-preserve-scroll
                                        class="mt-2 flex flex-col gap-2 rounded-md border border-gray-200 bg-gray-50 p-2 sm:flex-row sm:items-end dark:border-gray-800 dark:bg-gray-900">
                                        @csrf
                                        <div class="flex-1">
                                            <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400">Hora del callback</label>
                                            <input type="datetime-local" name="scheduled_at" required
                                                min="{{ now()->format('Y-m-d\TH:i') }}"
                                                value="{{ old('scheduled_at') }}"
                                                class="mt-1 w-full rounded-md border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                                        </div>
                                        <div class="flex-[2]">
                                            <label class="block text-[11px] font-medium text-gray-600 dark:text-gray-400">Notas (opcional)</label>
                                            <input type="text" name="notes" maxlength="500" value="{{ old('notes') }}"
                                                placeholder="Ej. confirmar disponibilidad, llamar al móvil…"
                                                class="mt-1 w-full rounded-md border border-gray-300 bg-white px-2 py-1 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
                                        </div>
                                        <button type="submit"
                                            class="rounded-md bg-[#1b1b18] px-3 py-1.5 text-xs font-medium text-white hover:bg-black dark:bg-[#eeeeec] dark:text-[#1c1c1a] dark:hover:bg-white">
                                            Guardar
                                        </button>
                                    </form>

                                    @error('scheduled_at')
                                        <p class="mt-1 text-[11px] text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-lg border border-dashed border-gray-300 bg-white px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-[#161615] dark:text-gray-400">
                @if ($filtersActive)
                    No se encontraron compañías con los filtros aplicados.
                @else
                    Aún no hay compañías registradas.
                @endif
            </div>
        @endforelse
    </div>

    @if ($companies->hasPages())
        <div class="mt-4">{{ $companies->links() }}</div>
    @endif
@endsection
