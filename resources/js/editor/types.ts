import type { PageContext, Section, Tokens } from '../storefront/types';

/** Shared sections edited once for the whole store. The announcement bar is optional. */
export type Regions = { announcement_bar?: Section; header: Section; footer: Section };

/** What the server hands the editor for one page. */
export type EditorPageProps = {
    page: { id: number; type: string; title: string; slug: string; live: boolean };
    document: { sections: Section[]; regions: Regions; tokens: Tokens };
    hasUnpublished: boolean;
    /** Every declarative block this store has installed, so they appear in "Add section". */
    /** Sections from apps that are off for this store: hidden from "Add section". */
    hiddenBlocks: string[];
    customBlocks: Record<string, import('../storefront/custom/register').CustomBlockDefinition>;
    /** Fingerprint of the saved page, header, footer and theme; sent back so stale copies cannot overwrite newer work. */
    revision: string;
    samples: PageContext;
    themeStyle: { href: string; scope: string } | null;
    options: {
        categories: { id: number; title: string }[];
        products: { id: number; title: string }[];
        pages: { slug: string; title: string }[];
        system: { key: string; title: string }[];
    };
    /** Which product or category the canvas shows while editing the product and category pages. */
    preview: { product: number | null; category: number | null };
    /** Every page, for the page switcher in the editor header. */
    switcher: { id: number; type: string; title: string }[];
    /** Pictures that a theme's placeholder images show (public/demo-photos for the theme's kind of store). */
    placeholders: Record<string, string>;
    backUrl: string;
};

/** Everything the editor saves, in our canonical format (never Puck's). */
export type DraftPayload = {
    schema: { schemaVersion: 1; sections: Section[] };
    regions: Regions;
    tokens: Tokens;
};
