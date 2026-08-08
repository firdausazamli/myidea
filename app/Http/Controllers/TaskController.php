<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Idea;
use App\Models\Milestone;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'priority', 'idea_id', 'milestone_id']);

        $tasks = Task::query()
            ->with(['idea:id,title', 'milestone:id,title'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['idea_id'] ?? null, fn ($query, $ideaId) => $query->where('idea_id', $ideaId))
            ->when($filters['milestone_id'] ?? null, fn ($query, $milestoneId) => $query->where('milestone_id', $milestoneId))
            ->orderByRaw('due_date IS NULL, due_date asc')
            ->latest()
            ->get();

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'ideas' => Idea::query()->select('id', 'title')->orderBy('title')->get(),
            'milestones' => Milestone::query()->select('id', 'title')->orderBy('title')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Task $task): Response
    {
        $task->load(['idea', 'milestone']);

        return Inertia::render('Tasks/Show', [
            'task' => $task,
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        Task::create($request->validated());

        return back();
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return back();
    }

    public function destroy(Task $task): RedirectResponse
    {
        $task->delete();

        return to_route('tasks.index');
    }
}
