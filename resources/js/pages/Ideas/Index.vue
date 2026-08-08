<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { destroy, index, store, update } from '@/actions/App/Http/Controllers/IdeaController';
import { store as storeTask } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, ideaStatusMeta } from '@/lib/status';
import type { Idea, IdeaStatus } from '@/types';

const props = defineProps<{
    ideas: Idea[];
    statuses: IdeaStatus[];
    filters: { status: string | null };
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const quickAddExpanded = ref(false);
const quickAddForm = useForm({
    title: '',
    description: '',
});

function submitQuickAdd() {
    quickAddForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            quickAddForm.reset();
            quickAddExpanded.value = false;
            toast.success('Idea added.');
        },
    });
}

const editingId = ref<number | null>(null);
const editForm = useForm({
    title: '',
    description: '',
    status: 'raw' as IdeaStatus,
});

function startEdit(idea: Idea) {
    editingId.value = idea.id;
    editForm.title = idea.title;
    editForm.description = idea.description ?? '';
    editForm.status = idea.status;
}

function cancelEdit() {
    editingId.value = null;
    editForm.clearErrors();
}

function saveEdit(idea: Idea) {
    editForm.put(update.url(idea.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            toast.success('Idea updated.');
        },
    });
}

async function deleteIdea(idea: Idea) {
    const confirmed = await confirmAction({
        title: 'Delete idea?',
        message: `"${idea.title}" and its links to tasks will be removed. This cannot be undone.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(idea.id), {
        preserveScroll: true,
        onSuccess: () => toast.success('Idea deleted.'),
    });
}

function convertToTask(idea: Idea) {
    router.post(
        storeTask.url(),
        { title: idea.title, idea_id: idea.id },
        {
            preserveScroll: true,
            onSuccess: () => toast.success('Idea converted to a task.'),
        },
    );
}
</script>

<template>
    <AppLayout title="Ideas">
        <Card class="mb-6">
            <form @submit.prevent="submitQuickAdd">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input
                        v-model="quickAddForm.title"
                        type="text"
                        placeholder="Capture a new idea…"
                        class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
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
                        <Button type="submit" :disabled="quickAddForm.processing || !quickAddForm.title">
                            Add idea
                        </Button>
                    </div>
                </div>
                <InputError :message="quickAddForm.errors.title" />

                <Transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="opacity-0 -translate-y-1"
                    enter-to-class="opacity-100 translate-y-0"
                >
                    <div v-if="quickAddExpanded" class="mt-3">
                        <textarea
                            v-model="quickAddForm.description"
                            rows="2"
                            placeholder="Optional description…"
                            class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    </div>
                </Transition>
            </form>
        </Card>

        <div class="mb-6 flex flex-wrap gap-2">
            <Link
                :href="index.url()"
                :class="[
                    'rounded-full border px-3 py-1 font-mono text-xs transition',
                    !props.filters.status
                        ? 'border-cyan-500 bg-cyan-500/10 text-cyan-600 dark:text-cyan-300'
                        : 'border-slate-300 text-slate-600 hover:border-slate-400 dark:border-slate-700 dark:text-slate-400',
                ]"
            >
                all
            </Link>
            <Link
                v-for="status in props.statuses"
                :key="status"
                :href="index.url({ query: { status } })"
                :class="[
                    'rounded-full border px-3 py-1 font-mono text-xs capitalize transition',
                    props.filters.status === status
                        ? 'border-cyan-500 bg-cyan-500/10 text-cyan-600 dark:text-cyan-300'
                        : 'border-slate-300 text-slate-600 hover:border-slate-400 dark:border-slate-700 dark:text-slate-400',
                ]"
            >
                {{ ideaStatusMeta[status].label }}
            </Link>
        </div>

        <EmptyState
            v-if="props.ideas.length === 0"
            title="No ideas yet"
            description="Capture your first idea using the field above."
        />

        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="idea in props.ideas" :key="idea.id" hover>
                <template v-if="editingId === idea.id">
                    <form class="flex flex-col gap-2" @submit.prevent="saveEdit(idea)">
                        <input
                            v-model="editForm.title"
                            type="text"
                            class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <InputError :message="editForm.errors.title" />
                        <textarea
                            v-model="editForm.description"
                            rows="2"
                            class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <select
                            v-model="editForm.status"
                            class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option v-for="status in props.statuses" :key="status" :value="status">
                                {{ ideaStatusMeta[status].label }}
                            </option>
                        </select>
                        <div class="mt-1 flex justify-end gap-2">
                            <Button type="button" variant="ghost" size="sm" @click="cancelEdit">Cancel</Button>
                            <Button type="submit" size="sm" :disabled="editForm.processing">Save</Button>
                        </div>
                    </form>
                </template>
                <template v-else>
                    <div class="flex items-start justify-between gap-2">
                        <Link :href="`/ideas/${idea.id}`" class="font-medium text-slate-900 hover:text-cyan-600 dark:text-slate-100 dark:hover:text-cyan-400">
                            {{ idea.title }}
                        </Link>
                        <Badge :color="ideaStatusMeta[idea.status].color">{{ ideaStatusMeta[idea.status].label }}</Badge>
                    </div>
                    <p v-if="idea.description" class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">
                        {{ idea.description }}
                    </p>
                    <div class="mt-3 flex items-center justify-between">
                        <span class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ formatDate(idea.created_at) }}</span>
                        <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ idea.tasks_count ?? 0 }} task{{ (idea.tasks_count ?? 0) === 1 ? '' : 's' }}</span>
                    </div>
                    <div class="mt-3 flex justify-end gap-1 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <Button variant="ghost" size="sm" @click="convertToTask(idea)">Convert to task</Button>
                        <Button variant="ghost" size="sm" @click="startEdit(idea)">Edit</Button>
                        <Button variant="ghost" size="sm" @click="deleteIdea(idea)">Delete</Button>
                    </div>
                </template>
            </Card>
        </div>
    </AppLayout>
</template>
