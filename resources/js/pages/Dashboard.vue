<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { store as storeIdea } from '@/actions/App/Http/Controllers/IdeaController';
import { toggle as toggleRoutineCompletion } from '@/actions/App/Http/Controllers/RoutineCompletionController';
import { start as startRoutineTimer, stop as stopRoutineTimer } from '@/actions/App/Http/Controllers/RoutineTimerController';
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

// --- routine timers --------------------------------------------------

const now = ref(Date.now());
let tickInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    tickInterval = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onUnmounted(() => {
    clearInterval(tickInterval);
});

function timeToday(time: string): Date {
    const [h, m] = time.split(':').map(Number);
    const date = new Date(now.value);
    date.setHours(h, m, 0, 0);

    return date;
}

function canStartTimer(routine: Routine): boolean {
    if (!routine.end_time) {
        return false;
    }

    return now.value < timeToday(routine.end_time).getTime();
}

function timerRemainingSeconds(routine: Routine): number {
    if (!routine.timer_started_at || !routine.end_time) {
        return 0;
    }

    return Math.max(0, Math.floor((timeToday(routine.end_time).getTime() - now.value) / 1000));
}

function formatCountdown(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;

    return `${m}:${String(s).padStart(2, '0')}`;
}

function startTimer(routine: Routine) {
    router.post(startRoutineTimer.url(routine.id), {}, { preserveScroll: true, preserveState: true });
}

function stopTimer(routine: Routine) {
    router.post(stopRoutineTimer.url(routine.id), {}, { preserveScroll: true, preserveState: true });
}

const elapsedTimersReloaded = new Set<number>();

watch(now, () => {
    const anyElapsed = props.weeklyGoalRoutines.some(
        (routine) => routine.timer_started_at && timerRemainingSeconds(routine) <= 0 && !elapsedTimersReloaded.has(routine.id),
    );

    if (!anyElapsed) {
        return;
    }

    for (const routine of props.weeklyGoalRoutines) {
        if (routine.timer_started_at && timerRemainingSeconds(routine) <= 0) {
            elapsedTimersReloaded.add(routine.id);
        }
    }

    router.reload({ only: ['weeklyGoalRoutines', 'stats'] });
});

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
                    <div
                        v-for="routine in props.weeklyGoalRoutines"
                        :key="routine.id"
                        class="flex items-center justify-between gap-3 rounded-md border border-slate-200 bg-white px-3 py-2 dark:border-slate-800 dark:bg-slate-900/60"
                    >
                        <button type="button" class="min-w-0 flex-1 text-left" @click="toggleRoutine(routine)">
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
                            <p class="font-mono text-xs text-slate-400 dark:text-slate-500">
                                <template v-if="routine.timer_started_at">{{ formatCountdown(timerRemainingSeconds(routine)) }} left</template>
                                <template v-else>{{ weeklyCompletedCount(routine) }}/7 this week</template>
                            </p>
                        </button>

                        <div class="flex shrink-0 items-center gap-2">
                            <Button v-if="routine.timer_started_at" variant="secondary" size="sm" @click="stopTimer(routine)">Stop</Button>
                            <template v-else>
                                <Button
                                    v-if="routine.has_timer && !isRoutineDoneToday(routine) && canStartTimer(routine)"
                                    variant="secondary"
                                    size="sm"
                                    @click="startTimer(routine)"
                                >
                                    Start
                                </Button>
                                <button
                                    type="button"
                                    :class="[
                                        'inline-flex h-5 w-5 items-center justify-center rounded border text-xs transition',
                                        isRoutineDoneToday(routine)
                                            ? 'border-cyan-500 bg-cyan-500 text-white'
                                            : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-800',
                                    ]"
                                    @click="toggleRoutine(routine)"
                                >
                                    <span v-if="isRoutineDoneToday(routine)">✓</span>
                                </button>
                            </template>
                        </div>
                    </div>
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
