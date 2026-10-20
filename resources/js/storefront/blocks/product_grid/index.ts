import { defineBlock, f } from '../../defineBlock';
import type { SfLinkValue } from '../../types';
import { Carousel, Featured, Grid, Tabs } from './variants';
import { Bento, Compact, Showcase } from './more';

export type ProductGridProps = {
    heading?: string;
    subheading?: string;
    source: 'newest' | 'category' | 'selected' | 'related';
    category_id?: number;
    product_ids?: number[];
    limit?: number;
    tabs?: { label?: string; category_id?: number }[];
    cta?: { label: string; link: SfLinkValue };
};

export default defineBlock<ProductGridProps>({
    type: 'product_grid',
    label: 'Products',
    description: 'Show new arrivals, a category, or hand-picked products. Tabs let shoppers switch category.',
    category: 'products',
    fields: {
        heading: f.text('Heading'),
        subheading: f.text('Text'),
        source: f.select('Which products', [
            { value: 'newest', label: 'Newest products' },
            { value: 'category', label: 'A category' },
            { value: 'selected', label: 'Hand-picked' },
            { value: 'related', label: 'Related to this product (product page only)' },
        ]),
        category_id: f.category('Category'),
        product_ids: f.products('Products'),
        tabs: f.list('Tabs (for the "Tabs" layout)', { label: f.text('Tab name', { max: 24 }), category_id: f.category('Category') }, { label: '' }, { itemLabel: 'tab', max: 6 }),
        limit: f.number('How many', { min: 1, max: 24 }),
        cta: f.group('"View all" link', { label: f.text('Link text'), link: f.link('Goes to') }, { label: 'View all', link: { kind: 'home' } }),
    },
    defaultProps: { heading: 'Our products', source: 'newest', limit: 8, tabs: [] },
    variants: {
        grid: { label: 'Grid', component: Grid },
        carousel: { label: 'Slider', component: Carousel },
        featured: { label: 'One big, rest small', component: Featured },
        tabs: { label: 'Tabs by category', component: Tabs },
        bento: { label: 'One large, rest tiled', component: Bento },
        compact: { label: 'Compact rows', component: Compact },
        showcase: { label: 'Three large', component: Showcase },
    },
});
