<script setup lang="ts">
import { useToast } from '@/composables/useToast';
import { onMounted, ref } from 'vue';

const { toasts, dismiss } = useToast();

// Teleport targets (document.body) don't exist during SSR, so this overlay
// is mounted client-side only to avoid a hydration mismatch.
const mounted = ref(false);
onMounted(() => {
    mounted.value = true;
});

const iconByType = {
    success: '✓',
    error: '!',
    info: 'i',
};

const colorByType = {
    success: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
    error: 'border-rose-500/40 bg-rose-500/10 text-rose-300',
    info: 'border-cyan-500/40 bg-cyan-500/10 text-cyan-300',
};
</script>

<template>
    <Teleport v-if="mounted" to="body">
        <div
            class="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-4 sm:inset-x-auto sm:right-4 sm:bottom-4 sm:items-end"
        >
            <TransitionGroup
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    :class="[
                        'pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-lg border px-4 py-3 shadow-lg backdrop-blur-sm',
                        'bg-white dark:bg-slate-900',
                        colorByType[toast.type],
                    ]"
                    role="status"
                >
                    <span
                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border font-mono text-xs"
                        :class="colorByType[toast.type]"
                    >
                        {{ iconByType[toast.type] }}
                    </span>
                    <p class="flex-1 text-sm text-slate-700 dark:text-slate-200">
                        {{ toast.message }}
                    </p>
                    <button
                        type="button"
                        class="text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300"
                        @click="dismiss(toast.id)"
                    >
                        <span class="sr-only">Dismiss</span>
                        ✕
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
