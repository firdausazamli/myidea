<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { store as storeIdea } from '@/actions/App/Http/Controllers/IdeaController';
import { toggle as toggleRoutineCompletion } from '@/actions/App/Http/Controllers/RoutineCompletionController';
import { store as storeTask } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ProgressBar from '@/components/ui/ProgressBar.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, ideaStatusMeta, milestoneStatusMeta, taskPriorityMeta } from '@/lib/status';
import type { Idea, Milestone, Routine, Task } from '@/types';

const props = defineProps<{
    dueTasks: Task[];
    activeMilestones: Milestone[];
    recentIdeas: Idea[];
    weeklyGoalRoutines: Routine[];
    stats: {
        openTasks: number;
        completedThisWeek: number;
        activeMilestones: number;
        routinesCompletedToday: number;
        routinesTotal: number;
    };
}>();

const todayDateKey = new Date().toLocaleDateString('en-CA');

function isRoutineDoneToday(routine: Routine): boolean {
    return (routine.completions ?? []).some((completion) => completion.date.slice(0, 10) === todayDateKey);
}

function weeklyCompletedCount(routine: Routine): number {
    return (routine.completions ?? []).length;
}

function toggleRoutine(routine: Routine) {
    router.post(
        toggleRoutineCompletion.url(routine.id),
        { date: todayDateKey },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}

const toast = useToast();

const quickAddType = ref<'idea' | 'task'>('idea');
const quickAddForm = useForm({ title: '' });

function submitQuickAdd() {
    const action = quickAddType.value === 'idea' ? storeIdea.url() : storeTask.url();

    quickAddForm.post(action, {
        preserveScroll: true,
        onSuccess: () => {
            quickAddForm.reset();
            toast.success(quickAddType.value === 'idea' ? 'Idea added.' : 'Task added.');
        },
    });
}

function convertIdea(idea: Idea) {
    router.post(
        storeTask.url(),
        { title: idea.title, idea_id: idea.id },
        {
            preserveScroll: true,
            onSuccess: () => toast.success('Idea converted to a task.'),
        },
    );
}

function isOverdue(dueDate: string | null): boolean {
    if (!dueDate) {
return false;
}

    return dueDate.slice(0, 10) < new Date().toISOString().slice(0, 10);
}
</script>

<template>
    <AppLayout title="Dashboard">
        <Card class="mb-6">
            <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="submitQuickAdd">
                <div class="flex gap-1 rounded-md border border-slate-300 p-0.5 dark:border-slate-700">
                    <button
                        type="button"
                        :class="[
                            'rounded px-3 py-1.5 text-xs font-medium transition',
                            quickAddType === 'idea' ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-400',
                        ]"
                        @click="quickAddType = 'idea'"
                    >
                        Idea
                    </button>
                    <button
                        type="button"
                        :class="[
                            'rounded px-3 py-1.5 text-xs font-medium transition',
                            quickAddType === 'task' ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-400',
                        ]"
                        @click="quickAddType = 'task'"
                    >
                        Task
                    </button>
                </div>
                <input
                    v-model="quickAddForm.title"
                    type="text"
                    :placeholder="quickAddType === 'idea' ? 'Capture a new idea…' : 'Add a quick task…'"
                    class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <Button type="submit" :disabled="quickAddForm.processing || !quickAddForm.title">Add</Button>
            </form>
        </Card>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">Open tasks</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ props.stats.openTasks }}</p>
            </Card>
            <Card>
                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">Completed this week</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-500">{{ props.stats.completedThisWeek }}</p>
            </Card>
            <Card>
                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">Active milestones</p>
                <p class="mt-1 text-2xl font-semibold text-cyan-500">{{ props.stats.activeMilestones }}</p>
            </Card>
            <Card>
                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">Routines today</p>
                <p class="mt-1 text-2xl font-semibold text-amber-500">{{ props.stats.routinesCompletedToday }}/{{ props.stats.routinesTotal }}</p>
            </Card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section>
                <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-slate-100">Due today &amp; overdue</h2>
                <div class="h-56">
                    <div v-if="props.dueTasks.length === 0" class="flex h-full items-center justify-center">
                        <EmptyState title="Nothing due" description="You're all caught up." />
                    </div>
                    <div v-else class="scrollbar-thin flex h-full flex-col gap-2 overflow-y-auto pr-1">
                        <Link
                            v-for="task in props.dueTasks"
                            :key="task.id"
                            :href="`/tasks/${task.id}`"
                            class="flex items-center justify-between rounded-md border border-slate-200 bg-white px-3 py-2 hover:border-cyan-400/50 dark:border-slate-800 dark:bg-slate-900/60"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800 dark:text-slate-200">{{ task.title }}</p>
                                <p :class="['font-mono text-xs', isOverdue(task.due_date) ? 'text-rose-500' : 'text-slate-400 dark:text-slate-500']">
                                    {{ isOverdue(task.due_date) ? 'Overdue · ' : 'Due ' }}{{ formatDate(task.due_date) }}
                                </p>
                            </div>
                            <Badge :color="taskPriorityMeta[task.priority].color">{{ taskPriorityMeta[task.priority].label }}</Badge>
                        </Link>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-slate-100">Active milestones</h2>
                <div class="h-56">
                    <div v-if="props.activeMilestones.length === 0" class="flex h-full items-center justify-center">
                        <EmptyState title="No active milestones" description="Set a milestone active to see it here." />
                    </div>
                    <div v-else class="scrollbar-thin flex h-full flex-col gap-3 overflow-y-auto pr-1">
                        <Link
                            v-for="milestone in props.activeMilestones"
                            :key="milestone.id"
                            :href="`/milestones/${milestone.id}`"
                            class="block rounded-md border border-slate-200 bg-white px-3 py-2 hover:border-cyan-400/50 dark:border-slate-800 dark:bg-slate-900/60"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ milestone.title }}</p>
                                <Badge :color="milestoneStatusMeta[milestone.status].color">{{ milestoneStatusMeta[milestone.status].label }}</Badge>
                            </div>
                            <p class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500">Target {{ formatDate(milestone.target_date) }}</p>
                            <div class="mt-2">
                                <ProgressBar :value="milestone.progress ?? 0" />
                            </div>
                        </Link>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-slate-100">Weekly Goal</h2>
                <EmptyState
                    v-if="props.weeklyGoalRoutines.length === 0"
                    title="No weekly goals yet"
                    description="Edit a routine and mark it as a weekly goal."
                />
                <div v-else class="flex flex-col gap-2">
                    <button
                        v-for="routine in props.weeklyGoalRoutines"
                        :key="routine.id"
                        type="button"
                        class="flex items-center justify-between gap-3 rounded-md border border-slate-200 bg-white px-3 py-2 text-left hover:border-cyan-400/50 dark:border-slate-800 dark:bg-slate-900/60"
                        @click="toggleRoutine(routine)"
                    >
                        <div class="min-w-0">
                            <p
                                :class="[
                                    'truncate text-sm font-medium',
                                    isRoutineDoneToday(routine)
                                        ? 'text-slate-400 line-through dark:text-slate-600'
                                        : 'text-slate-800 dark:text-slate-200',
                                ]"
                            >
                                {{ routine.title }}
                            </p>
                            <p class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ weeklyCompletedCount(routine) }}/7 this week</p>
                        </div>
                        <span
                            :class="[
                                'inline-flex h-5 w-5 shrink-0 items-center justify-center rounded border text-xs transition',
                                isRoutineDoneToday(routine)
                                    ? 'border-cyan-500 bg-cyan-500 text-white'
                                    : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-800',
                            ]"
                        >
                            <span v-if="isRoutineDoneToday(routine)">✓</span>
                        </span>
                    </button>
                </div>
            </section>

            <section class="lg:col-span-2">
                <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-slate-100">Recent ideas</h2>
                <EmptyState v-if="props.recentIdeas.length === 0" title="No ideas yet" description="Capture one using the field above." />
                <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <Card v-for="idea in props.recentIdeas" :key="idea.id">
                        <div class="flex items-start justify-between gap-2">
                            <Link :href="`/ideas/${idea.id}`" class="font-medium text-slate-900 hover:text-cyan-600 dark:text-slate-100 dark:hover:text-cyan-400">
                                {{ idea.title }}
                            </Link>
                            <Badge :color="ideaStatusMeta[idea.status].color">{{ ideaStatusMeta[idea.status].label }}</Badge>
                        </div>
                        <div class="mt-3 flex justify-end border-t border-slate-100 pt-2 dark:border-slate-800">
                            <Button variant="ghost" size="sm" @click="convertIdea(idea)">Convert to task</Button>
                        </div>
                    </Card>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
