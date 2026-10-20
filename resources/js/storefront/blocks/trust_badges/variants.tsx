import { BadgeIcon, Container } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { TrustBadgesProps } from './index';

export function Row({ props }: BlockProps<TrustBadgesProps>) {
    if (!props.items?.length) {
        return null;
    }

    return (
        <Container>
            <ul className="grid grid-cols-1 gap-6 sm:grid-cols-[repeat(auto-fit,minmax(12rem,1fr))]">
                {props.items.map((item, i) => (
                    <li key={i} className="flex items-start gap-3">
                        <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-sf-brand/10 text-sf-brand-text">
                            <BadgeIcon name={item.icon} className="size-5" />
                        </span>
                        <div>
                            <p className="font-semibold">{item.title}</p>
                            {item.text && <p className="text-sm text-sf-muted">{item.text}</p>}
                        </div>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

export function Cards({ props }: BlockProps<TrustBadgesProps>) {
    if (!props.items?.length) {
        return null;
    }

    return (
        <Container>
            <ul className="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-[repeat(auto-fit,minmax(11rem,1fr))]">
                {props.items.map((item, i) => (
                    <li key={i} className="rounded-sf-lg border border-current/10 bg-sf-surface p-4 text-center text-sf-ink shadow-sm sm:p-6">
                        <span className="mx-auto flex size-12 items-center justify-center rounded-full bg-sf-brand/10 text-sf-brand-text">
                            <BadgeIcon name={item.icon} className="size-6" />
                        </span>
                        <p className="mt-3 text-sm font-semibold sm:text-base">{item.title}</p>
                        {item.text && <p className="mt-1 text-xs text-sf-muted sm:text-sm">{item.text}</p>}
                    </li>
                ))}
            </ul>
        </Container>
    );
}

export function Strip({ props }: BlockProps<TrustBadgesProps>) {
    if (!props.items?.length) {
        return null;
    }

    return (
        <Container>
            <ul className="sf-scroller -mx-4 flex snap-x scroll-px-4 gap-6 overflow-x-auto px-4 sm:mx-0 sm:justify-between sm:px-0">
                {props.items.map((item, i) => (
                    <li key={i} className="flex shrink-0 snap-start items-center gap-2 text-sm font-medium">
                        <BadgeIcon name={item.icon} className="size-5 text-sf-brand-text" />
                        {item.title}
                    </li>
                ))}
            </ul>
        </Container>
    );
}
