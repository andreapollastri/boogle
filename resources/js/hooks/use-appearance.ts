import { useCallback, useEffect, useSyncExternalStore } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const KEY = 'boogle.appearance';
const listeners = new Set<() => void>();
const media = () => window.matchMedia('(prefers-color-scheme: dark)');

function read(): Appearance {
    try {
        const value = localStorage.getItem(KEY);
        return value === 'light' || value === 'dark' ? value : 'system';
    } catch {
        return 'system';
    }
}

function resolve(appearance: Appearance): 'light' | 'dark' {
    return appearance === 'system' ? (media().matches ? 'dark' : 'light') : appearance;
}

function apply(appearance: Appearance) {
    const resolved = resolve(appearance);
    document.documentElement.classList.toggle('dark', resolved === 'dark');
    document.documentElement.style.colorScheme = resolved;
}

function subscribe(callback: () => void) {
    listeners.add(callback);
    const onMedia = () => {
        if (read() === 'system') {
            apply('system');
            callback();
        }
    };
    media().addEventListener('change', onMedia);

    return () => {
        listeners.delete(callback);
        media().removeEventListener('change', onMedia);
    };
}

/** Light, dark or the system's: remembered in this browser. */
export function useAppearance() {
    const appearance = useSyncExternalStore(subscribe, read, () => 'system' as Appearance);
    const resolved = useSyncExternalStore(subscribe, () => resolve(read()), () => 'light' as const);

    useEffect(() => apply(appearance), [appearance]);

    const setAppearance = useCallback((value: Appearance) => {
        try {
            localStorage.setItem(KEY, value);
        } catch {
            // Private mode: the choice lasts for this page only.
        }
        apply(value);
        listeners.forEach((listener) => listener());
    }, []);

    return { appearance, resolved, setAppearance } as const;
}
