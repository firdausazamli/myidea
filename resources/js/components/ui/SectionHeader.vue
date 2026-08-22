<script setup lang="ts">
defineProps<{
    title: string;
}>();
</script>

<template>
    <div class="mb-1 flex items-center gap-3">
        <h2 class="shrink-0 text-[15px] font-semibold tracking-tight text-slate-900 dark:text-slate-100">
            {{ title }}
        </h2>
        <span class="h-px flex-1 bg-slate-200 dark:bg-slate-800" />
        <div v-if="$slots.meta" class="flex shrink-0 items-center gap-3 font-mono text-xs text-slate-400 dark:text-slate-500">
            <slot name="meta" />
        </div>
    </div>
</template>
