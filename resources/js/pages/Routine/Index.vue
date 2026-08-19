<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import { toggle as toggleRoutineCompletion } from '@/actions/App/Http/Controllers/RoutineCompletionController';
import { store as storeRoutine, update as updateRoutine, destroy as destroyRoutine } from '@/actions/App/Http/Controllers/RoutineController';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Routine } from '@/types';

const props = defineProps<{
    routines: Routine[];
    weekDates: string[];
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

// --- 30-minute grid -------------------------------------------------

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

function timeToMinutes(value: string): number {
    const [h, m] = value.split(':').map(Number);

    return h * 60 + m;
}

function slotSpanForRange(start: string, end: string | null): number {
    if (!end) {
        return 1;
    }

    const diff = timeToMinutes(end) - timeToMinutes(start);

    return diff > 0 ? Math.max(1, Math.ceil(diff / 30)) : 1;
}

const anytimeRoutines = computed(() => props.routines.filter((routine) => !routine.time));

interface SlotOccupant {
    routine: Routine;
    isStart: boolean;
}

const timedRoutinesBySlot = computed(() => {
    const map = new Map<string, SlotOccupant[]>();

    for (const routine of props.routines) {
        if (!routine.time) {
            continue;
        }

        const startIndex = daySlots.indexOf(slotKeyFor(routine.time));

        if (startIndex === -1) {
            continue;
        }

        const span = slotSpanForRange(routine.time, routine.end_time);

        for (let i = 0; i < span && startIndex + i < daySlots.length; i++) {
            const slot = daySlots[startIndex + i];
            const list = map.get(slot) ?? [];
            list.push({ routine, isStart: i === 0 });
            map.set(slot, list);
        }
    }

    return map;
});

function routinesForSlot(slot: string): SlotOccupant[] {
    return timedRoutinesBySlot.value.get(slot) ?? [];
}

const showOnlyScheduled = ref(true);

const visibleDaySlots = computed(() =>
    showOnlyScheduled.value ? daySlots.filter((slot) => routinesForSlot(slot).some((occupant) => occupant.isStart)) : daySlots,
);

const gridContainer = ref<HTMLElement | null>(null);

watch(
    () => props.routines,
    async () => {
        await nextTick();

        if (!gridContainer.value) {
            return;
        }

        let targetIndex = daySlots.findIndex((slot) => routinesForSlot(slot).length > 0);

        if (targetIndex === -1) {
            const now = new Date();
            targetIndex = now.getHours() * 2 + (now.getMinutes() >= 30 ? 1 : 0);
        }

        gridContainer.value.scrollTop = Math.max(0, targetIndex * ROW_HEIGHT - ROW_HEIGHT * 2);
    },
    { immediate: true },
);

// --- weekly goal ----------------------------------------------------

const todayDateKey = new Date().toLocaleDateString('en-CA');

const weeklyRoutines = computed(() => props.routines.filter((routine) => routine.track_weekly));

function weekdayLabel(dateStr: string): string {
    const [y, m, d] = dateStr.split('-').map(Number);

    return new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'short', day: 'numeric' });
}

function formatMonthDay(dateStr: string): string {
    const [y, m, d] = dateStr.split('-').map(Number);

    return new Date(y, m - 1, d).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

function shiftDate(dateStr: string, days: number): string {
    const [y, m, d] = dateStr.split('-').map(Number);
    const date = new Date(y, m - 1, d);
    date.setDate(date.getDate() + days);

    return date.toLocaleDateString('en-CA');
}

const showHistory = ref(false);
const weekOffset = ref(0);

const displayedWeekDates = computed(() => props.weekDates.map((date) => shiftDate(date, weekOffset.value * 7)));

const weekRangeLabel = computed(() => {
    if (weekOffset.value === 0) {
        return 'This week';
    }

    const dates = displayedWeekDates.value;

    return `${formatMonthDay(dates[0])} – ${formatMonthDay(dates[6])}`;
});

function toggleHistory() {
    showHistory.value = !showHistory.value;

    if (!showHistory.value) {
        weekOffset.value = 0;
    }
}

function goToPreviousWeek() {
    weekOffset.value -= 1;
}

function goToNextWeek() {
    weekOffset.value = Math.min(0, weekOffset.value + 1);
}

function goToCurrentWeek() {
    weekOffset.value = 0;
}

function isCompleted(routine: Routine, date: string): boolean {
    return (routine.completions ?? []).some((completion) => completion.date.slice(0, 10) === date);
}

function toggleCompletion(routine: Routine, date: string) {
    router.post(
        toggleRoutineCompletion.url(routine.id),
        { date },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}

// --- create / edit panel -------------------------------------------------

type PanelMode = 'create' | 'edit' | null;

const panelMode = ref<PanelMode>(null);
const editingRoutine = ref<Routine | null>(null);

const createForm = useForm({
    title: '',
    time: '',
    end_time: '',
    track_weekly: false,
    has_timer: false,
});

const editForm = useForm({
    title: '',
    time: '',
    end_time: '',
    track_weekly: false,
    has_timer: false,
});

function closePanel() {
    panelMode.value = null;
    editingRoutine.value = null;
    createForm.reset();
    createForm.clearErrors();
    editForm.clearErrors();
}

function openCreatePanel(prefillTime = '') {
    panelMode.value = 'create';
    editingRoutine.value = null;
    createForm.reset();
    createForm.time = prefillTime;
}

function submitCreate() {
    createForm
        .transform((data) => {
            const end_time = data.time && data.end_time ? data.end_time : null;

            return {
                title: data.title,
                time: data.time || null,
                end_time,
                track_weekly: data.track_weekly,
                has_timer: data.track_weekly && end_time ? data.has_timer : false,
            };
        })
        .post(storeRoutine.url(), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Routine added.');
                closePanel();
            },
        });
}

function openEditPanel(routine: Routine) {
    panelMode.value = 'edit';
    editingRoutine.value = routine;
    editForm.clearErrors();
    editForm.title = routine.title;
    editForm.time = routine.time ?? '';
    editForm.end_time = routine.end_time ?? '';
    editForm.track_weekly = routine.track_weekly;
    editForm.has_timer = routine.has_timer;
}

function submitEdit() {
    if (!editingRoutine.value) {
        return;
    }

    const routine = editingRoutine.value;

    editForm
        .transform((data) => {
            const end_time = data.time && data.end_time ? data.end_time : null;

            return {
                title: data.title,
                time: data.time || null,
                end_time,
                track_weekly: data.track_weekly,
                has_timer: data.track_weekly && end_time ? data.has_timer : false,
            };
        })
        .put(updateRoutine.url(routine.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Routine updated.');
                closePanel();
            },
        });
}

async function deleteEditingRoutine() {
    if (!editingRoutine.value) {
        return;
    }

    const routine = editingRoutine.value;
    const confirmed = await confirmAction({
        title: 'Delete routine?',
        message: `"${routine.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroyRoutine.url(routine.id), {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Routine deleted.');
            closePanel();
        },
    });
}
</script>

<template>
    <AppLayout title="Routine">
        <Card class="overflow-hidden">
            <div class="-m-4">
                <div class="flex items-center justify-between border-b border-slate-100 p-4 dark:border-slate-800">
                    <div class="flex items-baseline gap-2">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Daily Routine</h2>
                        <span v-if="panelMode === 'create' && createForm.time" class="font-mono text-xs text-cyan-600 dark:text-cyan-400">
                            {{ slotLabel(createForm.time) }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button
                            :variant="showOnlyScheduled ? 'primary' : 'secondary'"
                            size="sm"
                            @click="showOnlyScheduled = !showOnlyScheduled"
                        >
                            {{ showOnlyScheduled ? 'Show all times' : 'Show only routines' }}
                        </Button>
                        <Button v-if="panelMode === null" size="sm" @click="openCreatePanel()">+ Add</Button>
                        <Button v-else variant="ghost" size="sm" @click="closePanel">Cancel</Button>
                    </div>
                </div>

                <div v-if="panelMode === 'create'" class="border-b border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/30">
                    <form class="flex flex-col gap-3" @submit.prevent="submitCreate">
                        <p class="font-mono text-xs text-slate-400 dark:text-slate-500">New routine</p>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                v-model="createForm.title"
                                type="text"
                                placeholder="Routine or activity…"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="createForm.time"
                                type="time"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="createForm.end_time"
                                type="time"
                                :disabled="!createForm.time"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                        </div>
                        <InputError :message="createForm.errors.title" />
                        <InputError :message="createForm.errors.end_time" />
                        <InputError :message="createForm.errors.has_timer" />
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <input
                                    v-model="createForm.track_weekly"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 dark:border-slate-700"
                                />
                                Track as weekly goal
                            </label>
                            <label
                                v-if="createForm.track_weekly && createForm.end_time"
                                class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400"
                            >
                                <input
                                    v-model="createForm.has_timer"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 dark:border-slate-700"
                                />
                                Timer
                            </label>
                        </div>
                        <div class="flex justify-end gap-2">
                            <Button type="submit" size="sm" :disabled="createForm.processing || !createForm.title">Add</Button>
                        </div>
                    </form>
                </div>

                <div v-else-if="panelMode === 'edit' && editingRoutine" class="border-b border-slate-100 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-800/30">
                    <form class="flex flex-col gap-3" @submit.prevent="submitEdit">
                        <p class="font-mono text-xs text-slate-400 dark:text-slate-500">Editing routine</p>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                v-model="editForm.title"
                                type="text"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="editForm.time"
                                type="time"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="editForm.end_time"
                                type="time"
                                :disabled="!editForm.time"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                        </div>
                        <InputError :message="editForm.errors.title" />
                        <InputError :message="editForm.errors.end_time" />
                        <InputError :message="editForm.errors.has_timer" />
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <input
                                    v-model="editForm.track_weekly"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 dark:border-slate-700"
                                />
                                Track as weekly goal
                            </label>
                            <label
                                v-if="editForm.track_weekly && editForm.end_time"
                                class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400"
                            >
                                <input
                                    v-model="editForm.has_timer"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-cyan-600 focus:ring-cyan-500 dark:border-slate-700"
                                />
                                Timer
                            </label>
                        </div>
                        <div class="flex justify-between gap-2">
                            <Button type="button" variant="ghost" size="sm" @click="deleteEditingRoutine">Delete</Button>
                            <Button type="submit" size="sm" :disabled="editForm.processing">Save</Button>
                        </div>
                    </form>
                </div>

                <div v-if="anytimeRoutines.length > 0" class="border-b border-slate-100 p-4 dark:border-slate-800">
                    <p class="mb-2 font-mono text-xs text-slate-400 dark:text-slate-500">Anytime / no time set</p>
                    <div class="flex flex-col gap-2">
                        <button
                            v-for="routine in anytimeRoutines"
                            :key="`anytime-${routine.id}`"
                            type="button"
                            class="flex items-center justify-between rounded-md border border-slate-100 px-3 py-2 text-left hover:border-cyan-400/50 dark:border-slate-800"
                            @click="openEditPanel(routine)"
                        >
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ routine.title }}</p>
                        </button>
                    </div>
                </div>

                <p v-if="routines.length === 0" class="border-b border-slate-100 p-4 text-sm text-slate-400 italic dark:border-slate-800 dark:text-slate-500">
                    No routines yet.
                </p>
                <p
                    v-else-if="showOnlyScheduled && visibleDaySlots.length === 0"
                    class="border-b border-slate-100 p-4 text-sm text-slate-400 italic dark:border-slate-800 dark:text-slate-500"
                >
                    No routines have a time set.
                </p>

                <div ref="gridContainer" class="scrollbar-thin max-h-[28rem] overflow-y-auto">
                    <div
                        v-for="slot in visibleDaySlots"
                        :key="slot"
                        class="group flex min-h-10 items-stretch border-b border-slate-50 last:border-b-0 dark:border-slate-800/60"
                    >
                        <div class="w-20 shrink-0 border-r border-slate-50 px-3 py-2 font-mono text-[11px] text-slate-400 dark:border-slate-800/60 dark:text-slate-500">
                            {{ slotLabel(slot) }}
                        </div>
                        <div class="flex flex-1 flex-wrap items-center gap-1.5 px-3 py-1.5">
                            <button
                                v-for="occupant in routinesForSlot(slot)"
                                :key="`${occupant.routine.id}-${occupant.isStart ? 'start' : 'cont'}`"
                                type="button"
                                :title="occupant.routine.title"
                                :class="[
                                    'truncate rounded px-2 py-1 text-xs transition hover:brightness-110',
                                    occupant.isStart
                                        ? 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300'
                                        : 'bg-cyan-500/10 text-cyan-700/70 dark:text-cyan-300/60',
                                ]"
                                @click="openEditPanel(occupant.routine)"
                            >
                                {{ occupant.routine.title }}
                                <span v-if="occupant.isStart && occupant.routine.end_time" class="ml-1 font-mono text-[10px] opacity-70">
                                    → {{ slotLabel(occupant.routine.end_time) }}
                                </span>
                            </button>
                            <button
                                type="button"
                                :class="[
                                    'text-left font-mono text-[11px] text-slate-300 opacity-0 transition group-hover:opacity-100 dark:text-slate-700',
                                    routinesForSlot(slot).length === 0 ? 'w-full' : '',
                                ]"
                                @click="openCreatePanel(slot)"
                            >
                                {{ routinesForSlot(slot).length === 0 ? '+ add' : '+ add another' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Card>

        <Card class="mt-6 overflow-hidden">
            <div class="-m-4">
                <div class="flex items-center justify-between border-b border-slate-100 p-4 dark:border-slate-800">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Weekly Goal</h2>
                    <Button :variant="showHistory ? 'primary' : 'secondary'" size="sm" @click="toggleHistory">
                        {{ showHistory ? 'Hide history' : 'View history' }}
                    </Button>
                </div>

                <div
                    v-if="showHistory"
                    class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 px-4 py-2 dark:border-slate-800 dark:bg-slate-800/30"
                >
                    <div class="flex items-center gap-2">
                        <Button variant="secondary" size="sm" @click="goToPreviousWeek">← Prev</Button>
                        <Button variant="secondary" size="sm" @click="goToCurrentWeek">This week</Button>
                        <Button variant="secondary" size="sm" :disabled="weekOffset >= 0" @click="goToNextWeek">Next →</Button>
                    </div>
                    <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ weekRangeLabel }}</span>
                </div>

                <p v-if="weeklyRoutines.length === 0" class="p-4 text-sm text-slate-400 italic dark:text-slate-500">
                    No weekly goals yet. Edit a routine and check "Track as weekly goal" to add it here.
                </p>

                <div v-else class="scrollbar-thin overflow-x-auto p-4">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr>
                                <th class="p-2 text-left font-mono text-xs font-normal text-slate-400 dark:text-slate-500">Routine</th>
                                <th
                                    v-for="date in displayedWeekDates"
                                    :key="date"
                                    :class="[
                                        'p-2 text-center font-mono text-xs font-normal',
                                        date === todayDateKey ? 'text-cyan-600 dark:text-cyan-400' : 'text-slate-400 dark:text-slate-500',
                                    ]"
                                >
                                    {{ weekdayLabel(date) }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="routine in weeklyRoutines" :key="routine.id" class="border-t border-slate-100 dark:border-slate-800">
                                <td class="p-2 text-slate-800 dark:text-slate-200">{{ routine.title }}</td>
                                <td v-for="date in displayedWeekDates" :key="date" class="p-2 text-center">
                                    <button
                                        type="button"
                                        :aria-label="`Toggle ${routine.title} for ${date}`"
                                        :class="[
                                            'inline-flex h-5 w-5 items-center justify-center rounded border text-xs transition',
                                            isCompleted(routine, date)
                                                ? 'border-cyan-500 bg-cyan-500 text-white'
                                                : 'border-slate-300 bg-white hover:border-cyan-400 dark:border-slate-600 dark:bg-slate-800',
                                        ]"
                                        @click="toggleCompletion(routine, date)"
                                    >
                                        <span v-if="isCompleted(routine, date)">✓</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </Card>
    </AppLayout>
</template>
