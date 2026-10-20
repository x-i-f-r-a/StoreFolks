import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

import type { StorefrontPageProps } from '../types';

type Tracking = NonNullable<StorefrontPageProps['tracking']>[number];
type Meta = ((...args: unknown[]) => void) & { callMethod?: (...args: unknown[]) => void; queue: unknown[]; loaded: boolean; version: string; push: unknown };

const fired = new Set<string>();
const initialised = new Set<string>();

/** Meta's own loader: a queue that holds events until their script arrives. The script comes from Meta, never from a theme. */
function meta(id: string): Meta {
    const w = window as unknown as { fbq?: Meta; _fbq?: Meta };

    if (!w.fbq) {
        const n = ((...args: unknown[]) => (n.callMethod ? n.callMethod(...args) : n.queue.push(args))) as Meta;
        w.fbq = n;
        w._fbq ??= n;
        n.push = n;
        n.loaded = true;
        n.version = '2.0';
        n.queue = [];
        const s = document.createElement('script');
        s.async = true;
        s.src = 'https://connect.facebook.net/en_US/fbevents.js';
        document.head.appendChild(s);
    }

    if (!initialised.has(id)) {
        initialised.add(id);
        w.fbq('init', id);
    }

    return w.fbq;
}

const providers: Record<string, (t: Tracking) => void> = {
    meta: (t) => {
        const fbq = meta(t.id);

        for (const e of t.events) {
            // The same event id as the server's copy lets Meta count it once; an id is only ever sent once per page load.
            if (fired.has(e.id)) continue;
            fired.add(e.id);
            fbq('track', e.name, e.data ?? {}, { eventID: e.id });
        }
    },
};

/**
 * Reports what the store's analytics apps asked for on this page. Runs on first load and on every in-app page change,
 * because the page data (and so the list of events) changes with each visit.
 */
export function Tracker() {
    const tracking = (usePage().props as unknown as StorefrontPageProps).tracking;

    useEffect(() => {
        for (const t of tracking ?? []) {
            providers[t.provider]?.(t);
        }
    }, [tracking]);

    return null;
}
