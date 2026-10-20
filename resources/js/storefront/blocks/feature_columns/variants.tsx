import { BadgeIcon, Container, cx, Eyebrow, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { FeatureColumnsProps } from './index';

const cols = (n: number) => (n >= 4 ? 'lg:grid-cols-4' : n === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2');

function Head({ props, center }: { props: FeatureColumnsProps; center: boolean }) {
    if (!props.heading && !props.text && !props.eyebrow) {
        return null;
    }

    return (
        <div className={cx('mb-10 flex max-w-2xl flex-col gap-2', center && 'mx-auto items-center text-center')}>
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
        </div>
    );
}

const items = (props: FeatureColumnsProps) => (props.items ?? []).filter((i) => i.title?.trim());

export function Icons({ props, style }: BlockProps<FeatureColumnsProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            <Head props={props} center={style.align === 'center'} />
            <ul className={cx('grid gap-x-8 gap-y-8 sm:grid-cols-2', cols(list.length))}>
                {list.map((it, i) => (
                    <li key={i} className={cx('flex flex-col gap-3', style.align === 'center' && 'items-center text-center')}>
                        <span className="flex size-14 items-center justify-center rounded-full bg-sf-brand/10 text-sf-brand-text">
                            <BadgeIcon name={it.icon ?? 'star'} className="size-6" />
                        </span>
                        <h3 className="text-lg font-bold">{it.title}</h3>
                        {it.text && <p className="text-[15px] leading-relaxed text-sf-muted">{it.text}</p>}
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

export function Numbered({ props, style }: BlockProps<FeatureColumnsProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            <Head props={props} center={style.align === 'center'} />
            <ol className={cx('grid gap-x-8 gap-y-10 sm:grid-cols-2', cols(list.length))}>
                {list.map((it, i) => (
                    <li key={i} className="relative border-t-2 border-current/15 pt-5">
                        <span className="sf-heading text-5xl text-sf-brand-text">{String(i + 1).padStart(2, '0')}</span>
                        <h3 className="mt-2 text-lg font-bold">{it.title}</h3>
                        {it.text && <p className="mt-1.5 text-[15px] leading-relaxed text-sf-muted">{it.text}</p>}
                    </li>
                ))}
            </ol>
        </Container>
    ) : null;
}

export function Cards({ props, style }: BlockProps<FeatureColumnsProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            <Head props={props} center={style.align === 'center'} />
            <ul className={cx('grid gap-4 sm:grid-cols-2', cols(list.length))}>
                {list.map((it, i) => (
                    <li key={i} className="rounded-sf-lg border border-current/10 bg-sf-surface p-6 text-sf-ink shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                        <span className="flex size-11 items-center justify-center rounded-sf bg-sf-brand text-sf-brand-contrast">
                            <BadgeIcon name={it.icon ?? 'star'} className="size-5" />
                        </span>
                        <h3 className="mt-4 text-lg font-bold">{it.title}</h3>
                        {it.text && <p className="mt-1.5 text-[15px] leading-relaxed text-sf-muted">{it.text}</p>}
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}
