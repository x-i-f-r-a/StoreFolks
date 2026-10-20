import type { ReactNode } from 'react';

import { cx } from '../components/ui';
import { getBlock } from '../registry';
import type { Section, SectionData, SfLinkValue, StorefrontPageProps } from '../types';
import { Tracker } from '../tracking/Tracker';
import { CartDrawer } from './CartDrawer';
import { StorefrontProvider } from './StorefrontContext';
import { ThemeProvider } from './ThemeProvider';
import { Widgets } from './Widgets';

const background = {
    surface: 'bg-sf-surface text-sf-ink',
    subtle: 'bg-sf-subtle text-sf-ink',
    brand: 'bg-sf-brand text-sf-brand-contrast',
    dark: 'bg-sf-dark text-sf-dark-ink',
};

/**
 * Renders one section from the canonical page schema. This file (and the rest
 * of the storefront) never imports Puck or any editor: the page JSON is the
 * contract, so the editor can be replaced without touching the storefront.
 */
export function SectionView({ section, data }: { section: Section; data?: SectionData }) {
    const block = getBlock(section.type);
    const variant = block?.variants[section.variant];

    if (!block || !variant) {
        return null; // Unknown blocks are skipped rather than breaking the page.
    }

    const Component = variant.component;
    const style = section.style ?? {};
    const hidden = cx(!section.visibility?.mobile && 'max-md:hidden', !section.visibility?.desktop && 'md:hidden');

    return (
        <section data-section={section.type} data-variant={section.variant} data-bg={style.background ?? 'surface'} className={cx(background[style.background ?? 'surface'], !variant.flush && `sf-space-${style.spacing ?? 'normal'}`, hidden)}>
            <Component id={section.id} props={section.props} style={style} data={data} />
        </section>
    );
}

/**
 * Header, announcement bar and footer render without the section wrapper: a
 * sticky header must be a direct child of the page to stay stuck while scrolling.
 */
export function RegionView({ section }: { section: Section }) {
    const variant = getBlock(section.type)?.variants[section.variant];

    if (!variant) {
        return null;
    }

    const Component = variant.component;
    const style = section.style ?? {};

    if (section.type === 'header') {
        return <Component id={section.id} props={section.props} style={style} />;
    }

    const bg = style.background ?? (section.type === 'announcement_bar' ? 'dark' : 'surface');

    return (
        <div data-bg={bg} className={background[bg]}>
            <Component id={section.id} props={section.props} style={style} />
        </div>
    );
}

/** The full storefront chrome: announcement bar, header, page sections, footer, cart drawer. */
export function StorefrontRenderer({
    pageProps,
    children,
}: {
    pageProps: Pick<StorefrontPageProps, 'tokens' | 'regions'> & Partial<Pick<StorefrontPageProps, 'cart' | 'context' | 'fonts' | 'customer' | 'themeStyle' | 'store' | 'locale' | 'widgets' | 'apps'>>;
    children: ReactNode;
}) {
    const { tokens, regions } = pageProps;

    return (
        <ThemeProvider tokens={tokens} fonts={pageProps.fonts} themeStyle={pageProps.themeStyle}>
            <StorefrontProvider
                value={{
                    cartCount: pageProps.cart?.count ?? 0,
                    cartQuote: pageProps.cart?.quote ?? null,
                    context: pageProps.context ?? {},
                    customer: pageProps.customer,
                    store: pageProps.store,
                    locale: pageProps.locale,
                    apps: pageProps.apps as Record<string, unknown> | undefined,
                    menu: (regions.header?.props as { links?: { label: string; link: SfLinkValue }[] } | undefined)?.links,
                    brand: (regions.header?.props as { logoText?: string } | undefined)?.logoText,
                }}
            >
                <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[70] focus:rounded-sf focus:bg-sf-surface focus:px-4 focus:py-2 focus:shadow-lg">
                    Skip to content
                </a>
                {regions.announcement_bar && <RegionView section={regions.announcement_bar} />}
                {regions.header && <RegionView section={regions.header} />}
                <main id="main" className="flex-1">
                    {children}
                </main>
                {regions.footer && <RegionView section={regions.footer} />}
                <CartDrawer />
                <Widgets widgets={pageProps.widgets} />
                <Tracker />
            </StorefrontProvider>
        </ThemeProvider>
    );
}
