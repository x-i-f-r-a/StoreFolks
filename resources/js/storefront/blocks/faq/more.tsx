import { Plus } from 'lucide-react';

import { Container, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { FaqProps } from './index';

const valid = (items: FaqProps['items'] | undefined) => (items ?? []).filter((i) => i.question?.trim() && i.answer?.trim());

/** Each question is its own rounded card that opens in place. */
export function Cards({ props }: BlockProps<FaqProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container className="max-w-3xl">
            <div className="mb-8 text-center">
                {props.heading && <Heading level={2}>{props.heading}</Heading>}
                {props.subheading && <p className="mt-2 text-sf-muted">{props.subheading}</p>}
            </div>
            <div className="grid gap-3">
                {items.map((item, i) => (
                    <details key={i} className="group rounded-sf-lg border border-current/10 bg-sf-surface p-5 text-sf-ink shadow-sm open:shadow-md">
                        <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                            {item.question}
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-sf-subtle transition-transform group-open:rotate-45">
                                <Plus className="size-4" aria-hidden="true" />
                            </span>
                        </summary>
                        <p className="mt-3 whitespace-pre-line text-sf-muted">{item.answer}</p>
                    </details>
                ))}
            </div>
        </Container>
    );
}

/** The heading and a short note sit on the left; questions run down the right. */
export function Sidebar({ props }: BlockProps<FaqProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container className="grid gap-8 md:grid-cols-[1fr_2fr] md:gap-14">
            <div className="md:sticky md:top-24 md:self-start">
                {props.heading && <Heading level={2}>{props.heading}</Heading>}
                {props.subheading && <p className="mt-3 text-sf-muted">{props.subheading}</p>}
            </div>
            <div className="divide-y divide-current/10 border-y border-current/10">
                {items.map((item, i) => (
                    <details key={i} className="group py-5" open={i === 0}>
                        <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold [&::-webkit-details-marker]:hidden">
                            {item.question}
                            <Plus className="size-5 shrink-0 transition-transform group-open:rotate-45" aria-hidden="true" />
                        </summary>
                        <p className="mt-3 max-w-prose whitespace-pre-line text-sf-muted">{item.answer}</p>
                    </details>
                ))}
            </div>
        </Container>
    );
}
