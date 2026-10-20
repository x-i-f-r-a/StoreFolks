import { Container, cx, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { BrandLogosProps } from './index';

type Item = BrandLogosProps['items'][number];

function Logo({ item, className }: { item: Item; className?: string }) {
    const inner = item.image?.url ? (
        <img src={item.image.url} alt={item.name} loading="lazy" className={cx('h-8 w-auto object-contain opacity-70 grayscale transition hover:opacity-100 hover:grayscale-0 sm:h-10', className)} />
    ) : (
        <span className={cx('text-lg font-bold tracking-tight text-sf-muted sm:text-xl', className)}>{item.name}</span>
    );
    const href = item.link?.href;

    return href && href !== '#' ? <SfLink link={item.link}>{inner}</SfLink> : inner;
}

const heading = (props: BrandLogosProps) => (props.heading ? <p className="mb-6 text-center text-xs font-bold tracking-[0.2em] text-sf-muted uppercase">{props.heading}</p> : null);
const items = (props: BrandLogosProps) => (props.items ?? []).filter((i) => i.name?.trim() || i.image?.url);

export function Row({ props }: BlockProps<BrandLogosProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            {heading(props)}
            <ul className="flex flex-wrap items-center justify-center gap-x-10 gap-y-5 sm:gap-x-14">
                {list.map((it, i) => (
                    <li key={i}>
                        <Logo item={it} />
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}

export function Marquee({ props }: BlockProps<BrandLogosProps>) {
    const list = items(props);

    if (!list.length) {
        return null;
    }

    const row = [...list, ...list, ...list, ...list];

    return (
        <div>
            {heading(props)}
            <div className="overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]">
                <ul className="flex w-max animate-sf-marquee items-center gap-14 motion-reduce:animate-none">
                    {row.map((it, i) => (
                        <li key={i} className="shrink-0">
                            <Logo item={it} />
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}

export function Grid({ props }: BlockProps<BrandLogosProps>) {
    const list = items(props);

    return list.length ? (
        <Container>
            {heading(props)}
            <ul className="grid grid-cols-2 overflow-hidden rounded-sf-lg border border-current/10 sm:grid-cols-4">
                {list.map((it, i) => (
                    <li key={i} className="flex min-h-24 items-center justify-center border-r border-b border-current/10 p-4 [&:nth-child(2n)]:max-sm:border-r-0 sm:[&:nth-child(4n)]:border-r-0">
                        <Logo item={it} />
                    </li>
                ))}
            </ul>
        </Container>
    ) : null;
}
