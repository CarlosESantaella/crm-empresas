<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCallbackRequest;
use App\Models\Callback;
use App\Models\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CallbackController extends Controller
{
    private const VALID_FILTERS = ['pendientes', 'realizadas', 'todos'];

    public function index(Request $request): View
    {
        $filter = $request->string('filter')->toString();
        if (! in_array($filter, self::VALID_FILTERS, true)) {
            $filter = 'pendientes';
        }

        $query = Callback::query()->with('phone.company:id,name');

        if ($filter === 'pendientes') {
            $query->whereNull('completed_at')->orderBy('scheduled_at');
        } elseif ($filter === 'realizadas') {
            $query->whereNotNull('completed_at')->orderByDesc('completed_at');
        } else {
            $query->orderByRaw('completed_at IS NOT NULL')->orderBy('scheduled_at');
        }

        $callbacks = $query->paginate(20)->withQueryString();

        return view('callbacks.index', [
            'callbacks' => $callbacks,
            'filter' => $filter,
        ]);
    }

    public function store(StoreCallbackRequest $request, Phone $phone): RedirectResponse
    {
        $phone->callbacks()->create($request->validated());

        return redirect()
            ->back()
            ->with('status', 'Callback programado.');
    }

    public function complete(Request $request, Callback $callback): RedirectResponse|JsonResponse
    {
        if ($callback->completed_at === null) {
            $callback->update(['completed_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->back()
            ->with('status', 'Callback marcado como realizado.');
    }

    public function markReminded(Callback $callback): JsonResponse
    {
        if ($callback->reminded_at !== null) {
            return response()->json(['ok' => false, 'reason' => 'already_reminded']);
        }

        $callback->update(['reminded_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function upcoming(): JsonResponse
    {
        $callbacks = Callback::query()
            ->with('phone.company:id,name')
            ->whereNull('completed_at')
            ->whereNull('reminded_at')
            ->where('scheduled_at', '<=', now()->addMinutes(15))
            ->where('scheduled_at', '>=', now()->subMinutes(30))
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn (Callback $c) => [
                'id' => $c->id,
                'scheduled_at' => $c->scheduled_at->toIso8601String(),
                'notes' => $c->notes,
                'company_name' => $c->phone?->company?->name,
                'contact_name' => $c->phone?->contact_name,
                'phone_number' => $c->phone?->number,
            ])
            ->all();

        return response()->json(['callbacks' => $callbacks]);
    }

    public function summary(): JsonResponse
    {
        $now = now();

        $pendingQuery = Callback::query()->whereNull('completed_at');

        $totalPending = (clone $pendingQuery)->count();

        $next = (clone $pendingQuery)
            ->with('phone.company:id,name')
            ->orderBy('scheduled_at')
            ->limit(8)
            ->get()
            ->map(fn (Callback $c) => $this->serializeCallback($c, $now))
            ->all();

        $active = (clone $pendingQuery)
            ->with('phone.company:id,name')
            ->where('scheduled_at', '<=', $now->copy()->addMinutes(15))
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn (Callback $c) => $this->serializeCallback($c, $now))
            ->all();

        return response()->json([
            'total_pending' => $totalPending,
            'next' => $next,
            'active' => $active,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCallback(Callback $c, \Illuminate\Support\Carbon $now): array
    {
        return [
            'id' => $c->id,
            'scheduled_at' => $c->scheduled_at->toIso8601String(),
            'notes' => $c->notes,
            'company_id' => $c->phone?->company?->id,
            'company_name' => $c->phone?->company?->name,
            'contact_name' => $c->phone?->contact_name,
            'phone_number' => $c->phone?->number,
            'is_overdue' => $c->scheduled_at->lt($now),
        ];
    }
}
