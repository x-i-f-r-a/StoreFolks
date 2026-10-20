import { Mail, MapPin, Phone } from 'lucide-react';

import { Container, Heading, SfLink } from '../../components/ui';
import { NewsletterForm } from '../../components/newsletter-form';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps } from '../../types';
import type { FooterProps } from './index';
import { t } from '../../locale';

// No platform branding: the footer shows only what the merchant writes.
const wrap = 'border-t border-current/10';

const methods = ['UPI', 'Cards', 'Net banking', 'Cash on delivery'];

function Payments({ show }: { show?: boolean }) {
    if (show === false) {
        return null;
    }

    return (
        <ul className="flex flex-wrap items-center gap-1.5" aria-label={t('Accepted payment methods')}>
            {methods.map((m) => (
                <li key={m} className="rounded-md border border-current/15 px-2 py-1 text-[11px] font-semibold tracking-wide text-current/75">
                    {t(m)}
                </li>
            ))}
        </ul>
    );
}

function LinkList({ items, className }: { items: FooterProps['links']; className?: string }) {
    return (
        <ul className={className}>
            {items.map((l, i) => (
                <li key={i}>
                    <SfLink link={l.link} className="inline-block py-1.5 text-sm text-current/75 transition-colors hover:text-current hover:underline">
                        {l.label}
                    </SfLink>
                </li>
            ))}
        </ul>
    );
}

/** Help links every store has (account, cart, orders), so shoppers can always find their way back. */
function useHelpLinks(): FooterProps['links'] {
    const { customer } = useStorefront();
    const accounts = customer?.accounts !== 'off';

    return [
        ...(accounts
            ? [
                  { label: 'My account', link: { kind: 'url' as const, href: '/account' } },
                  { label: 'Track an order', link: { kind: 'url' as const, href: '/account/orders' } },
              ]
            : []),
        { label: 'Your cart', link: { kind: 'url' as const, href: '/cart' } },
    ];
}

/** Phone, email and city, from the store's settings. Only what the merchant filled in. */
function Contact({ className }: { className?: string }) {
    const { store } = useStorefront();

    if (!store?.phone && !store?.email && !store?.city) {
        return null;
    }

    const row = 'flex items-center gap-2 py-1.5 text-sm text-current/75';

    return (
        <div className={className}>
            <p className="mb-3 text-sm font-bold tracking-wide">{t('Contact')}</p>
            <ul>
                {store.phone && (
                    <li>
                        <a href={`tel:+91${store.phone}`} className={`${row} hover:text-current hover:underline`}>
                            <Phone className="size-3.5 shrink-0" aria-hidden="true" /> +91 {store.phone}
                        </a>
                    </li>
                )}
                {store.email && (
                    <li>
                        <a href={`mailto:${store.email}`} className={`${row} break-all hover:text-current hover:underline`}>
                            <Mail className="size-3.5 shrink-0" aria-hidden="true" /> {store.email}
                        </a>
                    </li>
                )}
                {store.city && (
                    <li className={row}>
                        <MapPin className="size-3.5 shrink-0" aria-hidden="true" /> {store.city}
                    </li>
                )}
            </ul>
        </div>
    );
}

function Columns2({ props }: { props: FooterProps }) {
    const { menu } = useStorefront();
    const help = useHelpLinks();
    const columns = (props.columns ?? []).filter((c) => c.title?.trim() && (c.links ?? []).length);
    // With no links of their own, mirror the header menu so the footer is never an empty box.
    const shop = (menu ?? []).filter((m) => m.label?.trim());

    return (
        <>
            {columns.map((c, i) => (
                <div key={i}>
                    <p className="mb-3 text-sm font-bold tracking-wide">{c.title}</p>
                    <LinkList items={c.links} />
                </div>
            ))}
            {columns.length === 0 && (props.links ?? []).length === 0 && shop.length > 0 && (
                <div>
                    <p className="mb-3 text-sm font-bold tracking-wide">{t('Shop')}</p>
                    <LinkList items={shop} />
                </div>
            )}
            {columns.length === 0 && (props.links ?? []).length > 0 && (
                <div>
                    <p className="mb-3 text-sm font-bold tracking-wide">{t('Quick links')}</p>
                    <LinkList items={props.links} />
                </div>
            )}
            {!columns.some((c) => /help|support|customer/i.test(c.title)) && (
                <div>
                    <p className="mb-3 text-sm font-bold tracking-wide">{t('Help')}</p>
                    <LinkList items={help} />
                </div>
            )}
            {(props.social ?? []).length > 0 ? (
                <div>
                    <p className="mb-3 text-sm font-bold tracking-wide">{t('Follow us')}</p>
                    <LinkList items={props.social} />
                </div>
            ) : (
                <Contact />
            )}
        </>
    );
}

function Brand({ about, className }: { about?: string; className?: string }) {
    const { brand } = useStorefront();

    return (
        <div className={className}>
            {brand && <p className="sf-heading text-xl">{brand}</p>}
            {about && <p className="mt-3 max-w-sm text-sm leading-relaxed text-current/75">{about}</p>}
        </div>
    );
}

export function Simple({ props }: BlockProps<FooterProps>) {
    const links = props.links?.length ? props.links : (props.columns ?? []).flatMap((c) => c.links ?? []);

    return (
        <footer className={wrap}>
            <Container className="flex flex-col gap-5 py-8 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-current/75">{props.copyright}</p>
                <LinkList items={links} className="flex flex-wrap gap-x-5" />
                <Payments show={props.showPayments} />
            </Container>
        </footer>
    );
}

export function Columns({ props }: BlockProps<FooterProps>) {
    return (
        <footer className={wrap}>
            <Container className="py-12 sm:py-16">
                <div className="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.6fr_repeat(3,1fr)]">
                    <Brand about={props.about} className="sm:col-span-2 lg:col-span-1" />
                    <Columns2 props={props} />
                </div>
                <div className="mt-12 flex flex-col gap-4 border-t border-current/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-xs text-current/75">{props.copyright}</p>
                    <Payments show={props.showPayments} />
                </div>
            </Container>
        </footer>
    );
}

export function Newsletter({ props }: BlockProps<FooterProps>) {
    return (
        <footer className={wrap}>
            <Container className="py-12 sm:py-16">
                <div className="grid gap-10 lg:grid-cols-[1.2fr_2fr] lg:gap-16">
                    <div>
                        <Heading level={2}>{props.newsletterHeading || t('Stay in the loop')}</Heading>
                        <p className="mt-2 mb-5 max-w-sm text-sm text-current/75">{props.newsletterText || 'New arrivals and offers, straight to your inbox.'}</p>
                        <NewsletterForm />
                        {props.about && <p className="mt-6 max-w-sm text-sm leading-relaxed text-current/75">{props.about}</p>}
                    </div>
                    <div className="grid gap-8 sm:grid-cols-3">
                        <Columns2 props={props} />
                    </div>
                </div>
                <div className="mt-12 flex flex-col gap-4 border-t border-current/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <p className="text-xs text-current/75">{props.copyright}</p>
                    <Payments show={props.showPayments} />
                </div>
            </Container>
        </footer>
    );
}

export function Social({ props }: BlockProps<FooterProps>) {
    const links = props.links?.length ? props.links : (props.columns ?? []).flatMap((c) => c.links ?? []);

    return (
        <footer className={wrap}>
            <Container className="flex flex-col items-center gap-6 py-12 text-center">
                {props.about && <p className="max-w-md text-sm text-current/75">{props.about}</p>}
                {(props.social ?? []).length > 0 && (
                    <ul className="flex flex-wrap justify-center gap-2">
                        {props.social.map((s, i) => (
                            <li key={i}>
                                <SfLink link={s.link} className="inline-flex min-h-11 items-center rounded-full border border-current/20 px-5 text-sm font-medium transition-colors hover:bg-sf-subtle">
                                    {s.label}
                                </SfLink>
                            </li>
                        ))}
                    </ul>
                )}
                <LinkList items={links} className="flex flex-wrap justify-center gap-x-6" />
                <Payments show={props.showPayments} />
                <p className="text-xs text-current/75">{props.copyright}</p>
            </Container>
        </footer>
    );
}
