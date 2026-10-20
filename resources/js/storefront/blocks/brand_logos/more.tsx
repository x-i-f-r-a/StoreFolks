import { Container, cx, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { BrandLogosProps } from './index';

type Item = BrandLogosProps['items'][number];

const items = (props: BrandLogosProps) => (props.items ?? []).filter((i) => i.name?.trim() || i.image?.url);

function Mark({ item, className }: { item: Item; className?: string }) {
    const inner = item.image?.url ? <img src={item.image.url} alt={item.name} loading="lazy" className={cx('h-9 w-auto object-contain sm:h-11', className)} /> : <span className={cx('text-lg font-bold tracking-tight sm:text-xl', className)}>{item.name}</span>;

    return item.link?.href && item.link.href !== '#' ? <SfLink link={item.link}>{inner}</SfLink> : inner;
}

/** Each logo sits on its own white card. */
export function Cards({ props }: BlockProps<BrandLogosProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            {props.heading && <p className="mb-6 text-center text-xs font-bold tracking-[0.2em] text-sf-muted uppercase">{props.heading}</p>}
            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {list.map((it, i) => (
                    <li key={i} className="flex min-h-24 items-center justify-center rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-sf-muted shadow-sm transition-shadow hover:text-sf-ink hover:shadow-md">
                        <Mark item={it} />
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

/** A dark band with the logos in full colour-free white. */
export function Dark({ props }: BlockProps<BrandLogosProps>) {
    const list = items(props);

    return list.length ? (
        <div data-bg="dark" className="bg-sf-dark py-10 text-sf-dark-ink">
            <Container>
                {props.heading && <p className="mb-6 text-center text-xs font-bold tracking-[0.2em] uppercase opacity-70">{props.heading}</p>}
                <ul className="flex flex-wrap items-center justify-center gap-x-12 gap-y-6">
                    {list.map((it, i) => (
                        <li key={i}>
                            <Mark item={it} className="opacity-80 brightness-0 invert transition hover:opacity-100" />
                        </li>
                    ))}
                </ul>
            </Container>
        </div>
    ) : null;
}
