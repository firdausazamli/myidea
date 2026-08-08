<script setup lang="ts">
withDefaults(
    defineProps<{
        hover?: boolean;
    }>(),
    {
        hover: false,
    },
);
</script>

<template>
    <div
        :class="[
            'rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition dark:border-slate-800 dark:bg-slate-900/60',
            hover &&
                'hover:border-cyan-400/50 hover:shadow-[0_0_0_1px_rgba(34,211,238,0.15),0_0_24px_-8px_rgba(34,211,238,0.35)] dark:hover:border-cyan-500/40',
        ]"
    >
        <slot />
    </div>
</template>
