<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { destroy, update } from '@/actions/App/Http/Controllers/MilestoneController';
import { store as storeTask, update as updateTask } from '@/actions/App/Http/Controllers/TaskController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputError from '@/components/ui/InputError.vue';
import ProgressBar from '@/components/ui/ProgressBar.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, milestoneStatusMeta, taskStatusMeta } from '@/lib/status';
import type { Idea, Milestone, MilestoneStatus, Task } from '@/types';

const dotColorClasses: Record<string, string> = {
    slate: 'bg-slate-400',
    cyan: 'bg-cyan-500',
    emerald: 'bg-emerald-500',
    amber: 'bg-amber-500',
    rose: 'bg-rose-500',
    violet: 'bg-violet-500',
};

const props = defineProps<{
    milestone: Milestone;
    availableTasks: Task[];
    availableIdeas: Idea[];
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const statusOptions: MilestoneStatus[] = ['planned', 'active', 'completed'];

const editing = ref(false);
const editForm = useForm({
    title: props.milestone.title,
    description: props.milestone.description ?? '',
    target_date: props.milestone.target_date ?? '',
    target_time: props.milestone.target_time ?? '',
    status: props.milestone.status,
});

function saveEdit() {
    editForm.put(update.url(props.milestone.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = false;
            toast.success('Milestone updated.');
        },
    });
}

async function deleteMilestone() {
    const confirmed = await confirmAction({
        title: 'Delete milestone?',
        message: `"${props.milestone.title}" will be removed. Linked tasks will become unlinked, not deleted.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(props.milestone.id), {
        onSuccess: () => toast.success('Milestone deleted.'),
    });
}

type AddMode = 'existing' | 'idea' | 'new';
const addMode = ref<AddMode | null>(null);

const attachTaskId = ref<number | ''>('');
function attachExistingTask() {
    const task = props.availableTasks.find((t) => t.id === attachTaskId.value);

    if (!task) {
        return;
    }

    router.put(
        updateTask.url(task.id),
        {
            title: task.title,
            description: task.description,
            status: task.status,
            priority: task.priority,
            due_date: task.due_date,
            idea_id: task.idea_id,
            milestone_id: props.milestone.id,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                attachTaskId.value = '';
                addMode.value = null;
                toast.success('Task attached to milestone.');
            },
        },
    );
}

const ideaConversionId = ref<number | ''>('');
const selectedIdea = computed(() => props.availableIdeas.find((idea) => idea.id === ideaConversionId.value));
function convertIdeaToTask() {
    if (!selectedIdea.value) {
        return;
    }

    router.post(
        storeTask.url(),
        {
            title: selectedIdea.value.title,
            idea_id: selectedIdea.value.id,
            milestone_id: props.milestone.id,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                ideaConversionId.value = '';
                addMode.value = null;
                toast.success('Idea converted to a task and linked.');
            },
        },
    );
}

const newTaskForm = useForm({
    title: '',
    milestone_id: props.milestone.id,
});
function createNewTask() {
    newTaskForm.post(storeTask.url(), {
        preserveScroll: true,
        onSuccess: () => {
            newTaskForm.reset('title');
            addMode.value = null;
            toast.success('Task created and linked to this milestone.');
        },
    });
}

const timelineTasks = computed(() =>
    (props.milestone.tasks ?? [])
        .filter((task) => task.due_date)
        .slice()
        .sort((a, b) => (a.due_date as string).localeCompare(b.due_date as string)),
);

const unscheduledTasks = computed(() => (props.milestone.tasks ?? []).filter((task) => !task.due_date));
</script>

<template>
    <AppLayout>
        <Link href="/milestones" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-cyan-600 dark:text-slate-400 dark:hover:text-cyan-400">
            ← Back to milestones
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
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <input
                            v-model="editForm.target_date"
                            type="date"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <input
                            v-model="editForm.target_time"
                            type="time"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <select
                            v-model="editForm.status"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option v-for="status in statusOptions" :key="status" :value="status">
                                {{ milestoneStatusMeta[status].label }}
                            </option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2">
                        <Button type="button" variant="ghost" @click="editing = false">Cancel</Button>
                        <Button type="submit" :disabled="editForm.processing">Save</Button>
                    </div>
                </form>
            </template>
            <template v-else>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ milestone.title }}</h1>
                        <p class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500">
                            Target {{ formatDate(milestone.target_date) }}<span v-if="milestone.target_time"> at {{ milestone.target_time }}</span>
                        </p>
                    </div>
                    <Badge :color="milestoneStatusMeta[milestone.status].color">{{ milestoneStatusMeta[milestone.status].label }}</Badge>
                </div>
                <p v-if="milestone.description" class="mt-4 text-sm whitespace-pre-line text-slate-600 dark:text-slate-400">
                    {{ milestone.description }}
                </p>

                <div class="mt-4">
                    <div class="mb-1 flex items-center justify-between font-mono text-xs text-slate-500 dark:text-slate-400">
                        <span>{{ milestone.progress ?? 0 }}% complete</span>
                        <span>{{ milestone.tasks?.length ?? 0 }} task{{ (milestone.tasks?.length ?? 0) === 1 ? '' : 's' }}</span>
                    </div>
                    <ProgressBar :value="milestone.progress ?? 0" />
                </div>

                <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <Button variant="ghost" @click="editing = true">Edit</Button>
                    <Button variant="ghost" @click="deleteMilestone">Delete</Button>
                </div>
            </template>
        </Card>

        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Linked tasks</h2>
            <div class="flex flex-wrap gap-2">
                <Button size="sm" :variant="addMode === 'existing' ? 'primary' : 'secondary'" @click="addMode = addMode === 'existing' ? null : 'existing'">
                    Attach task
                </Button>
                <Button size="sm" :variant="addMode === 'idea' ? 'primary' : 'secondary'" @click="addMode = addMode === 'idea' ? null : 'idea'">
                    From idea
                </Button>
                <Button size="sm" :variant="addMode === 'new' ? 'primary' : 'secondary'" @click="addMode = addMode === 'new' ? null : 'new'">
                    + New task
                </Button>
            </div>
        </div>

        <Card v-if="addMode" class="mb-4">
            <template v-if="addMode === 'existing'">
                <p class="mb-2 text-sm text-slate-600 dark:text-slate-400">Attach an existing unlinked task to this milestone.</p>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <select
                        v-model="attachTaskId"
                        class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="" disabled>Select a task…</option>
                        <option v-for="task in props.availableTasks" :key="task.id" :value="task.id">{{ task.title }}</option>
                    </select>
                    <Button :disabled="!attachTaskId" @click="attachExistingTask">Attach</Button>
                </div>
                <p v-if="props.availableTasks.length === 0" class="mt-2 text-sm text-slate-400 italic dark:text-slate-500">
                    No unlinked tasks available.
                </p>
            </template>
            <template v-else-if="addMode === 'idea'">
                <p class="mb-2 text-sm text-slate-600 dark:text-slate-400">Convert an idea into a task linked to this milestone.</p>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <select
                        v-model="ideaConversionId"
                        class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="" disabled>Select an idea…</option>
                        <option v-for="idea in props.availableIdeas" :key="idea.id" :value="idea.id">{{ idea.title }}</option>
                    </select>
                    <Button :disabled="!ideaConversionId" @click="convertIdeaToTask">Convert &amp; link</Button>
                </div>
            </template>
            <template v-else>
                <p class="mb-2 text-sm text-slate-600 dark:text-slate-400">Create a brand new task linked to this milestone.</p>
                <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="createNewTask">
                    <input
                        v-model="newTaskForm.title"
                        type="text"
                        placeholder="Task title…"
                        class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    <Button type="submit" :disabled="newTaskForm.processing || !newTaskForm.title">Create task</Button>
                </form>
                <InputError :message="newTaskForm.errors.title" />
            </template>
        </Card>

        <EmptyState
            v-if="!milestone.tasks || milestone.tasks.length === 0"
            title="No tasks linked yet"
            description="Attach, convert, or create a task above to start tracking progress."
        />

        <template v-else>
            <Card v-if="timelineTasks.length > 0" class="mb-4">
                <div class="relative pl-6">
                    <div class="absolute top-2 bottom-2 left-[5px] w-px bg-slate-200 dark:bg-slate-800" />
                    <div class="flex flex-col gap-5">
                        <Link
                            v-for="task in timelineTasks"
                            :key="task.id"
                            :href="`/tasks/${task.id}`"
                            class="group relative block"
                        >
                            <span
                                :class="[
                                    'absolute top-1.5 -left-6 h-3 w-3 rounded-full ring-4 ring-white dark:ring-slate-900',
                                    dotColorClasses[taskStatusMeta[task.status].color],
                                ]"
                            />
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-800 group-hover:text-cyan-600 dark:text-slate-200 dark:group-hover:text-cyan-400">
                                        {{ task.title }}
                                    </p>
                                    <p class="font-mono text-xs text-slate-400 dark:text-slate-500">
                                        {{ formatDate(task.due_date) }}<span v-if="task.due_time"> at {{ task.due_time }}</span>
                                    </p>
                                </div>
                                <Badge :color="taskStatusMeta[task.status].color">{{ taskStatusMeta[task.status].label }}</Badge>
                            </div>
                        </Link>

                        <div class="relative flex items-center gap-3">
                            <span class="absolute top-1.5 -left-6 h-3 w-3 rounded-full bg-violet-500 ring-4 ring-white dark:ring-slate-900" />
                            <p class="font-mono text-xs text-violet-600 dark:text-violet-400">
                                🏁 Target — {{ formatDate(milestone.target_date) }}<span v-if="milestone.target_time"> at {{ milestone.target_time }}</span>
                            </p>
                        </div>
                    </div>
                </div>
            </Card>

            <div v-if="unscheduledTasks.length > 0" class="flex flex-col gap-2">
                <p v-if="timelineTasks.length > 0" class="font-mono text-xs text-slate-400 dark:text-slate-500">No due date set</p>
                <Card v-for="task in unscheduledTasks" :key="task.id" hover>
                    <Link :href="`/tasks/${task.id}`" class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ task.title }}</span>
                        <Badge :color="taskStatusMeta[task.status].color">{{ taskStatusMeta[task.status].label }}</Badge>
                    </Link>
                </Card>
            </div>
        </template>
    </AppLayout>
</template>
