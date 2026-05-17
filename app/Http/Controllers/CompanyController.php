<?php

namespace App\Http\Controllers;

use App\Enums\CompanyStatus;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use App\Models\Sector;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        $validStatuses = array_column(CompanyStatus::cases(), 'value');
        $selectedStatuses = array_values(array_intersect(
            (array) $request->input('statuses', []),
            $validStatuses,
        ));

        $selectedSectorIds = array_values(array_filter(array_map(
            'intval',
            (array) $request->input('sectors', []),
        )));

        $phonesFilter = $request->string('phones')->toString();
        if (! in_array($phonesFilter, ['with', 'without'], true)) {
            $phonesFilter = '';
        }

        $companies = Company::query()
            ->with(['sectors:id,name', 'phones.pendingCallbacks'])
            ->withCount('phones')
            ->search($search)
            ->when($selectedStatuses, fn ($q) => $q->whereIn('status', $selectedStatuses))
            ->when(
                $selectedSectorIds,
                fn ($q) => $q->whereHas(
                    'sectors',
                    fn ($s) => $s->whereIn('sectors.id', $selectedSectorIds),
                ),
            )
            ->when($phonesFilter === 'with', fn ($q) => $q->has('phones'))
            ->when($phonesFilter === 'without', fn ($q) => $q->doesntHave('phones'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('companies.index', [
            'companies' => $companies,
            'search' => $search,
            'selectedStatuses' => $selectedStatuses,
            'selectedSectorIds' => $selectedSectorIds,
            'phonesFilter' => $phonesFilter,
            'statuses' => CompanyStatus::cases(),
            'sectors' => Sector::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('companies.create', [
            'company' => new Company(),
            'sectors' => Sector::orderBy('name')->get(),
            'selectedSectors' => [],
        ]);
    }

    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $company = Company::create(['name' => $data['name']]);
            $company->sectors()->sync($data['sectors'] ?? []);

            foreach ($data['phones'] ?? [] as $phone) {
                $company->phones()->create($phone);
            }
        });

        return redirect()
            ->route('companies.index')
            ->with('status', 'Compañía creada correctamente.');
    }

    public function edit(Company $company): View
    {
        $company->load('phones', 'sectors');

        return view('companies.edit', [
            'company' => $company,
            'sectors' => Sector::orderBy('name')->get(),
            'selectedSectors' => $company->sectors->pluck('id')->all(),
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($company, $data) {
            $company->update(['name' => $data['name']]);
            $company->sectors()->sync($data['sectors'] ?? []);

            $incoming = collect($data['phones'] ?? []);
            $keepIds = $incoming->pluck('id')->filter()->all();

            $company->phones()
                ->whereNotIn('id', $keepIds ?: [0])
                ->get()
                ->each
                ->delete();

            foreach ($incoming as $phone) {
                if (! empty($phone['id'])) {
                    $existing = $company->phones()->whereKey($phone['id'])->first();
                    $existing?->fill($phone)->save();
                } else {
                    $company->phones()->create($phone);
                }
            }

            $company->refreshStatus();
        });

        return redirect()
            ->route('companies.index')
            ->with('status', 'Compañía actualizada correctamente.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $company->delete();

        return redirect()
            ->back()
            ->with('status', 'Compañía eliminada correctamente.');
    }
}
