<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import type { ComponentPublicInstance } from 'vue';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/RuleController';
import InputError from '@/components/ui/InputError.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import { ruleKindMeta } from '@/lib/status';
import type { Rule, RuleKind } from '@/types';

const props = defineProps<{
    rules: Rule[];
    ruleKinds: RuleKind[];
}>();

const { confirmAction } = useConfirm();
const toast = useToast();

/**
 * Shared so a rule reads the same whether it is settled or being written.
 */
const RULE_TEXT_CLASS = 'text-base leading-snug sm:text-lg';

/**
 * One declaration block per kind, each holding only the rules written into it.
 */
/**
 * What not to do is read first: prohibitions on the left, obligations on the
 * right. The order is fixed so the move arrows can point at the block a rule
 * will actually land in.
 */
const BLOCK_ORDER: RuleKind[] = ['never', 'always'];

function blockRank(kind: RuleKind): number {
    const index = BLOCK_ORDER.indexOf(kind);

    return index === -1 ? BLOCK_ORDER.length : index;
}

const blocks = computed(() =>
    [...props.ruleKinds]
        .sort((a, b) => blockRank(a) - blockRank(b))
        .map((kind) => ({
            kind,
            rules: props.rules.filter((rule) => rule.kind === kind),
        })),
);

/**
 * The arrow points to where the rule will go on screen, so the label doubles as
 * a direction rather than needing to spell the destination out twice.
 */
function moveLabel(kind: RuleKind): string {
    const destination = otherKind(kind);

    return blockRank(kind) === 0
        ? `${destination} \u2192`
        : `\u2190 ${destination}`;
}

function otherKind(kind: RuleKind): RuleKind {
    const kinds = props.ruleKinds;

    return kinds[(kinds.indexOf(kind) + 1) % kinds.length];
}

// --- writing a rule --------------------------------------------------

/**
 * A form per block: the block you type into decides the kind, so there is
 * nothing to choose.
 */
const addForms: Record<
    RuleKind,
    ReturnType<typeof useForm<{ title: string; kind: RuleKind }>>
> = {
    always: useForm<{ title: string; kind: RuleKind }>({
        title: '',
        kind: 'always',
    }),
    never: useForm<{ title: string; kind: RuleKind }>({
        title: '',
        kind: 'never',
    }),
};

function addRule(kind: RuleKind, event: Event): void {
    const field = (event.target as HTMLFormElement).elements.namedItem('title');

    addForms[kind].post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            addForms[kind].reset('title');
            (field as HTMLInputElement | null)?.focus();
            toast.success('Rule added.');
        },
    });
}

// --- editing a rule --------------------------------------------------

const editingId = ref<number | null>(null);
const editForm = useForm<{ title: string; kind: RuleKind }>({
    title: '',
    kind: 'always',
});

const editInput = ref<HTMLInputElement | null>(null);

/**
 * Ignore the unmount callback: switching straight from one rule to another can
 * null the ref after the new row has already bound to it.
 */
function bindEditInput(
    element: Element | ComponentPublicInstance | null,
): void {
    if (element) {
        editInput.value = element as HTMLInputElement;
    }
}

async function startEdit(rule: Rule): Promise<void> {
    editingId.value = rule.id;
    editForm.title = rule.title;
    editForm.kind = rule.kind;
    editForm.clearErrors();

    await nextTick();
    editInput.value?.focus();
}

function cancelEdit(): void {
    editingId.value = null;
    editForm.clearErrors();
}

function saveEdit(rule: Rule): void {
    editForm.put(update.url(rule.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            toast.success('Rule updated.');
        },
    });
}

/**
 * Moves a rule to the other block in one step, so there is never a pending
 * state where a block holds a rule that claims to belong elsewhere.
 */
function moveRule(rule: Rule): void {
    const destination = otherKind(rule.kind);

    router.put(
        update.url(rule.id),
        { title: rule.title, kind: destination },
        {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(`Moved to ${ruleKindMeta[destination].label}.`),
        },
    );
}

async function deleteRule(rule: Rule): Promise<void> {
    const confirmed = await confirmAction({
        title: 'Delete rule?',
        message: `"${rule.title}" will be permanently removed.`,
        confirmLabel: 'Delete',
        danger: true,
    });

    if (!confirmed) {
        return;
    }

    router.delete(destroy.url(rule.id), {
        preserveScroll: true,
        onSuccess: () => toast.success('Rule deleted.'),
    });
}
</script>

<template>
    <AppLayout title="Rules">
        <div class="max-w-5xl">
            <p
                v-if="props.rules.length === 0"
                class="mb-8 text-sm text-slate-400 dark:text-slate-600"
            >
                Start with the one you keep breaking.
            </p>

            <!-- Two declarations: what you always do, and what you never do. -->
            <div
                class="grid grid-cols-1 items-start gap-x-10 gap-y-10 lg:grid-cols-2"
            >
                <section v-for="block in blocks" :key="block.kind">
                    <p class="font-mono text-sm">
                        <span :class="ruleKindMeta[block.kind].text">{{
                            block.kind
                        }}</span>
                        <span class="ml-2 text-slate-300 dark:text-slate-700"
                            >{</span
                        >
                    </p>

                    <!-- The indent guide marks the block's scope. -->
                    <div
                        :class="[
                            'ml-1 border-l py-2 pl-6',
                            ruleKindMeta[block.kind].guide,
                        ]"
                    >
                        <ul v-if="block.rules.length > 0" class="flex flex-col">
                            <li v-for="rule in block.rules" :key="rule.id">
                                <form
                                    v-if="editingId === rule.id"
                                    class="-mx-3 px-3 py-1.5"
                                    @submit.prevent="saveEdit(rule)"
                                >
                                    <input
                                        :ref="bindEditInput"
                                        v-model="editForm.title"
                                        type="text"
                                        aria-label="Rule"
                                        :class="[
                                            RULE_TEXT_CLASS,
                                            'w-full border-b border-dashed border-slate-300 bg-transparent pb-1 text-slate-800 focus:border-cyan-500 focus:outline-none dark:border-slate-700 dark:text-slate-100',
                                        ]"
                                        @keydown.esc="cancelEdit"
                                    />
                                    <InputError
                                        :message="editForm.errors.title"
                                        class="mt-1.5"
                                    />

                                    <div
                                        class="mt-2 flex items-baseline gap-3 font-mono text-xs"
                                    >
                                        <button
                                            type="submit"
                                            :disabled="
                                                editForm.processing ||
                                                !editForm.title
                                            "
                                            class="text-cyan-500 transition hover:text-cyan-400 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none disabled:text-slate-300 dark:disabled:text-slate-700"
                                        >
                                            Save
                                        </button>
                                        <button
                                            type="button"
                                            class="text-slate-400 transition hover:text-slate-600 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-500 dark:hover:text-slate-300"
                                            @click="cancelEdit"
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                </form>

                                <div
                                    v-else
                                    :class="[
                                        'group -mx-3 flex items-baseline gap-4 rounded px-3 py-1.5 transition-colors',
                                        ruleKindMeta[block.kind].tint,
                                    ]"
                                >
                                    <p
                                        :class="[
                                            RULE_TEXT_CLASS,
                                            'min-w-0 flex-1 text-slate-800 dark:text-slate-100',
                                        ]"
                                    >
                                        {{ rule.title }}
                                    </p>

                                    <div
                                        class="flex shrink-0 items-baseline gap-3 font-mono text-xs opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100"
                                    >
                                        <button
                                            type="button"
                                            class="text-slate-400 transition hover:text-cyan-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-500"
                                            @click="startEdit(rule)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            :class="[
                                                'transition hover:opacity-70 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none',
                                                ruleKindMeta[
                                                    otherKind(rule.kind)
                                                ].text,
                                            ]"
                                            :aria-label="`Move to ${ruleKindMeta[otherKind(rule.kind)].label}`"
                                            @click="moveRule(rule)"
                                        >
                                            {{ moveLabel(rule.kind) }}
                                        </button>
                                        <button
                                            type="button"
                                            class="text-slate-400 transition hover:text-rose-500 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none dark:text-slate-500"
                                            @click="deleteRule(rule)"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </li>
                        </ul>

                        <form
                            class="-mx-3 px-3 py-1.5"
                            @submit.prevent="addRule(block.kind, $event)"
                        >
                            <div class="flex items-baseline gap-3">
                                <input
                                    v-model="addForms[block.kind].title"
                                    name="title"
                                    type="text"
                                    :placeholder="
                                        ruleKindMeta[block.kind].example
                                    "
                                    :aria-label="`Write a rule under ${ruleKindMeta[block.kind].label}`"
                                    :class="[
                                        RULE_TEXT_CLASS,
                                        'min-w-0 flex-1 border-b border-transparent bg-transparent pb-1 text-slate-800 placeholder-slate-300 focus:border-cyan-500 focus:outline-none dark:text-slate-100 dark:placeholder-slate-700',
                                    ]"
                                />
                                <button
                                    type="submit"
                                    :disabled="
                                        addForms[block.kind].processing ||
                                        !addForms[block.kind].title
                                    "
                                    class="shrink-0 font-mono text-xs text-cyan-500 transition hover:text-cyan-400 focus-visible:ring-1 focus-visible:ring-cyan-500 focus-visible:outline-none disabled:text-slate-300 dark:disabled:text-slate-700"
                                >
                                    Add
                                </button>
                            </div>
                            <InputError
                                :message="addForms[block.kind].errors.title"
                                class="mt-1.5"
                            />
                        </form>
                    </div>

                    <p
                        class="font-mono text-sm text-slate-300 dark:text-slate-700"
                    >
                        }
                    </p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
