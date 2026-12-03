import { useEffect } from 'react';

import { openPalette } from '@/components/command-palette';
import { isTyping } from '@/lib/utils';

/**
 * The keyboard of the panel:
 *   ⌘K / Ctrl+K  the command palette
 *   /            the search box of a list (the palette elsewhere)
 *   J / K / U    older / newer exception, back to the list (on an exception)
 *
 * Pages mark their targets with data-shortcut="search|older|newer|back".
 */
export function useShortcuts() {
    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                openPalette();
                return;
            }

            if (isTyping(event) || event.metaKey || event.ctrlKey || event.altKey) return;
            if (document.querySelector('[role="dialog"][data-state="open"]')) return;

            if (event.key === '/') {
                event.preventDefault();
                const search = document.querySelector<HTMLInputElement>('[data-shortcut="search"]');
                if (search) search.focus();
                else openPalette();
                return;
            }

            const target = ({ j: 'older', k: 'newer', u: 'back' } as Record<string, string>)[event.key.toLowerCase()];
            const element = target && document.querySelector<HTMLElement>(`[data-shortcut="${target}"]`);
            if (element) {
                event.preventDefault();
                element.click();
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);
}
