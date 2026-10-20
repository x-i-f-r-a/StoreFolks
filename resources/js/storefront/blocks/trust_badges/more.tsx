import { BadgeIcon, Container, cx } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { TrustBadgesProps } from './index';

/** A full-width dark bar with the promises divided by thin lines. */
export function Bar({ props }: BlockProps<TrustBadgesProps>) {
    if (!props.items?.length) {
        return null;
    }

    return (
        <div data-bg="dark" className="bg-sf-dark py-5 text-sf-dark-ink">
            <Container>
                <ul className="grid gap-4 sm:grid-flow-col sm:auto-cols-fr sm:gap-0 sm:divide-x sm:divide-white/15">
                    {props.items.map((item, i) => (
                        <li key={i} className="flex items-center gap-3 sm:justify-center sm:px-4">
                            <BadgeIcon name={item.icon} className="size-6 shrink-0 opacity-90" />
                            <span className="text-sm">
                                <span className="block font-semibold">{item.title}</span>
                                {item.text && <span className="block text-xs opacity-70">{item.text}</span>}
                            </span>
                        </li>
                    ))}
                </ul>
            </Container>
        </div>
    );
}

/** Big centred icons with the title underneath, separated by space only. */
export function Icons({ props }: BlockProps<TrustBadgesProps>) {
    if (!props.items?.length) {
        return null;
    }

    return (
        <Container>
            <ul className={cx('grid grid-cols-2 gap-x-4 gap-y-8 text-center', props.items.length >= 4 ? 'lg:grid-cols-4' : props.items.length === 3 ? 'sm:grid-cols-3' : '')}>
                {props.items.map((item, i) => (
                    <li key={i} className="flex flex-col items-center gap-3">
                        <span className="flex size-16 items-center justify-center rounded-full border border-current/15 text-sf-brand-text">
                            <BadgeIcon name={item.icon} className="size-7" />
                        </span>
                        <span>
                            <span className="block font-semibold">{item.title}</span>
                            {item.text && <span className="mt-0.5 block text-sm text-sf-muted">{item.text}</span>}
                        </span>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

/** Soft tinted pills in a single wrapping row. Small and unobtrusive. */
export function Pills({ props }: BlockProps<TrustBadgesProps>) {
    if (!props.items?.length) {
        return null;
    }

    return (
        <Container>
            <ul className="flex flex-wrap justify-center gap-2 sm:gap-3">
                {props.items.map((item, i) => (
                    <li key={i} className="inline-flex items-center gap-2 rounded-full bg-sf-subtle px-4 py-2.5 text-sm font-medium text-sf-ink">
                        <BadgeIcon name={item.icon} className="size-4 text-sf-brand-text" />
                        {item.title}
                    </li>
                ))}
            </ul>
        </Container>
    );
}
