<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLearningRequest;
use App\Http\Requests\UpdateLearningRequest;
use App\Models\Learning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Learnings/Index', [
            'learnings' => Learning::query()->latest('learned_on')->latest()->get(),
        ]);
    }

    public function store(StoreLearningRequest $request): RedirectResponse
    {
        Learning::create([
            ...$request->validated(),
            'learned_on' => $request->validated('learned_on') ?? Carbon::today(),
        ]);

        return back();
    }

    public function update(UpdateLearningRequest $request, Learning $learning): RedirectResponse
    {
        $learning->update($request->validated());

        return back();
    }

    public function destroy(Learning $learning): RedirectResponse
    {
        $learning->delete();

        return back();
    }
}
