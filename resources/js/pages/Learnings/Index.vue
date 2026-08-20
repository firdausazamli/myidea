<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { destroy, store, update } from '@/actions/App/Http/Controllers/LearningController';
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

const editingId = ref<number | null>(null);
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

interface LearningGroup {
    dateKey: string;
    learnings: Learning[];
}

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
        onSuccess: () => toast.success('Learning deleted.'),
    });
}

// --- details modal ---------------------------------------------------

const modalMounted = ref(false);
onMounted(() => {
    modalMounted.value = true;
});

const selectedLearningId = ref<number | null>(null);
const selectedLearning = computed<Learning | null>(
    () => props.learnings.find((learning) => learning.id === selectedLearningId.value) ?? null,
);

function openDetails(learning: Learning) {
    selectedLearningId.value = learning.id;
}

function closeDetails() {
    selectedLearningId.value = null;
    cancelEdit();
}
</script>

<template>
    <AppLayout title="Learnings">
        <Card class="mb-6">
            <form @submit.prevent="submitQuickAdd">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input
                        v-model="quickAddForm.title"
                        type="text"
                        placeholder="What did you learn?"
                        class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        @focus="quickAddExpanded = true"
                    />
                    <div class="flex gap-2">
                        <Button v-if="!quickAddExpanded" type="button" variant="secondary" @click="quickAddExpanded = true">
                            Add details
                        </Button>
                        <Button type="submit" :disabled="quickAddForm.processing || !quickAddForm.title">Add learning</Button>
                    </div>
                </div>
                <InputError :message="quickAddForm.errors.title" />

                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 -translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="quickAddExpanded" class="mt-3 flex flex-col gap-3">
                        <textarea
                            v-model="quickAddForm.note"
                            rows="2"
                            placeholder="What did you take away from it?"
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                v-model="quickAddForm.source"
                                type="text"
                                placeholder="Source — book, article, course…"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="quickAddForm.learned_on"
                                type="date"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                        </div>
                    </div>
                </Transition>
            </form>
        </Card>

        <EmptyState
            v-if="groups.length === 0"
            title="No learnings yet"
            description="Capture your first learning using the field above."
        />

        <div v-else class="relative pl-28">
            <!-- trunk -->
            <div
                class="pointer-events-none absolute top-0 bottom-0 left-14 w-1.5 -translate-x-1/2 rounded-full bg-gradient-to-b from-amber-600 via-amber-700 to-amber-900 dark:from-amber-500 dark:via-amber-700 dark:to-amber-950"
            />

            <div class="flex flex-col gap-10">
                <div v-for="group in groups" :key="group.dateKey" class="relative">
                    <!-- branch, drawn from the trunk into the card -->
                    <svg class="pointer-events-none absolute top-1 -left-14 h-12 w-14" viewBox="0 0 56 48" fill="none">
                        <path d="M2,24 C22,24 26,8 54,6" class="stroke-emerald-600 dark:stroke-emerald-500" stroke-width="3" stroke-linecap="round" />
                        <ellipse cx="46" cy="4" rx="6" ry="3" transform="rotate(-25 46 4)" class="fill-emerald-500/80 dark:fill-emerald-400/70" />
                        <ellipse cx="34" cy="10" rx="5" ry="2.5" transform="rotate(20 34 10)" class="fill-emerald-600/70 dark:fill-emerald-500/60" />
                    </svg>

                    <!-- date badge, threaded on the trunk -->
                    <span
                        class="absolute top-3 -left-14 z-10 -translate-x-1/2 rounded-full border-2 border-amber-600 bg-white px-2.5 py-1 font-mono text-[11px] font-semibold whitespace-nowrap text-amber-700 shadow-sm dark:border-amber-400 dark:bg-slate-950 dark:text-amber-400"
                    >
                        {{ formatDate(group.dateKey) }}
                    </span>

                    <Card class="min-w-0">
                        <div class="flex flex-col divide-y divide-slate-100 dark:divide-slate-800">
                            <button
                                v-for="learning in group.learnings"
                                :key="learning.id"
                                type="button"
                                class="flex items-center gap-2 py-2.5 text-left first:pt-0 last:pb-0 hover:text-cyan-600 dark:hover:text-cyan-400"
                                @click="openDetails(learning)"
                            >
                                <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500 dark:bg-emerald-400" />
                                <p class="min-w-0 flex-1 truncate font-medium text-slate-900 dark:text-slate-100">{{ learning.title }}</p>
                            </button>
                        </div>
                    </Card>
                </div>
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
                    v-if="selectedLearning"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                    @click.self="closeDetails"
                >
                    <div
                        class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                        role="dialog"
                        aria-modal="true"
                    >
                        <template v-if="editingId === selectedLearning.id">
                            <form class="flex flex-col gap-2" @submit.prevent="saveEdit(selectedLearning)">
                                <input
                                    v-model="editForm.title"
                                    type="text"
                                    class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                                <InputError :message="editForm.errors.title" />
                                <textarea
                                    v-model="editForm.note"
                                    rows="3"
                                    class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                                <input
                                    v-model="editForm.source"
                                    type="text"
                                    placeholder="Source — book, article, course…"
                                    class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                                <input
                                    v-model="editForm.learned_on"
                                    type="date"
                                    class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                                <div class="mt-1 flex justify-end gap-2">
                                    <Button type="button" variant="ghost" size="sm" @click="cancelEdit">Cancel</Button>
                                    <Button type="submit" size="sm" :disabled="editForm.processing">Save</Button>
                                </div>
                            </form>
                        </template>
                        <template v-else>
                            <p class="font-mono text-xs font-semibold text-amber-700 dark:text-amber-400">
                                {{ formatDate(selectedLearning.learned_on ?? selectedLearning.created_at) }}
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">
                                {{ selectedLearning.title }}
                            </h2>
                            <p v-if="selectedLearning.source" class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500">
                                {{ selectedLearning.source }}
                            </p>
                            <p v-if="selectedLearning.note" class="mt-3 text-sm whitespace-pre-line text-slate-600 dark:text-slate-400">
                                {{ selectedLearning.note }}
                            </p>
                            <p v-else class="mt-3 text-sm text-slate-400 italic dark:text-slate-500">No note added.</p>

                            <div class="mt-5 flex justify-between gap-2">
                                <Button variant="ghost" size="sm" @click="deleteLearning(selectedLearning)">Delete</Button>
                                <div class="flex gap-2">
                                    <Button variant="secondary" size="sm" @click="closeDetails">Close</Button>
                                    <Button size="sm" @click="startEdit(selectedLearning)">Edit</Button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
