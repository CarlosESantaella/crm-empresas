<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSectorRequest;
use App\Http\Requests\UpdateSectorRequest;
use App\Models\Sector;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SectorController extends Controller
{
    public function index(): View
    {
        $sectors = Sector::query()
            ->withCount('companies')
            ->orderBy('name')
            ->paginate(15);

        return view('sectors.index', ['sectors' => $sectors]);
    }

    public function create(): View
    {
        return view('sectors.create');
    }

    public function store(StoreSectorRequest $request): RedirectResponse
    {
        Sector::create($request->validated());

        return redirect()
            ->route('sectors.index')
            ->with('status', 'Sector creado correctamente.');
    }

    public function edit(Sector $sector): View
    {
        return view('sectors.edit', ['sector' => $sector]);
    }

    public function update(UpdateSectorRequest $request, Sector $sector): RedirectResponse
    {
        $sector->update($request->validated());

        return redirect()
            ->route('sectors.index')
            ->with('status', 'Sector actualizado correctamente.');
    }

    public function destroy(Sector $sector): RedirectResponse
    {
        $sector->delete();

        return redirect()
            ->back()
            ->with('status', 'Sector eliminado correctamente.');
    }
}
