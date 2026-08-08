<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dateKey, milestoneStatusMeta, taskPriorityMeta } from '@/lib/status';
import type { Milestone, Task } from '@/types';

const props = defineProps<{
    tasks: Task[];
    milestones: Milestone[];
}>();

interface CalendarEvent {
    id: number;
    type: 'task' | 'milestone';
    title: string;
    href: string;
    dateKey: string;
    color: 'slate' | 'cyan' | 'emerald' | 'amber' | 'rose' | 'violet';
    subtitle: string;
}

const events = computed<CalendarEvent[]>(() => [
    ...props.tasks.map((task) => ({
        id: task.id,
        type: 'task' as const,
        title: task.title,
        href: `/tasks/${task.id}`,
        dateKey: dateKey(task.due_date as string),
        color: taskPriorityMeta[task.priority].color,
        subtitle: `Task · ${taskPriorityMeta[task.priority].label} priority`,
    })),
    ...props.milestones.map((milestone) => ({
        id: milestone.id,
        type: 'milestone' as const,
        title: milestone.title,
        href: `/milestones/${milestone.id}`,
        dateKey: dateKey(milestone.target_date as string),
        color: 'violet' as const,
        subtitle: `Milestone · ${milestoneStatusMeta[milestone.status].label}`,
    })),
]);

const eventsByDate = computed(() => {
    const map = new Map<string, CalendarEvent[]>();

    for (const event of events.value) {
        const list = map.get(event.dateKey) ?? [];
        list.push(event);
        map.set(event.dateKey, list);
    }

    return map;
});

function toKey(date: Date): string {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const today = new Date();
const todayKey = toKey(today);

const viewMode = ref<'month' | 'week'>('month');
const anchor = ref(new Date(today.getFullYear(), today.getMonth(), today.getDate()));
const selectedKey = ref<string | null>(todayKey);

const monthLabel = computed(() =>
    anchor.value.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }),
);

const weekDayLabels = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

const monthWeeks = computed(() => {
    const year = anchor.value.getFullYear();
    const month = anchor.value.getMonth();
    const firstOfMonth = new Date(year, month, 1);
    const startOffset = firstOfMonth.getDay();
    const gridStart = new Date(year, month, 1 - startOffset);

    const weeks: { date: Date; key: string; inMonth: boolean }[][] = [];
    const cursor = new Date(gridStart);

    for (let week = 0; week < 6; week++) {
        const days = [];

        for (let day = 0; day < 7; day++) {
            days.push({ date: new Date(cursor), key: toKey(cursor), inMonth: cursor.getMonth() === month });
            cursor.setDate(cursor.getDate() + 1);
        }

        weeks.push(days);
    }

    return weeks;
});

const weekDays = computed(() => {
    const start = new Date(anchor.value);
    start.setDate(start.getDate() - start.getDay());

    return Array.from({ length: 7 }, (_, i) => {
        const date = new Date(start);
        date.setDate(start.getDate() + i);

        return { date, key: toKey(date), inMonth: true };
    });
});

function eventsFor(key: string): CalendarEvent[] {
    return eventsByDate.value.get(key) ?? [];
}

function goToday() {
    anchor.value = new Date(today.getFullYear(), today.getMonth(), today.getDate());
    selectedKey.value = todayKey;
}

function navigate(direction: 1 | -1) {
    const next = new Date(anchor.value);

    if (viewMode.value === 'month') {
        next.setMonth(next.getMonth() + direction);
    } else {
        next.setDate(next.getDate() + direction * 7);
    }

    anchor.value = next;
}

function selectDay(key: string) {
    selectedKey.value = selectedKey.value === key ? null : key;
}

const selectedEvents = computed(() => (selectedKey.value ? eventsFor(selectedKey.value) : []));
const selectedLabel = computed(() => {
    if (!selectedKey.value) {
return '';
}

    const [y, m, d] = selectedKey.value.split('-').map(Number);

    return new Date(y, m - 1, d).toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' });
});
</script>

<template>
    <AppLayout title="Schedule">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <Button variant="secondary" size="sm" @click="navigate(-1)">← Prev</Button>
                <Button variant="secondary" size="sm" @click="goToday">Today</Button>
                <Button variant="secondary" size="sm" @click="navigate(1)">Next →</Button>
                <span class="ml-2 font-mono text-sm text-slate-600 dark:text-slate-400">{{ monthLabel }}</span>
            </div>
            <div class="flex gap-1 rounded-md border border-slate-300 p-0.5 dark:border-slate-700">
                <button
                    type="button"
                    :class="[
                        'rounded px-3 py-1 text-xs font-medium transition',
                        viewMode === 'month' ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-400',
                    ]"
                    @click="viewMode = 'month'"
                >
                    Month
                </button>
                <button
                    type="button"
                    :class="[
                        'rounded px-3 py-1 text-xs font-medium transition',
                        viewMode === 'week' ? 'bg-cyan-600 text-white' : 'text-slate-600 dark:text-slate-400',
                    ]"
                    @click="viewMode = 'week'"
                >
                    Week
                </button>
            </div>
        </div>

        <Card class="mb-6 overflow-x-auto">
            <div class="min-w-[640px]">
                <div class="grid grid-cols-7 gap-px border-b border-slate-100 pb-2 dark:border-slate-800">
                    <div v-for="label in weekDayLabels" :key="label" class="text-center font-mono text-xs text-slate-400 dark:text-slate-500">
                        {{ label }}
                    </div>
                </div>

                <div v-if="viewMode === 'month'" class="mt-2 grid grid-cols-7 gap-1">
                    <button
                        v-for="day in monthWeeks.flat()"
                        :key="day.key"
                        type="button"
                        :class="[
                            'flex min-h-[84px] flex-col items-start gap-1 rounded-md border p-1.5 text-left transition',
                            day.inMonth
                                ? 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900/40'
                                : 'border-transparent bg-slate-50/50 text-slate-400 dark:bg-slate-900/10',
                            selectedKey === day.key && 'ring-1 ring-cyan-500',
                        ]"
                        @click="selectDay(day.key)"
                    >
                        <span
                            :class="[
                                'font-mono text-xs',
                                day.key === todayKey
                                    ? 'flex h-5 w-5 items-center justify-center rounded-full bg-cyan-600 text-white'
                                    : day.inMonth
                                      ? 'text-slate-500 dark:text-slate-400'
                                      : 'text-slate-300 dark:text-slate-700',
                            ]"
                        >
                            {{ day.date.getDate() }}
                        </span>
                        <div class="flex w-full flex-col gap-0.5">
                            <span
                                v-for="event in eventsFor(day.key).slice(0, 2)"
                                :key="`${event.type}-${event.id}`"
                                :class="[
                                    'truncate rounded px-1 py-0.5 text-[10px] leading-tight',
                                    event.type === 'milestone' ? 'bg-violet-500/15 text-violet-600 dark:text-violet-300' : '',
                                    event.type === 'task' && event.color === 'slate' && 'bg-slate-500/15 text-slate-600 dark:text-slate-300',
                                    event.type === 'task' && event.color === 'amber' && 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                    event.type === 'task' && event.color === 'rose' && 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                                ]"
                            >
                                {{ event.title }}
                            </span>
                            <span v-if="eventsFor(day.key).length > 2" class="font-mono text-[10px] text-slate-400 dark:text-slate-500">
                                +{{ eventsFor(day.key).length - 2 }} more
                            </span>
                        </div>
                    </button>
                </div>

                <div v-else class="mt-2 grid grid-cols-7 gap-1">
                    <button
                        v-for="day in weekDays"
                        :key="day.key"
                        type="button"
                        :class="[
                            'flex min-h-[160px] flex-col items-start gap-1 rounded-md border p-1.5 text-left transition',
                            'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900/40',
                            selectedKey === day.key && 'ring-1 ring-cyan-500',
                        ]"
                        @click="selectDay(day.key)"
                    >
                        <span
                            :class="[
                                'font-mono text-xs',
                                day.key === todayKey
                                    ? 'flex h-5 w-5 items-center justify-center rounded-full bg-cyan-600 text-white'
                                    : 'text-slate-500 dark:text-slate-400',
                            ]"
                        >
                            {{ day.date.getDate() }}
                        </span>
                        <div class="flex w-full flex-col gap-0.5">
                            <span
                                v-for="event in eventsFor(day.key)"
                                :key="`${event.type}-${event.id}`"
                                :class="[
                                    'truncate rounded px-1 py-0.5 text-[10px] leading-tight',
                                    event.type === 'milestone' ? 'bg-violet-500/15 text-violet-600 dark:text-violet-300' : '',
                                    event.type === 'task' && event.color === 'slate' && 'bg-slate-500/15 text-slate-600 dark:text-slate-300',
                                    event.type === 'task' && event.color === 'amber' && 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                    event.type === 'task' && event.color === 'rose' && 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                                ]"
                            >
                                {{ event.title }}
                            </span>
                        </div>
                    </button>
                </div>
            </div>
        </Card>

        <Card v-if="selectedKey">
            <h2 class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ selectedLabel }}</h2>
            <p v-if="selectedEvents.length === 0" class="text-sm text-slate-400 italic dark:text-slate-500">Nothing due this day.</p>
            <div v-else class="flex flex-col gap-2">
                <Link
                    v-for="event in selectedEvents"
                    :key="`${event.type}-${event.id}`"
                    :href="event.href"
                    class="flex items-center justify-between rounded-md border border-slate-100 px-3 py-2 hover:border-cyan-400/50 dark:border-slate-800"
                >
                    <div>
                        <p class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ event.title }}</p>
                        <p class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ event.subtitle }}</p>
                    </div>
                    <Badge :color="event.color">{{ event.type }}</Badge>
                </Link>
            </div>
        </Card>
    </AppLayout>
</template>
