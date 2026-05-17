@csrf

<div class="mb-4">
    <label for="name" class="mb-1 block text-sm font-medium">Nombre</label>
    <input
        type="text"
        id="name"
        name="name"
        value="{{ old('name', $company->name ?? '') }}"
        autofocus
        required
        maxlength="255"
        class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 @error('name') border-red-500 dark:border-red-500 @enderror"
    >
    @error('name')
        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<div class="mb-6">
    <label for="sectors" class="mb-1 block text-sm font-medium">Sectores</label>
    @if ($sectors->isEmpty())
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Aún no hay sectores. <a href="{{ route('sectors.create') }}" class="underline">Crea el primero</a>.
        </p>
    @else
        @php($current = old('sectors', $selectedSectors ?? []))
        <select
            id="sectors"
            name="sectors[]"
            multiple
            size="{{ min(6, max(3, $sectors->count())) }}"
            class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
        >
            @foreach ($sectors as $sector)
                <option value="{{ $sector->id }}" @selected(in_array($sector->id, $current))>
                    {{ $sector->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Mantén Ctrl (o Cmd) para seleccionar varios.</p>
    @endif
</div>

@include('companies._phones')

<div class="mt-6 flex items-center justify-end gap-2">
    <a href="{{ route('companies.index') }}"
        class="rounded-md px-4 py-2 text-sm text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200">
        Cancelar
    </a>
    <button type="submit"
        class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm font-medium text-white hover:bg-black dark:bg-[#eeeeec] dark:text-[#1c1c1a] dark:hover:bg-white">
        {{ $submitLabel }}
    </button>
</div>
