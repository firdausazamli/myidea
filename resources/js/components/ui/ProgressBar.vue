<script setup lang="ts">
withDefaults(
    defineProps<{
        value: number;
    }>(),
    {},
);
</script>

<template>
    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
        <div
            class="h-full rounded-full bg-gradient-to-r from-cyan-500 to-emerald-400 transition-all"
            :style="{ width: `${Math.min(100, Math.max(0, value))}%` }"
        />
    </div>
</template>
