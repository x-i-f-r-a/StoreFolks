import { Container, rupees } from '../components/ui';
import { useThemeScope } from '../renderer/ThemeProvider';
import { blocks } from '../registry';
import type { BlockCategory, BlockDefinition, Field, SectionData } from '../types';
import { NodeView } from './TreeRenderer';
import type { Node } from './TreeRenderer';

/** What the server sends for an installed declarative block (see CustomBlocks::definitions in PHP). */
export type CustomBlockDefinition = {
    type: string;
    label: string;
    description: string;
    category: BlockCategory;
    fields: Record<string, Field>;
    defaults: Record<string, unknown>;
    /** Store data the block asks for: products, categories. */
    data?: string[];
    variants: Record<string, { label: string; tree: Node; /** Stylesheet already fenced inside `scope` by the server. */ css?: string; scope?: string; flush?: boolean }>;
};

/** A starting item for a list field: every item field empty, so a new row never has missing keys. */
function emptyItem(fields: Record<string, Field>): Record<string, unknown> {
    return Object.fromEntries(Object.entries(fields).map(([k, f]) => [k, f.type === 'toggle' ? false : f.type === 'number' ? 0 : f.type === 'select' ? (f.options[0]?.value ?? '') : '']));
}

function toFields(fields: Record<string, Field>): Record<string, Field> {
    return Object.fromEntries(
        Object.entries(fields).map(([key, field]) => [
            key,
            field.type === 'list' ? { ...field, itemLabel: field.itemLabel ?? 'item', defaultItem: emptyItem(field.fields) } : field,
        ]),
    );
}

/** The store's live products and categories, in the shape a layout's {{item.title}} and friends read. */
function feeds(data: SectionData | undefined): Record<string, unknown> {
    return {
        products: (data?.products ?? []).map((p) => ({
            title: p.title,
            price: rupees(p.price),
            compare: p.compareAt ? rupees(p.compareAt) : '',
            badge: p.badge ?? '',
            tag: p.tag ?? '',
            excerpt: p.excerpt ?? '',
            alt: p.imageAlt,
            href: { kind: 'product', href: p.href },
            image: p.image ? { url: p.image, alt: p.imageAlt } : undefined,
            image2: p.secondImage ? { url: p.secondImage, alt: p.imageAlt } : undefined,
        })),
        categories: (data?.categories ?? []).map((c) => ({ title: c.title, count: String(c.count), href: { kind: 'category', href: c.href }, image: c.image ? { url: c.image, alt: c.title } : undefined })),
    };
}

/** Turn an installed block into the same definition a built-in block has, so everything else treats it alike. */
export function toBlockDefinition(def: CustomBlockDefinition): BlockDefinition<Record<string, unknown>> {
    return {
        type: def.type,
        label: def.label,
        description: def.description,
        category: def.category,
        fields: toFields(def.fields),
        defaultProps: structuredClone(def.defaults ?? {}),
        feeds: def.data ?? [],
        variants: Object.fromEntries(
            Object.entries(def.variants).map(([key, v]) => [
                key,
                {
                    label: v.label,
                    flush: v.flush,
                    component: function CustomBlock({ props, data }) {
                        const themeScope = useThemeScope();
                        const body = <NodeView node={v.tree} ctx={{ values: { ...feeds(data), ...props } }} />;

                        // A layout written in HTML brings its own stylesheet, fenced to this block by its scope class,
                        // and is also inside the active theme's scope so the theme's stylesheet (Bootstrap and so on) styles it.
                        const styled = v.css ? (
                            <div className={[themeScope, v.scope].filter(Boolean).join(' ')}>
                                <style>{v.css}</style>
                                {body}
                            </div>
                        ) : (
                            body
                        );

                        return v.flush ? styled : <Container>{styled}</Container>;
                    },
                },
            ]),
        ),
    };
}

/**
 * Add the installed blocks to the registry. Safe to call on every page: it only adds or refreshes
 * the custom ones and never touches the built-in blocks.
 */
export function registerCustomBlocks(defs: Record<string, CustomBlockDefinition> | undefined) {
    for (const def of Object.values(defs ?? {})) {
        blocks[def.type] = toBlockDefinition(def);
    }
}
