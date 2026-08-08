import { reactive } from 'vue';

export type ToastType = 'success' | 'error' | 'info';

export interface Toast {
    id: number;
    type: ToastType;
    message: string;
}

const toasts = reactive<Toast[]>([]);
let nextId = 0;

function dismiss(id: number) {
    const index = toasts.findIndex((toast) => toast.id === id);

    if (index !== -1) {
        toasts.splice(index, 1);
    }
}

function push(message: string, type: ToastType, duration = 4000) {
    const id = nextId++;
    toasts.push({ id, type, message });
    setTimeout(() => dismiss(id), duration);
}

export function useToast() {
    return {
        toasts,
        success: (message: string) => push(message, 'success'),
        error: (message: string) => push(message, 'error'),
        info: (message: string) => push(message, 'info'),
        dismiss,
    };
}
