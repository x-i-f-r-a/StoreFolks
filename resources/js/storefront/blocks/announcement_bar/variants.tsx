import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Container, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { AnnouncementProps } from './index';

const clean = (props: AnnouncementProps) => (props.messages ?? []).filter((m) => m.text?.trim());

function Message({ m }: { m: AnnouncementProps['messages'][number] }) {
    return m.link?.href && m.link.href !== '#' ? (
        <SfLink link={m.link} className="underline-offset-4 hover:underline">
            {m.text}
        </SfLink>
    ) : (
        <span>{m.text}</span>
    );
}

const text = 'text-[12.5px] font-medium tracking-wide sm:text-[13px]';

export function Static({ props }: BlockProps<AnnouncementProps>) {
    const items = clean(props);

    if (!items.length) {
        return null;
    }

    return (
        <Container className={`flex min-h-10 items-center justify-center py-2 text-center ${text}`}>
            <Message m={items[0]} />
        </Container>
    );
}

export function Rotating({ props }: BlockProps<AnnouncementProps>) {
    const items = clean(props);
    const [i, setI] = useState(0);

    useEffect(() => {
        if (items.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const t = setInterval(() => setI((n) => (n + 1) % items.length), 4500);

        return () => clearInterval(t);
    }, [items.length]);

    if (!items.length) {
        return null;
    }

    const current = items[i % items.length];
    const step = (d: number) => setI((n) => (n + d + items.length) % items.length);

    return (
        <Container className={`relative flex min-h-10 items-center justify-center px-10 py-2 text-center ${text}`}>
            {items.length > 1 && (
                <button type="button" onClick={() => step(-1)} aria-label="Previous message" className="absolute left-2 inline-flex size-8 items-center justify-center rounded-full opacity-70 hover:opacity-100 sm:left-4">
                    <ChevronLeft className="size-4" />
                </button>
            )}
            <p key={i} aria-live="polite" className="animate-sf-fade">
                <Message m={current} />
            </p>
            {items.length > 1 && (
                <button type="button" onClick={() => step(1)} aria-label="Next message" className="absolute right-2 inline-flex size-8 items-center justify-center rounded-full opacity-70 hover:opacity-100 sm:right-4">
                    <ChevronRight className="size-4" />
                </button>
            )}
        </Container>
    );
}

export function Marquee({ props }: BlockProps<AnnouncementProps>) {
    const items = clean(props);

    if (!items.length) {
        return null;
    }

    const row = [...items, ...items, ...items, ...items];

    return (
        <div className={`relative flex min-h-10 items-center overflow-hidden py-2 ${text}`} aria-label={items.map((m) => m.text).join('. ')}>
            <div className="flex w-max animate-sf-marquee gap-12 whitespace-nowrap motion-reduce:animate-none" aria-hidden="true">
                {row.map((m, i) => (
                    <span key={i} className="flex items-center gap-12">
                        <Message m={m} />
                        <span className="opacity-40">✦</span>
                    </span>
                ))}
            </div>
        </div>
    );
}
