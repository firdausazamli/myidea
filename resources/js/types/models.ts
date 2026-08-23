export type IdeaStatus = 'raw' | 'considering' | 'approved' | 'archived';
export type TaskStatus = 'todo' | 'in_progress' | 'done';
export type TaskPriority = 'low' | 'med' | 'high';
export type MilestoneStatus = 'planned' | 'active' | 'completed';
export type RuleKind = 'always' | 'never';

export interface Idea {
    id: number;
    title: string;
    description: string | null;
    status: IdeaStatus;
    tasks_count?: number;
    tasks?: Task[];
    created_at: string;
    updated_at: string;
}

export interface Task {
    id: number;
    title: string;
    description: string | null;
    status: TaskStatus;
    priority: TaskPriority;
    due_date: string | null;
    due_time: string | null;
    idea_id: number | null;
    milestone_id: number | null;
    idea?: Idea | null;
    milestone?: Milestone | null;
    created_at: string;
    updated_at: string;
}

export interface Milestone {
    id: number;
    title: string;
    description: string | null;
    target_date: string | null;
    target_time: string | null;
    status: MilestoneStatus;
    tasks?: Task[];
    tasks_count?: number;
    progress?: number;
    created_at: string;
    updated_at: string;
}

export interface RoutineCompletion {
    id: number;
    routine_id: number;
    date: string;
}

export interface Routine {
    id: number;
    title: string;
    time: string | null;
    end_time: string | null;
    track_weekly: boolean;
    has_timer: boolean;
    timer_started_at: string | null;
    completions?: RoutineCompletion[];
    created_at: string;
    updated_at: string;
}

export interface Rule {
    id: number;
    title: string;
    kind: RuleKind;
    created_at: string;
    updated_at: string;
}

export interface Learning {
    id: number;
    title: string;
    note: string | null;
    source: string | null;
    learned_on: string | null;
    created_at: string;
    updated_at: string;
}
