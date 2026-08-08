<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { destroy, update } from '@/actions/App/Http/Controllers/IdeaController';
import { store as storeTask } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, ideaStatusMeta, taskStatusMeta } from '@/lib/status';
import type { Idea, IdeaStatus } from '@/types';

const props = defineProps<{
    idea: Idea;
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const statusOptions: IdeaStatus[] = ['raw', 'considering', 'approved', 'archived'];

const editing = ref(false);
const editForm = useForm({
    title: props.idea.title,
    description: props.idea.description ?? '',
    status: props.idea.status,
});

function saveEdit() {
    editForm.put(update.url(props.idea.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = false;
            toast.success('Idea updated.');
        },
    });
}

async function deleteIdea() {
    const confirmed = await confirmAction({
        title: 'Delete idea?',
        message: `"${props.idea.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(props.idea.id), {
        onSuccess: () => toast.success('Idea deleted.'),
    });
}

const addingTask = ref(false);
const taskForm = useForm({
    title: '',
    idea_id: props.idea.id,
});

function submitTask() {
    taskForm.post(storeTask.url(), {
        preserveScroll: true,
        onSuccess: () => {
            taskForm.reset('title');
            addingTask.value = false;
            toast.success('Task created and linked to this idea.');
        },
    });
}

function convertToTask() {
    router.post(
        storeTask.url(),
        { title: props.idea.title, idea_id: props.idea.id },
        {
            preserveScroll: true,
            onSuccess: () => toast.success('Idea converted to a task.'),
        },
    );
}
</script>

<template>
    <AppLayout>
        <Link href="/ideas" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-cyan-600 dark:text-slate-400 dark:hover:text-cyan-400">
            ← Back to ideas
        </Link>

        <Card class="mb-6">
            <template v-if="editing">
                <form class="flex flex-col gap-3" @submit.prevent="saveEdit">
                    <input
                        v-model="editForm.title"
                        type="text"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-lg font-medium text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <InputError :message="editForm.errors.title" />
                    <textarea
                        v-model="editForm.description"
                        rows="3"
                        placeholder="Description…"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <select
                        v-model="editForm.status"
                        class="w-fit rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option v-for="status in statusOptions" :key="status" :value="status">
                            {{ ideaStatusMeta[status].label }}
                        </option>
                    </select>
                    <div class="flex justify-end gap-2">
                        <Button type="button" variant="ghost" @click="editing = false">Cancel</Button>
                        <Button type="submit" :disabled="editForm.processing">Save</Button>
                    </div>
                </form>
            </template>
            <template v-else>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ idea.title }}</h1>
                        <p class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500">
                            Created {{ formatDate(idea.created_at) }}
                        </p>
                    </div>
                    <Badge :color="ideaStatusMeta[idea.status].color">{{ ideaStatusMeta[idea.status].label }}</Badge>
                </div>
                <p v-if="idea.description" class="mt-4 text-sm whitespace-pre-line text-slate-600 dark:text-slate-400">
                    {{ idea.description }}
                </p>
                <p v-else class="mt-4 text-sm text-slate-400 italic dark:text-slate-500">No description.</p>

                <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <Button variant="ghost" @click="convertToTask">Convert to task</Button>
                    <Button variant="ghost" @click="editing = true">Edit</Button>
                    <Button variant="ghost" @click="deleteIdea">Delete</Button>
                </div>
            </template>
        </Card>

        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                Linked tasks <span class="font-mono text-sm text-slate-400 dark:text-slate-500">({{ idea.tasks?.length ?? 0 }})</span>
            </h2>
            <Button size="sm" @click="addingTask = !addingTask">{{ addingTask ? 'Cancel' : '+ Add task' }}</Button>
        </div>

        <Card v-if="addingTask" class="mb-4">
            <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="submitTask">
                <input
                    v-model="taskForm.title"
                    type="text"
                    placeholder="Task title…"
                    class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <Button type="submit" :disabled="taskForm.processing || !taskForm.title">Create task</Button>
            </form>
            <InputError :message="taskForm.errors.title" />
        </Card>

        <EmptyState
            v-if="!idea.tasks || idea.tasks.length === 0"
            title="No tasks linked yet"
            description="Convert this idea into action by adding a task above."
        />

        <div v-else class="flex flex-col gap-2">
            <Card v-for="task in idea.tasks" :key="task.id" hover>
                <Link :href="`/tasks/${task.id}`" class="flex items-center justify-between gap-3">
                    <span class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ task.title }}</span>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ formatDate(task.due_date) }}</span>
                        <Badge :color="taskStatusMeta[task.status].color">{{ taskStatusMeta[task.status].label }}</Badge>
                    </div>
                </Link>
            </Card>
        </div>
    </AppLayout>
</template>
