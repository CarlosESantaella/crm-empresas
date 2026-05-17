@extends('layouts.app')

@section('title', 'Callbacks')

@section('content')
    @php
        $now = now();
        $filters = [
            'pendientes' => 'Pendientes',
            'realizadas' => 'Realizadas',
            'todos' => 'Todos',
        ];
    @endphp

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <h1 class="mr-4 text-lg font-semibold tracking-tight">Callbacks</h1>
        @foreach ($filters as $key => $label)
            @php($active = $filter === $key)
            <a href="{{ route('callbacks.index', ['filter' => $key]) }}"
                class="rounded-md border px-3 py-1.5 text-sm font-medium {{ $active
                    ? 'border-[#1b1b18] bg-[#1b1b18] text-white dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1c1c1a]'
                    : 'border-gray-300 hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="space-y-3">
        @forelse ($callbacks as $cb)
            @php($when = $cb->scheduled_at)
            @php($isCompleted = $cb->completed_at !== null)
            @php($isOverdue = ! $isCompleted && $when->lt($now))
            @php($state = $isCompleted ? 'done' : ($isOverdue ? 'overdue' : ($when->isToday() ? 'today' : ($when->isTomorrow() ? 'tomorrow' : 'future'))))
            @php($whenLabel = match ($state) {
                'done' => 'Realizado '.$cb->completed_at->isoFormat('ddd D MMM HH:mm'),
                'overdue' => 'Vencido · '.$when->isoFormat('ddd D MMM HH:mm'),
                'today' => 'Hoy '.$when->format('H:i'),
                'tomorrow' => 'Mañana '.$when->format('H:i'),
                default => $when->isoFormat('ddd D MMM').' '.$when->format('H:i'),
            })
            @php($badgeClasses = match ($state) {
                'done' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
                'overdue' => 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
                'today' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
                'tomorrow' => 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
                default => 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200',
            })
            <div class="rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-gray-800 dark:bg-[#161615]">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $badgeClasses }}">
                                📅 {{ $whenLabel }}
                            </span>
                            @if ($cb->phone?->company)
                                <a href="{{ route('companies.index', ['search' => $cb->phone->company->name]) }}"
                                    class="text-sm font-semibold hover:underline">
                                    {{ $cb->phone->company->name }}
                                </a>
                            @endif
                        </div>
                        <div class="mt-1 text-sm text-gray-700 dark:text-gray-300">
                            <span class="font-mono">{{ $cb->phone?->number ?? '—' }}</span>
                            @if ($cb->phone?->contact_name)
                                · {{ $cb->phone->contact_name }}@if ($cb->phone->position),@endif
                            @endif
                            @if ($cb->phone?->position)
                                {{ $cb->phone->position }}
                            @endif
                        </div>
                        @if ($cb->notes)
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">📝 {{ $cb->notes }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if (! $isCompleted)
                            <form method="POST" action="{{ route('callbacks.complete', $cb) }}" data-preserve-scroll>
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="rounded-md border border-emerald-300 bg-white px-3 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900 dark:text-emerald-100 dark:hover:bg-emerald-800">
                                    ✓ Realizado
                                </button>
                            </form>
                        @endif
                        @if ($cb->phone?->company)
                            <a href="{{ route('companies.index', ['search' => $cb->phone->company->name]) }}"
                                class="rounded-md border border-gray-300 px-3 py-1 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                                Ir a empresa
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-lg border border-dashed border-gray-300 bg-white px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-[#161615] dark:text-gray-400">
                Sin callbacks en este filtro.
            </div>
        @endforelse
    </div>

    @if ($callbacks->hasPages())
        <div class="mt-4">{{ $callbacks->links() }}</div>
    @endif
@endsection
