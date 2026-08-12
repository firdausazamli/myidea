<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { store as storeMilestone, update as updateMilestone, destroy as destroyMilestone } from '@/actions/App/Http/Controllers/MilestoneController';
import { store as storeTask, update as updateTask, destroy as destroyTask } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { dateKey, milestoneStatusMeta, taskPriorityMeta, taskStatusMeta } from '@/lib/status';
import type { Milestone, MilestoneStatus, Task, TaskPriority, TaskStatus } from '@/types';

const props = defineProps<{
    tasks: Task[];
    milestones: Milestone[];
    taskStatuses: TaskStatus[];
    taskPriorities: TaskPriority[];
    milestoneStatuses: MilestoneStatus[];
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

interface CalendarEvent {
    id: number;
    type: 'task' | 'milestone';
    title: string;
    href: string;
    dateKey: string;
    time: string | null;
    status: TaskStatus | MilestoneStatus;
    priority: TaskPriority | null;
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
        time: task.due_time,
        status: task.status,
        priority: task.priority,
        color: taskPriorityMeta[task.priority].color,
        subtitle: `Task · ${taskPriorityMeta[task.priority].label} priority`,
    })),
    ...props.milestones.map((milestone) => ({
        id: milestone.id,
        type: 'milestone' as const,
        title: milestone.title,
        href: `/milestones/${milestone.id}`,
        dateKey: dateKey(milestone.target_date as string),
        time: milestone.target_time,
        status: milestone.status,
        priority: null,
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

const viewMode = ref<'month' | 'week'>('week');
const anchor = ref(new Date(today.getFullYear(), today.getMonth(), today.getDate()));
const selectedKey = ref<string | null>(todayKey);

const monthLabel = computed(() =>
    anchor.value.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }),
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

const calendarScrollRef = ref<InstanceType<typeof Card> | null>(null);

function scrollToToday() {
    nextTick(() => {
        const container = calendarScrollRef.value?.$el as HTMLElement | undefined;
        const todayCell = container?.querySelector<HTMLElement>(`[data-day-key="${todayKey}"]`);

        todayCell?.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    });
}

function goToday() {
    anchor.value = new Date(today.getFullYear(), today.getMonth(), today.getDate());
    selectedKey.value = todayKey;
    scrollToToday();
}

onMounted(scrollToToday);

watch(viewMode, scrollToToday);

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
    closePanel();
}

const selectedLabel = computed(() => {
    if (!selectedKey.value) {
return '';
}

    const [y, m, d] = selectedKey.value.split('-').map(Number);

    return new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });
});

// --- 30-minute day view -------------------------------------------------

const ROW_HEIGHT = 40;

const daySlots = Array.from({ length: 48 }, (_, i) => {
    const hour = Math.floor(i / 2);
    const minute = i % 2 === 0 ? '00' : '30';

    return `${String(hour).padStart(2, '0')}:${minute}`;
});

function slotLabel(slot: string): string {
    const [h, m] = slot.split(':').map(Number);
    const period = h < 12 ? 'AM' : 'PM';
    const hour12 = h % 12 === 0 ? 12 : h % 12;

    return `${hour12}:${String(m).padStart(2, '0')} ${period}`;
}

function slotKeyFor(time: string): string {
    const [h, m] = time.split(':').map(Number);

    return `${String(h).padStart(2, '0')}:${m < 30 ? '00' : '30'}`;
}

const selectedDayEvents = computed(() => (selectedKey.value ? eventsFor(selectedKey.value) : []));
const allDayEvents = computed(() => selectedDayEvents.value.filter((event) => !event.time));

const timedEventsBySlot = computed(() => {
    const map = new Map<string, CalendarEvent[]>();

    for (const event of selectedDayEvents.value) {
        if (!event.time) {
continue;
}

        const slot = slotKeyFor(event.time);
        const list = map.get(slot) ?? [];
        list.push(event);
        map.set(slot, list);
    }

    return map;
});

function eventsForSlot(slot: string): CalendarEvent[] {
    return timedEventsBySlot.value.get(slot) ?? [];
}

const gridContainer = ref<HTMLElement | null>(null);

watch(selectedKey, async (key) => {
    if (!key) {
return;
}

    await nextTick();

    if (!gridContainer.value) {
return;
}

    let targetIndex = daySlots.findIndex((slot) => eventsForSlot(slot).length > 0);

    if (targetIndex === -1) {
        if (key === todayKey) {
            const now = new Date();
            targetIndex = now.getHours() * 2 + (now.getMinutes() >= 30 ? 1 : 0);
        } else {
            targetIndex = 16; // 8:00 AM
        }
    }

    gridContainer.value.scrollTop = Math.max(0, targetIndex * ROW_HEIGHT - ROW_HEIGHT * 2);
});

// --- create / edit panel -------------------------------------------------

type PanelMode = 'create' | 'edit' | null;

const panelMode = ref<PanelMode>(null);
const createType = ref<'task' | 'milestone' | null>(null);
const editingEvent = ref<CalendarEvent | null>(null);

const createForm = useForm({
    title: '',
    time: '',
});

const editForm = useForm({
    title: '',
    date: '',
    time: '',
    status: 'todo' as TaskStatus | MilestoneStatus,
    priority: 'med' as TaskPriority,
});

function closePanel() {
    panelMode.value = null;
    createType.value = null;
    editingEvent.value = null;
    createForm.reset();
    createForm.clearErrors();
    editForm.clearErrors();
}

function openCreatePanel(prefillTime = '') {
    if (!selectedKey.value) {
        selectedKey.value = todayKey;
    }

    panelMode.value = 'create';
    editingEvent.value = null;
    createType.value = null;
    createForm.reset();
    createForm.time = prefillTime;
}

function pickCreateType(type: 'task' | 'milestone') {
    createType.value = type;
}

function submitCreate() {
    if (!selectedKey.value || !createType.value) {
return;
}

    const payload: Record<string, unknown> = { title: createForm.title };

    if (createType.value === 'task') {
        payload.due_date = selectedKey.value;
        payload.due_time = createForm.time || null;
    } else {
        payload.target_date = selectedKey.value;
        payload.target_time = createForm.time || null;
    }

    const action = createType.value === 'task' ? storeTask.url() : storeMilestone.url();

    createForm.transform(() => payload).post(action, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(createType.value === 'task' ? 'Task scheduled.' : 'Milestone scheduled.');
            closePanel();
        },
    });
}

function openEditPanel(event: CalendarEvent) {
    panelMode.value = 'edit';
    createType.value = null;
    editingEvent.value = event;
    editForm.clearErrors();
    editForm.title = event.title;
    editForm.date = event.dateKey;
    editForm.time = event.time ?? '';
    editForm.status = event.status;
    editForm.priority = event.priority ?? 'med';
}

function submitEdit() {
    if (!editingEvent.value) {
return;
}

    const event = editingEvent.value;
    const payload: Record<string, unknown> = {
        title: editForm.title,
        status: editForm.status,
    };

    if (event.type === 'task') {
        payload.due_date = editForm.date;
        payload.due_time = editForm.time || null;
        payload.priority = editForm.priority;
    } else {
        payload.target_date = editForm.date;
        payload.target_time = editForm.time || null;
    }

    const action = event.type === 'task' ? updateTask.url(event.id) : updateMilestone.url(event.id);

    editForm.transform(() => payload).put(action, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(event.type === 'task' ? 'Task updated.' : 'Milestone updated.');
            closePanel();
        },
    });
}

async function deleteEditingEvent() {
    if (!editingEvent.value) {
return;
}

    const event = editingEvent.value;
    const confirmed = await confirmAction({
        title: `Delete ${event.type}?`,
        message: `"${event.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
return;
}

    const action = event.type === 'task' ? destroyTask.url(event.id) : destroyMilestone.url(event.id);

    router.delete(action, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(event.type === 'task' ? 'Task deleted.' : 'Milestone deleted.');
            closePanel();
        },
    });
}

const eventStatusOptions = computed(() => {
    if (!editingEvent.value) {
return [];
}

    return editingEvent.value.type === 'task' ? props.taskStatuses : props.milestoneStatuses;
});

function statusLabel(status: TaskStatus | MilestoneStatus): string {
    return editingEvent.value?.type === 'task'
        ? taskStatusMeta[status as TaskStatus].label
        : milestoneStatusMeta[status as MilestoneStatus].label;
}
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

        <Card ref="calendarScrollRef" class="scrollbar-thin mb-6 overflow-x-auto">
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
                        :data-day-key="day.key"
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
                                {{ event.time ? `${event.time} · ` : '' }}{{ event.title }}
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
                        :data-day-key="day.key"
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
                                {{ event.time ? `${event.time} · ` : '' }}{{ event.title }}
                            </span>
                        </div>
                    </button>
                </div>
            </div>
        </Card>

        <Card v-if="selectedKey" class="overflow-hidden">
            <div class="-m-4">
                <div class="flex items-center justify-between border-b border-slate-100 p-4 dark:border-slate-800">
                    <div class="flex items-baseline gap-2">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ selectedLabel }}</h2>
                        <span v-if="panelMode === 'create' && createForm.time" class="font-mono text-xs text-cyan-600 dark:text-cyan-400">
                            {{ slotLabel(createForm.time) }}
                        </span>
                    </div>
                    <Button v-if="panelMode === null" size="sm" @click="openCreatePanel()">+ Add</Button>
                    <Button v-else variant="ghost" size="sm" @click="closePanel">Cancel</Button>
                </div>

                <div v-if="panelMode === 'create'" class="border-b border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/30">
                    <div v-if="!createType" class="flex gap-2">
                        <Button variant="secondary" @click="pickCreateType('task')">+ Task</Button>
                        <Button variant="secondary" @click="pickCreateType('milestone')">+ Milestone</Button>
                    </div>
                    <form v-else class="flex flex-col gap-3" @submit.prevent="submitCreate">
                        <p class="font-mono text-xs text-slate-400 dark:text-slate-500">
                            New {{ createType }} on {{ selectedLabel }}
                        </p>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                v-model="createForm.title"
                                type="text"
                                :placeholder="createType === 'task' ? 'Task title…' : 'Milestone title…'"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="createForm.time"
                                type="time"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                        </div>
                        <InputError :message="createForm.errors.title" />
                        <div class="flex justify-end gap-2">
                            <Button type="button" variant="ghost" size="sm" @click="createType = null">Back</Button>
                            <Button type="submit" size="sm" :disabled="createForm.processing || !createForm.title">Create</Button>
                        </div>
                    </form>
                </div>

                <div v-else-if="panelMode === 'edit' && editingEvent" class="border-b border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/30">
                    <form class="flex flex-col gap-3" @submit.prevent="submitEdit">
                        <p class="font-mono text-xs text-slate-400 dark:text-slate-500">
                            Editing {{ editingEvent.type }}
                        </p>
                        <input
                            v-model="editForm.title"
                            type="text"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <InputError :message="editForm.errors.title" />
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <input
                                v-model="editForm.date"
                                type="date"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="editForm.time"
                                type="time"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <select
                                v-model="editForm.status"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option v-for="status in eventStatusOptions" :key="status" :value="status">
                                    {{ statusLabel(status) }}
                                </option>
                            </select>
                            <select
                                v-if="editingEvent.type === 'task'"
                                v-model="editForm.priority"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option v-for="priority in props.taskPriorities" :key="priority" :value="priority">
                                    {{ taskPriorityMeta[priority].label }}
                                </option>
                            </select>
                        </div>
                        <div class="flex justify-between gap-2">
                            <Button type="button" variant="ghost" size="sm" @click="deleteEditingEvent">Delete</Button>
                            <Button type="submit" size="sm" :disabled="editForm.processing">Save</Button>
                        </div>
                    </form>
                </div>

                <div v-if="allDayEvents.length > 0" class="border-b border-slate-100 p-4 dark:border-slate-800">
                    <p class="mb-2 font-mono text-xs text-slate-400 dark:text-slate-500">All day / no time set</p>
                    <div class="flex flex-col gap-2">
                        <button
                            v-for="event in allDayEvents"
                            :key="`allday-${event.type}-${event.id}`"
                            type="button"
                            class="flex items-center justify-between rounded-md border border-slate-100 px-3 py-2 text-left hover:border-cyan-400/50 dark:border-slate-800"
                            @click="openEditPanel(event)"
                        >
                            <div>
                                <p class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ event.title }}</p>
                                <p class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ event.subtitle }}</p>
                            </div>
                            <Badge :color="event.color">{{ event.type }}</Badge>
                        </button>
                    </div>
                </div>

                <p v-if="selectedDayEvents.length === 0" class="border-b border-slate-100 p-4 text-sm text-slate-400 italic dark:border-slate-800 dark:text-slate-500">
                    Nothing scheduled this day.
                </p>

                <div ref="gridContainer" class="scrollbar-thin max-h-[28rem] overflow-y-auto">
                    <div
                        v-for="slot in daySlots"
                        :key="slot"
                        class="group flex min-h-10 items-stretch border-b border-slate-50 last:border-b-0 dark:border-slate-800/60"
                    >
                        <div class="w-20 shrink-0 border-r border-slate-50 px-3 py-2 font-mono text-[11px] text-slate-400 dark:border-slate-800/60 dark:text-slate-500">
                            {{ slotLabel(slot) }}
                        </div>
                        <div class="flex flex-1 flex-wrap items-center gap-1.5 px-3 py-1.5">
                            <template v-if="eventsForSlot(slot).length > 0">
                                <button
                                    v-for="event in eventsForSlot(slot)"
                                    :key="`${event.type}-${event.id}`"
                                    type="button"
                                    :class="[
                                        'truncate rounded px-2 py-1 text-xs transition hover:brightness-110',
                                        event.type === 'milestone' ? 'bg-violet-500/15 text-violet-600 dark:text-violet-300' : '',
                                        event.type === 'task' && event.color === 'slate' && 'bg-slate-500/15 text-slate-600 dark:text-slate-300',
                                        event.type === 'task' && event.color === 'amber' && 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                        event.type === 'task' && event.color === 'rose' && 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                                    ]"
                                    @click="openEditPanel(event)"
                                >
                                    {{ event.title }}
                                </button>
                            </template>
                            <button
                                v-else
                                type="button"
                                class="w-full text-left font-mono text-[11px] text-slate-300 opacity-0 transition group-hover:opacity-100 dark:text-slate-700"
                                @click="openCreatePanel(slot)"
                            >
                                + add
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Card>
    </AppLayout>
</template>
