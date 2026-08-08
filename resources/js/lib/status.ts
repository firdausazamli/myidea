import type { IdeaStatus, MilestoneStatus, TaskPriority, TaskStatus } from '@/types';

type BadgeColor = 'slate' | 'cyan' | 'emerald' | 'amber' | 'rose' | 'violet';

export const ideaStatusMeta: Record<IdeaStatus, { label: string; color: BadgeColor }> = {
    raw: { label: 'Raw', color: 'slate' },
    considering: { label: 'Considering', color: 'amber' },
    approved: { label: 'Approved', color: 'emerald' },
    archived: { label: 'Archived', color: 'rose' },
};

export const taskStatusMeta: Record<TaskStatus, { label: string; color: BadgeColor }> = {
    todo: { label: 'To Do', color: 'slate' },
    in_progress: { label: 'In Progress', color: 'cyan' },
    done: { label: 'Done', color: 'emerald' },
};

export const taskPriorityMeta: Record<TaskPriority, { label: string; color: BadgeColor }> = {
    low: { label: 'Low', color: 'slate' },
    med: { label: 'Medium', color: 'amber' },
    high: { label: 'High', color: 'rose' },
};

export const milestoneStatusMeta: Record<MilestoneStatus, { label: string; color: BadgeColor }> = {
    planned: { label: 'Planned', color: 'slate' },
    active: { label: 'Active', color: 'cyan' },
    completed: { label: 'Completed', color: 'emerald' },
};

/**
 * Extracts the Y-M-D portion of an ISO date string, ignoring any time/zone
 * component. Laravel's `date` cast serializes to UTC midnight, and parsing
 * that directly with `new Date()` can shift the displayed day backwards in
 * negative-UTC timezones.
 */
export function dateKey(value: string): string {
    return value.slice(0, 10);
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const [year, month, day] = dateKey(value).split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
