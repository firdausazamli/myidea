<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { destroy, index, store, update } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, taskPriorityMeta, taskStatusMeta } from '@/lib/status';
import type { Idea, Milestone, Task, TaskPriority, TaskStatus } from '@/types';

const props = defineProps<{
    tasks: Task[];
    statuses: TaskStatus[];
    priorities: TaskPriority[];
    ideas: Pick<Idea, 'id' | 'title'>[];
    milestones: Pick<Milestone, 'id' | 'title'>[];
    filters: { status?: string; priority?: string; idea_id?: string; milestone_id?: string };
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const quickAddForm = useForm({ title: '' });

function submitQuickAdd() {
    quickAddForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            quickAddForm.reset();
            toast.success('Task added.');
        },
    });
}

const filterState = ref({
    status: props.filters.status ?? '',
    priority: props.filters.priority ?? '',
    idea_id: props.filters.idea_id ?? '',
    milestone_id: props.filters.milestone_id ?? '',
});

watch(
    filterState,
    (value) => {
        router.get(
            index.url(),
            Object.fromEntries(Object.entries(value).filter(([, v]) => v !== '')),
            { preserveState: true, replace: true },
        );
    },
    { deep: true },
);

const editingId = ref<number | null>(null);
const editForm = useForm({
    title: '',
    status: 'todo' as TaskStatus,
    priority: 'med' as TaskPriority,
    due_date: '',
    due_time: '',
});

function startEdit(task: Task) {
    editingId.value = task.id;
    editForm.title = task.title;
    editForm.status = task.status;
    editForm.priority = task.priority;
    editForm.due_date = task.due_date ?? '';
    editForm.due_time = task.due_time ?? '';
}

function saveEdit(task: Task) {
    editForm.put(update.url(task.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            toast.success('Task updated.');
        },
    });
}

async function deleteTask(task: Task) {
    const confirmed = await confirmAction({
        title: 'Delete task?',
        message: `"${task.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(task.id), {
        onSuccess: () => toast.success('Task deleted.'),
    });
}
</script>

<template>
    <AppLayout title="Tasks">
        <Card class="mb-6">
            <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="submitQuickAdd">
                <input
                    v-model="quickAddForm.title"
                    type="text"
                    placeholder="Add a standalone task…"
                    class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <Button type="submit" :disabled="quickAddForm.processing || !quickAddForm.title">Add task</Button>
            </form>
            <InputError :message="quickAddForm.errors.title" />
        </Card>

        <div class="mb-6 flex flex-wrap gap-2">
            <select
                v-model="filterState.status"
                class="rounded-md border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                <option value="">All statuses</option>
                <option v-for="status in props.statuses" :key="status" :value="status">{{ taskStatusMeta[status].label }}</option>
            </select>
            <select
                v-model="filterState.priority"
                class="rounded-md border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                <option value="">All priorities</option>
                <option v-for="priority in props.priorities" :key="priority" :value="priority">{{ taskPriorityMeta[priority].label }}</option>
            </select>
            <select
                v-model="filterState.idea_id"
                class="rounded-md border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                <option value="">All ideas</option>
                <option v-for="idea in props.ideas" :key="idea.id" :value="idea.id">{{ idea.title }}</option>
            </select>
            <select
                v-model="filterState.milestone_id"
                class="rounded-md border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                <option value="">All milestones</option>
                <option v-for="milestone in props.milestones" :key="milestone.id" :value="milestone.id">{{ milestone.title }}</option>
            </select>
        </div>

        <EmptyState
            v-if="props.tasks.length === 0"
            title="No tasks found"
            description="Add a task above or adjust your filters."
        />

        <div v-else class="flex flex-col gap-2">
            <Card v-for="task in props.tasks" :key="task.id" hover>
                <template v-if="editingId === task.id">
                    <form class="flex flex-col gap-2 sm:flex-row sm:items-center" @submit.prevent="saveEdit(task)">
                        <input
                            v-model="editForm.title"
                            type="text"
                            class="flex-1 rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <select v-model="editForm.status" class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option v-for="status in props.statuses" :key="status" :value="status">{{ taskStatusMeta[status].label }}</option>
                        </select>
                        <select v-model="editForm.priority" class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option v-for="priority in props.priorities" :key="priority" :value="priority">{{ taskPriorityMeta[priority].label }}</option>
                        </select>
                        <input
                            v-model="editForm.due_date"
                            type="date"
                            class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <input
                            v-model="editForm.due_time"
                            type="time"
                            class="rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <div class="flex justify-end gap-2">
                            <Button type="button" variant="ghost" size="sm" @click="editingId = null">Cancel</Button>
                            <Button type="submit" size="sm" :disabled="editForm.processing">Save</Button>
                        </div>
                    </form>
                    <InputError :message="editForm.errors.title" />
                </template>
                <template v-else>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <Link :href="`/tasks/${task.id}`" class="min-w-0 flex-1">
                            <p class="truncate font-medium text-slate-800 dark:text-slate-200">{{ task.title }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 font-mono text-xs text-slate-400 dark:text-slate-500">
                                <span>{{ formatDate(task.due_date) }}<template v-if="task.due_time"> {{ task.due_time }}</template></span>
                                <span v-if="task.idea">· {{ task.idea.title }}</span>
                                <span v-if="task.milestone">· {{ task.milestone.title }}</span>
                            </div>
                        </Link>
                        <div class="flex items-center gap-2">
                            <Badge :color="taskPriorityMeta[task.priority].color">{{ taskPriorityMeta[task.priority].label }}</Badge>
                            <Badge :color="taskStatusMeta[task.status].color">{{ taskStatusMeta[task.status].label }}</Badge>
                            <Button variant="ghost" size="sm" @click="startEdit(task)">Edit</Button>
                            <Button variant="ghost" size="sm" @click="deleteTask(task)">Delete</Button>
                        </div>
                    </div>
                </template>
            </Card>
        </div>
    </AppLayout>
</template>
