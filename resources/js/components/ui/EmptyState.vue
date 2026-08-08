<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        description?: string;
    }>(),
    {
        description: '',
    },
);
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 px-6 py-12 text-center dark:border-slate-700"
    >
        <div
            class="mb-3 flex h-10 w-10 items-center justify-center rounded-full border border-cyan-400/40 text-cyan-500 dark:text-cyan-400"
        >
            <slot name="icon">·</slot>
        </div>
        <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ title }}</p>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-500">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
