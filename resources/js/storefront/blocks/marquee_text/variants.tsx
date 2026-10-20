import { cx } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { MarqueeTextProps } from './index';

function Track({ props, className, separator }: { props: MarqueeTextProps; className: string; separator: string }) {
    const items = (props.items ?? []).filter((i) => i.text?.trim());

    if (!items.length) {
        return null;
    }

    const row = [...items, ...items, ...items, ...items];

    return (
        <div role="group" className="overflow-hidden" aria-label={items.map((i) => i.text).join(', ')}>
            <div className="flex w-max animate-sf-marquee items-center whitespace-nowrap motion-reduce:animate-none" aria-hidden="true">
                {row.map((it, i) => (
                    <span key={i} className={cx('flex items-center', className)}>
                        {it.text}
                        <span className="mx-6 opacity-50 sm:mx-10">{separator}</span>
                    </span>
                ))}
            </div>
        </div>
    );
}

export const Bold = ({ props }: BlockProps<MarqueeTextProps>) => (
    <div className="py-4 sm:py-6">
        <Track props={props} separator="✦" className="sf-heading text-4xl sm:text-6xl" />
    </div>
);

export const Outline = ({ props }: BlockProps<MarqueeTextProps>) => (
    <div className="py-4 sm:py-6">
        <Track props={props} separator="✦" className="sf-heading sf-outline-text text-5xl sm:text-7xl" />
    </div>
);

export const Strip = ({ props }: BlockProps<MarqueeTextProps>) => (
    <div className="py-3 sm:py-4">
        <Track props={props} separator="•" className="text-xs font-bold tracking-[0.25em] uppercase sm:text-sm" />
    </div>
);
