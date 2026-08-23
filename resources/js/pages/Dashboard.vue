<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    computed,
    onMounted,
    onUnmounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import type { ComponentPublicInstance } from 'vue';
import { store as storeIdea } from '@/actions/App/Http/Controllers/IdeaController';
import { toggle as toggleRoutineCompletion } from '@/actions/App/Http/Controllers/RoutineCompletionController';
import {
    start as startRoutineTimer,
    stop as stopRoutineTimer,
} from '@/actions/App/Http/Controllers/RoutineTimerController';
import { store as storeTask } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import ProgressBar from '@/components/ui/ProgressBar.vue';
import SectionHeader from '@/components/ui/SectionHeader.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    dateKey,
    formatDate,
    ideaStatusMeta,
    milestoneStatusMeta,
    ruleKindMeta,
    taskPriorityMeta,
} from '@/lib/status';
import type { Idea, Milestone, Routine, Rule, RuleKind, Task } from '@/types';

type Tone = 'slate' | 'cyan' | 'emerald' | 'amber' | 'rose';

const props = defineProps<{
    dueTasks: Task[];
    activeMilestones: Milestone[];
    recentIdeas: Idea[];
    rules: Rule[];
    todayRoutines: Routine[];
    weeklyGoalRoutines: Routine[];
    weekDates: string[];
    stats: {
        openTasks: number;
        completedThisWeek: number;
        activeMilestones: number;
        routinesCompletedToday: number;
        routinesTotal: number;
    };
}>();

const toast = useToast();
const todayDateKey = new Date().toLocaleDateString('en-CA');

const todayLabel = new Date().toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
});

// --- clock -----------------------------------------------------------

const now = ref(Date.now());
let tickInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    tickInterval = setInterval(() => {
        now.value = Date.now();
    }, 1000);

    scrollRailToNow();
});

onUnmounted(() => {
    clearInterval(tickInterval);
});

/**
 * Minutes since midnight for an HH:MM or HH:MM:SS clock string.
 */
function minutesOfDay(time: string): number {
    const [hour, minute] = time.split(':').map(Number);

    return hour * 60 + minute;
}

function formatTime(time: string): string {
    const [hour, minute] = time.split(':').map(Number);
    const hour12 = hour % 12 === 0 ? 12 : hour % 12;

    return `${hour12}:${String(minute).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;
}

function timeToday(time: string): Date {
    const [hour, minute] = time.split(':').map(Number);
    const date = new Date(now.value);
    date.setHours(hour, minute, 0, 0);

    return date;
}

// --- the day rail ----------------------------------------------------

interface RailEntry {
    key: string;
    title: string;
    minutes: number;
    tone: Tone;
    done: boolean;
    href: string | null;
    routine: Routine | null;
}

function isRoutineDoneToday(routine: Routine): boolean {
    return (routine.completions ?? []).some(
        (completion) => dateKey(completion.date) === todayDateKey,
    );
}

const railEntries = computed<RailEntry[]>(() => [
    ...props.dueTasks
        .filter(
            (task) =>
                task.due_time &&
                dateKey(task.due_date as string) === todayDateKey,
        )
        .map((task) => ({
            key: `task-${task.id}`,
            title: task.title,
            minutes: minutesOfDay(task.due_time as string),
            tone: taskPriorityMeta[task.priority].color as Tone,
            done: false,
            href: `/tasks/${task.id}`,
            routine: null,
        })),
    ...props.todayRoutines
        .filter((routine) => routine.time)
        .map((routine) => ({
            key: `routine-${routine.id}`,
            title: routine.title,
            minutes: minutesOfDay(routine.time as string),
            tone: 'cyan' as Tone,
            done: isRoutineDoneToday(routine),
            href: null,
            routine,
        })),
]);

const anytimeRoutines = computed(() =>
    props.todayRoutines.filter((routine) => !routine.time),
);

const nowMinutes = computed(() => {
    const date = new Date(now.value);

    return date.getHours() * 60 + date.getMinutes();
});

const nowClock = computed(() =>
    new Date(now.value).toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
    }),
);

type RailRow =
    | { key: string; kind: 'entry'; entry: RailEntry }
    | { key: string; kind: 'now' };

interface RailBand {
    hour: number;
    isNow: boolean;
    gapBefore: boolean;
    rows: RailRow[];
}

/**
 * Only the hours holding something, plus the hour being lived in. Empty
 * stretches collapse to a dashed break, so the shape of the day reads at a
 * glance instead of scrolling past hours where nothing happens.
 */
const railBands = computed<RailBand[]>(() => {
    const byHour = new Map<number, RailEntry[]>();

    for (const entry of railEntries.value) {
        const hour = Math.floor(entry.minutes / 60);
        byHour.set(hour, [...(byHour.get(hour) ?? []), entry]);
    }

    const currentHour = Math.floor(nowMinutes.value / 60);

    if (!byHour.has(currentHour)) {
        byHour.set(currentHour, []);
    }

    const shownHours = [...byHour.keys()].sort((a, b) => a - b);

    return shownHours.map((hour, index) => {
        const entries = (byHour.get(hour) as RailEntry[]).sort(
            (a, b) => a.minutes - b.minutes,
        );

        const rows: RailRow[] = entries.map((entry) => ({
            key: entry.key,
            kind: 'entry' as const,
            entry,
        }));

        if (hour === currentHour) {
            const passed = entries.filter(
                (entry) => entry.minutes <= nowMinutes.value,
            ).length;

            rows.splice(passed, 0, { key: 'now', kind: 'now' as const });
        }

        return {
            hour,
            isNow: hour === currentHour,
            gapBefore: index > 0 && hour > shownHours[index - 1] + 1,
            rows,
        };
    });
});

const rail = useTemplateRef<HTMLElement>('rail');
const nowBand = ref<HTMLElement | null>(null);

function bindNowBand(element: Element | ComponentPublicInstance | null): void {
    nowBand.value = element as HTMLElement | null;
}

/**
 * Centre the live hour, but only on days busy enough to overflow the rail.
 */
function scrollRailToNow(): void {
    if (!rail.value || !nowBand.value) {
        return;
    }

    rail.value.scrollTop = Math.max(
        0,
        nowBand.value.offsetTop - rail.value.clientHeight / 2,
    );
}

const entryToneClasses: Record<Tone, string> = {
    slate: 'bg-slate-400 dark:bg-slate-600',
    cyan: 'bg-cyan-500',
    emerald: 'bg-emerald-500',
    amber: 'bg-amber-500',
    rose: 'bg-rose-500',
};

// --- routines --------------------------------------------------------

function toggleRoutine(routine: Routine): void {
    router.post(
        toggleRoutineCompletion.url(routine.id),
        { date: todayDateKey },
        { preserveScroll: true, preserveState: true },
    );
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

    return Math.max(
        0,
        Math.floor((timeToday(routine.end_time).getTime() - now.value) / 1000),
    );
}

function formatCountdown(seconds: number): string {
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

function startTimer(routine: Routine): void {
    router.post(
        startRoutineTimer.url(routine.id),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

function stopTimer(routine: Routine): void {
    router.post(
        stopRoutineTimer.url(routine.id),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

const elapsedTimersReloaded = new Set<number>();

watch(now, () => {
    const anyElapsed = props.todayRoutines.some(
        (routine) =>
            routine.timer_started_at &&
            timerRemainingSeconds(routine) <= 0 &&
            !elapsedTimersReloaded.has(routine.id),
    );

    if (!anyElapsed) {
        return;
    }

    for (const routine of props.todayRoutines) {
        if (routine.timer_started_at && timerRemainingSeconds(routine) <= 0) {
            elapsedTimersReloaded.add(routine.id);
        }
    }

    router.reload({ only: ['todayRoutines', 'weeklyGoalRoutines', 'stats'] });
});

// --- weekly goals ----------------------------------------------------

interface WeekDay {
    date: string;
    letter: string;
    label: string;
    done: boolean;
    isToday: boolean;
}

function weekDaysFor(routine: Routine): WeekDay[] {
    const completed = new Set(
        (routine.completions ?? []).map((completion) =>
            dateKey(completion.date),
        ),
    );

    return props.weekDates.map((date) => {
        const [year, month, day] = date.split('-').map(Number);

        return {
            date,
            letter: new Date(year, month - 1, day).toLocaleDateString('en-US', {
                weekday: 'narrow',
            }),
            label: new Date(year, month - 1, day).toLocaleDateString('en-US', {
                weekday: 'short',
                month: 'short',
                day: 'numeric',
            }),
            done: completed.has(date),
            isToday: date === todayDateKey,
        };
    });
}

// --- lists -----------------------------------------------------------

function isOverdue(dueDate: string | null): boolean {
    if (!dueDate) {
        return false;
    }

    return dateKey(dueDate) < todayDateKey;
}

/**
 * The strip echoes the blocks: the keyword names each side once, then its rules
 * run on one line instead of repeating the keyword per rule.
 */
const ruleSides = computed(() =>
    (['never', 'always'] as RuleKind[])
        .map((kind) => ({
            kind,
            titles: props.rules
                .filter((rule) => rule.kind === kind)
                .map((rule) => rule.title)
                .join(' \u00b7 '),
        }))
        .filter((side) => side.titles !== ''),
);

const overdueCount = computed(
    () => props.dueTasks.filter((task) => isOverdue(task.due_date)).length,
);

function dueLabel(task: Task): string {
    if (dateKey(task.due_date as string) !== todayDateKey) {
        return formatDate(task.due_date);
    }

    return task.due_time ? formatTime(task.due_time) : 'today';
}

// --- capture ---------------------------------------------------------

const quickAddType = ref<'idea' | 'task'>('idea');
const quickAddForm = useForm({ title: '' });

const quickAddPlaceholder = computed(() =>
    quickAddType.value === 'idea'
        ? 'What just occurred to you?'
        : 'What needs doing?',
);

function submitQuickAdd(): void {
    const captured = quickAddType.value;

    quickAddForm.post(captured === 'idea' ? storeIdea.url() : storeTask.url(), {
        preserveScroll: true,
        onSuccess: () => {
            quickAddForm.reset();
            toast.success(captured === 'idea' ? 'Idea added.' : 'Task added.');
        },
    });
}

function convertIdea(idea: Idea): void {
    router.post(
        storeTask.url(),
        { title: idea.title, idea_id: idea.id },
        {
            preserveScroll: true,
            onSuccess: () => toast.success('Made it a task.'),
        },
    );
}
</script>

<template>
    <AppLayout>
        <header
            class="mb-6 flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100"
                >
                    Today
                </h1>
                <p
                    class="mt-1.5 font-mono text-xs text-slate-500 dark:text-slate-500"
                >
                    {{ todayLabel }}
                    <span class="mx-1 text-slate-300 dark:text-slate-700"
                        >·</span
                    >
                    {{ props.stats.openTasks }} open
                    <span class="mx-1 text-slate-300 dark:text-slate-700"
                        >·</span
                    >
                    {{ props.stats.completedThisWeek }} done this week
                </p>
            </div>

            <form
                class="flex w-full items-stretch overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:border-cyan-500/60 lg:w-[440px] dark:border-slate-800 dark:bg-slate-900/60"
                @submit.prevent="submitQuickAdd"
            >
                <div
                    class="flex shrink-0 border-r border-slate-200 dark:border-slate-800"
                >
                    <button
                        v-for="type in ['idea', 'task'] as const"
                        :key="type"
                        type="button"
                        :aria-pressed="quickAddType === type"
                        :class="[
                            'px-3.5 text-xs font-medium capitalize transition focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none focus-visible:ring-inset',
                            quickAddType === type
                                ? 'bg-cyan-600 text-white'
                                : 'text-slate-500 hover:text-slate-900 dark:text-slate-500 dark:hover:text-slate-200',
                        ]"
                        @click="quickAddType = type"
                    >
                        {{ type }}
                    </button>
                </div>

                <input
                    v-model="quickAddForm.title"
                    type="text"
                    :placeholder="quickAddPlaceholder"
                    :aria-label="quickAddPlaceholder"
                    class="min-w-0 flex-1 bg-transparent px-3 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:outline-none dark:text-slate-100 dark:placeholder-slate-600"
                />

                <button
                    type="submit"
                    :disabled="quickAddForm.processing || !quickAddForm.title"
                    class="shrink-0 border-l border-slate-200 px-4 text-sm font-medium text-slate-500 transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none focus-visible:ring-inset disabled:cursor-not-allowed disabled:text-slate-300 dark:border-slate-800 dark:text-slate-400 dark:disabled:text-slate-700"
                >
                    Add
                </button>
            </form>
        </header>

        <!-- The standing rules, kept in sight before the day's work. -->
        <section
            v-if="props.rules.length > 0"
            class="mb-8 flex flex-wrap items-baseline gap-x-8 gap-y-2 border-y border-slate-200 py-3 dark:border-slate-800"
        >
            <p
                v-for="side in ruleSides"
                :key="side.kind"
                class="flex min-w-0 items-baseline gap-2"
            >
                <span
                    :class="[
                        'shrink-0 font-mono text-[11px]',
                        ruleKindMeta[side.kind].text,
                    ]"
                >
                    {{ side.kind }}
                </span>
                <span class="text-xs text-slate-600 dark:text-slate-300">
                    {{ side.titles }}
                </span>
            </p>

            <Link
                href="/rules"
                class="ml-auto shrink-0 font-mono text-xs text-slate-400 transition hover:text-cyan-500 dark:text-slate-500"
            >
                All rules
            </Link>
        </section>

        <div
            class="grid grid-cols-1 gap-x-8 gap-y-10 lg:grid-cols-2 xl:grid-cols-[272px_minmax(0,1fr)_400px]"
        >
            <!-- The day rail: today, hour by hour, anchored to the moment. -->
            <aside
                class="flex flex-col self-start rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900/60"
            >
                <div
                    class="flex items-baseline justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800"
                >
                    <h2
                        class="text-sm font-semibold tracking-tight text-slate-900 dark:text-slate-100"
                    >
                        Today
                    </h2>
                    <span
                        class="font-mono text-xs text-slate-400 dark:text-slate-500"
                    >
                        {{ props.stats.routinesCompletedToday }}/{{
                            props.stats.routinesTotal
                        }}
                        done
                    </span>
                </div>

                <div
                    ref="rail"
                    class="max-h-[520px] scrollbar-thin overflow-y-auto px-4 py-3"
                >
                    <ol class="flex flex-col">
                        <template v-for="band in railBands" :key="band.hour">
                            <li
                                v-if="band.gapBefore"
                                aria-hidden="true"
                                class="ml-6 h-3 border-l border-dashed border-slate-200 dark:border-slate-800"
                            />

                            <li
                                :ref="band.isNow ? bindNowBand : undefined"
                                class="flex items-start"
                            >
                                <span
                                    :class="[
                                        'flex h-5 w-6 shrink-0 items-center justify-end pr-2 font-mono text-[10px] tabular-nums',
                                        band.isNow
                                            ? 'text-cyan-500'
                                            : 'text-slate-300 dark:text-slate-600',
                                    ]"
                                >
                                    {{ band.hour }}
                                </span>

                                <div
                                    :class="[
                                        'min-w-0 flex-1 border-l pl-3',
                                        band.isNow
                                            ? 'border-cyan-500/40'
                                            : 'border-slate-100 dark:border-slate-800',
                                    ]"
                                >
                                    <template
                                        v-for="row in band.rows"
                                        :key="row.key"
                                    >
                                        <div
                                            v-if="row.kind === 'now'"
                                            class="pointer-events-none flex h-5 items-center gap-2"
                                        >
                                            <span
                                                class="h-px flex-1 bg-cyan-500 shadow-[0_0_8px_rgba(34,211,238,0.8)]"
                                            />
                                            <span
                                                class="shrink-0 font-mono text-[10px] text-cyan-500 tabular-nums"
                                                >{{ nowClock }}</span
                                            >
                                        </div>

                                        <component
                                            :is="row.entry.href ? Link : 'div'"
                                            v-else
                                            :href="row.entry.href ?? undefined"
                                            class="group flex h-5 items-center gap-2"
                                        >
                                            <span
                                                class="h-3 w-[2px] shrink-0 rounded-full"
                                                :class="
                                                    entryToneClasses[
                                                        row.entry.tone
                                                    ]
                                                "
                                            />

                                            <button
                                                v-if="row.entry.routine"
                                                type="button"
                                                :class="[
                                                    'min-w-0 flex-1 truncate text-left text-[11px] leading-none transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none',
                                                    row.entry.done
                                                        ? 'text-slate-400 line-through dark:text-slate-600'
                                                        : 'text-slate-600 dark:text-slate-300',
                                                ]"
                                                @click="
                                                    toggleRoutine(
                                                        row.entry.routine,
                                                    )
                                                "
                                            >
                                                {{ row.entry.title }}
                                            </button>
                                            <span
                                                v-else
                                                class="min-w-0 flex-1 truncate text-[11px] leading-none text-slate-600 transition group-hover:text-cyan-500 dark:text-slate-300"
                                            >
                                                {{ row.entry.title }}
                                            </span>

                                            <template
                                                v-if="
                                                    row.entry.routine?.has_timer
                                                "
                                            >
                                                <button
                                                    v-if="
                                                        row.entry.routine
                                                            .timer_started_at
                                                    "
                                                    type="button"
                                                    class="shrink-0 font-mono text-[10px] text-cyan-500 tabular-nums hover:text-cyan-400 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none"
                                                    @click="
                                                        stopTimer(
                                                            row.entry.routine,
                                                        )
                                                    "
                                                >
                                                    {{
                                                        formatCountdown(
                                                            timerRemainingSeconds(
                                                                row.entry
                                                                    .routine,
                                                            ),
                                                        )
                                                    }}
                                                    stop
                                                </button>
                                                <button
                                                    v-else-if="
                                                        !row.entry.done &&
                                                        canStartTimer(
                                                            row.entry.routine,
                                                        )
                                                    "
                                                    type="button"
                                                    class="shrink-0 font-mono text-[10px] text-slate-400 hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-600"
                                                    @click="
                                                        startTimer(
                                                            row.entry.routine,
                                                        )
                                                    "
                                                >
                                                    start
                                                </button>
                                            </template>
                                        </component>
                                    </template>
                                </div>
                            </li>
                        </template>
                    </ol>

                    <p
                        v-if="railEntries.length === 0"
                        class="mt-1.5 pl-9 text-xs text-slate-400 dark:text-slate-600"
                    >
                        Nothing on the clock today.
                    </p>
                </div>

                <div
                    class="border-t border-slate-200 px-4 py-3 dark:border-slate-800"
                >
                    <p
                        class="font-mono text-[10px] tracking-[0.16em] text-slate-400 uppercase dark:text-slate-500"
                    >
                        Any time
                    </p>

                    <ul
                        v-if="anytimeRoutines.length > 0"
                        class="mt-2.5 flex flex-col gap-2"
                    >
                        <li
                            v-for="routine in anytimeRoutines"
                            :key="routine.id"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center gap-2.5 text-left focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none"
                                :aria-pressed="isRoutineDoneToday(routine)"
                                @click="toggleRoutine(routine)"
                            >
                                <span
                                    :class="[
                                        'flex h-4 w-4 shrink-0 items-center justify-center rounded-[4px] border text-[9px] leading-none transition',
                                        isRoutineDoneToday(routine)
                                            ? 'border-cyan-500 bg-cyan-500 text-white'
                                            : 'border-slate-300 dark:border-slate-700',
                                    ]"
                                >
                                    <span v-if="isRoutineDoneToday(routine)"
                                        >&check;</span
                                    >
                                </span>
                                <span
                                    :class="[
                                        'min-w-0 flex-1 truncate text-xs',
                                        isRoutineDoneToday(routine)
                                            ? 'text-slate-400 line-through dark:text-slate-600'
                                            : 'text-slate-600 dark:text-slate-300',
                                    ]"
                                >
                                    {{ routine.title }}
                                </span>
                            </button>
                        </li>
                    </ul>

                    <p
                        v-else
                        class="mt-2 text-xs text-slate-400 dark:text-slate-600"
                    >
                        Every routine today has a time.
                    </p>
                </div>
            </aside>

            <div class="flex flex-col gap-10">
                <section>
                    <SectionHeader title="Due now">
                        <template #meta>
                            <span>{{ props.dueTasks.length }}</span>
                            <span v-if="overdueCount > 0" class="text-rose-500"
                                >{{ overdueCount }} overdue</span
                            >
                        </template>
                    </SectionHeader>

                    <ul
                        v-if="props.dueTasks.length > 0"
                        class="divide-y divide-slate-100 dark:divide-slate-800/80"
                    >
                        <li v-for="task in props.dueTasks" :key="task.id">
                            <Link
                                :href="`/tasks/${task.id}`"
                                class="group flex items-center gap-3 py-2.5 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none"
                            >
                                <span
                                    class="h-1.5 w-1.5 shrink-0 rounded-full"
                                    :class="
                                        isOverdue(task.due_date)
                                            ? 'bg-rose-500'
                                            : 'bg-slate-300 dark:bg-slate-700'
                                    "
                                />
                                <span
                                    class="min-w-0 flex-1 truncate text-sm text-slate-800 transition group-hover:text-cyan-500 dark:text-slate-200"
                                >
                                    {{ task.title }}
                                </span>
                                <span
                                    class="shrink-0 font-mono text-xs"
                                    :class="
                                        isOverdue(task.due_date)
                                            ? 'text-rose-500'
                                            : 'text-slate-400 dark:text-slate-500'
                                    "
                                >
                                    {{ dueLabel(task) }}
                                </span>
                                <Badge
                                    :color="
                                        taskPriorityMeta[task.priority].color
                                    "
                                    >{{
                                        taskPriorityMeta[task.priority].label
                                    }}</Badge
                                >
                            </Link>
                        </li>
                    </ul>

                    <p
                        v-else
                        class="py-4 text-sm text-slate-400 dark:text-slate-600"
                    >
                        Nothing is due. Give a task a date and it shows up here.
                    </p>
                </section>

                <section>
                    <SectionHeader title="Weekly goals">
                        <template #meta>
                            <span>{{ props.weeklyGoalRoutines.length }}</span>
                        </template>
                    </SectionHeader>

                    <ul
                        v-if="props.weeklyGoalRoutines.length > 0"
                        class="divide-y divide-slate-100 dark:divide-slate-800/80"
                    >
                        <li
                            v-for="routine in props.weeklyGoalRoutines"
                            :key="routine.id"
                            class="flex items-center gap-4 py-2.5"
                        >
                            <button
                                type="button"
                                :class="[
                                    'min-w-0 flex-1 truncate text-left text-sm transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none',
                                    isRoutineDoneToday(routine)
                                        ? 'text-slate-400 line-through dark:text-slate-600'
                                        : 'text-slate-800 dark:text-slate-200',
                                ]"
                                @click="toggleRoutine(routine)"
                            >
                                {{ routine.title }}
                            </button>

                            <div class="flex shrink-0 gap-1">
                                <span
                                    v-for="day in weekDaysFor(routine)"
                                    :key="day.date"
                                    :title="day.label"
                                    :class="[
                                        'flex h-4 w-4 items-center justify-center rounded-[3px] border font-mono text-[9px] leading-none',
                                        day.done
                                            ? 'border-emerald-400 bg-emerald-400 text-slate-900'
                                            : day.isToday
                                              ? 'border-cyan-500 text-cyan-500'
                                              : 'border-slate-200 text-slate-300 dark:border-slate-700 dark:text-slate-600',
                                    ]"
                                >
                                    {{ day.letter }}
                                </span>
                            </div>
                        </li>
                    </ul>

                    <p
                        v-else
                        class="py-4 text-sm text-slate-400 dark:text-slate-600"
                    >
                        No weekly goals yet. Mark a routine as a weekly goal to
                        track its streak here.
                    </p>
                </section>
            </div>

            <div class="flex flex-col gap-10 lg:col-span-2 xl:col-span-1">
                <section>
                    <SectionHeader title="Milestones in flight">
                        <template #meta>
                            <span>{{ props.activeMilestones.length }}</span>
                        </template>
                    </SectionHeader>

                    <div
                        v-if="props.activeMilestones.length > 0"
                        class="mt-3 flex flex-col gap-3"
                    >
                        <Link
                            v-for="milestone in props.activeMilestones"
                            :key="milestone.id"
                            :href="`/milestones/${milestone.id}`"
                            class="block rounded-xl border border-slate-200 bg-white p-3.5 transition hover:border-cyan-400/50 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:border-slate-800 dark:bg-slate-900/60"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <p
                                    class="min-w-0 flex-1 truncate text-sm font-medium text-slate-800 dark:text-slate-200"
                                >
                                    {{ milestone.title }}
                                </p>
                                <Badge
                                    :color="
                                        milestoneStatusMeta[milestone.status]
                                            .color
                                    "
                                    >{{
                                        milestoneStatusMeta[milestone.status]
                                            .label
                                    }}</Badge
                                >
                            </div>
                            <p
                                class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500"
                            >
                                {{
                                    milestone.target_date
                                        ? formatDate(milestone.target_date)
                                        : 'No target date'
                                }}
                            </p>
                            <div class="mt-3 flex items-center gap-3">
                                <ProgressBar
                                    class="flex-1"
                                    :value="milestone.progress ?? 0"
                                />
                                <span
                                    class="shrink-0 font-mono text-xs text-slate-400 tabular-nums dark:text-slate-500"
                                >
                                    {{ milestone.progress ?? 0 }}%
                                </span>
                            </div>
                        </Link>
                    </div>

                    <p
                        v-else
                        class="py-4 text-sm text-slate-400 dark:text-slate-600"
                    >
                        Nothing in flight. Set a milestone active to watch it
                        move.
                    </p>
                </section>

                <section>
                    <SectionHeader title="Latest ideas">
                        <template #meta>
                            <span>{{ props.recentIdeas.length }}</span>
                            <Link
                                href="/ideas"
                                class="transition hover:text-cyan-500"
                                >All ideas</Link
                            >
                        </template>
                    </SectionHeader>

                    <ul
                        v-if="props.recentIdeas.length > 0"
                        class="divide-y divide-slate-100 dark:divide-slate-800/80"
                    >
                        <li
                            v-for="idea in props.recentIdeas"
                            :key="idea.id"
                            class="flex items-center gap-3 py-2.5"
                        >
                            <Link
                                :href="`/ideas/${idea.id}`"
                                class="min-w-0 flex-1 truncate text-sm text-slate-800 transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-200"
                            >
                                {{ idea.title }}
                            </Link>
                            <Badge :color="ideaStatusMeta[idea.status].color">{{
                                ideaStatusMeta[idea.status].label
                            }}</Badge>
                            <button
                                type="button"
                                class="shrink-0 font-mono text-xs text-slate-400 transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-500"
                                @click="convertIdea(idea)"
                            >
                                Make it a task
                            </button>
                        </li>
                    </ul>

                    <p
                        v-else
                        class="py-4 text-sm text-slate-400 dark:text-slate-600"
                    >
                        No ideas yet. Capture one in the field above.
                    </p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
