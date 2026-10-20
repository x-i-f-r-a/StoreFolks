import { Container, cx, Eyebrow, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { StatsProps } from './index';

const valid = (props: StatsProps) => (props.items ?? []).filter((i) => i.value?.trim() && i.label?.trim());
const cols = (n: number) => (n >= 4 ? 'lg:grid-cols-4' : n === 3 ? 'sm:grid-cols-3' : n === 2 ? 'sm:grid-cols-2' : '');

function Head({ props }: { props: StatsProps }) {
    return props.heading || props.eyebrow ? (
        <div className="mx-auto mb-10 flex max-w-2xl flex-col items-center gap-2 text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
        </div>
    ) : null;
}

/** Figures in a row, divided by thin lines. */
export function Row({ props }: BlockProps<StatsProps>) {
    const items = valid(props);

    return items.length ? (
        <Container>
            <Head props={props} />
            <ul className={cx('grid grid-cols-2 gap-y-8 text-center sm:gap-y-0 sm:divide-x sm:divide-current/10', cols(items.length))}>
                {items.map((it, i) => (
                    <li key={i} className="px-4">
                        <p className="sf-heading text-4xl sm:text-5xl">{it.value}</p>
                        <p className="mt-1 font-semibold">{it.label}</p>
                        {it.text && <p className="mt-0.5 text-sm text-sf-muted">{it.text}</p>}
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** Each figure on its own tinted card. */
export function Cards({ props }: BlockProps<StatsProps>) {
    const items = valid(props);

    return items.length ? (
        <Container>
            <Head props={props} />
            <ul className={cx('grid grid-cols-2 gap-3 sm:gap-5', cols(items.length))}>
                {items.map((it, i) => (
                    <li key={i} className="rounded-sf-lg bg-sf-subtle p-5 text-sf-ink sm:p-8">
                        <p className="sf-heading text-3xl text-sf-brand-text sm:text-5xl">{it.value}</p>
                        <p className="mt-2 font-semibold">{it.label}</p>
                        {it.text && <p className="mt-1 text-sm text-sf-muted">{it.text}</p>}
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** Huge numbers on a dark band. */
export function Large({ props }: BlockProps<StatsProps>) {
    const items = valid(props);

    return items.length ? (
        <div data-bg="dark" className="bg-sf-dark py-12 text-sf-dark-ink sm:py-16">
            <Container>
                <Head props={props} />
                <ul className={cx('grid grid-cols-2 gap-8 text-center', cols(items.length))}>
                    {items.map((it, i) => (
                        <li key={i}>
                            <p className="sf-heading text-5xl sm:text-7xl">{it.value}</p>
                            <p className="mt-2 text-sm font-semibold tracking-wider uppercase opacity-80">{it.label}</p>
                            {it.text && <p className="mt-1 text-sm opacity-60">{it.text}</p>}
                        </li>
                    ))}
                </ul>
            </Container>
        </div>
    ) : null;
}
