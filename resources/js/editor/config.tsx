import type { Config } from '@puckeditor/core';
import { useEffect, useState } from 'react';

import { previewSection } from '@/routes/online-store';
import { blocks } from '../storefront/registry';
import { RegionView, SectionView } from '../storefront/renderer/StorefrontRenderer';
import { StorefrontProvider } from '../storefront/renderer/StorefrontContext';
import { ThemeProvider } from '../storefront/renderer/ThemeProvider';
import type { BlockCategory, Section, SectionData } from '../storefront/types';
import { api } from './api';
import { itemToSection, resolveForEditor } from './adapter';
import { useEditorContext } from './context';
import { alignField, backgroundField, hideFields, mapFields, spacingField, variantField } from './fields';

/** Blocks whose items come from the store's catalogue. */
const DATA_BLOCKS = ['product_grid', 'deal_countdown', 'product_spotlight', 'collection_list'];

const cache = new Map<string, SectionData>();

/** A catalogue section that loads its own products or categories for the canvas. */
function LiveSection({ section }: { section: Section }) {
    const body = JSON.stringify({ type: section.type, variant: section.variant, props: stripForLoader(section.props as Record<string, any>, section.type) });
    const [data, setData] = useState<SectionData | undefined>(cache.get(body));

    useEffect(() => {
        let live = true;
        const hit = cache.get(body);

        if (hit) {
            setData(hit);

            return;
        }

        api.post<SectionData>(previewSection.url(), JSON.parse(body))
            .then((loaded) => {
                cache.set(body, loaded);

                if (live) {
                    setData(loaded);
                }
            })
            .catch(() => live && setData({}));

        return () => {
            live = false;
        };
    }, [body]);

    const custom = (section.props as { source?: string }).source === 'custom';
    const empty = !custom && data !== undefined && !(data.products?.length || data.categories?.length || data.tabs?.some((t) => t.products.length) || data.menu?.some((m) => m.products.length));

    return (
        <>
            <SectionView section={section} data={data ?? {}} />
            {empty && (
                <div className="mx-4 my-3 rounded-lg border border-dashed border-ed-line bg-ed-subtle px-4 py-6 text-center text-sm text-ed-muted">
                    {section.type === 'collection_list' ? 'Your categories will show here once you add some.' : 'Your products will show here once you add some.'}
                </div>
            )}
        </>
    );
}

/** Send only the props the server needs to pick items, never editor-only keys or loaded data. */
function stripForLoader(props: Record<string, any>, type: string) {
    const keep = ['source', 'category_id', 'category_ids', 'product_ids', 'limit', 'tabs'];

    return Object.fromEntries(Object.entries(props).filter(([k]) => keep.includes(k) && !(type === 'collection_list' && k === 'items')));
}

const categoryTitles: Record<BlockCategory, string> = {
    global: 'Header and footer',
    hero: 'Banners',
    products: 'Products',
    content: 'Content',
    trust: 'Trust',
    'social-proof': 'Reviews',
    support: 'Help and info',
};

/** Draws the store's tokens and sample commerce data around whatever Puck renders. */
function Canvas({ children }: { children: React.ReactNode }) {
    const { tokens, samples, themeStyle } = useEditorContext();

    return (
        <ThemeProvider tokens={tokens} themeStyle={themeStyle}>
            <StorefrontProvider value={{ cartCount: samples.cart?.count ?? 0, cartQuote: samples.cart ?? null, context: samples }}>{children}</StorefrontProvider>
        </ThemeProvider>
    );
}

/**
 * Builds the whole Puck configuration from the block registry, so adding a
 * block folder adds it to the editor with no change here.
 */
export function buildConfig(hidden: string[] = []): Config {
    const components: Config['components'] = {};
    const categories: Record<string, { title: string; components: string[]; defaultExpanded?: boolean }> = {};

    for (const block of Object.values(blocks)) {
        const variants = Object.keys(block.variants);
        const isRegion = !!block.region;

        components[block.type] = {
            label: block.label,
            fields: {
                _variant: variantField(block.variants),
                ...mapFields(block.fields),
                ...(block.type === 'header' ? {} : { _background: backgroundField }),
                ...(isRegion ? {} : { _align: alignField, _spacing: spacingField, ...hideFields }),
            },
            defaultProps: {
                _variant: variants[0],
                _background: block.type === 'footer' ? 'subtle' : 'surface',
                _align: 'left',
                _spacing: 'normal',
                _hideMobile: false,
                _hideDesktop: false,
                ...structuredClone(block.defaultProps as Record<string, unknown>),
            },
            // Header and footer sit at the ends; essential commerce sections stay on their page.
            permissions: isRegion ? { drag: false, delete: false, duplicate: false } : block.locked ? { delete: false, duplicate: false } : undefined,
            render: ((props: Record<string, unknown>) => {
                // eslint-disable-next-line @typescript-eslint/no-unused-vars
                const { puck, editMode, ...clean } = props;
                const section = resolveForEditor(itemToSection({ type: block.type, props: clean }));

                // An empty announcement bar draws nothing on the live store; here it needs something to click.
                if (block.type === 'announcement_bar' && !((section.props as { messages?: { text?: string }[] }).messages ?? []).some((m) => m.text?.trim())) {
                    return <div className="border-b border-dashed border-ed-line bg-ed-subtle px-4 py-2 text-center text-xs text-ed-muted">Announcement bar: click here to add an offer message above your header</div>;
                }

                if (isRegion) {
                    return <RegionView section={section} />;
                }

                // Sections fed by the catalogue ask the server for their items themselves, so they also
                // work when newly added, duplicated or moved, not only when the page first opens.
                return DATA_BLOCKS.includes(block.type) || block.feeds?.length ? <LiveSection section={section} /> : <SectionView section={section} data={{}} />;
            }) as never,
        };

        // Only freely addable sections appear in the "add a section" list.
        // Sections from apps the store has switched off stay usable on existing pages but are not offered for new ones.
        if (!block.region && !block.locked && !hidden.includes(block.type)) {
            categories[block.category] ??= { title: categoryTitles[block.category], components: [], defaultExpanded: true };
            categories[block.category].components.push(block.type);
        }
    }

    // A sensible order for the "add a section" list, not alphabetical.
    const order: BlockCategory[] = ['hero', 'products', 'content', 'trust', 'social-proof', 'support'];
    const ordered = Object.fromEntries(order.filter((c) => categories[c]).map((c) => [c, categories[c]]));

    return {
        categories: { ...ordered, other: { visible: false } },
        components,
        root: {
            // Shown in the right panel when no section is selected, instead of an empty "Page" pane.
            fields: {
                help: {
                    type: 'custom',
                    label: ' ',
                    render: () => (
                        <div className="grid gap-3 text-sm text-ed-muted">
                            <p className="font-semibold text-ed-ink">Nothing selected</p>
                            <p>Click any section on the page to change its layout, words and pictures.</p>
                            <p>Use Add section on the left to add more, and Theme at the top for colours and fonts.</p>
                        </div>
                    ),
                },
            },
            render: ({ children }: { children: React.ReactNode }) => <Canvas>{children}</Canvas>,
        },
    } as Config;
}
