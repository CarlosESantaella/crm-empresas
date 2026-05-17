@extends('layouts.app')

@section('title', 'Sectores')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-lg font-semibold">Sectores</h1>
        <a href="{{ route('sectors.create') }}"
            class="inline-flex items-center justify-center rounded-md bg-[#1b1b18] px-4 py-2 text-sm font-medium text-white hover:bg-black dark:bg-[#eeeeec] dark:text-[#1c1c1a] dark:hover:bg-white">
            Nuevo sector
        </a>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-[#161615]">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
            <thead class="bg-gray-50 dark:bg-[#1c1c1a]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                        Nombre
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                        Compañías
                    </th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($sectors as $sector)
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $sector->name }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                            {{ $sector->companies_count }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('sectors.edit', $sector) }}"
                                    class="rounded-md border border-gray-300 px-3 py-1 text-xs font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                                    Editar
                                </a>
                                <form method="POST" action="{{ route('sectors.destroy', $sector) }}"
                                    data-preserve-scroll
                                    onsubmit="return confirm('¿Eliminar el sector «{{ $sector->name }}»? Las compañías que lo tengan asignado lo perderán.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="rounded-md border border-red-300 px-3 py-1 text-xs font-medium text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            Aún no hay sectores registrados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($sectors->hasPages())
        <div class="mt-4">{{ $sectors->links() }}</div>
    @endif
@endsection
