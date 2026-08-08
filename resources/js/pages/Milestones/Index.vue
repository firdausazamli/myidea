<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { destroy, store, update } from '@/actions/App/Http/Controllers/MilestoneController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputError from '@/components/ui/InputError.vue';
import ProgressBar from '@/components/ui/ProgressBar.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, milestoneStatusMeta } from '@/lib/status';
import type { Milestone, MilestoneStatus } from '@/types';

const props = defineProps<{
    milestones: Milestone[];
    statuses: MilestoneStatus[];
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

const quickAddExpanded = ref(false);
const quickAddForm = useForm({
    title: '',
    target_date: '',
    target_time: '',
});

function submitQuickAdd() {
    quickAddForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            quickAddForm.reset();
            quickAddExpanded.value = false;
            toast.success('Milestone created.');
        },
    });
}

const editingId = ref<number | null>(null);
const editForm = useForm({
    title: '',
    description: '',
    target_date: '',
    target_time: '',
    status: 'planned' as MilestoneStatus,
});

function startEdit(milestone: Milestone) {
    editingId.value = milestone.id;
    editForm.title = milestone.title;
    editForm.description = milestone.description ?? '';
    editForm.target_date = milestone.target_date ?? '';
    editForm.target_time = milestone.target_time ?? '';
    editForm.status = milestone.status;
}

function saveEdit(milestone: Milestone) {
    editForm.put(update.url(milestone.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            toast.success('Milestone updated.');
        },
    });
}

function visitMilestone(milestone: Milestone) {
    router.visit(`/milestones/${milestone.id}`);
}

async function deleteMilestone(milestone: Milestone) {
    const confirmed = await confirmAction({
        title: 'Delete milestone?',
        message: `"${milestone.title}" will be removed. Linked tasks will become unlinked, not deleted.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(milestone.id), {
        onSuccess: () => toast.success('Milestone deleted.'),
    });
}
</script>

<template>
    <AppLayout title="Milestones">
        <Card class="mb-6">
            <form @submit.prevent="submitQuickAdd">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input
                        v-model="quickAddForm.title"
                        type="text"
                        placeholder="New milestone…"
                        class="flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        @focus="quickAddExpanded = true"
                    />
                    <div class="flex gap-2">
                        <input
                            v-if="quickAddExpanded"
                            v-model="quickAddForm.target_date"
                            type="date"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <input
                            v-if="quickAddExpanded"
                            v-model="quickAddForm.target_time"
                            type="time"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                        <Button type="submit" :disabled="quickAddForm.processing || !quickAddForm.title">
                            Add milestone
                        </Button>
                    </div>
                </div>
                <InputError :message="quickAddForm.errors.title" />
            </form>
        </Card>

        <EmptyState
            v-if="props.milestones.length === 0"
            title="No milestones yet"
            description="Create your first milestone using the field above."
        />

        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="milestone in props.milestones" :key="milestone.id" hover>
                <template v-if="editingId === milestone.id">
                    <form class="flex flex-col gap-2" @submit.prevent="saveEdit(milestone)">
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
                        <div class="flex gap-2">
                            <input
                                v-model="editForm.target_date"
                                type="date"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <input
                                v-model="editForm.target_time"
                                type="time"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            <select
                                v-model="editForm.status"
                                class="flex-1 rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option v-for="status in props.statuses" :key="status" :value="status">
                                    {{ milestoneStatusMeta[status].label }}
                                </option>
                            </select>
                        </div>
                        <div class="mt-1 flex justify-end gap-2">
                            <Button type="button" variant="ghost" size="sm" @click="editingId = null">Cancel</Button>
                            <Button type="submit" size="sm" :disabled="editForm.processing">Save</Button>
                        </div>
                    </form>
                </template>
                <template v-else>
                    <div class="cursor-pointer" @click="visitMilestone(milestone)">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-medium text-slate-900 dark:text-slate-100">{{ milestone.title }}</span>
                            <Badge :color="milestoneStatusMeta[milestone.status].color">{{ milestoneStatusMeta[milestone.status].label }}</Badge>
                        </div>
                        <p class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500">
                            Target {{ formatDate(milestone.target_date) }}<span v-if="milestone.target_time"> at {{ milestone.target_time }}</span>
                        </p>

                        <div class="mt-3">
                            <div class="mb-1 flex items-center justify-between font-mono text-xs text-slate-500 dark:text-slate-400">
                                <span>{{ milestone.progress ?? 0 }}%</span>
                                <span>{{ milestone.tasks_count ?? 0 }} task{{ (milestone.tasks_count ?? 0) === 1 ? '' : 's' }}</span>
                            </div>
                            <ProgressBar :value="milestone.progress ?? 0" />
                        </div>
                    </div>

                    <div class="mt-3 flex justify-end gap-1 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <Button variant="ghost" size="sm" @click.stop="startEdit(milestone)">Edit</Button>
                        <Button variant="ghost" size="sm" @click.stop="deleteMilestone(milestone)">Delete</Button>
                    </div>
                </template>
            </Card>
        </div>
    </AppLayout>
</template>
