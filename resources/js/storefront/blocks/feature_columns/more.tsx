import { BadgeIcon, Container, cx, Eyebrow, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { FeatureColumnsProps } from './index';

const items = (props: FeatureColumnsProps) => (props.items ?? []).filter((i) => i.title?.trim());

function Head({ props }: { props: FeatureColumnsProps }) {
    if (!props.heading && !props.text && !props.eyebrow) {
        return null;
    }

    return (
        <div className="mx-auto mb-10 flex max-w-2xl flex-col items-center gap-2 text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
        </div>
    );
}

/** A heading on the left and the benefits stacked in a list on the right. */
export function Split({ props }: BlockProps<FeatureColumnsProps>) {
    const list = items(props);

    return list.length ? (
        <Container className="grid gap-8 md:grid-cols-[1fr_1.4fr] md:gap-16">
            <div className="flex flex-col gap-3">
                <Eyebrow>{props.eyebrow}</Eyebrow>
                {props.heading && <Heading level={2}>{props.heading}</Heading>}
                {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
            </div>
            <ul className="divide-y divide-current/10 border-y border-current/10">
                {list.map((it, i) => (
                    <li key={i} className="flex gap-4 py-5">
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-sf-brand/10 text-sf-brand-text">
                            <BadgeIcon name={it.icon ?? 'star'} className="size-5" />
                        </span>
                        <div>
                            <h3 className="text-lg font-bold">{it.title}</h3>
                            {it.text && <p className="mt-1 text-[15px] leading-relaxed text-sf-muted">{it.text}</p>}
                        </div>
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** Large coloured tiles, each with an icon, that lift when you point at them. */
export function Tiles({ props }: BlockProps<FeatureColumnsProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            <Head props={props} />
            <ul className={cx('grid gap-4 sm:grid-cols-2', list.length >= 4 ? 'lg:grid-cols-4' : list.length === 3 ? 'lg:grid-cols-3' : '')}>
                {list.map((it, i) => (
                    <li key={i} data-bg={i % 2 === 0 ? 'subtle' : 'dark'} className={cx('rounded-sf-lg p-6 transition-transform duration-300 hover:-translate-y-1 sm:p-8', i % 2 === 0 ? 'bg-sf-subtle text-sf-ink' : 'bg-sf-dark text-sf-dark-ink')}>
                        <BadgeIcon name={it.icon ?? 'star'} className="size-8" />
                        <h3 className="mt-6 text-xl font-bold">{it.title}</h3>
                        {it.text && <p className="mt-2 text-[15px] leading-relaxed opacity-80">{it.text}</p>}
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** Icons joined by a line, reading left to right like the steps of a process. */
export function Timeline({ props }: BlockProps<FeatureColumnsProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            <Head props={props} />
            <ol className={cx('relative grid gap-10 sm:grid-cols-2', list.length >= 4 ? 'lg:grid-cols-4' : list.length === 3 ? 'lg:grid-cols-3' : '')}>
                {list.map((it, i) => (
                    <li key={i} className="relative flex flex-col items-center text-center">
                        {i < list.length - 1 && <span aria-hidden="true" className="absolute top-7 left-[calc(50%+2.25rem)] hidden h-px w-[calc(100%-4.5rem)] bg-current/20 lg:block" />}
                        <span className="relative flex size-14 items-center justify-center rounded-full border-2 border-sf-brand bg-sf-surface text-sf-brand-text">
                            <BadgeIcon name={it.icon ?? 'star'} className="size-6" />
                        </span>
                        <h3 className="mt-4 text-lg font-bold">{it.title}</h3>
                        {it.text && <p className="mt-1.5 max-w-xs text-[15px] leading-relaxed text-sf-muted">{it.text}</p>}
                    </li>
                ))}
            </ol>
        </Container>
    ) : null;
}
