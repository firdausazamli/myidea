<?php

namespace App\Http\Controllers;

use App\Enums\IdeaStatus;
use App\Http\Requests\StoreIdeaRequest;
use App\Http\Requests\UpdateIdeaRequest;
use App\Models\Idea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IdeaController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->value();

        $ideas = Idea::query()
            ->withCount('tasks')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->get();

        return Inertia::render('Ideas/Index', [
            'ideas' => $ideas,
            'statuses' => IdeaStatus::cases(),
            'filters' => ['status' => $status],
        ]);
    }

    public function show(Idea $idea): Response
    {
        $idea->load(['tasks' => fn ($query) => $query->latest()]);

        return Inertia::render('Ideas/Show', [
            'idea' => $idea,
        ]);
    }

    public function store(StoreIdeaRequest $request): RedirectResponse
    {
        Idea::create($request->validated());

        return back();
    }

    public function update(UpdateIdeaRequest $request, Idea $idea): RedirectResponse
    {
        $idea->update($request->validated());

        return back();
    }

    public function destroy(Idea $idea): RedirectResponse
    {
        $idea->delete();

        return to_route('ideas.index');
    }
}
