<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppearanceToggle from '@/components/AppearanceToggle.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ToastContainer from '@/components/ui/ToastContainer.vue';

defineProps<{
    title?: string;
}>();

const navItems = [
    { label: 'Dashboard', href: '/' },
    { label: 'Ideas', href: '/ideas' },
    { label: 'Tasks', href: '/tasks' },
    { label: 'Milestones', href: '/milestones' },
    { label: 'Schedule', href: '/schedule' },
    { label: 'Routine', href: '/routines' },
    { label: 'Learnings', href: '/learnings' },
    { label: 'Rules', href: '/rules' },
];

const mobileMenuOpen = ref(false);
</script>

<template>
    <div class="min-h-screen bg-slate-50 dark:bg-slate-950">
        <header
            class="sticky top-0 z-40 border-b border-slate-200 bg-white/80 backdrop-blur-md dark:border-slate-800 dark:bg-slate-950/80"
        >
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-8">
                    <Link href="/" class="flex items-center gap-2 font-mono text-sm font-semibold tracking-tight">
                        <span
                            class="flex h-6 w-6 items-center justify-center rounded bg-cyan-500/10 text-cyan-500 shadow-[0_0_12px_-2px_rgba(34,211,238,0.6)] dark:text-cyan-400"
                            >◆</span
                        >
                        <span class="text-slate-900 dark:text-slate-100">my<span class="text-cyan-500 dark:text-cyan-400">::</span>idea</span>
                    </Link>

                    <nav class="hidden items-center gap-1 lg:flex">
                        <Link
                            v-for="item in navItems"
                            :key="item.href"
                            :href="item.href"
                            class="rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                        >
                            {{ item.label }}
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    <AppearanceToggle />
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 text-slate-500 lg:hidden dark:border-slate-700 dark:text-slate-400"
                        aria-label="Toggle menu"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" class="h-5 w-5">
                            <path v-if="!mobileMenuOpen" stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                            <path v-else stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <nav
                    v-if="mobileMenuOpen"
                    class="flex flex-col gap-1 border-t border-slate-200 px-4 py-3 lg:hidden dark:border-slate-800"
                >
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                        @click="mobileMenuOpen = false"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </Transition>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <h1 v-if="title" class="mb-6 text-xl font-semibold text-slate-900 dark:text-slate-100">
                {{ title }}
            </h1>
            <slot />
        </main>

        <ToastContainer />
        <ConfirmDialog />
    </div>
</template>
