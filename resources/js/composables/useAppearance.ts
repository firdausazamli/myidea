import { ref } from 'vue';

type Appearance = 'light' | 'dark';

const STORAGE_KEY = 'appearance';

const appearance = ref<Appearance>('dark');

function applyTheme(value: Appearance) {
    document.documentElement.classList.toggle('dark', value === 'dark');
}

export function initializeTheme() {
    const stored = localStorage.getItem(STORAGE_KEY) as Appearance | null;
    appearance.value = stored ?? 'dark';
    applyTheme(appearance.value);
}

export function useAppearance() {
    function setAppearance(value: Appearance) {
        appearance.value = value;
        localStorage.setItem(STORAGE_KEY, value);
        applyTheme(value);
    }

    function toggleAppearance() {
        setAppearance(appearance.value === 'dark' ? 'light' : 'dark');
    }

    return { appearance, setAppearance, toggleAppearance };
}
