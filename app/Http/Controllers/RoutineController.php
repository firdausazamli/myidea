<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoutineRequest;
use App\Http\Requests\UpdateRoutineRequest;
use App\Models\Routine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class RoutineController extends Controller
{
    public function index(): Response
    {
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd = Carbon::now()->endOfWeek();

        $routines = Routine::query()
            ->orderByRaw('time IS NULL, time asc')
            ->with(['completions' => fn ($query) => $query->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])])
            ->get();

        return Inertia::render('Routine/Index', [
            'routines' => $routines,
            'weekDates' => collect(range(0, 6))->map(fn ($days) => $weekStart->clone()->addDays($days)->toDateString()),
        ]);
    }

    public function store(StoreRoutineRequest $request): RedirectResponse
    {
        Routine::create($request->validated());

        return back();
    }

    public function update(UpdateRoutineRequest $request, Routine $routine): RedirectResponse
    {
        $routine->update($request->validated());

        return back();
    }

    public function destroy(Routine $routine): RedirectResponse
    {
        $routine->delete();

        return back();
    }
}
