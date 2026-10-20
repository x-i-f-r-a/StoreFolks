import { ChevronDown } from 'lucide-react';

import { Container, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { FaqProps } from './index';

const valid = (items: FaqProps['items'] | undefined) => (items ?? []).filter((i) => i.question?.trim() && i.answer?.trim());

/** Native <details> keeps it accessible and works without JavaScript. */
function Items({ items }: { items: FaqProps['items'] }) {
    return (
        <div className="divide-y divide-current/10 rounded-sf-lg border border-current/10 bg-sf-surface text-sf-ink">
            {items.map((item, i) => (
                <details key={i} className="group p-4 sm:p-5">
                    <summary className="flex min-h-6 cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                        {item.question}
                        <ChevronDown aria-hidden="true" className="size-5 shrink-0 text-sf-muted transition-transform group-open:rotate-180" />
                    </summary>
                    <p className="mt-3 whitespace-pre-line text-sf-muted">{item.answer}</p>
                </details>
            ))}
        </div>
    );
}

function Head({ props, center = true }: { props: FaqProps; center?: boolean }) {
    return (
        <div className={center ? 'mb-8 text-center' : 'mb-6'}>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.subheading && <p className="mt-2 text-sf-muted">{props.subheading}</p>}
        </div>
    );
}

export function Accordion({ props }: BlockProps<FaqProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container className="max-w-3xl">
            <Head props={props} />
            <Items items={items} />
        </Container>
    );
}

export function TwoColumn({ props }: BlockProps<FaqProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container className="grid gap-8 md:grid-cols-[1fr_1.6fr] md:gap-14">
            <div>
                <Head props={props} center={false} />
            </div>
            <Items items={items} />
        </Container>
    );
}

export function List({ props }: BlockProps<FaqProps>) {
    const items = valid(props.items);

    if (!items.length) {
        return null;
    }

    return (
        <Container className="max-w-3xl">
            <Head props={props} />
            <dl className="space-y-6">
                {items.map((item, i) => (
                    <div key={i}>
                        <dt className="font-semibold">{item.question}</dt>
                        <dd className="mt-1 whitespace-pre-line text-sf-muted">{item.answer}</dd>
                    </div>
                ))}
            </dl>
        </Container>
    );
}
