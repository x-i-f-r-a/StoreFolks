import { Head } from '@inertiajs/react';

import { registerCustomBlocks } from '../custom/register';
import { SectionView, StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { Section, SectionData, StorefrontPageProps } from '../types';

/** A product or category section with nothing to list (a store's only product on its own "related" row, a new store) is left out, not shown as an empty band. */
function isEmptyListing(section: Section, data?: SectionData): boolean {
    if (!['product_grid', 'deal_countdown', 'product_spotlight', 'collection_list'].includes(section.type) || !data) {
        return false;
    }

    if (section.type === 'collection_list') {
        return (section.props as { source?: string }).source !== 'custom' && !data.categories?.length;
    }

    return !data.products?.length && !data.tabs?.some((t) => t.products.length);
}

export default function Page(props: StorefrontPageProps) {
    const { page, data } = props;
    // Installed blocks from the store's packages join the built-in ones before any section is drawn.
    registerCustomBlocks(props.blocks);

    return (
        <>
            <Head title={page.seoTitle}>
                {page.seoDescription && <meta name="description" content={page.seoDescription} />}
            </Head>
            <StorefrontRenderer pageProps={props}>
                {page.sections.length === 0 ? (
                    <p className="px-4 py-24 text-center text-sf-muted">This page has no content yet.</p>
                ) : (
                    page.sections.filter((section) => !isEmptyListing(section, data[section.id])).map((section) => <SectionView key={section.id} section={section} data={data[section.id]} />)
                )}
            </StorefrontRenderer>
        </>
    );
}
