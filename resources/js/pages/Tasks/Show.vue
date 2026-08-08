<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { destroy, update } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, taskPriorityMeta, taskStatusMeta } from '@/lib/status';
import type { Task, TaskPriority, TaskStatus } from '@/types';

const props = defineProps<{
    task: Task;
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const editing = ref(false);
const statusOptions: TaskStatus[] = ['todo', 'in_progress', 'done'];
const priorityOptions: TaskPriority[] = ['low', 'med', 'high'];

const form = useForm({
    title: props.task.title,
    description: props.task.description ?? '',
    status: props.task.status,
    priority: props.task.priority,
    due_date: props.task.due_date ?? '',
    due_time: props.task.due_time ?? '',
});

function save() {
    form.put(update.url(props.task.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = false;
            toast.success('Task updated.');
        },
    });
}

async function deleteTask() {
    const confirmed = await confirmAction({
        title: 'Delete task?',
        message: `"${props.task.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(props.task.id), {
        onSuccess: () => toast.success('Task deleted.'),
    });
}
</script>

<template>
    <AppLayout>
        <Link href="/tasks" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-cyan-600 dark:text-slate-400 dark:hover:text-cyan-400">
            ← Back to tasks
        </Link>

        <Card>
            <template v-if="editing">
                <form class="flex flex-col gap-3" @submit.prevent="save">
                    <input
                        v-model="form.title"
                        type="text"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-lg font-medium text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <InputError :message="form.errors.title" />
                    <textarea
                        v-model="form.description"
                        rows="3"
                        placeholder="Description…"
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <select v-model="form.status" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option v-for="status in statusOptions" :key="status" :value="status">{{ taskStatusMeta[status].label }}</option>
                        </select>
                        <select v-model="form.priority" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            <option v-for="priority in priorityOptions" :key="priority" :value="priority">{{ taskPriorityMeta[priority].label }}</option>
                        </select>
                        <input
                            v-model="form.due_date"
                            type="date"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <input
                            v-model="form.due_time"
                            type="time"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    </div>
                    <div class="flex justify-end gap-2">
                        <Button type="button" variant="ghost" @click="editing = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">Save</Button>
                    </div>
                </form>
            </template>
            <template v-else>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ task.title }}</h1>
                        <p class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500">
                            Due {{ formatDate(task.due_date) }}<span v-if="task.due_time"> at {{ task.due_time }}</span>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Badge :color="taskPriorityMeta[task.priority].color">{{ taskPriorityMeta[task.priority].label }}</Badge>
                        <Badge :color="taskStatusMeta[task.status].color">{{ taskStatusMeta[task.status].label }}</Badge>
                    </div>
                </div>
                <p v-if="task.description" class="mt-4 text-sm whitespace-pre-line text-slate-600 dark:text-slate-400">
                    {{ task.description }}
                </p>
                <p v-else class="mt-4 text-sm text-slate-400 italic dark:text-slate-500">No description.</p>

                <div class="mt-4 flex flex-wrap gap-4 border-t border-slate-100 pt-4 text-sm dark:border-slate-800">
                    <Link v-if="task.idea" :href="`/ideas/${task.idea.id}`" class="text-cyan-600 hover:underline dark:text-cyan-400">
                        Idea: {{ task.idea.title }}
                    </Link>
                    <Link v-if="task.milestone" :href="`/milestones/${task.milestone.id}`" class="text-cyan-600 hover:underline dark:text-cyan-400">
                        Milestone: {{ task.milestone.title }}
                    </Link>
                </div>

                <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <Button variant="ghost" @click="editing = true">Edit</Button>
                    <Button variant="ghost" @click="deleteTask">Delete</Button>
                </div>
            </template>
        </Card>
    </AppLayout>
</template>
