<script setup lang="ts">
withDefaults(
    defineProps<{
        color?: 'slate' | 'cyan' | 'emerald' | 'amber' | 'rose' | 'violet';
    }>(),
    {
        color: 'slate',
    },
);

const colorClasses: Record<string, string> = {
    slate: 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
    cyan: 'border-cyan-300 bg-cyan-100 text-cyan-700 dark:border-cyan-500/30 dark:bg-cyan-500/10 dark:text-cyan-300',
    emerald:
        'border-emerald-300 bg-emerald-100 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300',
    amber: 'border-amber-300 bg-amber-100 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    rose: 'border-rose-300 bg-rose-100 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300',
    violet:
        'border-violet-300 bg-violet-100 text-violet-700 dark:border-violet-500/30 dark:bg-violet-500/10 dark:text-violet-300',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 font-mono text-xs whitespace-nowrap',
            colorClasses[color],
        ]"
    >
        <slot />
    </span>
</template>
