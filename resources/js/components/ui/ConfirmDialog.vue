<script setup lang="ts">
import { useConfirm } from '@/composables/useConfirm';
import { onMounted, ref } from 'vue';

const { state, respond } = useConfirm();

// Teleport targets (document.body) don't exist during SSR, so this overlay
// is mounted client-side only to avoid a hydration mismatch.
const mounted = ref(false);
onMounted(() => {
    mounted.value = true;
});
</script>

<template>
    <Teleport v-if="mounted" to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="state.open"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click.self="respond(false)"
            >
                <div
                    class="w-full max-w-sm rounded-xl border border-slate-200 bg-white p-5 shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    role="alertdialog"
                    aria-modal="true"
                >
                    <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                        {{ state.title }}
                    </h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                        {{ state.message }}
                    </p>
                    <div class="mt-5 flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-md border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            @click="respond(false)"
                        >
                            {{ state.cancelLabel }}
                        </button>
                        <button
                            type="button"
                            :class="[
                                'rounded-md px-3 py-1.5 text-sm font-medium text-white shadow-sm',
                                state.danger
                                    ? 'bg-rose-600 hover:bg-rose-500'
                                    : 'bg-cyan-600 hover:bg-cyan-500',
                            ]"
                            @click="respond(true)"
                        >
                            {{ state.confirmLabel }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
