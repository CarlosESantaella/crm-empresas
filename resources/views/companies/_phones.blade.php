@php
    use App\Enums\PhoneStatus;

    $phoneStatuses = PhoneStatus::cases();
    $oldPhones = old('phones');

    if ($oldPhones === null) {
        $oldPhones = isset($company) && $company->exists
            ? $company->phones->map(fn ($p) => [
                'id' => $p->id,
                'number' => $p->number,
                'contact_name' => $p->contact_name,
                'position' => $p->position,
                'status' => $p->status->value,
            ])->values()->all()
            : [];
    }
@endphp

<div class="mb-2 flex items-center justify-between">
    <label class="block text-sm font-medium">Teléfonos</label>
</div>

<div
    x-data='{
        phones: @json($oldPhones),
        statuses: @json(collect($phoneStatuses)->map(fn ($s) => ["value" => $s->value, "label" => $s->label()])->all()),
        add() {
            this.phones.push({ id: null, number: "", contact_name: "", position: "", status: "no_contactado" });
        },
        remove(i) {
            this.phones.splice(i, 1);
        },
    }'
    class="space-y-3"
>
    <template x-if="phones.length === 0">
        <p class="rounded-md border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
            Aún no hay teléfonos. Pulsa "Añadir teléfono" para empezar.
        </p>
    </template>

    <template x-for="(phone, i) in phones" :key="i">
        <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-800 dark:bg-[#1c1c1a]">
            <input type="hidden" :name="`phones[${i}][id]`" :value="phone.id ?? ''">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Número *</label>
                    <input
                        type="text"
                        :name="`phones[${i}][number]`"
                        x-model="phone.number"
                        required
                        maxlength="50"
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Contacto</label>
                    <input
                        type="text"
                        :name="`phones[${i}][contact_name]`"
                        x-model="phone.contact_name"
                        maxlength="255"
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Cargo</label>
                    <input
                        type="text"
                        :name="`phones[${i}][position]`"
                        x-model="phone.position"
                        maxlength="255"
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Estado</label>
                    <select
                        :name="`phones[${i}][status]`"
                        x-model="phone.status"
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-gray-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <template x-for="s in statuses" :key="s.value">
                            <option :value="s.value" x-text="s.label"></option>
                        </template>
                    </select>
                </div>
                <div class="flex items-end justify-end sm:col-span-1">
                    <button type="button" @click="remove(i)"
                        class="rounded-md border border-red-300 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950">
                        Quitar
                    </button>
                </div>
            </div>
        </div>
    </template>

    <button type="button" @click="add()"
        class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
        + Añadir teléfono
    </button>
</div>

@error('phones')
    <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
@enderror

@foreach ($errors->get('phones.*') as $key => $messages)
    @foreach ($messages as $message)
        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $key }}: {{ $message }}</p>
    @endforeach
@endforeach
