<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/LearningController';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/status';
import type { Learning } from '@/types';

const props = defineProps<{
    learnings: Learning[];
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const todayDateKey = new Date().toLocaleDateString('en-CA');

const fieldClass =
    'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 transition focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500';

// --- capture -----------------------------------------------------------

const quickAddExpanded = ref(false);
const quickAddForm = useForm({
    title: '',
    note: '',
    source: '',
    learned_on: todayDateKey,
});

function submitQuickAdd() {
    quickAddForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            quickAddForm.reset();
            quickAddExpanded.value = false;
            toast.success('Learning added.');
        },
    });
}

// --- tree --------------------------------------------------------------

interface LearningGroup {
    dateKey: string;
    learnings: Learning[];
}

/** A ring on the trunk: one calendar day you learned something. */
interface TrunkRow {
    kind: 'trunk';
    id: string;
    day: string;
    month: string;
    year: string;
    showYear: boolean;
    isToday: boolean;
}

/** A branch off the trunk: one learning, carrying its title and reference. */
interface BranchRow {
    kind: 'branch';
    id: string;
    learning: Learning;
    side: 'left' | 'right';
    shape: string;
    delay: string;
}

type TreeRow = TrunkRow | BranchRow;

/**
 * Three tapered limbs that all leave the trunk and meet the branch tip at the
 * same heights, but elbow at different distances out. Each one starts lifting
 * immediately so it reads as a limb growing off the trunk rather than a stub
 * pinned to it. Cycling them keeps a long trunk from looking machine-stamped.
 */
const branchShapes = [
    'M0,44 C12,40 32,19 72,16.5 L72,19.5 C32,22 14,46 0,50 Z',
    'M0,44 C16,41 44,19 72,16.5 L72,19.5 C44,22 18,46 0,50 Z',
    'M0,44 C8,38 22,19 72,16.5 L72,19.5 C22,22 10,45 0,50 Z',
];

interface RootShape {
    d: string;
    width: number;
    opacity: number;
}

/** The root flare closing a centred trunk, in a 120x40 box with the trunk at x=60. */
const rootShapes: RootShape[] = [
    {
        d: 'M60,0 C60,13 47,17 35,23 C27,27 21,31 15,37',
        width: 3.5,
        opacity: 1,
    },
    {
        d: 'M60,0 C60,13 73,17 85,23 C93,27 99,31 105,37',
        width: 3.5,
        opacity: 1,
    },
    { d: 'M60,0 C60,16 57,26 53,38', width: 2.5, opacity: 0.8 },
    { d: 'M60,0 C60,16 64,27 69,38', width: 2.5, opacity: 0.8 },
    { d: 'M60,4 C58,14 48,20 38,33', width: 1.5, opacity: 0.55 },
    { d: 'M60,4 C62,14 72,20 82,33', width: 1.5, opacity: 0.55 },
];

/**
 * On narrow screens the trunk runs down the left edge, so the flare splays
 * right only — a mirrored half would fall off the page. Drawn in a 48x40 box
 * with the trunk at x=3.
 */
const mobileRootShapes: RootShape[] = [
    { d: 'M3,0 C3,13 15,17 27,23 C34,27 39,31 45,37', width: 3.5, opacity: 1 },
    { d: 'M3,0 C3,16 7,27 12,38', width: 2.5, opacity: 0.85 },
    { d: 'M3,4 C5,14 15,20 25,33', width: 1.5, opacity: 0.55 },
];

const groups = computed<LearningGroup[]>(() => {
    const map = new Map<string, Learning[]>();

    for (const learning of props.learnings) {
        const key = (learning.learned_on ?? learning.created_at).slice(0, 10);
        const bucket = map.get(key);

        if (bucket) {
            bucket.push(learning);
        } else {
            map.set(key, [learning]);
        }
    }

    return Array.from(map.entries())
        .map(([dateKey, learnings]) => ({ dateKey, learnings }))
        .sort((a, b) => (a.dateKey < b.dateKey ? 1 : -1));
});

/**
 * Flattens the day groups into the rows the tree renders: a trunk ring per
 * day, then one branch per learning. Branches alternate across the whole
 * list rather than restarting each day, so a run of single-learning days
 * still balances either side of the trunk.
 */
const rows = computed<TreeRow[]>(() => {
    const out: TreeRow[] = [];
    let branchIndex = 0;
    let previousYear = String(new Date().getFullYear());

    for (const group of groups.value) {
        const [year, month, day] = group.dateKey.split('-');
        const marker = new Date(Number(year), Number(month) - 1, Number(day));

        out.push({
            kind: 'trunk',
            id: `day-${group.dateKey}`,
            day,
            month: marker.toLocaleDateString('en-US', { month: 'short' }),
            year,
            showYear: year !== previousYear,
            isToday: group.dateKey === todayDateKey,
        });

        previousYear = year;

        for (const learning of group.learnings) {
            out.push({
                kind: 'branch',
                id: `learning-${learning.id}`,
                learning,
                side: branchIndex % 2 === 0 ? 'right' : 'left',
                shape: branchShapes[branchIndex % branchShapes.length],
                delay: `${Math.min(branchIndex * 45, 540)}ms`,
            });

            branchIndex += 1;
        }
    }

    return out;
});

const rootedOn = computed(() => groups.value.at(-1)?.dateKey ?? null);

const unfurled = ref(new Set<number>());

function toggleLeaf(learning: Learning) {
    if (unfurled.value.has(learning.id)) {
        unfurled.value.delete(learning.id);
    } else {
        unfurled.value.add(learning.id);
    }
}

/** Renders a reference as a link only when it is one. */
function referenceHref(source: string): string | null {
    return /^https?:\/\//i.test(source.trim()) ? source.trim() : null;
}

/**
 * A link shows its host, not the full address — a long URL wraps to three
 * lines and buries the title above it. The whole address stays on the href.
 */
function referenceLabel(source: string): string {
    const href = referenceHref(source);

    if (!href) {
        return source;
    }

    try {
        return new URL(href).hostname.replace(/^www\./, '');
    } catch {
        return source;
    }
}

// --- edit --------------------------------------------------------------

const modalMounted = ref(false);
onMounted(() => {
    modalMounted.value = true;
});

const editingId = ref<number | null>(null);
const editingLearning = computed<Learning | null>(
    () =>
        props.learnings.find((learning) => learning.id === editingId.value) ??
        null,
);

const editForm = useForm({
    title: '',
    note: '',
    source: '',
    learned_on: '',
});

function startEdit(learning: Learning) {
    editingId.value = learning.id;
    editForm.title = learning.title;
    editForm.note = learning.note ?? '';
    editForm.source = learning.source ?? '';
    editForm.learned_on = learning.learned_on?.slice(0, 10) ?? todayDateKey;
    editForm.clearErrors();
}

function cancelEdit() {
    editingId.value = null;
    editForm.clearErrors();
}

function saveEdit(learning: Learning) {
    editForm.put(update.url(learning.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            toast.success('Learning updated.');
        },
    });
}

async function deleteLearning(learning: Learning) {
    const confirmed = await confirmAction({
        title: 'Delete learning?',
        message: `"${learning.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(learning.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            toast.success('Learning deleted.');
        },
    });
}
</script>

<template>
    <AppLayout title="Learnings">
        <Card class="mb-10">
            <form @submit.prevent="submitQuickAdd">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input
                        v-model="quickAddForm.title"
                        type="text"
                        placeholder="What did you learn?"
                        :class="[fieldClass, 'flex-1']"
                        @focus="quickAddExpanded = true"
                    />
                    <div class="flex gap-2">
                        <Button
                            v-if="!quickAddExpanded"
                            type="button"
                            variant="secondary"
                            @click="quickAddExpanded = true"
                        >
                            Add details
                        </Button>
                        <Button
                            type="submit"
                            :disabled="
                                quickAddForm.processing || !quickAddForm.title
                            "
                            >Add learning</Button
                        >
                    </div>
                </div>
                <InputError :message="quickAddForm.errors.title" />

                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 -translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div
                        v-if="quickAddExpanded"
                        class="mt-3 flex flex-col gap-3"
                    >
                        <textarea
                            v-model="quickAddForm.note"
                            rows="2"
                            placeholder="What did you take away from it?"
                            :class="fieldClass"
                        />
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                v-model="quickAddForm.source"
                                type="text"
                                placeholder="Reference — book, article, link…"
                                :class="[fieldClass, 'flex-1']"
                            />
                            <input
                                v-model="quickAddForm.learned_on"
                                type="date"
                                :class="[fieldClass, 'sm:w-auto']"
                            />
                        </div>
                    </div>
                </Transition>
            </form>
        </Card>

        <EmptyState
            v-if="rows.length === 0"
            title="Nothing planted yet"
            description="Add your first learning above. Every day becomes a ring on the trunk, every learning a branch."
        >
            <template #icon>◆</template>
        </EmptyState>

        <div v-else>
            <div class="relative">
                <!--
                    The trunk. The taper carries how long the record runs; the
                    bright core carries where the new growth is. Keeping the two
                    on separate layers stops the fade from erasing the shape.
                -->
                <div
                    class="pointer-events-none absolute inset-y-0 left-6 z-0 w-5 -translate-x-1/2 lg:left-1/2"
                    aria-hidden="true"
                >
                    <div
                        class="trunk-taper h-full w-full bg-gradient-to-b from-cyan-400/60 via-cyan-500/55 to-cyan-600/50 dark:from-cyan-300/45 dark:via-cyan-400/40 dark:to-cyan-500/35"
                    />
                    <div
                        class="absolute inset-y-0 left-1/2 w-px -translate-x-1/2 bg-gradient-to-b from-cyan-300 from-0% via-cyan-400/50 via-45% to-transparent to-80% shadow-[0_0_9px_rgba(34,211,238,0.8)]"
                    />
                    <span
                        class="absolute -top-1 left-1/2 h-1.5 w-1.5 -translate-x-1/2 rounded-full bg-cyan-300 shadow-[0_0_10px_2px_rgba(34,211,238,0.9)]"
                    />
                </div>

                <ul class="relative z-10">
                    <template v-for="row in rows" :key="row.id">
                        <!-- Trunk ring: the date -->
                        <li
                            v-if="row.kind === 'trunk'"
                            class="relative h-[4.5rem]"
                        >
                            <!--
                                A ring on the trunk. Month and day live inside it
                                so nothing has to sit in the trunk's path.
                            -->
                            <span
                                :class="[
                                    'absolute top-1 left-6 z-20 flex h-12 w-12 -translate-x-1/2 flex-col items-center justify-center rounded-full border font-mono leading-none transition lg:left-1/2',
                                    row.isToday
                                        ? 'border-cyan-400 bg-cyan-500 text-white shadow-[0_0_20px_-2px_rgba(34,211,238,0.9)] dark:text-slate-950'
                                        : 'border-cyan-500/40 bg-slate-50 text-cyan-600 shadow-[0_0_18px_-6px_rgba(34,211,238,0.7)] dark:bg-slate-950 dark:text-cyan-300',
                                ]"
                            >
                                <span
                                    :class="[
                                        'text-[8px] tracking-[0.16em] uppercase',
                                        row.isToday
                                            ? 'text-white/75 dark:text-slate-950/70'
                                            : 'text-cyan-600/60 dark:text-cyan-300/60',
                                    ]"
                                >
                                    {{ row.month }}
                                </span>
                                <span
                                    class="mt-0.5 text-[15px] font-semibold tabular-nums"
                                >
                                    {{ row.day }}
                                </span>
                            </span>

                            <!--
                                Year only when it changes, and offset clear of the
                                trunk. "Today" earns the same slot on the newest ring.
                            -->
                            <span
                                v-if="row.isToday || row.showYear"
                                class="absolute top-[1.6rem] left-[3.75rem] font-mono text-[10px] tracking-[0.18em] uppercase lg:left-[calc(50%+2.25rem)]"
                                :class="
                                    row.isToday
                                        ? 'text-cyan-600 dark:text-cyan-400'
                                        : 'text-slate-400 tabular-nums dark:text-slate-500'
                                "
                            >
                                {{ row.isToday ? 'Today' : row.year }}
                            </span>
                        </li>

                        <!-- Branch: the learning, carrying its leaf of content -->
                        <li
                            v-else
                            class="branch-in relative pb-3.5 lg:grid lg:grid-cols-2 lg:gap-x-28"
                            :style="{ '--branch-delay': row.delay }"
                        >
                            <svg
                                :class="[
                                    'pointer-events-none absolute top-0 left-6 z-0 h-[3.25rem] w-14 lg:w-14',
                                    row.side === 'left'
                                        ? 'lg:right-1/2 lg:left-auto lg:-scale-x-100'
                                        : 'lg:left-1/2',
                                ]"
                                viewBox="0 0 72 52"
                                preserveAspectRatio="none"
                                aria-hidden="true"
                            >
                                <path
                                    :d="row.shape"
                                    class="fill-cyan-500/70 dark:fill-cyan-400/45"
                                />
                            </svg>

                            <!-- Content stays close to the trunk so the canopy reads as one mass -->
                            <div
                                :class="[
                                    'group relative min-w-0 pl-20 lg:max-w-sm lg:pl-0',
                                    row.side === 'left'
                                        ? 'lg:col-start-1 lg:ml-auto lg:text-right'
                                        : 'lg:col-start-2',
                                ]"
                            >
                                <div
                                    class="relative -mx-2 rounded-lg px-2 py-1.5 transition hover:bg-cyan-500/[0.06] dark:hover:bg-cyan-400/[0.07]"
                                >
                                    <div
                                        :class="[
                                            'flex gap-2.5',
                                            row.side === 'left' &&
                                                'lg:flex-row-reverse',
                                        ]"
                                    >
                                        <!-- Branch tip -->
                                        <span
                                            class="mt-[9px] h-2 w-2 shrink-0 rotate-45 border border-cyan-500/70 bg-cyan-500/25 transition group-hover:bg-cyan-400 group-hover:shadow-[0_0_10px_rgba(34,211,238,0.85)] dark:border-cyan-400/70"
                                            aria-hidden="true"
                                        />

                                        <div class="min-w-0 flex-1">
                                            <button
                                                type="button"
                                                :class="[
                                                    'w-full rounded text-[15px] leading-6 font-semibold break-words text-slate-900 transition group-hover:text-cyan-600 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-100 dark:group-hover:text-cyan-300',
                                                    row.side === 'left'
                                                        ? 'text-left lg:text-right'
                                                        : 'text-left',
                                                ]"
                                                :aria-expanded="
                                                    unfurled.has(
                                                        row.learning.id,
                                                    )
                                                "
                                                @click="
                                                    toggleLeaf(row.learning)
                                                "
                                            >
                                                {{ row.learning.title }}
                                            </button>

                                            <p
                                                v-if="row.learning.source"
                                                class="mt-0.5 font-mono text-[11px] break-words text-slate-400 dark:text-slate-500"
                                            >
                                                <a
                                                    v-if="
                                                        referenceHref(
                                                            row.learning.source,
                                                        )
                                                    "
                                                    :href="
                                                        referenceHref(
                                                            row.learning.source,
                                                        )!
                                                    "
                                                    :title="row.learning.source"
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    class="rounded underline decoration-dotted underline-offset-2 transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none"
                                                >
                                                    {{
                                                        referenceLabel(
                                                            row.learning.source,
                                                        )
                                                    }}
                                                </a>
                                                <span v-else>{{
                                                    row.learning.source
                                                }}</span>
                                            </p>

                                            <!-- Leaf: the content -->
                                            <button
                                                v-if="row.learning.note"
                                                type="button"
                                                :class="[
                                                    'mt-1.5 flex w-full gap-2 rounded text-left focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none',
                                                    row.side === 'left' &&
                                                        'lg:flex-row-reverse lg:text-right',
                                                ]"
                                                :aria-expanded="
                                                    unfurled.has(
                                                        row.learning.id,
                                                    )
                                                "
                                                @click="
                                                    toggleLeaf(row.learning)
                                                "
                                            >
                                                <svg
                                                    viewBox="0 0 16 16"
                                                    :class="[
                                                        'mt-[2px] h-4 w-4 shrink-0 transition duration-300',
                                                        unfurled.has(
                                                            row.learning.id,
                                                        )
                                                            ? 'scale-110 rotate-0'
                                                            : '-rotate-12',
                                                        row.side === 'left' &&
                                                            'lg:-scale-x-100',
                                                    ]"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        d="M2.6,13.4 C2.6,7 7,2.6 13.4,2.6 C13.4,9 9,13.4 2.6,13.4 Z"
                                                        :class="
                                                            unfurled.has(
                                                                row.learning.id,
                                                            )
                                                                ? 'fill-emerald-500/40 stroke-emerald-500 dark:fill-emerald-400/35 dark:stroke-emerald-400'
                                                                : 'fill-emerald-500/15 stroke-emerald-500/70 dark:fill-emerald-400/15 dark:stroke-emerald-400/70'
                                                        "
                                                        stroke-width="1"
                                                    />
                                                    <path
                                                        d="M3.4,12.6 L10.4,5.6"
                                                        class="stroke-emerald-600/60 dark:stroke-emerald-300/50"
                                                        stroke-width="0.9"
                                                        stroke-linecap="round"
                                                    />
                                                </svg>
                                                <span
                                                    :class="[
                                                        'min-w-0 flex-1 text-[13px] leading-5 text-slate-500 dark:text-slate-400',
                                                        unfurled.has(
                                                            row.learning.id,
                                                        )
                                                            ? 'whitespace-pre-line'
                                                            : 'line-clamp-2',
                                                    ]"
                                                >
                                                    {{ row.learning.note }}
                                                </span>
                                            </button>

                                            <button
                                                v-else
                                                type="button"
                                                :class="[
                                                    'mt-1.5 flex w-full gap-2 rounded text-left text-[12px] leading-5 text-slate-400/80 transition hover:text-emerald-600 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-600 dark:hover:text-emerald-400',
                                                    row.side === 'left' &&
                                                        'lg:flex-row-reverse lg:text-right',
                                                ]"
                                                @click="startEdit(row.learning)"
                                            >
                                                <svg
                                                    viewBox="0 0 16 16"
                                                    :class="[
                                                        'mt-[2px] h-4 w-4 shrink-0 -rotate-12',
                                                        row.side === 'left' &&
                                                            'lg:-scale-x-100',
                                                    ]"
                                                    aria-hidden="true"
                                                >
                                                    <path
                                                        d="M2.6,13.4 C2.6,7 7,2.6 13.4,2.6 C13.4,9 9,13.4 2.6,13.4 Z"
                                                        class="fill-none stroke-current opacity-60"
                                                        stroke-width="1"
                                                        stroke-dasharray="2 2"
                                                    />
                                                </svg>
                                                <span
                                                    >Add what you took
                                                    away</span
                                                >
                                            </button>

                                            <Transition
                                                enter-active-class="transition duration-200 ease-out"
                                                enter-from-class="opacity-0 -translate-y-1"
                                                enter-to-class="opacity-100 translate-y-0"
                                                leave-active-class="transition duration-100 ease-in"
                                                leave-from-class="opacity-100"
                                                leave-to-class="opacity-0"
                                            >
                                                <div
                                                    v-if="
                                                        unfurled.has(
                                                            row.learning.id,
                                                        )
                                                    "
                                                    :class="[
                                                        'mt-2 flex gap-4 font-mono text-[11px]',
                                                        row.side === 'left' &&
                                                            'lg:justify-end',
                                                    ]"
                                                >
                                                    <button
                                                        type="button"
                                                        class="rounded text-slate-400 transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-500"
                                                        @click="
                                                            startEdit(
                                                                row.learning,
                                                            )
                                                        "
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded text-slate-400 transition hover:text-rose-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-500"
                                                        @click="
                                                            deleteLearning(
                                                                row.learning,
                                                            )
                                                        "
                                                    >
                                                        Delete
                                                    </button>
                                                </div>
                                            </Transition>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            <!-- Roots: where the record starts -->
            <div class="relative flex flex-col items-start lg:items-center">
                <!-- Narrow: the trunk hugs the left edge, so the flare splays right only -->
                <svg
                    class="ml-[21px] h-10 w-12 lg:hidden"
                    viewBox="0 0 48 40"
                    fill="none"
                    aria-hidden="true"
                >
                    <g
                        class="stroke-cyan-500/55 dark:stroke-cyan-400/40"
                        stroke-linecap="round"
                    >
                        <path
                            v-for="root in mobileRootShapes"
                            :key="root.d"
                            :d="root.d"
                            :stroke-width="root.width"
                            :opacity="root.opacity"
                        />
                    </g>
                </svg>

                <svg
                    class="hidden h-10 w-[120px] lg:block"
                    viewBox="0 0 120 40"
                    fill="none"
                    aria-hidden="true"
                >
                    <g
                        class="stroke-cyan-500/55 dark:stroke-cyan-400/40"
                        stroke-linecap="round"
                    >
                        <path
                            v-for="root in rootShapes"
                            :key="root.d"
                            :d="root.d"
                            :stroke-width="root.width"
                            :opacity="root.opacity"
                        />
                    </g>
                </svg>

                <p
                    class="mt-3 pl-20 font-mono text-[10px] tracking-[0.22em] text-slate-400 uppercase lg:pl-0 dark:text-slate-500"
                >
                    Rooted
                </p>
                <p
                    class="mt-1 pl-20 font-mono text-xs text-slate-400 tabular-nums lg:pl-0 dark:text-slate-500"
                >
                    {{ learnings.length }}
                    {{ learnings.length === 1 ? 'learning' : 'learnings' }} ·
                    {{ groups.length }}
                    {{ groups.length === 1 ? 'day' : 'days' }} · since
                    {{ formatDate(rootedOn) }}
                </p>
            </div>
        </div>

        <Teleport v-if="modalMounted" to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="editingLearning"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                    @click.self="cancelEdit"
                >
                    <div
                        class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Edit learning"
                    >
                        <p
                            class="font-mono text-[10px] tracking-[0.22em] text-cyan-600 uppercase dark:text-cyan-400"
                        >
                            Edit learning
                        </p>

                        <form
                            class="mt-4 flex flex-col gap-3"
                            @submit.prevent="saveEdit(editingLearning)"
                        >
                            <label class="flex flex-col gap-1.5">
                                <span
                                    class="font-mono text-[10px] tracking-[0.18em] text-slate-400 uppercase dark:text-slate-500"
                                    >Learning</span
                                >
                                <input
                                    v-model="editForm.title"
                                    type="text"
                                    :class="fieldClass"
                                />
                            </label>
                            <InputError :message="editForm.errors.title" />

                            <label class="flex flex-col gap-1.5">
                                <span
                                    class="font-mono text-[10px] tracking-[0.18em] text-slate-400 uppercase dark:text-slate-500"
                                    >Takeaway</span
                                >
                                <textarea
                                    v-model="editForm.note"
                                    rows="4"
                                    placeholder="What did you take away from it?"
                                    :class="fieldClass"
                                />
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span
                                    class="font-mono text-[10px] tracking-[0.18em] text-slate-400 uppercase dark:text-slate-500"
                                    >Reference</span
                                >
                                <input
                                    v-model="editForm.source"
                                    type="text"
                                    placeholder="Book, article, link…"
                                    :class="fieldClass"
                                />
                            </label>

                            <label class="flex flex-col gap-1.5">
                                <span
                                    class="font-mono text-[10px] tracking-[0.18em] text-slate-400 uppercase dark:text-slate-500"
                                    >Learned on</span
                                >
                                <input
                                    v-model="editForm.learned_on"
                                    type="date"
                                    :class="fieldClass"
                                />
                            </label>

                            <div
                                class="mt-2 flex items-center justify-between gap-2"
                            >
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="deleteLearning(editingLearning)"
                                    >Delete</Button
                                >
                                <div class="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        @click="cancelEdit"
                                        >Cancel</Button
                                    >
                                    <Button
                                        type="submit"
                                        size="sm"
                                        :disabled="editForm.processing"
                                        >Save changes</Button
                                    >
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>

<style scoped>
/* The trunk thickens toward the base: 6px of new growth at the tip, 20px of old wood at the root. */
.trunk-taper {
    clip-path: polygon(35% 0, 65% 0, 100% 100%, 0 100%);
}

.branch-in {
    animation: branch-in 0.5s cubic-bezier(0.22, 1, 0.36, 1) backwards;
    animation-delay: var(--branch-delay, 0ms);
}

@keyframes branch-in {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .branch-in {
        animation: none;
    }
}
</style>
