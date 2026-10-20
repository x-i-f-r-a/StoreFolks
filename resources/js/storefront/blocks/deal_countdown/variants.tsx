import { useEffect, useState } from 'react';

import { Carousel, Container, cx, Eyebrow, Heading, Img, ProductCard, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { DealCountdownProps } from './index';

/** Time left until a date, updating every second. Returns null when there is no valid date. */
function useCountdown(endsAt?: string) {
    const end = endsAt ? new Date(endsAt).getTime() : NaN;
    const [now, setNow] = useState<number | null>(null);

    // Start after mount so the server and browser agree on the first render.
    useEffect(() => {
        setNow(Date.now());
        const t = setInterval(() => setNow(Date.now()), 1000);

        return () => clearInterval(t);
    }, []);

    if (Number.isNaN(end) || now === null) {
        return null;
    }

    const left = Math.max(0, end - now);

    return {
        done: left === 0,
        days: Math.floor(left / 86400000),
        hours: Math.floor((left % 86400000) / 3600000),
        minutes: Math.floor((left % 3600000) / 60000),
        seconds: Math.floor((left % 60000) / 1000),
    };
}

/** The countdown, or nothing at all when there is no end date (or it has passed). `frame` wraps it, so an empty frame never shows. */
export function Timer({ endsAt, size = 'md', frame }: { endsAt?: string; size?: 'md' | 'sm'; frame?: string }) {
    const t = useCountdown(endsAt);

    if (!t || t.done) {
        return null;
    }

    const cells: [number, string][] = [
        [t.days, 'Days'],
        [t.hours, 'Hours'],
        [t.minutes, 'Mins'],
        [t.seconds, 'Secs'],
    ];

    const timer = (
        <div role="timer" aria-label="Time left" className="flex items-center gap-2 sm:gap-3">
            {cells.map(([n, label]) => (
                <div key={label} className={cx('flex flex-col items-center rounded-sf bg-sf-surface text-sf-ink shadow-sm', size === 'md' ? 'min-w-[3.6rem] px-2 py-2 sm:min-w-[4.5rem] sm:py-3' : 'min-w-12 px-1.5 py-1')}>
                    <span className={cx('font-bold tabular-nums', size === 'md' ? 'text-2xl sm:text-3xl' : 'text-lg')}>{String(n).padStart(2, '0')}</span>
                    <span className="text-[10px] font-semibold tracking-wider text-sf-muted uppercase">{label}</span>
                </div>
            ))}
        </div>
    );

    return frame ? <div className={frame}>{timer}</div> : timer;
}

export function Products({ data }: Pick<BlockProps<DealCountdownProps>, 'data'>) {
    const products = data?.products ?? [];

    return products.length ? (
        <div className="mt-10">
            <Carousel label="Deal products" itemClass="w-[46%] sm:w-[31%] lg:w-[calc(25%-0.95rem)]">
                {products.map((p) => (
                    <ProductCard key={p.id} product={p} />
                ))}
            </Carousel>
        </div>
    ) : null;
}

export function Banner({ props, data }: BlockProps<DealCountdownProps>) {
    return (
        <Container>
            <div data-overlay className="relative isolate overflow-hidden rounded-sf-lg bg-sf-dark px-5 py-10 text-center text-sf-dark-ink sm:px-12 sm:py-14">
                {props.image?.url && <Img image={props.image} ratio="absolute inset-0 -z-20 h-full" className="!h-full opacity-40" />}
                <div className="mx-auto flex max-w-2xl flex-col items-center gap-4">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.heading}</Heading>
                    {props.text && <p className="text-base opacity-80">{props.text}</p>}
                    <Timer endsAt={props.endsAt} />
                    {props.cta?.label && (
                        <SfButton link={props.cta.link} variant="inverse">
                            {props.cta.label}
                        </SfButton>
                    )}
                </div>
            </div>
            <Products data={data} />
        </Container>
    );
}

export function Split({ props, data }: BlockProps<DealCountdownProps>) {
    return (
        <Container>
            <div className="grid overflow-hidden rounded-sf-lg bg-sf-subtle md:grid-cols-2">
                <Img image={props.image} ratio="aspect-[4/3] md:aspect-auto md:h-full md:min-h-[24rem]" />
                <div className="flex flex-col items-start justify-center gap-4 p-6 sm:p-12">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.heading}</Heading>
                    {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
                    <Timer endsAt={props.endsAt} frame="rounded-sf-lg bg-sf-dark p-3 text-sf-dark-ink" />
                    {props.cta?.label && <SfButton link={props.cta.link}>{props.cta.label}</SfButton>}
                </div>
            </div>
            <Products data={data} />
        </Container>
    );
}

export function Strip({ props }: BlockProps<DealCountdownProps>) {
    return (
        <Container>
            <div data-bg="brand" className="flex flex-col items-center justify-between gap-4 rounded-sf-lg bg-sf-brand px-5 py-5 text-sf-brand-contrast sm:flex-row sm:px-8">
                <div className="text-center sm:text-left">
                    <p className="sf-heading text-lg sm:text-xl">{props.heading}</p>
                    {props.text && <p className="text-sm opacity-90">{props.text}</p>}
                </div>
                <div className="flex items-center gap-4">
                    <Timer endsAt={props.endsAt} size="sm" />
                    {props.cta?.label && (
                        <SfButton link={props.cta.link} variant="inverse" className="!min-h-10">
                            {props.cta.label}
                        </SfButton>
                    )}
                </div>
            </div>
        </Container>
    );
}
