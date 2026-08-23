import type {
    IdeaStatus,
    MilestoneStatus,
    RuleKind,
    TaskPriority,
    TaskStatus,
} from '@/types';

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
 * The two rule blocks. The keyword itself is the enum value, so only the
 * treatment lives here: `text` colours the keyword, `guide` draws the indent
 * line down the block's scope, `tint` lifts a row on hover, and `example`
 * finishes the sentence the keyword starts.
 */
export const ruleKindMeta: Record<
    RuleKind,
    { label: string; text: string; guide: string; tint: string; example: string }
> = {
    always: {
        label: 'Always',
        text: 'text-emerald-600 dark:text-emerald-400',
        guide: 'border-emerald-500/25',
        tint: 'hover:bg-emerald-500/5',
        example: 'read the diff before merging',
    },
    never: {
        label: 'Never',
        text: 'text-rose-500 dark:text-rose-400',
        guide: 'border-rose-500/25',
        tint: 'hover:bg-rose-500/5',
        example: 'ship on a Friday',
    },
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

    return new Date(year, month - 1, day).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}
