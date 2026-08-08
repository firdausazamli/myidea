<?php

namespace App\Http\Controllers;

use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreMilestoneRequest;
use App\Http\Requests\UpdateMilestoneRequest;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MilestoneController extends Controller
{
    public function index(): Response
    {
        $milestones = Milestone::query()
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done),
            ])
            ->orderByRaw('target_date IS NULL, target_date asc')
            ->get();

        return Inertia::render('Milestones/Index', [
            'milestones' => $milestones,
            'statuses' => MilestoneStatus::cases(),
        ]);
    }

    public function show(Milestone $milestone): Response
    {
        $milestone->load(['tasks' => fn ($query) => $query->latest()]);

        return Inertia::render('Milestones/Show', [
            'milestone' => $milestone,
            'availableTasks' => Task::query()
                ->whereNull('milestone_id')
                ->orderBy('title')
                ->get(),
            'availableIdeas' => Idea::query()
                ->select('id', 'title')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function store(StoreMilestoneRequest $request): RedirectResponse
    {
        Milestone::create($request->validated());

        return back();
    }

    public function update(UpdateMilestoneRequest $request, Milestone $milestone): RedirectResponse
    {
        $milestone->update($request->validated());

        return back();
    }

    public function destroy(Milestone $milestone): RedirectResponse
    {
        $milestone->delete();

        return to_route('milestones.index');
    }
}
